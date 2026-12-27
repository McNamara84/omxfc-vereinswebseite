<?php

declare(strict_types=1);

namespace App\Support;

use Generator;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Land innerhalb der Meerespolygone. Der Index enthält Grenzen, Bytebereich
 * und Inhalts-Hash je Block (siehe tools/maps/build_maddraxiversum_fog.py).
 *
 * @phpstan-type Ring non-empty-list<array{float, float}>
 * @phpstan-type Block list<array{float, float, float, float, Ring}>
 * @phpstan-type Index list<array{float, float, float, float, int, positive-int, string}>
 */
final class MaddraxiversumCoasts
{
    private string $source;

    /** @var Index */
    private array $index;

    /** @var array<int, Block> */
    private array $blocks = [];

    /** @var array<string, bool> */
    private array $landByPoint = [];

    private string $fingerprint;

    public function fingerprint(): string
    {
        return $this->fingerprint ??= hash('sha256', $this->source());
    }

    private function source(): string
    {
        return $this->source ??= File::get(resource_path('maps/maddraxiversum/fog/coasts.json'));
    }

    /**
     * @param  positive-int  $length
     * @return Block
     */
    private function block(int $offset, int $length, string $hash): array
    {
        if (! isset($this->blocks[$offset])) {
            $data = file_get_contents(resource_path('maps/maddraxiversum/fog/coasts.bin'), false, null, $offset, $length);
            if ($data === false || hash('sha256', $data) !== $hash) {
                throw new RuntimeException('Die Küstenmaske ist unvollständig.');
            }

            // Weltkacheln und lange Reiserouten durchlaufen viele Blöcke.
            if (count($this->blocks) >= 6) {
                unset($this->blocks[array_key_first($this->blocks)]);
            }
            // Bei einem ungültigen zlib-Stream die Warnung in einen eindeutigen Kartenfehler übersetzen.
            $json = @gzuncompress($data);
            if ($json === false) {
                throw new RuntimeException('Die Küstenmaske ist beschädigt.');
            }
            /** @var Block $block */
            $block = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $this->blocks[$offset] = $block;
        }

        return $this->blocks[$offset];
    }

    /** @return Generator<int, Ring> */
    public function rings(float $west, float $south, float $east, float $north): Generator
    {
        if (! isset($this->index)) {
            /** @var Index $index */
            $index = json_decode($this->source(), true, flags: JSON_THROW_ON_ERROR);
            // Auch ein fehlender Indexeintrag würde sonst Land als Meer freigeben.
            $next = 0;
            foreach ($index as [, , , , $offset, $length]) {
                if ($offset !== $next) {
                    throw new RuntimeException('Der Küstenindex hat eine Lücke.');
                }
                $next += $length;
            }
            if (! $index || $next !== File::size(resource_path('maps/maddraxiversum/fog/coasts.bin'))) {
                throw new RuntimeException('Der Küstenindex ist unvollständig.');
            }
            $this->index = $index;
        }
        foreach ($this->index as [$w, $s, $e, $n, $offset, $length, $hash]) {
            if ($w > $east || $s > $north || $e < $west || $n < $south) {
                continue;
            }

            foreach ($this->block($offset, $length, $hash) as [$x1, $y1, $x2, $y2, $ring]) {
                if ($x1 <= $east && $y1 <= $north && $x2 >= $west && $y2 >= $south) {
                    yield $ring;
                }
            }
        }
    }

    public function onLand(float $lat, float $lon): bool
    {
        // Nur das Küstenrelief ist für alle Freischaltungen gleich. Die beiden
        // Koordinaten bleiben auch unmittelbar am Ufer ohne Rundung erhalten.
        $key = pack('dd', $lat, $lon);
        if (isset($this->landByPoint[$key])) {
            return $this->landByPoint[$key];
        }
        if (count($this->landByPoint) >= 256) {
            $this->landByPoint = [];
        }

        return $this->landByPoint[$key] = $this->containsLand($lat, $lon);
    }

    private function containsLand(float $lat, float $lon): bool
    {
        foreach ($this->rings($lon, $lat, $lon, $lat) as $ring) {
            [$x1, $y1] = array_last($ring);
            $inside = false;
            foreach ($ring as [$x2, $y2]) {
                if (($y1 > $lat) !== ($y2 > $lat) && $lon < $x1 + ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1)) {
                    $inside = ! $inside;
                }
                $x1 = $x2;
                $y1 = $y2;
            }
            if ($inside) {
                return true;
            }
        }

        return false;
    }
}
