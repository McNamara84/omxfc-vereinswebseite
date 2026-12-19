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
        $places = Cache::remember('maddraxiversum.places.v3.'.$key, now()->addWeek(), function () use ($json): array {
            $places = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            foreach ($places as &$place) {
                $place['visibleWithFog'] = $this->fog->contains($place['lat'], $place['lon']);
                foreach (self::SIZES as $zoom => [$size, $diameter]) {
                    if ($zoom < $place['minZoom']) {
                        continue;
                    }
                    // Die Vorlage gibt die Namensbreite bei 20 px vor.
                    $width = (int) ceil($place['width'] * $size / 20);
                    $height = (int) ceil($size * 1.25);
                    $gap = intdiv($diameter, 2) + 7;
                    $anchors = [[-$gap, intdiv($height, 2)], [$width + $gap, intdiv($height, 2)]];
                    if ($place['side'] === 'left') {
                        $anchors = array_reverse($anchors);
                    }
                    // Auf schmalen Karten passen längere Namen wie „Schutzraum Russin“
                    // auch bei freier Sicht oft nur über oder unter den Marker.
                    $anchors[] = [intdiv($width, 2), $height + $gap];
                    $anchors[] = [intdiv($width, 2), -$gap];
                    // Eng benachbarte Zeichen weichen nur auf ihrer ersten Zoomstufe aus.
                    $offset = $zoom === $place['minZoom'] ? ($place['offset'] ?? null) : null;
                    [$dx, $dy] = $offset ?? [0, 0];
                    $visible = fn (array $anchor): bool => $this->fog->revealsLabel(
                        $place['lat'], $place['lon'], $zoom, $width, $height, $anchor[0] - $dx, $anchor[1] - $dy,
                    );
                    $fogAnchors = array_values(array_filter($anchors, $visible));
                    $place['layouts'][$zoom] = compact('size', 'diameter', 'width', 'height', 'anchors', 'fogAnchors');
                    if ($offset !== null) {
                        $place['layouts'][$zoom]['offset'] = $offset;
                    }
                }
                unset($place['width'], $place['side'], $place['offset']);
            }

            return $places;
        });

        return $admin ? $places : array_values(array_filter($places, static fn (array $place): bool => $place['visibleWithFog']));
    }
}
