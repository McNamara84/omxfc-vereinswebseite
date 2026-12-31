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

test('Georgia costs 10 Baxx and grants all four places and the atlas only once', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $this->actingAs($member);
    $url = route('maddraxiversum.georgia', ['ittalya', 'alentaa']);
    $world = route('maddraxiversum.georgia', ['welt', 'alentaa']);
    $purchase = route('maddraxiversum.purchase', 'georgia');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Sutton-Farm')->assertDontSee('Hardins Haus');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Sutton-Farm', 'Hardins Haus']);
    $this->assertRegionPlanLocked($start, 'georgia');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'georgia'))
        ->toMatchArray(['title' => 'Georgia', 'cost' => 10]);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 9])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 10])->assertCreated()->assertExactJson(['cost' => 10]);
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['georgia']);
    $this->get('/maddraxiversum/plan/georgia')->assertOk()->assertSee('Hardins Haus');
    $places = collect($page->viewData('places'))->where('planAtlas', 'georgia');
    expect($places->pluck('minZoom', 'name')->all())->toBe([
        'Alentaa' => 7, 'Alter Flughafen' => 10, 'Sutton-Farm' => 10, 'Dorf bei der Farm' => 12,
    ]);
    $planSections = $this->regionPlan('georgia')['sections'];
    foreach ($places as $place) {
        $section = $planSections[$place['cityPlan']];
        expect(array_column($section['points'], 'site'))->toContain($place['cityPlanSite']);
    }
    $this->get($url)->assertOk();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.georgia', ['ittalya', 'unbekannt']))->assertNotFound();
    $this->get(route('maddraxiversum.south-carolina', ['ittalya', 'coolamba']))->assertForbidden();
});

test('Georgia and its neighbours keep their land separate while the Atlantic stays free', function (): void {
    $other = new MaddraxiversumFog(['south-carolina', 'north-carolina', 'tennessee', 'floydaa']);
    $georgia = new MaddraxiversumFog(['georgia']);
    foreach ([[33.756944, -84.390278], [33.7908, -84.1917], [34.875, -83.812], [30.821, -82.285], [30.94, -82.17], [31.444737, -81.409936]] as $point) {
        expect($other->regionAt(...$point))->toBeNull()
            ->and($georgia->regionAt(...$point))->toBe('georgia');
    }
    foreach ([[31.409, -81.406], [31.5, -81.1]] as $water) {
        expect($other->regionAt(...$water))->toBe('sea')
            ->and($georgia->contains(...$water))->toBeTrue();
    }
    expect($georgia->contains(34.00071, -81.034814))->toBeFalse()
        ->and($georgia->contains(30.332, -81.656))->toBeFalse();
});

test('Georgia and the Appalachian foothills focus on local points only after unlocking', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $other = $this->actingAs($this->unlockedMapMember(['south-carolina']))->getJson($url)->assertOk()->json('levels');
    $georgia = $this->actingAs($this->unlockedMapMember(['georgia']))->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        expect(array_column($other[$zoom], 'name'))->not->toContain('Georgia');
        $labels = collect($georgia[$zoom])->keyBy('name');
        expect($labels->has('South Carolina'))->toBeFalse()
            ->and($labels->has('Georgia'))->toBe($zoom <= 9);
        if ($zoom <= 9) {
            expect($labels['Georgia']['focus'])->toBe(['lat' => 33.756944, 'lon' => -84.390278, 'zoom' => 12]);
        }
        if (in_array($zoom, [9, 10], true)) {
            expect($labels['Appalachen'])->not->toHaveKeys(['region', 'alternatives'])
                ->and($labels['Appalachen']['focus'])->toBe(['lat' => 34.875, 'lon' => -83.812, 'zoom' => 12]);
        }
    }
});

test('all Georgia views protect the images and keep the historical farm on the same terrain', function (): void {
    $this->actingAs($this->unlockedMapMember(['georgia']));
    $catalog = File::json(resource_path('maps/maddraxiversum/georgia.json'));
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(41)
        ->and(array_values(array_unique(array_column($sections, 'zoom'))))->toBe(range(7, 12))
        ->and($sections['hof']['origin'])->toBe($sections['hofstelle']['origin'])
        ->and($sections['hof']['year'])->toBe('2555')
        ->and($sections['hofstelle'])->not->toHaveKey('year')
        ->and($sections['rollfeld']['year'])->toBe('2117')
        ->and(array_column($sections['stadtplan']['points'], 'site'))->toBe(['haus', 'ring', 'zucht']);
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.georgia', ['ittalya', $id]));
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        $image = imagecreatefromstring($response->streamedContent());
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
            ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty()
                ->and(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0, $id.' '.$point['site'])
                ->and($point['labelX'])->toBeGreaterThanOrEqual(0)
                ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152);
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});
