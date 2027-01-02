<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    Config::set('app.testing_minimal_layout', true);
});

test('each mapped place has one marker and safe label positions at every detail zoom', function (): void {
    $fog = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    $service = new MaddraxiversumPlaces($fog);
    $places = collect($service->catalog(true));
    expect($places)->toHaveCount(606)
        ->and($places->where('visibleWithFog', true))->toHaveCount(569)
        ->and($places->unique('name'))->toHaveCount(606)
        ->and($places->countBy('type')->all())->toMatchArray([
            'city' => 203, 'ruin' => 93, 'history' => 110, 'site' => 125, 'water' => 3, 'cave' => 6, 'bunker' => 39, 'tech' => 1,
            'hydrit' => 15, 'abandoned' => 3, 'station' => 8,
        ])
        ->and($places->countBy('minZoom')->all())->toMatchArray([5 => 4, 6 => 25, 7 => 117, 8 => 111, 9 => 92, 10 => 113, 11 => 64, 12 => 80])
        ->and($places->firstWhere('name', 'Neu-Drytor'))->toMatchArray(['type' => 'hydrit', 'lat' => 25.04375, 'lon' => -45.71458])
        ->and($places->firstWhere('name', 'En’jak'))->toMatchArray(['type' => 'station', 'minZoom' => 9])
        ->and($places->firstWhere('name', 'Amerdaam'))->toMatchArray(['type' => 'water'])
        ->and($places->where('type', 'abandoned')->pluck('name')->all())->toEqualCanonicalizing(['Drytor', 'Dykan', 'Gilam’esh’gad'])
        ->and($places->firstWhere('name', 'Bunker Kalskroona'))->toBeNull()
        ->and($places->firstWhere('name', 'Göteborg'))->toMatchArray(['type' => 'ruin', 'minZoom' => 8])
        ->and($places->firstWhere('name', 'Upsalaa'))->toMatchArray(['minZoom' => 9, 'nearby' => ['Gustaavs-Bunker']])
        ->and($places->firstWhere('name', 'Kalskroona')['nearby'])->toBe(['Erdhütte des Feuerrohrpriesters'])
        ->and($places->firstWhere('name', 'Erdhütte des Feuerrohrpriesters')['layouts'][12])
        ->toMatchArray(['height' => 63, 'wrapAfter' => 2])->not->toHaveKey('offset')
        ->and($places->firstWhere('name', 'Königsfestung'))->toMatchArray(['minZoom' => 10, 'detailTarget' => 'inselnBurg'])
        ->and($places->firstWhere('name', 'Hauptsiedlung'))->toMatchArray(['aliases' => ['Dorf am Palast'], 'detailTarget' => 'inselnDorf'])
        ->and($places->firstWhere('name', 'Dorf an der Landzunge'))->toMatchArray(['lat' => 55.7659538, 'lon' => 15.9602873, 'minZoom' => 11])
        ->and($places->firstWhere('name', 'Befestigte Hauptsiedlung'))->toMatchArray(['category' => 'Siedlung', 'minZoom' => 12])
        ->and(data_get($places->firstWhere('name', 'Bunker Kopenhagen'), 'layouts.12.offset'))->toBe([68, 60])
        ->and($places->firstWhere('name', 'Züri')['minZoom'])->toBe(7)
        ->and($places->firstWhere('name', 'Züri')['type'])->toBe('ruin')
        ->and($places->firstWhere('name', 'Geneeva')['type'])->toBe('city')
        ->and($places->firstWhere('name', 'Baasel')['type'])->toBe('ruin')
        ->and($places->firstWhere('name', 'Berlin')['aliases'])->toContain('Beelinn')
        ->and($places->firstWhere('name', 'Coellen')['type'])->toBe('city')
        ->and($places->firstWhere('name', 'Lybekk')['type'])->toBe('water')
        ->and($places->firstWhere('name', 'Bunker Tysburk')['layouts'][12]['offset'])->toBe([72, 35])
        ->and($places->where('name', 'Bryssels'))->toHaveCount(1)
        ->and($places->firstWhere('name', 'Bryssels'))->toMatchArray([
            'type' => 'city', 'category' => 'Dorf', 'minZoom' => 7,
            'lat' => 50.895, 'lon' => 4.341, 'detailTarget' => 'bryssels',
        ])
        ->and($places->firstWhere('name', 'Antwerpen'))->toMatchArray(['type' => 'ruin', 'minZoom' => 8])
        ->and($places->firstWhere('name', 'Moong'))->toMatchArray(['category' => 'Dorf', 'minZoom' => 10, 'nearby' => ['Milans Bunker']])
        ->and($places->firstWhere('name', 'Milans Bunker'))->toMatchArray(['type' => 'bunker', 'minZoom' => 12])
        ->and($places->firstWhere('name', 'Ostende'))->toBeNull()
        ->and($places->firstWhere('name', 'Parii'))->toMatchArray(['type' => 'ruin', 'minZoom' => 7])
        ->and($places->firstWhere('name', 'Niec'))->toMatchArray(['type' => 'history', 'minZoom' => 10])
        ->and($places->firstWhere('name', 'Le Havre'))->toMatchArray(['type' => 'ruin', 'nearby' => ['Bunker Le Havre']])
        ->and($places->firstWhere('name', 'Bunker Le Havre'))->toMatchArray(['type' => 'bunker', 'minZoom' => 12])
        ->and($places->firstWhere('name', 'Liion')['nearby'])->toBe(['St. Genis Laval'])
        ->and($places->firstWhere('name', 'St. Genis Laval'))->toMatchArray(['type' => 'tech', 'minZoom' => 12])
        ->and($places->firstWhere('name', 'Landán'))->toMatchArray(['type' => 'ruin', 'minZoom' => 7, 'nearby' => ['Bunker London']])
        ->and($places->firstWhere('name', 'Plymeth')['nearby'])->toBe(['Subplymouth I', 'Subplymouth II'])
        ->and($places->firstWhere('name', 'Bedford')['type'])->toBe('history')
        ->and($places->firstWhere('name', 'Dorf der Technos'))->toMatchArray(['category' => 'Dorf', 'minZoom' => 10, 'type' => 'city'])
        ->and($places->firstWhere('name', 'Bunker Salisbury'))->toMatchArray(['lat' => 51.17889, 'lon' => -1.82611, 'minZoom' => 12])
        ->and($places->where('type', 'bunker')->pluck('name')->all())->toEqualCanonicalizing([
            'Bunker de Broglies', 'Schutzraum Russin', 'Marienthal', 'Hardt-Bunker', 'Neue Speicherstadt',
            'Bunker Lybekk', 'Orguudoos Höllentor', 'Bunker Tysburk', 'Bunker bei Laabsisch', 'Milans Bunker', 'Bunker Le Havre',
            'Bunker London', 'Bunker Salisbury', 'Bunker Leeds', 'Bunker Birmingham', 'Bunker Sureei', 'Subplymouth I', 'Subplymouth II',
            'Bunker der Keloids', 'Bunker Kopenhagen', 'Erdhütte des Feuerrohrpriesters', 'Gustaavs-Bunker',
            'Bunker Marsh Island', 'Bunker Canaral', 'New City Hall', 'Calypso', 'Grancentation',
            'Bunker von Singapur', 'Bunker der Alten', 'Schutzraum', 'Pentagon-Bunker', 'Armystan', 'Pettigrews Bunker', 'Evergreen-Bunker', 'Adobe-Central', 'Camp Bismarck', 'Perm I', 'Perm II', 'Community Waarza',
        ])
        ->and($places->firstWhere('name', 'Rooma')['history'][2549]['name'])->toBe('Rom');

    $port = $places->firstWhere('name', 'Sainpeert')['layouts'];
    expect($port[8])->not->toHaveKey('offset')
        ->and($port[11]['offset'])->toBe([-43, -15])
        ->and($port[12])->not->toHaveKey('offset');

    foreach ($places as $place) {
        // Öffentliche Artikellinks können die geschützte Revisionsnummer separat mitführen.
        if (isset($place['oldid'])) {
            expect($place['oldid'])->toBeInt()->toBeGreaterThan(0);
        } else {
            expect($place['url'])->toContain('&oldid=');
        }
        expect($place['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=')
            ->and($place['source'])->not->toBeEmpty()
            ->and(array_keys($place['layouts']))->toBe(range($place['minZoom'], 12));
        foreach ($place['layouts'] as $zoom => $layout) {
            if (! $place['visibleWithFog']) {
                expect($layout['fogAnchors'])->toBe([]);
            } else {
                expect($layout['fogAnchors'])->not->toBeEmpty();
            }
            [$dx, $dy] = $layout['offset'] ?? [0, 0];
            foreach ($layout['fogAnchors'] as [$x, $y]) {
                expect($fog->revealsLabel($place['lat'], $place['lon'], $zoom, $layout['width'], $layout['height'], $x - $dx, $y - $dy))->toBeTrue();
            }
        }
    }

    Event::fake([CacheHit::class]);
    expect((new MaddraxiversumPlaces($fog))->catalog(true))->toBe($places->all());
    Event::assertDispatched(CacheHit::class, fn ($event) => str_starts_with($event->key, 'maddraxiversum.places.'));
});

test('the world label catalogue follows the approved zoom ranges and Meeraka selection', function (): void {
    $user = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($user);
    $this->actingAs($user);
    $this->getJson('/karten/erde/karte/unknown/beschriftungen')->assertNotFound();
    $response = $this->getJson('/karten/erde/karte/welt/beschriftungen')->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $levels = $response->json('levels');
    expect(array_keys($levels))->toBe(range(1, 12));
    foreach ($levels as $zoom => $labels) {
        $names = array_column($labels, 'name');
        expect(array_unique($names))->toBe($names);
        if ($zoom > 6) {
            expect($names)->toContain('Vesuv', 'Gaadasee', 'Großer Strom', 'Bodensee', 'Kleines Meer')
                ->and(in_array('Suizza', $names, true))->toBe($zoom <= 10)
                ->and(in_array('Beljeq', $names, true))->toBe($zoom <= 8)
                ->and(in_array('Zürichsee', $names, true))->toBe($zoom >= 8)
                ->and(in_array('Großer Fluss', $names, true))->toBe($zoom >= 8)
                ->and(in_array('Britana', $names, true))->toBe($zoom === 7)
                ->and(in_array('Dreizehn Inseln', $names, true))->toBe($zoom <= 10)
                ->and(in_array('Königinneninsel', $names, true))->toBe($zoom >= 11)
                ->and(in_array('Eisiger Sund', $names, true))->toBe($zoom >= 10)
                ->and(in_array('Waals', $names, true))->toBe($zoom <= 8)
                ->and(in_array('Tamms', $names, true))->toBe($zoom >= 9)
                ->and(in_array('Guunsay', $names, true))->toBe($zoom >= 10)
                ->and(in_array('Cornock', $names, true))->toBe($zoom >= 11)
                ->and(in_array('Fraace', $names, true))->toBe($zoom <= 10)
                ->and(in_array('Kosikaa', $names, true))->toBe(in_array($zoom, [7, 9], true))
                ->and(in_array('Eisgebirge', $names, true))->toBe($zoom <= 11)
                ->and(in_array('Saadina', $names, true))->toBe($zoom <= 9);

            continue;
        }
        expect($names)->toContain('Alanta-See')
            ->and(in_array('Meeraka', $names, true))->toBe($zoom <= 3)
            ->and(in_array('Nordsee', $names, true))->toBe($zoom >= 4)
            ->and(in_array('Doyzland', $names, true))->toBe($zoom >= 4)
            ->and(in_array('Britana', $names, true))->toBe($zoom >= 5);
        $regions = array_column(array_filter($labels, static fn (array $label) => $label['kind'] === 'region'), 'name');
        expect($regions)->toHaveCount([5 => 11, 6 => 52][$zoom] ?? 0)
            ->and(in_array('Tschukotka', $regions, true))->toBe($zoom >= 5);
        if ($zoom === 6) {
            expect($regions)->toContain('Calfoonien', 'Floydaa', 'Kentky', 'Looisa', 'Maiin', 'Sylvaania', 'Texx', 'Utaa', 'Wooming', 'Alaska', 'British Columbia', 'Yukon-Territorium')
                ->not->toContain('Missouri', 'Michigan', 'New York');
        }
    }
});

test('the Midaa-See label keeps a local zoom target at each Z8 position with and without fog', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);

    foreach (['ittalya', 'welt'] as $layer) {
        $levels = $this->getJson(route('karten.erde.labels', $layer))->assertOk()->json('levels');
        $sea = collect($levels[8])->firstWhere('name', 'Midaa-See');
        $alternatives = collect($sea['alternatives']);

        expect($sea['focus'])->toBe(['lat' => -4.068, 'lon' => 39.754, 'zoom' => 12])
            ->and($alternatives->firstWhere('lon', 120.215149)['focus'])->toBe(['lat' => -14.46, 'lon' => 121.885, 'zoom' => 12])
            ->and($alternatives->firstWhere('lon', 124.370728)['focus'])->toBe(['lat' => -12.232, 'lon' => 123.03, 'zoom' => 12]);
    }
});

test('labels with fog must fit completely including their margins', function (): void {
    $this->actingAs($this->unlockedMapMember());
    $response = $this->getJson('/karten/erde/karte/ittalya/beschriftungen?nebel=aus')->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $levels = $response->json('levels');
    expect($response->json('margin'))->toBe(5)
        ->and(array_column($levels[1], 'name'))->toBe(['Pazifa-See'])
        ->and(array_column($levels[2], 'name'))->toBe(['Pazifa-See', 'Alanta-See'])
        ->and(array_column($levels[5], 'name'))->toContain('Nordsee', 'Doyzland', 'Ittalya')
        ->and(array_column($levels[6], 'name'))->toContain('Beljeq', 'Suizza', 'Ärmelkanal', 'Apenninen', 'Vesuv', 'Lorly')
        ->and(array_column($levels[7], 'name'))->toContain('Saadina', 'Zilija', 'Vesuv', 'Doyzland', 'Beljeq', 'Nordsee', 'Kalter Sund', 'Ruupod', 'Midmeer', 'Aadrya')->not->toContain('Ostsee')
        ->and(array_column($levels[7], 'name'))->toContain('Gomex-See', 'Karibik')->not->toContain('Jamaika')
        ->and(array_column($levels[12], 'name'))->toContain('Kalter Sund', 'Königinneninsel', 'Lou’fer-Rin’go', 'Keloid Island')
        ->not->toContain('Eluu-Insel', 'Doggarland')
        ->and(array_column($levels[7], 'name'))->toContain('Fraace', 'Ärmelkanal', 'Alanta-See', 'Zentralmassiv', 'Vogesen')
        ->and($response->json('levels.8.*.name'))->toContain('Beljeq', 'Fraace')
        ->and(array_column($levels[9], 'name'))->toContain('Suizza', 'Eisgebirge', 'Zürichsee', 'Kleines Meer', 'Rhone', 'Kosikaa')
        ->and(array_column($levels[10], 'name'))->toContain('Pyrenäen')
        ->and(array_column($levels[7], 'name'))->toContain('Britana')
        ->and(array_column($levels[8], 'name'))->toContain('Waals', 'Snoodonja')
        ->and(array_column($levels[12], 'name'))->toContain('Île d’If', 'Tamms', 'Aaire', 'Guunsay', 'Cornock')
        ->and(array_column($levels[11], 'name'))->toContain('Nordsee', 'Vulkaneifel', 'Laacher See', 'Elb', 'Weesa')
        ->and(array_column($levels[12], 'name'))->toContain('Vesuv', 'Großer Strom', 'Gaadasee', 'Zürichsee', 'Großer Fluss', 'Bodensee', 'Wuppoh', 'Wakenitz', 'Siek');
    $mountains = array_column($levels[6], null, 'name');
    expect($mountains['Eisgebirge'])->toMatchArray(['size' => 15, 'angle' => -20])
        ->not->toHaveKey('compact')
        ->and($mountains)->not->toHaveKey('Blue Mountain Peak');
    $regionalNames = [
        5 => ['Swerdlowsk', 'Region Perm', 'Republik Komi', 'Oblast Tjumen', 'Oblast Magadan', 'Jakutien', 'Krasnojarsk', 'Yukon-Territorium', 'Alaska', 'Tschukotka', 'Nordwest-Territorium'],
        6 => ['Swerdlowsk', 'Region Perm', 'Republik Komi', 'Oblast Tjumen', 'Jugra', 'Jamal-Nenzen', 'Oblast Magadan', 'Jakutien', 'Krasnojarsk', 'Tuwa', 'Texx', 'Calfoonien', 'Oregon', 'Washington', 'British Columbia', 'Yukon-Territorium', 'Alaska', 'Tschukotka', 'Nordwest-Territorium'],
        7 => ['Swerdlowsk', 'Region Perm', 'Republik Komi', 'Oblast Tjumen', 'Jugra', 'Jamal-Nenzen', 'Oblast Magadan', 'Jakutien', 'Krasnojarsk', 'Irkutsk', 'Tuwa', 'Chabarowsk', 'Primorje', 'Sylvaania', 'New Jersey', 'Maryland', 'Floydaa', 'Virginia', 'Tennessee', 'North Carolina', 'South Carolina', 'Georgia', 'Texx', 'Arkansas', 'New Mexico', 'Oklahoma', 'Arizona', 'Nevada', 'Calfoonien', 'Oregon', 'Washington', 'British Columbia', 'Yukon-Territorium', 'Alaska', 'Tschukotka', 'Nordwest-Territorium'],
        8 => ['Swerdlowsk', 'Region Perm', 'Republik Komi', 'Oblast Tjumen', 'Jugra', 'Jamal-Nenzen', 'Oblast Magadan', 'Jakutien', 'Krasnojarsk', 'Irkutsk', 'Tuwa', 'Chabarowsk', 'Amur', 'Primorje', 'Sylvaania', 'New Jersey', 'Maryland', 'Floydaa', 'Virginia', 'Tennessee', 'North Carolina', 'South Carolina', 'Georgia', 'Texx', 'Arkansas', 'New Mexico', 'Oklahoma', 'Arizona', 'Nevada', 'Calfoonien', 'Oregon', 'Washington', 'British Columbia', 'Yukon-Territorium', 'Alaska', 'Tschukotka', 'Nordwest-Territorium'],
        9 => ['Irkutsk', 'Tuwa', 'Chabarowsk', 'Amur', 'Primorje', 'New Jersey', 'Maryland', 'Floydaa', 'Virginia', 'Tennessee', 'North Carolina', 'South Carolina', 'Georgia', 'Texx', 'Arkansas', 'New Mexico'],
        10 => ['Amur', 'Jüdische Autonome Oblast'],
        11 => ['Jüdische Autonome Oblast'],
    ];
    foreach ($levels as $zoom => $labels) {
        $regions = array_column(array_filter($labels, static fn (array $label) => $label['kind'] === 'region'), 'name');
        expect($regions)->toEqualCanonicalizing($regionalNames[$zoom] ?? [])
            ->and(in_array('Poolen', array_column($labels, 'name'), true))->toBe($zoom >= 4 && $zoom <= 6)
            ->and(array_column($labels, 'kind'))->not->toContain('continent')
            ->and(array_column($labels, 'name'))->not->toContain('Skoothenland', 'Himalaya', 'Kilmaaro', 'Mount Everest');
    }

    $fog = new MaddraxiversumFog;
    $atlantic = $levels[2][0];
    expect($fog->contains($atlantic['lat'], $atlantic['lon']))->toBeTrue()
        ->and($fog->revealsLabel($atlantic['lat'], $atlantic['lon'], 1, 160, 15))->toBeFalse();
});

test('mountain labels use the approved scales, slope and independent summit positions', function (): void {
    $user = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($user);
    $levels = $this->actingAs($user)->getJson(route('karten.erde.labels', 'welt'))->assertOk()->json('levels');
    foreach ([1 => 0, 2 => 0, 3 => 6, 4 => 14, 5 => 26, 6 => 45] as $zoom => $count) {
        $mountains = array_filter($levels[$zoom], static fn (array $label) => in_array($label['kind'], ['range', 'peak'], true));
        expect($mountains)->toHaveCount($count);
        $names = array_column($mountains, 'name');
        expect($names)->not->toContain('Uluru', 'Chomolungma', 'Sierra Madre', 'Prinzesalis')
            ->and(in_array('Anden', $names, true))->toBe($zoom >= 3)
            ->and(in_array('Eisgebirge', $names, true))->toBe($zoom >= 4)
            ->and(in_array('Mount Everest', $names, true))->toBe($zoom >= 5)
            ->and(in_array('K2', $names, true))->toBe($zoom === 6);
    }

    $byName = array_column($levels[6], null, 'name');
    $range = $byName['Eisgebirge'];
    expect($range['kind'])->toBe('range')
        ->and($range['angle'])->toBe(-16)
        ->and($range['height'])->toBeGreaterThan(60)
        ->and($range['compact']['width'])->toBeLessThan($range['width'])
        ->and($byName['Kilmaaro'])->toMatchArray(['volcano' => true, 'elevation' => '5.895 m', 'height' => 36])
        ->and($byName['Mauna Kea'])->not->toHaveKey('volcano')
        ->and($byName['Mount Wilson']['anchorY'])->toBeLessThan(0)
        ->and($byName['Nanga Parbat']['anchorX'])->toBeGreaterThan($byName['Nanga Parbat']['width'])
        ->and($byName['K2']['anchorX'])->toBeLessThan(0);
});

test('fog checks the summit dot, its offset caption and the rotated range independently', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $url = route('karten.erde.labels', 'ittalya');
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/labels.json'))
        ->andReturn('{"6":[
            {"name":"Gipfel","kind":"peak","lat":0,"lon":-150,"size":16,"width":72},
            {"name":"Kamm","kind":"range","lat":0,"lon":-149,"size":16,"width":72,"angle":-90}
        ]}');
    // Bei Z6 entspricht ein Grad am Äquator rund 45 Pixeln.
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))->andReturn(
        '{"test":[[-150.1,-0.6],[-146,-0.6],[-146,0.6],[-150.1,0.6]]}',
        '{"test":[[-151,-2],[-148.5,-2],[-148.5,2],[-151,2]]}',
        '{"test":[[-151,-2],[-146,-2],[-146,2],[-151,2]]}',
    );

    $this->getJson($url)->assertOk()->assertJsonPath('levels', []);
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'levels.6')->assertJsonPath('levels.6.0.name', 'Kamm');
    $this->getJson($url)->assertOk()->assertJsonCount(2, 'levels.6')->assertJsonPath('levels.6.0.name', 'Gipfel');
});

test('fog filters individual river anchors before selecting the first visible one', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/labels.json'))
        ->andReturn('{"6":[{"name":"Fluss","lat":0,"lon":-155,"size":16,"width":72,"focus":{"lat":0,"lon":-145,"zoom":12},
            "alternatives":[{"lon":-151},{"lon":-148.2},{"lon":-149}]}]}');
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{"test":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}');

    $this->getJson(route('karten.erde.labels', 'ittalya'))->assertOk()
        ->assertJsonCount(1, 'levels.6')->assertJsonPath('levels.6.0.lon', -151)
        ->assertJsonCount(1, 'levels.6.0.alternatives')->assertJsonPath('levels.6.0.alternatives.0.lon', -149)
        ->assertJsonMissingPath('levels.6.0.focus')->assertJsonMissingPath('levels.6.0.alternatives.0.focus')
        ->assertJsonMissing(['lon' => -155])->assertJsonMissing(['lon' => -148.2]);
});

test('the fog catalogue is shared across authorised users without caching access decisions or world labels', function (): void {
    $fogUrl = route('karten.erde.labels', 'ittalya');
    $worldUrl = route('karten.erde.labels', 'welt');
    $hits = 0;
    Event::listen(CacheHit::class, static function (CacheHit $event) use (&$hits): void {
        if (str_starts_with($event->key, 'maddraxiversum.labels.fog.')) {
            $hits++;
        }
    });

    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $first = $this->actingAs($admin)->getJson($fogUrl)->assertOk()->json();
    $this->getJson($worldUrl)->assertOk()->assertJsonFragment(['name' => 'Calfoonien']);
    $this->actingAs($this->actingMember())->getJson($fogUrl)->assertForbidden();
    $this->actingAs($this->actingMember('Ehrenmitglied'))->getJson($worldUrl)->assertForbidden();
    expect($hits)->toBe(0);

    $cached = $this->getJson($fogUrl)->assertOk()->assertJsonMissing(['name' => 'Calfoonien']);
    expect($hits)->toBe(1)
        ->and($cached->json())->toBe($first)
        ->and($cached->headers->get('Cache-Control'))->toContain('private', 'no-store');
});

test('changing either the labels or a fog polygon invalidates the catalogue immediately', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $url = route('karten.erde.labels', 'ittalya');
    $labels = '{"6":[{"name":"Alt","lat":0,"lon":-150,"size":16,"width":72}]}';
    $renamed = str_replace('Alt', 'Neu', $labels);
    $polygon = '{"test":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}';
    $moved = str_replace(['-152', '-148'], ['-142', '-138'], $polygon);

    // Gleiche Dateigröße und Zeitstempel, nur der Inhalt wechselt.
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/labels.json'))
        ->andReturn($labels, $renamed, $renamed);
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn($polygon, $polygon, $moved);

    $this->getJson($url)->assertOk()->assertJsonPath('levels.6.0.name', 'Alt');
    $this->getJson($url)->assertOk()->assertJsonPath('levels.6.0.name', 'Neu');
    $this->getJson($url)->assertOk()->assertJsonPath('levels', []);
});

test('a label may cross two adjacent revealed regions when the first covers only its anchor', function (): void {
    File::partialMock()->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{
            "west":[[-152,-2],[-150,-2],[-150,2],[-152,2]],
            "east":[[-150,-2],[-148,-2],[-148,2],[-150,2]]
        }');
    $fog = new MaddraxiversumFog;
    expect($fog->revealsLabel(0, -150.2, 6, 72, 20))->toBeTrue()
        ->and($fog->revealsLabel(0, -150.2, 6, 200, 20))->toBeFalse();
});

test('a displaced place name must stay inside the fog boundary even when its anchor is visible', function (): void {
    File::partialMock()->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{"island":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}');
    $fog = new MaddraxiversumFog;

    // Die Insel reicht auf Z6 etwa 91 px nach rechts und unten.
    expect($fog->revealsLabel(0, -150, 6, 48, 20, -20, -10))->toBeTrue()
        ->and($fog->revealsLabel(0, -150, 6, 48, 20, -110, -10))->toBeFalse()
        ->and($fog->revealsLabel(0, -150, 6, 48, 20, -20, -110))->toBeFalse()
        ->and($fog->revealsLabel(0, -150, 7, 48, 20, -110, -110))->toBeTrue();
});

test('a strip of fog inside a label blocks it even if the centre and all four corners are clear', function (): void {
    $fog = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    // Ein 100 × 36 Pixel großes Feld inklusive Rand über Beljeq und dem Rand von Neland.
    foreach ([51.53609, 50.56928] as $lat) {
        foreach ([1.93359, 6.28418] as $lon) {
            expect($fog->contains($lat, $lon))->toBeTrue();
        }
    }

    expect($fog->contains(51.04139, 4.13086))->toBeTrue()
        ->and($fog->revealsLabel(51.04139, 4.13086, 5, 90, 26))->toBeFalse();
});
