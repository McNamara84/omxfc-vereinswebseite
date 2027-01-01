<?php

declare(strict_types=1);

namespace App\Services;

final readonly class KompendiumSnippetExtractor
{
    /** Begrenzt den regulären Ausdruck bei sehr langen Suchanfragen. */
    private const int MAX_TERMS = 20;

    /** Zeichen vor und nach dem Treffer. */
    private const int RADIUS = 200;

    /**
     * Längere Begriffe zuerst und ohne darin enthaltene kürzere, damit sich
     * Markierungen nicht überlappen ("Matthew Drax" deckt "Matthew" ab).
     *
     * @param  list<string>  $terms
     * @return list<string>
     */
    public function highlightTerms(array $terms): array
    {
        $terms = array_slice($terms, 0, self::MAX_TERMS);
        usort($terms, fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        $highlightTerms = [];

        foreach ($terms as $term) {
            if (! array_any($highlightTerms, fn (string $longer): bool => mb_stripos($longer, $term) !== false)) {
                $highlightTerms[] = $term;
            }
        }

        return $highlightTerms;
    }

    /**
     * Das zurückgegebene HTML ist sicher: Der Romantext wird maskiert,
     * nur die <mark>-Tags um die Treffer kommen hinzu.
     *
     * @param  list<string>  $terms  Ergebnis von highlightTerms()
     * @return list<string>
     */
    public function extract(string $text, array $terms, int $limit): array
    {
        $pattern = '/('.implode('|', array_map(fn (string $term): string => preg_quote($term, '/'), $terms)).')/iu';
        $snippets = [];

        foreach ($terms as $term) {
            $termLength = mb_strlen($term);
            $offset = 0;

            while (count($snippets) < $limit && ($position = mb_stripos($text, $term, $offset)) !== false) {
                $excerpt = mb_substr($text, max($position - self::RADIUS, 0), $termLength + (2 * self::RADIUS));
                $snippets[] = $this->highlight($excerpt, $pattern);
                $offset = $position + $termLength;
            }
        }

        return $snippets;
    }

    /**
     * Zerlegt den Rohtext vor dem Maskieren, damit kein Treffer in einer HTML-Entität landet.
     */
    private function highlight(string $excerpt, string $pattern): string
    {
        $html = '';

        foreach (preg_split($pattern, $excerpt, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $index => $segment) {
            // Ungerade Positionen sind die Treffer der Klammergruppe.
            $html .= $index % 2 === 1 ? '<mark>'.e($segment).'</mark>' : e($segment);
        }

        return $html;
    }
}
