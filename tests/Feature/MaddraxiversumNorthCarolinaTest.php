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

test('North Carolina costs 15 Baxx and grants the six places and private atlas independently of Virginia', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 15);
    $this->actingAs($member);
    $url = route('maddraxiversum.north-carolina', ['ittalya', 'roanoke-research']);
    $world = route('maddraxiversum.north-carolina', ['welt', 'roanoke-research']);
    $purchase = route('maddraxiversum.purchase', 'north-carolina');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('XL-339')->assertDontSee('Croatoan');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['XL-339', 'Croatoan']);
    $this->assertRegionPlanLocked($start, 'north-carolina');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'north-carolina'))
        ->toMatchArray(['title' => 'North Carolina', 'cost' => 15]);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 15])->assertCreated()->assertExactJson(['cost' => 15]);
    $this->postJson($purchase, ['cost' => 15])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['north-carolina']);
    $this->get('/maddraxiversum/plan/north-carolina')->assertOk()->assertSee('Croatoan');
    $places = collect($page->viewData('places'))->where('planAtlas', 'north-carolina');
    expect($places->pluck('minZoom', 'name')->all())->toBe([
        'Ashville' => 7, 'Raleigh' => 7, 'Pass' => 10, 'Militärdepot' => 10, 'Roanoke' => 10, 'XL-339' => 10,
    ]);
    $this->get($url)->assertOk();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.north-carolina', ['ittalya', 'klippe']))->assertNotFound();
    $this->get(route('maddraxiversum.north-carolina', ['ittalya', 'unbekannt']))->assertNotFound();
});

test('both Roanoke locations stay on protected land while the strait remains free', function (): void {
    $neighbours = new MaddraxiversumFog(['virginia', 'tennessee']);
    $nc = new MaddraxiversumFog(['north-carolina']);
    foreach ([[35.938333, -75.709722], [35.888611, -75.661389], [35.939015, -75.7065]] as $point) {
        expect($neighbours->regionAt(...$point))->toBeNull()
            ->and($nc->regionAt(...$point))->toBe('north-carolina');
    }
    expect($neighbours->regionAt(35.903, -75.737))->toBe('sea')
        ->and($nc->contains(35.903, -75.737))->toBeTrue()
        ->and($nc->contains(37.413611, -79.1425))->toBeFalse()
        ->and($nc->contains(35.281944, -86.377778))->toBeFalse();
});

test('each state grants only its own Roanoke River anchor and focus', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['virginia']));
    $va = $this->getJson($url)->assertOk()->json('levels');
    $this->actingAs($this->unlockedMapMember(['north-carolina']));
    $nc = $this->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $z) {
        $names = array_column($nc[$z], 'name');
        expect(array_column($va[$z], 'name'))->not->toContain('North Carolina', 'Roanoke Island')
            ->and($names)->toContain('Roanoke Island')
            ->and($names)->not->toContain('Virginia')
            ->and(in_array('North Carolina', $names, true))->toBe($z <= 9);
        if ($z >= 8 && $z <= 11) {
            expect($names)->toContain('Appalachen');
        }
        if ($z >= 9) {
            $river = collect($nc[$z])->firstWhere('name', 'Roanoke River');
            expect($river['focus']['lat'])->toBe(35.9432)
                ->and($river)->not->toHaveKeys(['region', 'alternatives']);
        }
        if ($z >= 10) {
            $river = collect($va[$z])->firstWhere('name', 'Roanoke River');
            expect($river['lat'])->toBe(37.258)
                ->and($river)->not->toHaveKeys(['region', 'alternatives']);
        }
    }
});

test('the North Carolina atlas exposes 24 masked sections and seven linked schematic plans', function (): void {
    $this->actingAs($this->unlockedMapMember(['north-carolina']));
    $catalog = File::json(resource_path('maps/maddraxiversum/north-carolina.json'));
    $sections = $catalog['sections'];
    $profiles = array_filter($sections, fn (array $section): bool => isset($section['drawing']));
    expect($sections)->toHaveCount(31)
        ->and($catalog['sites'])->toHaveCount(40)
        ->and(array_keys($profiles))->toBe(['capitol', 'klippe', 'dorf', 'gasthaus', 'station', 'raumplan', 'hauptlabor'])
        ->and(array_values(array_unique(array_column($sections, 'zoom'))))->toEqualCanonicalizing(range(7, 12))
        ->and($sections['capitol']['year'])->toBe('2517')
        ->and($sections['kitty-hawk']['year'])->toBe('1903')
        ->and($sections['strand']['year'])->toBe('1587')
        ->and($sections['dorf']['year'])->toBe('1588')
        ->and($sections['gasthaus']['year'])->toBe('1588');
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        if (isset($profiles[$id])) {
            expect(array_column($section['points'], 'number'))->toBe(range(1, count($section['points'])))
                ->and(File::size(resource_path("maps/maddraxiversum/north-carolina/{$id}.svg")))->toBeGreaterThan(0);
        } else {
            $response = $this->get(route('maddraxiversum.north-carolina', ['ittalya', $id]));
            $response->assertOk()->assertHeader('Content-Type', 'image/webp');
            $image = imagecreatefromstring($response->streamedContent());
            expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
                ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        }
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty();
            if (! isset($profiles[$id])) {
                expect(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0, $id.' '.$point['site'])
                    ->and($point['labelX'])->toBeGreaterThanOrEqual(0)
                    ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152);
            }
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});
