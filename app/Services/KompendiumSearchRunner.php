<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Kompendium\KompendiumSearchQuery;
use App\Data\Kompendium\KompendiumSearchResult;
use App\Support\KompendiumRomanPath;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ablauf der Kompendium-Suche von der Eingabe bis zur Trefferseite, gemeinsam
 * für die Livewire-Suche und die JSON-Schnittstelle. Zugangsprüfung und
 * Statistik bleiben Aufgabe der Aufrufer.
 */
final readonly class KompendiumSearchRunner
{
    private const int PER_PAGE = 5;

    public function __construct(
        private KompendiumSearchService $searchService,
        private KompendiumSearchSorter $sorter,
        private KompendiumSnippetExtractor $snippetExtractor,
    ) {}

    public function prepare(string $input): KompendiumSearchQuery
    {
        $parsed = $this->searchService->parseSearchQuery(mb_strtolower(trim($input)));

        if (! $this->searchService->hasPositiveOperands($parsed)) {
            return new KompendiumSearchQuery($parsed, hasPositiveOperands: false);
        }

        return new KompendiumSearchQuery(
            $parsed,
            hasPositiveOperands: true,
            indexQuery: $this->searchService->buildTntSearchQuery($parsed),
            searchMode: $this->searchService->searchModeFor($parsed),
        );
    }

    /**
     * @param  array<int|string>  $selectedSerien  leer bedeutet alle Serien
     */
    public function run(KompendiumSearchQuery $query, array $selectedSerien, string $sort, string $direction, int $page): KompendiumSearchResult
    {
        $engineResult = match (true) {
            $query->requiresFullTextScan() => ['paths' => $this->searchService->allIndexedPaths()],
            $query->searchMode === 'hybrid' => $this->searchService->searchWithContext($query->indexQuery, $query->parsed),
            default => $this->searchService->search($query->indexQuery),
        };
        $paths = array_values(array_filter(
            $engineResult['paths'] ?? $engineResult['ids'] ?? [],
            $this->isAllowedPath(...),
        ));

        // Als Array-Schlüssel wird "2012" zur Zahl. Der Zugriff über den Schlüssel
        // findet die Serie deshalb unabhängig vom Typ, in_array(..., true) nicht.
        $selectedLookup = array_fill_keys($selectedSerien, true);
        $isSelected = fn (string $path): bool => $selectedLookup === [] || isset($selectedLookup[KompendiumRomanPath::serie($path)]);

        $textCache = [];
        $candidatesTruncated = false;
        $scannedCandidates = 0;

        if ($query->requiresTextCheck()) {
            $budget = $this->searchService->postFilterBudget();
            [
                'matchedPaths' => $paths,
                'textCache' => $textCache,
                'candidatesTruncated' => $candidatesTruncated,
                'scannedCandidates' => $scannedCandidates,
            ] = $this->searchService->postFilterResultPaths(
                $paths,
                $query->parsed,
                $this->loadText(...),
                $this->sorter->needsFullPostFilter($sort, $direction) ? PHP_INT_MAX : ($page + 1) * self::PER_PAGE,
                $budget['initialBatchSize'],
                $budget['maxCandidatesPerRequest'],
                $budget['batchGrowthFactor'],
                $isSelected,
            );
        }

        $serienCounts = array_count_values(array_map(KompendiumRomanPath::serie(...), $paths));

        ['paths' => $paths, 'metadata' => $metadata] = $this->sorter->orderPathsWithMetadata(
            array_values(array_filter($paths, $isSelected)),
            $sort,
            $direction,
        );

        return new KompendiumSearchResult(
            hits: $this->buildHits(array_slice($paths, ($page - 1) * self::PER_PAGE, self::PER_PAGE), $query, $textCache, $metadata),
            total: count($paths),
            lastPage: $this->lastPage(count($paths), $page, $candidatesTruncated),
            serienCounts: $serienCounts,
            candidatesTruncated: $candidatesTruncated,
            scannedCandidates: $scannedCandidates,
            searchMode: $engineResult['mode'] ?? 'lexical',
            durationMs: isset($engineResult['duration_ms']) ? (int) $engineResult['duration_ms'] : null,
        );
    }

    /**
     * @param  list<string>  $paths
     * @param  array<string, string>  $textCache  bei der Textprüfung bereits geladene Romantexte
     * @param  array<string, array{erstveroeffentlichtAm: string|null, erstveroeffentlichtAmFormatted: string|null, serie: string, romanNrSort: int}>  $metadata
     * @return list<array{cycle: string, romanNr: string, title: string, serie: string, erstveroeffentlichtAm: string|null, erstveroeffentlichtAmFormatted: string|null, snippets: list<string>}>
     */
    private function buildHits(array $paths, KompendiumSearchQuery $query, array $textCache, array $metadata): array
    {
        $highlightTerms = $this->snippetExtractor->highlightTerms($query->positiveOperands());
        $snippetLimit = (int) config('kompendium.snippets_per_novel', 10) ?: 10;
        $hits = [];

        foreach ($paths as $path) {
            $text = $textCache[$path] ?? $this->loadText($path);

            if ($text === null) {
                // Der Index kann Dateien nennen, die inzwischen gelöscht sind.
                Log::info("Kompendium: Datei nicht gefunden, überspringe: '{$path}'");

                continue;
            }

            $roman = KompendiumRomanPath::parse($path);

            if (! $roman->hasExpectedFilename) {
                Log::warning("Kompendium: Dateiname '{$roman->title}' entspricht nicht dem erwarteten Format '001 - Titel'.");
            }

            $hits[] = [
                'cycle' => KompendiumService::SERIEN[$roman->serie] ?? Str::title(str_replace('-', ' ', $roman->serie)),
                'romanNr' => $roman->romanNr,
                'title' => $roman->title,
                'serie' => $roman->serie,
                'erstveroeffentlichtAm' => $metadata[$path]['erstveroeffentlichtAm'] ?? null,
                'erstveroeffentlichtAmFormatted' => $metadata[$path]['erstveroeffentlichtAmFormatted'] ?? null,
                'snippets' => $this->snippetExtractor->extract($text, $highlightTerms, $snippetLimit),
            ];
        }

        return $hits;
    }

    /**
     * Nach einer abgebrochenen Textprüfung ist die Trefferzahl nur eine Untergrenze.
     * Ist die aktuelle Seite voll, muss deshalb eine weitere erreichbar bleiben.
     */
    private function lastPage(int $total, int $page, bool $candidatesTruncated): int
    {
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));

        if (! $candidatesTruncated) {
            return $lastPage;
        }

        return max($lastPage, $total >= $page * self::PER_PAGE ? $page + 1 : $page);
    }

    private function isAllowedPath(string $path): bool
    {
        if (KompendiumRomanPath::isAllowed($path)) {
            return true;
        }

        Log::warning("Kompendium: Unzulässiger Pfad aus dem Suchindex abgelehnt: '{$path}'");

        return false;
    }

    private function loadText(string $path): ?string
    {
        $disk = Storage::disk('private');

        return $disk->exists($path) ? $disk->get($path) : null;
    }
}
