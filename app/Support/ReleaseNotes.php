<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Reads public/changelog.json, the single source for release notes and the displayed version.
 *
 * config/app.php calls this before the application boots, so Laravel helpers are not available here.
 */
final class ReleaseNotes
{
    /** @return list<array<string, mixed>> newest release first */
    public static function read(string $path): array
    {
        $releases = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($releases)) {
            return [];
        }

        $releases = array_values(array_filter($releases, fn (mixed $release): bool => is_array($release)
            && is_string($release['version'] ?? null) && is_string($release['pub_date'] ?? null)));
        usort($releases, fn (array $a, array $b): int => $b['pub_date'] <=> $a['pub_date']);

        return $releases;
    }

    public static function currentVersion(string $path): string
    {
        return self::read($path)[0]['version'] ?? '0.0.0';
    }
}
