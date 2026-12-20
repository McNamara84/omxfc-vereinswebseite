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

    /** @var array<int, array<string, list<array{float, float, float, float}>>> */
    private array $edges;

    /** @var array<int, array<string, list<array{float, float, float, float}>>> */
    private array $projectedEdges;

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
        return $this->containingRegion($lat, $lon) !== null;
    }

    /**
     * Ein horizontaler Strahl trifft nur Kanten im selben Breitenstreifen.
     * Beide Endstreifen einschließen, auch bei ganzzahligen und negativen Breiten.
     *
     * @return array<int, array<string, list<array{float, float, float, float}>>>
     */
    private function indexEdges(bool $projected): array
    {
        $bands = [];
        foreach ($this->regions() as $name => $polygon) {
            [$x1, $y1] = array_last($polygon);
            if ($projected) {
                $y1 = self::mercator($y1);
            }
            foreach ($polygon as [$x2, $y2]) {
                if ($projected) {
                    $y2 = self::mercator($y2);
                }
                $edge = [$x1, $y1, $x2, $y2];
                $last = (int) floor(max($y1, $y2));
                for ($band = (int) floor(min($y1, $y2)); $band <= $last; $band++) {
                    $bands[$band][$name][] = $edge;
                }
                $x1 = $x2;
                $y1 = $y2;
            }
        }

        return $bands;
    }

    private function containingRegion(float $lat, float $lon, bool $projected = false): ?string
    {
        $bands = $projected
            ? $this->projectedEdges
            : ($this->edges ??= $this->indexEdges(false));
        foreach ($bands[(int) floor($lat)] ?? [] as $name => $edges) {
            // Ein Strahl nach Osten schneidet den Umriss im Inneren ungerade oft.
            $inside = false;
            foreach ($edges as [$x1, $y1, $x2, $y2]) {
                if (($y1 > $lat) !== ($y2 > $lat) && $lon < $x1 + ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1)) {
                    $inside = ! $inside;
                }
            }
            if ($inside) {
                return $name;
            }
        }

        return null;
    }

    private static function mercator(float $lat): float
    {
        return rad2deg(asinh(tan(deg2rad($lat))));
    }

    private static function latitude(float $y): float
    {
        return rad2deg(atan(sinh(deg2rad($y))));
    }

    /**
     * Geraden werden wie in Leaflet in Web Mercator gezeichnet. Auch zwischen
     * zwei sichtbaren Punkten können mehrere verdeckte Abschnitte liegen.
     *
     * @param  list<array{float, float}>  $path  [Breite, Länge]
     * @return list<list<array{float, float}>>
     */
    public function visiblePaths(array $path): array
    {
        $this->projectedEdges ??= $this->indexEdges(true);

        $parts = [];
        $part = [];
        for ($i = 1; $i < count($path); $i++) {
            [$lat, $x] = $path[$i - 1];
            $y = self::mercator($lat);
            $dx = $path[$i][1] - $x;
            // An der Datumsgrenze führt der kurze Weg durch Sibirien (MX 73).
            // Die andere Richtung würde einen falschen Abschnitt im Atlantik freigeben.
            $dx -= 360 * round($dx / 360);
            $dy = self::mercator($path[$i][0]) - $y;
            $start = 0.0;
            foreach ($this->crossings($x, $y, $dx, $dy) as $end) {
                if ($end - $start < 1e-10) {
                    continue;
                }
                $mid = ($start + $end) / 2;
                if ($this->containingRegion($y + $dy * $mid, $x + $dx * $mid, true) !== null) {
                    if ($part === []) {
                        $part[] = $start === 0.0 ? $path[$i - 1] : [self::latitude($y + $dy * $start), $x + $dx * $start];
                    }
                } elseif ($part !== []) {
                    if ($start !== 0.0) {
                        $part[] = [self::latitude($y + $dy * $start), $x + $dx * $start];
                    }
                    $parts[] = $part;
                    $part = [];
                }
                $start = $end;
            }
            if ($part !== []) {
                $part[] = $path[$i];
            }
        }
        if ($part !== []) {
            $parts[] = $part;
        }

        return $parts;
    }

    /** @return list<float> Aufsteigende Schnittparameter der Strecke mit den Polygonkanten. */
    private function crossings(float $x, float $y, float $dx, float $dy): array
    {
        $cuts = [1.0];
        $first = (int) floor(min($y, $y + $dy));
        $last = (int) floor(max($y, $y + $dy));
        for ($band = $first; $band <= $last; $band++) {
            foreach ($this->projectedEdges[$band] ?? [] as $edges) {
                foreach ($edges as [$a, $b, $c, $d]) {
                    // Lange Kanten nur im ersten gemeinsamen Streifen schneiden.
                    if ($band !== $first && min($b, $d) < $band) {
                        continue;
                    }
                    $u = $c - $a;
                    $v = $d - $b;
                    $cross = $dx * $v - $dy * $u;
                    if ($cross !== 0.0) {
                        $t = (($a - $x) * $v - ($b - $y) * $u) / $cross;
                        $s = (($a - $x) * $dy - ($b - $y) * $dx) / $cross;
                        if ($t > 0 && $t < 1 && $s >= 0 && $s <= 1) {
                            $cuts[] = $t;
                        }
                    }
                }
            }
        }
        sort($cuts);

        return $cuts;
    }

    public function apply(GdImage $tile, int $zoom, int $x, int $y): void
    {
        $size = imagesx($tile);
        $this->applyAt($tile, $size * (2 ** $zoom), $x * $size, $y * $size, $this->regions());
    }

    public function revealsLabel(float $lat, float $lon, int $zoom, int $width, int $height, ?int $anchorX = null, ?int $anchorY = null): bool
    {
        $region = $this->containingRegion($lat, $lon);
        if ($region === null) {
            return false;
        }

        // Gleiche Pixelrundung und gleicher Anker wie beim Leaflet-Icon.
        $world = 256 << $zoom;
        $left = (int) round($world * ($lon + 180) / 360) - ($anchorX ?? intdiv($width, 2)) - self::LABEL_MARGIN;
        $top = (int) round($world * (1 - asinh(tan(deg2rad($lat))) / M_PI) / 2) - ($anchorY ?? intdiv($height, 2)) - self::LABEL_MARGIN;
        $width += 2 * self::LABEL_MARGIN;
        $height += 2 * self::LABEL_MARGIN;

        // Liegt das ganze Rechteck mit seinem Anker im Inneren, brauchen wir
        // für diese Textposition keine eigene vierfach aufgelöste Bildmaske.
        if ($this->clearOfBoundary($region, $lat, $lon, $world, $left, $top, $width, $height)) {
            return true;
        }

        // Auch benachbarte Regionen können Teile des Rechtecks freigeben.
        return $this->areaVisible($world, $left, $top, $width, $height);
    }

    private function clearOfBoundary(string $region, float $lat, float $lon, int $world, int $left, int $top, int $width, int $height): bool
    {
        // Ein zusätzlicher Pixel fängt die Rundung beim Rastern ab. Mercator
        // erhält die Reihenfolge beider Achsen. Jede Kante bleibt daher auch
        // nach der Projektion zwischen den Extremwerten ihrer Endpunkte.
        $west = min($lon, ($left - 1) * 360 / $world - 180);
        $east = max($lon, ($left + $width + 1) * 360 / $world - 180);
        $north = max($lat, self::latitude(180 - ($top - 1) * 360 / $world));
        $south = min($lat, self::latitude(180 - ($top + $height + 1) * 360 / $world));

        for ($band = (int) floor($south); $band <= $north; $band++) {
            foreach ($this->edges[$band][$region] ?? [] as [$x1, $y1, $x2, $y2]) {
                if (($y1 >= $south || $y2 >= $south) && ($y1 <= $north || $y2 <= $north)
                    && ($x1 >= $west || $x2 >= $west) && ($x1 <= $east || $x2 <= $east)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function areaVisible(int $world, int $left, int $top, int $width, int $height): bool
    {
        $north = (int) floor(self::latitude(180 - ($top - 1) * 360 / $world));
        $south = (int) floor(self::latitude(180 - ($top + $height + 1) * 360 / $world));
        $regions = $this->regions();
        if ($north === $south) {
            // Die Endpunkte aller Kanten im Streifen bleiben in Polygonreihenfolge.
            // Übersprungene Ketten liegen ganz ober- oder unterhalb der Maske.
            $regions = [];
            foreach ($this->edges[$south] ?? [] as $name => $edges) {
                foreach ($edges as [$x1, $y1, $x2, $y2]) {
                    $regions[$name][] = [$x1, $y1];
                    $regions[$name][] = [$x2, $y2];
                }
            }
        }

        $area = imagecreatetruecolor($width, $height);
        imagealphablending($area, false);
        imagefill($area, 0, 0, imagecolorallocatealpha($area, 0, 0, 0, 127));
        $this->applyAt($area, $world, $left, $top, $regions);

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

    private function applyAt(GdImage $tile, int $world, int $left, int $top, array $regions): void
    {
        // Auch kachelübergreifende Ausschnitte verwenden dieselbe vierfache Auflösung.
        $width = imagesx($tile) * 4;
        $height = imagesy($tile) * 4;
        $world *= 4;
        $mask = imagecreatetruecolor($width, $height);
        imagealphablending($mask, false);
        $transparent = imagecolorallocatealpha($mask, 0, 0, 0, 127);

        foreach ($regions as $polygon) {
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
