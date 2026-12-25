<?php

namespace App\Services\Timeline;

use Illuminate\Support\Str;
use UnexpectedValueException;

/** Reads only the dated lists of the Jahreskalender. No wiki HTML reaches the reader. */
final class TimelineParser
{
    public const int START = -3500000000;

    public const int END = 2557;

    public const int IMPORT_END = 1000;

    public const array MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
        'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public static function century(int $year): int
    {
        return ($year < 0 ? -1 : 1) * (intdiv(abs($year) - 1, 100) + 1);
    }

    /** @return array<string,array<string,mixed>> */
    public function parse(int $page, string $title, string $content): array
    {
        $base = preg_match('/^\d+\. Jahrhundert$/', $title) ? $this->date($title) : null;
        $date = $base;
        $world = null;
        $events = [];

        foreach (explode("\n", $content) as $line) {
            $line = trim($line);
            if (preg_match('/^== ([^=]+) ==$/u', $line, $match)) {
                $date = $base = $this->date(trim($match[1]));

                continue;
            }
            if (preg_match('/^=== (.+) ===$/u', $line, $match) && $base !== null) {
                $date = $this->section(trim($match[1]), $base);

                continue;
            }
            if ($line === '}}') {
                $world = null;

                continue;
            }
            if (preg_match('/^\|Alternative Handlung\s*=\s*\[\[([^]]+)]](?:\s*-\s*(.+))?$/u', $line, $match)) {
                $world = $this->plain($match[1]);
                if (! isset($match[2])) {
                    continue;
                }
                $line = '* '.$match[2];
            }
            if (! str_starts_with($line, '*')) {
                continue;
            }
            if ($date === null || ! str_starts_with($line, '* ')) {
                throw new UnexpectedValueException("Unklare zeitliche Zuordnung in {$title}.");
            }

            $position = $date['year'] ?? $date['century'] * 100;
            if ($position >= self::START && $position <= self::IMPORT_END) {
                preg_match_all('/\[\[Quelle:[^]|]+\|([^]]+)]]/u', $line, $matches);
                $sources = array_values(array_unique(array_map($this->plain(...), $matches[1])));
                $body = $this->plain((string) preg_replace('~<small>.*?</small>~u', '', rtrim(substr($line, 2), '}')));
                $id = substr(hash('sha256', $page."\n".$world."\n".$body), 0, 20);
                if ($sources === [] || $body === '' || preg_match('/\[\[|{{|}}|]]/u', $body) || isset($events[$id])) {
                    throw new UnexpectedValueException("Eintrag oder Beleg in {$title} muss geprüft werden.");
                }
                $events[$id] = $date + [
                    'page' => $page, 'world' => $world, 'sources' => $sources,
                    'text' => $body, 'title' => Str::limit($body, 52, '…', preserveWords: true),
                    'level' => $date['year'] === null ? 2 : 3, 'preview' => false,
                ];
            }
            if (str_ends_with($line, '}}')) {
                $world = null;
            }
        }
        if ($events === [] || $world !== null) {
            throw new UnexpectedValueException("Unvollständiger Zeitartikel: {$title}.");
        }

        return $events;
    }

    /** @return array<string,mixed> */
    private function date(string $label): array
    {
        $sign = str_ends_with($label, ' v. Chr.') ? -1 : 1;
        $year = null;
        if (preg_match('/^(\d+)\. Jahrhundert(?: v\. Chr\.)?$/u', $label, $match)) {
            $century = $sign * (int) $match[1];
        } elseif (preg_match('/^(?:(?:ca\.|um|nach|vor) )?([\d.]+(?:,\d+)?)(?: (Mrd|Mio)\. Jahre)?(?: v\. Chr\.)?$/u', $label, $match)) {
            $scale = match ($match[2] ?? '') {
                'Mrd' => 1000000000,
                'Mio' => 1000000,
                default => 1,
            };
            $year = $sign * (int) round((float) str_replace(['.', ','], ['', '.'], $match[1]) * $scale);
            $century = self::century($year);
        } else {
            throw new UnexpectedValueException("Unbekannte Datierung: {$label}.");
        }
        if ($year === 0 || $century === 0) {
            throw new UnexpectedValueException('Es gibt kein Jahr null.');
        }

        return compact('label', 'year', 'century') + ['month' => null, 'day' => null, 'section' => null];
    }

    /** @param array<string,mixed> $base
     * @return array<string,mixed>
     */
    private function section(string $section, array $base): array
    {
        $base['section'] = $section;
        if (preg_match('/^(\d{1,2})\. (\p{L}+)$/u', $section, $match) && preg_match('/^\d+(?: v\. Chr\.)?$/', $base['label'])) {
            $month = array_search($match[2], self::MONTHS, true);
            $day = (int) $match[1];
            if ($month === false || ! checkdate($month, $day, abs($base['year']))) {
                throw new UnexpectedValueException("Ungültiges Tagesdatum: {$section}.");
            }
            $base['month'] = $month;
            $base['day'] = $day;
            $base['label'] = $day.'. '.$match[2].' '.$base['label'];
        } elseif (preg_match('/\d|'.implode('|', self::MONTHS).'/u', $section)) {
            $base['label'] = $section.' '.$base['label'];
        }

        return $base;
    }

    private function plain(string $markup): string
    {
        $text = preg_replace('/\[\[(?:[^]|]+\|)?([^]]+)]]/u', '$1', $markup);
        $text = html_entity_decode(strip_tags(str_replace("''", '', (string) $text)), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
