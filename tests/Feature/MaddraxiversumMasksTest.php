<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumCoasts;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumGeometry;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

// Läuft in der CI getrennt und ohne Xdebug, das die 2.097.152 Durchläufe um ein Mehrfaches
// verlangsamt. Dieselben Zeilen messen die übrigen Kartentests.
test('all masks grant exactly their countries and the corresponding places', function (): void {
    $counts = ['suizza' => 5, 'doyzland' => 55, 'beljeq' => 4, 'fraace' => 17, 'britana' => 46, 'sveedi' => 13, 'thul-izela' => 3, 'new-york' => 7, 'new-jersey' => 3, 'sylvaania' => 12, 'district-of-columbia' => 7, 'maryland' => 8, 'floydaa' => 8, 'virginia' => 19, 'tennessee' => 5, 'north-carolina' => 6, 'south-carolina' => 2, 'georgia' => 4, 'texx' => 10, 'arkansas' => 2, 'new-mexico' => 22];
    $combinations = 1 << count($counts);
    $places = json_decode(file_get_contents(resource_path('maps/maddraxiversum/places.json')), true, flags: JSON_THROW_ON_ERROR);
    // Die Ländergrenzen und die Lage der Orte bleiben gleich. Die Rechte und
    // die Kombination der freigegebenen Flächen prüfen wir für jede Auswahl neu.
    $geometry = new MaddraxiversumGeometry;
    $coasts = new MaddraxiversumCoasts;
    $keys = [];
    for ($mask = 0; $mask < $combinations; $mask++) {
        $countries = [];
        foreach (array_keys($counts) as $bit => $key) {
            if ($mask & (1 << $bit)) {
                $countries[] = $key;
            }
        }
        $fog = new MaddraxiversumFog($countries, $coasts, $geometry);
        $keys[] = $fog->fingerprint();
        foreach (MaddraxiversumAccess::COUNTRIES as $key => $point) {
            $this->assertSame(in_array($key, $countries, true) ? $key : null, $fog->regionAt(...$point), $key);
        }
        $expected = ['ittalya' => 21, 'sea' => 38] + array_intersect_key($counts, array_flip($countries));
        $visible = array_filter($places, fn ($place) => $fog->allows($place['region']) && $fog->contains($place['lat'], $place['lon']));
        $this->assertEquals($expected, array_count_values(array_column($visible, 'region')));
    }
    expect(array_unique($keys))->toHaveCount($combinations)
        ->and((new MaddraxiversumFog(['world', 'danmaak']))->fingerprint())->toBe($keys[0])
        ->and((new MaddraxiversumFog(array_reverse(array_keys($counts))))->fingerprint())->toBe(array_last($keys));
})->group('ohne-coverage')->coversNothing();
