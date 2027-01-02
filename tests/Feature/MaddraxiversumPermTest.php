<?php

declare(strict_types=1);

namespace Tests\Feature;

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

test('one Perm purchase opens the entire region but neither Komi nor the Kratersee cycle', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $this->assertRegionPlanLocked($map, 'perm');
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'perm'))->toMatchArray(['title' => 'Region Perm', 'cost' => 20]);
    $this->get(route('maddraxiversum.perm', ['ittalya', 'peter12']))->assertForbidden();
    expect(collect($this->mapPlaces())->where('planAtlas', 'perm'))->toBeEmpty();

    $purchase = route('maddraxiversum.purchase', 'perm');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated();
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1]);
    $this->assertRegionPlanLocked($this->get('/maddraxiversum')->assertOk(), 'komi');
    $this->get(route('maddraxiversum.perm', ['welt', 'peter12']))->assertForbidden();
    $this->get(route('maddraxiversum.perm', ['ittalya', 'peter13']))->assertNotFound();
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->assertDontSee('Die Bunkerliga');
    $fog = new MaddraxiversumFog(['perm']);
    expect($fog->contains(59.0167, 54.6667))->toBeTrue() // Kudymkar im früheren Autonomen Kreis
        ->and($fog->contains(58.8, 59.3))->toBeFalse()
        ->and($fog->contains(64.4, 55.0))->toBeFalse();
});

test('seven Perm locations share georeferenced relief and reach Z12 without a separate plan', function (): void {
    $this->actingAs($this->unlockedMapMember(['perm']));
    /** @var array<string, array{lat: float, lon: float, mapTopic: string, layouts: array<int, array{offset?: array{int, int}, diameter: int}>, estimateKm?: int}> $places */
    $places = collect($this->mapPlaces())->where('planAtlas', 'perm')->keyBy('name')->all();
    expect(array_keys($places))->toEqualCanonicalizing(['Perm', 'Perm I', 'Perm II', 'Militärlager', 'Kama', 'Kams’koe-See', 'Westhang des Urals']);
    foreach ([['Perm', 'Perm I'], ['Perm II', 'Militärlager']] as [$anchor, $offset]) {
        expect([$places[$anchor]['lat'], $places[$anchor]['lon']])->toBe([$places[$offset]['lat'], $places[$offset]['lon']]);
        foreach ($places[$offset]['layouts'] as $layout) {
            expect(abs($layout['offset'][1] ?? 0))->toBeGreaterThan($layout['diameter']);
        }
    }
    expect($places['Perm II']['estimateKm'] ?? null)->toBe(15);
    /** @var array<string, array{view: string, zoom: int, title: string, url: string, oldid: int, origin: array{int, int}}> $sections */
    $sections = $this->regionPlan('perm')['sections'];
    foreach ($places as $place) {
        $section = $sections[$place['mapTopic']];
        expect($section['zoom'])->toBe(12);
        [$x, $y] = $section['origin'];
        $world = 256 << 12;
        expect(($place['lon'] + 180) * $world / 360 - $x)->toBeBetween(0, 1152)
            ->and((1 - asinh(tan(deg2rad($place['lat']))) / M_PI) * $world / 2 - $y)->toBeBetween(0, 812);
    }
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($section['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=')
            ->and($section['oldid'])->toBeGreaterThan(0);
        if (isset($seen[$section['view']])) {
            continue;
        }
        $seen[$section['view']] = $section['zoom'];
        $response = $this->get(route('maddraxiversum.perm', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $size = getimagesizefromstring($response->streamedContent());
        $this->assertNotFalse($size);
        expect(array_slice($size, 0, 3))->toBe([1152, 812, IMAGETYPE_WEBP]);
    }
    expect($seen)->toHaveCount(17)->and(array_values(array_unique($seen)))->toBe(range(4, 12));
});

test('MX 86 meets Perm I and continues from the estimated Perm II into MX 88 only inside the visible area', function (): void {
    $this->actingAs($this->unlockedMapMember(['komi'], [4]));
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->assertDontSee('Die Bunkerliga');
    $this->actingAs($this->unlockedMapMember(['perm'], [4]));
    $response = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->assertDontSee('Ramenki-Portal');
    /** @var array<string, array{lat: float, lon: float}> $places */
    $places = collect($this->mapPlaces())->keyBy('name')->all();
    $first = [$places['Perm I']['lat'], $places['Perm I']['lon']];
    $second = [$places['Perm II']['lat'], $places['Perm II']['lon']];
    /** @var list<array{number: int, point: array{float, float}}> $books */
    $books = $response->json('books');
    expect(collect($books)->sole('number', 86)['point'])->toBe($first);
    /** @var array{legs: list<array{book: int, path: list<array{float, float}>, estimated?: bool}>} $data */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $fog = new MaddraxiversumFog(['perm']);
    $legs = collect($data['legs']);
    expect(array_slice($legs->sole('book', 86)['path'], -2))->toBe([$first, $second])
        ->and($legs->sole('book', 88)['path'][0])->toBe($second);
    /** @var list<array{path: list<array{float, float}>, estimated?: bool}> $visible */
    $visible = $response->json('legs');
    foreach ([86, 88] as $number) {
        $paths = $fog->visiblePaths($legs->sole('book', $number)['path']);
        expect($paths)->not->toBeEmpty();
        foreach ($paths as $path) {
            $part = collect($visible)->sole('path', $path);
            expect($part['estimated'] ?? false)->toBeTrue();
        }
    }
});
