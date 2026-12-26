<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class KompendiumSearchAnalyticsService
{
    public const array SOURCES = [
        'search_submit' => 'Suchstart',
        'filter_change' => 'Filter geändert',
        'sort_change' => 'Sortierung geändert',
        'api_search' => 'API-Suche',
        'other' => 'Sonstige',
    ];

    public const array OUTCOMES = [
        'hits' => 'Mit Treffern',
        'empty' => 'Ohne Treffer',
        'invalid' => 'Ungültige Eingabe',
        'error' => 'Technischer Fehler',
    ];

    /** Only fixed categories and counts may enter the statistics, including on import. */
    public static function counters(
        string $source,
        int $resultsCount,
        string $status,
        string $searchMode,
        ?int $durationMs,
    ): array {
        return [
            'source' => isset(self::SOURCES[$source]) ? $source : 'other',
            'outcome' => match ($status) {
                'ok' => $resultsCount > 0 ? 'hits' : 'empty',
                'no_positive_operands' => 'invalid',
                default => 'error',
            },
            'total' => 1,
            'hybrid' => (int) ($searchMode === 'hybrid'),
            'slow' => (int) ($durationMs >= 1000),
        ];
    }

    public function record(
        string $source,
        int $resultsCount,
        string $status = 'ok',
        string $searchMode = 'lexical',
        ?int $durationMs = null,
    ): void {
        $row = self::counters($source, $resultsCount, $status, $searchMode, $durationMs);
        $row['day'] = today()->toDateString();

        $updates = ['total' => DB::raw('total + 1')];
        if ($row['hybrid']) {
            $updates['hybrid'] = DB::raw('hybrid + 1');
        }
        if ($row['slow']) {
            $updates['slow'] = DB::raw('slow + 1');
        }

        DB::table('kompendium_search_counters')->upsert([$row], ['day', 'source', 'outcome'], $updates);
    }

    public function report(string $from, string $to, string $source, string $outcome): array
    {
        $rows = DB::table('kompendium_search_counters')
            ->when($from !== '', fn ($query) => $query->where('day', '>=', $from))
            ->when($to !== '', fn ($query) => $query->where('day', '<=', $to))
            ->when($source !== '', fn ($query) => $query->where('source', $source))
            ->when($outcome !== '', fn ($query) => $query->where('outcome', $outcome))
            ->orderBy('day')
            ->get();

        return [
            'total' => $rows->sum('total'),
            'hybrid' => $rows->sum('hybrid'),
            'slow' => $rows->sum('slow'),
            'outcomes' => $rows->groupBy('outcome')->map(fn (Collection $group) => $group->sum('total')),
            'sources' => $rows->groupBy('source')->map(fn (Collection $group) => $group->sum('total'))->sortDesc(),
            'days' => $rows->groupBy('day')->map(fn (Collection $group) => $group->sum('total')),
        ];
    }

    public function resetAll(): void
    {
        DB::table('kompendium_search_counters')->delete();
    }
}
