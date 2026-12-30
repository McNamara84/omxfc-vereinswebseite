<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    Config::set('app.testing_minimal_layout', true);
});

test('ehrenmitglieder page shows single main heading and context panels', function (): void {
    $response = $this->withoutVite()->get('/ehrenmitglieder');
    $response->assertOk();
    $response->assertSeeText('Ehrenmitglieder');
    $response->assertSeeText('Warum Ehrenmitglieder?');
    $response->assertSeeText('Bezug zur Community');
    $response->assertSeeText('Michael Edelbrock');
    $response->assertSeeText('Lucy Guth');
    $response->assertSeeText('2021 erhielt er den Leserpreis „Goldene Taratze“');
    $response->assertSee('alt="Michael Edelbrock"', false);
    $crawler = new Crawler($response->getContent());
    expect($crawler->filter('h1'))->toHaveCount(1);
});

test('honorary member images stay below 200 KB and use portable file names', function (): void {
    $files = glob(public_path('images/ehrenmitglieder/*'));
    expect($files)->toHaveCount(6);
    foreach ($files as $file) {
        expect(basename($file))->toMatch('/^[a-z0-9-]+\.webp$/')
            ->and(filesize($file))->toBeLessThanOrEqual(204_800);
    }
});

test('every honorary member image exists and declares its real size', function (): void {
    $images = new Crawler($this->withoutVite()->get('/ehrenmitglieder')->getContent())->filter('.mx-ehrenmitglieder article img');
    expect($images)->toHaveCount(6);
    $images->each(function (Crawler $image): void {
        $path = public_path(ltrim((string) parse_url((string) $image->attr('src'), PHP_URL_PATH), '/'));
        expect($path)->toBeFile();
        [$width, $height] = getimagesize($path);
        expect([(int) $image->attr('width'), (int) $image->attr('height')])->toBe([$width, $height]);
    });
});
