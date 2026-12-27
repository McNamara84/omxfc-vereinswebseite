<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\RewardPurchase;
use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumCoasts;
use App\Support\MaddraxiversumFog;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('the Nordmeer includes the island settlements and Torkur without a separate purchase', function (): void {
    $user = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($user)->get('/maddraxiversum')->assertOk();
    $places = collect($map->viewData('places'))->keyBy('name');
    foreach (['Byornia' => 9, 'Skölnirziti' => 10, 'Dorf der Hoggads' => 10, 'Torkur' => 6] as $name => $zoom) {
        expect($places[$name]['minZoom'])->toBe($zoom);
    }
    expect($places['Torkur']['type'])->toBe('hydrit')
        ->and(array_keys($places['Torkur']['depthProfiles']))->toBe([10, 11, 12])
        ->and($places->has('Thul’reygavee'))->toBeFalse()
        ->and(RewardPurchase::where('user_id', $user->id)->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'nordmeer'), ['cost' => 1])->assertNotFound();

    $sea = new MaddraxiversumFog;
    foreach ([[69.6517, 18.9556], [74.503611, 19.001111], [78.99479, 30.15368],
        [78.306, 15.685], [61.932837, -175.472616], [70, -179.9], [70, 179.9], [70, -180], [70, 180], [52, 178], [83, 18.4]] as $point) {
        $this->assertSame('sea', $sea->regionAt(...$point), implode(',', $point));
    }
    foreach ([[69.65, 19.01], [62.466667, 6.166667], [65.636793, -168.090287], [66.383, 72.561],
        [68.75, 161.329167], [64.147, -21.942]] as $point) {
        $this->assertFalse($sea->contains(...$point), implode(',', $point));
    }
    expect($sea->revealsLabel(61, 179.95, 7, 100, 24))->toBeTrue();
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($levels[5], 'name'))->toContain('Nebelinseln', 'Byorn', 'Eilov Duum')
        ->and(array_column($levels[7], 'name'))->toContain('Meera-See', 'Spizborgh', 'Beringstraße')
        ->and(array_column($levels[12], 'name'))->toContain('Tromsoy', 'Jammerberg', 'Fort Nyflheim', 'Pier');
});

test('the Pazifa-See opens with the map and keeps the adjacent countries private', function (): void {
    $member = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $places = collect($map->viewData('places'))->keyBy('name');
    foreach (['Gilam’esh’gad' => 6, 'Sub’Sisco' => 7, 'Honuulu' => 7, 'Igin’dir' => 7, 'Ahipara' => 7,
        'Sisco South' => 11, 'Forschungsstation' => 12] as $name => $zoom) {
        expect($places[$name]['minZoom'])->toBe($zoom);
    }
    expect($places['Gilam’esh’gad']['type'])->toBe('abandoned')
        ->and($places['Forschungsstation']['nearby'])->toBe(['Gilam’esh’gad'])
        ->and($places['Sub’Sisco']['nearby'])->toBe(['Sisco South'])
        ->and($places['Igin’dir']['depthProfiles'][12]['depths'][24])->toBe(15)
        ->and($places['Igin’dir']['note'])->toContain('2550', 'Transportröhre')
        ->and($places['Honuulu']['note'])->not->toContain('Tschiang')
        ->and(RewardPurchase::where('user_id', $member->id)->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'pazifa'), ['cost' => 1])->assertNotFound();

    $fog = new MaddraxiversumFog;
    foreach ([[0, -180], [0, 180], [26.7, -110.9], [35.736, 171.084], [6.614, 141.302], [-11.993, -148.46],
        [5.34, 132.22], [-.964, -90.99], [21.145, -156.94], [-35.157, 173.126], [-27.122, -109.35]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    // Oase, San’andra-See, Nipoo, Philippinen, Neginee, Noseyland und das Festland an der Westküste Meerakas.
    foreach ([[37.618972, -122.374889], [37.5, -122.22], [35.69, 139.69], [9.7970725, 125.2721455],
        [-6.25, 144.1], [-36.85, 174.77], [53.439317, -129.321679]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($levels[7], 'name'))->toContain('Hawaii', 'Gookal-See', 'Molokai', 'Galapagos-Inseln')
        ->and(array_column($levels[12], 'name'))->toContain('Vulkaninsel', 'Kalan Nauri', 'Tal der Schiffe', 'Meeresfalte', 'Shipwreck Bay')
        ->toContain('Augustus Island', 'Fernish’gar’neh');
    foreach ($levels as $labels) {
        foreach (array_column($labels, 'focus') as $target) {
            expect($fog->contains($target['lat'], $target['lon']))->toBeTrue();
        }
    }
});

test('the remaining seas open with the map but do not grant access to neighbouring countries', function (): void {
    $member = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk()->assertSee('data-polar-overview', false);
    /** @var list<array{name: string, nearby?: list<string>, depthProfiles?: array<int, array{centerDepth: int}>}> $markers */
    $markers = $map->viewData('places');
    $places = array_column($markers, null, 'name');
    $profiles = $places['Rymaris']['depthProfiles'] ?? [];
    expect(array_keys($places))
        ->toContain('Rymaris', 'Corallblu', 'Forschungskolonie', 'Zembrettina', 'Château d’If', 'Zirkus der Hoffnung', 'Rønne', 'Gudhjem')
        ->not->toContain('Monacco', 'Belfast', 'Dabblin', 'Bodrum', 'Troodos', 'Poti', 'Nydda', 'Berbow')
        ->and($places['Triest']['nearby'] ?? [])->toBe(['Grotta Gigante'])
        ->and($places['Rymaris'])->toMatchArray([
            'type' => 'hydrit', 'lat' => 42.11080969, 'lon' => 16.9956727, 'minZoom' => 7, 'diagram' => 'rymaris',
        ])
        ->and(array_keys($profiles))->toBe(range(8, 12))
        ->and($profiles[12]['centerDepth'])->toBe(502);
    $this->assertDatabaseMissing(RewardPurchase::class, ['user_id' => $member->id]);
    $this->postJson(route('maddraxiversum.purchase', 'randmeere'), ['cost' => 1])->assertNotFound();

    $fog = new MaddraxiversumFog;
    // Irische See, St.-Georgs-Kanal, Bristolkanal, Man, Lundy, Koos und Majooca.
    foreach ([[53.87, -5.4], [52.006, -5.885], [51.329, -3.692], [54.14, -4.52], [51.175, -4.678],
        [36.88, 27.308], [39.54, 2.951], [55.698, -5.37], [42.11081, 16.995673], [44.351, 33.281],
        [41.926, 50.8], [36.801, 53.188], [85.05, 0], [85.05, -180], [85.05, 180]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    foreach ([[53.13, -8.12], [35.197, 24.968], [34.93606, 32.86291], [34.998, 33.107], [35.33, 33.35], [37.03408, 27.43226],
        [54.597, -5.93], [42.15151, 41.66502], [36.1, 53.188]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    /** @var array<int, list<array{name: string, lat: float, scene?: array{polar?: bool, profile?: array{depths: list<int>}}}>> $levels */
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()
        ->assertDontSee('Bristolkanal')->assertDontSee('Irische See')->assertDontSee('St.-Georgs-Kanal')->json('levels');
    $detail = array_column($levels[12], null, 'name');
    expect(array_column($levels[6], null, 'name')['Nordpolarmeer']['scene']['polar'] ?? false)->toBeTrue()
        ->and(array_column($levels[7], 'name'))->toContain('Midmeer', 'Aadrya', 'Schwarzes Meer', 'Kaspisches Meer')
        ->and(array_keys($detail))->toContain('Kirkall-Kaverne', 'Koos', 'Majooca', 'Nebelinseln', 'Männerinsel')
        ->and($detail['Kirkall-Kaverne']['scene']['profile']['depths'] ?? [])->toHaveCount(48)
        ->and($detail['Nebelinseln']['lat'])->toBeBetween(38, 39)
        ->and(array_column($levels[5], null, 'name')['Nebelinseln']['lat'])->toBeBetween(78, 79);
});

test('the polar overview requires base access even after an authorized request', function (): void {
    $url = route('maddraxiversum.polar');
    $image = $this->actingAs($this->actingMember('Ehrenmitglied'))->get($url)->assertOk()
        ->assertHeader('Content-Type', 'image/png');
    expect($image->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->actingAs($this->actingMember())->get($url)->assertForbidden();
});

test('the Midaa-See and the Southern Ocean share base access and keep mainland sites private', function (): void {
    $member = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $places = collect($map->viewData('places'))->keyBy('name');
    foreach (['Orbargol' => 'hydrit', 'Arkta' => 'hydrit', 'Basis vor Mombassa' => 'station',
        'Samarco' => 'water', 'Bunker von Singapur' => 'bunker', 'Bunker der Alten' => 'bunker',
        'Schutzraum' => 'bunker'] as $name => $type) {
        expect($places[$name]['type'])->toBe($type)
            ->and($places[$name]['minZoom'])->toBe($type === 'bunker' ? 12 : 7)
            ->and($places[$name]['layouts'][12]['fogAnchors'])->not->toBeEmpty();
    }
    expect($places['Orbargol']['depthProfiles'][12]['centerDepth'])->toBe(369)
        ->and($places['Arkta']['depthProfiles'][12]['depths'])->toHaveCount(48)
        ->and($places->keys()->all())->not->toContain('Lanschie', 'Perth', 'Malindi', 'Kisaayo', 'Ansiraana')
        ->and(RewardPurchase::where('user_id', $member->id)->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'midaa'), ['cost' => 1])->assertNotFound();

    $fog = new MaddraxiversumFog;
    // Naturhafen, Gründerinseln, Familieninseln und die beiden Seiten der Datumsgrenze.
    foreach ([[-77.882, 166.184], [-78.045, 166.78], [-78.017, 166.897], [-78.061, 167.019],
        [-78.144, 167.38], [-78.149, 167.52], [-78.182, 167.435], [-64, -180], [-64, 180],
        [-15.295, 124.402], [-15.361, 124.551], [-10.475, 105.634], [-10.6197, 121.5774],
        [-12.241, 122.972], [-12.246, 123.056], [-12.261, 123.095], [24.733, 66.97]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    foreach ([[-77.893227, 166.081733], [-31.95, 115.85], [-3.217, 40.112], [-.358056, 42.54527],
        [-12.278, 49.29], [-18.75, 46.833], [7.63, 80.68], [.8, 101.4], [-7.6079, 110.2038]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($levels[3], 'name'))->toContain('Midaa-See')
        ->and(array_column($levels[5], 'name'))->toContain('Südpolarmeer', 'Ross-Meer')
        ->and(array_column($levels[7], 'name'))->toContain('Schelfland', 'Persischer Golf', 'Straße von Malakka')
        ->and(array_column($levels[12], 'name'))->toContain('Aypayat-Berg', 'Ashmore-Inseln', 'Hergé', 'Rozhkoi', 'Naturhafen')
        ->not->toContain('Tempel von Borabundu', 'Wyludas Festung', 'Srila', 'Sumra');
});

test('the fog follows the Caspian shore and the Antarctic bed across the old raster edges', function (): void {
    $fog = new MaddraxiversumFog;
    foreach ([[47.44, 49.0], [46.0, 46.07], [46.9, 47.8], [-78.0, -83.0]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    foreach ([[41.926, 50.8], [36.801, 53.188], [-78, -119], [-76, -105], [-75.48, -88]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    foreach (['2/0/3' => [173, 111], '6/10/54' => [216, 242], '9/86/439' => [193, 147], '12/694/3516' => [11, 153]] as $tile => [$x, $y]) {
        $image = imagecreatefromstring($this->get("/maddraxiversum/karte/ittalya/{$tile}")->assertOk()->streamedContent());
        $rgb = imagecolorsforindex($image, imagecolorat($image, $x, $y));
        $this->assertGreaterThan($rgb['red'], $rgb['blue'], $tile);
    }
});

test('the sea excludes the thirteen islands and the separate rock belonging to Sveedi', function (): void {
    $sea = new MaddraxiversumFog;
    $sveedi = new MaddraxiversumFog(['sveedi']);
    $all = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    // Delta und Gletscherzunge liegen im früheren Meerespolygon.
    foreach ([[64.016, -22.193], [64.0205, -22.143]] as $point) {
        expect($sea->contains(...$point))->toBeFalse()->and($all->regionAt(...$point))->toBe('thul-izela');
    }
    foreach ([
        [55.9244, 15.4624616], [55.9469158, 15.6956687], [55.9710032, 15.8471425], [55.8964511, 15.7901256],
        [55.8223145, 15.9538289], [55.7938646, 15.7525094], [55.7940441, 16.1098171], [56.0578885, 15.6301772],
        [56.0190704, 15.6226996], [55.840179, 15.2260609], [55.7574368, 15.3823211], [55.9391975, 15.1310909],
        [55.7492515, 15.6040967], [55.7395143, 15.1384956],
    ] as $point) {
        expect($sea->contains(...$point))->toBeFalse()->and($sveedi->regionAt(...$point))->toBe('sveedi');
    }
    foreach ([
        [55.675706, 12.578745], [17.971389, -76.793056],
        [54.182, 7.884], [60.84, 2.65], [51.466, 1.47], [-.032, -47.77],
    ] as $point) {
        expect($all->contains(...$point))->toBeFalse();
    }
    // Die Insel der Höllenhunde bleibt auch vor dem Kauf des Ortsblatts frei.
    expect($sea->regionAt(39.26, -76.30))->toBe('sea')->and($all->contains(39.26, -76.30))->toBeTrue();
    foreach ([[55.88224, 15.83817], [38.88, -74.14], [46, -28], [25.04375, -45.71458], [51.4348361, 1.4423283], [55.5, 3.2], [56.4, 17.0], [55.13, 14.915], [25, -90]] as $point) {
        $this->assertSame('sea', $sea->regionAt(...$point), implode(',', $point));
    }
    // Eine Seereise durch Doggarland muss auf beiden Seiten der Insel abbrechen.
    $paths = $sea->visiblePaths([[60.84, 2.1], [60.84, 3.2]]);
    expect($paths)->toHaveCount(2)->and($paths[0][1][1])->toBeLessThan(2.65)->and($paths[1][0][1])->toBeGreaterThan(2.65);
});

test('the sea mask follows the same precise island outlines as the Sveedi atlas', function (): void {
    $sveedi = File::json(resource_path('maps/maddraxiversum/fog/sveedi.json'));
    $islands = array_filter($sveedi, static fn (string $key): bool => str_starts_with($key, 'Insel '), ARRAY_FILTER_USE_KEY);
    $coasts = iterator_to_array((new MaddraxiversumCoasts)->rings(15, 55, 17, 57));
    expect($islands)->toHaveCount(14);
    foreach ($islands as $name => $outline) {
        $this->assertTrue(in_array($outline, $coasts, true), $name);
    }
});

test('sharing coast lookups keeps land access specific to each fog mask', function (): void {
    $coasts = new MaddraxiversumCoasts;
    $locked = new MaddraxiversumFog([], $coasts);
    $unlocked = new MaddraxiversumFog(['sylvaania'], $coasts);
    foreach ([$locked, $unlocked, $locked] as $fog) {
        expect($fog->regionAt(39.9547, -75.1659))->toBe($fog === $locked ? null : 'sylvaania')
            ->and($fog->regionAt(0, -25))->toBe('sea');
    }

    // Nach vielen verschiedenen Punkten bleiben beide Küstenergebnisse gleich.
    for ($i = 0; $i < 300; $i++) {
        $coasts->onLand(0, -25 + $i / 1000);
    }
    expect($coasts->onLand(39.9547, -75.1659))->toBeTrue()
        ->and($coasts->onLand(0, -25))->toBeFalse();
});

test('coast blocks are complete and corrupt coverage fails closed', function (): void {
    $path = resource_path('maps/maddraxiversum/fog/coasts.json');
    $index = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $coasts = new MaddraxiversumCoasts;
    expect(iterator_count($coasts->rings(-180, -90, 180, 90)))->toBeGreaterThan(10000);
    // Am nordwestlichen Rand von Phillia greift nur der zusätzliche Umriss aus dem Ortskatalog.
    expect($coasts->onLand(39.9547, -75.1659))->toBeTrue();
    $gap = $corrupt = $index;
    $gap[1][4]++;
    $corrupt[0][6] = str_repeat('0', 64);
    // Die Prüfsumme kann auch für einen falsch geschnittenen Block stimmen.
    $binary = resource_path('maps/maddraxiversum/fog/coasts.bin');
    $incomplete = $index;
    $incomplete[0][5]--;
    $incomplete[0][6] = hash('sha256', file_get_contents($binary, false, null, 0, $incomplete[0][5]));
    $incomplete[1][4]--;
    $incomplete[1][5]++;
    File::partialMock()->shouldReceive('get')->with($path)
        ->andReturn('[]', json_encode($gap), json_encode($corrupt), json_encode($incomplete));
    $load = static fn () => (new MaddraxiversumCoasts)->rings(-180, -90, 180, 90)->current();
    expect($load)->toThrow(RuntimeException::class, 'Der Küstenindex ist unvollständig.')
        ->toThrow(RuntimeException::class, 'Der Küstenindex hat eine Lücke.')
        ->toThrow(RuntimeException::class, 'Die Küstenmaske ist unvollständig.')
        ->toThrow(RuntimeException::class, 'Die Küstenmaske ist beschädigt.');
});
