<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Team;
use App\Models\Veranstaltung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('the sitemap is generated for APP_URL and only includes canonical public pages', function (): void {
    config(['app.url' => 'https://maddrax-fanclub.de/']);
    $public = Team::factory()->create(['name' => 'AG Test', 'personal_team' => false, 'email' => 'test@example.org']);
    $event = Veranstaltung::create(['status' => 'entwurf', 'slug' => 'vorschau', 'titel' => 'Vorschau']);

    $this->artisan('sitemap:generate', ['--expected-url' => 'https://test.maddrax-fanclub.de'])->assertFailed();
    $this->artisan('sitemap:generate', ['--expected-url' => 'https://maddrax-fanclub.de'])->assertSuccessful();
    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertDontSee('localhost')->assertDontSee('/dashboard')->assertDontSee('/hoerbuecher')
        ->assertDontSee('/veranstaltungen/aktuell')->assertDontSee('/veranstaltungen/vorschau');
    $xml = simplexml_load_string($response->getContent());
    $urls = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
    expect($urls)->toContain('https://maddrax-fanclub.de/', 'https://maddrax-fanclub.de/impressum',
        'https://maddrax-fanclub.de/termine', 'https://maddrax-fanclub.de/mitglied-werden',
        'https://maddrax-fanclub.de/zeitleiste/vorschau',
        'https://maddrax-fanclub.de/arbeitsgruppen/'.$public->id.'/kontakt',
        'https://maddrax-fanclub.de/veranstaltungen/maddrax-fantreffen-2026')
        ->and(array_unique($urls))->toHaveCount(count($urls));

    $event->update(['status' => 'veroeffentlicht']);
    $this->artisan('sitemap:generate')->assertSuccessful();
    $this->get('/sitemap.xml')->assertSee('https://maddrax-fanclub.de/veranstaltungen/vorschau');
    config(['app.url' => 'https://test.maddrax-fanclub.de']);
    $this->get('/sitemap.xml')->assertSee('https://test.maddrax-fanclub.de/termine')
        ->assertDontSee('https://maddrax-fanclub.de/');
});
