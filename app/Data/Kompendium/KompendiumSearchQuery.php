<?php

declare(strict_types=1);

namespace App\Data\Kompendium;

/**
 * @phpstan-type SearchGroup array{requiredTerms: list<string>, requiredPhrases: list<string>, excludedTerms: list<string>, excludedPhrases: list<string>}
 * @phpstan-type ParsedQuery array{groups: list<SearchGroup>, phrases: list<string>, terms: list<string>, excludedPhrases: list<string>, excludedTerms: list<string>, isPhraseSearch: bool, usesOrOperator: bool, usesNotOperator: bool, hasPositiveOperands: bool, requiresFullTextScan: bool}
 */
final readonly class KompendiumSearchQuery
{
    /**
     * @param  ParsedQuery  $parsed
     * @param  string  $indexQuery  Suchtext für die Suchmaschine
     * @param  string  $searchMode  erwarteter Modus, bekannt schon vor dem Suchaufruf
     */
    public function __construct(
        public array $parsed,
        public bool $hasPositiveOperands,
        public string $indexQuery = '',
        public string $searchMode = 'lexical',
    ) {}

    public function isPhraseSearch(): bool
    {
        return $this->parsed['isPhraseSearch'];
    }

    public function requiresFullTextScan(): bool
    {
        return $this->parsed['requiresFullTextScan'];
    }

    /**
     * Die Suchmaschine kennt weder Phrasen noch Operatoren. Solche Anfragen
     * müssen zusätzlich am Romantext geprüft werden.
     */
    public function requiresTextCheck(): bool
    {
        return $this->parsed['requiresFullTextScan']
            || $this->parsed['usesOrOperator']
            || $this->parsed['usesNotOperator']
            || $this->parsed['isPhraseSearch']
            || count($this->parsed['terms']) > 1;
    }

    /** @return list<string> */
    public function positiveOperands(): array
    {
        return [...$this->parsed['phrases'], ...$this->parsed['terms']];
    }

    /**
     * Angaben für die Anzeige der verstandenen Suchanfrage.
     *
     * @return array{phrases: list<string>, terms: list<string>, excludedPhrases: list<string>, excludedTerms: list<string>, usesOrOperator: bool, usesNotOperator: bool}
     */
    public function info(): array
    {
        return [
            'phrases' => $this->parsed['phrases'],
            'terms' => $this->parsed['terms'],
            'excludedPhrases' => $this->parsed['excludedPhrases'],
            'excludedTerms' => $this->parsed['excludedTerms'],
            'usesOrOperator' => $this->parsed['usesOrOperator'],
            'usesNotOperator' => $this->parsed['usesNotOperator'],
        ];
    }
}
