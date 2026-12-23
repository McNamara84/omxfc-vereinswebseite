<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\File;

final class MaddraxiversumMillan
{
    private static function path(string $file): string
    {
        return resource_path('maps/maddraxiversum/millan/'.$file);
    }

    /** @return array{overview: list<int>, country: list<int>, city: list<int>, countryMax: int, max: int} */
    private static function bounds(): array
    {
        return File::json(self::path('bounds.json'));
    }

    public static function validPosition(float $lat, float $lng, int $zoom): bool
    {
        if (abs($lat) > 90 || abs($lng) > 180 || $zoom < 0) {
            return false;
        }
        if ($zoom <= 12) {
            return true;
        }

        $bounds = self::bounds();
        if ($zoom > $bounds['max'] || abs($lat) > 85) {
            return false;
        }
        [$level, $left, $top, $right, $bottom] = $bounds[$zoom <= $bounds['countryMax'] ? 'country' : 'city'];
        $x = ($lng + 180) / 360 * (1 << $level);
        $y = (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * (1 << $level);

        return $x >= $left && $x <= $right && $y >= $top && $y <= $bottom;
    }

    // Only serve an atlas whose entire footprint, including the drag buffer, is in Ittalya.
    public static function available(MaddraxiversumFog $fog): bool
    {
        foreach (['manifest.json', 'overview.webp', 'catalog.json', 'bounds.json'] as $name) {
            if (! is_file(self::path($name))) {
                return false;
            }
        }
        $manifest = File::json(self::path('manifest.json'));
        if ($manifest['mask'] !== hash_file('sha256', resource_path('maps/maddraxiversum/ittalya.json'))) {
            return false;
        }
        [$z, $x, $y, $endX, $endY] = self::bounds()['overview'];
        $lat = rad2deg(atan(sinh(M_PI * (1 - ($y + $endY) / (1 << $z)))));
        $lng = ($x + $endX) * 180 / (1 << $z) - 180;

        return $fog->regionAt($lat, $lng) === 'ittalya'
            && $fog->revealsLabel($lat, $lng, $z, ($endX - $x) * 256, ($endY - $y) * 256);
    }

    /** @return array<int, list<int>> */
    public static function coverage(): array
    {
        return File::json(self::path('manifest.json'))['coverage'];
    }

    public static function nativeZoom(int $z, int $x, int $y): ?int
    {
        $bounds = self::bounds();
        [$base, $left, $top, $right, $bottom] = $bounds['overview'];
        if ($z <= $base || $z > $bounds['max']) {
            return null;
        }
        $scale = 1 << ($z - $base);
        if ($x < $left * $scale || $x >= $right * $scale || $y < $top * $scale || $y >= $bottom * $scale) {
            return null;
        }
        $coverage = self::coverage();
        $level = max(array_filter(array_keys($coverage), fn ($level) => $level <= $z));
        [$x0, $y0, $x1, $y1] = $coverage[$level];
        $col = $x >> ($z - $level);
        $row = $y >> ($z - $level);

        return $col >= $x0 && $col < $x1 && $row >= $y0 && $row < $y1 ? $level : null;
    }
}
