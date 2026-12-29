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

test('Oregon costs 20 Baxx and grants one Pootland marker and both historical plans', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="oregon"', false);
    expect(collect($map->viewData('offers'))->sole('country', 'oregon'))
        ->toMatchArray(['title' => 'Oregon', 'cost' => 20]);
    $url = route('maddraxiversum.oregon', ['ittalya', 'hafenplan']);
    $this->get($url)->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'oregon');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="oregon"', false);
    $atlas = $map->viewData('oregon');
    expect(collect($map->viewData('places'))->sole('name', 'Pootland'))
        ->toMatchArray(['lat' => 45.52, 'lon' => -122.681944, 'minZoom' => 6, 'planAtlas' => 'oregon', 'cityPlan' => 'pootland'])
        ->and($atlas['sections'])->toHaveCount(24)
        ->and($atlas['sections']['pootland']['next'])->toBe('hafenplan')
        ->and($atlas['sections']['hafenplan']['points'])->toHaveCount(7)
        ->and($atlas['sections']['mol-gaenge']['points'])->toHaveCount(4)
        ->and($atlas['sections']['mol-gaenge']['year'])->toBe('2518')
        ->and($atlas['sections'])->not->toHaveKeys(['kuestenflug', 'flugvergleich', 'seevergleich', 'schiff']);
    foreach (['hafenplan', 'mol-gaenge'] as $name) {
        $this->get(route('maddraxiversum.oregon', ['ittalya', $name]))->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
    foreach (['schiff', 'flugvergleich', 'karte-schiff', 'seevergleich'] as $name) {
        $this->get(route('maddraxiversum.oregon', ['ittalya', $name]))->assertNotFound();
    }
    $this->get(route('maddraxiversum.oregon', ['welt', 'pootland']))->assertForbidden();
    $this->get(route('maddraxiversum.calfoonien', ['ittalya', 'uebersicht']))->assertForbidden();
});

test('Oregon atlas links and source images resolve with and without Expedition', function (): void {
    $atlas = File::json(resource_path('maps/maddraxiversum/oregon.json'));
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['oregon'], $cycles));
        $sections = $this->get('/maddraxiversum')->assertOk()->viewData('oregon')['sections'];
        expect($sections)->toHaveCount($cycles ? 33 : 24)
            ->and(array_column($sections, 'worldLabels'))->toBeEmpty();
        foreach ($sections as $section) {
            expect($section['url'])->toStartWith('https://de.maddraxikon.com/')->toContain('&oldid=')
                ->and($sections)->toHaveKey($section['next']);
            $name = $section['diagramImage'] ?? $section['mapImage'];
            $file = resource_path("maps/maddraxiversum/oregon/{$name}.webp");
            $this->assertSame([1152, 812, IMAGETYPE_WEBP], array_slice(getimagesize($file), 0, 3));
            foreach ($section['points'] as $point) {
                expect($atlas['sites'])->toHaveKey($point['site'])
                    ->and($sections)->toHaveKey($point['next'])
                    ->and($point['direction'])->not->toBeEmpty()
                    ->and($point['labelX'])->toBeGreaterThan(0)
                    ->and($point['labelX'] + $point['width'])->toBeLessThan(1152);
            }
        }
    }
    $response = $this->get(route('maddraxiversum.oregon', ['ittalya', 'seevergleich']))->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($response->streamedContent());
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('Pootland and the Expedition are independent and the approved voyage follows the Pacific coast', function (): void {
    $fog = new MaddraxiversumFog(['oregon']);
    $journeys = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $point = collect($journeys['books'])->sole('number', 60)['point'];
    $legs = collect($journeys['legs']);
    $flight = $legs->sole('book', 60);
    $ship = $legs->where('book', 61)->sole('mode', 'sea');
    $ice = $legs->where('book', 61)->sole('mode', 'land');
    expect($flight['estimated'])->toBeTrue()
        ->and($flight['path'][0])->toBe(collect($journeys['books'])->sole('number', 59)['point'])
        ->and(array_last($flight['path']))->toBe($point)
        ->and($flight['path'])->toContain([42.855, -124.525])
        ->and($ship['estimated'])->toBeTrue()
        ->and($ship['path'])->toContain([48.244, -124.987])
        ->and(array_last($ship['path']))->toBe($ice['path'][0])
        ->and($fog->regionAt(...$point))->toBe('oregon')
        ->and($fog->contains(47.606111, -122.331944))->toBeFalse()
        ->and($fog->contains(40.1448459, -120.1520995))->toBeFalse();
    $channel = array_slice($ship['path'], 0, 62);
    expect($fog->visiblePaths($channel))->toBe([$channel]);
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember([], [3]))->getJson($url)->assertOk()->assertDontSee('Pootland');
    $this->actingAs($this->unlockedMapMember(['oregon'], []))->getJson($url)->assertOk()->assertDontSee('Pootland');
    $this->actingAs($this->unlockedMapMember(['oregon'], [3]))->getJson($url)
        ->assertOk()->assertSee('Pootland')->assertDontSee('Vancouver');
});
