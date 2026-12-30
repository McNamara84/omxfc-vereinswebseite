<?php

namespace App\Services;

use App\Models\KompendiumRoman;
use App\Models\RomanExcerpt;
use Illuminate\Support\Facades\Log;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\TypesenseEngine;
use Typesense\Exceptions\ObjectNotFound;

/**
 * Service für die Kompendium-Suche und Indexierung.
 *
 * Abstrahiert die Scout-Suchaufrufe und Index-Operationen für bessere Testbarkeit.
 */
class KompendiumSearchService
{
    public const int MAX_QUERY_LENGTH = 255;

    /** So viele Volltexte behält der Nachfilter höchstens im Speicher; weitere werden bei Bedarf neu gelesen. */
    public const int MAX_CACHED_TEXTS = 50;

    /**
     * @return array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}
     */
    private function emptySearchGroup(): array
    {
        return [
            'requiredTerms' => [],
            'requiredPhrases' => [],
            'excludedTerms' => [],
            'excludedPhrases' => [],
        ];
    }

    public function indexExists(): bool
    {
        $indexName = (new RomanExcerpt)->searchableAs();
        $driver = config('scout.driver');

        if ($driver === 'tntsearch') {
            return $this->legacyIndexExists($indexName);
        }

        if ($driver !== 'typesense') {
            return false;
        }

        $engine = app(EngineManager::class)->engine();

        if ($engine instanceof TypesenseEngine) {
            return $this->typesenseCollectionExists($engine, $indexName);
        }

        return false;
    }

    /**
     * Führt eine Volltextsuche in den Romantexten durch.
     *
     * @return array{total: int, paths: list<string>, raw: array<mixed>, mode: 'lexical', duration_ms: int}
     */
    public function search(string $query): array
    {
        return $this->executeSearch($query, 'lexical');
    }

    /**
     * Hybrid search is deliberately limited to simple positive queries. Queries
     * with phrases, OR or exclusions keep their exact lexical/post-filter semantics.
     *
     * @param  array<string, mixed>  $parsed
     * @return array{total: int, paths: list<string>, raw: array<mixed>, mode: 'lexical'|'hybrid', duration_ms: int}
     */
    public function searchWithContext(string $query, array $parsed): array
    {
        return $this->executeSearch($query, $this->searchModeFor($parsed));
    }

    /** @param array<string, mixed> $parsed */
    public function searchModeFor(array $parsed): string
    {
        $hasExclusions = ! empty($parsed['excludedTerms']) || ! empty($parsed['excludedPhrases']);

        if (
            config('kompendium.search.mode', 'lexical') !== 'hybrid'
            || config('kompendium.search.index_variant', 'lexical') !== 'hybrid'
            || config('scout.driver') !== 'typesense'
            || empty($parsed['hasPositiveOperands'])
            || ! empty($parsed['isPhraseSearch'])
            || ! empty($parsed['usesOrOperator'])
            || ! empty($parsed['usesNotOperator'])
            || ! empty($parsed['requiresFullTextScan'])
            || $hasExclusions
        ) {
            return 'lexical';
        }

        return 'hybrid';
    }

    /**
     * @param  'lexical'|'hybrid'  $mode
     * @return array{total: int, paths: list<string>, raw: array<mixed>, mode: 'lexical'|'hybrid', duration_ms: int}
     */
    private function executeSearch(string $query, string $mode): array
    {
        $startedAt = hrtime(true);
        $search = RomanExcerpt::search($query);

        if ($mode === 'hybrid') {
            $search->hybrid(
                textWeight: (float) config('kompendium.search.text_weight', 1),
                semanticWeight: (float) config('kompendium.search.semantic_weight', 2),
            );
        }

        $raw = $search->raw();

        return [
            'total' => $this->extractTotal($raw),
            'paths' => $this->extractPaths($raw),
            'raw' => $raw,
            'mode' => $mode,
            'duration_ms' => max(0, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
        ];
    }

    /**
     * Kandidaten für Anfragen, die der Index nicht eingrenzen kann (requiresFullTextScan).
     * Die Pfade sind noch keine Treffer und müssen durch postFilterResultPaths() laufen.
     *
     * @return list<string>
     */
    public function allIndexedPaths(): array
    {
        return array_values(KompendiumRoman::query()
            ->indexiert()
            ->orderBy('serie')
            ->orderBy('roman_nr')
            ->pluck('dateipfad')
            ->all());
    }

    /**
     * Zerlegt den Suchbegriff in Phrasen (in Anführungszeichen) und freie Begriffe.
     *
     * Beispiel: '"Matthew Drax" OR Abenteuer NOT Mutation'
     * → positive Operanden werden als ("Matthew Drax") OR (Abenteuer) gruppiert;
     *   NOT/-Ausschlüsse wirken global auf die gesamte Suchanfrage.
     *
     * @return array{
     *     groups: list<array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}>,
     *     phrases: list<string>,
     *     terms: list<string>,
     *     excludedPhrases: list<string>,
     *     excludedTerms: list<string>,
     *     isPhraseSearch: bool,
     *     usesOrOperator: bool,
     *     usesNotOperator: bool,
     *     hasPositiveOperands: bool,
     *     requiresFullTextScan: bool
     * }
     */
    public function parseSearchQuery(string $query): array
    {
        // Typografische Anführungszeichen zu geraden normalisieren
        $query = str_replace(["\u{201C}", "\u{201D}", "\u{201E}", "\u{00AB}", "\u{00BB}"], '"', $query);

        $groups = [];
        $currentGroup = $this->emptySearchGroup();
        $excludedPhrases = [];
        $excludedTerms = [];
        $usesOrOperator = false;
        $usesNotOperator = false;
        $negateNextOperand = false;

        preg_match_all('/-?"[^"]*"|-?\S+/u', $query, $matches);
        $tokens = $matches[0] ?? [];

        foreach ($tokens as $rawToken) {
            if (preg_match('/^or$/iu', $rawToken) === 1) {
                $usesOrOperator = true;

                if ($this->groupHasPositiveOperands($currentGroup)) {
                    $groups[] = $currentGroup;
                }

                $currentGroup = $this->emptySearchGroup();
                $negateNextOperand = false;

                continue;
            }

            if (preg_match('/^and$/iu', $rawToken) === 1) {
                continue;
            }

            if (preg_match('/^not$/iu', $rawToken) === 1) {
                $usesNotOperator = true;
                $negateNextOperand = true;

                continue;
            }

            $token = $rawToken;
            $isNegated = $negateNextOperand;
            $negateNextOperand = false;

            if (str_starts_with($token, '-')) {
                $usesNotOperator = true;
                $isNegated = true;
                $token = mb_substr($token, 1);
            }

            if ($token === '') {
                continue;
            }

            $isPhrase = str_starts_with($token, '"') && str_ends_with($token, '"');
            $value = $isPhrase
                ? trim(mb_substr($token, 1, -1))
                : trim($token);

            if (mb_strlen($value) < 2) {
                continue;
            }

            $normalizedValue = mb_strtolower($value);

            if ($isNegated) {
                $bucket = $isPhrase ? 'excludedPhrases' : 'excludedTerms';

                if (! in_array($normalizedValue, ${$bucket}, true)) {
                    ${$bucket}[] = $normalizedValue;
                }

                continue;
            }

            $bucket = match (true) {
                $isPhrase => 'requiredPhrases',
                default => 'requiredTerms',
            };

            if (! in_array($normalizedValue, $currentGroup[$bucket], true)) {
                $currentGroup[$bucket][] = $normalizedValue;
            }
        }

        if ($this->groupHasPositiveOperands($currentGroup)) {
            $groups[] = $currentGroup;
        }

        $phrases = [];
        $terms = [];

        foreach ($groups as $group) {
            $phrases = array_merge($phrases, $group['requiredPhrases']);
            $terms = array_merge($terms, $group['requiredTerms']);
        }

        $phrases = array_values(array_unique($phrases));
        $terms = array_values(array_unique($terms));
        $excludedPhrases = array_values(array_unique($excludedPhrases));
        $excludedTerms = array_values(array_unique($excludedTerms));

        return [
            'groups' => $groups,
            'phrases' => $phrases,
            'terms' => $terms,
            'excludedPhrases' => $excludedPhrases,
            'excludedTerms' => $excludedTerms,
            'isPhraseSearch' => count($phrases) > 0 || count($excludedPhrases) > 0,
            'usesOrOperator' => $usesOrOperator,
            'usesNotOperator' => $usesNotOperator,
            'hasPositiveOperands' => $this->hasPositiveOperands([
                'phrases' => $phrases,
                'terms' => $terms,
            ]),
            'requiresFullTextScan' => array_any($groups, fn (array $group): bool => ! $this->groupHasIndexableOperand($group)),
        ];
    }

    /**
     * Baut den TNTSearch-Query-String aus geparsten Phrasen und Begriffen.
     *
     * Alle Wörter (aus Phrasen aufgesplittet + freie Begriffe) werden als
     * Einzelwörter an TNTSearch gesendet, um die Kandidatenmenge zu maximieren.
     */
    public function buildTntSearchQuery(array $parsed): string
    {
        $allWords = [];

        foreach ($parsed['phrases'] as $phrase) {
            $allWords = array_merge($allWords, preg_split('/\s+/', $phrase));
        }

        $allWords = array_merge($allWords, $parsed['terms']);

        return implode(' ', array_unique(array_filter($allWords)));
    }

    /**
     * @param  array{phrases?: list<string>, terms?: list<string>}  $parsed
     */
    public function hasPositiveOperands(array $parsed): bool
    {
        return ! empty($parsed['phrases']) || ! empty($parsed['terms']);
    }

    /**
     * @param  array{
     *     groups?: list<array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}>,
     *     terms?: list<string>,
     *     phrases?: list<string>,
     *     excludedTerms?: list<string>,
     *     excludedPhrases?: list<string>
     * }  $parsed
     */
    public function matchesText(string $text, array $parsed): bool
    {
        if (! $this->hasPositiveOperands($parsed)) {
            return false;
        }

        // NOT bzw. ein führendes Minus wirken für die Kompendium-Suche global
        // über die gesamte Query, auch wenn die positiven Operanden in OR-Gruppen
        // organisiert werden.
        if ($this->containsExcludedOperands(
            $text,
            $parsed['excludedTerms'] ?? [],
            $parsed['excludedPhrases'] ?? [],
        )) {
            return false;
        }

        $groups = $parsed['groups'] ?? [];

        if ($groups === []) {
            $groups = [[
                'requiredTerms' => $parsed['terms'] ?? [],
                'requiredPhrases' => $parsed['phrases'] ?? [],
                'excludedTerms' => [],
                'excludedPhrases' => [],
            ]];
        }

        foreach ($groups as $group) {
            if ($this->groupMatchesText($text, $group)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $paths
     * @param  array{
     *     groups?: list<array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}>,
     *     terms?: list<string>,
     *     phrases?: list<string>,
     *     excludedTerms?: list<string>,
     *     excludedPhrases?: list<string>
     * }  $parsed
     * @param  callable(string): ?string  $loadText
     * @param  null|callable(string): bool  $countsTowardRequiredMatches
     * @return array{matchedPaths: list<string>, textCache: array<string, string>, candidatesTruncated: bool, scannedCandidates: int}
     */
    public function postFilterResultPaths(
        array $paths,
        array $parsed,
        callable $loadText,
        int $requiredMatches,
        int $initialBatchSize = 200,
        int $maxCandidates = 2000,
        int $batchGrowthFactor = 2,
        ?callable $countsTowardRequiredMatches = null,
    ): array {
        $matchedPaths = [];
        $textCache = [];
        $countedMatches = 0;
        $scannedCandidates = 0;
        $totalCandidates = count($paths);
        $normalizedMaxCandidates = max(1, $maxCandidates);
        $scanLimit = min($totalCandidates, $normalizedMaxCandidates);
        $requiredMatches = max(1, $requiredMatches);
        $batchSize = min($initialBatchSize, $scanLimit);
        $batchGrowthFactor = max(2, $batchGrowthFactor);

        while ($scannedCandidates < $scanLimit) {
            $currentBatchSize = min($batchSize, $scanLimit - $scannedCandidates);
            $candidateBatch = array_slice($paths, $scannedCandidates, $currentBatchSize);

            foreach ($candidateBatch as $path) {
                $text = $loadText($path);
                $scannedCandidates++;

                if (! is_string($text)) {
                    continue;
                }

                if (! $this->matchesText($text, $parsed)) {
                    continue;
                }

                $matchedPaths[] = $path;

                if (count($textCache) < self::MAX_CACHED_TEXTS) {
                    $textCache[$path] = $text;
                }

                if ($countsTowardRequiredMatches === null || $countsTowardRequiredMatches($path)) {
                    $countedMatches++;
                }

                if ($countedMatches >= $requiredMatches) {
                    break;
                }
            }

            if ($countedMatches >= $requiredMatches) {
                break;
            }

            $batchSize = min($batchSize * $batchGrowthFactor, $scanLimit - $scannedCandidates);

            if ($batchSize <= 0) {
                break;
            }
        }

        return [
            'matchedPaths' => $matchedPaths,
            'textCache' => $textCache,
            'candidatesTruncated' => $scannedCandidates < $totalCandidates,
            'scannedCandidates' => $scannedCandidates,
        ];
    }

    /**
     * @return array{initialBatchSize: int, maxCandidatesPerRequest: int, batchGrowthFactor: int}
     */
    public function postFilterBudget(): array
    {
        return [
            'initialBatchSize' => max(1, (int) config('kompendium.post_filter.initial_batch_size', 150)),
            'maxCandidatesPerRequest' => max(1, (int) config('kompendium.post_filter.max_candidates_per_request', 1200)),
            'batchGrowthFactor' => max(2, (int) config('kompendium.post_filter.batch_growth_factor', 2)),
        ];
    }

    /**
     * @param  list<string>  $excludedTerms
     * @param  list<string>  $excludedPhrases
     */
    private function containsExcludedOperands(string $text, array $excludedTerms, array $excludedPhrases): bool
    {
        foreach ($excludedPhrases as $phrase) {
            if (mb_stripos($text, $phrase) !== false) {
                return true;
            }
        }

        return array_any($excludedTerms, fn ($term) => mb_stripos($text, $term) !== false);
    }

    /**
     * Entfernt ein Dokument aus dem aktuell konfigurierten Scout-Suchindex.
     *
     * Das Entfernen ist für die unterstützten idempotenten "nicht gefunden"-Fälle bewusst tolerant:
     * - Typesense: ObjectNotFound beim Delete wird als bereits entfernt behandelt.
     * - TNTSearch (Legacy): ein fehlender Index wird aus Kompatibilitätsgründen ignoriert.
     *
     * Andere Treiber-, Konfigurations- oder Verbindungsfehler werden nicht unterdrückt,
     * damit sie im Betrieb sichtbar bleiben.
     */
    public function removeFromIndex(string $path): void
    {
        try {
            $excerpt = new RomanExcerpt(['path' => $path]);
            $excerpt->unsearchableSync();
        } catch (\BadMethodCallException) {
            // Tritt auf wenn Scout gemockt ist (z.B. in Tests)
            Log::info("Scout gemockt, überspringe De-Indexierung für: {$path}");
        } catch (\Throwable $exception) {
            if ($this->isTypesenseMissingDocumentException($exception)) {
                Log::info("Dokument nicht gefunden, überspringe De-Indexierung für: {$path}");

                return;
            }

            if ($this->isLegacyMissingIndexException($exception)) {
                Log::info("Index nicht gefunden, überspringe De-Indexierung für: {$path}");

                return;
            }

            throw $exception;
        }
    }

    private function legacyIndexExists(string $indexName): bool
    {
        $storagePath = config('scout.tntsearch.storage');

        if (! is_string($storagePath) || $storagePath === '') {
            return false;
        }

        return file_exists($storagePath.DIRECTORY_SEPARATOR.$indexName.'.index');
    }

    private function typesenseCollectionExists(TypesenseEngine $engine, string $indexName): bool
    {
        try {
            $engine->getCollections()->{$indexName}->retrieve();

            return true;
        } catch (ObjectNotFound) {
            return false;
        }
    }

    private function isLegacyMissingIndexException(\Throwable $exception): bool
    {
        return config('scout.driver') === 'tntsearch'
            && str_ends_with($exception::class, 'IndexNotFoundException');
    }

    private function isTypesenseMissingDocumentException(\Throwable $exception): bool
    {
        return config('scout.driver') === 'typesense'
            && $exception instanceof ObjectNotFound;
    }

    /**
     * @param  array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}  $group
     */
    private function groupMatchesText(string $text, array $group): bool
    {
        foreach ($group['excludedPhrases'] as $phrase) {
            if (mb_stripos($text, $phrase) !== false) {
                return false;
            }
        }

        foreach ($group['excludedTerms'] as $term) {
            if (mb_stripos($text, $term) !== false) {
                return false;
            }
        }

        foreach ($group['requiredPhrases'] as $phrase) {
            if (mb_stripos($text, $phrase) === false) {
                return false;
            }
        }

        foreach ($group['requiredTerms'] as $term) {
            if (mb_stripos($text, $term) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}  $group
     */
    private function groupHasPositiveOperands(array $group): bool
    {
        return $group['requiredTerms'] !== []
            || $group['requiredPhrases'] !== [];
    }

    /**
     * Der Index enthält nur Buchstaben und Ziffern (siehe RomanExcerpt::searchableBody()).
     * Eine Gruppe aus reinen Sonderzeichen wie „│┼╟║│▌┤│“ kann er daher nie finden.
     *
     * @param  array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}  $group
     */
    private function groupHasIndexableOperand(array $group): bool
    {
        return array_any(
            [...$group['requiredTerms'], ...$group['requiredPhrases']],
            static fn (string $operand): bool => preg_match('/[\p{L}\p{N}]/u', $operand) === 1,
        );
    }

    /**
     * @param  array<mixed>  $raw
     * @return list<string>
     */
    private function extractPaths(array $raw): array
    {
        if (isset($raw['paths']) && is_array($raw['paths'])) {
            return array_values(array_filter($raw['paths'], is_string(...)));
        }

        if (isset($raw['ids']) && is_array($raw['ids'])) {
            return array_values(array_filter($raw['ids'], is_string(...)));
        }

        if (! isset($raw['hits']) || ! is_array($raw['hits'])) {
            return [];
        }

        $paths = [];

        foreach ($raw['hits'] as $hit) {
            if (! is_array($hit)) {
                continue;
            }

            $document = $hit['document'] ?? $hit;

            if (is_array($document) && isset($document['path']) && is_string($document['path'])) {
                $paths[] = $document['path'];
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  array<mixed>  $raw
     */
    private function extractTotal(array $raw): int
    {
        if (isset($raw['total']) && is_numeric($raw['total'])) {
            return (int) $raw['total'];
        }

        if (isset($raw['found']) && is_numeric($raw['found'])) {
            return (int) $raw['found'];
        }

        if (isset($raw['hits']['total_hits']) && is_numeric($raw['hits']['total_hits'])) {
            return (int) $raw['hits']['total_hits'];
        }

        return count($this->extractPaths($raw));
    }
}
