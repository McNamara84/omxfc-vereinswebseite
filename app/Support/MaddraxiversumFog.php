<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\MaddraxiversumAccess;
use GdImage;

final readonly class MaddraxiversumFog
{
    public const int LABEL_MARGIN = 5;

    // GD verwendet bei Truecolor-Masken 7 Bit für den Alphawert. 127 ist durchsichtig.
    private const int TRANSPARENT = 0x7F000000;

    private const array SEAS = ['aermelkanal', 'ostsee', 'nordsee', 'atlantik', 'nordmeer', 'pazifa', 'midaa', 'randmeere'];

    /** @var list<string> */
    private array $countries;

    /** @param list<string> $countries */
    public function __construct(
        array $countries = [],
        private MaddraxiversumCoasts $coasts = new MaddraxiversumCoasts,
        private MaddraxiversumGeometry $geometry = new MaddraxiversumGeometry,
    ) {
        $this->countries = array_values(array_intersect(array_keys(MaddraxiversumAccess::COUNTRIES), $countries));
        $this->sources = ['ittalya', ...$this->countries, 'kratersee', ...self::SEAS];
    }

    public function allows(string $region): bool
    {
        return in_array($region, ['ittalya', 'sea', ...$this->countries], true);
    }

    /** @var list<string> */
    private array $sources;

    /** @var array<string, list<array{float, float}>> */
    private array $regions;

    /** @var array<string, array{float, float, float, float}> */
    private array $bounds;

    /** @var array<int, array<string, list<float>>> */
    private array $edges;

    /** @var array<int, array<string, list<float>>> */
    private array $projectedEdges;

    public static function maskPath(string $region): string
    {
        $separateMask = isset(MaddraxiversumAccess::COUNTRIES[$region])
            && ! in_array($region, ['suizza', 'doyzland', 'beljeq', 'fraace', 'britana'], true);
        $prefix = $separateMask ? 'fog/' : '';

        return resource_path("maps/maddraxiversum/{$prefix}{$region}.json");
    }

    public function fingerprint(): string
    {
        $hashes = array_map($this->geometry->fingerprint(...), $this->sources);

        return hash('sha256', implode(',', $this->countries).$this->coasts->fingerprint().implode('', $hashes));
    }

    private static function prefix(string $region): string
    {
        return in_array($region, self::SEAS, true) ? 'sea.'.$region.'.' : $region.'.';
    }

    /** @return array<string, list<array{float, float}>> */
    private function regionsInView(int $world, int $left, int $top, int $width, int $height): array
    {
        if (! isset($this->regions)) {
            $regions = $bounds = [];
            // Bei Überlappungen hat ein freigeschaltetes Land Vorrang vor den Meeresflächen.
            foreach ($this->sources as $region) {
                $prefix = self::prefix($region);
                foreach ($this->geometry->polygons($region) as $name => $polygon) {
                    if ($polygon === []) {
                        continue;
                    }
                    $regions[$prefix.$name] = $polygon;
                    $xs = array_column($polygon, 0);
                    $ys = array_column($polygon, 1);
                    $bounds[$prefix.$name] = [min($xs), min($ys), max($xs), max($ys)];
                }
            }
            $this->regions = $regions;
            $this->bounds = $bounds;
        }

        // Mercator erhält die Reihenfolge beider Achsen. Vor der Projektion
        // ganze Umrisse verwerfen, aber einen Pixel für die Randglättung lassen.
        $west = ($left - 1) * 360 / $world - 180;
        $east = ($left + $width + 1) * 360 / $world - 180;
        $north = self::latitude(180 - ($top - 1) * 360 / $world);
        $south = self::latitude(180 - ($top + $height + 1) * 360 / $world);
        $visible = [];
        foreach ($this->bounds as $name => [$x1, $y1, $x2, $y2]) {
            if ($x1 <= $east && $x2 >= $west && $y1 <= $north && $y2 >= $south) {
                $visible[$name] = $this->regions[$name];
            }
        }

        return $visible;
    }

    public function regionAt(float $lat, float $lon): ?string
    {
        $region = $this->containingRegion($lat, $lon);

        if ($region === null) {
            return null;
        }

        // Der Kratersee hat sein eigenes Ufer. Wie freigeschaltetes Land
        // überzeichnet es die alte Pazifikküste, gehört aber zum freien Wasser.
        return str_starts_with($region, 'kratersee.') ? 'sea' : explode('.', $region, 2)[0];
    }

    public function contains(float $lat, float $lon): bool
    {
        return $this->containingRegion($lat, $lon) !== null;
    }

    /** @return array<int, array<string, list<float>>> */
    private function indexEdges(bool $projected): array
    {
        $bands = [];
        foreach ($this->sources as $region) {
            $prefix = self::prefix($region);
            foreach ($this->geometry->bands($region, $projected) as $band => $rings) {
                foreach ($rings as $name => $edges) {
                    $bands[$band][$prefix.$name] = $edges;
                }
            }
        }

        return $bands;
    }

    private function containingRegion(float $lat, float $lon, bool $projected = false): ?string
    {
        // Der Strahltest schließt den linken Polygonrand ein und den rechten aus.
        if ($lon === 180.0) {
            $lon = -180.0;
        }
        $bands = $projected
            ? $this->projectedEdges
            : ($this->edges ??= $this->indexEdges(false));
        foreach ($bands[(int) floor($lat)] ?? [] as $name => $edges) {
            if ($this->geometry->contains($name, $edges, $lat, $lon, $projected)) {
                if (str_starts_with($name, 'sea.') && $this->coasts->onLand($projected ? self::latitude($lat) : $lat, $lon)) {
                    return null;
                }

                return $name;
            }
        }

        return null;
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
            $y = MaddraxiversumGeometry::mercator($lat);
            $dx = $path[$i][1] - $x;
            // An der Datumsgrenze führt der kurze Weg durch Sibirien (MX 73).
            // Die andere Richtung würde einen falschen Abschnitt im Atlantik freigeben.
            $dx -= 360 * round($dx / 360);
            $dy = MaddraxiversumGeometry::mercator($path[$i][0]) - $y;
            $start = 0.0;
            $cuts = $this->crossings($x, $y, $dx, $dy);
            if (abs($x + $dx) > 180) {
                // Die Beringsee und ihre Küsten liegen in beiden Hälften der
                // Weltkarte. Die Schnittparameter beziehen sich auf dieselbe Strecke.
                $other = $x + ($dx > 0 ? -360 : 360);
                $cuts = array_merge($cuts, $this->crossings($other, $y, $dx, $dy));
            }
            sort($cuts);
            foreach ($cuts as $end) {
                if ($end - $start < 1e-10) {
                    continue;
                }
                $mid = ($start + $end) / 2;
                if ($this->containingRegion($y + $dy * $mid, self::longitude($x + $dx * $mid), true) !== null) {
                    if ($part === []) {
                        $part[] = $start === 0.0 ? $path[$i - 1] : [self::latitude($y + $dy * $start), self::longitude($x + $dx * $start)];
                    }
                } elseif ($part !== []) {
                    if ($start !== 0.0) {
                        $part[] = [self::latitude($y + $dy * $start), self::longitude($x + $dx * $start)];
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

    private static function longitude(float $lon): float
    {
        return $lon - 360 * floor(($lon + 180) / 360);
    }

    /** @return list<float> Schnittparameter der Strecke mit den Polygonkanten. */
    private function crossings(float $x, float $y, float $dx, float $dy): array
    {
        $cuts = [1.0];
        $first = (int) floor(min($y, $y + $dy));
        $last = (int) floor(max($y, $y + $dy));
        for ($band = $first; $band <= $last; $band++) {
            foreach ($this->projectedEdges[$band] ?? [] as $edges) {
                for ($i = 0, $end = count($edges); $i < $end; $i += 4) {
                    // Lange Kanten nur im ersten gemeinsamen Streifen schneiden.
                    if ($band !== $first && min($edges[$i + 1], $edges[$i + 3]) < $band) {
                        continue;
                    }
                    self::cut($cuts, $x, $y, $dx, $dy, $edges[$i], $edges[$i + 1], $edges[$i + 2], $edges[$i + 3]);
                }
            }
        }
        foreach ($this->coasts->rings(min($x, $x + $dx), self::latitude(min($y, $y + $dy)),
            max($x, $x + $dx), self::latitude(max($y, $y + $dy))) as $ring) {
            [$a, $b] = array_last($ring);
            $b = MaddraxiversumGeometry::mercator($b);
            foreach ($ring as [$c, $lat]) {
                $d = MaddraxiversumGeometry::mercator($lat);
                self::cut($cuts, $x, $y, $dx, $dy, $a, $b, $c, $d);
                $a = $c;
                $b = $d;
            }
        }

        return $cuts;
    }

    /** @param list<float> $cuts */
    private static function cut(array &$cuts, float $x, float $y, float $dx, float $dy, float $a, float $b, float $c, float $d): void
    {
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

    public function apply(GdImage $tile, int $zoom, int $x, int $y): void
    {
        $size = imagesx($tile);
        $this->applyAt($tile, $size * (2 ** $zoom), $x * $size, $y * $size);
    }

    /** Der Ursprung liegt im Weltraster der jeweiligen Planstufe. */
    public function applyCityPlan(GdImage $plan, float $scale, int $left, int $top, int $zoom = 12): void
    {
        $world = (int) round((256 << $zoom) * $scale);
        $left = (($left % $world) + $world) % $world;
        if ($left + imagesx($plan) <= $world) {
            $this->applyAt($plan, $world, $left, $top);

            return;
        }

        // Für einen Ausschnitt über den Aleuten gehört jede Seite der
        // Datumsgrenze zum eigenen Bereich im kanonischen Weltraster.
        $offset = 0;
        while ($offset < imagesx($plan)) {
            $width = min($world - $left, imagesx($plan) - $offset);
            $part = imagecrop($plan, ['x' => $offset, 'y' => 0, 'width' => $width, 'height' => imagesy($plan)]) ?: abort(500);
            $this->applyAt($part, $world, $left, $top);
            imagecopy($plan, $part, $offset, 0, 0, 0, $width, imagesy($plan));
            $offset += $width;
            $left = 0;
        }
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

        if (str_starts_with($region, 'sea.') && $this->coasts->rings($west, $south, $east, $north)->valid()) {
            return false;
        }
        for ($band = (int) floor($south); $band <= $north; $band++) {
            $edges = $this->edges[$band][$region] ?? [];
            for ($i = 0, $end = count($edges); $i < $end; $i += 4) {
                $x1 = $edges[$i];
                $y1 = $edges[$i + 1];
                $x2 = $edges[$i + 2];
                $y2 = $edges[$i + 3];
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
        // Ein Name über der Datumsgrenze muss auf beiden Randkacheln frei sein.
        if ($left < 0 || $left >= $world) {
            $left = ($left % $world + $world) % $world;
        }
        if ($left + $width > $world) {
            $first = $world - $left;

            return $this->areaVisible($world, $left, $top, $first, $height)
                && $this->areaVisible($world, 0, $top, $width - $first, $height);
        }
        $north = (int) floor(self::latitude(180 - ($top - 1) * 360 / $world));
        $south = (int) floor(self::latitude(180 - ($top + $height + 1) * 360 / $world));
        $regions = $this->regionsInView($world, $left, $top, $width, $height);
        if ($north === $south) {
            // Die Endpunkte aller Kanten im Streifen bleiben in Polygonreihenfolge.
            // Übersprungene Ketten liegen ganz ober- oder unterhalb der Maske.
            $edgesInView = array_intersect_key($this->edges[$south] ?? [], $regions);
            $regions = [];
            foreach ($edgesInView as $name => $edges) {
                $regions[$name] = array_chunk($edges, 2);
            }
        }

        $area = imagecreatetruecolor($width, $height);
        imagealphablending($area, false);
        imagefill($area, 0, 0, self::TRANSPARENT);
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

    /** @param list<array{float, float}> $polygon */
    private static function drawPolygon(GdImage $mask, array $polygon, int $color, int $world, int $left, int $top): void
    {
        if ($polygon === []) {
            return;
        }
        $points = [];
        $previous = array_last($polygon);
        $x = (int) round($world * ($previous[0] + 180) / 360) - $left * 4;
        $y = (int) round($world * (180 - MaddraxiversumGeometry::mercator($previous[1])) / 360) - $top * 4;
        foreach ($polygon as [$lon, $lat]) {
            // Dieselbe Web-Mercator-Projektion und XYZ-Adressierung wie in Leaflet.
            $nextX = (int) round($world * ($lon + 180) / 360) - $left * 4;
            $nextY = (int) round($world * (180 - MaddraxiversumGeometry::mercator($lat)) / 360) - $top * 4;
            // GD multipliziert beim Füllen einer Scanline zwei 32-Bit-Differenzen.
            // Lange Diagonalen erst nach der Projektion teilen. So bleiben die
            // Schnittpunkte in benachbarten Kacheln und Beschriftungsmasken gleich.
            $dx = $nextX - $x;
            $dy = $nextY - $y;
            $product = abs($dx * $dy);
            if ($product > 2_000_000_000) {
                $parts = (int) ceil(sqrt($product / 2_000_000_000));
                for ($i = 1; $i < $parts; $i++) {
                    $points[] = $x + (int) round($dx * $i / $parts);
                    $points[] = $y + (int) round($dy * $i / $parts);
                }
            }
            $points[] = $nextX;
            $points[] = $nextY;
            $x = $nextX;
            $y = $nextY;
        }
        imagefilledpolygon($mask, $points, $color);
    }

    /** @param array<string, list<array{float, float}>>|null $regions */
    private function applyAt(GdImage $tile, int $world, int $left, int $top, ?array $regions = null): void
    {
        $regions ??= $this->regionsInView($world, $left, $top, imagesx($tile), imagesy($tile));
        // Auch kachelübergreifende Ausschnitte verwenden dieselbe vierfache Auflösung.
        $width = imagesx($tile) * 4;
        $height = imagesy($tile) * 4;
        $world *= 4;
        $mask = imagecreatetruecolor($width, $height);
        imagealphablending($mask, false);

        // Zuerst nur das Meer öffnen, alle Inseln und Küsten wieder abdecken,
        // zuletzt die persönlich freigeschalteten Länder darüberlegen.
        $sea = false;
        foreach ($regions as $name => $polygon) {
            if (str_starts_with($name, 'sea.')) {
                self::drawPolygon($mask, $polygon, self::TRANSPARENT, $world, $left, $top);
                $sea = true;
            }
        }
        if ($sea) {
            $west = ($left * 4 - 1) * 360 / $world - 180;
            $east = ($left * 4 + $width + 1) * 360 / $world - 180;
            $north = self::latitude(180 - ($top * 4 - 1) * 360 / $world);
            $south = self::latitude(180 - ($top * 4 + $height + 1) * 360 / $world);
            foreach ($this->coasts->rings($west, $south, $east, $north) as $ring) {
                self::drawPolygon($mask, $ring, 0, $world, $left, $top);
            }
        }
        foreach ($regions as $name => $polygon) {
            if (! str_starts_with($name, 'sea.')) {
                self::drawPolygon($mask, $polygon, self::TRANSPARENT, $world, $left, $top);
            }
        }

        imagealphablending($tile, true);
        imagecopyresampled($tile, $mask, 0, 0, 0, 0, imagesx($tile), imagesy($tile), $width, $height);
    }
}
