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

    private array $cityRegions;

    public function __construct(private MaddraxiversumFog $fog) {}

    public function revealsCity(string $name, float $lat, float $lon): bool
    {
        $region = $this->fog->regionAt($lat, $lon);
        if ($region === null) {
            return false;
        }
        if (! isset($this->cityRegions)) {
            $regions = ['Dreizehn Inseln' => 'sveedi'];
            $json = File::get(resource_path('maps/maddraxiversum/places.json'));
            foreach (json_decode($json, true, flags: JSON_THROW_ON_ERROR) as $place) {
                foreach ([$place['name'], ...($place['aliases'] ?? [])] as $alias) {
                    $regions[$alias] = $place['region'];
                }
            }
            $this->cityRegions = $regions;
        }
        // Eine Koordinate auf See ist keine Freigabe für Städte an der Oberfläche.
        $required = $this->cityRegions[$name] ?? ($region === 'sea' ? 'world' : $region);

        return $this->fog->allows($required);
    }

    /** @return list<array<string, mixed>> */
    public function catalog(bool $admin): array
    {
        $json = File::get(resource_path('maps/maddraxiversum/places.json'));
        $key = hash('sha256', $json.$this->fog->fingerprint().json_encode(self::SIZES).MaddraxiversumFog::LABEL_MARGIN);
        $places = Cache::remember('maddraxiversum.places.v6.'.$key, now()->addWeek(), function () use ($json): array {
            $places = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            foreach ($places as &$place) {
                $place['visibleWithFog'] = $this->fog->allows($place['region']) && $this->fog->contains($place['lat'], $place['lon']);
                unset($place['region']);
                foreach (self::SIZES as $zoom => [$size, $diameter]) {
                    if ($zoom < $place['minZoom']) {
                        continue;
                    }
                    // Die Vorlage gibt die Namensbreite bei 20 px vor.
                    $width = (int) ceil($place['width'] * $size / 20);
                    $lines = isset($place['wrapAfter']) ? 2 : 1;
                    $height = (int) ceil($size * 1.25 * $lines);
                    $gap = intdiv($diameter, 2) + 7;
                    $anchors = [[-$gap, intdiv($height, 2)], [$width + $gap, intdiv($height, 2)]];
                    if ($place['side'] === 'left') {
                        $anchors = array_reverse($anchors);
                    }
                    // Auf schmalen Karten passen längere Namen wie „Schutzraum Russin“
                    // auch bei freier Sicht oft nur über oder unter den Marker.
                    $anchors[] = [intdiv($width, 2), $height + $gap];
                    $anchors[] = [intdiv($width, 2), -$gap];
                    // Über einem Geländedetail wie der Eiskuppel wächst der Abstand mit dem Maßstab.
                    $offset = $place['offsets'][$zoom] ?? (
                        $zoom === ($place['offsetZoom'] ?? $place['minZoom']) ? ($place['offset'] ?? null) : null
                    );
                    [$dx, $dy] = $offset ?? [0, 0];
                    $visible = fn (array $anchor): bool => $place['visibleWithFog'] && $this->fog->revealsLabel(
                        $place['lat'], $place['lon'], $zoom, $width, $height, $anchor[0] - $dx, $anchor[1] - $dy,
                    );
                    $fogAnchors = array_values(array_filter($anchors, $visible));
                    // An schmalen Küsten wie bei Holyhead passt der Name teils nur schräg neben das Zeichen.
                    if (! $fogAnchors) {
                        $inset = MaddraxiversumFog::LABEL_MARGIN;
                        $corners = [[-$gap, -$inset], [$width + $gap, -$inset], [-$gap, $height + $inset], [$width + $gap, $height + $inset]];
                        $fogAnchors = array_values(array_filter($corners, $visible));
                    }
                    $place['layouts'][$zoom] = compact('size', 'diameter', 'width', 'height', 'anchors', 'fogAnchors');
                    if (isset($place['wrapAfter'])) {
                        $place['layouts'][$zoom]['wrapAfter'] = $place['wrapAfter'];
                    }
                    if ($offset !== null) {
                        $place['layouts'][$zoom]['offset'] = $offset;
                    }
                }
                unset($place['width'], $place['side'], $place['offset'], $place['offsetZoom'], $place['offsets'], $place['wrapAfter']);
            }

            return $places;
        });

        $visible = $admin ? $places : array_values(array_filter($places, static fn (array $place): bool => $place['visibleWithFog']));
        $names = array_column($visible, 'name');
        foreach ($visible as &$place) {
            $text = $place['fogText'] ?? null;
            unset($place['fogText']);
            if ($text && ! $this->fog->allows($text['requires'])) {
                unset($text['requires']);
                if ($admin) {
                    // Nur die umschaltbare Weltkarte braucht beide Texte.
                    $place['fogText'] = $text;
                } else {
                    $place = array_replace($place, $text);
                }
            }
            if (! $admin && isset($place['nearby'])) {
                $place['nearby'] = array_values(array_intersect($place['nearby'], $names));
            }
        }

        return $visible;
    }
}
