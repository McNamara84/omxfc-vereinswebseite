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

    public function country(): string
    {
        return match ($this) {
            self::Millan => 'ittalya',
            self::Zueri => 'suizza',
            self::Coellen => 'doyzland',
            self::Bryssels => 'beljeq',
            self::Landan => 'britana',
            self::Parii => 'fraace',
        };
    }

    public function path(string $file): string
    {
        return resource_path('maps/maddraxiversum/'.$this->value.'/'.$file);
    }

    /** @return array{overview: list<int>, country: list<int>, city: list<int>, countryMax: int, max: int, circle?: list<float>} */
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
        [$level, $left, $top, $right, $bottom] = $bounds[$zoom <= $bounds['countryMax'] ? 'country' : 'city'];
        $x = ($lng + 180) / 360 * (1 << $level);
        $y = (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * (1 << $level);

        return $x >= $left && $x <= $right && $y >= $top && $y <= $bottom;
    }

    // Only serve an atlas whose entire footprint, including the drag buffer, lies in its own country.
    public function available(): bool
    {
        foreach (['manifest.json', 'overview.webp', 'catalog.json', 'bounds.json'] as $name) {
            if (! is_file($this->path($name))) {
                return false;
            }
        }
        $manifest = File::json($this->path('manifest.json'));
        $country = $this->country();
        if (($manifest['mask'] ?? null) !== hash_file('sha256', resource_path("maps/maddraxiversum/{$country}.json"))) {
            return false;
        }
        [$z, $x, $y, $endX, $endY] = $this->bounds()['overview'];
        $lat = rad2deg(atan(sinh(M_PI * (1 - ($y + $endY) / (1 << $z)))));
        $lng = ($x + $endX) * 180 / (1 << $z) - 180;

        $dimensions = getimagesize($this->path('overview.webp'));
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
            [$level, $left, $top, $right, $bottom] = $bounds['city'];
            $col = $x >> ($z - $level);
            $row = $y >> ($z - $level);
            if ($this === self::Millan || $col < $left || $col >= $right || $row < $top || $row >= $bottom) {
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
