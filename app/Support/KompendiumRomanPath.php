<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pfad einer Romandatei im Kompendium: "romane/{serie}/001 - Titel.txt".
 */
final readonly class KompendiumRomanPath
{
    private const string BASE_DIRECTORY = 'romane/';

    private const string SEPARATOR_PATTERN = '#[\\\\/]+#';

    private const string TITLE_SEPARATOR = ' - ';

    private function __construct(
        public string $serie,
        public string $romanNr,
        public string $title,
        public bool $hasExpectedFilename,
    ) {}

    /**
     * Schützt vor Pfaden aus dem Suchindex, die aus dem Romanverzeichnis herausführen.
     */
    public static function isAllowed(string $path): bool
    {
        $normalized = str_replace('\\', '/', $path);

        // Nur ganze Segmente prüfen, damit Punkte in Datei- und Seriennamen erlaubt bleiben.
        if (preg_match('#(^|/)\.\.(/|$)#', $normalized) === 1 || preg_match('#(^|/)\./#', $normalized) === 1) {
            return false;
        }

        return str_starts_with($normalized, self::BASE_DIRECTORY);
    }

    public static function serie(string $path): string
    {
        $segments = preg_split(self::SEPARATOR_PATTERN, $path) ?: [];

        return $segments[1] ?? 'unknown';
    }

    public static function parse(string $path): self
    {
        $filename = pathinfo($path, PATHINFO_FILENAME);

        if (! str_contains($filename, self::TITLE_SEPARATOR)) {
            return new self(self::serie($path), '???', $filename, false);
        }

        [$romanNr, $title] = explode(self::TITLE_SEPARATOR, $filename, 2);

        return new self(self::serie($path), $romanNr, $title, true);
    }
}
