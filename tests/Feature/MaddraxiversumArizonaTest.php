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

test('Arizona costs 20 Baxx and grants one Dam without the neighbouring states or Meeraka', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $purchase = route('maddraxiversum.purchase', 'arizona');
    $plan = route('maddraxiversum.arizona', ['ittalya', 'innenplan']);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Jourlain')->assertDontSee('Blubba-Lounge');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Jourlain', 'Blubba-Lounge']);
    $this->assertRegionPlanLocked($map, 'arizona');
    expect(collect($map->viewData('offers'))->sole('country', 'arizona'))
        ->toMatchArray(['title' => 'Arizona', 'cost' => 20]);
    $this->get($plan)->assertForbidden();
    $this->get(route('maddraxiversum.arizona', ['ittalya', 'graancan']))->assertForbidden();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk();
    expect($map->viewData('regionPlans'))->toBe(['arizona']);
    $this->get('/maddraxiversum/plan/arizona')->assertOk()->assertSee('Jourlain')->assertSee('Halle des Heilens');
    $catalog = $this->regionPlan('arizona');
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(56)->not->toHaveKeys(['fundort', 'grenze']);
    $places = collect($map->viewData('places'))->where('planAtlas', 'arizona');
    expect($places)->toHaveCount(13)
        ->and($places->sole('name', 'Dam'))->toMatchArray(['lat' => 36.015996, 'lon' => -114.737797])
        ->and($places->sole('name', 'Serpentine'))->toMatchArray(['minZoom' => 10, 'type' => 'history'])
        ->and($places->sole('name', 'Bahnhof Mandaluz')['minZoom'])->toBe(12)
        ->and($places->pluck('name')->all())->not->toContain('Phoenix', 'Palo Verde', 'Peach Springs', 'Las Vegas');
    foreach ($places as $place) {
        expect($sections)->toHaveKey($place['cityPlan']);
        foreach ($place['layouts'] as $zoom => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], $place['name'].' Z'.$zoom);
        }
    }
    foreach ($sections as $section) {
        foreach ([$section, ...$section['points']] as $entry) {
            expect($sections)->toHaveKey($entry['next']);
        }
    }
    $this->get($plan)->assertOk();
    $this->get(route('maddraxiversum.arizona', ['welt', 'innenplan']))->assertForbidden();
    foreach (['fundort', 'grenze', 'dam-schnitt', 'unbekannt'] as $id) {
        $this->get(route('maddraxiversum.arizona', ['ittalya', $id]))->assertNotFound();
    }
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertJsonMissing(['cycle' => 2]);
});

test('Arizona keeps all plans addressable, private and separate from the historical and parallel worlds', function (): void {
    $this->actingAs($this->unlockedMapMember(['arizona'], [2]));
    $catalog = $this->regionPlan('arizona');
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(58)
        ->and($sections['dorfplan']['year'])->toBe('2554')
        ->and($sections['felsnische']['year'])->toBe('2548')
        ->and($sections['innenplan']['year'])->toBe('2517')
        ->and($sections['tor']['category'])->toBe('Parallelwelt')
        ->and($sections['fundort']['cycle'])->toBe(2)
        ->and($sections['grenze']['cycle'])->toBe(2)
        ->and(array_column($sections, 'worldLabels'))->toBeEmpty()
        ->and(array_unique(array_column($sections, 'diagramImage')))->toHaveCount(8)
        ->and(array_column($sections, 'origin'))->toHaveCount(38);
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.arizona', ['ittalya', $id]));
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        if (isset($section['diagramImage'])) {
            expect($section)->not->toHaveKeys(['origin', 'scaleWidth']);
            $image = imagecreatefromwebp($response->getFile()->getPathname());
        } else {
            $image = imagecreatefromstring($response->streamedContent());
        }
        expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        if ($id === 'fundort') {
            // Der Dam ist freigegeben, der Absturzpunkt im früheren Becken liegt in Nevada.
            expect(imagecolorat($image, 591, 514) & 0xFFFFFF)->toBeGreaterThan(0x040404)
                ->and(imagecolorat($image, 556, 392) & 0xFFFFFF)->toBeLessThan(0x040404);
        }
        $this->assertSameSize($section['points'], array_unique(array_column($section['points'], 'site')));
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty()
                ->and($point['labelX'])->toBeGreaterThan(0)
                ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152)
                ->and($point['labelY'])->toBeBetween(1, 811);
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('Arizona labels stay in the purchased area and lead to local Z12 targets', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $this->actingAs($this->unlockedMapMember([]))->getJson($url)->assertOk()
        ->assertDontSee('Graancan')->assertDontSee('Arizona');
    $levels = $this->actingAs($this->unlockedMapMember(['arizona']))->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $labels = collect($levels[$zoom])->keyBy('name');
        expect($labels->has('Arizona'))->toBe($zoom <= 8);
        if ($zoom >= 9) {
            expect($labels['Graancan']['focus'])->toBe(['lat' => 36.048266, 'lon' => -111.923904, 'zoom' => 12])
                ->and($labels['Sonoora-Wüste']['focus']['lon'])->toBe(-113.171883);
        }
    }
    expect(array_column($levels[12], 'name'))->toContain('Narrenpfad', 'Colorado River', 'Gila River', 'Heiliges Land');
});

test('MX 46 keeps the estimated crash in Nevada and takes only Aruula to the Dam', function (): void {
    $legs = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs'])->where('book', 46);
    $crash = [36.05, -114.75];
    $dam = [36.015996, -114.737797];
    $vegas = [36.175, -115.136389];
    expect(array_last($legs->sole('mode', 'air')['path']))->toBe($crash)
        ->and($legs->sole('title', 'Bei den Ausgestoßenen')['path'])->toBe([$crash, [36.042, -114.744], [36.033, -114.739], $dam])
        ->and($legs->sole('mode', 'rail')['path'][0])->toBe($dam)
        ->and($legs->where('who', 'matt')->pluck('path')->collapse()->all())->not->toContain($dam);
    $fog = new MaddraxiversumFog(['arizona']);
    expect($fog->contains(...$dam))->toBeTrue()
        ->and($fog->contains(...$crash))->toBeFalse()
        ->and($fog->contains(...$vegas))->toBeFalse();
    $this->actingAs($this->unlockedMapMember([], [2]))
        ->get(route('maddraxiversum.arizona', ['ittalya', 'fundort']))->assertForbidden();
    $this->actingAs($this->unlockedMapMember(['arizona'], [2]));
    $response = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Halle des Heilens')->assertDontSee('Las Vegas');
    $stage = collect($response->json('legs'))->sole(fn ($leg) => array_last($leg['path']) === $dam);
    expect($stage)->toMatchArray(['who' => 'aruula', 'mode' => 'mixed', 'cycle' => 2])
        ->not->toHaveKeys(['book', 'place', 'title', 'body'])
        ->and($stage['path'])->not->toContain($crash);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->grantJourneyCycles($admin, [2]);
    $atlas = $this->actingAs($admin)->regionPlan('arizona');
    expect($atlas['sections']['fundort']['worldLabels'][0]['name'])->toContain('MX 46');
    $this->get(route('maddraxiversum.arizona', ['welt', 'fundort']))->assertOk();
});
