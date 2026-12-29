<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('impressum page shows register information', function (): void {
    $this->get('/impressum')->assertOk()->assertSee('Registernummer VR 9677')->assertSee('Vereinsregister');
});

test('datenschutz page highlights legal basis and rights', function (): void {
    $this->get('/datenschutz')->assertOk()->assertSee('Rechtsgrundlage der Verarbeitung')->assertSee('Art. 6 Abs. 1 lit. b DSGVO', false)->assertSee('Beschwerderecht bei einer Aufsichtsbehörde')->assertSee('Datensicherheit');
});

test('privacy notice covers the actual services, contacts and retention periods', function (): void {
    config(['content.kontakt.email' => 'kontakt@example.org', 'session.lifetime' => 77]);
    $page = $this->get('/datenschutz')->assertOk()
        ->assertSee('mailto:kontakt@example.org')->assertDontSee('gmail.com')
        ->assertSeeText('netcup GmbH, Emmy-Noether-Straße 10, 76131 Karlsruhe')
        ->assertSeeText('nach 14 Tagen gelöscht')->assertSeeText('77 Minuten')
        ->assertSeeText('Handynummer')->assertSeeText('Wie hast du von uns erfahren?')
        ->assertSeeText('Passwort-Hash')->assertSeeText('Jahresbeitrags')
        ->assertSeeText('Kassenwart und Administration')
        ->assertSeeText('Browserfamilie')->assertSeeText('Kartenkacheln')->assertSeeText('Nominatim')
        ->assertSeeText('Suche im Kompendium')->assertSeeText('Die Suchstatistik speichert ausschließlich Tageszähler')
        ->assertSeeText('weder Suchtexte noch Konto-IDs')->assertDontSeeText('Suchanfragen nach Mitglied filtern')
        ->assertSeeText('Postleitzahl und Land')->assertSeeText('OpenStreetMap')
        ->assertSeeText('Arbeitsgruppe')->assertSeeText('Veranstaltungen')->assertSeeText('PayPal')
        ->assertSeeText('Wenn du Baxx kaufst')->assertSeeText('Im Kassenbuch steht die Kaufnummer und nicht dein Name.')
        ->assertSeeText('Google Kalender')->assertSeeText('Zoom')->assertSeeText('Vereinsnewsletter')
        ->assertSeeText('Cookies')->assertSeeText('IP-Hash')->assertSeeText('Konto-ID mit der Antwort')
        ->assertSeeText('Maddraxikon')->assertSeeText('Feedback zur Vereinswebsite')
        ->assertSeeText('Widerspruch nach Art. 21 DSGVO');

    $this->get('/impressum')->assertSee('mailto:kontakt@example.org');
    $document = new Crawler($page->getContent());
    foreach ($document->filter('.mx-document a[href^="#"]')->extract(['href']) as $target) {
        expect($document->filter($target))->toHaveCount(1);
    }
});
