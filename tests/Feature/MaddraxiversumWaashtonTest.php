<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RewardService;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumFog;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('Thul’Izela unlocks the three island sites and the local stages of MX 28 together', function (): void {
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $labels = route('maddraxiversum.labels', 'ittalya');
    $tile = '/maddraxiversum/karte/ittalya/12/1799/1089';
    $this->actingAs($this->unlockedMapMember(['sveedi'], [2]));
    $this->get('/maddraxiversum')->assertDontSee('Thul’reygavee')->assertDontSee('Lager der Izekos')->assertDontSee('Eiskuppel');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Thul’reygavee', 'Lager der Izekos', 'Eiskuppel']);
    $this->getJson($journeys)->assertOk()->assertDontSee('Arena der Götter')->assertDontSee('Izekos');
    $this->getJson($labels)->assertOk()->assertDontSee('Hvuravellir');
    $hidden = imagecreatefromstring($this->get($tile)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 214, 18))->toBe(0);
    $coast = imagecreatefromstring($this->get('/maddraxiversum/karte/ittalya/6/28/17')->assertOk()->streamedContent());
    expect(imagecolorat($coast, 48, 16))->toBe(0)
        ->and(imagecolorat($coast, 48, 155))->toBeGreaterThan(0);

    $buyer = $this->actingMember('Ehrenmitglied', 10);
    $this->grantJourneyCycles($buyer, [2]);
    $this->actingAs($buyer);
    $base = array_column($this->mapPlaces(), 'name');
    $this->postJson(route('maddraxiversum.purchase', 'thul-izela'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    expect(app(RewardService::class)->getAvailableBaxx($buyer))->toBe(0);
    $visible = imagecreatefromstring($this->get($tile)->assertOk()->streamedContent());
    expect(imagecolorat($visible, 214, 18))->toBeGreaterThan(0);
    $places = collect($this->mapPlaces())->keyBy('name');
    expect($places->keys()->all())->toEqualCanonicalizing([...$base, 'Thul’reygavee', 'Lager der Izekos', 'Eiskuppel'])
        ->and($places['Thul’reygavee']['nearby'])->toBe(['Eiskuppel'])
        ->and($places['Lager der Izekos'])->toMatchArray(['minZoom' => 9, 'lat' => 64.0085, 'lon' => -22.251])
        ->and($places['Eiskuppel']['layouts'][11]['offset'])->toBe([0, -34])
        ->and($places['Eiskuppel']['layouts'][12]['offset'])->toBe([0, -50]);
    $levels = $this->getJson($labels)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('Thul’Izela', $names, true))->toBe($zoom <= 9)
            ->and(in_array('Hvuravellir', $names, true))->toBe($zoom >= 9);
    }
    $catalog = $this->getJson($journeys)->assertOk()->assertDontSee('Dreizehn Inseln')->json();
    $book = collect($catalog['books'])->sole('number', 28);
    $legs = collect($catalog['legs'])->where('book', 28)->values();
    expect($book['point'])->toBe([64.15, -21.933333])
        ->and($legs->pluck('mode')->all())->toBe(['sea', 'foot', 'sea', 'foot'])
        ->and($legs[0]['place'])->toBe('Über See nach Thul’Izela')
        ->and(array_last($legs[1]['path']))->toBe([64.0085, -22.251])
        ->and(array_last($legs[3]['path']))->toBe([64.127, -21.811]);

    $this->actingAs($this->unlockedMapMember(['thul-izela', 'sveedi'], [2]))->getJson($journeys)
        ->assertOk()->assertJsonFragment(['place' => 'Dreizehn Inseln → Thul’Izela'])->assertDontSee('fogText');
});

test('the Potomac, Waashton and the selected west bank sites require the separate 50 Baxx purchase', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 50);
    $this->grantJourneyCycles($member, [2]);
    $this->actingAs($member);
    $purchase = route('maddraxiversum.purchase', 'district-of-columbia');
    $plan = '/maddraxiversum/karte/ittalya/waashton/pentagon';
    $world = '/maddraxiversum/karte/welt/waashton/pentagon';
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $tile = '/maddraxiversum/karte/ittalya/12/1171/1567';
    $page = $this->get('/maddraxiversum')->assertOk()->assertSee('District of Columbia')->assertDontSee('Foggy Bottom');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('Foggy Bottom');
    $this->assertRegionPlanLocked($page, 'waashton');
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->getJson($journeys)->assertDontSee('Waashton')->assertDontSee('Pentagon-Bunker');
    $hidden = imagecreatefromstring($this->get($tile)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 132, 22))->toBe(0);
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 50])->assertCreated()->assertExactJson(['cost' => 50]);
    $this->postJson($purchase, ['cost' => 50])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);

    $map = $this->get('/maddraxiversum')->assertOk();
    expect($map->viewData('regionPlans'))->toBe(['waashton']);
    $this->get('/maddraxiversum/plan/waashton')->assertOk()->assertSee('data-city-plan')->assertSee('Foggy Bottom');
    $places = collect($this->mapPlaces())->whereNotNull('cityPlan')->keyBy('name');
    expect($places->keys()->all())->toEqualCanonicalizing([
        'Waashton', 'Pentagon-Bunker', 'Hydritenstation', 'Maarina am Tidal Basin', 'Mayfair', 'Eerokaar', 'Takeo Industries',
    ])->and($places['Hydritenstation']['type'])->toBe('station')
        ->and($places['Pentagon-Bunker']['minZoom'])->toBe(11)
        ->and(array_column(array_slice($places['Waashton']['layouts'], 0, 3), 'fogAnchors'))->toBe([[], [], []])
        ->and($places['Waashton']['layouts'][10]['fogAnchors'])->not->toBeEmpty()
        ->and(array_column($map->viewData('offers'), 'country'))->not->toContain('district-of-columbia');
    $fog = new MaddraxiversumFog(['district-of-columbia']);
    $base = new MaddraxiversumFog;
    foreach ([[38.875188, -77.049031], [38.89625, -77.060059], [38.884897, -77.034592], [38.879167, -77.072222]] as $point) {
        expect($base->contains(...$point))->toBeFalse()
            ->and($fog->regionAt(...$point))->toBe('district-of-columbia');
    }
    // Der Potomac südlich der Grenze bleibt frei. Am Anacostia und an
    // der Westküste verschwinden die überstehenden groben Rasterzellen.
    foreach ([$base, $fog] as $mask) {
        expect($mask->regionAt(38.796507, -77.025318))->toBe('sea')
            ->and($mask->contains(38.955805, -76.927471))->toBeFalse()
            ->and($mask->contains(38.803731, -77.07304))->toBeFalse();
    }
    expect($fog->contains(38.88, -77.11))->toBeFalse()
        ->and($fog->contains(39.04, -77.05))->toBeFalse();
    $this->get($world)->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/waashton/unknown')->assertNotFound();
    $response = $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $image = imagecreatefromstring($response->streamedContent());
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and(imagecolorat($image, 580, 415))->toBeGreaterThan(0)
        ->and(imagecolorat($image, 12, 790))->toBe(0);
    $response = $this->getJson($journeys)->assertOk();
    $books = collect($response->json('books'))->keyBy('number');
    expect($books->keys()->all())->toContain(29, 30, 31, 37, 38)->not->toContain(27, 36)
        ->and($books[30]['sub'])->toBe('Virtuelle Reise')
        ->and($books[32]['body'])->toContain('Waashton')
        ->and($books[38]['body'])->toContain('Kennedy Center')
        ->and(array_column($response->json('legs'), 'title'))->toContain('Flucht im Luftkissenboot');
});

test('Waashton plan access follows the reviewed map and the active layer', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $fog = route('maddraxiversum.waashton', ['ittalya', 'stadtplan']);
    $world = route('maddraxiversum.waashton', ['welt', 'stadtplan']);
    $this->get($fog)->assertForbidden();
    $this->get($world)->assertOk()->assertHeader('Content-Type', 'image/webp');

    $this->actingAs($this->actingMember('Vorstand'));
    $position = ['lat' => 38.895, 'lng' => -77.036667, 'zoom' => 12, 'fog' => true];
    $link = app(MapFeedbackLink::class);
    $without = $link->url($position, []);
    expect($this->get($without)->assertOk()->viewData('regionPlans'))->toBe([]);
    $this->get('/maddraxiversum/plan/waashton?'.parse_url($without, PHP_URL_QUERY))->assertForbidden();
    $this->get($fog.'?'.parse_url($without, PHP_URL_QUERY))->assertForbidden();
    $with = $link->url($position, ['district-of-columbia']);
    $query = '?'.parse_url($with, PHP_URL_QUERY);
    expect($this->get($with)->assertOk()->viewData('regionPlans'))->toBe(['waashton']);
    $this->get('/maddraxiversum/plan/waashton'.$query)->assertOk()->assertSee('data-city-plan')->assertDontSee('data-plan-fog');
    $this->get($fog.$query)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get($world.$query)->assertForbidden();
    $this->get($fog)->assertForbidden();
});

test('the Waashton city plan has a closed navigation graph and registered images for all eleven views', function (): void {
    $plan = File::json(resource_path('maps/maddraxiversum/waashton.json'));
    $sections = $plan['sections'];
    $fog = new MaddraxiversumFog(['district-of-columbia']);
    $points = [];
    expect($sections)->toHaveCount(11)->and($plan['sites'])->toHaveCount(63);
    foreach ($sections as $name => $section) {
        $image = getimagesize(resource_path("maps/maddraxiversum/waashton/{$name}.webp"));
        expect(array_slice($image, 0, 3))->toBe([1152, 812, IMAGETYPE_WEBP])
            ->and($section['scale'])->toBeIn([4, 8])
            ->and($sections)->toHaveKey($section['next']);
        [$left, $top] = $section['origin'];
        $world = (256 << 12) * $section['scale'];
        foreach ($section['points'] as $point) {
            $points[] = $point['site'];
            $lat = rad2deg(atan(sinh(M_PI * (1 - 2 * ($top + $point['y']) / $world))));
            $lon = 360 * ($left + $point['x']) / $world - 180;
            $this->assertSame('district-of-columbia', $fog->regionAt($lat, $lon), $name.' / '.$point['site']);
            expect($plan['sites'])->toHaveKey($point['site'])
                ->and($sections)->toHaveKey($point['next'])
                ->and($point['x'])->toBeBetween(0, 1152)
                ->and($point['y'])->toBeBetween(0, 812);
        }
    }
    expect($points)->toHaveCount(85)->and(array_unique($points))->toHaveSameSize($plan['sites']);
});
