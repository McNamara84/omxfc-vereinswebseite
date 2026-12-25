<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\MaddraxikonApiException;
use App\Livewire\BelohnungenIndex;
use App\Models\Reward;
use App\Models\Team;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\RewardService;
use App\Services\Timeline\TimelineAccess;
use App\Services\Timeline\TimelineEditions;
use App\Services\Timeline\TimelineParser;
use App\Services\Timeline\TimelineWindow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;
use UnexpectedValueException;

pest()->extend(TestCase::class)->use(RefreshDatabase::class, CreatesUserWithRole::class);

beforeEach(function (): void {
    config(['bildersuche.ag_team_id' => null]);
    $this->withoutVite();
});

test('the offline import keeps issue references, alternatives and the bounds of the supplied articles', function (): void {
    $data = app(TimelineEditions::class)->snapshot('pending');
    expect($data['pages'])->toHaveCount(23)
        ->and($data['events'])->toHaveCount(356)
        ->and(array_filter($data['events'], fn ($e) => $e['world'] !== null))->toHaveCount(32)
        ->and(array_filter($data['events'], fn ($e) => $e['level'] === 1))->toHaveCount(10)
        ->and(array_filter($data['events'], fn ($e) => $e['day'] !== null))->toHaveCount(2)
        ->and(array_filter($data['events'], fn ($e) => $e['preview']))->toHaveCount(3);
    foreach ($data['events'] as $entry) {
        expect($data['pages'])->toHaveKey($entry['page'])
            ->and($entry['sources'])->not->toBeEmpty()
            ->and($entry['text'])->not->toContain('[[', '<small>', '&nbsp;')
            ->and($entry['title'])->not->toBeEmpty()
            ->and(TimelineWindow::anchor($entry))->toBeBetween(-3500000000, 1000);
    }
});

test('a pending release never leaks or charges even via the generic reward service', function (): void {
    $this->get('/zeitleiste/vorschau')->assertOk()->assertDontSee('Yucatán');
    $this->get('/zeitleiste')->assertRedirect(route('login'));
    $user = $this->actingMemberWithPoints(200);
    $this->get('/zeitleiste')->assertOk()->assertSee('in Prüfung')->assertDontSee('Yucatán');
    $this->get('/zeitleiste?entwurf=1')->assertForbidden();
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertForbidden();
    $this->get('/verwaltung/zeitleiste')->assertForbidden();
    $this->post('/verwaltung/zeitleiste', ['action' => 'publish'])->assertForbidden();
    $reward = Reward::where('slug', 'zeitleiste')->firstOrFail();
    expect(fn () => app(RewardService::class)->purchaseReward($user, $reward, 100))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('reward_purchases', 0);
});

test('AG edits are versioned and publication is explicit and restricted to the configured team', function (): void {
    $user = $this->actingMember();
    $ag = Team::factory()->create(['name' => 'AG Maddraxikon', 'personal_team' => false]);
    $ag->users()->attach($user, ['role' => Role::Mitglied->value]);
    $this->get('/verwaltung/zeitleiste')->assertForbidden();
    config(['bildersuche.ag_team_id' => $ag->id]);
    $this->get('/verwaltung/zeitleiste')->assertOk()->assertSee('Entwurf öffnen')->assertSee('3. Jahrhundert');
    $this->get('/zeitleiste?entwurf=1')->assertSee('Spoiler')->assertDontSee('Yucatán');
    $this->post('/zeitleiste/spoiler-bestaetigen?entwurf=1')->assertRedirect('/zeitleiste?entwurf=1');
    $this->get('/zeitleiste?entwurf=1')->assertOk()->assertSee('Yucatán')->assertSee('Unveröffentlichter Entwurf');
    $edition = app(TimelineEditions::class)->latest();
    $items = app(TimelineEditions::class)->snapshot('pending')['events'];
    $form = ['edition' => $edition->id, 'version' => 1, 'event' => array_key_first($items), 'action' => 'edit', 'title' => 'Kristall auf dem Mars', 'preview' => 1];
    $this->post('/verwaltung/zeitleiste', $form + ['level' => 4])->assertSessionHasErrors('level');
    $this->post('/verwaltung/zeitleiste', $form + ['level' => 1])->assertRedirect();
    $this->post('/verwaltung/zeitleiste', $form + ['level' => 1])->assertStatus(409);
    $this->get('/zeitleiste/vorschau')->assertDontSee('Kristall auf dem Mars');
    $publish = ['edition' => $edition->id, 'version' => 2, 'action' => 'publish'];
    $this->post('/verwaltung/zeitleiste', $publish)->assertSessionHasErrors('approve');
    $this->post('/verwaltung/zeitleiste', $publish + ['approve' => 1])->assertRedirect();
    $this->get('/verwaltung/zeitleiste')->assertSee('Freigegeben');
    $this->get('/zeitleiste/vorschau')->assertOk()->assertSee('Kristall auf dem Mars')->assertDontSee('Weltenwanderung')->assertDontSee('Shat');
    $this->get('/zeitleiste')->assertOk()->assertSee('Weltenwanderung');
    $this->post('/zeitleiste/freischalten', ['price' => 100, 'confirm' => 1])->assertSessionHasErrors('reward');
    $ag->users()->detach($user);
    $this->get('/zeitleiste')->assertDontSee('Weltenwanderung');
    $this->assertDatabaseCount('reward_purchases', 0);
});

test('one confirmed purchase unlocks all levels and refund immediately removes access', function (): void {
    DB::table('timeline_editions')->update(['status' => 'published']);
    $user = $this->actingMemberWithPoints(150);
    $this->get('/zeitleiste')->assertOk()->assertSee('100 Baxx')->assertDontSee('Weltenwanderung');
    $this->post('/zeitleiste/freischalten', ['price' => 100])->assertSessionHasErrors('confirm');
    $this->post('/zeitleiste/freischalten', ['price' => 50, 'confirm' => 1])->assertSessionHasErrors('reward');
    $this->post('/zeitleiste/freischalten', ['price' => 100, 'confirm' => 1])->assertRedirect('/zeitleiste');
    $this->post('/zeitleiste/freischalten', ['price' => 100, 'confirm' => 1])->assertSessionHasErrors('reward');
    $this->assertDatabaseCount('reward_purchases', 1);
    $this->get('/zeitleiste?q=Artus')->assertSee('Spoiler')->assertDontSee('Camlann');
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $this->assertDatabaseCount('timeline_preferences', 1);
    $reader = $this->get('/zeitleiste')->assertOk()->assertSee('Camlann');
    expect($reader->headers->get('Cache-Control'))->toContain('no-store', 'private');
    Livewire::test(BelohnungenIndex::class)->assertSee('Zur Zeitleiste');
    DB::table('reward_purchases')->update(['refunded_at' => now()]);
    $this->get('/zeitleiste')->assertDontSee('Camlann');
});

test('honorary access respects precision, search, paginated lists, details and empty months', function (): void {
    DB::table('timeline_editions')->update(['status' => 'published']);
    $user = $this->actingMember(Role::Ehrenmitglied);
    expect(app(TimelineAccess::class)->unlocked($user))->toBeTrue();
    $this->get('/verwaltung/zeitleiste')->assertForbidden();
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $this->get('/zeitleiste?stufe=jahrhundert&jahr=1000')->assertOk()->assertSee('10. Jahrhundert')->assertSee('um 906')->assertSee('9. Jahrhundert');
    $this->get('/zeitleiste?stufe=jahrhundert&jahr=301')->assertSee('2. Jahrhundert')->assertDontSee('Zurück zu 3. Jahrhundert');
    $this->get('/zeitleiste?stufe=jahr&jahr=-3490000000&seite=2&liste=1')->assertSee('Seite 2');
    $this->get('/zeitleiste?stufe=jahr&jahr=539')->assertSee('Nach dem 4. Oktober 539');
    $month = $this->get('/zeitleiste?stufe=monat&jahr=539&monat=10')->assertOk()
        ->assertSee('Camlann')->assertSee('Der Tod von König Artus')->assertDontSee('Nach dem 4. Oktober')->assertDontSee('Ohne Tag');
    $cards = $month->viewData('cards');
    expect($cards)->toHaveCount(2);
    $this->get('/zeitleiste?ereignis='.array_key_first($cards))->assertOk()->assertSee('oldid=125301')->assertSee('CC BY 4.0')->assertSee('Zum Monat');
    $this->get('/zeitleiste?ereignis=00000000000000000000')->assertNotFound();
    $this->get('/zeitleiste?stufe=monat&jahr=539&monat=11')->assertSee('kein genaues Tagesdatum')->assertSee('Zum Jahr');
    $this->get('/zeitleiste?stufe=jahr&jahr=2557')->assertOk()->assertSee('noch keine Einträge');
    $this->get('/zeitleiste?q=MX178')->assertOk()->assertSee('Camlann');
    $this->get('/zeitleiste?q=Harmakh')->assertSee('Die Dinosaurier überleben')->assertSee('Harmakh-Welt');
    $this->get('/zeitleiste?q=abcxyz')->assertSee('Kein Treffer');
    foreach (['jahr=0', 'jahr=2558', 'jahr=-3500000001', 'monat=13', 'auswahl[]=1', 'stufe=abenteuer'] as $query) {
        $this->get('/zeitleiste?'.$query)->assertRedirect('/zeitleiste')->assertSessionHasErrors('timeline');
    }
});

test('wiki reader keeps precision, signed centuries, complete citations and branches', function (): void {
    $source = <<<'WIKI'
== 4,6 Mrd. Jahre v. Chr. ==
* Früher. <small>([[Quelle:MX1|MX 1]])</small>
== 3,49 Mrd. Jahre v. Chr. ==
=== Dritte Kriegszeit ===
* [[Gilam'esh]] reist. <small>([[Quelle:MX1|MX&nbsp;1]])</small> Zweiter Satz. <small>([[Quelle:MX2|MX 2]], [[Quelle:MX1|MX 1]])</small>
== 65 Mio. Jahre v. Chr. ==
{{Alternative Zeitlinie
|Alternative Handlung = [[Harmakh-Welt]] - Die [[Sauroide]]n. <small>([[Quelle:MX506|MX 506]])</small>}}
== 6. Jahrhundert v. Chr. ==
* Tempel. <small>([[Quelle:DA001|DA 1]])</small>
== ca. 89.306 v. Chr. ==
* [[Britana|Britannien]]. <small>([[Quelle:HC021|HC 21]])</small>
== 539 ==
=== 04. Oktober ===
* Artus. <small>([[Quelle:MX178|MX 178]])</small>
=== Nach dem 4. Oktober ===
* Merlin. <small>([[Quelle:MX178|MX 178]])</small>
== 1000 ==
{{Alternative Zeitlinie
|Alternative Handlung = [[Wasser-Welt]]
* Am Ende. <small>([[Quelle:MX99|MX 99]])</small>
}}
== 1001 ==
* Später. <small>([[Quelle:MX100|MX 100]])</small>
WIKI;
    $events = array_values((new TimelineParser)->parse(12, 'In grauer Vorzeit', $source));
    expect($events)->toHaveCount(7)
        ->and($events[0]['year'])->toBe(-3490000000)
        ->and($events[0]['text'])->toBe("Gilam'esh reist. Zweiter Satz.")
        ->and($events[0]['sources'])->toBe(['MX 1', 'MX 2'])
        ->and($events[1]['year'])->toBe(-65000000)
        ->and($events[1]['world'])->toBe('Harmakh-Welt')
        ->and($events[2]['year'])->toBeNull()
        ->and($events[2]['world'])->toBeNull()
        ->and($events[2]['century'])->toBe(-6)
        ->and($events[3]['year'])->toBe(-89306)
        ->and($events[3]['text'])->toBe('Britannien.')
        ->and($events[4]['day'])->toBe(4)
        ->and($events[5]['day'])->toBeNull()
        ->and($events[6]['world'])->toBe('Wasser-Welt')
        ->and(array_map(TimelineParser::century(...), [-101, -100, -1, 1, 100, 101]))->toBe([-2, -1, -1, 1, 1, 2]);
});

test('unsupported sources fail closed', function (string $content): void {
    expect(fn () => (new TimelineParser)->parse(1, 'In grauer Vorzeit', $content))->toThrow(UnexpectedValueException::class);
})->with([
    '* Unklare Zeit', '== 0 ==', '== unbekannt ==', "== 123 ==\n* Ohne Beleg",
    "== 539 ==\n=== 31. Februar ===", "== 800 ==\n", "== 888 ==\n** Unbekannt",
]);

test('a sync queues only complete revisions, preserves editorial decisions and leaves the current release intact', function (): void {
    $editions = app(TimelineEditions::class);
    $this->artisan('zeitleiste:sync')->expectsOutputToContain('wartet')->assertSuccessful();
    $snapshot = $editions->snapshot('pending');
    $article = "== 3,5 Mrd. Jahre v. Chr. ==\n* ".reset($snapshot['events'])['text'].' <small>([[Quelle:MX267|MX 267]])</small>';
    $source = ['pages' => [5941 => $snapshot['pages'][5941]], 'events' => array_slice($snapshot['events'], 0, 10, true)];
    DB::table('timeline_editions')->update(['status' => 'published', 'snapshot' => json_encode($source, JSON_THROW_ON_ERROR)]);
    Http::fake(['de.maddraxikon.com/*' => function ($request) use ($article) {
        $pages = [];
        foreach (explode('|', $request['titles']) as $title) {
            $pages[] = $title === 'In grauer Vorzeit' ? [
                'title' => $title, 'pageid' => 5941,
                'revisions' => [['revid' => 200000, 'slots' => ['main' => ['content' => $article]]]],
            ] : ['title' => $title, 'missing' => true];
        }

        return Http::response(['query' => ['pages' => $pages]]);
    }]);
    $this->artisan('zeitleiste:sync --dry-run')->expectsOutputToContain('Kein Entwurf')->assertSuccessful();
    $this->assertDatabaseCount('timeline_editions', 1);
    $this->artisan('zeitleiste:sync')->expectsOutputToContain('zur Prüfung')->assertSuccessful();
    $candidate = $editions->snapshot('pending');
    expect($candidate['events'])->toHaveCount(1)
        ->and(reset($candidate['events'])['title'])->toBe('Der schwarze Kristall trifft den Mars')
        ->and($editions->snapshot())->toBe($source);
    $user = $this->actingMember();
    $ag = Team::factory()->create(['personal_team' => false]);
    $ag->users()->attach($user, ['role' => Role::Mitglied->value]);
    config(['bildersuche.ag_team_id' => $ag->id]);
    $id = $editions->latest()->id;
    $this->get('/verwaltung/zeitleiste?changes=1')->assertSee('Entfallene Einträge');
    $this->post('/verwaltung/zeitleiste', ['edition' => $id, 'version' => 1, 'action' => 'publish', 'approve' => 1])->assertSessionHasErrors('edition');
    $this->post('/verwaltung/zeitleiste', ['edition' => $id, 'version' => 1, 'action' => 'reject', 'reason' => 'Korrektur nötig'])->assertRedirect();
    $this->artisan('zeitleiste:sync')->expectsOutputToContain('unverändert')->assertSuccessful();
    $this->artisan('zeitleiste:sync --retry')->expectsOutputToContain('zur Prüfung')->assertSuccessful();
    expect($editions->snapshot())->toBe($source);
    $this->assertDatabaseCount('timeline_editions', 3);
});

test('API refuses malformed and incomplete article batches', function (array $pages): void {
    Http::fake(['de.maddraxikon.com/*' => Http::response(['query' => ['pages' => $pages]])]);
    expect(fn () => app(MaddraxikonApiClient::class)->timelineArticles(['1. Jahrhundert']))->toThrow(MaddraxikonApiException::class);
})->with([
    'missing response' => [[]],
    'unexpected title' => [[['title' => 'Wrong']]],
    'no content' => [[['title' => '1. Jahrhundert', 'pageid' => 1]]],
]);

test('a missing wiki page cannot erase a published edition', function (): void {
    DB::table('timeline_editions')->update(['status' => 'published']);
    $client = $this->mock(MaddraxikonApiClient::class);
    $client->shouldReceive('timelineArticles')->once()->andReturn([]);
    expect(fn () => app(TimelineEditions::class)->sync($client, new TimelineParser, false, false))->toThrow(RuntimeException::class, 'Zeitartikel fehlt');
    $this->assertDatabaseCount('timeline_editions', 1);
});

test('epoch arrows keep ten cards, zoom follows the selected date and only populated centuries are visited', function (): void {
    $events = app(TimelineEditions::class)->snapshot('pending')['events'];
    $reader = new TimelineWindow;
    $epoch = $reader->build($events, []);
    expect($epoch['navigation']['prev'])->toBeNull()->and($epoch['cards'])->toHaveCount(10);
    for ($i = 1; $i < 10; $i++) {
        $epoch = $reader->build($events, $epoch['navigation']['next']['params']);
        expect($epoch['index'])->toBe($i)->and($epoch['cards'])->toHaveCount(10);
    }
    expect($epoch['navigation']['next'])->toBeNull()
        ->and($epoch['zoom']['jahr']['jahr'])->toBe(906);
    $century = $reader->build($events, ['stufe' => 'jahrhundert', 'jahr' => 901]);
    expect($century['zoom']['jahr']['jahr'])->toBe(906)
        ->and($century['navigation']['next'])->toBeNull();
    $empty = $reader->build($events, ['stufe' => 'jahrhundert', 'jahr' => 201]);
    expect($empty['cards'])->toBeEmpty()
        ->and($empty['navigation']['prev']['name'])->toBe('2. Jahrhundert')
        ->and($empty['navigation']['next']['name'])->toBe('4. Jahrhundert');
    $year = $reader->build($events, ['stufe' => 'jahr', 'jahr' => 539]);
    expect($year['zoom']['monat']['monat'])->toBe(10);
    $month = $reader->build($events, ['stufe' => 'monat', 'jahr' => 539, 'monat' => 9]);
    expect($month['navigation']['next']['name'])->toBe('Oktober 539');
    $page = $reader->build($events, ['stufe' => 'jahr', 'jahr' => -3490000000, 'seite' => 3]);
    $selected = array_key_first($page['cards']);
    expect($reader->build($events, ['stufe' => 'jahr', 'jahr' => -3490000000, 'auswahl' => $selected])['page'])->toBe(3);
});

test('removing an entry requires explicit additional approval and retains the previous release', function (): void {
    $user = $this->actingMember();
    $ag = Team::factory()->create(['personal_team' => false]);
    $ag->users()->attach($user, ['role' => Role::Mitglied->value]);
    config(['bildersuche.ag_team_id' => $ag->id]);
    $editions = app(TimelineEditions::class);
    DB::table('timeline_editions')->update(['status' => 'published']);
    $candidate = $editions->snapshot();
    array_pop($candidate['events']);
    $id = DB::table('timeline_editions')->insertGetId(['status' => 'pending', 'snapshot' => json_encode($candidate, JSON_THROW_ON_ERROR)]);
    $payload = ['edition' => $id, 'version' => 1, 'action' => 'publish', 'approve' => 1];
    $this->post('/verwaltung/zeitleiste', $payload)->assertSessionHasErrors('removals');
    expect($editions->snapshot()['events'])->toHaveCount(356);
    $this->post('/verwaltung/zeitleiste', $payload + ['removals' => 1])->assertRedirect();
    expect($editions->snapshot()['events'])->toHaveCount(355)
        ->and($editions->snapshot('archived')['events'])->toHaveCount(356)
        ->and($editions->latest()->reviewed_by)->toBe($user->id);
});
