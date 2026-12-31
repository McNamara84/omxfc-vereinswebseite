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
use App\Services\Timeline\TimelineExpansion2012;
use App\Services\Timeline\TimelineExpansion2516;
use App\Services\Timeline\TimelineExpansion2556;
use App\Services\Timeline\TimelineParser;
use App\Services\Timeline\TimelineWindow;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;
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
    expect($data['pages'])->toHaveCount(514)
        ->and($data['events'])->toHaveCount(7456)
        ->and(array_filter($data['events'], fn ($e) => $e['world'] !== null))->toHaveCount(347)
        ->and(array_filter($data['events'], fn ($e) => $e['level'] === 1))->toHaveCount(10)
        ->and(array_filter($data['events'], fn ($e) => $e['day'] !== null))->toHaveCount(1429)
        ->and(array_filter($data['events'], fn ($e) => $e['year'] === 2012))->toHaveCount(153)
        ->and(array_filter($data['events'], fn ($e) => $e['year'] === 2516))->toHaveCount(132)
        ->and(array_filter($data['events'], fn ($e) => $e['year'] === 2556))->toHaveCount(158)
        ->and(array_filter($data['events'], fn ($e) => $e['sources'] === ['Maddraxikon']))->toHaveCount(25)
        ->and(array_filter($data['events'], fn ($e) => $e['preview']))->toHaveCount(3);
    $titles = app(TimelineEditions::class)->titles();
    expect(array_values(array_intersect($titles, array_column($data['pages'], 'title'))))->toBe(array_column($data['pages'], 'title'))
        ->and($titles)->toContain('11. Jahrhundert', '1901', '1904', '2012', '21. Jahrhundert', '26. Jahrhundert', '2556')->not->toContain('2557')
        ->and(array_diff(range(2013, 2556), $titles))->toBeEmpty()
        ->and(array_diff(range(2517, 2556), array_column($data['events'], 'year')))->toBeEmpty();
    foreach ($data['events'] as $id => $entry) {
        expect($data['pages'])->toHaveKey($entry['page'])
            ->and($id)->toBe(substr(hash('sha256', $entry['page']."\n".$entry['world']."\n".$entry['text']), 0, 20))
            ->and($entry['sources'])->not->toBeEmpty()
            ->and($entry['text'])->not->toContain('[[', '<small>', '&nbsp;', '<ref>')
            ->and($entry['title'])->not->toBeEmpty()
            ->and($entry['level'])->toBeBetween(1, $entry['year'] === null ? 2 : ($entry['day'] === null ? 3 : 4))
            ->and(TimelineWindow::anchor($entry))->toBeBetween(-3500000000, 2556);
    }
});

test('upgrading a published edition preserves its active content and custom milestones until approval', function (): void {
    $base = File::json(database_path('data/timeline-703.json'));
    $first = array_key_first($base['events']);
    $second = array_keys($base['events'])[1];
    $base['events'][$first]['title'] = 'Von der AG geändert';
    $base['events'][$first]['level'] = 2;
    $base['events'][$second]['level'] = 1;
    DB::table('timeline_editions')->update(['status' => 'published', 'snapshot' => json_encode($base, JSON_THROW_ON_ERROR)]);
    $migration = require database_path('migrations/2026_12_26_130000_extend_timeline_to_2012.php');
    $migration->up();
    $editions = app(TimelineEditions::class);
    $pending = $editions->snapshot('pending');
    expect($editions->snapshot())->toBe($base)
        ->and($pending['events'])->toHaveCount(1728)
        ->and(array_intersect_key($pending['events'], $base['events']))->toBe($base['events'])
        ->and($pending['events'][TimelineExpansion2012::IMPACT]['level'])->toBe(2)
        ->and(array_filter($pending['events'], fn ($event) => $event['level'] === 1))->toHaveCount(10);
    $this->get('/zeitleiste/vorschau')->assertSee('Von der AG geändert')->assertDontSee('bis 2012');
    $user = $this->actingMember(Role::Ehrenmitglied);
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $this->get('/zeitleiste?stufe=jahr&jahr=2012')->assertSee('noch keine Einträge')->assertDontSee('Einschlag · 2012');
    $ag = Team::factory()->create(['personal_team' => false]);
    $ag->users()->attach($user, ['role' => Role::Mitglied->value]);
    config(['bildersuche.ag_team_id' => $ag->id]);
    $this->get('/zeitleiste?entwurf=1')->assertSee('Einschlag · 2012');
    $edition = $editions->latest();
    $this->post('/verwaltung/zeitleiste', ['edition' => $edition->id, 'version' => $edition->version, 'action' => 'publish', 'approve' => 1])->assertRedirect();
    $migration->up();
    $this->assertDatabaseCount('timeline_editions', 2);
    expect($editions->snapshot('archived'))->toBe($base)->and($editions->snapshot())->toBe($pending);
    $this->get('/zeitleiste/vorschau')->assertSee('bis 2012')->assertDontSee('Christopher-Floyd');
    $this->get('/zeitleiste')->assertSee('Einschlag · 2012');
});

test('upgrading the 2012 release preserves custom milestones and shows 2516 only after review', function (): void {
    $base = TimelineExpansion2516::previousDefault();
    $base['events'][TimelineExpansion2012::IMPACT]['level'] = 2;
    $second = array_keys($base['events'])[1];
    $base['events'][$second]['level'] = 1;
    $base['events'][$second]['title'] = 'Auswahl der Redaktion';
    DB::table('timeline_editions')->update(['status' => 'published', 'snapshot' => json_encode($base, JSON_THROW_ON_ERROR)]);
    $migration = require database_path('migrations/2026_12_26_150000_extend_timeline_to_2516.php');
    $migration->up();
    $editions = app(TimelineEditions::class);
    $pending = $editions->snapshot('pending');
    $id = TimelineExpansion2516::LANDING;
    expect($editions->snapshot())->toBe($base)
        ->and(array_intersect_key($pending['events'], $base['events']))->toBe($base['events'])
        ->and($pending['events'][$id]['level'])->toBe(2)
        ->and($pending['events'])->toHaveCount(3885);
    $this->get('/zeitleiste/vorschau')->assertSee('bis 2012')->assertDontSee('bis 2516');
    $user = $this->actingMember(Role::Ehrenmitglied);
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $this->get('/zeitleiste')->assertSee('Auswahl der Redaktion')->assertDontSee('Matt · 2516');
    $this->get('/zeitleiste?ereignis='.$id)->assertNotFound();
    $ag = Team::factory()->create(['personal_team' => false]);
    $ag->users()->attach($user, ['role' => Role::Mitglied->value]);
    config(['bildersuche.ag_team_id' => $ag->id]);
    $this->get('/zeitleiste?entwurf=1')->assertSee('Matt · 2516')->assertSee('#karte-'.$id);
    $edition = $editions->latest();
    $this->post('/verwaltung/zeitleiste', ['edition' => $edition->id, 'version' => $edition->version, 'action' => 'publish', 'approve' => 1])->assertRedirect();
    $migration->up();
    $this->assertDatabaseCount('timeline_editions', 2);
    $this->get('/zeitleiste/vorschau')->assertSee('bis 2516')->assertDontSee('Matt landet in den Alpen');
    $this->get('/zeitleiste?stufe=jahr&jahr=2516&auswahl='.$id)->assertOk()->assertViewHas('page', 2)
        ->assertViewHas('selected', $id)->assertSee('Matt landet in den Alpen')->assertSee('Stand bis 2516');
    $this->get('/zeitleiste?ereignis='.$id)->assertOk()->assertSee('oldid=125794')->assertSee('MX 1')->assertSee('8. Februar 2516');
    $this->get('/zeitleiste?stufe=monat&jahr=2516&monat=2')->assertViewHas('total', 11)->assertDontSee('Ende Februar');
    $this->get('/zeitleiste?stufe=monat&jahr=2516&monat=3')->assertSee('kein genaues Tagesdatum');
    $this->get('/zeitleiste?stufe=jahr&jahr=2516&seite=12')->assertSee('Ende Dezember 2516')->assertSee('Nag’or');
});

test('the 2556 supplement keeps the published edition until approval and links to the dated blackout', function (): void {
    $base = TimelineExpansion2556::previousDefault();
    DB::table('timeline_editions')->update(['status' => 'published', 'snapshot' => json_encode($base, JSON_THROW_ON_ERROR)]);
    $migration = require database_path('migrations/2026_12_27_120000_extend_timeline_to_2556.php');
    $migration->up();
    $editions = app(TimelineEditions::class);
    $pending = $editions->snapshot('pending');
    $milestones = array_filter($pending['events'], fn ($event) => $event['level'] === 1);
    $century = array_filter($pending['events'], fn ($event) => $event['century'] === 26 && $event['level'] === 2);
    expect($editions->snapshot())->toBe($base)
        ->and(array_diff_key($pending['events'], $base['events']))->toHaveCount(3571)
        ->and(array_column($century, 'title'))->toContain('Der Wandler verlässt die Erde', 'Kampf um Waashton', 'Durch das Wurmloch', 'Eine Flutwelle verwüstet El’ay')
        ->and(array_column($milestones, 'year'))->toBe([-3500000000, -3490000000, 2012, 2516, 2521, 2523, 2528, 2549, 2552, 2556])
        ->and(array_slice(array_column($milestones, 'label'), 4))->toBe([
            '18. Oktober 2521', 'Mitte Juli 2523', 'Anfang Februar 2528 (gültige Zeitlinie)',
            '8. April 2549', 'Frühjahr 2552', '15. Dezember 2556',
        ]);
    $id = TimelineExpansion2556::BLACKOUT;
    $user = $this->actingMember(Role::Ehrenmitglied);
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $this->get('/zeitleiste')->assertSee('Stand bis 2516')->assertDontSee('Blackout · 2556');
    $this->get('/zeitleiste?ereignis='.$id)->assertNotFound();
    $ag = Team::factory()->create(['personal_team' => false]);
    $ag->users()->attach($user, ['role' => Role::Mitglied->value]);
    config(['bildersuche.ag_team_id' => $ag->id]);
    $this->get('/zeitleiste?entwurf=1')->assertSee('Blackout · 2556')->assertSee('#karte-'.$id);
    $edition = $editions->latest();
    $this->post('/verwaltung/zeitleiste', ['edition' => $edition->id, 'version' => $edition->version, 'action' => 'publish', 'approve' => 1])->assertRedirect();
    $migration->up();
    $this->assertDatabaseCount('timeline_editions', 2);
    $this->get('/zeitleiste/vorschau')->assertSee('bis 2556')->assertDontSee('Blackout');
    $this->get('/zeitleiste?stufe=jahr&jahr=2556&auswahl='.$id)->assertOk()->assertViewHas('page', 9)
        ->assertViewHas('selected', $id)->assertSee('Der Blackout')->assertSee('Stand bis 2556');
    $this->get('/zeitleiste?ereignis='.$id)->assertOk()->assertSee('oldid=125857')->assertSee('MX 699, MX 703')->assertSee('15. Dezember 2556');
    $this->get('/zeitleiste?stufe=monat&jahr=2556&monat=12&auswahl='.$id)->assertViewHas('total', 67)
        ->assertViewHas('selected', $id)->assertSee('Der Blackout')->assertDontSee('Ende Dezember');
    $this->get('/zeitleiste?stufe=jahr&jahr=2556&seite=10')->assertSee('Ende Dezember 2556')->assertSee('Iras Wunde');
});

test('an editorial change to a replaced milestone preserves all existing cards when adding 2556', function (): void {
    $base = TimelineExpansion2556::previousDefault();
    $base['events']['6cd84abb6c92097dc0ae']['title'] = 'Yucatán aus Sicht der AG';
    $extended = TimelineExpansion2556::extend($base);
    expect(array_intersect_key($extended['events'], $base['events']))->toBe($base['events'])
        ->and($extended['events'][TimelineExpansion2556::BLACKOUT]['level'])->toBe(2)
        ->and(array_filter($extended['events'], fn ($event) => $event['level'] === 1))->toHaveCount(10);
});

test('an open review defers the supplement and the first subsequent sync uses its curated cards', function (): void {
    $base = File::json(database_path('data/timeline-703.json'));
    $first = array_key_first($base['events']);
    $base['events'][$first]['title'] = 'Redaktioneller Titel';
    DB::table('timeline_editions')->update(['version' => 3, 'snapshot' => json_encode($base, JSON_THROW_ON_ERROR)]);
    $migration = require database_path('migrations/2026_12_26_130000_extend_timeline_to_2012.php');
    $migration->up();
    (require database_path('migrations/2026_12_26_150000_extend_timeline_to_2516.php'))->up();
    (require database_path('migrations/2026_12_27_120000_extend_timeline_to_2556.php'))->up();
    $editions = app(TimelineEditions::class);
    expect($editions->snapshot('pending'))->toBe($base)->and($editions->latest()->version)->toBe(3);
    DB::table('timeline_editions')->update(['status' => 'published']);
    $impact = File::json(database_path('data/timeline-1001-2012.json'))['events'][TimelineExpansion2012::IMPACT];
    $articles = [];
    foreach ($base['pages'] as $id => $page) {
        $text = $id === 5941 ? $base['events'][$first]['text'] : 'Historischer Eintrag.';
        $articles[$page['title']] = ['id' => $id, 'revision' => $page['revision'], 'content' => "== 900 ==\n* {$text} <small>([[Quelle:MX1|MX 1]])</small>"];
    }
    $articles['2012'] = ['id' => $impact['page'], 'revision' => 125417,
        'content' => "== Februar ==\n=== 08. Februar ===\n* ".$impact['text'].' <small>([[Quelle:MX1|MX 1]], [[Quelle:HC001|HC 1]])</small>'];
    $landing = File::json(database_path('data/timeline-2013-2516.json'))['events'][TimelineExpansion2516::LANDING];
    $articles['2516'] = ['id' => $landing['page'], 'revision' => 125794,
        'content' => "== Februar ==\n=== 08. Februar ===\n* ".$landing['text'].' <small>([[Quelle:MX1|MX 1]])</small>'];
    $blackout = File::json(database_path('data/timeline-2517-2556.json'))['events'][TimelineExpansion2556::BLACKOUT];
    $articles['2556'] = ['id' => $blackout['page'], 'revision' => 125857,
        'content' => "== Dezember ==\n=== 15. Dezember ===\n* ".$blackout['text'].' <small>([[Quelle:MX699|MX 699]], [[Quelle:MX703|MX 703]])</small>'];
    $client = $this->mock(MaddraxikonApiClient::class);
    $client->shouldReceive('timelineArticles')->once()->andReturn($articles);
    $editions->sync($client, new TimelineParser, false, false);
    $candidate = $editions->snapshot('pending');
    expect($candidate['events'][TimelineExpansion2012::IMPACT]['title'])->toBe($impact['title'])
        ->and($candidate['events'][TimelineExpansion2516::LANDING]['title'])->toBe($landing['title'])
        ->and($candidate['events'][TimelineExpansion2516::LANDING]['level'])->toBe(1)
        ->and($candidate['events'][TimelineExpansion2556::BLACKOUT]['title'])->toBe('Der Blackout')
        ->and($candidate['events'][TimelineExpansion2556::BLACKOUT]['level'])->toBe(1)
        ->and($candidate['events'][$first]['title'])->toBe('Redaktioneller Titel')
        ->and($editions->snapshot())->toBe($base);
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
    $created = CarbonImmutable::parse(app(TimelineEditions::class)->latest()->created_at);
    $this->get('/verwaltung/zeitleiste')->assertOk()->assertSeeText('vom '.$created->format('d.m.Y, H:i').' Uhr')->assertSee('Entwurf öffnen')->assertSee('3. Jahrhundert')->assertSee('25 ohne Heftangabe');
    $this->get('/verwaltung/zeitleiste?ohne_heft=1')->assertOk()->assertSee('Amoz Roots')->assertDontSee('Kristall trifft den Mars');
    $this->get('/zeitleiste?entwurf=1')->assertSee('Spoiler')->assertDontSee('Der Blackout');
    $this->post('/zeitleiste/spoiler-bestaetigen?entwurf=1')->assertRedirect('/zeitleiste?entwurf=1');
    $this->get('/zeitleiste?entwurf=1')->assertOk()->assertSee('Der Blackout')->assertSee('Unveröffentlichter Entwurf');
    $edition = app(TimelineEditions::class)->latest();
    $items = app(TimelineEditions::class)->snapshot('pending')['events'];
    $form = ['edition' => $edition->id, 'version' => $edition->version, 'event' => array_key_first($items), 'action' => 'edit', 'title' => 'Kristall auf dem Mars', 'preview' => 1];
    $this->post('/verwaltung/zeitleiste', $form + ['level' => 4])->assertSessionHasErrors('level');
    $this->post('/verwaltung/zeitleiste', $form + ['level' => 1])->assertRedirect();
    $this->post('/verwaltung/zeitleiste', $form + ['level' => 1])->assertStatus(409);
    $this->get('/zeitleiste/vorschau')->assertDontSee('Kristall auf dem Mars');
    $publish = ['edition' => $edition->id, 'version' => $edition->version + 1, 'action' => 'publish'];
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
    $reader = $this->get('/zeitleiste')->assertOk()->assertSee('Der Blackout');
    expect($reader->headers->get('Cache-Control'))->toContain('no-store', 'private');
    Livewire::test(BelohnungenIndex::class)->assertSee('Zur Zeitleiste');
    DB::table('reward_purchases')->update(['refunded_at' => now()]);
    $this->get('/zeitleiste')->assertDontSee('Der Blackout');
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

test('the shown period ends with the last available year', function (?int $throughYear, array $input, string $range): void {
    $events = app(TimelineEditions::class)->snapshot('pending')['events'];
    expect((new TimelineWindow)->build($events, $input, $throughYear)['range'])->toBe($range);
})->with([
    'all epochs' => [2556, [], '3,5 Mrd. Jahre v. Chr. – 2556'],
    'without annual articles' => [null, [], '3,5 Mrd. Jahre v. Chr. – 10. Jahrhundert'],
    'last century' => [2556, ['stufe' => 'jahrhundert', 'jahr' => 2501], '2501 – 2556'],
    'earlier century' => [2556, ['stufe' => 'jahrhundert', 'jahr' => 2401], '2401 – 2500'],
    'century after the last year' => [2012, ['stufe' => 'jahrhundert', 'jahr' => 2501], '2501 – 2557'],
]);

test('the timeline offers no year without entries but keeps old links to it working', function (): void {
    DB::table('timeline_editions')->update(['status' => 'published']);
    $this->actingMember(Role::Ehrenmitglied);
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $page = $this->get('/zeitleiste')->assertOk()->assertDontSee('2557')
        ->assertSee('Ende  /  2556')->assertSee('Stand bis 2556')->assertSee('max="2556"', false);
    $jumps = (new Crawler($page->getContent()))->filter('.zt-jumps a[href*="stufe="]:not([href*="liste="])')->each(fn (Crawler $link) => $link->attr('href'));
    expect($jumps)->toHaveCount(7);
    foreach ($jumps as $jump) {
        expect($this->get($jump)->assertOk()->viewData('total'))->toBeGreaterThan(0, $jump);
    }
    $this->get('/zeitleiste?stufe=jahr&jahr=2557')->assertOk()->assertSee('noch keine Einträge');
    $this->get('/zeitleiste?jahr=2558')->assertRedirect('/zeitleiste')->assertSessionHasErrors([
        'timeline' => 'Bitte prüfe deine Auswahl. Das Jahr muss zwischen 3,5 Mrd. v. Chr. und 2556 liegen. Ein Jahr null gibt es nicht.',
    ]);
});

test('a new year appears everywhere as soon as its article is published', function (): void {
    $snapshot = app(TimelineEditions::class)->snapshot('pending');
    $event = collect($snapshot['events'])->firstOrFail(fn (array $event): bool => $event['year'] === 2556 && $event['level'] === 3);
    $snapshot['pages'][] = ['title' => '2557'] + $snapshot['pages'][$event['page']];
    $snapshot['events'][str_repeat('a', 20)] = ['title' => 'Neues Jahr', 'year' => 2557, 'page' => array_key_last($snapshot['pages'])]
        + array_diff_key($event, ['sortYear' => true]);
    DB::table('timeline_editions')->update(['status' => 'published', 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
    $this->actingMember(Role::Ehrenmitglied);
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $page = $this->get('/zeitleiste')->assertOk()->assertSee('Stand bis 2557')->assertSee('Ende  /  2557');
    $link = (new Crawler($page->getContent()))->filterXPath('//nav[@aria-label="Direkt zu"]/a[normalize-space()="2557"]');
    $this->get($link->attr('href'))->assertOk()->assertViewHas('total', 1)->assertSee('Neues Jahr');
});

test('the impact opens on the correct page and every month card has a known day', function (): void {
    DB::table('timeline_editions')->update(['status' => 'published']);
    $this->actingMember(Role::Ehrenmitglied);
    $this->post('/zeitleiste/spoiler-bestaetigen')->assertRedirect();
    $id = TimelineExpansion2012::IMPACT;
    $this->get('/zeitleiste')->assertOk()->assertSee('Einschlag · 2012')->assertSee('#karte-'.$id)->assertDontSee('jahr=2557');
    $this->get('/zeitleiste?stufe=jahr&jahr=2012&auswahl='.$id)->assertOk()->assertViewHas('page', 3)
        ->assertViewHas('selected', $id)->assertSee('Der Einschlag von Christopher-Floyd');
    $this->get('/zeitleiste?stufe=monat&jahr=2012&monat=2&auswahl='.$id)->assertOk()->assertViewHas('total', 80)
        ->assertViewHas('page', 3)->assertSee('8. Februar 2012')->assertDontSee('Ab Februar 2012');
    $this->get('/zeitleiste?ereignis='.$id)->assertOk()->assertSee('oldid=125417')->assertSee('MX 1, HC 1')->assertSee('Zentralasien');
    $this->get('/zeitleiste?stufe=monat&jahr=2012&monat=12')->assertSee('31. Dezember 2012')->assertSee('Atomium')->assertDontSee('Verfassung');
    $this->get('/zeitleiste?stufe=jahr&jahr=2013')->assertSee('Gegenpapst Eusebius');
    $this->get('/zeitleiste?stufe=jahr&jahr=2517')->assertSee('Aruula und Rulfan stechen in See');
    $events = app(TimelineEditions::class)->snapshot()['events'];
    $days = [];
    for ($page = 1; $page <= 8; $page++) {
        $month = (new TimelineWindow)->build($events, ['stufe' => 'monat', 'jahr' => 2012, 'monat' => 2, 'seite' => $page]);
        $days += $month['cards'];
    }
    expect($days)->toHaveCount(80)
        ->and(array_filter($days, fn ($event) => $event['day'] === 8))->toHaveCount(36)
        ->and(array_filter($days, fn ($event) => isset($event['region'])))->toHaveCount(31)
        ->and(array_column($days, 'day'))->not->toContain(null)
        ->and($month['navigation']['next']['name'])->toBe('März 2012');
});

test('year articles separate regions, exact dates, alternatives and unspecific periods', function (): void {
    $source = <<<'WIKI'
{{Alternative Zeitlinie
|Alternative Handlung = [[Beispiel-Welt]]
* Am 28. Dezember erscheint ein Licht. <small>([[Quelle:MX9|MX 9]])</small>
}}
== Januar ==
=== Ende Januar ===
* Vorbereitungen. <small>([[Quelle:HC1|HC 1]])</small>
== Februar ==
=== 08. Februar ===
==== Europa und Nordafrika ====
* Bunker.<ref>Externer Hinweis.</ref> <small>([[Quelle:MX1|MX 1]])</small>
==== Amerika und Antarktis ====
* Eine andere Region.
=== 29. Februar ===
* Schalttag. <small>([[Quelle:MX2|MX 2]])</small>
=== Ab Februar ===
* Strahlung. <small>([[Quelle:MX3|MX 3]])</small>
== März ==
* Ereignis. <small>([[Quelle:MX4|MX 4]])</small>
== Quellen ==
<references />
WIKI;
    $events = (new TimelineParser)->parse(53, '2012', $source);
    $items = array_values($events);
    expect($items)->toHaveCount(7)
        ->and($items[0]['world'])->toBe('Beispiel-Welt')
        ->and($items[0]['label'])->toBe('28. Dezember 2012')
        ->and($items[1]['label'])->toBe('Ende Januar 2012')
        ->and($items[1]['day'])->toBeNull()
        ->and($items[2]['region'])->toBe('Europa und Nordafrika')
        ->and($items[2]['text'])->toBe('Bunker.')
        ->and($items[3]['region'])->toBe('Amerika und Antarktis')
        ->and($items[3]['sources'])->toBe(['Maddraxikon'])
        ->and($items[4])->not->toHaveKey('region')
        ->and($items[5]['label'])->toBe('Ab Februar 2012')
        ->and($items[6]['label'])->toBe('März 2012');
    $month = (new TimelineWindow)->build($events, ['stufe' => 'monat', 'jahr' => 2012, 'monat' => 2]);
    expect(array_column($month['cards'], 'day'))->toBe([8, 8, 29])
        ->and($month['navigation']['next']['name'])->toBe('Dezember 2012')
        ->and(fn () => (new TimelineParser)->parse(54, '2011', $source))->toThrow(UnexpectedValueException::class, 'Tagesdatum');
});

test('later calendar articles distinguish time branches and reset the day for relative periods', function (): void {
    $source = <<<'WIKI'
== Ab Februar ==
* Beginn.
== Februar ==
=== Anfang Februar (aufgehobene Zeitlinie) ===
* Erste Fassung.
=== Anfang Februar (gültige Zeitlinie) ===
* Zweite Fassung.
== Juni ==
=== 11. Juni ===
* Mit Datum.
=== Weitere Ereignisse im Juni ===
* Ohne Tagesangabe.
== Juli/August ==
* Im Sommer.
WIKI;
    $events = (new TimelineParser)->parse(1, '2528', $source);
    expect(array_column($events, 'label'))->toBe([
        'Ab Februar 2528', 'Anfang Februar 2528 (aufgehobene Zeitlinie)', 'Anfang Februar 2528 (gültige Zeitlinie)',
        '11. Juni 2528', 'Juni 2528', 'Juli/August 2528',
    ])->and(array_column($events, 'day'))->toBe([null, null, null, 11, null, null]);
});

test('the 2516 calendar preserves relative dates and restricts the reformed February to its parallel world', function (): void {
    $parser = new TimelineParser;
    $source = <<<'WIKI'
== Anfang 2516 ==
* Noch im Winter.
== März ==
=== Anfang ===
* Erste Reise.
=== Mitte ===
* Zweite Reise.
== Ende April ==
* Dritte Reise.
== Spätherbst ==
* Rückkehr.
WIKI;
    $events = $parser->parse(83, '2516', $source);
    expect(array_column($events, 'label'))->toBe(['Anfang 2516', 'Anfang März 2516', 'Mitte März 2516', 'Ende April 2516', 'Spätherbst 2516'])
        ->and(array_filter(array_column($events, 'day')))->toBeEmpty()
        ->and(array_column($parser->parse(1, '2290', "== ca. 2290 ==\n* Burg."), 'label'))->toBe(['ca. 2290']);

    $century = $parser->parse(2, '26. Jahrhundert', "== Beginn des 26. Jahrhunderts ==\n* Sonne.\n== Mitte ==\n* Später.\n== Ende ==\n* Zu spät.");
    expect(array_column($century, 'year'))->toBe([null, null])
        ->and(array_column($century, 'label'))->toBe(['Anfang 26. Jahrhundert', 'Mitte 26. Jahrhundert']);

    $alternative = "{{Alternative Zeitlinie\n|Alternative Handlung = [[Parallelwelt#Krieg|Vierter-Weltkrieg-Welt]]\n* Am 30. Februar erscheint der Archivar.\n}}";
    $item = array_first($parser->parse(3, '2460', $alternative));
    expect($item['world'])->toBe('Vierter-Weltkrieg-Welt')
        ->and($item['label'])->toBe('30. Februar 2460')
        ->and(fn () => $parser->parse(3, '2016', $alternative))->toThrow(UnexpectedValueException::class, 'Tagesdatum')
        ->and(fn () => $parser->parse(3, '2460', str_replace('30.', '31.', $alternative)))->toThrow(UnexpectedValueException::class, 'Tagesdatum')
        ->and(fn () => $parser->parse(3, '2460', '* Am 30. Februar erscheint der Archivar.'))->toThrow(UnexpectedValueException::class, 'Tagesdatum');
});

test('century ranges retain their labels and inline day prefixes apply to one event only', function (): void {
    $source = <<<'WIKI'
== 1420er Jahre ==
* Früher. <small>([[Quelle:MX1|MX 1]])</small>
== zwischen 1450 und 1460 ==
* Später. <small>([[Quelle:MX2|MX 2]])</small>
== 1480 ==
=== Juni ===
* 23. Juni: Vision. <small>([[Quelle:MX3|MX 3]])</small>
* Ohne Tagesangabe. <small>([[Quelle:MX4|MX 4]])</small>
== Ende ==
* Zuletzt. <small>([[Quelle:MX5|MX 5]])</small>
WIKI;
    $items = array_values((new TimelineParser)->parse(1, '15. Jahrhundert', $source));
    expect(array_column($items, 'label'))->toBe(['1420er Jahre', 'zwischen 1450 und 1460', '23. Juni 1480', 'Juni 1480', 'Ende 15. Jahrhundert'])
        ->and(array_column($items, 'year'))->toBe([null, null, 1480, 1480, null])
        ->and(array_column($items, 'day'))->toBe([null, null, 23, null, null])
        ->and($items[2]['text'])->toBe('Vision.');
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
== 2557 ==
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
        ->and($epoch['zoom']['jahr']['jahr'])->toBe(2556)
        ->and($epoch['zoom']['monat']['monat'])->toBe(12)
        ->and($epoch['selected'])->toBe(TimelineExpansion2556::BLACKOUT)
        ->and($epoch['navigation']['prev']['name'])->toBe('Ein weiterer Streiter wird gestoppt')
        ->and($epoch['navigation']['prev']['params']['jahr'])->toBe(2552);
    $century = $reader->build($events, ['stufe' => 'jahrhundert', 'jahr' => 901]);
    expect($century['zoom']['jahr']['jahr'])->toBe(906)
        ->and($century['navigation']['next']['name'])->toBe('11. Jahrhundert');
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
    expect($editions->snapshot()['events'])->toHaveCount(7456);
    $this->post('/verwaltung/zeitleiste', $payload + ['removals' => 1])->assertRedirect();
    expect($editions->snapshot()['events'])->toHaveCount(7455)
        ->and($editions->snapshot('archived')['events'])->toHaveCount(7456)
        ->and($editions->latest()->reviewed_by)->toBe($user->id);
});
