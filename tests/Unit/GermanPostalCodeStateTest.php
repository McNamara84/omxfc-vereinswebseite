<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\GermanPostalCodeState;

test('postal codes resolve to their federal state', function (string $postalCode, string $state): void {
    expect(GermanPostalCodeState::resolve($postalCode))->toBe($state);
})->with([
    'Dresden' => ['01067', 'Sachsen'],
    'Senftenberg' => ['01968', 'Brandenburg'],
    'Altenburg' => ['04600', 'Thüringen'],
    'Halle' => ['06108', 'Sachsen-Anhalt'],
    'Berlin' => ['10115', 'Berlin'],
    'Potsdam' => ['14467', 'Brandenburg'],
    'Rostock' => ['18055', 'Mecklenburg-Vorpommern'],
    'Hamburg' => ['20095', 'Hamburg'],
    'Lüneburg' => ['21335', 'Niedersachsen'],
    'Wismar' => ['23966', 'Mecklenburg-Vorpommern'],
    'Kiel' => ['24103', 'Schleswig-Holstein'],
    'Bremerhaven' => ['27570', 'Bremen'],
    'Bremen' => ['28195', 'Bremen'],
    'Bielefeld' => ['33602', 'Nordrhein-Westfalen'],
    'Kassel' => ['34117', 'Hessen'],
    'Erfurt' => ['99084', 'Thüringen'],
    'Köln' => ['50667', 'Nordrhein-Westfalen'],
    'Mainz' => ['55116', 'Rheinland-Pfalz'],
    'Mainz-Kostheim (Wiesbaden)' => ['55246', 'Hessen'],
    'Mainz-Kastel (Wiesbaden)' => ['55252', 'Hessen'],
    'Ingelheim' => ['55218', 'Rheinland-Pfalz'],
    'Limburg-Lindenholzhausen' => ['65550', 'Hessen'],
    'Limburg-Ahlbach' => ['65556', 'Hessen'],
    'Diez' => ['65582', 'Rheinland-Pfalz'],
    'Frankfurt' => ['60311', 'Hessen'],
    'Aschaffenburg' => ['63739', 'Bayern'],
    'Saarbrücken' => ['66111', 'Saarland'],
    'Mannheim' => ['68159', 'Baden-Württemberg'],
    'Stuttgart' => ['70173', 'Baden-Württemberg'],
    'Landau' => ['76829', 'Rheinland-Pfalz'],
    'München' => ['80331', 'Bayern'],
    'Neu-Ulm' => ['89231', 'Bayern'],
    'Ulm' => ['89073', 'Baden-Württemberg'],
    'Nürnberg' => ['90402', 'Bayern'],
    'surrounding whitespace' => [' 10115 ', 'Berlin'],
]);

test('invalid postal codes resolve to null', function (?string $postalCode): void {
    expect(GermanPostalCodeState::resolve($postalCode))->toBeNull();
})->with([
    'null' => [null],
    'empty' => [''],
    'too short' => ['1234'],
    'swiss' => ['8001'],
    'below range' => ['00999'],
    'trailing letters' => ['10115abc'],
    'inner space' => ['10 115'],
    'country prefix' => ['D-10115'],
]);
