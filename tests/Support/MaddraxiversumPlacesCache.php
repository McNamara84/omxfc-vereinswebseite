<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

/**
 * TestCase leert den Cache vor jedem Test. Der Ortskatalog der Karte wäre damit
 * bei jedem Seitenaufruf neu zu berechnen, obwohl die Suite nur wenige
 * Länderkombinationen verwendet. Der Schlüssel enthält den Inhalt aller
 * Eingabedateien. Geänderte oder gemockte Daten ergeben deshalb einen neuen Eintrag.
 */
final class MaddraxiversumPlacesCache
{
    private const string PREFIX = 'maddraxiversum.places.';

    /** @var array<string, mixed> */
    private static array $catalogs = [];

    public static function reuse(): void
    {
        foreach (self::$catalogs as $key => $catalog) {
            Cache::put($key, $catalog, now()->addWeek());
        }

        Event::listen(KeyWritten::class, static function (KeyWritten $event): void {
            if (str_starts_with($event->key, self::PREFIX)) {
                self::$catalogs[$event->key] = $event->value;
            }
        });
    }
}
