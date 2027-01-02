<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\Role;
use App\Models\MaddraxikonAccountLink;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\User;
use App\Services\Maddraxikon\MaddraxikonAccess;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class, CreatesUserWithRole::class);

function linkedMember(TestCase $test, Role $role = Role::Mitglied): User
{
    $user = (fn (): User => $this->createUserWithRole($role))->call($test);
    MaddraxikonAccountLink::factory()->for($user)->create();

    return $user;
}

function buyMonth(User $user, string $at, bool $refunded = false): void
{
    RewardPurchase::factory()->for($user)->create([
        'reward_id' => Reward::query()->where('slug', MaddraxikonAccess::REWARD_SLUG)->sole()->id,
        'purchased_at' => $at,
        'refunded_at' => $refunded ? $at : null,
    ]);
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-05 12:00:00'));
    $this->access = app(MaddraxikonAccess::class);
});

test('the reward starts inactive with a price of ten baxx', function (): void {
    $reward = Reward::query()->where('slug', 'maddraxikon-monatskarte')->sole();

    expect($reward->cost_baxx)->toBe(10)
        ->and($reward->is_active)->toBeFalse()
        ->and($reward->category)->toBe('Maddraxikon')
        ->and(config('maddraxikon.features.access_enabled'))->toBeFalse();
});

test('paid months are added up without losing days', function (array $purchases, ?string $start, ?string $expected): void {
    $user = linkedMember($this);
    $user->forceFill(['maddraxikon_start_month_at' => $start])->save();
    foreach ($purchases as [$at, $refunded]) {
        buyMonth($user, $at, $refunded);
    }

    expect($this->access->paidUntil($user->refresh())?->format('Y-m-d H:i'))->toBe($expected);
})->with([
    'nothing bought' => [[], null, null],
    'short month' => [[['2027-01-31 12:00:00', false]], null, '2027-02-28 12:00'],
    'extension before expiry' => [[['2027-01-10 12:00:00', false], ['2027-01-20 12:00:00', false]], null, '2027-03-10 12:00'],
    'extension after expiry' => [[['2027-01-10 12:00:00', false], ['2027-04-01 12:00:00', false]], null, '2027-05-01 12:00'],
    'first purchase refunded' => [[['2027-01-10 12:00:00', true], ['2027-01-20 12:00:00', false]], null, '2027-02-20 12:00'],
    'free first month plus purchase' => [[['2027-01-10 12:00:00', false]], '2027-01-05 12:00:00', '2027-03-05 12:00'],
]);

test('the free first month is granted only once', function (): void {
    $user = linkedMember($this);

    expect($this->access->grantStartMonth($user))->toBeTrue()
        ->and($this->access->paidUntil($user)?->format('Y-m-d H:i'))->toBe('2027-02-05 12:00');

    $this->travel(40)->days();

    expect($this->access->grantStartMonth($user))->toBeFalse()
        ->and($this->access->grantStartMonth(User::query()->findOrFail($user->id)))->toBeFalse()
        ->and($this->access->paidUntil($user->refresh())?->format('Y-m-d H:i'))->toBe('2027-02-05 12:00');
});

test('a running card gives no access without membership or linked account', function (callable $prepare): void {
    $user = linkedMember($this);
    buyMonth($user, '2027-01-05 10:00:00');
    expect($this->access->targetUntil($user))->not->toBeNull();

    $prepare($user);

    expect($this->access->targetUntil(User::query()->findOrFail($user->id)))->toBeNull();
})->with([
    'applicant' => [fn (User $user) => Team::membersTeam()->users()->updateExistingPivot($user->id, ['role' => Role::Anwaerter->value])],
    'former member' => [fn (User $user) => Team::membersTeam()->users()->detach($user->id)],
    'disconnected account' => [fn (User $user) => MaddraxikonAccountLink::query()->where('user_id', $user->id)
        ->update(['status' => 'disconnected', 'disconnected_at' => now()])],
    'other wiki' => [fn (User $user) => MaddraxikonAccountLink::query()->where('user_id', $user->id)->update(['wiki_key' => 'anderes-wiki'])],
]);

test('an expired card gives no access', function (): void {
    $user = linkedMember($this);
    buyMonth($user, '2026-11-01 10:00:00');

    expect($this->access->targetUntil($user))->toBeNull();
});

test('honorary members and the wiki team have free access', function (): void {
    $honorary = linkedMember($this, Role::Ehrenmitglied);
    $helper = linkedMember($this);
    $unlinked = $this->createUserWithRole(Role::Ehrenmitglied);
    $team = Team::factory()->create(['personal_team' => false]);
    $team->users()->attach($helper, ['role' => Role::Mitglied->value]);
    config(['bildersuche.ag_team_id' => $team->id]);

    expect($this->access->targetUntil($honorary)?->format('Y-m-d H:i'))->toBe('2027-03-06 12:00')
        ->and($this->access->targetUntil($helper)?->format('Y-m-d H:i'))->toBe('2027-03-06 12:00')
        ->and($this->access->isFree($honorary))->toBeTrue()
        ->and($this->access->targetUntil($unlinked))->toBeNull();
});

test('the migration refuses a rollback once months were bought', function (): void {
    buyMonth(linkedMember($this), '2027-01-05 10:00:00');
    $migration = require database_path('migrations/2027_01_02_170000_add_maddraxikon_access.php');

    expect(fn () => $migration->down())->toThrow(RuntimeException::class)
        ->and(DB::table('rewards')->where('slug', MaddraxikonAccess::REWARD_SLUG)->exists())->toBeTrue();
});
