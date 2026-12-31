<?php

namespace App\Services\Profile;

use App\Enums\BookType;
use App\Models\Book;
use App\Services\MaddraxDataService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class SeriesProfileOptions
{
    /** Fields whose lists are too long for a page and are searched on the server. */
    public const array SEARCHABLE = ['einstiegsroman', 'lesestand', 'lieblingsroman', 'lieblingscover', 'lieblingsfigur', 'lieblingsschauplatz', 'lieblingsthema'];

    /** @return array<string, list<string>> */
    public function all(): array
    {
        $fields = array_values(array_diff(array_keys(SeriesProfileCompletion::FIELDS), ['lieblingsmutation']));

        return array_combine($fields, array_map($this->options(...), $fields));
    }

    /** @return array{options: list<string>, total: int} */
    public function search(string $field, string $term, int $limit = 20): array
    {
        abort_unless(in_array($field, self::SEARCHABLE, true), 404);

        $term = $this->normalize($term);
        $ranked = [[], [], []];
        foreach ($term === '' ? [] : $this->options($field) as $value) {
            $text = $this->normalize($value);
            if (str_contains($text, $term)) {
                $ranked[str_starts_with($text, $term) ? 0 : (str_contains($text, ' '.$term) ? 1 : 2)][] = $value;
            }
        }
        $hits = array_merge(...$ranked);

        return ['options' => array_slice($hits, 0, $limit), 'total' => count($hits)];
    }

    /** @return list<string> */
    private function options(string $field): array
    {
        $values = match ($field) {
            'einstiegsroman', 'lesestand', 'lieblingsroman' => MaddraxDataService::getRomane(),
            'lieblingsautor' => MaddraxDataService::getAutoren(),
            'lieblingshardcover' => $this->hardcovers()->map(fn ($book) => ($book->roman_number ? $book->roman_number.' - ' : '').$book->title)->all(),
            'lieblingscover' => array_merge(
                array_map(fn ($roman) => 'MX '.implode(' ', explode(' - ', $roman, 2)), MaddraxDataService::getRomane()),
                $this->hardcovers()->whereNotNull('roman_number')->map(fn ($book) => 'HC '.$book->roman_number.' '.$book->title)->values()->all(),
            ),
            'lieblingszyklus' => MaddraxDataService::getZyklen(),
            'lieblingsfigur' => MaddraxDataService::getFiguren(),
            'lieblingsschauplatz' => MaddraxDataService::getSchauplaetze(),
            'lieblingsthema' => MaddraxDataService::getSchlagworte(),
        };

        // Catalog rows may lack metadata. Such gaps are not selectable favorites.
        return array_values(array_unique(array_filter(
            array_map(SeriesProfileCompletion::normalize(...), $values),
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        )));
    }

    /** @return Collection<int, Book> */
    private function hardcovers(): Collection
    {
        return once(fn () => Book::where('type', BookType::MaddraxHardcover)->orderBy('roman_number')->get());
    }

    /** Punctuation only separates words, so "12 band" finds "12 - Band". */
    private function normalize(string $text): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($text, 'de'))));
    }
}
