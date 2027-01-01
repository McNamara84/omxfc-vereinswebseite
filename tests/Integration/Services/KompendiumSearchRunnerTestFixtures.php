<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Data\Kompendium\KompendiumSearchResult;
use App\Models\KompendiumRoman;
use App\Models\User;
use App\Services\KompendiumSearchRunner;
use App\Services\KompendiumSearchService;
use App\Services\KompendiumSearchSorter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

trait KompendiumSearchRunnerTestFixtures
{
    use RefreshDatabase;

    /**
     * Legt die Romantexte ab und ersetzt nur den Aufruf der Suchmaschine.
     *
     * @param  array<string, string>  $files  Pfad => Text
     * @param  list<string>|null  $paths  Trefferpfade der Suchmaschine, sonst alle Dateien
     * @param  array<string, mixed>  $meta  Zusatzangaben der Suchmaschine
     */
    private function fakeEngine(array $files, ?array $paths = null, array $meta = []): void
    {
        Storage::fake('private');
        foreach ($files as $path => $text) {
            Storage::disk('private')->put($path, $text);
        }
        $this->partialMock(KompendiumSearchService::class, function (MockInterface $mock) use ($files, $paths, $meta): void {
            $mock->shouldReceive('search')->andReturn(['paths' => $paths ?? array_keys($files), ...$meta]);
        });
    }

    /** @param list<int|string> $serien */
    private function runSearch(string $query, array $serien = [], int $page = 1, string $sort = KompendiumSearchSorter::SORT_RELEVANCE, string $direction = KompendiumSearchSorter::DIRECTION_DESC): KompendiumSearchResult
    {
        $runner = app(KompendiumSearchRunner::class);

        return $runner->run($runner->prepare($query), $serien, $sort, $direction, $page);
    }

    private function createRoman(string $path, string $serie, int $number, ?string $publishedAt = null): void
    {
        KompendiumRoman::create(['dateiname' => basename($path), 'dateipfad' => $path, 'serie' => $serie, 'roman_nr' => $number, 'titel' => pathinfo($path, PATHINFO_FILENAME), 'erstveroeffentlicht_am' => $publishedAt, 'hochgeladen_am' => now(), 'hochgeladen_von' => User::factory()->create()->id, 'status' => 'indexiert', 'indexiert_am' => now()]);
    }

    /** @return array<string, string> */
    private function numberedNovels(string $serie, int $count, string $text = 'Aruula findet einen Hinweis.'): array
    {
        $files = [];
        foreach (range(1, $count) as $number) {
            $files[sprintf('romane/%s/%03d - Treffer %d.txt', $serie, $number, $number)] = $text;
        }

        return $files;
    }
}
