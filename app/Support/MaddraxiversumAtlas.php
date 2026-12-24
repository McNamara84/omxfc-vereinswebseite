<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\File;

enum MaddraxiversumAtlas: string
{
    case Millan = 'millan';
    case Zueri = 'zueri';
    case Coellen = 'coellen';
    case Bryssels = 'bryssels';
    case Landan = 'landan';
    case Parii = 'parii';
    case Inseln = 'inseln';

    public function country(): string
    {
        return match ($this) {
            self::Millan => 'ittalya',
            self::Zueri => 'suizza',
            self::Coellen => 'doyzland',
            self::Bryssels => 'beljeq',
            self::Landan => 'britana',
            self::Parii => 'fraace',
            self::Inseln => 'sveedi',
        };
    }

    public function path(string $file): string
    {
        return resource_path('maps/maddraxiversum/'.$this->value.'/'.$file);
    }

    /** @return array{overview: list<int>, country: list<int>, city: list<int>, countryMax: int, max: int, circle?: list<float>, areas?: array<string, list<int>>} */
    private function bounds(): array
    {
        return File::json($this->path('bounds.json'));
    }

    public static function validPosition(float $lat, float $lng, int $zoom, ?MaddraxiversumFog $fog = null): bool
    {
        if (abs($lat) > 90 || abs($lng) > 180 || $zoom < 0) {
            return false;
        }
        if ($zoom <= 12) {
            return true;
        }

        return array_any(self::cases(), static fn (self $atlas): bool => (! $fog || $fog->allows($atlas->country()))
            && is_file($atlas->path('bounds.json'))
            && $atlas->contains($lat, $lng, $zoom));
    }

    private function contains(float $lat, float $lng, int $zoom): bool
    {
        $bounds = $this->bounds();
        if ($zoom > $bounds['max'] || abs($lat) > 85) {
            return false;
        }
        if (isset($bounds['circle'])) {
            [$north, $east, $radius] = $bounds['circle'];
            $a = sin(deg2rad($lat - $north) / 2) ** 2
                + cos(deg2rad($lat)) * cos(deg2rad($north)) * sin(deg2rad($lng - $east) / 2) ** 2;
            if ($a > sin($radius / (2 * 6371008.8)) ** 2) {
                return false;
            }
        }
        if ($zoom > $bounds['countryMax'] && isset($bounds['areas'])) {
            return array_any($bounds['areas'], fn (array $box): bool => $this->inBox($lat, $lng, $box));
        }

        return $this->inBox($lat, $lng, $bounds[$zoom <= $bounds['countryMax'] ? 'country' : 'city']);
    }

    /** @param list<int> $box */
    private function inBox(float $lat, float $lng, array $box): bool
    {
        [$level, $left, $top, $right, $bottom] = $box;
        $x = ($lng + 180) / 360 * (1 << $level);
        $y = (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * (1 << $level);

        return $x >= $left && $x <= $right && $y >= $top && $y <= $bottom;
    }

    // City footprints must fit one country. The island atlas has a neutral sea buffer.
    public function available(): bool
    {
        foreach (['manifest.json', 'overview.webp', 'catalog.json', 'bounds.json'] as $name) {
            if (! is_file($this->path($name))) {
                return false;
            }
        }
        $manifest = File::json($this->path('manifest.json'));
        $country = $this->country();
        $mask = MaddraxiversumFog::maskPath($country);
        if (! is_file($mask) || ($manifest['mask'] ?? null) !== hash_file('sha256', $mask)) {
            return false;
        }
        [$z, $x, $y, $endX, $endY] = $this->bounds()['overview'];
        $lat = rad2deg(atan(sinh(M_PI * (1 - ($y + $endY) / (1 << $z)))));
        $lng = ($x + $endX) * 180 / (1 << $z) - 180;

        $dimensions = getimagesize($this->path('overview.webp'));
        if ($this === self::Inseln) {
            // The drawing is assembled only from the signed-off Sveedi outlines and open water.
            $coasts = resource_path('maps/maddraxiversum/fog/coasts.json');

            return $dimensions && $dimensions[0] === ($endX - $x) * 256 && $dimensions[1] === ($endY - $y) * 256
                && is_file($coasts) && ($manifest['coasts'] ?? null) === hash_file('sha256', $coasts)
                && ($manifest['coverage'][13] ?? []) === [array_slice($this->bounds()['country'], 1)];
        }
        $fog = new MaddraxiversumFog([$country]);

        return $dimensions && $dimensions[0] === ($endX - $x) * 256 && $dimensions[1] === ($endY - $y) * 256
            && $fog->regionAt($lat, $lng) === $country
            && $fog->revealsLabel($lat, $lng, $z, ($endX - $x) * 256, ($endY - $y) * 256);
    }

    /** @return array<int, list<list<int>>> */
    public function coverage(): array
    {
        $coverage = File::json($this->path('manifest.json'))['coverage'];
        foreach ($coverage as $level => $boxes) {
            if (is_int($boxes[0])) {
                $coverage[$level] = [$boxes];
            }
        }

        return $coverage;
    }

    public function nativeZoom(int $z, int $x, int $y): ?int
    {
        $bounds = $this->bounds();
        if ($z <= $bounds['overview'][0] || $z > $bounds['max']) {
            return null;
        }
        [, $west, $north, $east, $south] = $bounds['overview'];
        $factor = 1 << ($z - $bounds['overview'][0]);
        if ($x < $west * $factor || $x >= $east * $factor || $y < $north * $factor || $y >= $south * $factor) {
            return null;
        }

        // Only inside the city can a gap between district sheets fall back
        // to the regional drawing. Millan has continuous native detail.
        $minimum = 13;
        if ($z > $bounds['countryMax']) {
            $inside = array_any($bounds['areas'] ?? [$bounds['city']], static function (array $box) use ($z, $x, $y): bool {
                [$level, $left, $top, $right, $bottom] = $box;
                $col = $x >> ($z - $level);
                $row = $y >> ($z - $level);

                return $col >= $left && $col < $right && $row >= $top && $row < $bottom;
            });
            if ($this === self::Millan || ! $inside) {
                $minimum = $bounds['countryMax'] + 1;
            }
        }

        $coverage = $this->coverage();
        krsort($coverage);
        foreach ($coverage as $level => $boxes) {
            if ($level > $z || $level < $minimum) {
                continue;
            }
            $col = $x >> ($z - $level);
            $row = $y >> ($z - $level);
            foreach ($boxes as [$left, $top, $right, $bottom]) {
                if ($col >= $left && $col < $right && $row >= $top && $row < $bottom) {
                    return $level;
                }
            }
        }

        return null;
    }
}
