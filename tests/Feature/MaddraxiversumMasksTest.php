<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumCoasts;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumGeometry;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

// Läuft in der CI getrennt und ohne Xdebug, das die vielen Punktproben um ein Mehrfaches
// verlangsamt. Dieselben Zeilen messen die übrigen Kartentests.
test('selections grant exactly their countries and the corresponding places', function (): void {
    $counts = [
        'suizza' => 5, 'doyzland' => 55, 'beljeq' => 4, 'fraace' => 17,
        'britana' => 46, 'sveedi' => 13, 'thul-izela' => 3, 'new-york' => 7,
        'new-jersey' => 3, 'sylvaania' => 12, 'district-of-columbia' => 7, 'maryland' => 8,
        'floydaa' => 8, 'virginia' => 19, 'tennessee' => 5, 'north-carolina' => 6,
        'south-carolina' => 2, 'georgia' => 4, 'texx' => 10, 'arkansas' => 2,
        'new-mexico' => 22, 'oklahoma' => 7, 'arizona' => 13, 'nevada' => 7,
        'calfoonien' => 45, 'oregon' => 1, 'washington' => 3, 'britisch-kolumbien' => 3,
        'yukon' => 16, 'alaska' => 7, 'tschukotka' => 2, 'nordwest-territorien' => 8,
        'jakutien' => 23, 'krasnojarsk' => 4, 'irkutsk' => 6, 'tuwa' => 3,
        'chabarowsk' => 4, 'amur' => 1, 'juedische-autonome-oblast' => 1, 'primorje' => 3,
        'kore' => 3, 'mongolei' => 7, 'cinna' => 5, 'kasachstan' => 3, 'magadan' => 9, 'tjumen' => 8, 'komi' => 6, 'perm' => 7, 'poolen' => 31, 'swerdlowsk' => 4,
    ];
    $places = json_decode(file_get_contents(resource_path('maps/maddraxiversum/places.json')), true, flags: JSON_THROW_ON_ERROR);
    $geometry = new MaddraxiversumGeometry;
    $coasts = new MaddraxiversumCoasts;
    $regions = array_keys($counts);
    expect($regions)->toBe(array_keys(MaddraxiversumAccess::COUNTRIES));

    // Rechte, Cache-Schlüssel und Ortsabfragen behandeln jedes Land für sich. Alle
    // Kombinationen zu prüfen würde den Aufwand mit jedem neuen Land verdoppeln.
    // Einzelne Länder und Paare zeigen, ob sich zwei Länder gegenseitig stören.
    $selections = [[]];
    foreach ($regions as $i => $key) {
        $selections[] = [$key];
        foreach (array_slice($regions, $i + 1) as $other) {
            $selections[] = [$key, $other];
        }
    }
    // Mittlere Größen als Stichprobe, durch den festen Startwert in jedem Lauf dieselbe.
    $random = new Randomizer(new Mt19937(2026));
    for ($i = 0; $i < 200; $i++) {
        $keys = $random->pickArrayKeys($counts, $random->getInt(3, count($regions) - 3));
        $selections[] = array_values(array_intersect($regions, $keys));
    }
    // Die Gegenmengen prüfen dasselbe auf einer fast vollständig freigeschalteten Karte.
    $samples = [];
    foreach ($selections as $selection) {
        foreach ([$selection, array_values(array_diff($regions, $selection))] as $countries) {
            $samples[implode(',', $countries)] = $countries;
        }
    }

    $fingerprints = [];
    foreach ($samples as $countries) {
        $fog = new MaddraxiversumFog($countries, $coasts, $geometry);
        $this->assertSame($countries, array_values(array_filter($regions, $fog->allows(...))));

        // Unbekannte Länder und die Reihenfolge der Auswahl ändern den Schlüssel nicht.
        $fingerprints[] = $fog->fingerprint();
        $reordered = new MaddraxiversumFog(['world', 'danmaak', ...array_reverse($countries)], $coasts, $geometry);
        $this->assertSame($fog->fingerprint(), $reordered->fingerprint());

        foreach (MaddraxiversumAccess::COUNTRIES as $key => $point) {
            $this->assertSame(in_array($key, $countries, true) ? $key : null, $fog->regionAt(...$point), $key);
        }
        $expected = ['ittalya' => 21, 'sea' => 50] + array_intersect_key($counts, array_flip($countries));
        $visible = array_filter($places, fn ($place) => $fog->allows($place['region']) && $fog->contains($place['lat'], $place['lon']));
        $this->assertEquals($expected, array_count_values(array_column($visible, 'region')));
    }
    expect(array_unique($fingerprints))->toHaveSameSize($samples);
})->group('ohne-coverage')->coversNothing();
