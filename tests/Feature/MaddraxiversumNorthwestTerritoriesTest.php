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

test('the Northwest Territories purchase costs 20 Baxx and grants one set of places independently of the Expedition', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="nordwest-territorien"', false);
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'nordwest-territorien'))->toMatchArray(['title' => 'Nordwest-Territorien', 'cost' => 20]);

    $plan = route('maddraxiversum.nordwest-territorien', ['ittalya', 'fort-mcpherson']);
    $this->get($plan)->assertForbidden();
    $this->get(route('maddraxiversum.nordwest-territorien', ['ittalya', 'nwtpc']))->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'nordwest-territorien');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="nordwest-territorien"', false);
    /** @var list<array{name: string, minZoom: int, planAtlas?: string, layouts: array<int, array{fogAnchors: list<array{int, int}>}>}> $allPlaces */
    $allPlaces = $map->viewData('places');
    $places = collect($allPlaces)->where('planAtlas', 'nordwest-territorien');
    expect($places)->toHaveCount(8)
        ->and($places->pluck('minZoom', 'name')->all())->toMatchArray([
            'Fort Good Hope' => 6, 'Fort McPherson' => 7, 'Lager der Eisherrscher' => 7, 'Absturzschlucht' => 9,
            'Dorf der Inuit' => 10, 'Sandbänke' => 10, 'Sandzunge' => 11, 'Heiße Quellen' => 11,
        ])->and(array_column($allPlaces, 'name'))->toContain('Torkur')->not->toContain('Citysphere 01', 'Old Crow', 'NWTPC', 'Kryo 3');
    foreach ($places as $place) {
        foreach ($place['layouts'] as $zoom => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], $place['name'].' Z'.$zoom);
        }
    }
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Fort McPherson')->assertDontSee('Bärensee');
    $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.nordwest-territorien', ['welt', 'fort-mcpherson']))->assertForbidden();
    $this->get(route('maddraxiversum.yukon', ['ittalya', 'kuppel']))->assertForbidden();

    /** @var array<int, list<array{name: string, focus?: array<string, int|float>}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach ([5, 6, 7, 8] as $zoom) {
        expect(collect($labels[$zoom])->sole('name', 'Nordwest-Territorium')['focus'] ?? null)
            ->toBe(['lat' => 67.433333, 'lon' => -134.883333, 'zoom' => $zoom <= 6 ? 8 : 12]);
    }
});

test('the Northwest Territories keep their historical sections navigable with or without the Expedition', function (): void {
    $this->actingAs($this->unlockedMapMember(['yukon'], [3]));
    $url = route('maddraxiversum.nordwest-territorien', ['ittalya', 'absturz']);
    $this->get($url)->assertForbidden();
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['nordwest-territorien'], $cycles));
        /**
         * @var array{sites: array<string, mixed>, sections: array<string, array{
         *     year: string, url: string, diagramImage?: string, mapImage?: string, next: string, nextSite?: string,
         *     points: list<array{site: string, next: string, nextSite?: string, direction: string, labelX: int, width: int}>
         * }>} $atlas
         */
        $atlas = $this->get('/maddraxiversum')->assertOk()->viewData('nordwestTerritorien');
        $sections = $atlas['sections'];

        expect(array_keys($sections))->not->toContain('archipel', 'fluege', 'pass', 'yukon')
            ->and(isset($sections['absturz']))->toBe((bool) $cycles)
            ->and($sections['labor']['year'])->toBe('2011')
            ->and($sections['nwtpc']['year'])->toBe('2518')
            ->and($sections['fort-mcpherson']['year'])->toBe('2556');
        foreach (['nwtpc' => 10, 'dorfplan' => 5, 'zeltlager' => 7] as $id => $count) {
            expect(array_column($sections[$id]['points'], 'pinNumber'))->toBe(range(1, $count));
            $this->get(route('maddraxiversum.nordwest-territorien', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        }
        foreach ($sections as $section) {
            $image = $section['diagramImage'] ?? $section['mapImage'] ?? null;
            $this->assertIsString($image);
            $file = resource_path("maps/maddraxiversum/nordwest-territorien/{$image}.webp");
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
            $this->get(route('maddraxiversum.nordwest-territorien', ['ittalya', 'fussweg']))->assertNotFound();
        }
    }
    $result = $this->get($url)->assertOk();
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($result->streamedContent());
    $this->assertNotFalse($image);
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('the Northwest Territories include Banks Island but preserve the open ocean and borders with Nunavut and Yukon', function (): void {
    $sea = new MaddraxiversumFog;
    $fog = new MaddraxiversumFog(['nordwest-territorien']);
    foreach ([[73.75, -119.0], [65.016667, -117.95], [67.433333, -134.883333], [65.15875, -123.2576], [67.35573, -136.085]] as $place) {
        expect($sea->contains(...$place))->toBeFalse()
            ->and($fog->regionAt(...$place))->toBe('nordwest-territorien');
    }
    foreach ([[63.5913732, -135.90439545], [67.5598, -139.855442], [65.0, -100.0], [59.8, -120.0]] as $place) {
        expect($fog->contains(...$place))->toBeFalse();
    }
    expect($sea->regionAt(72, -130))->toBe('sea');
});

test('the Yukon comparison requires both the world layer and the Expedition', function (): void {
    $this->actingAs($this->unlockedMapMember(['nordwest-territorien'], [3]));
    foreach (['archipel', 'pass', 'fluege', 'yukon'] as $name) {
        $this->get(route('maddraxiversum.nordwest-territorien', ['ittalya', $name]))->assertNotFound();
        $this->get(route('maddraxiversum.nordwest-territorien', ['welt', $name]))->assertForbidden();
    }
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $this->get(route('maddraxiversum.nordwest-territorien', ['welt', 'archipel']))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $url = route('maddraxiversum.nordwest-territorien', ['welt', 'fluege']);
    $this->get($url)->assertNotFound();
    $this->grantJourneyCycles($admin);
    $this->get($url)->assertOk();
});

test('the separate MX 66 journeys join at the rescue, then travel via the Inuit village to the MX 68 tank', function (): void {
    /**
     * @var array{
     *     books: list<array{number: int, point: array{float, float}|null}>,
     *     legs: list<array{book: int, who: string, mode: string, estimated?: bool, path: list<array{float, float}>}>
     * } $data
     */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $books = array_column($data['books'], 'point', 'number');
    $legs = collect($data['legs']);
    $lake = $legs->where('book', 66);
    $matt = $lake->where('who', 'matt')->values()->all();
    $aruula = $lake->sole('who', 'aruula');
    $shared = $legs->where('book', 67)->values()->all();
    $tank = $legs->where('book', 68)->sole('who', 'both');
    expect(array_column($matt, 'mode'))->toBe(['air', 'foot', 'sea', 'foot', 'sea', 'sea'])
        ->and(array_column($shared, 'mode'))->toBe(['air', 'foot', 'foot'])
        ->and($aruula['mode'])->toBe('air')
        ->and($aruula['path'][0])->toBe($books[65])
        ->and($matt[0]['path'][0])->toBe($books[65])
        ->and(array_last($matt[0]['path']))->toBe([65.152, -123.251])
        ->and(array_last($matt[1]['path']))->toBe($books[66])
        ->and(array_last($aruula['path']))->toBe($shared[0]['path'][0])
        ->and($shared[0]['path'])->toContain([66.256944, -128.630556], [67.4718, -134.825], $books[67])
        ->and(array_last($shared[0]['path']))->toBe([67.35573, -136.085])
        ->and(array_last($shared[1]['path']))->toBe([67.424, -134.98])
        ->and($tank['path'][0])->toBe($books[67])
        ->and(array_last($tank['path']))->toBe($books[68]);

    $chain = [...$matt, ...$shared, $tank];
    foreach ($chain as $index => $leg) {
        expect($leg['estimated'] ?? false)->toBeTrue();
        if ($index > 0) {
            expect($leg['path'][0])->toBe(array_last($chain[$index - 1]['path']));
        }
    }

    $this->actingAs($this->unlockedMapMember(['nordwest-territorien'], [3]));
    $json = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Citysphere 01')->assertDontSee('Autofriedhof');
    expect(array_column($json->json('books'), 'number'))->toContain(66, 67)->not->toContain(65, 68);
    $local = collect($json->json('legs'));
    expect($local->where('book', 66))->toHaveCount(5)
        ->and($local->where('book', 67))->toHaveCount(3);
});
