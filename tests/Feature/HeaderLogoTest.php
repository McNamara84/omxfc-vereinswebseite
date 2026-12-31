<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('the header logo is small and sharp', function (): void {
    $logo = public_path('images/einschlag/logo-mx14.webp');
    expect($logo)->toBeFile()->and(filesize($logo))->toBeLessThan(40_960);
    [$width, $height, $type] = getimagesize($logo);
    // Der Login zeigt das Logo 158 px breit, bei doppelter Pixeldichte also 316 Bildpunkte.
    expect($width)->toBeGreaterThanOrEqual(316)
        ->and($type)->toBe(IMAGETYPE_WEBP)
        ->and($width / $height)->toEqualWithDelta(606 / 239, 0.02);
    $image = imagecreatefromwebp($logo);
    // Die Filmlöcher am linken Rand sind durchsichtig.
    expect(imagecolorsforindex($image, imagecolorat($image, intdiv($width, 50), intdiv($height, 2)))['alpha'])->toBe(127);
});

test('every header uses the small logo', function (): void {
    $this->withoutVite();
    $this->get('/')->assertOk()->assertSee('images/einschlag/logo-mx14.webp', false);
    $this->get('/login')->assertOk()->assertSee('images/einschlag/logo-mx14.webp', false);
    $this->actingAs($this->actingMember())->get('/dashboard')->assertOk()
        ->assertSee('images/einschlag/logo-mx14.webp', false);

    foreach (File::allFiles(resource_path('views')) as $view) {
        expect($view->getContents())->not->toContain('LogoMX14.png');
    }
});
