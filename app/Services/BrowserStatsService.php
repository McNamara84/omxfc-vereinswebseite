<?php

namespace App\Services;

use Illuminate\Support\Str;

class BrowserStatsService
{
    /**
     * Ermittelt den Browsernamen und die Browserfamilie für einen User-Agent.
     */
    public function detectBrowser(?string $userAgent): array
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return [
                'browser' => 'Unbekannt',
                'family' => 'Sonstige',
            ];
        }

        foreach ($this->browserDefinitions() as $definition) {
            if ($this->matchesDefinition($userAgent, $definition)) {
                return [
                    'browser' => $definition['name'],
                    'family' => $definition['family'],
                ];
            }
        }

        return [
            'browser' => 'Andere',
            'family' => 'Sonstige',
        ];
    }

    /**
     * Ermittelt die vom User-Agent gemeldete Browserversion.
     */
    public function detectBrowserVersion(?string $userAgent): string
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return 'Unbekannt';
        }

        $browser = $this->detectBrowser($userAgent)['browser'];
        $patterns = match ($browser) {
            'Microsoft Edge' => ['~Edg(?:A|iOS)?/([0-9.]+)~i'],
            'Opera' => ['~OPR/([0-9.]+)~i', '~Version/([0-9.]+).*Opera~i'],
            'Vivaldi' => ['~Vivaldi/([0-9.]+)~i'],
            'Brave' => ['~Brave/([0-9.]+)~i'],
            'Samsung Internet' => ['~SamsungBrowser/([0-9.]+)~i'],
            'Tor Browser' => ['~TorBrowser/([0-9.]+)~i', '~Firefox/([0-9.]+)~i'],
            'Google Chrome' => ['~(?:Chrome|CriOS)/([0-9.]+)~i'],
            'Mozilla Firefox' => ['~(?:Firefox|FxiOS)/([0-9.]+)~i'],
            'Safari' => ['~Version/([0-9.]+)~i'],
            'Internet Explorer' => ['~MSIE\s+([0-9.]+)~i', '~rv:([0-9.]+)~i'],
            default => [],
        };

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $userAgent, $matches) === 1) {
                return $matches[1];
            }
        }

        return 'Unbekannt';
    }

    public function detectDeviceType(?string $userAgent): string
    {
        if (! is_string($userAgent) || trim($userAgent) === '') {
            return 'Festgerät';
        }

        $haystack = Str::lower($userAgent);

        $mobileKeywords = [
            'mobile',
            'iphone',
            'ipad',
            'ipod',
            'android',
            'opera mini',
            'opera mobi',
            'blackberry',
            'windows phone',
            'iemobile',
            'silk',
            'kindle',
            'tablet',
        ];

        if (collect($mobileKeywords)->some(fn ($keyword) => str_contains($haystack, $keyword))) {
            return 'Mobilgerät';
        }

        return 'Festgerät';
    }

    /**
     * Definition der Browser inkl. Erkennungslogik.
     *
     * @return array<int, array{name: string, family: string, match: array<int, string>, exclude?: array<int, string>}>
     */
    private function browserDefinitions(): array
    {
        return [
            ['name' => 'Microsoft Edge', 'family' => 'Chromium', 'match' => ['Edg/']],
            ['name' => 'Opera', 'family' => 'Chromium', 'match' => ['OPR/', 'Opera']],
            ['name' => 'Vivaldi', 'family' => 'Chromium', 'match' => ['Vivaldi']],
            ['name' => 'Brave', 'family' => 'Chromium', 'match' => ['Brave/']],
            ['name' => 'Samsung Internet', 'family' => 'Chromium', 'match' => ['SamsungBrowser']],
            ['name' => 'Tor Browser', 'family' => 'Firefox', 'match' => ['TorBrowser']],
            [
                'name' => 'Google Chrome',
                'family' => 'Chromium',
                'match' => ['Chrome', 'CriOS'],
                'exclude' => ['Edg', 'OPR', 'SamsungBrowser', 'Brave', 'Vivaldi'],
            ],
            [
                'name' => 'Mozilla Firefox',
                'family' => 'Firefox',
                'match' => ['Firefox', 'FxiOS'],
            ],
            [
                'name' => 'Safari',
                'family' => 'WebKit',
                'match' => ['Safari'],
                'exclude' => ['Chrome', 'Chromium', 'OPR', 'FxiOS', 'CriOS', 'Edg', 'SamsungBrowser'],
            ],
            [
                'name' => 'Internet Explorer',
                'family' => 'Legacy (IE)',
                'match' => ['MSIE', 'Trident'],
            ],
        ];
    }

    /**
     * Prüft, ob der User-Agent zu einer Definition passt.
     *
     * @param  array{name: string, family: string, match: array<int, string>, exclude?: array<int, string>}  $definition
     */
    private function matchesDefinition(string $userAgent, array $definition): bool
    {
        $haystack = Str::lower($userAgent);
        $matches = collect($definition['match'])
            ->map(fn ($needle) => Str::lower($needle))
            ->some(fn ($needle) => str_contains($haystack, $needle));

        if (! $matches) {
            return false;
        }

        $excludes = collect($definition['exclude'] ?? [])
            ->map(fn ($needle) => Str::lower($needle));

        return ! $excludes->some(fn ($needle) => str_contains($haystack, $needle));
    }
}
