<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('ensure blade icons manifest throws when cache generation fails', function (): void {
    $reflection = new \ReflectionClass(TestCase::class);
    $readyProperty = $reflection->getProperty('bladeIconsManifestReady');
    $ensureMethod = $reflection->getMethod('ensureBladeIconsManifest');
    // Ein leeres Verzeichnis genügt. Das echte Manifest lesen auch parallele Prozesse.
    $bootstrapPath = app()->bootstrapPath();
    app()->useBootstrapPath(storage_path('framework/testing/ohne-icon-manifest'));
    $readyProperty->setValue(null, false);
    Artisan::shouldReceive('call')->once()->with('icons:cache')->andReturn(1);
    Artisan::shouldReceive('output')->once()->andReturn('icons:cache failed');
    try {
        $ensureMethod->invoke($this);
        $this->fail('Expected ensureBladeIconsManifest() to throw when icons:cache fails.');
    } catch (\RuntimeException $exception) {
        expect($exception->getMessage())->toContain('icons:cache failed')
            ->and($readyProperty->getValue())->toBeFalse();
    } finally {
        $readyProperty->setValue(null, false);
        app()->useBootstrapPath($bootstrapPath);
    }
});
