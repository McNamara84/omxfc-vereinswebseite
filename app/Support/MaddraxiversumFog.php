<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\MaddraxiversumAccess;
use GdImage;
use Illuminate\Support\Facades\File;

final readonly class MaddraxiversumFog
{
    public const int LABEL_MARGIN = 5;

    // GD verwendet bei Truecolor-Masken 7 Bit für den Alphawert. 127 ist durchsichtig.
    private const int TRANSPARENT = 0x7F000000;

    private const array SEAS = ['aermelkanal', 'ostsee', 'nordsee', 'atlantik', 'nordmeer', 'pazifa', 'midaa', 'randmeere'];

    private MaddraxiversumCoasts $coasts;

    /** @var list<string> */
    private array $countries;

    /** @param list<string> $countries */
    public function __construct(array $countries = [])
    {
        $this->countries = array_values(array_intersect(array_keys(MaddraxiversumAccess::COUNTRIES), $countries));
        $this->coasts = new MaddraxiversumCoasts;
    }

    public function allows(string $region): bool
    {
        return in_array($region, ['ittalya', 'sea', ...$this->countries], true);
    }

    /** @var array<string, string> */
    private array $sources;

    /** @var array<string, list<array{float, float}>> */
    private array $regions;

    /** @var array<int, array<string, list<array{float, float, float, float}>>> */
    private array $edges;

    /** @var array<int, array<string, list<array{float, float, float, float}>>> */
    private array $projectedEdges;

    public static function maskPath(string $region): string
    {
        $prefix = in_array($region, ['sveedi', 'thul-izela', 'new-york', 'new-jersey', 'sylvaania', 'district-of-columbia', 'maryland', 'floydaa', 'virginia', 'tennessee'], true) ? 'fog/' : '';

        return resource_path("maps/maddraxiversum/{$prefix}{$region}.json");
    }

    /** @return array<string, string> */
    private function sources(): array
    {
        if (! isset($this->sources)) {
            $files = [];
            foreach (['ittalya', ...$this->countries, ...self::SEAS] as $region) {
                $files[$region] = File::get(self::maskPath($region));
            }
            $this->sources = $files;
        }

        return $this->sources;
    }

    public function fingerprint(): string
    {
        return hash('sha256', implode(',', $this->countries).$this->coasts->fingerprint().implode("\0", $this->sources()));
    }

    /** @return array<string, list<array{float, float}>> */
    private function regions(): array
    {
        if (! isset($this->regions)) {
            $regions = [];
            // Bei Überlappungen hat ein freigeschaltetes Land Vorrang vor den Meeresflächen.
            foreach ($this->sources() as $region => $json) {
                $prefix = in_array($region, self::SEAS, true) ? 'sea' : $region;
                foreach (json_decode($json, true, flags: JSON_THROW_ON_ERROR) as $name => $polygon) {
                    $regions[$prefix.'.'.$name] = $polygon;
                }
            }
            $this->regions = $regions;
        }

        return $this->regions;
    }

    public function regionAt(float $lat, float $lon): ?string
    {
        $region = $this->containingRegion($lat, $lon);

        return $region === null ? null : explode('.', $region, 2)[0];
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
        // Der Strahltest schließt den linken Polygonrand ein und den rechten aus.
        if ($lon === 180.0) {
            $lon = -180.0;
        }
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
                if (str_starts_with($name, 'sea.') && $this->coasts->onLand($projected ? self::latitude($lat) : $lat, $lon)) {
                    return null;
                }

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
                foreach ($edges as [$a, $b, $c, $d]) {
                    // Lange Kanten nur im ersten gemeinsamen Streifen schneiden.
                    if ($band !== $first && min($b, $d) < $band) {
                        continue;
                    }
                    self::cut($cuts, $x, $y, $dx, $dy, $a, $b, $c, $d);
                }
            }
        }
        foreach ($this->coasts->rings(min($x, $x + $dx), self::latitude(min($y, $y + $dy)),
            max($x, $x + $dx), self::latitude(max($y, $y + $dy))) as $ring) {
            [$a, $b] = array_last($ring);
            $b = self::mercator($b);
            foreach ($ring as [$c, $lat]) {
                $d = self::mercator($lat);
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
        $this->applyAt($tile, $size * (2 ** $zoom), $x * $size, $y * $size, $this->regions());
    }

    /** Der Ursprung liegt im Weltraster der jeweiligen Planstufe. */
    public function applyCityPlan(GdImage $plan, int $scale, int $left, int $top, int $zoom = 12): void
    {
        $this->applyAt($plan, (256 << $zoom) * $scale, $left, $top, $this->regions());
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
        $y = (int) round($world * (180 - self::mercator($previous[1])) / 360) - $top * 4;
        foreach ($polygon as [$lon, $lat]) {
            // Dieselbe Web-Mercator-Projektion und XYZ-Adressierung wie in Leaflet.
            $nextX = (int) round($world * ($lon + 180) / 360) - $left * 4;
            $nextY = (int) round($world * (180 - self::mercator($lat)) / 360) - $top * 4;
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

    /** @param array<string, list<array{float, float}>> $regions */
    private function applyAt(GdImage $tile, int $world, int $left, int $top, array $regions): void
    {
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
