<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\MaddraxikonApiException;
use App\Jobs\RefreshMaddraxikonAuthors;
use App\Jobs\SyncMaddraxikonAccess;
use App\Models\MaddraxikonAccessGrant;
use App\Models\MaddraxikonAccountLink;
use App\Models\Reward;
use App\Models\Team;
use App\Models\User;
use App\Services\Maddraxikon\AccountLinkService;
use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Services\Maddraxikon\MaddraxikonAccessClient;
use App\Services\Maddraxikon\MaddraxikonAccessSynchronizer;
use App\Services\Maddraxikon\MaddraxikonMonitoring;
use App\Services\RewardService;
use Carbon\CarbonImmutable;
use Illuminate\Bus\UniqueLock;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

/** Merkt sich Gruppen wie das Wiki und zählt die Schreibzugriffe. */
final class FakeAccessClient extends MaddraxikonAccessClient
{
    /** @var array<string, string> */
    public array $groups = [];

    /** @var list<string> */
    public array $calls = [];

    /** @var array<int, MaddraxikonApiException> */
    public array $failures = [];

    public function __construct() {}

    public function setGroup(int $wikiUserId, string $group, CarbonImmutable $until): void
    {
        $this->calls[] = "set {$wikiUserId} {$group} ".$until->format('Y-m-d H:i');
        if (isset($this->failures[$wikiUserId])) {
            throw $this->failures[$wikiUserId];
        }
        $this->groups["{$wikiUserId} {$group}"] = $until->format('Y-m-d H:i');
    }

    public function removeGroup(int $wikiUserId, string $group): void
    {
        $this->calls[] = "remove {$wikiUserId} {$group}";
        if (isset($this->failures[$wikiUserId])) {
            throw $this->failures[$wikiUserId];
        }
        unset($this->groups["{$wikiUserId} {$group}"]);
    }

    /** @return list<string> */
    public function takeCalls(): array
    {
        $calls = $this->calls;
        $this->calls = [];

        return $calls;
    }
}

function wikiMember(TestCase $test, int $wikiUserId, Role $role = Role::Mitglied, ?string $startMonth = '2027-01-10 12:00:00'): User
{
    $user = (fn (): User => $this->createUserWithRole($role))->call($test);
    $user->forceFill(['maddraxikon_start_month_at' => $startMonth])->save();
    MaddraxikonAccountLink::factory()->for($user)->create(['wiki_user_id' => $wikiUserId, 'wiki_username' => "Wiki{$wikiUserId}"]);

    return $user;
}

/** @param array<int, list<string>> $edits Bearbeitungszeiten je Wiki-Konto */
function fakeEdits(array $edits, array $names = []): void
{
    $changes = [];
    foreach ($edits as $userId => $times) {
        foreach ($times as $time) {
            $changes[] = ['type' => 'edit', 'ns' => 4, 'title' => 'Test', 'user' => $names[$userId] ?? "Wiki{$userId}", 'userid' => $userId,
                'timestamp' => CarbonImmutable::parse($time)->utc()->format('Y-m-d\TH:i:s\Z')];
        }
    }
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['query' => ['recentchanges' => $changes]])]);
}

/** @return list<string> */
function editDays(int $count, string $latest = '2027-01-09 08:00:00'): array
{
    return array_map(fn (int $day): string => CarbonImmutable::parse($latest)->subDays($day)->toDateTimeString(), range(0, $count - 1));
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 12:00:00'));
    Queue::fake();
    Mail::fake();
    config(['maddraxikon.features.access_enabled' => true, 'maddraxikon.http.retry_delay_ms' => 0]);
    $this->wiki = new FakeAccessClient;
    $this->app->instance(MaddraxikonAccessClient::class, $this->wiki);
    $this->sync = function (): array {
        app(MaddraxikonAccessSynchronizer::class)->syncMembers();

        return $this->wiki->takeCalls();
    };
    $this->refreshAuthors = function (): array {
        app(MaddraxikonAccessSynchronizer::class)->refreshAuthors();

        return $this->wiki->takeCalls();
    };
});

test('purchase and refund start the sync right away', function (): void {
    $card = Reward::query()->where('slug', MaddraxikonAccess::REWARD_SLUG)->sole();
    $card->update(['is_active' => true]);
    $user = $this->actingMemberWithPoints(20);
    MaddraxikonAccountLink::factory()->for($user)->create(['wiki_user_id' => 42]);

    $purchase = app(RewardService::class)->purchaseReward($user, $card);
    Queue::assertPushed(SyncMaddraxikonAccess::class, 1);
    expect(($this->sync)())->toBe(['set 42 monatskarte 2027-02-10 12:00'])
        ->and(($this->sync)())->toBe([]);

    // Der erledigte Job gibt seine Sperre frei, das übernimmt die Test-Queue nicht.
    (new UniqueLock(Cache::store()))->release(new SyncMaddraxikonAccess);
    app(RewardService::class)->refundPurchase($purchase, $this->createUserWithRole(Role::Admin));
    Queue::assertPushed(SyncMaddraxikonAccess::class, 2);
    expect(($this->sync)())->toBe(['remove 42 monatskarte'])
        ->and($this->wiki->groups)->toBe([])
        ->and(MaddraxikonAccessGrant::query()->count())->toBe(0);
});

test('other rewards and a disabled feature do not start the sync', function (): void {
    $user = $this->actingMemberWithPoints(20);
    app(RewardService::class)->purchaseReward($user, Reward::factory()->create(['cost_baxx' => 1]));
    config(['maddraxikon.features.access_enabled' => false]);
    MaddraxikonAccountLink::factory()->for($user)->create();
    app(AccountLinkService::class)->disconnect($user);

    Queue::assertNotPushed(SyncMaddraxikonAccess::class);
});

test('the sync changes nothing while the feature is off', function (): void {
    wikiMember($this, 42);
    config(['maddraxikon.features.access_enabled' => false]);
    Http::preventStrayRequests();

    expect(($this->sync)())->toBe([])
        ->and(($this->refreshAuthors)())->toBe([])
        ->and(MaddraxikonAccessGrant::query()->count())->toBe(0);
});

test('an unreachable wiki is retried on the next run', function (): void {
    wikiMember($this, 42);
    $this->wiki->failures[42] = new MaddraxikonApiException('Das Maddraxikon antwortete mit HTTP 500.', null, 500);

    ($this->sync)();
    $grant = MaddraxikonAccessGrant::query()->sole();
    expect($grant->synced_until)->toBeNull()
        ->and($grant->last_error)->toBe('Das Maddraxikon antwortete mit HTTP 500.');

    $this->wiki->failures = [];
    expect(($this->sync)())->toBe(['set 42 monatskarte 2027-02-10 12:00'])
        ->and($grant->refresh()->last_error)->toBeNull()
        ->and($grant->synced_until?->format('Y-m-d H:i'))->toBe('2027-02-10 12:00');
});

test('one failing account does not stop the others', function (): void {
    wikiMember($this, 1);
    wikiMember($this, 2);
    wikiMember($this, 3);
    $this->wiki->failures[2] = new MaddraxikonApiException('Gesperrt', 'blocked');

    expect(($this->sync)())->toHaveCount(3)
        ->and(array_keys($this->wiki->groups))->toBe(['1 monatskarte', '3 monatskarte']);
});

test('a failed login or an unreachable wiki ends the run early', function (string $code): void {
    wikiMember($this, 1);
    wikiMember($this, 2);
    $this->wiki->failures = [
        1 => new MaddraxikonApiException('Anmeldung abgelehnt', $code),
        2 => new MaddraxikonApiException('Anmeldung abgelehnt', $code),
    ];

    expect(($this->sync)())->toHaveCount(1)
        ->and(app(MaddraxikonMonitoring::class)->lastAccessSync())->toBeNull();
})->with([MaddraxikonAccessClient::LOGIN_FAILED, MaddraxikonAccessClient::UNREACHABLE]);

test('access ends when its reason is gone', function (callable $end): void {
    $user = wikiMember($this, 42);
    ($this->sync)();

    $end($user);

    expect(($this->sync)())->toBe(['remove 42 monatskarte'])
        ->and(($this->sync)())->toBe([]);
})->with([
    'disconnected' => [fn (User $user) => app(AccountLinkService::class)->disconnect($user)],
    'left the club' => [fn (User $user) => Team::membersTeam()->users()->detach($user->id)],
    'account deleted' => [fn (User $user) => $user->delete()],
]);

test('a failed removal is repeated', function (): void {
    $user = wikiMember($this, 42);
    ($this->sync)();
    Team::membersTeam()->users()->detach($user->id);
    $this->wiki->failures[42] = new MaddraxikonApiException('Fehler');
    ($this->sync)();
    expect(MaddraxikonAccessGrant::query()->sole()->last_error)->toBe('Fehler');

    $this->wiki->failures = [];
    expect(($this->sync)())->toBe(['remove 42 monatskarte'])
        ->and(MaddraxikonAccessGrant::query()->count())->toBe(0);
});

test('an expired card needs no request because the wiki ends it itself', function (): void {
    wikiMember($this, 42);
    ($this->sync)();
    $this->travelTo(CarbonImmutable::parse('2027-02-10 12:00:01'));

    expect(($this->sync)())->toBe([])
        ->and(MaddraxikonAccessGrant::query()->count())->toBe(0);
});

test('free access is renewed only when less than thirty days are left', function (): void {
    $user = wikiMember($this, 42, Role::Ehrenmitglied);
    expect(($this->sync)())->toBe(['set 42 monatskarte 2027-03-11 12:00']);

    $this->travel(29)->days();
    expect(($this->sync)())->toBe([]);

    $this->travel(2)->days();
    expect(($this->sync)())->toBe(['set 42 monatskarte 2027-04-11 12:00']);

    Team::membersTeam()->users()->updateExistingPivot($user->id, ['role' => Role::Mitglied->value]);
    expect(($this->sync)())->toBe(['remove 42 monatskarte']);
});

test('ten edits in ninety days give free access even without a club account', function (): void {
    fakeEdits([7 => editDays(9), 8 => editDays(10)]);

    // Die zehntletzte Bearbeitung war am 31.12.2026 um 8 Uhr. Neunzig Tage später gilt Sommerzeit.
    expect(($this->refreshAuthors)())->toBe(['set 8 wiki-autor 2027-03-31 08:00'])
        ->and(MaddraxikonAccessGrant::query()->sole()->wiki_username)->toBe('Wiki8');

    Http::assertSent(fn (Request $request): bool => $request['list'] === 'recentchanges'
        && $request['rcshow'] === '!anon|!bot'
        && ! isset($request['rcnamespace']));
});

test('author access is extended only shortly before it ends and never shortened', function (): void {
    fakeEdits([8 => editDays(10)]);
    ($this->refreshAuthors)();

    $this->travelTo(CarbonImmutable::parse('2027-02-20 12:00:00'));
    fakeEdits([8 => editDays(10, '2027-02-19 08:00:00')]);
    expect(($this->refreshAuthors)())->toBe([]);

    $this->travelTo(CarbonImmutable::parse('2027-03-05 12:00:00'));
    fakeEdits([8 => editDays(10)]);
    expect(($this->refreshAuthors)())->toBe([]);

    fakeEdits([8 => editDays(10, '2027-02-19 08:00:00')]);
    expect(($this->refreshAuthors)())->toBe(['set 8 wiki-autor 2027-05-11 08:00']);
});

test('the service account does not count as an author', function (): void {
    config(['services.maddraxikon.access_user' => 'omxfc_Dienst']);
    fakeEdits([9 => editDays(12)], [9 => 'Omxfc Dienst']);

    expect(($this->refreshAuthors)())->toBe([]);
});

test('author entries are deleted thirty days after their end', function (): void {
    fakeEdits([8 => editDays(10)]);
    ($this->refreshAuthors)();
    fakeEdits([]);

    $this->travelTo(CarbonImmutable::parse('2027-04-29 12:00:00'));
    ($this->refreshAuthors)();
    expect(MaddraxikonAccessGrant::query()->count())->toBe(1);

    $this->travelTo(CarbonImmutable::parse('2027-05-01 12:00:00'));
    ($this->refreshAuthors)();
    expect(MaddraxikonAccessGrant::query()->count())->toBe(0);
});

test('member sync leaves author groups alone', function (): void {
    fakeEdits([8 => editDays(10)]);
    ($this->refreshAuthors)();

    expect(($this->sync)())->toBe([])
        ->and($this->wiki->groups)->toHaveKey('8 wiki-autor');
});

test('both jobs run on schedule but only when the feature is on', function (): void {
    $events = collect(app(Schedule::class)->events())->keyBy('description');
    $members = $events->get('maddraxikon:access-sync');
    $authors = $events->get('maddraxikon:authors-refresh');

    expect($members->expression)->toBe('*/5 * * * *')
        ->and($authors->expression)->toBe('45 4 * * *')
        ->and($members->withoutOverlapping)->toBeTrue()
        ->and($authors->withoutOverlapping)->toBeTrue()
        ->and($members->filtersPass($this->app))->toBeTrue()
        ->and($authors->filtersPass($this->app))->toBeTrue()
        ->and((new SyncMaddraxikonAccess)->uniqueId())->not->toBe((new RefreshMaddraxikonAuthors)->uniqueId());

    config(['maddraxikon.features.access_enabled' => false]);
    expect($members->filtersPass($this->app))->toBeFalse()
        ->and($authors->filtersPass($this->app))->toBeFalse();
});

test('the status command reports open errors and the last run', function (): void {
    Artisan::call('maddraxikon:status', ['--skip-api' => true]);
    expect(Artisan::output())->toContain('Wiki-Zugang')
        ->toContain('Es wurde noch kein erfolgreicher Zugangsabgleich registriert.');

    wikiMember($this, 42);
    $this->wiki->failures[42] = new MaddraxikonApiException('Fehler');
    ($this->sync)();
    Artisan::call('maddraxikon:status', ['--skip-api' => true]);
    expect(Artisan::output())->toContain('2027-01-10T11:00:00+00:00')
        ->toContain('1 Wiki-Zugänge konnten nicht übertragen werden.');

    $this->wiki->failures = [];
    ($this->sync)();
    Artisan::call('maddraxikon:status', ['--skip-api' => true]);
    expect(Artisan::output())->not->toContain('Wiki-Zugänge konnten nicht')
        ->not->toContain('Zugangsabgleich registriert');

    $this->travel(31)->minutes();
    Artisan::call('maddraxikon:status', ['--skip-api' => true]);
    expect(Artisan::output())->toContain('Der letzte erfolgreiche Zugangsabgleich ist 31 Minuten alt.');
});
