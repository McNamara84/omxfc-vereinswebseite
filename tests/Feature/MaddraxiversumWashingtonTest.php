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

test('Washington costs 20 Baxx and grants three markers independently of Oregon and the District of Columbia', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="washington"', false);
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'washington'))
        ->toMatchArray(['title' => 'Washington', 'cost' => 20]);
    $plan = route('maddraxiversum.washington', ['ittalya', 'stadtplan']);
    $this->get($plan)->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'washington');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="washington"', false);
    /** @var list<array{name: string, minZoom: int, planAtlas?: string, cityPlan?: string}> $allPlaces */
    $allPlaces = $map->viewData('places');
    $places = collect($allPlaces)->where('planAtlas', 'washington');
    expect($places->pluck('minZoom', 'name')->all())->toBe(['Sjettle' => 6, 'Spees’Nhidl' => 11, 'Nih’wana' => 10])
        ->and($places->pluck('cityPlan')->all())->toBe(['sjettle', 'eiswand', 'nihwana'])
        ->and(array_column($allPlaces, 'name'))->not->toContain('Pootland', 'Waashton', 'Deer Meadow', 'Everett');
    $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.washington', ['welt', 'stadtplan']))->assertForbidden();
    $this->get(route('maddraxiversum.oregon', ['ittalya', 'hafenplan']))->assertForbidden();
    /** @var array<int, list<array{name: string, focus?: array<string, int|float>}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach ([6, 7, 8] as $zoom) {
        $label = collect($labels[$zoom])->sole('name', 'Washington');
        expect($label['focus'] ?? null)
            ->toBe(['lat' => 47.606111, 'lon' => -122.331944, 'zoom' => $zoom === 6 ? 8 : 12]);
    }
});

test('the Washington atlas keeps its plans, links and historical images usable without disclosing locked routes', function (): void {
    $this->actingAs($this->unlockedMapMember(['oregon'], [3]));
    $url = route('maddraxiversum.washington', ['ittalya', 'umstieg']);
    $this->get($url)->assertForbidden();
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['washington'], $cycles));
        /**
         * @var array{sites: array<string, mixed>, sections: array<string, array{
         *     year: string, url: string, diagramImage?: string, mapImage?: string, next: string, nextSite?: string,
         *     points: list<array{site: string, next: string, nextSite?: string, direction: string, labelX: int, width: int}>
         * }>} $atlas
         */
        $atlas = $this->get('/maddraxiversum')->assertOk()->viewData('washington');
        $sections = $atlas['sections'];
        expect($sections)->toHaveCount($cycles ? 44 : 36)
            ->and(array_column($sections, 'worldLabels'))->toBeEmpty()
            ->and(isset($atlas['sites']['umstieg']))->toBe((bool) $cycles);
        foreach (['stadtplan' => 7, 'eiswand' => 6, 'nihwana' => 7, 'ortsplan' => 8] as $id => $count) {
            expect(array_column($sections[$id]['points'], 'pinNumber'))->toBe(range(1, $count))
                ->and($sections[$id]['year'])->toBe($id === 'ortsplan' ? '1992' : '2545');
            $this->get(route('maddraxiversum.washington', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        }
        foreach ($sections as $section) {
            $image = $section['diagramImage'] ?? $section['mapImage'] ?? null;
            $this->assertIsString($image);
            $file = resource_path("maps/maddraxiversum/washington/{$image}.webp");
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
            $this->get(route('maddraxiversum.washington', ['ittalya', 'alter-kurs']))->assertNotFound();
        }
    }
    $result = $this->get($url)->assertOk();
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($result->streamedContent());
    $this->assertNotFalse($image);
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('MX 61 changes from ship to ice sailer in the bay of Sjettle and follows the straits north', function (): void {
    /**
     * @var array{
     *     legs: list<array{book: int, mode: string, estimated?: bool, path: non-empty-list<array{float, float}>}>,
     *     books: list<array{number: int, point: array{float, float}}>
     * } $data
     */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $legs = collect($data['legs'])->where('book', 61);
    $ship = $legs->sole('mode', 'sea');
    $ice = $legs->sole('mode', 'land');
    $fog = new MaddraxiversumFog(['washington']);
    expect($ship['estimated'] ?? false)->toBeTrue()
        ->and($ice['estimated'] ?? false)->toBeTrue()
        ->and($ship['path'])->toContain([48.289818, -123.026619], [48.002558, -122.631111])
        ->and(array_last($ship['path']))->toBe([47.609, -122.3585])
        ->and($ice['path'][0])->toBe(array_last($ship['path']))
        ->and($ice['path'])->toContain([48.716564, -123.113136])
        ->and(array_last($ice['path']))->toBe(collect($data['books'])->sole('number', 61)['point'])
        ->and($fog->contains(...$ice['path'][0]))->toBeTrue()
        ->and($fog->contains(...array_last($ice['path'])))->toBeFalse()
        ->and($fog->contains(45.52, -122.681944))->toBeFalse();
    $this->actingAs($this->unlockedMapMember(['washington'], [3]))
        ->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Pootland')->assertDontSee('Vancouver');
});
