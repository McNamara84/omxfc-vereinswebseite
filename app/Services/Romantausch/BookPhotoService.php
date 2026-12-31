<?php

namespace App\Services\Romantausch;

use App\Enums\UploadImageType;
use App\Exceptions\UploadImageException;
use App\Models\BookOffer;
use App\Services\Images\UploadImageVariants;
use App\Support\Romantausch\WorkflowFailure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Service für die Verwaltung von Buch-Fotos in der Romantauschbörse.
 *
 * Verantwortlich für:
 * - Sicherer Upload von Fotos mit MIME-Type-Validierung und verkleinerten Fassungen
 * - Löschen von Fotos samt Fassungen aus dem Storage
 * - Aktualisieren von Foto-Collections (Behalten/Entfernen/Hinzufügen)
 */
class BookPhotoService
{
    public function __construct(private readonly UploadImageVariants $variants) {}

    public function uploadForMutation(array $files, int $actorId): array
    {
        try {
            return $this->uploadPhotos($files, $actorId);
        } catch (UploadImageException $error) {
            throw new WorkflowFailure($error->getMessage(), 'photos', $error);
        } catch (\Throwable $error) {
            throw new WorkflowFailure('Foto-Upload fehlgeschlagen. Bitte versuche es erneut.', 'photos', $error);
        }
    }

    public function combine(array $existing, array $removed, array $uploaded): array
    {
        $paths = array_values(array_diff($existing, $removed));
        $paths = array_values(array_unique([...$paths, ...$uploaded]));
        if (count($paths) > self::MAX_PHOTOS) {
            throw ValidationException::withMessages(['photos' => 'Du kannst maximal '.self::MAX_PHOTOS.' Fotos für ein Angebot speichern.']);
        }

        return $paths;
    }

    /**
     * @param  iterable<BookOffer>  $offers
     * @return list<string>
     */
    public function pathsForOffers(iterable $offers): array
    {
        return collect($offers)->flatMap(fn (BookOffer $offer) => $offer->photos)->unique()->values()->all();
    }

    /** Call after the retryable transaction returns, so retries keep their uploads. */
    public function cleanupOnOuterRollback(array $uploaded): void
    {
        if ($uploaded !== []) {
            DB::afterRollBack(fn () => $this->deletePhotos($uploaded));
        }
    }

    /** Register inside the source transaction; never remove files still referenced by a sibling. */
    public function removeUnreferencedAfterCommit(array $removed): void
    {
        if ($removed !== []) {
            DB::afterCommit(function () use ($removed): void {
                try {
                    foreach (array_unique($removed) as $path) {
                        if (! DB::table('book_offers')->whereJsonContains('photos', $path)->exists()) {
                            $this->deletePhoto($path);
                        }
                    }
                } catch (\Throwable $error) {
                    Log::warning('Romantausch-Fotocleanup fehlgeschlagen.', ['error' => $error->getMessage()]);
                }
            });
        }
    }

    /**
     * Erlaubte Dateiendungen für Foto-Uploads.
     */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /**
     * Maximale Anzahl Fotos pro Angebot/Bundle.
     */
    public const MAX_PHOTOS = 3;

    /**
     * Maximale Dateigröße in KB.
     */
    public const MAX_FILE_SIZE_KB = 2048;

    /**
     * Storage-Verzeichnis für Bundle-Fotos.
     */
    public const STORAGE_PATH = 'book-offers';

    /**
     * Sichere Mapping von MIME-Types zu Extensions.
     * Verhindert das Hochladen von ausführbaren Dateien.
     */
    private const array MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * Lädt ein Array von Fotos hoch.
     *
     * @param  array<UploadedFile|null>  $photos  Array von UploadedFile-Objekten
     * @param  int|null  $userId  User-ID für Logging
     * @return array<string> Array mit Storage-Pfaden
     *
     * @throws UploadImageException Wenn sich ein Foto nicht verkleinern lässt
     * @throws \RuntimeException Wenn der Upload aus anderen Gründen fehlschlägt
     */
    public function uploadPhotos(array $photos, ?int $userId = null): array
    {
        $photoPaths = [];
        $photoIndex = 0;

        foreach ($photos as $photo) {
            if (! $photo instanceof UploadedFile) {
                continue;
            }
            $photoIndex++;

            try {
                $path = $this->uploadSinglePhoto($photo, $photoIndex, $userId);
                if ($path !== null) {
                    $photoPaths[] = $path;
                }
            } catch (\Throwable $e) {
                // Bereits hochgeladene Fotos aufräumen
                $this->deletePhotos($photoPaths);

                Log::error('Foto-Upload fehlgeschlagen', [
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

                if ($e instanceof UploadImageException) {
                    // Bei mehreren Fotos muss erkennbar sein, welches ausgetauscht gehört.
                    throw new UploadImageException("„{$photo->getClientOriginalName()}“: {$e->getMessage()}", previous: $e);
                }

                throw new \RuntimeException('Foto-Upload fehlgeschlagen.', 0, $e);
            }
        }

        return $photoPaths;
    }

    /**
     * Lädt ein einzelnes Foto sicher hoch.
     *
     * @param  UploadedFile  $photo  Das hochzuladende Foto
     * @param  int  $index  Index für Fallback-Dateiname
     * @param  int|null  $userId  User-ID für Logging
     * @return string|null Storage-Pfad oder null wenn Foto ungültig
     */
    private function uploadSinglePhoto(UploadedFile $photo, int $index, ?int $userId): ?string
    {
        // SICHERHEIT: Extension wird vom MIME-Type abgeleitet, nicht vom Client!
        $mimeType = $photo->getMimeType();
        $extension = self::MIME_TO_EXTENSION[$mimeType] ?? null;

        if ($extension === null) {
            Log::warning('Foto-Upload: Nicht erlaubter MIME-Type', [
                'user_id' => $userId,
                'mime_type' => $mimeType,
                'original_name' => $photo->getClientOriginalName(),
            ]);

            return null;
        }

        // Zusätzliche Sicherheitsebene: Prüfe ob Datei echtes Bild ist
        // Stilles Überspringen würde beim Bearbeiten ein zum Ersetzen markiertes Foto kosten.
        if (! $this->isValidImage($photo, $userId)) {
            throw new UploadImageException('Das Bild konnte nicht verarbeitet werden. Bitte wähle eine andere Datei.');
        }

        $filename = $this->generateFilename($photo, $index, $extension);

        $path = $photo->storeAs(self::STORAGE_PATH, $filename, 'public');
        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('Foto konnte nicht gespeichert werden.');
        }

        try {
            $this->variants->create('public', $path, UploadImageType::BookOffer);
        } catch (\Throwable $error) {
            $this->deletePhoto($path);

            throw $error;
        }

        return $path;
    }

    /**
     * Prüft ob eine Datei ein echtes Bild ist.
     *
     * getimagesize() liest die Bild-Header und erkennt Polyglot-Dateien
     * (z.B. PHP-Code mit gültigem JPEG-Header).
     */
    private function isValidImage(UploadedFile $photo, ?int $userId): bool
    {
        try {
            $imageInfo = getimagesize($photo->getRealPath());
        } catch (\Throwable $e) {
            Log::warning('Foto-Upload: getimagesize fehlgeschlagen', [
                'user_id' => $userId,
                'original_name' => $photo->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        if ($imageInfo === false) {
            Log::warning('Foto-Upload: Keine gültige Bilddatei', [
                'user_id' => $userId,
                'mime_type' => $photo->getMimeType(),
                'original_name' => $photo->getClientOriginalName(),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Generiert einen sicheren Dateinamen mit UUID.
     */
    private function generateFilename(UploadedFile $photo, int $index, string $extension): string
    {
        $name = Str::slug(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME));
        if ($name === '') {
            $name = 'photo-'.$index;
        }

        return $name.'-'.Str::uuid().'.'.$extension;
    }

    /**
     * Löscht eine Liste von Fotos aus dem Storage.
     *
     * @param  array<string>  $paths  Array mit Storage-Pfaden
     */
    public function deletePhotos(array $paths): void
    {
        foreach ($paths as $path) {
            $this->deletePhoto($path);
        }
    }

    /**
     * Löscht ein einzelnes Foto samt seinen Fassungen aus dem Storage.
     *
     * @param  string  $path  Storage-Pfad des Fotos
     */
    public function deletePhoto(string $path): void
    {
        try {
            $this->variants->delete('public', $path, UploadImageType::BookOffer);
        } catch (\Throwable $e) {
            Log::warning('Foto-Cleanup fehlgeschlagen', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Gibt die Validierungsregeln für Foto-Uploads zurück.
     *
     * @return array<string, string>
     */
    public static function getValidationRules(): array
    {
        $extensions = implode(',', self::ALLOWED_EXTENSIONS);

        return [
            'photos' => 'nullable|array|max:'.self::MAX_PHOTOS,
            'photos.*' => 'file|max:'.self::MAX_FILE_SIZE_KB.'|mimes:'.$extensions,
            'remove_photos' => 'nullable|array',
            'remove_photos.*' => 'string',
        ];
    }
}
