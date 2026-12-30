<?php

namespace App\Livewire\Concerns;

use App\Enums\UploadImageType;
use App\Exceptions\UploadImageException;
use App\Services\Images\UploadImageVariants;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

trait StoresFanfictionPhotos
{
    /**
     * Speichert die Bilder samt verkleinerter Fassungen. Schlägt eines fehl,
     * bleibt keines davon auf dem Server.
     *
     * @param  array<int, UploadedFile|null>  $photos
     * @return list<string> Pfade der Originale
     */
    private function storeFanfictionPhotos(array $photos, string $errorField): array
    {
        $variants = app(UploadImageVariants::class);
        $photoPaths = [];

        try {
            foreach (array_filter($photos) as $photo) {
                $photoPaths[] = $path = $photo->storeAs(self::PHOTO_STORAGE_PATH, $this->fanfictionPhotoFilename($photo), 'public');

                try {
                    $variants->create('public', $path, UploadImageType::Fanfiction);
                } catch (UploadImageException $exception) {
                    throw ValidationException::withMessages([
                        $errorField => "„{$photo->getClientOriginalName()}“: {$exception->getMessage()}",
                    ]);
                }
            }
        } catch (Throwable $exception) {
            $this->deleteFanfictionPhotos($photoPaths);

            throw $exception;
        }

        return $photoPaths;
    }

    /** @param  array<int, string>  $paths */
    private function deleteFanfictionPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            app(UploadImageVariants::class)->delete('public', $path, UploadImageType::Fanfiction);
        }
    }

    private function fanfictionPhotoFilename(UploadedFile $photo): string
    {
        $name = Str::slug(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'photo';

        return $name.'-'.Str::uuid().'.'.strtolower($photo->getClientOriginalExtension());
    }
}
