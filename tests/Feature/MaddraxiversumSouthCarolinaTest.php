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

test('South Carolina costs 10 Baxx and grants both cities without North Carolina', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $this->actingAs($member);
    $url = route('maddraxiversum.south-carolina', ['ittalya', 'chaalston']);
    $world = route('maddraxiversum.south-carolina', ['welt', 'chaalston']);
    $purchase = route('maddraxiversum.purchase', 'south-carolina');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Kaliils Lieferung')->assertDontSee('Coolamba');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Kaliils Lieferung', 'Coolamba']);
    $this->assertRegionPlanLocked($start, 'south-carolina');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'south-carolina'))
        ->toMatchArray(['title' => 'South Carolina', 'cost' => 10]);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 9])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 10])->assertCreated()->assertExactJson(['cost' => 10]);
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['south-carolina']);
    $this->get('/maddraxiversum/plan/south-carolina')->assertOk()->assertSee('Kaliils Lieferung');
    $places = collect($page->viewData('places'))->where('planAtlas', 'south-carolina');
    expect($places->pluck('minZoom', 'name')->all())->toBe(['Coolamba' => 7, 'Chaalston' => 7])
        ->and($places->pluck('cityPlanSite')->all())->toBe(['coolamba', 'chaalston']);
    $this->get($url)->assertOk();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.south-carolina', ['ittalya', 'unbekannt']))->assertNotFound();
    $this->get(route('maddraxiversum.north-carolina', ['ittalya', 'raleigh']))->assertForbidden();
});

test('the peninsula stays behind the fog while the waters around Chaalston remain free', function (): void {
    $north = new MaddraxiversumFog(['north-carolina']);
    $south = new MaddraxiversumFog(['south-carolina']);
    foreach ([[34.00071, -81.034814], [32.776475, -79.931051], [32.7982, -79.945], [32.8589, -79.984]] as $point) {
        expect($north->regionAt(...$point))->toBeNull()
            ->and($south->regionAt(...$point))->toBe('south-carolina');
    }
    foreach ([[32.745, -79.92], [32.776475, -79.88], [32.776475, -79.98]] as $water) {
        expect($north->regionAt(...$water))->toBe('sea')
            ->and($south->contains(...$water))->toBeTrue();
    }
    expect($south->contains(35.7796, -78.6382))->toBeFalse()
        ->and($south->contains(33.749, -84.388))->toBeFalse();
});

test('the state and Appalachian labels use only accessible local targets', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $north = $this->actingAs($this->unlockedMapMember(['north-carolina']))->getJson($url)->assertOk()->json('levels');
    $south = $this->actingAs($this->unlockedMapMember(['south-carolina']))->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        expect(array_column($north[$zoom], 'name'))->not->toContain('South Carolina');
        $labels = collect($south[$zoom])->keyBy('name');
        expect($labels->has('North Carolina'))->toBeFalse()
            ->and($labels->has('South Carolina'))->toBe($zoom <= 9);
        if ($zoom <= 9) {
            expect($labels['South Carolina']['focus'])->toBe(['lat' => 34.00071, 'lon' => -81.034814, 'zoom' => 12]);
        }
        if (in_array($zoom, [9, 10], true)) {
            expect($labels['Appalachen'])->not->toHaveKeys(['region', 'alternatives'])
                ->and($labels['Appalachen']['focus']['lat'])->toBe(35.0318);
        }
    }
});

test('all 23 atlas views are private and link to valid sections at the same scale for both coastal models', function (): void {
    $this->actingAs($this->unlockedMapMember(['south-carolina']));
    $catalog = File::json(resource_path('maps/maddraxiversum/south-carolina.json'));
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(23)
        ->and($sections['hoehenmodell']['origin'])->toBe($sections['chaalston']['origin'])
        ->and($sections['hoehenmodell']['zoom'])->toBe(12)
        ->and(array_column($sections['chaalston']['points'], 'site'))->toBe(['chaalston']);
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.south-carolina', ['ittalya', $id]));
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
