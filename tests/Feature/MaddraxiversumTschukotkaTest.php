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

test('Tschukotka costs 20 Baxx and grants one set of places independently of the Expedition', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="tschukotka"', false);
    /** @var list<array{country: string, title: string, cost: int, point: array{float, float}, fallbackPoint?: array{float, float}}> $offers */
    $offers = $map->viewData('offers');
    $offer = collect($offers)->sole('country', 'tschukotka');
    expect($offer)->toMatchArray([
        'title' => 'Tschukotka', 'cost' => 20,
        'point' => [66.66667, 171.0], 'fallbackPoint' => [66.7, -175.2],
    ]);

    $plan = route('maddraxiversum.tschukotka', ['ittalya', 'tscherskij']);
    $this->get($plan)->assertForbidden();
    $this->get(route('maddraxiversum.tschukotka', ['ittalya', 'arena']))->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'tschukotka');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable()
        ->assertJsonFragment(['fallbackPoint' => [66.7, -175.2]]);
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="tschukotka"', false);
    /** @var list<array{name: string, minZoom: int, planAtlas?: string, layouts: array<int, array{fogAnchors: list<array{int, int}>}>}> $allPlaces */
    $allPlaces = $map->viewData('places');
    $places = collect($allPlaces)->where('planAtlas', 'tschukotka');
    expect($places)->toHaveCount(2)
        ->and($places->pluck('minZoom', 'name')->all())->toMatchArray([
            'Tscherskij' => 7, 'Platz der metallenen Skelette' => 8,
        ])->and(array_column($allPlaces, 'name'))->toContain('Torkur')->not->toContain('Berbow', 'Namenlose Stadt');
    foreach ($places as $place) {
        foreach ($place['layouts'] as $zoom => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], $place['name'].' Z'.$zoom);
        }
    }
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Tschukotka')->assertDontSee('PUUTIN');
    $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.tschukotka', ['welt', 'tscherskij']))->assertForbidden();
    $this->get(route('maddraxiversum.yukon', ['ittalya', 'kuppel']))->assertForbidden();

    /** @var array<int, list<array{name: string, focus?: array<string, int|float>}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach ([5, 6, 7, 8] as $zoom) {
        expect(collect($labels[$zoom])->sole('name', 'Tschukotka')['focus'] ?? null)
            ->toBe(['lat' => 66.02735, 'lon' => -173.9582, 'zoom' => $zoom <= 6 ? 8 : 12]);
    }
});

test('Tschukotka keeps its historical sections navigable with or without the Expedition', function (): void {
    $this->actingAs($this->unlockedMapMember(['alaska'], [3]));
    $url = route('maddraxiversum.tschukotka', ['ittalya', 'yakks']);
    $this->get($url)->assertForbidden();
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['tschukotka'], $cycles));
        /**
         * @var array{sites: array<string, mixed>, sections: array<string, array{
         *     year: string, url: string, diagramImage?: string, mapImage?: string, next: string, nextSite?: string,
         *     points: list<array{site: string, next: string, nextSite?: string, direction: string, labelX: int, width: int}>
         * }>} $atlas
         */
        $atlas = $this->get('/maddraxiversum')->assertOk()->viewData('tschukotka');
        $sections = $atlas['sections'];

        expect(array_keys($sections))->not->toContain('nachbarn', 'furt', 'festung', 'zuechterhof')
            ->and(isset($sections['yakks']))->toBe((bool) $cycles)
            ->and($sections['hafen']['year'])->toBe('2521')
            ->and($sections['arena']['year'])->toBe('2518')
            ->and($sections['tscherskij']['year'])->toBe('2556');
        foreach (['arena' => 9, 'hafen' => 9] as $id => $count) {
            expect(array_column($sections[$id]['points'], 'pinNumber'))->toBe(range(1, $count));
            $this->get(route('maddraxiversum.tschukotka', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        }
        foreach ($sections as $section) {
            $image = $section['diagramImage'] ?? $section['mapImage'] ?? null;
            $this->assertIsString($image);
            $file = resource_path("maps/maddraxiversum/tschukotka/{$image}.webp");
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
            $this->get(route('maddraxiversum.tschukotka', ['ittalya', 'beiboot']))->assertNotFound();
        }
    }
    $result = $this->get($url)->assertOk();
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($result->streamedContent());
    $this->assertNotFalse($image);
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('the mouth of the Ko’yma has a local extension without revealing a river corridor or Alaska', function (): void {
    $sea = new MaddraxiversumFog;
    $fog = new MaddraxiversumFog(['tschukotka']);
    foreach ([[68.75, 161.329167], [66.02735, -173.9582], [66.0247, -173.95847], [66.0224, -173.95488], [66.099034, -169.663754]] as $place) {
        expect($sea->contains(...$place))->toBeFalse()
            ->and($fog->regionAt(...$place))->toBe('tschukotka');
    }
    foreach ([[66.388, 151.871], [65.009, 151.995], [62.522, 151.9882], [62.54352, 151.712], [59.56667, 150.8], [65.636793, -168.090287]] as $place) {
        expect($fog->contains(...$place))->toBeFalse();
    }
    expect($sea->regionAt(61.932837, -175.472616))->toBe('sea')
        ->and($sea->regionAt(66.0541, -169.5723))->toBe('sea');
});

test('the projected Pazifa boundary keeps the mainland southwest of Tschukotka covered', function (): void {
    foreach ([[], ['tschukotka']] as $countries) {
        $fog = new MaddraxiversumFog($countries);
        foreach ([[66.66667, 171.0], [66.7, -175.2]] as $point) {
            expect($fog->regionAt(...$point))->toBe($countries ? 'tschukotka' : null);
        }
        // Die frühere Diagonale kreuzte das Festland auf beiden Seiten von 156° Ost.
        expect($fog->visiblePaths([[60.7, 150.6], [60.7, 151.6]]))->toBe([])
            ->and($fog->visiblePaths([[62.3, 157.5], [62.3, 158.1]]))->toBe([]);
    }
});

test('the comparison with neighbouring regions requires the admin world layer even for schematic plans', function (): void {
    $this->actingAs($this->unlockedMapMember(['tschukotka'], [3]));
    foreach (['festung', 'furt', 'zuechterhof', 'ritt'] as $name) {
        $this->get(route('maddraxiversum.tschukotka', ['ittalya', $name]))->assertNotFound();
        $this->get(route('maddraxiversum.tschukotka', ['welt', $name]))->assertForbidden();
    }
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $this->get(route('maddraxiversum.tschukotka', ['welt', 'festung']))->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.tschukotka', ['welt', 'ritt']))->assertNotFound();
    $this->grantJourneyCycles($admin);
    $this->get(route('maddraxiversum.tschukotka', ['welt', 'ritt']))->assertOk();
});

test('the march, search, bulldozer and Yakk ride connect the dinghy to MX 75 and stop at the western fog boundary', function (): void {
    /**
     * @var array{
     *     books: list<array{number: int, point: array{float, float}|null}>,
     *     legs: list<array{book: int, mode: string, estimated?: bool, path: list<array{float, float}>}>
     * } $data
     */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $books = array_column($data['books'], 'point', 'number');
    $legs = collect($data['legs']);
    $stages = $legs->where('book', 72)->values()->all();
    $ride = $legs->sole('book', 73);
    $fog = new MaddraxiversumFog(['tschukotka']);
    expect(array_column($stages, 'mode'))->toBe(['foot', 'foot', 'land'])
        ->and($books[72])->toBe([66.02735, -173.9582])
        ->and($stages[2]['path'][0])->toBe($books[72]);
    $landing = $legs->where('book', 70)->reverse()->firstOrFail()['path'];
    $end = array_last($landing);
    expect($fog->visiblePaths($landing))->toBe([$landing]);
    foreach ($stages as $leg) {
        expect($leg['path'][0])->toBe($end)
            ->and($leg['estimated'] ?? false)->toBeTrue()
            ->and($fog->visiblePaths($leg['path']))->toBe([$leg['path']]);
        $end = array_last($leg['path']);
    }
    $visible = $fog->visiblePaths($ride['path']);
    expect($ride['path'][0])->toBe($end)
        ->and($ride['path'])->toContain([65.009, 151.995])
        ->and(array_last($ride['path']))->toBe($legs->where('book', 75)->firstOrFail()['path'][0])
        ->and($visible)->toHaveCount(1)
        ->and($visible[0][0])->toBe($end)
        ->and(array_last($visible[0])[1] ?? null)->toBeBetween(158.89, 158.90);

    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['tschukotka'], [3]));
    $response = $this->getJson($url)->assertOk()->assertDontSee('Sireenen-Felsen')->assertDontSee('Berbow');
    /** @var list<array{book?: int, mode: string}> $reports */
    $reports = $response->json('legs');
    /** @var list<array{number: int}> $novels */
    $novels = $response->json('books');
    expect(collect($reports)->where('book', 72)->pluck('mode')->all())->toBe(['foot', 'foot', 'land'])
        ->and(array_column($novels, 'number'))->toContain(72)->not->toContain(73);
});
