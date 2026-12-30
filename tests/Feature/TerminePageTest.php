<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Meeting;
use App\Services\MeetingScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    // The migration creates four default meetings.
    Meeting::query()->delete();
});

test('termine page shows calendar sections and single main heading', function (): void {
    $response = $this->withoutVite()->get('/termine');
    $response->assertOk();
    $response->assertSeeText('Termine');
    $response->assertSeeText('Die Google-Termine sind derzeit nicht verfügbar');
    $response->assertSeeText('Vereinskalender');
    $response->assertSeeText('In Google Kalender öffnen');
    $response->assertSee('href="'.route('arbeitsgruppen').'"', false);
    $response->assertDontSee('href="'.route('arbeitsgruppen.index').'"', false);
    $crawler = new Crawler($response->getContent());
    expect($crawler->filter('h1'))->toHaveCount(1)
        ->and($crawler->filter('iframe'))->toHaveCount(0)
        ->and($crawler->filter('a[href*="calendar.google.com"][rel~="noreferrer"]'))->toHaveCount(1);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'calendar.google.com'));
});

test('only the scheduler fetches the public feed and the agenda respects exceptions, times and privacy', function (): void {
    $this->travelTo(now()->setDate(2026, 3, 26)->startOfDay());
    $feed = <<<'ICAL'
BEGIN:VCALENDAR
VERSION:2.0
BEGIN:VEVENT
UID:series
SUMMARY:Stammtisch
DTSTART;TZID=Europe/Berlin:20260326T190000
DTEND;TZID=Europe/Berlin:20260326T200000
RRULE:FREQ=WEEKLY;COUNT=4
EXDATE;TZID=Europe/Berlin:20260409T190000
END:VEVENT
BEGIN:VEVENT
UID:series
RECURRENCE-ID;TZID=Europe/Berlin:20260402T190000
SUMMARY:Verschoben
DTSTART:20260403T180000Z
DTEND:20260403T190000Z
END:VEVENT
BEGIN:VEVENT
UID:cancelled
STATUS:CANCELLED
SUMMARY:Abgesagt
DTSTART:20260328T120000Z
END:VEVENT
BEGIN:VEVENT
UID:private
CLASS:PRIVATE
SUMMARY:Interner Eintrag
DTSTART:20260328T120000Z
END:VEVENT
BEGIN:VEVENT
UID:fest
DTSTART;VALUE=DATE:20260327
DTEND;VALUE=DATE:20260329
SUMMARY:Fantreffen <b>mit Lesung</b>
LOCATION:Potsdam
DESCRIPTION:Vertraulicher Text
ATTENDEE:mailto:privat@example.org
END:VEVENT
END:VCALENDAR
ICAL;
    Http::fake(['calendar.google.com/*' => Http::response($feed)]);

    $this->artisan('calendar:refresh')->assertSuccessful();
    $page = $this->get('/termine')->assertOk()
        ->assertSeeTextInOrder(['März 2026', 'Donnerstag, 26.03.2026', 'Stammtisch', 'Fantreffen', 'Potsdam', 'April 2026', 'Verschoben', 'Stammtisch'])
        ->assertSee('Fantreffen <b>mit Lesung</b>')
        ->assertDontSee('<b>mit Lesung</b>', false)
        ->assertDontSee('Abgesagt')->assertDontSee('Interner Eintrag')
        ->assertDontSee('Vertraulicher Text')->assertDontSee('privat@example.org')
        ->assertDontSee('2026-04-02')->assertDontSee('2026-04-09')
        ->assertSee('2026-03-26T19:00:00+01:00')->assertSee('2026-04-16T19:00:00+02:00')
        ->assertSee('2026-04-03T20:00:00+02:00')
        ->assertSee('datetime="2026-03-28"', false)->assertDontSee('datetime="2026-03-29"', false);
    expect((new Crawler($page->getContent()))->filter('.mx-agenda li'))->toHaveCount(4);

    $this->travel(21)->hours();
    $this->get('/termine')->assertOk()->assertDontSee('2026-03-26T19:00:00')->assertSeeText('Potsdam');
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/public/basic.ics')
        && ! $request->hasHeader('Cookie') && ! $request->hasHeader('X-Forwarded-For'));
});

test('failed updates preserve the last good agenda for at most 24 hours', function (): void {
    $this->travelTo(now()->setDate(2026, 12, 26)->startOfDay());
    Http::fake(['calendar.google.com/*' => Http::sequence()
        ->push("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:test\r\nDTSTART:20261230T180000Z\r\nSUMMARY:Lesung\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n")
        ->push('Fehler', 503)->push('<html>kein Kalender</html>')->pushFailedConnection()
        ->push("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n")
        ->push("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nX-TEXT:".str_repeat('x', 2_000_000)."\r\nEND:VCALENDAR\r\n")]);

    $this->artisan('calendar:refresh')->assertSuccessful();
    $this->travel(31)->minutes();
    foreach (range(1, 5) as $attempt) {
        $this->artisan('calendar:refresh')->assertFailed();
        $this->get('/termine')->assertOk()->assertSeeText('möglicherweise veraltet')->assertSeeText('Lesung');
    }
    $this->travel(24)->hours();
    $this->get('/termine')->assertOk()->assertDontSeeText('Lesung')->assertSeeText('derzeit nicht verfügbar');
});

test('an empty calendar is distinguished from a failed fetch', function (): void {
    Http::fake(['calendar.google.com/*' => Http::response("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nEND:VCALENDAR\r\n")]);
    $this->artisan('calendar:refresh')->assertSuccessful();
    $this->get('/termine')->assertOk()->assertSeeText('keine öffentlichen Termine')->assertDontSeeText('nicht verfügbar');
});

test('online meetings stay visible when Google is unavailable and expose no internal details', function (): void {
    $this->travelTo('2026-12-30 12:00');
    $meeting = Meeting::factory()->everyNWeeks(4, '2026-12-29')->create([
        'title' => 'AG Fanhörbücher', 'time_from' => '19:00', 'time_to' => '20:00',
        'zoom_url' => 'https://zoom.example/geheim', 'rhythm_note' => 'Interner Hinweis',
    ]);
    Meeting::factory()->monthlyDayOfMonth(3)->inactive()->create(['title' => 'Ruhende AG']);
    Meeting::factory()->noteOnly()->create(['title' => 'Treffen ohne Termin']);

    $page = $this->get('/termine')->assertOk()
        ->assertSeeText('Die Google-Termine sind derzeit nicht verfügbar')
        ->assertSeeTextInOrder(['Januar 2027', 'Dienstag, 26.01.2027', 'AG Fanhörbücher', 'Februar 2027', '23.02.2027'])
        ->assertDontSeeText('29.12.2026')
        ->assertDontSeeText('Ruhende AG')->assertDontSeeText('Treffen ohne Termin')
        ->assertDontSee('zoom.example')->assertDontSeeText('Interner Hinweis');
    $first = (new Crawler($page->getContent()))->filter('.mx-agenda li time')->attr('datetime');
    expect($first)->toBe(app(MeetingScheduleService::class)->nextOccurrence($meeting)->toAtomString());
});

test('the managed meeting replaces its Google entry on the same day only', function (): void {
    $this->travelTo('2026-12-30 12:00');
    Meeting::factory()->everyNWeeks(2, '2026-01-13')->create([
        'title' => 'CHATDRAX 2.0 - Der MADDRAX-Online-Stammtisch', 'time_from' => '20:00', 'time_to' => null,
    ]);
    $event = fn (string $uid, string $title, string $start): string => "BEGIN:VEVENT\r\nUID:{$uid}\r\nSUMMARY:{$title}\r\n{$start}\r\nEND:VEVENT\r\n";
    Http::fake(['calendar.google.com/*' => Http::response("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n"
        .$event('same', 'CHATDRAX', 'DTSTART;TZID=Europe/Berlin:20270112T193000')
        .$event('moved', 'CHATDRAX', 'DTSTART;TZID=Europe/Berlin:20270113T193000')
        .$event('special', 'CHATDRAX Sondertreffen', 'DTSTART;TZID=Europe/Berlin:20270115T200000')
        .$event('other', 'Lesung', 'DTSTART;TZID=Europe/Berlin:20270112T180000')
        .$event('allday', 'CHATDRAX', 'DTSTART;VALUE=DATE:20270126')
        ."END:VCALENDAR\r\n")]);
    $this->artisan('calendar:refresh')->assertSuccessful();

    $page = $this->get('/termine')->assertOk();
    $entries = (new Crawler($page->getContent()))->filter('.mx-agenda')->first()->filter('li')
        ->each(fn (Crawler $item): string => $item->filter('time')->attr('datetime').' '.$item->filter('h3')->text());
    expect($entries)->toBe([
        '2027-01-12T18:00:00+01:00 Lesung',
        '2027-01-12T20:00:00+01:00 CHATDRAX 2.0 - Der MADDRAX-Online-Stammtisch',
        '2027-01-13T19:30:00+01:00 CHATDRAX',
        '2027-01-15T20:00:00+01:00 CHATDRAX Sondertreffen',
        '2027-01-26 CHATDRAX',
        '2027-01-26T20:00:00+01:00 CHATDRAX 2.0 - Der MADDRAX-Online-Stammtisch',
    ]);
});

test('a meeting past midnight stays listed until it ends', function (): void {
    Meeting::factory()->everyNWeeks(4, '2026-12-30')->create(['title' => 'Nachtlesung', 'time_from' => '23:00', 'time_to' => '00:30']);
    $this->travelTo('2026-12-31 00:15');
    $this->get('/termine')->assertOk()->assertSee('2026-12-30T23:00:00+01:00')->assertSee('2026-12-31T00:30:00+01:00');
    $this->travelTo('2026-12-31 00:31');
    $this->get('/termine')->assertOk()->assertDontSee('2026-12-30T23:00:00+01:00')->assertSeeText('Nachtlesung');
});
