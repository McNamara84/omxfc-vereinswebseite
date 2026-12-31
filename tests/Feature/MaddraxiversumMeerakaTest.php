<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RewardService;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('New York unlocks Nuu’ork, both falls and MX 25–26 while the Kanda bank stays hidden', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $this->grantJourneyCycles($member, [2]);
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $labels = route('maddraxiversum.labels', 'ittalya');
    $falls = '/maddraxiversum/karte/ittalya/12/1148/1503';
    $harbour = '/maddraxiversum/karte/ittalya/12/1205/1540';
    $this->actingAs($member)->get('/maddraxiversum')->assertDontSee('Grancentation')->assertDontSee('Calypso');
    $base = $this->getJson('/maddraxiversum/orte')->assertOk()->assertDontSee(['Grancentation', 'Calypso'])->json();
    $this->getJson($labels)->assertOk()->assertDontSee('Nigaara Falls')->assertDontSee('Long Island');
    $initial = $this->getJson($journeys)->assertOk()->json();
    expect(array_column($initial['books'], 'number'))->not->toContain(25, 26)
        ->and(array_column($initial['legs'], 'book'))->not->toContain(25);
    $hidden = imagecreatefromstring($this->get($harbour)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 250, 4))->toBe(0)
        ->and(imagecolorat($hidden, 137, 94))->toBe(0)
        ->and(imagecolorat($hidden, 124, 94))->toBe(0);

    $this->postJson(route('maddraxiversum.purchase', 'new-york'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    // Auch der Sicherheitsrand westlich der Statue muss nach dem Kauf wieder Wasser zeigen.
    $bay = imagecreatefromstring($this->get($harbour)->assertOk()->streamedContent());
    expect(imagecolorat($bay, 250, 4))->toBeGreaterThan(0)
        ->and(imagecolorat($bay, 137, 94))->toBeGreaterThan(0)
        ->and(imagecolorat($bay, 124, 94))->toBeGreaterThan(0);
    $places = collect($this->mapPlaces())->keyBy('name');
    expect($places->keys()->all())->toEqualCanonicalizing([
        ...array_column($base, 'name'), 'Nuu’ork', 'New City Hall', 'Grancentation', 'Calypso',
        'La’berty', 'World Trade Center', 'Central Park Zoo',
    ])
        ->and($places['Nuu’ork']['minZoom'])->toBe(7)
        ->and($places['Nuu’ork']['nearby'])->toHaveCount(6)
        ->and($places['Grancentation']['description'])->toContain('Gran’tral')
        ->and($places->has('Gran’tral'))->toBeFalse()
        ->and($places['World Trade Center']['layouts'][12]['fogAnchors'][0])->toBe([4, -29]);
    $levels = $this->getJson($labels)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('New York', $names, true))->toBe($zoom <= 9)
            ->and(in_array('Nigaara Falls', $names, true))->toBe($zoom >= 10)
            ->and(in_array('Ziegeninsel', $names, true))->toBe($zoom === 12)
            ->and($names)->not->toContain('Kanda');
    }
    $catalog = $this->getJson($journeys)->assertOk()->assertDontSee('Phillia')->json();
    expect(array_column($catalog['books'], 'number'))->toContain(25, 26)
        ->and(collect($catalog['legs'])->sole('book', 25)['title'])->toBe('SANTANNA');
    $tile = imagecreatefromstring($this->get($falls)->assertOk()->streamedContent());
    expect(imagecolorat($tile, 75, 223))->toBeGreaterThan(0)
        ->and(imagecolorat($tile, 92, 190))->toBeGreaterThan(0)
        ->and(imagecolorat($tile, 63, 191))->toBe(0)
        ->and(imagecolorat($tile, 56, 216))->toBe(0);
});

test('Sylvaania unlocks twelve places, its terrain and MX 27 without the neighbouring states', function (): void {
    $user = $this->actingMember('Ehrenmitglied', 10);
    $this->grantJourneyCycles($user, [2]);
    $this->actingAs($user);
    $labels = route('maddraxiversum.labels', 'ittalya');
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $valley = '/maddraxiversum/karte/ittalya/12/1153/1550';
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('Millers Crossing');
    $this->get('/maddraxiversum')->assertOk()->assertDontSee('Millers Crossing');
    $initial = $this->mapPlaces();
    $this->getJson($labels)->assertOk()->assertDontSee('Sylvaania');
    $this->getJson($journeys)->assertOk()->assertDontSee('Phillia');
    $hidden = imagecreatefromstring($this->get($valley)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 128, 98))->toBe(0);

    $this->postJson(route('maddraxiversum.purchase', 'sylvaania'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-place-plan="Oorvisto"', false);
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Millers Crossing');
    $places = collect($this->mapPlaces())->keyBy('name');
    expect(app(RewardService::class)->getAvailableBaxx($user))->toBe(0)
        ->and(array_column($map->viewData('offers'), 'country'))->toContain('new-york', 'new-jersey')->not->toContain('sylvaania')
        ->and($places->keys()->diff(array_column($initial, 'name'))->values()->all())->toEqualCanonicalizing([
            'Phillia', 'Pittsburgh', 'Aoona', 'Oorvisto', 'Aarville', 'Fort Potsdam', 'Morrow-See', 'Haasrobb Inn',
            'Solomon’s Flames', 'Hotel Carnivora', 'Hütte der Borowiin', 'Versteck der Pistenpiraten',
        ])
        ->and($places['Aoona']['aliases'])->toContain('Altoona')
        ->and($places['Oorvisto']['nearby'])->toBe(['Morrow-See', 'Haasrobb Inn'])
        ->and($places['Morrow-See'])->toMatchArray(['minZoom' => 11, 'symbol' => 'reservoir'])
        ->and($places['Haasrobb Inn']['minZoom'])->toBe(12)
        ->and($places['Hotel Carnivora']['type'])->toBe('history');

    $visible = imagecreatefromstring($this->get($valley)->assertOk()->streamedContent());
    expect(imagecolorat($visible, 128, 98))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 63, 31))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 148, 146))->toBeGreaterThan(0);
    $levels = $this->getJson($labels)->assertOk()->assertDontSee('Long Island')->assertDontSee('New Jersey')->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('Sylvaania', $names, true))->toBe($zoom <= 8)
            ->and(in_array('Alleghenys', $names, true))->toBe(in_array($zoom, [8, 9, 10], true))
            ->and(in_array('Eriesee', $names, true))->toBe($zoom === 12);
    }

    $catalog = $this->getJson($journeys)->assertOk()->assertDontSee('Nuu’ork')->assertDontSee('Waashton')->json();
    $point = [$places['Phillia']['lat'], $places['Phillia']['lon']];
    $leg = collect($catalog['legs'])->sole('book', 27);
    expect(collect($catalog['books'])->sole('number', 27)['point'])->toBe($point)
        ->and($leg['mode'])->toBe('ride')
        ->and(array_last($leg['path']))->toBe($point);

    $this->actingAs($this->unlockedMapMember(['new-york', 'new-jersey', 'sylvaania'], [2]));
    $legs = collect($this->getJson($journeys)->assertOk()->json('legs'))->where('book', 27);
    expect($legs->pluck('title')->all())->toBe(['Über die Gletscher', 'Auf dem Rhiffalo'])
        ->and(array_last($legs->first()['path']))->toBe($legs->last()['path'][0]);
});

test('New Jersey costs 10 Baxx independently of New York and the free Alanta-See', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $labels = route('maddraxiversum.labels', 'ittalya');
    $avalon = '/maddraxiversum/karte/ittalya/12/1198/1563';
    $this->actingAs($member);
    $before = $this->mapPlaces();
    expect(array_column($before, 'name'))->toContain('Drytor', 'Hykton', 'Bunker der Keloids')
        ->not->toContain('Atlantic City', 'Avalon', 'Perth Amboy');
    $this->getJson($labels)->assertOk()->assertDontSee('New Jersey')->assertDontSee('Raritan River');
    $hidden = imagecreatefromstring($this->get($avalon)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 103, 65))->toBe(0)
        ->and(imagecolorat($hidden, 90, 71))->toBe(0)
        ->and(imagecolorat($hidden, 247, 15))->toBe(0);

    $this->postJson(route('maddraxiversum.purchase', 'new-jersey'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Grancentation');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('Grancentation');
    $places = collect($this->mapPlaces())->keyBy('name');
    expect($places->keys()->diff(array_column($before, 'name'))->values()->all())
        ->toEqualCanonicalizing(['Atlantic City', 'Avalon', 'Perth Amboy'])
        ->and($places['Atlantic City'])->toMatchArray(['type' => 'city', 'minZoom' => 7])
        ->and($places['Avalon'])->toMatchArray(['type' => 'ruin', 'minZoom' => 8, 'lat' => 39.146754, 'lon' => -74.671436])
        ->and($places['Perth Amboy'])->toMatchArray(['type' => 'history', 'minZoom' => 10])
        ->and(array_column($map->viewData('offers'), 'country'))->toContain('new-york')->not->toContain('new-jersey');
    $visible = imagecreatefromstring($this->get($avalon)->assertOk()->streamedContent());
    expect(imagecolorat($visible, 103, 65))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 90, 71))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 247, 15))->toBeGreaterThan(0);
    $levels = $this->getJson($labels)->assertOk()->assertDontSee('Long Island')->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('New Jersey', $names, true))->toBe(in_array($zoom, [8, 9], true))
            ->and(in_array('Keloid Island', $names, true))->toBe($zoom >= 10)
            ->and(in_array('Raritan River', $names, true))->toBe($zoom >= 11);
    }
    expect(array_column($levels[10], 'name'))->toContain('Arthur Kill');
});

test('the New Jersey shoreline and New York enclaves remain separate in the bay', function (): void {
    $jersey = new MaddraxiversumFog(['new-jersey']);
    $york = new MaddraxiversumFog(['new-york']);
    foreach ([[40.68925, -74.0445], [40.58, -74.15], [40.712778, -74.005833]] as $point) {
        $this->assertFalse($jersey->contains(...$point), implode(',', $point));
        $this->assertSame('new-york', $york->regionAt(...$point), implode(',', $point));
    }
    foreach ([[40.506667, -74.265556], [39.146754, -74.671436], [39.372553, -74.440994]] as $point) {
        $this->assertFalse($york->contains(...$point), implode(',', $point));
        $this->assertSame('new-jersey', $jersey->regionAt(...$point), implode(',', $point));
    }
    // Die überflutete Fläche der Enklave Ellis Island bleibt außerhalb von New Jersey.
    expect($jersey->regionAt(40.6994, -74.0395))->toBe('sea')
        ->and($york->regionAt(40.6994, -74.0395))->toBe('new-york')
        ->and($jersey->contains(39.95, -75.163))->toBeFalse();
    $both = new MaddraxiversumPlaces(new MaddraxiversumFog(['new-jersey', 'new-york']));
    expect(collect($both->catalog(false))->sole('name', 'Perth Amboy')['description'])->toContain('Grancentation');
});
