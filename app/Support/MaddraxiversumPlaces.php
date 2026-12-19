<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

final readonly class MaddraxiversumPlaces
{
    // Schriftgröße und Durchmesser des Zeichens in CSS-Pixeln.
    private const array SIZES = [
        7 => [21, 34], 8 => [19, 28], 9 => [20, 32],
        10 => [22, 38], 11 => [24, 42], 12 => [25, 46],
    ];

    public function __construct(private MaddraxiversumFog $fog) {}

    /** @return list<array<string, mixed>> */
    public function catalog(bool $admin): array
    {
        $json = File::get(resource_path('maps/maddraxiversum/places.json'));
        $key = hash('sha256', $json.$this->fog->fingerprint().json_encode(self::SIZES).MaddraxiversumFog::LABEL_MARGIN);
        $places = Cache::remember('maddraxiversum.places.v1.'.$key, now()->addWeek(), function () use ($json): array {
            $places = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            foreach ($places as &$place) {
                $place['visibleWithFog'] = $this->fog->contains($place['lat'], $place['lon']);
                foreach (self::SIZES as $zoom => [$size, $diameter]) {
                    if ($zoom < $place['minZoom']) {
                        continue;
                    }
                    // Die Vorlage gibt die Namensbreite bei 20 px vor. Beide Seiten
                    // prüfen, damit bei Kollisionen ein sicherer Ausweichplatz bleibt.
                    $width = (int) ceil($place['width'] * $size / 20);
                    $height = (int) ceil($size * 1.25);
                    $gap = intdiv($diameter, 2) + 7;
                    $anchors = [[-$gap, intdiv($height, 2)], [$width + $gap, intdiv($height, 2)]];
                    if ($place['side'] === 'left') {
                        $anchors = array_reverse($anchors);
                    }
                    $visible = fn (array $anchor): bool => $this->fog->revealsLabel(
                        $place['lat'], $place['lon'], $zoom, $width, $height, ...$anchor,
                    );
                    $fogAnchors = array_values(array_filter($anchors, $visible));
                    if (count($fogAnchors) < 2) {
                        // Auf schmalen Inseln wie Saadina passt der Name mitunter nur über oder unter den Ort.
                        $vertical = [[intdiv($width, 2), $height + $gap], [intdiv($width, 2), -$gap]];
                        $fogAnchors = array_merge($fogAnchors, array_filter($vertical, $visible));
                    }
                    $place['layouts'][$zoom] = compact('size', 'diameter', 'width', 'height', 'anchors', 'fogAnchors');
                }
                unset($place['width'], $place['side']);
            }

            return $places;
        });

        return $admin ? $places : array_values(array_filter($places, static fn (array $place): bool => $place['visibleWithFog']));
    }
}
