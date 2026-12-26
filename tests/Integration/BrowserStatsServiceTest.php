<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\BrowserStatsService;
use Tests\TestCase;

pest()->extend(TestCase::class);

covers(BrowserStatsService::class);

test('detect browser classifies known agents', function (): void {
    $service = app(BrowserStatsService::class);
    expect($service->detectBrowser('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0'))->toBe(['browser' => 'Microsoft Edge', 'family' => 'Chromium'])
        ->and($service->detectBrowser('Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/117.0'))->toBe(['browser' => 'Mozilla Firefox', 'family' => 'Firefox'])
        ->and($service->detectBrowser('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'))->toBe(['browser' => 'Safari', 'family' => 'WebKit'])
        ->and($service->detectBrowser('CustomBrowser/1.0 (Test)'))->toBe(['browser' => 'Andere', 'family' => 'Sonstige']);
});

test('detect device type classifies common agents', function (): void {
    $service = app(BrowserStatsService::class);
    expect($service->detectDeviceType('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'))->toBe('Mobilgerät')
        ->and($service->detectDeviceType('Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36'))->toBe('Mobilgerät')
        ->and($service->detectDeviceType('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'))->toBe('Festgerät')
        ->and($service->detectDeviceType(null))->toBe('Festgerät');
});

test('detect browser version extracts supported versions', function (): void {
    $service = app(BrowserStatsService::class);
    $agents = ['120.0.0.0' => 'Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0', '106.0.0.0' => 'Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36 OPR/106.0.0.0', '6.5.3206.53' => 'Mozilla/5.0 Chrome/120.0.0.0 Safari/537.36 Vivaldi/6.5.3206.53', '23.0' => 'Mozilla/5.0 Chrome/120.0.0.0 Mobile Safari/537.36 SamsungBrowser/23.0', '120.0.6099.144' => 'Mozilla/5.0 Chrome/120.0.6099.144 Safari/537.36', '117.0' => 'Mozilla/5.0 Gecko/20100101 Firefox/117.0', '17.0' => 'Mozilla/5.0 Version/17.0 Mobile/15E148 Safari/604.1', '11.0' => 'Mozilla/5.0 Trident/7.0; rv:11.0 like Gecko'];
    foreach ($agents as $expectedVersion => $userAgent) {
        expect($service->detectBrowserVersion($userAgent))->toBe($expectedVersion);
    }
    expect($service->detectBrowserVersion('CustomBrowser/1.0'))->toBe('Unbekannt')
        ->and($service->detectBrowserVersion(null))->toBe('Unbekannt');
});

test('privacy browsers take precedence over their underlying browser and can omit versions', function (): void {
    $service = app(BrowserStatsService::class);
    $brave = 'Mozilla/5.0 Chrome/121.0.0.0 Safari/537.36 Brave/1.62.156';
    $tor = 'Mozilla/5.0 Gecko/20100101 Firefox/115.0 TorBrowser/13.0.8';
    expect($service->detectBrowser($brave))->toBe(['browser' => 'Brave', 'family' => 'Chromium'])
        ->and($service->detectBrowserVersion($brave))->toBe('1.62.156')
        ->and($service->detectBrowser($tor))->toBe(['browser' => 'Tor Browser', 'family' => 'Firefox'])
        ->and($service->detectBrowserVersion($tor))->toBe('13.0.8')
        ->and($service->detectBrowserVersion('Firefox/115.0 TorBrowser'))->toBe('115.0')
        ->and($service->detectBrowserVersion('TorBrowser'))->toBe('Unbekannt')
        ->and($service->detectBrowser('  '))->toBe(['browser' => 'Unbekannt', 'family' => 'Sonstige']);
});
