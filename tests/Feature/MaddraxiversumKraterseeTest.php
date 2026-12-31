<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Reward;
use App\Services\MaddraxiversumAccess;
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

test('the Kratersee belongs to existing base purchases and keeps the twelve shores independent', function (): void {
    $member = $this->actingMember('Mitglied', 140);
    $this->purchaseMaddraxiversumReward($member);
    $this->actingAs($member);
    $url = route('maddraxiversum.index');
    $map = $this->get($url)->assertOk();
    $guide = $map->viewData('kratersee');
    $offers = collect($map->viewData('offers'))->keyBy('country');
    expect($guide)->toHaveCount(13)
        ->and($guide['sea']['sites'])->toHaveCount(12)->toContain('Standort des Wandlers', 'Astaana im Becken')
        ->and(Reward::where('slug', 'maddraxiversum-kratersee')->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'kratersee'), ['cost' => 0])->assertNotFound();
    foreach (array_diff_key($guide, ['sea' => true]) as $key => $region) {
        expect(array_keys($region))->toBe(['label'])
            ->and($offers[$key]['cost'])->toBe(20);
    }
    $this->getJson(route('maddraxiversum.places'))->assertOk()
        ->assertSee('Standort des Wandlers')->assertDontSee(['Kristallfestung', 'Lagtai', 'Bluterde', 'Astaana am Esil']);
    $this->postJson(route('maddraxiversum.purchase', 'mongolei'), ['cost' => 20])->assertCreated();
    $this->postJson(route('maddraxiversum.purchase', 'irkutsk'), ['cost' => 20])->assertCreated();
    $map = $this->get($url)->assertOk();
    $guide = $map->viewData('kratersee');
    expect($guide['mongolei']['sites'])->toContain('Karachoto', 'Lagtai')
        ->and($guide['irkutsk']['sites'])->toContain('Bluterde', 'Zweiter Landrest')
        ->and($guide['jakutien'])->not->toHaveKey('sites')
        ->and(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1]);
    $this->getJson(route('maddraxiversum.places'))->assertOk()
        ->assertSee(['Lagtai', 'Bluterde', 'Zweiter Landrest'])->assertDontSee(['Kristallfestung', 'Ma’an’tschech']);
});

test('all Kratersee views have terrain and each Z12 place belongs to exactly one guide', function (): void {
    $root = resource_path('maps/maddraxiversum');
    $coverage = File::json($root.'/kratersee/coverage.json');
    $places = array_column(File::json($root.'/places.json'), null, 'name');
    $guide = File::json($root.'/kratersee-guide.json');
    $seen = [];
    foreach ($guide as $key => $region) {
        $fog = new MaddraxiversumFog([$key]);
        expect(array_column($region['steps'], 'zoom'))->toBe(range(4, 11));
        foreach ($region['sites'] as $name) {
            $place = $places[$name];
            expect($place['region'])->toBe($key)
                ->and($fog->contains($place['lat'], $place['lon']))->toBeTrue();
            $seen[] = $name;
            foreach (range(7, 12) as $z) {
                $x = (int) floor(($place['lon'] + 180) * (1 << $z) / 360);
                $y = (int) floor((1 - asinh(tan(deg2rad($place['lat']))) / M_PI) * (1 << $z) / 2);
                $ranges = array_chunk($coverage[$z][$y] ?? [], 2);
                $this->assertTrue(array_any($ranges, fn ($range) => $range[0] <= $x && $x <= $range[1]), "{$name} Z{$z}");
            }
        }
    }
    expect($seen)->toHaveCount(75)->and(array_unique($seen))->toHaveCount(75);
});

test('the same private detail tiles reveal the water before the land, including scaled terrain', function (): void {
    $pixel = function (float $lat, float $lon, int $zoom = 12): int {
        $x = (int) floor(($lon + 180) * (256 << $zoom) / 360);
        $y = (int) floor((1 - asinh(tan(deg2rad($lat))) / M_PI) * (256 << $zoom) / 2);
        $url = '/maddraxiversum/karte/ittalya/'.$zoom.'/'.intdiv($x, 256).'/'.intdiv($y, 256);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $tile = imagecreatefromstring($response->streamedContent());

        return imagecolorat($tile, $x % 256, $y % 256);
    };
    $this->actingAs($this->unlockedMapMember([]));
    foreach (range(7, 12) as $zoom) {
        expect($pixel(55, 117, $zoom))->toBeGreaterThan(0);
    }
    expect($pixel(39.713, 123.62))->toBeGreaterThan(0)
        ->and($pixel(62.028, 129.4173))->toBe(0)
        ->and($pixel(48.554, 134.46))->toBe(0);
    $this->actingAs($this->unlockedMapMember(['jakutien']));
    expect($pixel(62.028, 129.4173))->toBeGreaterThan(0)
        ->and($pixel(48.554, 134.46))->toBe(0);
});
