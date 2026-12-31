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

test('Arkansas costs 10 Baxx once and grants its two sites without Tennessee or the second cycle', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $this->actingAs($member);
    $url = route('maddraxiversum.arkansas', ['ittalya', 'viadukt']);
    $world = route('maddraxiversum.arkansas', ['welt', 'viadukt']);
    $purchase = route('maddraxiversum.purchase', 'arkansas');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Steinviadukt')->assertDontSee('Serrak');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Steinviadukt', 'Serrak']);
    $this->assertRegionPlanLocked($start, 'arkansas');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'arkansas'))
        ->toMatchArray(['title' => 'Arkansas', 'cost' => 10]);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 9])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 10])->assertCreated()->assertExactJson(['cost' => 10]);
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['arkansas']);
    $this->get('/maddraxiversum/plan/arkansas')->assertOk()->assertSee('Steinviadukt');
    $places = collect($page->viewData('places'))->where('planAtlas', 'arkansas');
    expect($places->pluck('minZoom', 'name')->all())->toBe(['Steinviadukt' => 8, 'Westufer' => 12])
        ->and($places->pluck('type', 'name')->all())->toBe(['Steinviadukt' => 'site', 'Westufer' => 'history']);
    $planSections = $this->regionPlan('arkansas')['sections'];
    foreach ($places as $place) {
        expect($planSections)->toHaveKey($place['cityPlan']);
        foreach (range($place['minZoom'], 12) as $zoom) {
            expect($place['layouts'][$zoom]['fogAnchors'])->not->toBeEmpty($place['name'].' '.$zoom);
        }
    }
    $this->get($url)->assertOk();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.arkansas', ['ittalya', 'unbekannt']))->assertNotFound();
    $this->get(route('maddraxiversum.tennessee', ['ittalya', 'memvess']))->assertForbidden();
    $journeys = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk();
    expect(array_column($journeys->json('legs'), 'cycle'))->not->toContain(2);
});

test('the Arkansas bank and Memvess follow separate unlocks even in the same plan image', function (): void {
    $arkansas = new MaddraxiversumFog(['arkansas']);
    $tennessee = new MaddraxiversumFog(['tennessee']);
    $west = [35.14393, -90.109];
    $east = [35.149444, -90.048889];
    expect($arkansas->regionAt(...$west))->toBe('arkansas')
        ->and($arkansas->contains(...$east))->toBeFalse()
        ->and($tennessee->regionAt(...$east))->toBe('tennessee')
        ->and($tennessee->contains(...$west))->toBeFalse()
        ->and($arkansas->contains(35.065, -100.46))->toBeFalse();
    $url = route('maddraxiversum.arkansas', ['ittalya', 'westufer']);
    foreach ([['arkansas'], ['arkansas', 'tennessee']] as $regions) {
        $map = $this->actingAs($this->unlockedMapMember($regions))->get('/maddraxiversum')->assertOk();
        $places = collect($map->viewData('places'))->pluck('name');
        expect($places->contains('Memvess'))->toBe(count($regions) === 2)
            ->and($places->filter(fn ($name) => $name === 'Westufer'))->toHaveCount(1);
        $image = imagecreatefromstring($this->get($url)->assertOk()->streamedContent());
        expect(imagecolorat($image, 649, 425))->toBeGreaterThan(0)
            ->and(imagecolorat($image, 824, 406) > 0)->toBe(count($regions) === 2);
    }
});

test('Arkansas labels have local targets and the Ozarks keep their global overview', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $this->actingAs($this->unlockedMapMember([]))->getJson($url)->assertOk()
        ->assertDontSee('Arkansas')->assertDontSee('Trans-Meeraka-Linie')->assertDontSee('Interstate 40');
    $levels = $this->actingAs($this->unlockedMapMember(['arkansas']))->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = collect($levels[$zoom])->keyBy('name');
        expect($names->has('Arkansas'))->toBe($zoom <= 9);
        if ($zoom >= 8) {
            expect($names['Arkansas River']['focus'])->toBe(['lat' => 35.456892, 'lon' => -93.907642, 'zoom' => 12]);
        }
    }
    expect(array_column($levels[10], 'name'))->toContain('Ozark Mountains', 'Interstate 40', 'Miispii')
        ->and(array_column($levels[12], 'name'))->toContain('Trans-Meeraka-Linie');
    $world = File::json(resource_path('maps/maddraxiversum/labels.json'));
    expect(collect($world[6])->firstWhere('name', 'Ozark Mountains')['region'])->toBe('world');
});

test('the Arkansas atlas links all 25 terrain views and the profile to the two sites', function (): void {
    $this->actingAs($this->unlockedMapMember(['arkansas']));
    $catalog = File::json(resource_path('maps/maddraxiversum/arkansas.json'));
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(26)
        ->and(collect($sections)->pluck('zoom')->filter()->unique()->sort()->values()->all())->toBe(range(7, 12))
        ->and($sections['brueckenplan']['scale'])->toBe(4)
        ->and($sections['brueckenplan']['origin'])->toBe($sections['zugdach']['origin'])
        ->and($sections['waldtal']['points'])->toBeEmpty();
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.arkansas', ['ittalya', $id]));
        if (isset($section['profile'])) {
            $response->assertNotFound();
            expect($id)->toBe('hoehenprofil');

            continue;
        }
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        $image = imagecreatefromstring($response->streamedContent());
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
            ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty()
                ->and($sections)->toHaveKey($point['next'])
                ->and(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0, $id.' '.$point['site']);
        }
        foreach ($section['labels'] ?? [] as $label) {
            expect(imagecolorat($image, $label['x'], $label['y']))->toBeGreaterThan(0, $id.' '.$label['name']);
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('MX 42 follows the old Interstate 40 before turning south and keeps the clipped ride anonymous', function (): void {
    $legs = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs']);
    $ride = $legs->sole('title', 'Auf zwei Rhiffalos');
    $turn = [35.13355, -90.4643];
    expect($ride)->toMatchArray(['book' => 42, 'cycle' => 2, 'mode' => 'ride', 'who' => 'both'])
        ->and($ride['path'][0])->toBe([35.149444, -90.048889])
        ->and($ride['path'])->toContain($turn, [34.475, -92.464])
        ->and(array_last($ride['path']))->toBe($legs->sole('title', 'Nachtlager im Waldhain')['path'][0]);
    $url = route('maddraxiversum.journeys', 'ittalya');
    $response = $this->actingAs($this->unlockedMapMember(['arkansas'], [2]))->getJson($url)->assertOk()
        ->assertDontSee('Woodsboro')->assertDontSee('Auf zwei Rhiffalos');
    $stage = collect($response->json('legs'))->sole(fn ($leg) => in_array($turn, $leg['path'], true));
    expect($stage)->toMatchArray(['cycle' => 2, 'mode' => 'ride', 'who' => 'both'])
        ->not->toHaveKeys(['book', 'title', 'place', 'body'])
        ->and($stage['path'])->not->toContain($ride['path'][0], array_last($ride['path']));
});
