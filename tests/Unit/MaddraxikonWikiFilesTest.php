<?php

declare(strict_types=1);

namespace Tests\Unit;

use MxOeffentlicheLinks;
use RuntimeException;
use Symfony\Component\Process\Process;

const WIKI_FILES = __DIR__.'/../../deploy/maddraxikon/';

/** @return array<string, mixed> Einstellungen, die zugang.php im gewünschten Modus hinterlässt */
function wikiSettings(string $mode, array $server = [], array $cookies = [], string $entryPoint = 'index'): array
{
    $root = sys_get_temp_dir().'/mx-zugang-'.bin2hex(random_bytes(6));
    mkdir($root.'/wiki', 0700, true);
    mkdir($root.'/tmp/maddraxikon-zugang', 0700, true);
    file_put_contents($root.'/wiki/zugang.php', str_replace("\$mxMode = 'aus';", "\$mxMode = '{$mode}';", (string) file_get_contents(WIKI_FILES.'zugang.php')));
    file_put_contents($root.'/tmp/maddraxikon-zugang/probe-cookie', str_repeat('a', 40)."\n");
    file_put_contents($root.'/tmp/maddraxikon-zugang/vereinswebsite-ips.php', "<?php return ['192.0.2.10', '2001:db8::10'];");
    file_put_contents($root.'/tmp/maddraxikon-zugang/oeffentlich.json', '["Portal:Figuren"]');
    $script = 'define("MEDIAWIKI", true); define("MW_ENTRY_POINT", '.var_export($entryPoint, true).');'
        .'$_SERVER = '.var_export($server + ['REMOTE_ADDR' => '198.51.100.1', 'REQUEST_URI' => '/index.php'], true).';'
        .'$_COOKIE = '.var_export($cookies, true).';'
        .'$wgGroupPermissions = ["*" => ["read" => true], "user" => ["read" => true]]; $wgWhitelistRead = false;'
        .'require '.var_export($root.'/wiki/zugang.php', true).';'
        .'echo json_encode(["groups" => $wgGroupPermissions, "public" => $wgWhitelistRead, "add" => $wgAddGroups]);';
    $process = new Process([PHP_BINARY, '-r', $script]);
    $process->mustRun();
    (new Process(['rm', '-r', $root]))->mustRun();

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

beforeEach(function (): void {
    require_once WIKI_FILES.'oeffentliche-seiten.php';
});

test('the files are valid and switched off in the repository', function (): void {
    foreach (['zugang.php', 'oeffentliche-seiten.php'] as $file) {
        (new Process([PHP_BINARY, '-l', WIKI_FILES.$file]))->mustRun();
    }
    (new Process(['bash', '-n', WIKI_FILES.'pruefung.sh']))->mustRun();

    expect((string) file_get_contents(WIKI_FILES.'zugang.php'))->toContain("\$mxMode = 'aus';")
        ->and((string) file_get_contents(WIKI_FILES.'htaccess-zugang.conf'))->toContain('GEHEIMER_WERT')->toContain('ADRESSEN_AUS_BOT_SCHUTZ');
});

test('the wiki stays open for everyone unless the lock applies', function (string $mode, array $server, array $cookies, string $entryPoint): void {
    $settings = wikiSettings($mode, $server, $cookies, $entryPoint);

    expect($settings['groups']['*']['read'])->toBeTrue()
        ->and($settings['public'])->toBeFalse()
        ->and($settings['groups']['monatskarte']['read'])->toBeTrue()
        ->and($settings['groups']['wiki-autor']['edit'])->toBeTrue()
        ->and($settings['add']['zugangsdienst'])->toBe(['monatskarte', 'wiki-autor']);
})->with([
    'off' => ['aus', [], ['mxZugangProbe' => str_repeat('a', 40)], 'index'],
    'probe without cookie' => ['probe', [], [], 'index'],
    'probe with a wrong cookie' => ['probe', [], ['mxZugangProbe' => 'falsch'], 'index'],
    'club website' => ['an', ['REMOTE_ADDR' => '192.0.2.10'], [], 'api'],
    'club website over ipv6' => ['an', ['REMOTE_ADDR' => '2001:0db8:0:0::10'], [], 'api'],
    'account linking' => ['an', ['REQUEST_URI' => '/rest.php/oauth2/authorize?client_id=1'], [], 'rest'],
    'maintenance scripts' => ['an', [], [], 'cli'],
]);

test('the lock closes reading and editing but keeps the public list', function (string $mode, array $server, array $cookies): void {
    $settings = wikiSettings($mode, $server, $cookies);

    foreach (['*', 'user'] as $group) {
        expect(array_filter($settings['groups'][$group]))->toBe([]);
    }
    expect($settings['public'])->toContain('Hauptseite', 'Spezial:Anmelden', 'Portal:Figuren')
        ->not->toContain('Spezial:Spezialseiten')
        ->and($settings['groups']['monatskarte']['read'])->toBeTrue();
})->with([
    'on' => ['an', [], []],
    'probe with cookie' => ['probe', [], ['mxZugangProbe' => str_repeat('a', 40)]],
    'forged client headers' => ['an', ['HTTP_X_FORWARDED_FOR' => '192.0.2.10', 'HTTP_USER_AGENT' => 'OMXFC-Vereinswebsite/1.0'], []],
    'invalid address' => ['an', ['REMOTE_ADDR' => 'unbekannt'], []],
    'other rest path' => ['an', ['REQUEST_URI' => '/rest.php/v1/page/Aruula?x=/rest.php/oauth2/authorize'], []],
]);

test('links of the main page become public titles', function (): void {
    $html = <<<'HTML'
        <p><a href="/index.php?title=Portal:Figuren" title="Portal:Figuren">Figuren</a>
        <a href="/index.php?title=Maddrax-Heftromane#Zyklen">Hefte</a>
        <a href="/index.php?title=Die_Gr%C3%BCne_Flamme">Grüne Flamme</a>
        <a href="https://de.maddraxikon.com/index.php?title=Portal:Orte">Orte</a>
        <a href="/index.php/Portal:Technik">Technik</a>
        <a href="/index.php?title=Portal:Figuren">noch einmal</a>
        <a class="new" href="/index.php?title=Fehlt&amp;action=edit&amp;redlink=1">fehlt</a>
        <a href="/index.php?title=Aruula&amp;action=history">Verlauf</a>
        <a href="/index.php?title=Spezial:Spezialseiten">Spezialseiten</a>
        <a href="/index.php?title=Special:Browse/Aruula">Durchsuchen</a>
        <a href="https://example.org/index.php?title=Fremd">Fremd</a>
        <a href="/images/a/ab/Bild.jpg">Bild</a><a href="#oben">oben</a><a>ohne Ziel</a></p>
        HTML;

    expect(MxOeffentlicheLinks::ausHtml($html, 'de.maddraxikon.com'))
        ->toBe(['Portal:Figuren', 'Maddrax-Heftromane', 'Die Grüne Flamme', 'Portal:Orte', 'Portal:Technik']);
});

test('menu entries become public titles without tools', function (): void {
    $sidebar = "* navigation\n** mainpage|mainpage-description\n** Portal:Romane|Romane\n**recentchanges-url|recentchanges\n"
        ."** Spezial:Zufällige Seite|Zufall\n** https://de.maddraxikon.com/index.php?title=Hilfe:Erste_Schritte|Hilfe\n"
        ."** https://example.org/|Extern\n* SEARCH\n* TOOLBOX\n";
    $messages = ['mainpage' => 'Hauptseite', 'recentchanges-url' => 'Special:RecentChanges'];

    expect(MxOeffentlicheLinks::ausMenue($sidebar, 'de.maddraxikon.com', fn (string $key): string => $messages[$key] ?? $key))
        ->toBe(['Hauptseite', 'Portal:Romane', 'Hilfe:Erste Schritte']);
});

test('a suspiciously short list never replaces the current one', function (): void {
    $file = tempnam(sys_get_temp_dir(), 'mx-liste');
    file_put_contents($file, '["Hauptseite"]');
    $pages = array_map(fn (int $number): string => "Seite {$number}", range(1, 20));

    expect(fn () => MxOeffentlicheLinks::schreiben($file, array_slice($pages, 1), ['Datei:A.jpg', 'Datei:B.jpg']))
        ->toThrow(RuntimeException::class, 'Nur 19 Seiten')
        ->and(file_get_contents($file))->toBe('["Hauptseite"]');

    MxOeffentlicheLinks::schreiben($file, $pages, ['Datei:Grün.jpg']);
    expect(json_decode((string) file_get_contents($file), true))->toBe([...$pages, 'Datei:Grün.jpg'])
        ->and(file_exists($file.'.neu'))->toBeFalse();
    unlink($file);
});
