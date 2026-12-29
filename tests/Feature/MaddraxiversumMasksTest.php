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

// Läuft in der CI getrennt und ohne Xdebug, das die 67.108.864 Durchläufe um ein Mehrfaches
// verlangsamt. Dieselben Zeilen messen die übrigen Kartentests.
test('all masks grant exactly their countries and the corresponding places', function (): void {
    $counts = ['suizza' => 5, 'doyzland' => 55, 'beljeq' => 4, 'fraace' => 17, 'britana' => 46, 'sveedi' => 13, 'thul-izela' => 3, 'new-york' => 7, 'new-jersey' => 3, 'sylvaania' => 12, 'district-of-columbia' => 7, 'maryland' => 8, 'floydaa' => 8, 'virginia' => 19, 'tennessee' => 5, 'north-carolina' => 6, 'south-carolina' => 2, 'georgia' => 4, 'texx' => 10, 'arkansas' => 2, 'new-mexico' => 22, 'oklahoma' => 7, 'arizona' => 13, 'nevada' => 7, 'calfoonien' => 45, 'oregon' => 1];
    $combinations = 1 << count($counts);
    $places = json_decode(file_get_contents(resource_path('maps/maddraxiversum/places.json')), true, flags: JSON_THROW_ON_ERROR);
    $geometry = new MaddraxiversumGeometry;
    $coasts = new MaddraxiversumCoasts;
    $regions = array_keys($counts);
    expect($regions)->toBe(array_keys(MaddraxiversumAccess::COUNTRIES));

    // Jede Kombination hat eigene Rechte und einen eigenen Cache-Schlüssel.
    // Nach dem ersten Byte gruppieren. So bleiben alle Kombinationen prüfbar,
    // ohne Millionen Hash-Tabelleneinträge gleichzeitig im Speicher zu halten.
    // Schon eindeutige 10-Byte-Präfixe belegen eindeutige vollständige Schlüssel.
    // Bei 26 Ländern belegen 10 Bytes pro Kombination 640 MiB vor dem Aufteilen der Buckets.
    $prefixBytes = 10;
    $buckets = array_fill(0, 256, '');
    for ($mask = 0; $mask < $combinations; $mask++) {
        $countries = [];
        foreach ($regions as $bit => $key) {
            if ($mask & (1 << $bit)) {
                $countries[] = $key;
            }
        }
        $fog = new MaddraxiversumFog($countries, $coasts, $geometry);
        $key = hex2bin(substr($fog->fingerprint(), 0, 2 * $prefixBytes));
        $buckets[ord($key[0])] .= $key;
        $this->assertSame($countries, array_values(array_filter($regions, $fog->allows(...))));
    }
    $unique = 0;
    foreach ($buckets as $bucket) {
        $unique += count(array_unique(str_split($bucket, $prefixBytes)));
    }
    expect($unique)->toBe($combinations);
    unset($buckets);
    expect((new MaddraxiversumFog(['world', 'danmaak']))->fingerprint())->toBe((new MaddraxiversumFog([]))->fingerprint())
        ->and((new MaddraxiversumFog(array_reverse($regions)))->fingerprint())->toBe((new MaddraxiversumFog($regions))->fingerprint());

    // Am horizontalen Strahl eines Orts können nur Polygone auf seiner Breite
    // beteiligt sein. Alle Kombinationen dieser Länder samt ihren Gegenmengen
    // prüfen, statt identische Punktproben für weit entfernte Länder zu wiederholen.
    $bands = [];
    foreach ($regions as $key) {
        foreach ($geometry->polygons($key) as $polygon) {
            $latitudes = array_column($polygon, 1);
            foreach (range((int) floor(min($latitudes)), (int) floor(max($latitudes))) as $band) {
                $bands[$band][$key] = true;
            }
        }
    }
    $samples = [];
    foreach ($bands as $band) {
        $subsets = [[]];
        foreach (array_keys($band) as $key) {
            foreach ($subsets as $subset) {
                $subsets[] = [...$subset, $key];
            }
        }
        foreach ($subsets as $subset) {
            $samples[implode(',', $subset)] = $subset;
            $others = array_values(array_diff($regions, $subset));
            $samples[implode(',', $others)] = $others;
        }
    }
    foreach ($samples as $countries) {
        $fog = new MaddraxiversumFog($countries, $coasts, $geometry);
        foreach (MaddraxiversumAccess::COUNTRIES as $key => $point) {
            $this->assertSame(in_array($key, $countries, true) ? $key : null, $fog->regionAt(...$point), $key);
        }
        $expected = ['ittalya' => 21, 'sea' => 38] + array_intersect_key($counts, array_flip($countries));
        $visible = array_filter($places, fn ($place) => $fog->allows($place['region']) && $fog->contains($place['lat'], $place['lon']));
        $this->assertEquals($expected, array_count_values(array_column($visible, 'region')));
    }
})->group('ohne-coverage')->coversNothing();
