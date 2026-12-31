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

test('Oklahoma costs 30 Baxx separately from Meeraka and the adjacent states', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 30);
    $this->actingAs($member);
    $purchase = route('maddraxiversum.purchase', 'oklahoma');
    $plan = route('maddraxiversum.oklahoma', ['ittalya', 'stadtplan']);
    $world = route('maddraxiversum.oklahoma', ['welt', 'stadtplan']);
    $locked = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Orginali Street')->assertDontSee('Tal der Nebel');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Orginali Street', 'Tal der Nebel']);
    $this->assertRegionPlanLocked($locked, 'oklahoma');
    expect(collect($locked->viewData('offers'))->sole('country', 'oklahoma'))
        ->toMatchArray(['title' => 'Oklahoma', 'cost' => 30]);
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 30])->assertCreated()->assertExactJson(['cost' => 30]);
    $this->postJson($purchase, ['cost' => 30])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk();
    expect($map->viewData('regionPlans'))->toBe(['oklahoma']);
    $this->get('/maddraxiversum/plan/oklahoma')->assertOk()->assertSee('Orginali Street')->assertSee('HOWAHKANS BERICHT');
    $places = collect($map->viewData('places'))->where('planAtlas', 'oklahoma')->keyBy('name');
    expect($places)->toHaveCount(7)
        ->and($places['Bahnhof']['layouts'][12]['offset'])->toBe([38, 51])
        ->and($places['Tinker Air Force Base'])->toMatchArray(['minZoom' => 10, 'type' => 'history'])
        ->and($places['Tal der Nebel'])->toMatchArray(['lat' => 36.1102, 'lon' => -98.6038])
        ->and($places['Verschüttete Kluft']['lat'])->toBeLessThan($places['Quellsee']['lat'])
        ->and($places['Verschüttete Kluft']['lon'])->toBeGreaterThan($places['Quellsee']['lon']);
    $sections = $this->regionPlan('oklahoma')['sections'];
    expect($sections)->toHaveCount(39)->not->toHaveKeys(['ritt', 'vergleich']);
    foreach ($places as $place) {
        expect($sections)->toHaveKey($place['cityPlan']);
        foreach ($place['layouts'] as $layout) {
            expect($layout['fogAnchors'])->not->toBeEmpty();
        }
    }
    foreach ($sections as $section) {
        foreach ([$section, ...$section['points']] as $entry) {
            expect($sections)->toHaveKey($entry['next']);
        }
    }
    $this->get($plan)->assertOk();
    $this->get($world)->assertForbidden();
    foreach (['unbekannt', 'ritt', 'vergleich', 'wohnhoehlen'] as $slug) {
        $this->get(route('maddraxiversum.oklahoma', ['ittalya', $slug]))->assertNotFound();
    }
    $this->get(route('maddraxiversum.texx', ['ittalya', 'amarillo']))->assertForbidden();
});

test('Oklahoma maps use local scales, the same fog and separate time periods', function (): void {
    $this->actingAs($this->unlockedMapMember(['oklahoma'], [2]));
    $catalog = $this->regionPlan('oklahoma');
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(46)
        ->and($sections['canton-lake']['origin'])->toBe($sections['tal-der-nebel']['origin'])
        ->and($sections['lager']['year'])->toBe('2555')
        ->and($sections['retrologen']['year'])->toBe('2528')
        ->and($sections['vergleich']['cycle'])->toBe(2)
        ->and(array_keys($catalog['chapters']))->toBe(['wohnhoehlen', 'erinnerungen', 'heiliger-ort']);
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        if (isset($section['profile'])) {
            expect($catalog['chapters'])->toHaveKey($id);

            continue;
        }
        $response = $this->get(route('maddraxiversum.oklahoma', ['ittalya', $id]));
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        $image = imagecreatefromstring($response->streamedContent());
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
            ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        if ($id === 'uebersicht') {
            expect(imagecolorat($image, 674, 385) & 0xFFFFFF)->toBeGreaterThan(0x040404)
                ->and(imagecolorat($image, 570, 620) & 0xFFFFFF)->toBeLessThan(0x040404);
        }
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152)
                ->and($point['labelY'])->toBeBetween(1, 811);
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('Oklahoma labels remain local when the neighbouring states are locked', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $this->actingAs($this->unlockedMapMember([]))->getJson($url)->assertOk()->assertDontSee('Oklahoma');
    $levels = $this->actingAs($this->unlockedMapMember(['oklahoma']))->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = collect($levels[$zoom])->keyBy('name');
        expect($names->has('Oklahoma'))->toBe($zoom <= 8);
        if ($zoom <= 8) {
            expect($names['Oklahoma']['focus'])->toBe(['lat' => 35.4688, 'lon' => -97.516417, 'zoom' => 12]);
        }
    }
    $local = collect($levels[11])->keyBy('name');
    expect($local['Arkansas River']['focus']['lon'])->toBe(-95.12)
        ->and($local['Ozark Mountains']['focus']['lon'])->toBe(-94.89);
});

test('MX 42 keeps the Arkansas approach, follows the prairie and joins Fort Woodsboro without leaking locked stops', function (): void {
    $legs = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs']);
    $ride = $legs->sole('title', 'Auf zwei Rhiffalos');
    $path = $ride['path'];
    $start = array_search([34.407, -94.462], $path, true);
    expect($start)->not->toBeFalse()
        ->and(array_slice($path, $start))->toHaveCount(151)
        ->and(array_last($path))->toBe($legs->sole('title', 'Nachtlager im Waldhain')['path'][0]);
    $fog = new MaddraxiversumFog(['oklahoma']);
    expect($fog->contains(...array_last($path)))->toBeFalse();
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember([], [2]))->get(route('maddraxiversum.oklahoma', ['ittalya', 'ritt']))->assertForbidden();
    $data = $this->actingAs($this->unlockedMapMember(['oklahoma'], [2]))->getJson($url)->assertOk()
        ->assertDontSee('Woodsboro')->assertDontSee('Auf zwei Rhiffalos');
    $stage = collect($data->json('legs'))->sole(fn ($leg) => in_array([34.677264, -97.013397], $leg['path'], true));
    expect($stage)->toMatchArray(['who' => 'both', 'cycle' => 2, 'mode' => 'ride'])
        ->not->toHaveKeys(['book', 'title', 'place', 'body'])
        ->and(count($stage['path']))->toBeGreaterThan(100)
        ->and($stage['path'])->not->toContain(array_last($path), $path[0]);
});
