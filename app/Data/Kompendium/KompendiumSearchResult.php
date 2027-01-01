<?php

declare(strict_types=1);

namespace App\Data\Kompendium;

/**
 * Eine Trefferseite der Kompendium-Suche.
 *
 * @phpstan-type SearchHit array{cycle: string, romanNr: string, title: string, serie: string, erstveroeffentlichtAm: string|null, erstveroeffentlichtAmFormatted: string|null, snippets: list<string>}
 */
final readonly class KompendiumSearchResult
{
    /**
     * @param  list<SearchHit>  $hits
     * @param  int  $total  Treffer nach Serienfilter, über alle Seiten
     * @param  array<array-key, int>  $serienCounts  Treffer je Serie, unabhängig vom Serienfilter
     */
    public function __construct(
        public array $hits,
        public int $total,
        public int $lastPage,
        public array $serienCounts,
        public bool $candidatesTruncated,
        public int $scannedCandidates,
        public string $searchMode,
        public ?int $durationMs,
    ) {}
}
