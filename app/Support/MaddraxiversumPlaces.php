<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * @phpstan-type Place array{
 *     name: string, region: string, lat: float, lon: float, minZoom: int, side: string, width: int,
 *     compact?: bool, wrapAfter?: int, offset?: array{int, int}, offsetZoom?: int,
 *     offsets?: array<int, array{int, int}>, labelAnchors?: array<int, list<array{int, int}>>,
 *     layouts?: array<int, array<string, mixed>>, ...
 * }
 */
final readonly class MaddraxiversumPlaces
{
    // Schriftgröße und Durchmesser des Zeichens in CSS-Pixeln.
    private const array SIZES = [
        6 => [18, 30], 7 => [21, 34], 8 => [19, 28], 9 => [20, 32],
        10 => [22, 38], 11 => [24, 42], 12 => [25, 46],
    ];

    // In Manhattan liegen die Zeichen am Zoo und am Museum nur rund 51 px auseinander.
    private const array COMPACT_SIZES = [
        7 => [18, 28], 8 => [18, 28], 9 => [19, 30],
        10 => [19, 30], 11 => [20, 32], 12 => [21, 34],
    ];

    // Ohne Maryland passen Namen erst ab Z10 in den schmalen Distrikt. Am Tidal Basin
    // liegen Waashton und die Maarina auf Z12 nur 38 px auseinander.
    private const array CITY_PLAN_SIZES = [
        5 => [15, 22], 6 => [18, 24], 7 => [18, 24], 8 => [18, 26], 9 => [18, 28],
        10 => [15, 30], 11 => [16, 32], 12 => [16, 30],
    ];

    private array $cityRegions;

    private array $layouts;

    /** @var list<Place> */
    private array $places;

    public function __construct(private MaddraxiversumFog $fog) {}

    public function revealsCity(string $name, float $lat, float $lon): bool
    {
        $region = $this->fog->regionAt($lat, $lon);
        if ($region === null) {
            return false;
        }
        if (! isset($this->cityRegions)) {
            $regions = array_fill_keys(['Dreizehn Inseln', 'Königinneninsel', 'Lou’fer-Rin’go', 'Eluu-Insel'], 'sveedi');
            foreach ($this->places() as $place) {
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
    private function layouts(): array
    {
        return $this->layouts ??= $this->remember('places', fn (): array => array_map($this->layout(...), $this->places()));
    }

    /**
     * Der Schlüssel enthält alles, wovon Sichtbarkeit und Namenspositionen abhängen.
     *
     * @param  Closure(): list<array<string, mixed>>  $compute
     * @return list<array<string, mixed>>
     */
    private function remember(string $name, Closure $compute): array
    {
        $json = File::get(resource_path('maps/maddraxiversum/places.json'));
        $sizeKey = json_encode([self::SIZES, self::COMPACT_SIZES, self::CITY_PLAN_SIZES], JSON_THROW_ON_ERROR);
        $key = hash('sha256', $json.$this->fog->fingerprint().$sizeKey.MaddraxiversumFog::LABEL_MARGIN);

        return Cache::remember("maddraxiversum.{$name}.v8.{$key}", now()->addWeek(), $compute);
    }

    /** @return list<Place> */
    private function places(): array
    {
        return $this->places ??= json_decode(File::get(resource_path('maps/maddraxiversum/places.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Sichtbarkeit und mögliche Namenspositionen. Für alle Orte zusammen dauert das Sekunden.
     *
     * @param  Place  $place
     * @return array<string, mixed>
     */
    private function layout(array $place): array
    {
        $region = $this->fog->regionAt($place['lat'], $place['lon']);
        $place['visibleWithFog'] = $this->fog->allows($place['region']) && $region !== null;
        $preview = isset($place['previewFor']) && $region === 'sea';
        unset($place['region']);
        $sizes = match (true) {
            (isset($place['cityPlan']) || isset($place['mapTopic'])) && ! isset($place['planRequires']) => self::CITY_PLAN_SIZES,
            $place['compact'] ?? false => self::COMPACT_SIZES,
            default => self::SIZES,
        };
        foreach ($sizes as $zoom => [$size, $diameter]) {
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
            // In dicht belegten Ausschnitten zuerst die abgestimmten Positionen prüfen.
            if (isset($place['labelAnchors'][$zoom])) {
                $anchors = array_values(array_unique(array_merge($place['labelAnchors'][$zoom], $anchors), SORT_REGULAR));
            }
            // Über einem Geländedetail wie der Eiskuppel wächst der Abstand mit dem Maßstab.
            $offset = $place['offsets'][$zoom] ?? (
                $zoom === ($place['offsetZoom'] ?? $place['minZoom']) ? ($place['offset'] ?? null) : null
            );
            [$dx, $dy] = $offset ?? [0, 0];
            /** @param array{int, int} $anchor */
            $visible = fn (array $anchor): bool => ($place['visibleWithFog'] || $preview) && $this->fog->revealsLabel(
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
        unset($place['width'], $place['side'], $place['offset'], $place['offsetZoom'], $place['offsets'], $place['wrapAfter'], $place['labelAnchors']);

        return $place;
    }

    /**
     * Nur das öffentliche Inselzeichen ausliefern, niemals das gesperrte Ortsblatt.
     *
     * @param  list<string>  $countries
     * @return list<array<string, mixed>>
     */
    public function previews(array $countries): array
    {
        if (! $countries) {
            return [];
        }

        // Eigener Eintrag, damit die Seite nicht auf die Namenspositionen aller Orte wartet.
        $markers = $this->remember('place-previews', function (): array {
            $markers = [];
            foreach ($this->places() as $place) {
                if (isset($place['previewFor']) && $this->fog->regionAt($place['lat'], $place['lon']) === 'sea') {
                    $markers[] = array_intersect_key($this->layout($place), array_flip([
                        'name', 'type', 'lat', 'lon', 'minZoom', 'compact', 'layouts', 'previewFor',
                    ]));
                }
            }

            return $markers;
        });

        return array_values(array_filter($markers, static fn (array $marker): bool => in_array($marker['previewFor'], $countries, true)));
    }

    /**
     * Die Ortspläne stehen fertig in der Seite und brauchen keine Namenspositionen.
     *
     * @return list<array<string, mixed>>
     */
    public function plans(bool $admin): array
    {
        $plans = [];
        foreach ($this->places() as $place) {
            if (isset($place['plan'])
                && ($admin || ($this->fog->allows($place['region']) && $this->fog->regionAt($place['lat'], $place['lon']) !== null))) {
                $plans[] = array_intersect_key($place, ['name' => true, 'source' => true, 'plan' => true]);
            }
        }

        return $plans;
    }

    /** @return list<array<string, mixed>> */
    public function catalog(bool $admin): array
    {
        $places = $this->layouts();
        $visible = $admin ? $places : array_values(array_filter($places, static fn (array $place): bool => $place['visibleWithFog']));
        $names = array_column($visible, 'name');
        foreach ($visible as &$place) {
            // Die Bucht bleibt frei. Erst das zugehörige Land schaltet den Atlas frei.
            if (is_string($place['planRequires'] ?? null)) {
                if (! $admin && ! $this->fog->allows($place['planRequires'])) {
                    unset($place['cityPlan'], $place['planAtlas'], $place['planTitle'], $place['mapTopic']);
                }
                unset($place['planRequires']);
            }
            $text = $place['fogText'] ?? null;
            unset($place['fogText'], $place['previewFor']);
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
