<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(PhotoGalleryPageTestFixtures::class);

beforeEach(function (): void {
    config(['services.nextcloud.links' => ['2026' => 'https://cloud.maddrax-fanclub.de/s/fotos2026Token', '2025' => 'https://cloud.maddrax-fanclub.de/s/jnGa6sEecKa3fiX', '2024' => 'https://cloud.maddrax-fanclub.de/s/tztWY5ML5XMRWPw', '2023' => 'https://cloud.maddrax-fanclub.de/s/jjpfnJbgStE8LcQ']]);
});

test('photo gallery page shows context and year overview', function (): void {
    Http::fake(['https://cloud.maddrax-fanclub.de/public.php/dav/files/fotos2026Token/' => Http::response($this->propfindResponse('fotos2026Token', ['Foto1.jpg', 'Foto2.jpg']), 207), 'https://cloud.maddrax-fanclub.de/public.php/dav/files/jnGa6sEecKa3fiX/' => Http::response($this->propfindResponse('jnGa6sEecKa3fiX', ['Foto1.jpg']), 207), 'https://cloud.maddrax-fanclub.de/public.php/dav/files/tztWY5ML5XMRWPw/' => Http::response($this->propfindResponse('tztWY5ML5XMRWPw', ['Foto1.jpg']), 207), 'https://cloud.maddrax-fanclub.de/public.php/dav/files/jjpfnJbgStE8LcQ/' => Http::response($this->propfindResponse('jjpfnJbgStE8LcQ', ['Foto1.jpg']), 207)]);
    $this->actingAs($this->actingMember());
    $response = $this->withoutVite()->get('/fotogalerie');
    $response->assertOk();
    $response->assertSeeText('Fotogalerie');
    $response->assertSeeText('Galerieansicht');
    $response->assertSeeText('Jahre im Überblick');
    $response->assertSeeText('Hinweise zur Galerie');
    $response->assertSeeText('Fotos 2026');
    $response->assertSeeText('Fotos 2025');
    $response->assertSeeText('5 Bilder');
});

test('gallery uses previews instead of originals', function (): void {
    config(['services.nextcloud.links' => ['2026' => 'https://cloud.maddrax-fanclub.de/s/fotos2026Token']]);
    Http::fake(['https://cloud.maddrax-fanclub.de/public.php/dav/files/fotos2026Token/' => Http::response($this->propfindResponse('fotos2026Token', ['Foto1.jpg', 'Foto2.jpg']), 207)]);
    $page = new Crawler($this->actingAs($this->actingMember())->withoutVite()->get('/fotogalerie')->assertOk()->getContent());
    $preview = fn (int $photo, int $size): string => "https://cloud.maddrax-fanclub.de/index.php/apps/files_sharing/publicpreview/fotos2026Token?file=%2FFoto{$photo}.jpg&x={$size}&y={$size}&a=true";
    $original = fn (int $photo): string => "https://cloud.maddrax-fanclub.de/public.php/dav/files/fotos2026Token/Foto{$photo}.jpg";
    expect($page->filter('.thumbnail')->extract(['src', 'data-large', 'data-original']))->toBe([
        [$preview(1, 256), $preview(1, 1024), $original(1)],
        [$preview(2, 256), $preview(2, 1024), $original(2)],
    ])
        ->and($page->filter('.main-image')->attr('src'))->toBe($preview(1, 1024))
        ->and($page->filter('img[src*="/public.php/dav/files/"]'))->toHaveCount(0);
});

test('download link points to the original', function (): void {
    config(['services.nextcloud.links' => ['2026' => 'https://cloud.maddrax-fanclub.de/s/fotos2026Token', '2025' => 'https://cloud.maddrax-fanclub.de/s/leer']]);
    Http::fake([
        'https://cloud.maddrax-fanclub.de/public.php/dav/files/fotos2026Token/' => Http::response($this->propfindResponse('fotos2026Token', ['Foto1.jpg']), 207),
        '*' => Http::response('', 404),
    ]);
    $page = new Crawler($this->actingAs($this->actingMember())->withoutVite()->get('/fotogalerie')->assertOk()->getContent());
    $link = $page->filter('[data-testid="gallery-original-link"]');
    expect($link)->toHaveCount(1)
        ->and(trim($link->text()))->toBe('Original herunterladen')
        ->and($link->attr('href'))->toBe('https://cloud.maddrax-fanclub.de/public.php/dav/files/fotos2026Token/Foto1.jpg')
        ->and($page->filter('.main-image'))->toHaveCount(2);
});
