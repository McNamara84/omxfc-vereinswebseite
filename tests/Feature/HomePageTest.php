<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('home page renders single main heading and primary sections', function (): void {
    $this->travelTo('2026-11-01');
    $response = $this->withoutVite()->get('/');
    $response->assertOk();
    $response->assertSeeText('Willkommen im Jahr 2556');
    $response->assertSeeText('Unsere Fanprojekte');
    $response->assertSeeText('Deine Vorteile als Mitglied');
    $response->assertSeeText('Letzte Rezensionen');
    $response->assertSeeText('Mitglied werden');
    $response->assertSeeText('Aktuelle Veranstaltung');
    $crawler = new Crawler($response->getContent());
    expect($crawler->filter('h1'))->toHaveCount(1);
});

test('home page shows key metrics and gallery', function (): void {
    $response = $this->withoutVite()->get('/');
    $response->assertOk();
    $response->assertSee('id="gallery"', false);
    $response->assertSeeText('Aktive Mitglieder');
    $response->assertSeeText('Rezensionen');
    $response->assertSeeText('Die Fans hinter den Romanen');
});

test('the hero follows the current year and the story year 530 years later', function (string $now, string $year, string $storyYear): void {
    $this->travelTo($now);
    $crawler = new Crawler($this->withoutVite()->get('/')->assertOk()->getContent());
    $digits = $crawler->filter('.mx-year span');
    expect($crawler->filter('h1')->attr('aria-label'))->toBe("Willkommen im Jahr {$storyYear}")
        ->and($digits->each(fn (Crawler $digit): array => [$digit->text(), $digit->attr('data-echo')]))
        ->toBe([[$storyYear, $year], [$year, $storyYear]])
        ->and($crawler->filter('.mx-caption')->text())->toContain("Waashton {$storyYear} n. Chr.");
})->with([
    'last minute of 2026' => ['2026-12-31 23:59:00', '2026', '2556'],
    'first minute of 2028' => ['2028-01-01 00:01:00', '2028', '2558'],
]);

test('login and dashboard use the same story year', function (): void {
    $this->travelTo('2028-01-01 00:01:00');
    $label = fn (string $url): string => (new Crawler($this->withoutVite()->get($url)->assertOk()->getContent()))
        ->filter('.mx-label')->reduce(fn (Crawler $node): bool => str_contains($node->text(), 'Waashton'))->text();
    expect($label('/login'))->toContain('2558');
    $this->actingMember();
    expect($label('/dashboard'))->toContain('2558');
});
