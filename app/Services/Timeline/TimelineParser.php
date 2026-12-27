<?php

namespace App\Services\Timeline;

use Illuminate\Support\Str;
use UnexpectedValueException;

/** Reads only the dated lists of the Jahreskalender. No wiki HTML reaches the reader. */
final class TimelineParser
{
    public const int START = -3500000000;

    public const int END = 2557;

    public const int IMPORT_END = 2556;

    public const array MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni',
        'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public static function century(int $year): int
    {
        return ($year < 0 ? -1 : 1) * (intdiv(abs($year) - 1, 100) + 1);
    }

    /** @return array<string,array<string,mixed>> */
    public function parse(int $page, string $title, string $content): array
    {
        $annual = preg_match('/^\d{4}$/D', $title) === 1;
        $article = ($annual || preg_match('/^\d+\. Jahrhundert$/', $title)) ? $this->date($title) : null;
        $date = $base = $article;
        $monthHeading = null;
        $world = null;
        $events = [];

        foreach (explode("\n", $content) as $line) {
            $line = trim($line);
            if (preg_match('/^==\s*([^=]+?)\s*==$/u', $line, $match)) {
                $heading = $match[1];
                $monthHeading = null;
                if ($heading === 'Quellen') {
                    $date = $base = null;
                } elseif ($annual && $article !== null) {
                    $base = $article;
                    $monthHeading = in_array($heading, self::MONTHS, true) ? $heading : null;
                    $date = $this->annualSection($heading, $article);
                } elseif ($article !== null && preg_match('/^(Anfang|Beginn|Mitte|Ende)(?: (?:des )?(?:(\d+)\. )?(?:Jht\.|Jahrhunderts?))?$/u', $heading, $part)) {
                    if (isset($part[2]) && (int) $part[2] !== $article['century']) {
                        throw new UnexpectedValueException("Falsches Jahrhundert in {$title}.");
                    }
                    $date = $base = $this->section($part[1] === 'Beginn' ? 'Anfang' : $part[1], $article);
                } else {
                    $date = $base = $this->date($heading);
                }

                continue;
            }
            if (preg_match('/^=== (.+) ===$/u', $line, $match) && $base !== null) {
                $section = trim($match[1]);
                if ($monthHeading !== null && in_array($section, ['Anfang', 'Mitte', 'Ende'], true)) {
                    $section .= ' '.$monthHeading;
                }
                if ($monthHeading !== null && $section === 'Weitere Ereignisse im '.$monthHeading) {
                    $section = $monthHeading;
                }
                $timeline = null;
                if ($annual && preg_match('/^(.+) \((aufgehobene|gültige) Zeitlinie\)$/u', $section, $parts)) {
                    $section = $parts[1];
                    $timeline = $parts[2];
                }
                $date = $this->section($section, $base, $world);
                if ($timeline !== null) {
                    $date['label'] .= ' ('.$timeline.' Zeitlinie)';
                }

                continue;
            }
            if (preg_match('/^==== ([^=]+) ====$/u', $line, $match) && isset($date['day'])) {
                // The regional lists on 8 February 2012 share a single day.
                $date['region'] = $this->plain($match[1]);

                continue;
            }
            if (str_starts_with($line, '==')) {
                throw new UnexpectedValueException("Unklare Überschrift in {$title}.");
            }
            if ($line === '}}') {
                $world = null;

                continue;
            }
            if (preg_match('/^\|Alternative Handlung\s*=\s*(\[\[[^]]+]])(?:\s*-\s*(.+))?$/u', $line, $match)) {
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

            $position = $date['year'] ?? $date['sortYear'] ?? $date['century'] * 100;
            if ($position >= self::START && $position <= self::IMPORT_END) {
                preg_match_all('/\[\[Quelle:[^]|]+\|([^]]+)]]/u', $line, $matches);
                $sources = array_values(array_unique(array_map($this->plain(...), $matches[1])));
                // Some calendar lists cite only the article itself. Never borrow the next item's issue.
                if (($annual || ($article['century'] ?? 0) >= 21) && $sources === [] && ! str_contains($line, '<small') && ! str_contains($line, 'Quelle:')) {
                    $sources = ['Maddraxikon'];
                }
                $body = $this->plain((string) preg_replace('~<small>.*?</small>|<ref>.*?</ref>~u', '', rtrim(substr($line, 2), '}')));
                $when = $date;
                if ($base !== null && preg_match('/^(\d{1,2}\. \p{L}+): (.+)$/u', $body, $prefix)) {
                    $when = $this->section($prefix[1], $base, $world);
                    $body = $prefix[2];
                } elseif ($annual && $base !== null && $date['day'] === null
                    && preg_match('/^Am (\d{1,2}\. (?:'.implode('|', self::MONTHS).')) (?!\d{4}\b)/u', $body, $prefix)) {
                    $when = $this->section($prefix[1], $base, $world);
                }
                $id = substr(hash('sha256', $page."\n".$world."\n".$body), 0, 20);
                if ($sources === [] || $body === '' || preg_match('/\[\[|{{|}}|]]/u', $body) || isset($events[$id])) {
                    throw new UnexpectedValueException("Eintrag oder Beleg in {$title} muss geprüft werden.");
                }
                $events[$id] = $when + [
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

    /** @param array<string,mixed> $article
     * @return array<string,mixed>
     */
    private function annualSection(string $heading, array $article): array
    {
        $year = $article['label'];
        if ($heading === 'ca. '.$year) {
            return $this->date($heading);
        }
        $period = (string) preg_replace('/^(Anfang|Mitte|Ende) '.$year.'$/u', '$1', $heading);
        $seasons = ['Frühjahr', 'Frühling', 'Frühsommer', 'Sommer', 'Spätsommer', 'Frühherbst', 'Herbst',
            'Spätherbst', 'Winteranfang', 'Winter', 'Ausgang des Winters'];
        $month = '(?:'.implode('|', self::MONTHS).')';
        $relative = preg_match('/^(?:(?:Anfang|Mitte|Ende)(?: '.$month.')?|Ab '.$month.'|'.$month.'(?:\/'.$month.')?)$/u', $period);
        if (! $relative && ! in_array($period, $seasons, true)) {
            throw new UnexpectedValueException("Unbekannter Zeitabschnitt in {$year}: {$heading}.");
        }

        return $this->section($period, $article);
    }

    /** @return array<string,mixed> */
    private function date(string $label): array
    {
        $sign = str_ends_with($label, ' v. Chr.') ? -1 : 1;
        $year = null;
        if (preg_match('/^(\d+)\. Jahrhundert(?: v\. Chr\.)?$/u', $label, $match)) {
            $century = $sign * (int) $match[1];
        } elseif (preg_match('/^(\d{3}0)er Jahre$/u', $label, $match)
            || preg_match('/^(\d{4}) bis (\d{4})$/u', $label, $match)
            || preg_match('/^zwischen (\d{4}) und (\d{4})$/u', $label, $match)) {
            $start = (int) $match[1];
            $end = (int) ($match[2] ?? $start + 9);
            $century = self::century($start);
            if ($start > $end || self::century($end) !== $century) {
                throw new UnexpectedValueException("Ungültiger Zeitraum: {$label}.");
            }
        } elseif (preg_match('/^(?:(?:ca\.|um|nach|vor|ab|bis) )?([\d.]+(?:,\d+)?)(?: (Mrd|Mio)\. Jahre)?(?: v\. Chr\.)?$/u', $label, $match)) {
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

        $date = compact('label', 'year', 'century') + ['month' => null, 'day' => null, 'section' => null];
        if (isset($start)) {
            $date['sortYear'] = $start;
        }

        return $date;
    }

    /** @param array<string,mixed> $base
     * @return array<string,mixed>
     */
    private function section(string $section, array $base, ?string $world = null): array
    {
        $base['section'] = $section;
        if ($base['year'] === null && $base['century'] > 0 && $section === 'Anfang' && $base['century'] * 100 > self::IMPORT_END) {
            $base['sortYear'] = $base['century'] * 100 - 99;
        }
        if ($base['year'] === null && in_array($section, ['Mitte', 'Ende'], true)) {
            $base['sortYear'] = $base['century'] * 100 - ($section === 'Mitte' ? 50 : 0);
        }
        if (preg_match('/^(\d{1,2})\. (\p{L}+)$/u', $section, $match) && preg_match('/^\d+(?: v\. Chr\.)?$/', $base['label'])) {
            $month = array_search($match[2], self::MONTHS, true);
            $day = (int) $match[1];
            // MX 321 explicitly dates the cemetery encounter to 30 February after the calendar reform.
            $reformed = $world === 'Vierter-Weltkrieg-Welt' && $base['year'] >= 2017 && $month === 2 && in_array($day, [29, 30], true);
            if ($month === false || (! $reformed && ! checkdate($month, $day, abs($base['year'])))) {
                throw new UnexpectedValueException("Ungültiges Tagesdatum: {$section}.");
            }
            $base['month'] = $month;
            $base['day'] = $day;
            $base['label'] = $day.'. '.$match[2].' '.$base['label'];
        } elseif (preg_match('/^\d{4}$/D', $base['label']) || preg_match('/\d|'.implode('|', self::MONTHS).'/u', $section)
            || in_array($section, ['Anfang', 'Mitte', 'Ende'], true)) {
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
