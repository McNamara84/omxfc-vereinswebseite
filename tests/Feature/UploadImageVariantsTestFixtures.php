<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Images\UploadImageVariants;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUploadImages;

trait UploadImageVariantsTestFixtures
{
    use CreatesUploadImages;

    private function variants(): UploadImageVariants
    {
        return app(UploadImageVariants::class);
    }

    private function storedImage(string $path): GdImage
    {
        return imagecreatefromstring((string) Storage::disk('public')->get($path));
    }

    /** @return array{int, int, string} */
    private function storedSize(string $path): array
    {
        $size = getimagesizefromstring((string) Storage::disk('public')->get($path));

        return [$size[0], $size[1], $size['mime']];
    }

    /** @return array{red: int, green: int, blue: int, alpha: int} */
    private function pixel(GdImage $image, int $x, int $y): array
    {
        return imagecolorsforindex($image, imagecolorat($image, $x, $y));
    }
}
