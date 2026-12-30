<?php

namespace App\Services\Images;

use App\Enums\ImageVariant;
use App\Enums\UploadImageType;
use App\Exceptions\UploadImageException;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;
use Throwable;

/**
 * Legt verkleinerte WebP-Fassungen neben hochgeladene Bilder.
 *
 * Das Original bleibt erhalten und steht weiterhin in der Datenbank. Die
 * Dateinamen der Fassungen ergeben sich aus seinem Pfad.
 */
class UploadImageVariants
{
    private const int MAX_PIXELS = 40_000_000;

    private const int WEBP_QUALITY = 82;

    /** Reicht für 40 Megapixel. Am meisten brauchen transparente PNG: Allein das Dekodieren belegt 321 MB. */
    private const string MEMORY_LIMIT = '400M';

    private const int SECONDS_PER_IMAGE = 30;

    /** Größer als jede Fassung, damit das Drehen keine Auflösung kostet. */
    private const int EDGE_BEFORE_ROTATION = 2560;

    /**
     * Erzeugt alle Fassungen. Bei einem Fehler bleibt keine Fassung zurück.
     *
     * @throws UploadImageException
     */
    public function create(string $disk, string $path, UploadImageType $type): void
    {
        $written = [];

        try {
            $encoded = $this->encodeVariants((string) Storage::disk($disk)->get($path), $type);

            foreach ($encoded as $variant => $contents) {
                $variantPath = $this->variantPath($path, ImageVariant::from($variant));
                $written[] = $variantPath;

                if (! Storage::disk($disk)->put($variantPath, $contents, 'public')) {
                    throw new RuntimeException("Bildfassung {$variantPath} konnte nicht gespeichert werden.");
                }
            }
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($written);

            if ($exception instanceof UploadImageException) {
                throw $exception;
            }

            // Die Meldung am Feld verrät nicht, ob die Datei defekt oder die Platte voll ist.
            report($exception);

            throw new UploadImageException(
                'Das Bild konnte nicht verarbeitet werden. Bitte wähle eine andere Datei.',
                previous: $exception,
            );
        }
    }

    public function isComplete(string $disk, string $path, UploadImageType $type): bool
    {
        return array_all(
            $type->sizes(),
            fn (array $size): bool => Storage::disk($disk)->exists($this->variantPath($path, $size['variant'])),
        );
    }

    /** Pfad der Fassung oder der Originalpfad, solange die Fassung fehlt. */
    public function resolve(string $disk, string $path, ImageVariant $variant): string
    {
        $variantPath = $this->variantPath($path, $variant);

        return Storage::disk($disk)->exists($variantPath) ? $variantPath : $path;
    }

    /** Löscht Original und Fassungen. Fehlende Dateien sind kein Fehler. */
    public function delete(string $disk, string $path, UploadImageType $type): void
    {
        Storage::disk($disk)->delete([
            $path,
            ...array_map(fn (array $size): string => $this->variantPath($path, $size['variant']), $type->sizes()),
        ]);
    }

    public function variantPath(string $path, ImageVariant $variant): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $base = $extension === '' ? $path : substr($path, 0, -strlen($extension) - 1);

        return "{$base}-{$variant->value}.webp";
    }

    /** @return array<string, string> Dateiinhalt je Fassung */
    private function encodeVariants(string $binary, UploadImageType $type): array
    {
        $this->assertAllowedDimensions($binary);
        $this->raiseLimits();

        // Nur das erste Einzelbild: Ein animiertes GIF belegt sonst je Bild die volle Größe.
        $image = new ImageManager(new Driver, autoOrientation: false, decodeAnimation: false)->decodeBinary($binary);
        $this->rotate($image);
        $encoded = [];

        // Jede Fassung entsteht aus der vorherigen. Eine Kopie des Originals je
        // Fassung würde das Speicherlimit schon bei üblichen Handyfotos sprengen.
        foreach ($type->sizes() as $size) {
            $size['crop']
                ? $image->coverDown($size['width'], $size['height'])
                : $image->scaleDown($size['width'], $size['height']);
            $encoded[$size['variant']->value] = (string) $image->encode(
                new WebpEncoder(quality: self::WEBP_QUALITY, strip: true),
            );
        }

        return $encoded;
    }

    /** Prüft den Dateikopf, bevor das Dekodieren Speicher belegt. */
    private function assertAllowedDimensions(string $binary): void
    {
        [$width, $height] = @getimagesizefromstring($binary) ?: [0, 0];

        if ($width < 1 || $height < 1) {
            throw new RuntimeException('Die Datei enthält kein lesbares Bild.');
        }

        if ($width > intdiv(self::MAX_PIXELS, $height)) {
            throw new UploadImageException('Das Bild ist zu groß. Erlaubt sind höchstens 40 Megapixel.');
        }
    }

    private function raiseLimits(): void
    {
        $memoryLimit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($memoryLimit > 0 && $memoryLimit < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }

        // Mehrere Bilder je Upload teilen sich sonst das Zeitlimit eines Aufrufs.
        if ((int) ini_get('max_execution_time') > 0) {
            set_time_limit(self::SECONDS_PER_IMAGE);
        }
    }

    /** Drehen braucht eine zweite Kopie, deshalb vorher verkleinern. */
    private function rotate(ImageInterface $image): void
    {
        if ((int) $image->exif('IFD0.Orientation') > 1) {
            $image->scaleDown(self::EDGE_BEFORE_ROTATION, self::EDGE_BEFORE_ROTATION);
            $image->orient();
        }
    }
}
