<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Support\KompendiumRomanPath;

covers(KompendiumRomanPath::class);

test('accepts valid roman path', function (): void {
    expect(KompendiumRomanPath::isAllowed('romane/maddrax/001 - Der Gott aus dem Eis.txt'))->toBeTrue();
});

test('accepts path with nested directories', function (): void {
    expect(KompendiumRomanPath::isAllowed('romane/maddrax/zyklus-1/001 - Titel.txt'))->toBeTrue();
});

test('accepts path with periods in filename', function (): void {
    expect(KompendiumRomanPath::isAllowed('romane/maddrax/001 - Dr. Jones.txt'))->toBeTrue();
});

test('accepts path with period in series name', function (): void {
    // Ein Serienname wie "series.name" sollte erlaubt sein
    expect(KompendiumRomanPath::isAllowed('romane/series.name/001 - Titel.txt'))->toBeTrue();
});

test('rejects simple parent directory traversal', function (): void {
    expect(KompendiumRomanPath::isAllowed('../.env'))->toBeFalse();
});

test('rejects traversal at path start', function (): void {
    expect(KompendiumRomanPath::isAllowed('romane/../../../.env'))->toBeFalse();
});

test('rejects traversal in middle of path', function (): void {
    expect(KompendiumRomanPath::isAllowed('romane/maddrax/../../../etc/passwd'))->toBeFalse();
});

test('rejects current directory reference', function (): void {
    expect(KompendiumRomanPath::isAllowed('./romane/maddrax/001 - Titel.txt'))->toBeFalse();
});

test('rejects hidden traversal with backslashes', function (): void {
    expect(KompendiumRomanPath::isAllowed('romane\..\..\..\secret.txt'))->toBeFalse();
});

test('rejects path not starting with romane', function (): void {
    expect(KompendiumRomanPath::isAllowed('andere/ordner/datei.txt'))->toBeFalse();
});

test('rejects absolute path', function (): void {
    expect(KompendiumRomanPath::isAllowed('/etc/passwd'))->toBeFalse();
});

test('rejects windows absolute path', function (): void {
    expect(KompendiumRomanPath::isAllowed('C:\Windows\System32\config'))->toBeFalse();
});

test('rejects similar but not exact base path', function (): void {
    // "romane_fake" startet nicht mit "romane/"
    expect(KompendiumRomanPath::isAllowed('romane_fake/maddrax/001.txt'))->toBeFalse();
});
