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

test('Floydaa protects the eight sites and the inland lake separately from the free seas for 30 Baxx', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 30);
    $this->actingAs($member);
    $plan = route('maddraxiversum.floydaa', ['ittalya', 'raumhafen']);
    $world = route('maddraxiversum.floydaa', ['welt', 'raumhafen']);
    $page = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Tor’is')->assertDontSee('Bunker Canaral');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Tor’is', 'Bunker Canaral']);
    $this->assertRegionPlanLocked($page, 'floydaa');
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertForbidden();
    $pixel = fn (): int => imagecolorat(imagecreatefromstring($this->get('/maddraxiversum/karte/ittalya/12/1128/1729')
        ->assertOk()->streamedContent()), 205, 102);
    expect($pixel())->toBe(0);
    $purchase = route('maddraxiversum.purchase', 'floydaa');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 30])->assertCreated()->assertExactJson(['cost' => 30]);
    $this->postJson($purchase, ['cost' => 30])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and($pixel())->toBeGreaterThan(0);
    $this->get($world)->assertForbidden();
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Bootsgrotte');
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Tor’is')->assertDontSee('Bootsgrotte');
    expect($map->viewData('regionPlans'))->toBe(['floydaa']);
    $this->get('/maddraxiversum/plan/floydaa')->assertOk()->assertSee('Tor’is')->assertSee('Bunker Canaral');
    $names = array_column($map->viewData('places'), 'name');
    expect($names)->toContain('Jacs', 'Titusville', 'Taampa', 'Laago', 'Peersburg', 'Kennedy Space Center', 'Tor’is', 'Bunker Canaral')
        ->not->toContain('Gainesville', 'Orlando', 'Miami', 'Perrine', 'Fort Lauderdale');
    $base = new MaddraxiversumFog;
    $unlocked = new MaddraxiversumFog(['floydaa']);
    $places = collect(File::json(resource_path('maps/maddraxiversum/places.json')))->where('region', 'floydaa');
    expect($places)->toHaveCount(8);
    foreach ($places as $place) {
        expect($base->regionAt($place['lat'], $place['lon']))->toBeNull()
            ->and($unlocked->regionAt($place['lat'], $place['lon']))->toBe('floydaa');
    }
    foreach ([[27.154, -80.149], [27.9, -82.41], [27.78, -82.5], [28.56, -80.773]] as $point) {
        expect($base->regionAt(...$point))->toBe('sea')->and($unlocked->contains(...$point))->toBeTrue();
    }
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach (range(7, 12) as $z) {
        $labels = array_column($levels[$z], 'name');
        expect(in_array('Floydaa', $labels, true))->toBe($z <= 9)
            ->and(in_array('Ok’cho’bee-See', $labels, true))->toBe($z >= 8)
            ->and(in_array('Kelpwald', $labels, true))->toBe($z >= 10);
    }
});

test('the Floydaa atlas masks twelve maps at their native zoom and keeps the separate lake profile navigable', function (): void {
    $this->actingAs($this->unlockedMapMember(['floydaa']));
    $data = File::json(resource_path('maps/maddraxiversum/floydaa.json'));
    $sections = $data['sections'];
    expect($sections)->toHaveCount(13)
        ->and($sections['raumhafen'])->toMatchArray(['year' => '2517', 'zoom' => 11])
        ->and($sections['seeschnitt']['points'])->toHaveCount(4);
    $ids = [];
    foreach ($sections as $name => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.floydaa', ['ittalya', $name]));
        if ($name === 'seeschnitt') {
            $response->assertNotFound();
            expect($section['profile'])->toBeTrue();
        } else {
            $response->assertOk()->assertHeader('Content-Type', 'image/webp');
            $image = imagecreatefromstring($response->streamedContent());
            expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
                ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        }
        foreach ($section['points'] as $point) {
            $ids[] = $point['site'];
            expect($point['direction'])->not->toBeEmpty()
                ->and($sections)->toHaveKey($point['next'])
                ->and($data['sites'][$point['site']]['url'])->toContain('&oldid=');
            if ($name !== 'seeschnitt') {
                expect(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0)
                    ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152);
            }
        }
    }
    expect($ids)->toHaveCount(20)->toEqualCanonicalizing(array_keys($data['sites']));
});

test('Canaral book locations require both Floydaa and the corresponding journey cycle', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    foreach ([[[], [2, 3]], [['floydaa'], []]] as [$countries, $cycles]) {
        $books = $this->actingAs($this->unlockedMapMember($countries, $cycles))->getJson($url)->assertOk()->json('books');
        expect(array_column($books, 'number'))->not->toContain(36, 43, 50);
    }
    $response = $this->actingAs($this->unlockedMapMember(['floydaa'], [2, 3]))->getJson($url)->assertOk();
    $books = array_column($response->json('books'), null, 'number');
    expect($books)->toHaveKeys([36, 43, 50]);
    foreach ([36, 43, 50] as $number) {
        expect($books[$number]['body'].$books[$number]['sub'])->not->toContain('Waashton', 'Takeos Enklave');
    }
});
