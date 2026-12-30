<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RewardService;
use App\Support\MaddraxiversumFog;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true]);
});

test('Alaska costs 20 Baxx and grants one set of places independently of the Expedition', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="alaska"', false);
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'alaska'))->toMatchArray(['title' => 'Alaska', 'cost' => 20]);

    $plan = route('maddraxiversum.alaska', ['ittalya', 'berbow']);
    $this->get($plan)->assertForbidden();
    $this->get(route('maddraxiversum.alaska', ['ittalya', 'kapelle']))->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'alaska');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="alaska"', false);
    /** @var list<array{name: string, minZoom: int, planAtlas?: string, layouts: array<int, array{fogAnchors: list<array{int, int}>}>}> $allPlaces */
    $allPlaces = $map->viewData('places');
    $places = collect($allPlaces)->where('planAtlas', 'alaska');
    expect($places)->toHaveCount(7)
        ->and($places->pluck('minZoom', 'name')->all())->toMatchArray([
            'Fort Yukon' => 6, 'Berbow' => 7, 'Juneau' => 7, 'Missionsstation' => 9,
            'Skagway' => 9, 'GRÜNs Wald' => 11, 'Karyaanas Grab' => 11,
        ])->and(collect($allPlaces)->where('name', 'Berbow'))->toHaveCount(1)
        ->and(array_column($allPlaces, 'name'))->toContain('Torkur')->not->toContain('Dyea', 'Wales', 'Whitehorse', 'Wenkuuwa');
    // Auch ohne Britisch-Kolumbien muss Juneau am schmalen Fjord auf Z7 Platz finden.
    foreach ($places as $place) {
        foreach ($place['layouts'] as $zoom => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], $place['name'].' Z'.$zoom);
        }
    }
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Fort Yukon')->assertDontSee('PUUTIN');
    $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.alaska', ['welt', 'berbow']))->assertForbidden();
    $this->get(route('maddraxiversum.yukon', ['ittalya', 'kuppel']))->assertForbidden();

    /** @var array<int, list<array{name: string, focus?: array<string, int|float>}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach ([5, 6, 7, 8] as $zoom) {
        expect(collect($labels[$zoom])->sole('name', 'Alaska')['focus'] ?? null)
            ->toBe(['lat' => 66.5675, 'lon' => -145.256389, 'zoom' => $zoom <= 6 ? 8 : 12]);
    }
});

test('Alaska keeps its historical sections navigable with or without the Expedition', function (): void {
    $this->actingAs($this->unlockedMapMember(['britisch-kolumbien'], [3]));
    $url = route('maddraxiversum.alaska', ['ittalya', 'panzer']);
    $this->get($url)->assertForbidden();
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['alaska'], $cycles));
        /**
         * @var array{sites: array<string, mixed>, sections: array<string, array{
         *     year: string, url: string, diagramImage?: string, mapImage?: string, next: string, nextSite?: string,
         *     points: list<array{site: string, next: string, nextSite?: string, direction: string, labelX: int, width: int}>
         * }>} $atlas
         */
        $atlas = $this->get('/maddraxiversum')->assertOk()->viewData('alaska');
        $sections = $atlas['sections'];

        expect($sections)->toHaveCount($cycles ? 69 : 50)
            ->and(array_column($sections, 'worldLabels'))->toBeEmpty()
            ->and(isset($atlas['sites']['panzer']))->toBe((bool) $cycles)
            ->and(isset($sections['beiboot']))->toBe((bool) $cycles)
            ->and($sections['fort-yukon']['year'])->toBe('2556')
            ->and($sections['dyea']['year'])->toBe('1898')
            ->and($sections['wales']['year'])->toBe('2518')
            ->and($sections['beringstrasse']['year'])->toBe('2556')
            ->and($sections['eisbruecke']['year'])->toBe('2545');
        foreach (['kapelle' => 8, 'stadt' => 8, 'hafen' => 8, 'schenke' => 6] as $id => $count) {
            expect(array_column($sections[$id]['points'], 'pinNumber'))->toBe(range(1, $count));
            $this->get(route('maddraxiversum.alaska', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        }
        foreach ($sections as $section) {
            $image = $section['diagramImage'] ?? $section['mapImage'] ?? null;
            $this->assertIsString($image);
            $file = resource_path("maps/maddraxiversum/alaska/{$image}.webp");
            $size = getimagesize($file);
            $this->assertNotFalse($size, $file);
            $this->assertSame([1152, 812, IMAGETYPE_WEBP], array_slice($size, 0, 3));
            expect($section['url'])->toStartWith('https://de.maddraxikon.com/')->toContain('&oldid=');
            foreach ([$section, ...$section['points']] as $link) {
                expect($sections)->toHaveKey($link['next']);
                if (isset($link['nextSite'])) {
                    expect(array_column($sections[$link['next']]['points'], 'site'))->toContain($link['nextSite']);
                }
                if (isset($link['site'])) {
                    expect($atlas['sites'])->toHaveKey($link['site'])
                        ->and($link['direction'])->not->toBeEmpty()
                        ->and($link['labelX'])->toBeGreaterThan(0)
                        ->and($link['labelX'] + $link['width'])->toBeLessThan(1152);
                }
            }
        }
        if (! $cycles) {
            $this->get($url)->assertNotFound();
            $this->get(route('maddraxiversum.alaska', ['ittalya', 'beiboot']))->assertNotFound();
        }
    }
    $result = $this->get($url)->assertOk();
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($result->streamedContent());
    $this->assertNotFalse($image);
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('the public sea excludes Berbow and the mission while the date line stays continuous', function (): void {
    $base = new MaddraxiversumFog;
    $alaska = new MaddraxiversumFog(['alaska']);
    /** @var list<array{region: string, lat: float, lon: float}> $places */
    $places = File::json(resource_path('maps/maddraxiversum/places.json'));
    foreach ($places as $place) {
        if ($place['region'] === 'alaska') {
            expect($base->contains($place['lat'], $place['lon']))->toBeFalse()
                ->and($alaska->regionAt($place['lat'], $place['lon']))->toBe('alaska');
        }
    }
    expect($base->regionAt(61.932837, -175.472616))->toBe('sea')
        ->and($base->regionAt(65.63705, -168.0989))->toBe('sea')
        ->and($alaska->contains(63.5913732, -135.90439545))->toBeFalse()
        ->and($alaska->contains(59.78694, -135.09156))->toBeFalse()
        ->and($alaska->contains(66.1, -169.7))->toBeFalse();

    // Die beiden Hälften des Ausschnitts liegen auf verschiedenen Seiten von 180°.
    $world = 256 << 8;
    $top = (int) round((1 - asinh(tan(deg2rad(52))) / M_PI) * $world / 2) - 60;
    $map = imagecreatetruecolor(400, 120);
    imagefill($map, 0, 0, 0xFFFFFF);
    $alaska->applyCityPlan($map, 1, -200, $top, 8);
    $other = imagecreatetruecolor(400, 120);
    imagefill($other, 0, 0, 0xFFFFFF);
    $alaska->applyCityPlan($other, 1, $world - 200, $top, 8);
    foreach ([20, 130, 199, 200, 320, 379] as $x) {
        expect(imagecolorat($map, $x, 60))->toBe(0xFFFFFF)
            ->and(imagecolorat($other, $x, 60))->toBe(0xFFFFFF);
    }
});

test('MX 64 to 72 connect across the mission, the forest, the harbour and the corrected landing', function (): void {
    /**
     * @var array{
     *     books: list<array{number: int, point: array{float, float}|null}>,
     *     legs: list<array{book: int, who: string, mode: string, via: string, estimated?: bool, path: list<array{float, float}>}>
     * } $data
     */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $books = array_column($data['books'], 'point', 'number');
    $legs = collect($data['legs']);
    expect(array_last($legs->sole('book', 64)['path']))->toBe($books[64])
        ->and($books[64])->toBe([56.500313, -132.489109])
        ->and($legs->where('book', 65)->firstOrFail()['path'][0])->toBe($books[64]);
    $fort = $legs->where('book', 69);
    $common = $fort->sole('who', 'both')['path'];
    $run = $fort->sole('who', 'aruula')['path'];
    $walk = $fort->sole('who', 'matt')['path'];
    expect($common)->toContain([67.36824, -141.1744], $run[0])
        ->and($walk[0])->toBe($run[0])
        ->and(array_last($run))->toBe([66.5827, -145.2254])
        ->and(array_last($walk))->toBe([66.57085, -145.254])
        ->and(array_last($common))->toBe($books[69]);
    $stages = $legs->where('book', 70)->values()->all();
    expect(array_column($stages, 'mode'))->toBe(['land', 'foot', 'sea', 'sea'])
        ->and(array_column($stages, 'via'))->toBe(['Nixon-Panzer', 'Zu Fuß', 'PUUTIN', 'Beiboot'])
        ->and($stages[0]['path'][0])->toBe($books[69])
        ->and(count($stages[0]['path']))->toBeGreaterThan(300)
        ->and(array_last($stages[0]['path']))->toBe($books[70])
        ->and($books[70])->toBe([65.636793, -168.090287]);
    foreach ($stages as $index => $stage) {
        expect($stage['estimated'] ?? false)->toBeTrue();
        if ($index > 0) {
            expect($stage['path'][0])->toBe(array_last($stages[$index - 1]['path']));
        }
    }
    expect(array_last($stages[3]['path']))->toBe([66.099034, -169.663754])
        ->and($legs->where('book', 72)->firstOrFail()['path'][0])->toBe(array_last($stages[3]['path']));

    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember([], [3]))->getJson($url)
        ->assertOk()->assertDontSee('Missionsstation')->assertDontSee('Fort Yukon')->assertDontSee('Berbow');
    $json = $this->actingAs($this->unlockedMapMember(['alaska'], [3]))->getJson($url)->assertOk();
    /** @var list<array{number: int}> $visible */
    $visible = $json->json('books');
    expect(collect($visible)->whereBetween('number', [63, 72])->pluck('number')->all())->toBe([64, 69, 70]);
    // Erst die Landung in Ruland wird vom Nebel abgeschnitten. Alle
    // vorherigen Etappen bleiben vollständig und mit Bericht anklickbar.
    $reports = collect($json->json('legs'))->where('book', 70);
    expect($reports->pluck('via')->all())->toBe(['Nixon-Panzer', 'Zu Fuß', 'PUUTIN'])
        ->and($reports->pluck('path')->all())->toBe(array_column(array_slice($stages, 0, 3), 'path'));
});
