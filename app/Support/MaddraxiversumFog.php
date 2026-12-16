<?php

declare(strict_types=1);

namespace App\Support;

use GdImage;

final readonly class MaddraxiversumFog
{
    /** @var array<string, list<array{float, float}>> Umrisse in Längen- und Breitengraden mit schmalem Küstensaum. */
    private array $regions;

    public function __construct()
    {
        $this->regions = [
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/ittalya.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/suizza.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/doyzland.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/fraace.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/beljeq.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/britana.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/aermelkanal.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/ostsee.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/nordsee.json')), true, flags: JSON_THROW_ON_ERROR),
            ...json_decode(file_get_contents(resource_path('maps/maddraxiversum/atlantik.json')), true, flags: JSON_THROW_ON_ERROR),
        ];
    }

    public function contains(float $lat, float $lon): bool
    {
        foreach ($this->regions as $polygon) {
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
        // Vierfache Auflösung für geglättete Kanten, auch bei der Weltansicht.
        $size = imagesx($tile) * 4;
        $world = $size * (2 ** $zoom);
        $mask = imagecreatetruecolor($size, $size);
        imagealphablending($mask, false);
        $transparent = imagecolorallocatealpha($mask, 0, 0, 0, 127);

        foreach ($this->regions as $polygon) {
            $points = [];
            foreach ($polygon as [$lon, $lat]) {
                // Dieselbe Web-Mercator-Projektion und XYZ-Adressierung wie in Leaflet.
                $points[] = (int) round($world * ($lon + 180) / 360) - $x * $size;
                $points[] = (int) round($world * (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2) - $y * $size;
            }
            imagefilledpolygon($mask, $points, $transparent);
        }

        imagealphablending($tile, true);
        imagecopyresampled($tile, $mask, 0, 0, 0, 0, imagesx($tile), imagesy($tile), $size, $size);
    }
}
