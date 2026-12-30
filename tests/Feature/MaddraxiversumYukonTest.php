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

test('Yukon costs 20 Baxx independently of British Columbia and the Expedition', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="yukon"', false);
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'yukon'))
        ->toMatchArray(['title' => 'Yukon-Territorium', 'cost' => 20]);
    $plan = route('maddraxiversum.yukon', ['ittalya', 'mayo']);
    $this->get($plan)->assertForbidden();
    $this->get(route('maddraxiversum.yukon', ['ittalya', 'turm']))->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'yukon');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="yukon"', false);
    /** @var list<array{name: string, minZoom: int, planAtlas?: string, cityPlan?: string}> $allPlaces */
    $allPlaces = $map->viewData('places');
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Citysphere 01')->assertDontSee('Autofriedhof');
    $places = collect($allPlaces)->where('planAtlas', 'yukon');

    expect($places)->toHaveCount(16)
        ->and($places->pluck('minZoom', 'name')->all())->toMatchArray([
            'Citysphere 01' => 6, 'Whitehorse' => 6, 'Camp Bismarck' => 7, 'Marcels Dorf' => 11,
            'Grotte am Stewart' => 12, 'Wasserfall am Porcupine' => 10,
        ])->and(array_column($allPlaces, 'name'))->not->toContain('Wenkuuwa', 'Mayo', 'Central Tower', 'Fort McPherson');
    $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.yukon', ['welt', 'mayo']))->assertForbidden();
    $this->get(route('maddraxiversum.britisch-kolumbien', ['ittalya', 'turm']))->assertForbidden();

    /** @var array<int, list<array{name: string, focus?: array<string, int|float>}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach ([5, 6, 7, 8] as $zoom) {
        $label = collect($labels[$zoom])->sole('name', 'Yukon-Territorium');
        expect($label['focus'] ?? null)
            ->toBe(['lat' => 63.5913732, 'lon' => -135.90439545, 'zoom' => $zoom <= 6 ? 8 : 12]);
    }
});

test('Yukon keeps its historical sections navigable with or without the Expedition', function (): void {
    $this->actingAs($this->unlockedMapMember(['britisch-kolumbien'], [3]));
    $url = route('maddraxiversum.yukon', ['ittalya', 'flusskurs']);
    $this->get($url)->assertForbidden();
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['yukon'], $cycles));
        /**
         * @var array{sites: array<string, mixed>, sections: array<string, array{
         *     year: string, url: string, diagramImage?: string, mapImage?: string, next: string, nextSite?: string,
         *     points: list<array{site: string, next: string, nextSite?: string, direction: string, labelX: int, width: int}>
         * }>} $atlas
         */
        $atlas = $this->get('/maddraxiversum')->assertOk()->viewData('yukon');
        $sections = $atlas['sections'];

        expect($sections)->toHaveCount($cycles ? 67 : 44)
            ->and(array_column($sections, 'worldLabels'))->toBeEmpty()
            ->and(isset($atlas['sites']['lagerpunkt']))->toBe((bool) $cycles)
            ->and(isset($sections['verfolgung']))->toBe((bool) $cycles)
            ->and($sections['mayo']['year'])->toBe('2556')
            ->and($sections['labor']['year'])->toBe('2011')
            ->and($sections['dorf']['year'])->toBe('vor 2517');
        foreach (['kuppel' => 8, 'turm' => 8, 'labor' => 7, 'bunker' => 4, 'dorf' => 2, 'wasserfall' => 2] as $id => $count) {
            expect(array_column($sections[$id]['points'], 'pinNumber'))->toBe(range(1, $count));
            $this->get(route('maddraxiversum.yukon', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        }
        foreach ($sections as $section) {
            $image = $section['diagramImage'] ?? $section['mapImage'] ?? null;
            $this->assertIsString($image);
            $file = resource_path("maps/maddraxiversum/yukon/{$image}.webp");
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
            $this->get(route('maddraxiversum.yukon', ['ittalya', 'seil']))->assertNotFound();
        }
    }
    $result = $this->get($url)->assertOk();
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($result->streamedContent());
    $this->assertNotFalse($image);
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('Yukon closes the northern border of British Columbia without unlocking Alaska or Fort McPherson', function (): void {
    $yukon = new MaddraxiversumFog(['yukon']);
    $base = new MaddraxiversumFog;
    /** @var list<array{region: string, lat: float, lon: float}> $places */
    $places = File::json(resource_path('maps/maddraxiversum/places.json'));
    foreach ($places as $place) {
        if ($place['region'] === 'yukon') {
            expect($base->contains($place['lat'], $place['lon']))->toBeFalse()
                ->and($yukon->regionAt($place['lat'], $place['lon']))->toBe('yukon');
        }
    }
    foreach ([[67.36824, -141.1744], [67.4333, -134.8833], [59.78694, -135.09156]] as $point) {
        expect($yukon->contains(...$point))->toBeFalse();
    }
    $both = new MaddraxiversumFog(['britisch-kolumbien', 'yukon']);
    $crossing = [[59.995209, -135.007553], [60.006195, -135.004807]];
    expect($both->visiblePaths($crossing))->toBe([$crossing]);
});

test('MX 65 follows the Stewart to Mayo and MX 68 separates the raft from its pursuers', function (): void {
    /**
     * @var array{
     *     books: list<array{number: int, point: array{float, float}|null}>,
     *     legs: list<array{book: int, who: string, mode: string, title: string, path: list<array{float, float}>}>
     * } $data
     */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $books = array_column($data['books'], 'point', 'number');
    $legs = collect($data['legs']);
    $stages = $legs->where('book', 65)->values();
    expect($stages->pluck('mode')->all())->toBe(['land', 'land', 'foot', 'foot', 'land'])
        ->and($stages[1]['path'])->toContain([60.722914, -135.050297], [63.304934, -139.430666])
        ->and(array_last($stages[2]['path']))->toBe([63.53991, -136.04044])
        ->and(array_last($stages[4]['path']))->toBe($books[65])
        ->and($books[65])->toBe([63.5913732, -135.90439545]);
    foreach (range(1, 4) as $index) {
        expect(array_last($stages[$index - 1]['path']))->toBe($stages[$index]['path'][0]);
    }
    foreach ($legs->where('book', 66)->where('mode', 'air') as $flight) {
        expect($flight['path'][0])->toBe($books[65]);
    }
    $route = $legs->where('book', 68);
    $tank = $route->sole('who', 'both');
    $raft = $route->sole('mode', 'sea');
    $return = $route->sole('title', 'Zurück zur Gruppe am Porcupine');
    $bank = $route->sole('title', 'Verfolgung am Ufer');
    $rescue = $route->sole('title', 'Am Rettungsseil');
    expect($tank['path'][0])->toBe($books[67])
        ->and(array_last($tank['path']))->toBe($books[68])
        ->and($raft['path'][0])->toBe($books[68])
        ->and($raft['mode'])->toBe('sea')
        ->and($bank['path'][0])->toBe($books[68])
        ->and($bank['who'])->toBe('matt')
        ->and($bank['path'])->toContain([67.463872, -140.463896])
        ->and(array_last($bank['path']))->toBe($rescue['path'][0])
        ->and(array_last($raft['path']))->toBe($rescue['path'][1])
        ->and($return['who'])->toBe('aruula')
        ->and($return['path'][0])->toBe(array_last($raft['path']))
        ->and(array_last($return['path']))->toBe(array_last($rescue['path']))
        ->and($rescue['path'])->toContain([67.416092, -140.93502])
        ->and(array_last($rescue['path']))->toBe($legs->where('book', 69)->sole('mode', 'land')['path'][0]);

    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['britisch-kolumbien'], [3]))->getJson($url)
        ->assertOk()->assertDontSee('Citysphere 01')->assertDontSee('Autofriedhof');
    $json = $this->actingAs($this->unlockedMapMember(['yukon'], [3]))->getJson($url)->assertOk()
        ->assertDontSee('Fort McPherson')->assertDontSee('Fort Yukon');
    /** @var list<array{number: int}> $visibleBooks */
    $visibleBooks = $json->json('books');
    /** @var list<array{book?: int, via?: string}> $visibleLegs */
    $visibleLegs = $json->json('legs');
    expect(collect($visibleBooks)->whereBetween('number', [65, 69])->pluck('number')->all())->toBe([65, 68])
        ->and(collect($visibleLegs)->where('book', 68)->pluck('via')->all())->toBe(['Floß', 'Nixon-Panzer', 'Seil und Strömung', 'Weg am Ufer']);
});
