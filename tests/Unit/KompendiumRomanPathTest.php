<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\KompendiumRomanPath;

covers(KompendiumRomanPath::class);

test('reads series number and title from the path', function (): void {
    $path = KompendiumRomanPath::parse('romane/maddrax/001 - Der Gott aus dem Eis.txt');

    expect($path->serie)->toBe('maddrax')
        ->and($path->romanNr)->toBe('001')
        ->and($path->title)->toBe('Der Gott aus dem Eis')
        ->and($path->hasExpectedFilename)->toBeTrue();
});

test('keeps further separators in the title', function (): void {
    expect(KompendiumRomanPath::parse('romane/2012/003 - Ende - und Anfang.txt')->title)->toBe('Ende - und Anfang');
});

test('marks an unnumbered filename and uses it as title', function (): void {
    $path = KompendiumRomanPath::parse('romane/hardcovers/Sonderband.txt');

    expect($path->romanNr)->toBe('???')
        ->and($path->title)->toBe('Sonderband')
        ->and($path->hasExpectedFilename)->toBeFalse();
});

test('reads the series from either path separator', function (string $path, string $serie): void {
    expect(KompendiumRomanPath::serie($path))->toBe($serie);
})->with([
    'slash' => ['romane/missionmars/001 - Titel.txt', 'missionmars'],
    'backslash' => ['romane\missionmars\001 - Titel.txt', 'missionmars'],
    'doubled separators' => ['romane//missionmars//001 - Titel.txt', 'missionmars'],
    'without directory' => ['Titel.txt', 'unknown'],
]);
