<?php

declare(strict_types=1);

namespace Tests\Concerns;

use GdImage;
use Intervention\Gif\Builder;

/** Binärdaten für Uploads, die beim Verkleinern besondere Behandlung brauchen. */
trait CreatesUploadImages
{
    /** Gültiger JPEG-Anfang ohne Bilddaten: besteht die MIME-Prüfung, lässt sich aber nicht dekodieren. */
    private function brokenJpeg(): string
    {
        return substr($this->encodedImage(imagecreatetruecolor(400, 300), 'jpeg'), 0, 200);
    }

    /** PNG-Kopf mit 48 Megapixeln, ohne dass die Datei so groß sein muss. */
    private function oversizedPng(): string
    {
        $header = 'IHDR'.pack('NNCCCCC', 8000, 6000, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));
    }

    /** Querformat 400 × 300 mit roter oberer Hälfte, das laut EXIF um 90° gedreht gehört. */
    private function rotatedJpeg(): string
    {
        $image = imagecreatetruecolor(400, 300);
        imagefilledrectangle($image, 0, 0, 399, 149, 0xFF0000);
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";

        return "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($this->encodedImage($image, 'jpeg'), 2);
    }

    /** Drei Einzelbilder: rot, grün, blau. */
    private function animatedGif(): string
    {
        $animation = Builder::canvas(300, 300);
        foreach ([0xFF0000, 0x00FF00, 0x0000FF] as $color) {
            $frame = imagecreatetruecolor(300, 300);
            imagefill($frame, 0, 0, $color);
            $animation->addFrame($this->encodedImage($frame, 'gif'), 0.1);
        }

        return $animation->encode();
    }

    /** Deckender Kreis auf vollständig transparentem Grund. */
    private function transparentPng(): string
    {
        $image = imagecreatetruecolor(1000, 600);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledellipse($image, 500, 300, 300, 300, 0xFF0000);

        return $this->encodedImage($image, 'png');
    }

    /** Vollständig transparentes RGBA-PNG, zeilenweise erzeugt, damit der Test selbst keinen Bildspeicher braucht. */
    private function transparentPngOfSize(int $width, int $height): string
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $deflate = deflate_init(ZLIB_ENCODING_DEFLATE, ['level' => 1]);
        $row = str_repeat("\0", 1 + 4 * $width);
        $data = '';
        for ($line = 0; $line < $height; $line++) {
            $data .= deflate_add($deflate, $row, ZLIB_NO_FLUSH);
        }
        $data .= deflate_add($deflate, '', ZLIB_FINISH);

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0)).$chunk('IDAT', $data).$chunk('IEND', '');
    }

    private function encodedImage(GdImage $image, string $format): string
    {
        ob_start();
        match ($format) {
            'gif' => imagegif($image),
            'jpeg' => imagejpeg($image, null, 90),
            'png' => imagepng($image),
        };

        return (string) ob_get_clean();
    }
}
