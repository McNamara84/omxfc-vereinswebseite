<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Unveränderliche Kartengrundlage für mehrere Nebelmasken. Nur die Geometrie
 * wird wiederverwendet. Welche Länder sichtbar sind, entscheidet jede Maske.
 */
final class MaddraxiversumGeometry
{
    /** @var array<string, string> */
    private array $sources = [];

    /** @var array<string, string> */
    private array $hashes = [];

    /** @var array<string, array<int, array<string, list<float>>>> */
    private array $bands = [];

    /** @var array<string, bool> */
    private array $hits = [];

    private function source(string $region): string
    {
        return $this->sources[$region] ??= File::get(MaddraxiversumFog::maskPath($region));
    }

    public function fingerprint(string $region): string
    {
        return $this->hashes[$region] ??= hash('sha256', $this->source($region));
    }

    /** @return array<string, list<array{float, float}>> */
    public function polygons(string $region): array
    {
        // Die Rastermaske behält ihre Polygone selbst. Für Routen genügen nach
        // dem Aufbau der beiden Kantenindizes die ursprünglichen JSON-Daten.
        return json_decode($this->source($region), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Ein horizontaler Strahl trifft nur Kanten im selben Breitenstreifen.
     * Beide Endstreifen einschließen, auch bei ganzzahligen Breiten.
     *
     * Je Ring stehen x1, y1, x2, y2 fortlaufend in einer Liste. Das spart bei
     * vollständig freigeschalteten Karten ein PHP-Array pro Kante und Projektion.
     *
     * @return array<int, array<string, list<float>>>
     */
    public function bands(string $region, bool $projected): array
    {
        $key = ($projected ? 'mercator.' : 'lat.').$region;
        if (isset($this->bands[$key])) {
            return $this->bands[$key];
        }

        $bands = [];
        foreach ($this->polygons($region) as $name => $polygon) {
            [$x1, $y1] = array_last($polygon);
            if ($projected) {
                $y1 = self::mercator($y1);
            }
            foreach ($polygon as [$x2, $y2]) {
                if ($projected) {
                    $y2 = self::mercator($y2);
                }
                $last = (int) floor(max($y1, $y2));
                for ($band = (int) floor(min($y1, $y2)); $band <= $last; $band++) {
                    $bands[$band][$name] ??= [];
                    array_push($bands[$band][$name], $x1, $y1, $x2, $y2);
                }
                $x1 = $x2;
                $y1 = $y2;
            }
        }

        return $this->bands[$key] = $bands;
    }

    public static function mercator(float $y): float
    {
        return rad2deg(asinh(tan(deg2rad($y))));
    }

    /** @param list<float> $edges */
    public function contains(string $ring, array $edges, float $lat, float $lon, bool $projected): bool
    {
        $key = pack('ddC', $lat, $lon, (int) $projected).$ring;
        if (isset($this->hits[$key])) {
            return $this->hits[$key];
        }
        // Auch bei zahlreichen verschiedenen Routenpunkten den Speicher begrenzen.
        if (count($this->hits) >= 16_384) {
            $this->hits = [];
        }

        $inside = false;
        for ($i = 0, $end = count($edges); $i < $end; $i += 4) {
            $y1 = $edges[$i + 1];
            $y2 = $edges[$i + 3];
            if (($y1 > $lat) === ($y2 > $lat)) {
                continue;
            }
            $x1 = $edges[$i];
            if ($lon < $x1 + ($edges[$i + 2] - $x1) * ($lat - $y1) / ($y2 - $y1)) {
                $inside = ! $inside;
            }
        }

        return $this->hits[$key] = $inside;
    }
}
