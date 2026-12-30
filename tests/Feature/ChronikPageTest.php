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

test('chronik page shows timeline sections and single main heading', function (): void {
    $response = $this->withoutVite()->get('/chronik');
    $response->assertOk();
    $response->assertSeeText('Chronik des Offiziellen MADDRAX Fanclub e. V.');
    $response->assertSee('aria-label="Meilensteine des Vereins"', false);
    $response->assertSee('aria-label="Nächstes Bild"', false);
    $response->assertSeeText('Heute');
    $response->assertSeeText('Arndt zum 2. Vorsitzenden gewählt');
    $response->assertSee('alt="Gründungsversammlung in Berlin 2023"', false);
    $response->assertSee('width="1600"', false);
    $response->assertSee('height="900"', false);
    $crawler = new Crawler($response->getContent());
    expect($crawler->filter('h1'))->toHaveCount(1);
});
