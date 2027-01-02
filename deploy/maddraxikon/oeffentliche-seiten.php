<?php

/**
 * Schreibt die Liste der öffentlichen Seiten für zugang.php.
 *
 * Öffentlich ist, was auf der Hauptseite oder im Menü (MediaWiki:Sidebar) verlinkt ist,
 * dazu die Bilder dieser Seiten. Täglich als geplante Aufgabe im Wiki-Verzeichnis ausführen:
 *
 *   php maintenance/run.php ./oeffentliche-seiten.php
 */

use MediaWiki\Api\ApiMain;
use MediaWiki\Maintenance\Maintenance;
use MediaWiki\Request\FauxRequest;
use MediaWiki\Title\Title;

/** Auswertung ohne MediaWiki, damit sie sich testen lässt. */
final class MxOeffentlicheLinks
{
    /** Weniger Seiten deuten auf einen Fehler hin. Dann bleibt die alte Liste gültig. */
    public const MINDESTENS = 20;

    /** @return list<string> Seitentitel aus dem Inhalt der Hauptseite */
    public static function ausHtml(string $html, string $host): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>');
        $titles = [];
        foreach ($document->getElementsByTagName('a') as $link) {
            $classes = preg_split('/\s+/', $link->getAttribute('class'));
            if (in_array('new', $classes, true)) {
                continue;
            }
            $titles[] = self::ausAdresse($link->getAttribute('href'), $host);
        }

        return self::eindeutig($titles);
    }

    /**
     * @param  callable(string): string  $aufloesen  Ersetzt Systemnachrichten wie "mainpage" durch ihren Seitentitel
     * @return list<string> Seitentitel aus MediaWiki:Sidebar
     */
    public static function ausMenue(string $wikitext, string $host, callable $aufloesen): array
    {
        $titles = [];
        foreach (preg_split('/\R/', $wikitext) as $line) {
            // Nur Einträge der zweiten Ebene mit Ziel und Beschriftung sind Links.
            if (! preg_match('/^\*\*\s*([^|]+)\|/', $line, $match)) {
                continue;
            }
            $target = trim($aufloesen(trim($match[1])));
            $titles[] = preg_match('~^(https?:)?//|^/~i', $target)
                ? self::ausAdresse($target, $host)
                : self::titel($target);
        }

        return self::eindeutig($titles);
    }

    /** @param list<string> $seiten Prüft die Anzahl und ersetzt die Liste in einem Schritt */
    public static function schreiben(string $datei, array $seiten, array $bilder): void
    {
        if (count($seiten) < self::MINDESTENS) {
            throw new RuntimeException('Nur '.count($seiten).' Seiten gefunden. Die bisherige Liste bleibt gültig.');
        }
        $json = json_encode(
            array_values(array_unique(array_merge($seiten, $bilder))),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
        $temporary = $datei.'.neu';
        if (file_put_contents($temporary, $json) !== strlen($json) || ! rename($temporary, $datei)) {
            @unlink($temporary);
            throw new RuntimeException('Die Liste konnte nicht geschrieben werden.');
        }
    }

    private static function ausAdresse(string $href, string $host): ?string
    {
        $parts = parse_url($href);
        if (! is_array($parts) || (isset($parts['host']) && strcasecmp($parts['host'], $host) !== 0)) {
            return null;
        }
        parse_str($parts['query'] ?? '', $query);
        $path = $parts['path'] ?? '';
        if ($query === [] && str_starts_with($path, '/index.php/')) {
            return self::titel(rawurldecode(substr($path, strlen('/index.php/'))));
        }
        // Jeder weitere Parameter (action, oldid, redlink …) ist ein Werkzeug und keine Seite.
        if (array_keys($query) !== ['title'] || ! is_string($query['title'])) {
            return null;
        }

        return self::titel($query['title']);
    }

    private static function titel(string $titel): ?string
    {
        $titel = trim(str_replace('_', ' ', explode('#', $titel)[0]), " \t:");

        return $titel === '' || preg_match('/^(Spezial|Special|Medium|Media)\s*:/i', $titel) ? null : $titel;
    }

    /**
     * @param  list<?string>  $titles
     * @return list<string>
     */
    private static function eindeutig(array $titles): array
    {
        return array_values(array_unique(array_filter($titles, static fn (?string $title): bool => $title !== null)));
    }
}

if (! class_exists(Maintenance::class)) {
    return;
}

final class MxOeffentlicheSeiten extends Maintenance
{
    public function __construct()
    {
        parent::__construct();
        $this->addDescription('Aktualisiert die Liste der öffentlichen Seiten.');
        $this->addOption('anzeigen', 'Liste nur ausgeben, nichts schreiben');
    }

    public function execute()
    {
        $host = (string) parse_url((string) $this->getConfig()->get('Server'), PHP_URL_HOST);
        $mainPage = Title::newMainPage()->getPrefixedText();
        $html = $this->api(['action' => 'parse', 'page' => $mainPage, 'prop' => 'text', 'disableeditsection' => 1])['parse']['text'] ?? '';
        // Das Rohergebnis ordnet Seiten nach ihrer Nummer, nicht fortlaufend.
        $sidebarPages = $this->api([
            'action' => 'query', 'titles' => 'MediaWiki:Sidebar', 'prop' => 'revisions', 'rvprop' => 'content', 'rvslots' => 'main',
        ])['query']['pages'] ?? [];
        $sidebar = reset($sidebarPages)['revisions'][0]['slots']['main']['content'] ?? '';
        $links = array_merge(
            [$mainPage],
            MxOeffentlicheLinks::ausHtml($html, $host),
            MxOeffentlicheLinks::ausMenue($sidebar, $host, static function (string $target): string {
                $message = wfMessage($target)->inContentLanguage();

                return $message->exists() ? $message->text() : $target;
            })
        );

        [$seiten, $bilder] = $this->vorhandene(array_values(array_unique($links)));
        if ($this->hasOption('anzeigen')) {
            $this->output(implode("\n", array_merge($seiten, $bilder))."\n");
        } else {
            $directory = dirname(__DIR__).'/tmp/maddraxikon-zugang';
            try {
                MxOeffentlicheLinks::schreiben("$directory/oeffentlich.json", $seiten, $bilder);
            } catch (RuntimeException $exception) {
                $this->fatalError($exception->getMessage());
            }
        }
        $this->output(count($seiten).' Seiten und '.count($bilder)." Bilder sind öffentlich.\n");

        return true;
    }

    /**
     * Lässt fehlende Seiten weg und ergänzt Weiterleitungsziele und Bilder.
     *
     * @param  list<string>  $titles
     * @return array{list<string>, list<string>}
     */
    private function vorhandene(array $titles): array
    {
        $seiten = [];
        $bilder = [];
        foreach (array_chunk($titles, 50) as $batch) {
            $continue = [];
            do {
                $result = $this->api([
                    'action' => 'query', 'titles' => implode('|', $batch), 'redirects' => 1, 'prop' => 'images', 'imlimit' => 'max',
                ] + $continue);
                foreach ($result['query']['redirects'] ?? [] as $redirect) {
                    $seiten[] = $redirect['from'];
                }
                foreach ($result['query']['pages'] ?? [] as $page) {
                    if (! empty($page['missing']) || ! empty($page['invalid'])) {
                        continue;
                    }
                    $seiten[] = $page['title'];
                    foreach ($page['images'] ?? [] as $image) {
                        $bilder[] = $image['title'];
                    }
                }
                $continue = $result['continue'] ?? [];
            } while ($continue !== []);
        }

        return [array_values(array_unique($seiten)), array_values(array_unique($bilder))];
    }

    /** Die interne API bleibt zwischen MediaWiki-Versionen stabiler als Tabellen und Klassen. */
    private function api(array $parameters): array
    {
        $api = new ApiMain(new FauxRequest($parameters + ['formatversion' => 2]));
        $api->execute();

        return $api->getResult()->getResultData(null, ['Strip' => 'all']);
    }
}

$maintClass = MxOeffentlicheSeiten::class;

return $maintClass;
