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

test('Nevada grants seven places for 20 Baxx and keeps Arizona and the travel stages separate', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $purchase = route('maddraxiversum.purchase', 'nevada');
    $diagram = route('maddraxiversum.nevada', ['ittalya', 'spielhaeuser']);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="nevada"', false);
    expect(collect($map->viewData('offers'))->sole('country', 'nevada'))
        ->toMatchArray(['title' => 'Nevada', 'cost' => 20]);
    $this->get($diagram)->assertForbidden();
    $this->get(route('maddraxiversum.nevada', ['ittalya', 'reeno']))->assertForbidden();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="nevada"', false)
        ->assertDontSee('data-atlas="arizona"', false);
    $catalog = $map->viewData('nevada');
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(48)->not->toHaveKeys(['absturz', 'wiedersehen', 'aruula', 'mojave'])
        ->and($catalog['sites'])->not->toHaveKey('reise-absturz')
        ->and(array_column($sections, 'worldLabels'))->toBeEmpty();
    $places = collect($map->viewData('places'))->where('planAtlas', 'nevada');
    expect($places->pluck('name')->all())->toEqualCanonicalizing([
        'Las Vegas', 'Reeno', 'Nevada State Prison', 'Eden’s Hollow', 'Burbs', 'MA’DALAY’AY', 'SEESAWS PALLAS',
    ])->and($places->sole('name', 'Nevada State Prison')['type'])->toBe('history')
        ->and($places->sole('name', 'SEESAWS PALLAS')['minZoom'])->toBe(12);
    foreach ($places as $place) {
        expect($sections)->toHaveKey($place['cityPlan']);
        foreach ($place['layouts'] as $zoom => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], $place['name'].' Z'.$zoom);
        }
    }
    foreach ($sections as $section) {
        foreach ($section['points'] as $point) {
            expect($catalog['sites'])->toHaveKey($point['site'])
                ->and($sections)->toHaveKey($point['next']);
        }
        expect($sections)->toHaveKey($section['next']);
    }
    $this->get($diagram)->assertOk();
    $this->get(route('maddraxiversum.nevada', ['welt', 'las-vegas']))->assertForbidden();
    $this->get(route('maddraxiversum.arizona', ['ittalya', 'innenplan']))->assertForbidden();
    foreach (['absturz', 'aruula', 'suedpass', 'karte-reeno', 'unbekannt'] as $id) {
        $this->get(route('maddraxiversum.nevada', ['ittalya', $id]))->assertNotFound();
    }
});

test('the Nevada atlas serves its time periods, plans and masked geography through private sections', function (): void {
    $this->actingAs($this->unlockedMapMember(['nevada'], [2]));
    $catalog = $this->get('/maddraxiversum')->assertOk()->viewData('nevada');
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(56)
        ->and($sections['glendale']['year'])->toBe('2011')
        ->and($sections['homey']['year'])->toBe('2011')
        ->and($sections['labor']['year'])->toBe('2508–2511')
        ->and($sections['spielhaeuser']['year'])->toBe('2517')
        ->and($sections['krater']['year'])->toBe('2527')
        ->and($sections['kathedrale']['year'])->toBe('2555')
        ->and($sections['wasserstollen']['diagramImage'])->toBe($sections['aruula']['diagramImage'])
        ->and(array_unique(array_column($sections, 'diagramImage')))->toHaveCount(8)
        ->and(array_unique(array_column($sections, 'mapImage')))->toHaveCount(31);
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.nevada', ['ittalya', $id]));
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        if (isset($section['diagramImage'])) {
            expect($section)->not->toHaveKeys(['origin', 'scaleWidth']);
            $image = imagecreatefromwebp($response->getFile()->getPathname());
        } else {
            $image = imagecreatefromstring($response->streamedContent());
        }
        expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        if ($id === 'absturz') {
            // Der Absturz liegt auf der Nevada-Seite, der Dam gehört zu Arizona.
            expect(imagecolorat($image, 576, 381) & 0xFFFFFF)->toBeGreaterThan(0x040404)
                ->and(imagecolorat($image, 612, 503) & 0xFFFFFF)->toBeLessThan(0x040404);
        }
        $this->assertSameSize($section['points'], array_unique(array_column($section['points'], 'site')));
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty()
                ->and($point['labelX'])->toBeGreaterThan(0)
                ->and($point['labelX'] + $point['width'])->toBeLessThan(1152)
                ->and($point['labelY'])->toBeBetween(1, 811);
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('Nevada labels focus on local terrain and keep the Calfoonien border closed', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $this->actingAs($this->unlockedMapMember([]))->getJson($url)->assertOk()->assertDontSee('Mojave-Wüste');
    $levels = $this->actingAs($this->unlockedMapMember(['nevada']))->getJson($url)->assertOk()->json('levels');
    $fog = new MaddraxiversumFog(['nevada']);
    expect($fog->contains(40.144846, -120.1521))->toBeFalse()
        ->and($fog->contains(36.015996, -114.737797))->toBeFalse()
        ->and($fog->contains(36.05, -114.75))->toBeTrue();
    foreach (range(7, 12) as $zoom) {
        $labels = collect($levels[$zoom])->keyBy('name');
        expect($labels->has('Nevada'))->toBe($zoom <= 8);
        if ($zoom >= 10) {
            expect($labels['Mojave-Wüste']['focus'])->toBe(['lat' => 35.706, 'lon' => -115.357, 'zoom' => 12])
                ->and($labels['Lake Mead']['focus']['lon'])->toBe(-114.75);
        }
    }
    expect(array_column($levels[12], 'name'))->toContain('Glücksmeile');
});

test('MX 46 reunites both paths in Freemont and MX 47 continues through the southern pass', function (): void {
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $city = collect(File::json(resource_path('maps/maddraxiversum/places.json')))->sole('name', 'Las Vegas');
    $book = collect($data['books'])->sole('number', 46);
    $legs = collect($data['legs'])->where('book', 46);
    $pipe = $legs->sole('mode', 'rail');
    $matt = $legs->sole('title', 'Zu Jethros Versteck');
    $both = $legs->sole('title', 'Zurück zur Residenz');
    $walk = collect($data['legs'])->sole('title', 'Durch die Mojave');
    expect($book['point'])->toBe([$city['lat'], $city['lon']])
        ->and($pipe['who'])->toBe('aruula')
        ->and($pipe['path'])->toBe([[36.015996, -114.737797], [36.17, -115.143]])
        ->and($pipe['body'])->toContain('Ezekiel')
        ->and(array_last($matt['path']))->toBe(array_last($pipe['path']))
        ->and($both['path'][0])->toBe(array_last($pipe['path']))
        ->and($both['who'])->toBe('both')
        ->and($walk['path'][0])->toBe(array_last($both['path']))
        ->and($walk['path'][0])->toBe([36.092157, -115.174863])
        ->and($walk['path'])->toContain([35.887, -115.224444], [35.607192, -115.39136])
        ->and($walk['estimated'])->toBeTrue()
        ->and($walk['mode'])->toBe('foot')
        ->and(array_last($walk['path']))->toBe([34.318, -117.183]);

    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['nevada']))->getJson($url)->assertOk()->assertDontSee('Freemont');
    $result = $this->actingAs($this->unlockedMapMember(['nevada'], [2]))->getJson($url)->assertOk();
    expect(collect($result->json('books'))->sole('number', 46)['sub'])->toBe('Wiedersehen in Freemont')
        ->and(collect($result->json('legs'))->pluck('title')->all())->toContain('Zurück zur Residenz')
        ->not->toContain('Mit dem Pipe-Kart');
    $this->actingAs($this->unlockedMapMember(['nevada', 'arizona'], [2]));
    $places = collect($this->get('/maddraxiversum')->assertOk()->viewData('places'));
    expect($places->sole('name', 'Dam')['planAtlas'])->toBe('arizona');
    $result = $this->getJson($url)->assertOk();
    expect(collect($result->json('legs'))->sole('title', 'Mit dem Pipe-Kart')['path'])->toBe($pipe['path']);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->grantJourneyCycles($admin, [2]);
    $atlas = $this->actingAs($admin)->get('/maddraxiversum')->assertOk()->viewData('nevada');
    expect($atlas['sections']['grenzvergleich']['worldLabels'][0]['name'])->toBe('Heerlon');
    $this->get(route('maddraxiversum.nevada', ['welt', 'absturz']))->assertOk();
});
