<?php

declare(strict_types=1);

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\File;

final readonly class MaddraxiversumFog
{
    public const int LABEL_MARGIN = 5;

    private const array REGION_NAMES = [
        'ittalya', 'suizza', 'doyzland', 'fraace', 'beljeq',
        'britana', 'aermelkanal', 'ostsee', 'nordsee', 'atlantik',
    ];

    /** @var list<string> */
    private array $sources;

    /** @var array<string, list<array{float, float}>> */
    private array $regions;

    /** @return list<string> */
    private function sources(): array
    {
        return $this->sources ??= array_map(
            static fn (string $name): string => File::get(resource_path("maps/maddraxiversum/{$name}.json")),
            self::REGION_NAMES,
        );
    }

    public function fingerprint(): string
    {
        return hash('sha256', implode("\0", $this->sources()));
    }

    /** @return array<string, list<array{float, float}>> */
    private function regions(): array
    {
        // Erst bei Bedarf genau die Daten dekodieren, aus denen der Cache-Schlüssel stammt.
        return $this->regions ??= array_merge(...array_map(
            static fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR),
            $this->sources(),
        ));
    }

    public function contains(float $lat, float $lon): bool
    {
        foreach ($this->regions() as $polygon) {
            // Ein Strahl nach Osten schneidet den Umriss im Inneren ungerade oft.
            $inside = false;
            [$x1, $y1] = array_last($polygon);
            foreach ($polygon as [$x2, $y2]) {
                if (($y1 > $lat) !== ($y2 > $lat) && $lon < $x1 + ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1)) {
                    $inside = ! $inside;
                }
                [$x1, $y1] = [$x2, $y2];
            }
            if ($inside) {
                return true;
            }
        }

        return false;
    }

    public function apply(GdImage $tile, int $zoom, int $x, int $y): void
    {
        $size = imagesx($tile);
        $this->applyAt($tile, $size * (2 ** $zoom), $x * $size, $y * $size);
    }

    public function revealsLabel(float $lat, float $lon, int $zoom, int $width, int $height): bool
    {
        if (! $this->contains($lat, $lon)) {
            return false;
        }

        // Gleiche Pixelrundung und gleicher Anker wie beim Leaflet-Icon.
        $world = 256 << $zoom;
        $left = (int) round($world * ($lon + 180) / 360) - intdiv($width, 2) - self::LABEL_MARGIN;
        $top = (int) round($world * (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2) - intdiv($height, 2) - self::LABEL_MARGIN;
        $width += 2 * self::LABEL_MARGIN;
        $height += 2 * self::LABEL_MARGIN;
        $area = imagecreatetruecolor($width, $height);
        imagealphablending($area, false);
        imagefill($area, 0, 0, imagecolorallocatealpha($area, 0, 0, 0, 127));
        $this->applyAt($area, $world, $left, $top);

        // Auch schmale Lücken oder teilweise verdeckte Küstenpixel zählen als Nebel.
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ((imagecolorat($area, $x, $y) >> 24) !== 127) {
                    return false;
                }
            }
        }

        return true;
    }

    private function applyAt(GdImage $tile, int $world, int $left, int $top): void
    {
        // Auch kachelübergreifende Ausschnitte verwenden dieselbe vierfache Auflösung.
        $width = imagesx($tile) * 4;
        $height = imagesy($tile) * 4;
        $world *= 4;
        $mask = imagecreatetruecolor($width, $height);
        imagealphablending($mask, false);
        $transparent = imagecolorallocatealpha($mask, 0, 0, 0, 127);

        foreach ($this->regions() as $polygon) {
            $points = [];
            foreach ($polygon as [$lon, $lat]) {
                // Dieselbe Web-Mercator-Projektion und XYZ-Adressierung wie in Leaflet.
                $points[] = (int) round($world * ($lon + 180) / 360) - $left * 4;
                $points[] = (int) round($world * (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2) - $top * 4;
            }
            imagefilledpolygon($mask, $points, $transparent);
        }

        imagealphablending($tile, true);
        imagecopyresampled($tile, $mask, 0, 0, 0, 0, imagesx($tile), imagesy($tile), $width, $height);
    }
}
