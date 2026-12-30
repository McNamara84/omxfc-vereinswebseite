<?php

namespace App\Services\Timeline;

use Illuminate\Support\Str;

final class TimelineWindow
{
    public const array LEVELS = ['epoche' => 'Epochen', 'jahrhundert' => 'Jahrhunderte', 'jahr' => 'Jahre', 'monat' => 'Monate'];

    private const int SIZE = 10;

    public static function year(int $year): string
    {
        return number_format(abs($year), 0, ',', abs($year) > 9999 ? '.' : '').($year < 0 ? ' v. Chr.' : '');
    }

    public static function endLabel(?int $throughYear): string
    {
        return $throughYear === null ? '10. Jahrhundert' : self::year($throughYear);
    }

    /** @param array<string,mixed> $event */
    public static function anchor(array $event): int
    {
        return $event['year'] ?? ($event['century'] < 0 ? $event['century'] * 100 : ($event['century'] - 1) * 100 + 1);
    }

    /** @param array<string,mixed> $event */
    private function matches(array $event, string $query): bool
    {
        $text = implode(' ', [$event['title'], $event['text'], $event['label'], $event['world'], $event['region'] ?? '', implode(' ', $event['sources'])]);

        return str_contains($this->normalize($text), $query);
    }

    private function normalize(string $text): string
    {
        return Str::lower((string) preg_replace('/[\s’\']/u', '', $text));
    }

    /** @param array<string,array<string,mixed>> $events
     * @param  array<string,mixed>  $input
     * @return array<string,mixed>
     */
    public function build(array $events, array $input, ?int $throughYear = null): array
    {
        $level = $input['stufe'] ?? 'epoche';
        // A dated alternative may be listed above January. Keep the narrative order within each day.
        uasort($events, static function ($a, $b) use ($level): int {
            $byYear = ($a['sortYear'] ?? self::anchor($a)) <=> ($b['sortYear'] ?? self::anchor($b));

            return $byYear !== 0 || $level !== 'monat' ? $byYear : [$a['month'], $a['day']] <=> [$b['month'], $b['day']];
        });
        $detail = $input['ereignis'] ?? null;
        abort_if($detail !== null && ! isset($events[$detail]), 404);
        $key = $input['auswahl'] ?? $detail ?? '';
        $anchor = $events[$key] ?? reset($events);
        $year = (int) ($input['jahr'] ?? self::anchor($anchor));
        $century = TimelineParser::century($year);
        $month = (int) ($input['monat'] ?? $anchor['month'] ?? 1);
        $query = trim($input['q'] ?? '');
        $list = $query !== '' || ! empty($input['liste']);
        $term = $this->normalize($query);

        $filtered = array_filter($events, fn ($event) => $query !== '' ? $this->matches($event, $term) : match ($level) {
            'epoche' => $event['level'] === 1,
            'jahrhundert' => $event['century'] === $century && $event['level'] <= 2,
            'jahr' => $event['year'] === $year && $event['level'] <= 3,
            'monat' => $event['year'] === $year && $event['month'] === $month && $event['day'] !== null,
        });

        $total = count($filtered);
        $lastPage = max(1, (int) ceil($total / self::SIZE));
        $offset = array_search($key, array_keys($filtered), true);
        $page = min((int) ($input['seite'] ?? intdiv((int) $offset, self::SIZE) + 1), $lastPage);
        $cards = array_slice($filtered, ($page - 1) * self::SIZE, self::SIZE, true);
        $selected = isset($cards[$key]) ? $key : array_key_first($cards);
        $index = (int) array_search($selected, array_keys($cards), true);
        $focus = $cards[$selected ?? ''] ?? null;
        $from = $century < 0 ? $century * 100 : $century * 100 - 99;
        $lastYear = $throughYear !== null && $throughYear >= $from ? $throughYear : TimelineParser::END;
        $until = min($lastYear, $from + 99);
        $heading = match ($level) {
            'epoche' => 'Alle Epochen',
            'jahrhundert' => abs($century).'. Jahrhundert'.($century < 0 ? ' v. Chr.' : ''),
            'jahr' => self::year($year),
            'monat' => TimelineParser::MONTHS[$month].' '.self::year($year),
        };
        $range = match ($level) {
            'epoche' => '3,5 Mrd. Jahre v. Chr. – '.self::endLabel($throughYear),
            'jahrhundert' => self::year($from).' – '.self::year($until),
            default => $total.' '.($total === 1 ? 'Ereignis' : 'Ereignisse'),
        };

        $params = array_filter([
            'stufe' => $level, 'jahr' => $year, 'monat' => $month, 'auswahl' => $selected,
            'liste' => $input['liste'] ?? null, 'entwurf' => $input['entwurf'] ?? null,
        ]);
        if ($level === 'epoche' && $focus !== null && $query === '') {
            $params['jahr'] = self::anchor($focus);
            $params['monat'] = $focus['month'] ?? 1;
        }
        // A century-only entry does not imply a date on its first day or even its first year.
        // Prefer the requested year, then a documented year within the selected century.
        $targetYear = $focus['year'] ?? $year;
        if ($level === 'jahrhundert' && ($focus['year'] ?? null) === null) {
            $dated = array_filter($events, fn ($event) => $event['century'] === $century && $event['year'] !== null);
            if ($dated && ! in_array($year, array_column($dated, 'year'), true)) {
                $targetYear = reset($dated)['year'];
            }
        }
        $zoom = [];
        foreach (array_keys(self::LEVELS) as $target) {
            $zoom[$target] = array_replace($params, ['stufe' => $target]);
            if ($target !== $level) {
                $zoom[$target]['jahr'] = $targetYear;
                $zoom[$target]['monat'] = $focus['month'] ?? 1;
                if ($target === 'monat' && ($focus['day'] ?? null) === null) {
                    foreach ($events as $event) {
                        if ($event['year'] === $zoom[$target]['jahr'] && $event['day'] !== null) {
                            $zoom[$target]['monat'] = $event['month'];
                            break;
                        }
                    }
                }
            }
        }
        $navigation = $this->neighbours($level, $params, $events, $cards, $index);
        $state = $params + ['seite' => $page, 'q' => $query];

        return compact('level', 'year', 'month', 'query', 'list', 'total', 'page', 'lastPage', 'cards', 'selected',
            'index', 'heading', 'range', 'params', 'zoom', 'navigation', 'state', 'detail')
            + ['event' => $events[$detail ?? ''] ?? null, 'levels' => self::LEVELS, 'months' => TimelineParser::MONTHS];
    }

    /** @return array<string,array|null> */
    private function neighbours(string $level, array $params, array $events, array $cards, int $index): array
    {
        $targets = ['prev' => null, 'next' => null];
        if ($level === 'epoche') {
            foreach (['prev' => -1, 'next' => 1] as $direction => $offset) {
                $id = array_keys($cards)[$index + $offset] ?? null;
                if ($id !== null) {
                    $targets[$direction] = ['name' => $cards[$id]['title'], 'params' => array_replace($params, [
                        'auswahl' => $id, 'jahr' => self::anchor($cards[$id]), 'monat' => $cards[$id]['month'] ?? 1,
                    ])];
                }
            }

            return $targets;
        }

        $year = $params['jahr'];
        $month = $params['monat'];
        $century = TimelineParser::century($year);
        foreach ($events as $event) {
            $target = self::anchor($event);
            $delta = match ($level) {
                'jahrhundert' => $event['level'] <= 2 ? $event['century'] - $century : 0,
                'jahr' => $event['year'] !== null && $event['level'] <= 3 ? $target - $year : 0,
                'monat' => $event['day'] !== null ? ($target - $year) * 12 + $event['month'] - $month : 0,
            };
            if ($delta === 0) {
                continue;
            }
            $name = match ($level) {
                'jahrhundert' => abs($event['century']).'. Jahrhundert'.($target < 0 ? ' v. Chr.' : ''),
                'jahr' => self::year($target),
                'monat' => TimelineParser::MONTHS[$event['month']].' '.self::year($target),
            };
            $targets[$delta < 0 ? 'prev' : 'next'] = [
                'name' => $name,
                'params' => array_replace($params, ['auswahl' => null, 'jahr' => $target, 'monat' => $event['month'] ?? 1]),
            ];
            if ($delta > 0) {
                break;
            }
        }

        return $targets;
    }
}
