<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookType;
use App\Services\Maddraxikon\MaddraxikonSeries;
use App\Services\Maddraxikon\MaddraxikonSnapshotRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

trait MaddraxikonRefreshTestFixtures
{
    use RefreshDatabase;

    private string $testStoragePath;

    private int $initialExecutionTimeLimit;

    private function articleHtml(int $number, string $cycle, ?string $title = null, string $releasedAt = '2026-09-01'): string
    {
        return '<html><head><meta charset="UTF-8"></head><body><b>'.$number.'</b><table>
            <tr><td>Erstmals&nbsp;erschienen:</td><td>'.$releasedAt.'</td></tr>
            <tr><td>Zyklus:</td><td>'.$cycle.' (1)</td></tr>
            <tr><td>Titel:</td><th>'.($title ?? 'Roman '.$number).'</th></tr>
            <tr><td>Text:</td><td>Autor</td></tr>
        </table></body></html>';
    }

    /** Valid for every series: number in the navigation bar and as the first bold number. */
    private function seriesArticleHtml(int $number): string
    {
        return '<div class="heftartikel-navigationsleiste-anfang"><table><tr><td align="center"><i><b>'.$number.'</b></i></td></tr></table></div>
            <table>
                <tr><td>Erstmals&nbsp;erschienen:</td><td>2026-09-01</td></tr>
                <tr><td>Zyklus:</td><td>Euree (1)</td></tr>
                <tr><td>Titel:</td><th><b>Roman '.$number.'</b></th></tr>
                <tr><td>Text:</td><td>Autor</td></tr>
            </table>';
    }

    /**
     * Fakes one valid novel per series. An override replaces the articles of a series; null lets its category fail.
     *
     * @param  array<string, array<string, string>|null>  $overrides
     */
    private function fakeAllSeries(array $overrides = []): void
    {
        $responses = [];

        foreach (BookType::cases() as $type) {
            $key = $type->key();
            $articles = array_key_exists($key, $overrides) ? $overrides[$key] : ["{$key}_1" => $this->seriesArticleHtml(1)];

            if ($articles === null) {
                $responses[MaddraxikonSeries::categoryUrl($type)] = Http::response('kaputt', 500);

                continue;
            }

            $links = '';

            foreach ($articles as $title => $html) {
                $links .= '<a href="/wiki/'.$title.'">'.$title.'</a>';
                $responses["https://de.maddraxikon.com/wiki/{$title}?action=render"] = Http::response($html);
            }

            $responses[MaddraxikonSeries::categoryUrl($type)] = Http::response('<div id="mw-pages">'.$links.'</div>');
        }

        Http::fake([...$responses, '*' => Http::response('', 404)]);
    }

    /** @return array<string, mixed> */
    private function row(int $number, string $cycle, string $title): array
    {
        return ['nummer' => $number, 'evt' => '2026-09-01', 'zyklus' => $cycle, 'titel' => $title, 'text' => ['Autor'], 'bewertung' => null, 'stimmen' => 0, 'personen' => null, 'schlagworte' => null, 'orte' => null, 'maddraxikon_seitentitel' => 'MX '.$number];
    }

    /** @param array<string, array<int, array<string, mixed>>> $datasets */
    private function activateSnapshot(string $id, array $datasets): void
    {
        $json = collect($datasets)->map(static fn (array $rows): string => (string) json_encode($rows, JSON_THROW_ON_ERROR))->all();
        DB::transaction(fn () => app(MaddraxikonSnapshotRepository::class)->storeAndActivate($id, $json));
    }
}
