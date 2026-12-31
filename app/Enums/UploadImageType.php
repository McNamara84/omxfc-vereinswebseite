<?php

namespace App\Enums;

/** Arten hochgeladener Bilder und die Fassungen, die ihre Seiten brauchen. */
enum UploadImageType
{
    case ProfilePhoto;
    case TeamLogo;
    case Fanfiction;
    case BookOffer;

    /**
     * Größte Fassung zuerst, weil jede Fassung aus der vorherigen entsteht.
     *
     * @return list<array{variant: ImageVariant, width: int, height: int|null, crop: bool}>
     */
    public function sizes(): array
    {
        return match ($this) {
            self::ProfilePhoto => [
                ['variant' => ImageVariant::Large, 'width' => 1200, 'height' => 1200, 'crop' => false],
                ['variant' => ImageVariant::Medium, 'width' => 320, 'height' => 320, 'crop' => true],
                ['variant' => ImageVariant::Small, 'width' => 128, 'height' => 128, 'crop' => true],
            ],
            self::TeamLogo => [
                ['variant' => ImageVariant::Medium, 'width' => 800, 'height' => 480, 'crop' => false],
            ],
            self::Fanfiction => [
                ['variant' => ImageVariant::Large, 'width' => 1280, 'height' => null, 'crop' => false],
                ['variant' => ImageVariant::Small, 'width' => 640, 'height' => null, 'crop' => false],
            ],
            self::BookOffer => [
                ['variant' => ImageVariant::Large, 'width' => 1600, 'height' => 1600, 'crop' => false],
                ['variant' => ImageVariant::Medium, 'width' => 800, 'height' => 800, 'crop' => false],
                ['variant' => ImageVariant::Small, 'width' => 320, 'height' => 320, 'crop' => true],
            ],
        };
    }
}
