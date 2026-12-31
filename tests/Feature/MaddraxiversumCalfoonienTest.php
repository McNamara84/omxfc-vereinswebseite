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

test('Calfoonien costs 50 Baxx and adds plans to both free coastal sites without replacing them', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 50);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk();
    $this->assertRegionPlanLocked($map, 'calfoonien');
    expect(collect($map->viewData('offers'))->sole('country', 'calfoonien'))
        ->toMatchArray(['title' => 'Calfoonien', 'cost' => 50]);
    $free = collect($map->viewData('places'));
    expect($free->pluck('name'))->not->toContain('Oase der Hundert', 'El’ay');
    foreach (['Sub’Sisco', 'Sisco South'] as $name) {
        expect($free->sole('name', $name))->not->toHaveKeys(['cityPlan', 'planAtlas', 'planTitle', 'planRequires']);
    }
    foreach ($free->sole('name', 'Sisco South')['layouts'] as $layout) {
        expect($layout['fogAnchors'])->toBe([]);
    }
    $coast = route('maddraxiversum.calfoonien', ['ittalya', 'sub-sisco']);
    $this->get($coast)->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'calfoonien');
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 50])->assertCreated()->assertExactJson(['cost' => 50]);
    $this->postJson($purchase, ['cost' => 50])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk();
    expect($map->viewData('regionPlans'))->toBe(['calfoonien']);
    $this->get('/maddraxiversum/plan/calfoonien')->assertOk()->assertSee('Plan schließen')->assertSee('Hydrosseum');
    $places = collect($map->viewData('places'));
    foreach (['Sub’Sisco', 'Sisco South'] as $name) {
        expect($places->sole('name', $name)['planAtlas'])->toBe('calfoonien');
    }
    $atlas = $this->regionPlan('calfoonien');
    expect($atlas['sections'])->toHaveCount(95)->not->toHaveKeys(['mojave', 'todeszone'])
        ->and(array_column($atlas['sections'], 'worldLabels'))->toBeEmpty()
        ->and($atlas['sites'])->not->toHaveKeys(['drakullen', 'schaedellinie'])
        ->and($places->sole('name', 'Moontey')['aliases'])->toContain('Mont Reyy')
        ->and($places->sole('name', 'Adobe-Central')['type'])->toBe('bunker');
    $regional = $places->where('planAtlas', 'calfoonien');
    expect($regional)->toHaveCount(47);
    foreach ($regional as $place) {
        expect($atlas['sections'])->toHaveKey($place['cityPlan']);
        foreach ($place['layouts'] as $zoom => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], $place['name'].' Z'.$zoom);
        }
    }
    $this->get($coast)->assertOk();
    $this->get(route('maddraxiversum.calfoonien', ['welt', 'uebersicht']))->assertForbidden();
    $this->get(route('maddraxiversum.nevada', ['ittalya', 'reeno']))->assertForbidden();
    foreach (['mojave', 'todeszone', 'karte-todeszone', 'vergleich-sueden', 'vergleich-norden', 'unbekannt'] as $id) {
        $this->get(route('maddraxiversum.calfoonien', ['ittalya', $id]))->assertNotFound();
    }
});

test('each Calfoonien route comparison needs its own cycle and has working links', function (array $cycles, int $count): void {
    $this->actingAs($this->unlockedMapMember(['calfoonien'], $cycles));
    $atlas = $this->regionPlan('calfoonien');
    $sections = $atlas['sections'];
    expect($sections)->toHaveCount($count)
        ->and(array_column($sections, 'schema'))->toHaveCount(12)
        ->and($sections['watsonville']['year'])->toBe('2011')
        ->and($sections['mont-reyy']['year'])->toBe('2486');
    foreach ([2 => 'vergleich-sueden', 3 => 'vergleich-norden'] as $cycle => $id) {
        $response = $this->get(route('maddraxiversum.calfoonien', ['ittalya', $id]));
        if (! in_array($cycle, $cycles, true)) {
            $response->assertNotFound();

            continue;
        }
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $image = imagecreatefromstring($response->streamedContent());
        expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
    }
    $seen = [];
    foreach ($sections as $section) {
        expect($sections)->toHaveKey($section['next']);
        $this->assertFileExists(resource_path('maps/maddraxiversum/calfoonien/'.$section['mapImage'].'.webp'));
        foreach ($section['schema']['rows'] ?? [] as $row) {
            foreach ($row['entries'] as $cell) {
                if (isset($cell['section'])) {
                    expect($sections)->toHaveKey($cell['section']);
                } else {
                    expect($cell['url'])->toStartWith('https://de.maddraxikon.com/')->toContain('&oldid=');
                }
            }
        }
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($atlas['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty()
                ->and($point['labelX'])->toBeGreaterThan(0)
                ->and($point['labelX'] + $point['width'])->toBeLessThan(1152)
                ->and($point['labelY'])->toBeBetween(1, 811);
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($atlas['sites']));
})->with([[[2], 103], [[3], 100], [[2, 3], 108]]);

test('Calfoonien has a local Mojave label and does not unlock Reeno', function (): void {
    $this->actingAs($this->unlockedMapMember(['calfoonien']));
    $fog = new MaddraxiversumFog(['calfoonien']);
    expect($fog->contains(39.529902568, -119.8142538))->toBeFalse()
        ->and($fog->contains(40.144846, -120.1521))->toBeTrue();
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach (range(6, 12) as $zoom) {
        $labels = collect($levels[$zoom]);
        expect($labels->contains('name', 'Calfoonien'))->toBe($zoom <= 8);
        if ($zoom >= 10) {
            expect($labels->sole('name', 'Mojave-Wüste')['focus'])->toBe(['lat' => 35.019, 'lon' => -116.13, 'zoom' => 12])
                ->and($labels->pluck('name'))->toContain('San’andra-See', 'Mount Wilson', 'Mount Whitney');
        }
    }
});

test('the Calfoonien paths meet at Muniport, Arco Plaza and Fresno and stop at the stilt village', function (): void {
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $books = collect($data['books'])->keyBy('number');
    $legs = collect($data['legs'])->whereIn('book', [47, 48, 49, 57, 58])->values();
    expect($legs)->toHaveCount(7);
    foreach ($legs as $i => $leg) {
        expect($leg['estimated'])->toBeTrue();
        if ($i > 0) {
            expect($leg['path'][0])->toBe(array_last($legs[$i - 1]['path']));
        }
    }
    expect($legs[0]['path'])->toContain([34.75, -116.55], [34.45, -117.005])
        ->and($legs[1]['path'])->toContain([34.326, -117.429])
        ->and(array_last($legs[1]['path']))->toBe($books[47]['point'])
        ->and(array_last($legs[2]['path']))->toBe([34.227222, -118.056667])
        ->and($legs[3]['path'])->toContain([34.1487, -118.1481], [34.170833, -118.25])
        ->and(array_last($legs[3]['path']))->toBe($books[48]['point'])
        ->and(array_last($legs[4]['path']))->toBe($books[49]['point'])
        ->and($legs[5]['path'])->toContain($books[57]['point'])
        ->and($legs[6]['path'])->toContain([36.743, -121.205], [36.867, -121.57])
        ->and(array_last($legs[6]['path']))->toBe([37.708, -122.445]);
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember([], [3]))->getJson($url)->assertOk()->assertDontSee('Mont Reyy');
    $journeys = $this->actingAs($this->unlockedMapMember(['calfoonien'], [2, 3]))
        ->getJson($url)->assertOk()->assertSee('Mont Reyy')->assertDontSee('Nach dem Flug aus Texas');
    expect(array_column($journeys->json('books'), 'number'))->toContain(47, 48, 49, 52, 54, 57, 58);
});

test('Calfoonien keeps both bays and the salt lake on the same side of the coastline at the detail transition', function (): void {
    // San’andra-See, nördliche und südliche Bucht, Fresno, El’ay und Bakersfield.
    $samples = [
        [37.51, -122.126, true], [35.21, -119.98, true], [33.779, -118.018, true],
        [36.78, -119.79, false], [34.052222, -118.243611, false], [35.373333, -119.018611, false],
    ];
    $root = resource_path('maps/maddraxiversum');
    foreach (range(5, 8) as $zoom) {
        $size = 256 << $zoom;
        foreach ($samples as [$lat, $lon, $water]) {
            $x = (int) ($size * ($lon + 180) / 360);
            $y = (int) ($size * (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2);
            if ($zoom <= 6) {
                $image = imagecreatefrompng("{$root}/{$zoom}/".intdiv($x, 256).'/'.intdiv($y, 256).'.png');
                $pixel = imagecolorat($image, $x % 256, $y % 256);
            } else {
                $image = imagecreatefromwebp("{$root}/calfoonien/{$zoom}/".intdiv($x, 1024).'/'.intdiv($y, 1024).'.webp');
                $pixel = imagecolorat($image, $x % 1024, $y % 1024);
            }
            // Blau dominiert im Wasser. Kleine Abweichungen durch das Resampling sind zulässig.
            $this->assertSame($water, ($pixel & 255) > (($pixel >> 16) & 255) + 35, "Z{$zoom} · {$lat}, {$lon}");
        }
    }
});
