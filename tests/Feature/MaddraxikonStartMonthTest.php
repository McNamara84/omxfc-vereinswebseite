<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Jobs\SyncMaddraxikonAccess;
use App\Livewire\Profile\MaddraxikonAccountPanel;
use App\Models\MaddraxikonAccessGrant;
use App\Models\MaddraxikonAccountLink;
use App\Models\User;
use App\Services\Maddraxikon\AccountLinkService;
use App\Services\Maddraxikon\MaddraxikonIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

function linkWikiAccount(User $user): MaddraxikonAccountLink
{
    return app(AccountLinkService::class)->activate($user, new MaddraxikonIdentity('subject-42', 42, 'Aruula'), 'v1', now());
}

function syncedGrant(MaddraxikonAccountLink $link, string $group, ?string $until): void
{
    MaddraxikonAccessGrant::query()->create([
        'wiki_key' => $link->wiki_key, 'wiki_user_id' => $link->wiki_user_id, 'wiki_username' => $link->wiki_username,
        'group' => $group, 'synced_until' => $until,
    ]);
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 12:00:00'));
    Queue::fake();
    Mail::fake();
    config(['maddraxikon.features.access_enabled' => true]);
});

test('the first link starts a free month, a later one does not', function (): void {
    $user = $this->createUserWithRole(Role::Mitglied);
    linkWikiAccount($user);
    Queue::assertPushed(SyncMaddraxikonAccess::class);
    expect($user->refresh()->maddraxikon_start_month_at?->toDateTimeString())->toBe('2027-01-10 12:00:00');

    app(AccountLinkService::class)->disconnect($user);
    $this->travel(50)->days();
    linkWikiAccount($user);

    expect($user->refresh()->maddraxikon_start_month_at?->toDateTimeString())->toBe('2027-01-10 12:00:00');
});

test('linking starts nothing while the feature is off', function (): void {
    config(['maddraxikon.features.access_enabled' => false]);
    $user = $this->createUserWithRole(Role::Mitglied);
    linkWikiAccount($user);

    Queue::assertNotPushed(SyncMaddraxikonAccess::class);
    expect($user->refresh()->maddraxikon_start_month_at)->toBeNull();
    Livewire::actingAs($user)->test(MaddraxikonAccountPanel::class)->assertDontSee('Zugang zum Maddraxikon');
});

test('the prepare command gives the month once to all linked active members', function (): void {
    $linked = $this->createUserWithRole(Role::Mitglied);
    $known = $this->createUserWithRole(Role::Mitglied);
    $applicant = $this->createUserWithRole(Role::Anwaerter);
    $disconnected = $this->createUserWithRole(Role::Mitglied);
    $unlinked = $this->createUserWithRole(Role::Mitglied);
    foreach ([$linked, $known, $applicant] as $user) {
        MaddraxikonAccountLink::factory()->for($user)->create();
    }
    MaddraxikonAccountLink::factory()->for($disconnected)->disconnected()->create();
    $known->forceFill(['maddraxikon_start_month_at' => '2026-12-01 08:00:00'])->save();
    $months = fn (): array => array_map(
        fn (User $user): ?string => $user->refresh()->maddraxikon_start_month_at?->toDateTimeString(),
        [$linked, $known, $applicant, $disconnected, $unlinked],
    );

    $this->artisan('maddraxikon:prepare-access', ['--dry-run' => true])
        ->expectsOutputToContain('Mitglieder ohne Startmonat: 1')->assertSuccessful();
    expect($months())->toBe([null, '2026-12-01 08:00:00', null, null, null]);
    Queue::assertNotPushed(SyncMaddraxikonAccess::class);

    $this->artisan('maddraxikon:prepare-access')
        ->expectsOutputToContain('Vergebene Startmonate: 1')->assertSuccessful();
    expect($months())->toBe(['2027-01-10 12:00:00', '2026-12-01 08:00:00', null, null, null]);
    Queue::assertPushed(SyncMaddraxikonAccess::class);

    $this->travel(1)->days();
    $this->artisan('maddraxikon:prepare-access')
        ->expectsOutputToContain('Vergebene Startmonate: 0')->assertSuccessful();
    expect($months()[0])->toBe('2027-01-10 12:00:00');
});

test('the profile explains the current access', function (Role $role, ?string $start, array $grant, array $see, array $hide): void {
    $user = $this->createUserWithRole($role);
    $user->forceFill(['maddraxikon_start_month_at' => $start])->save();
    $link = MaddraxikonAccountLink::factory()->for($user)->create();
    if ($grant !== []) {
        syncedGrant($link, ...$grant);
    }

    $panel = Livewire::actingAs($user)->test(MaddraxikonAccountPanel::class)->assertSee('Zugang zum Maddraxikon');
    foreach ($see as $text) {
        $panel->assertSee($text);
    }
    foreach ($hide as $text) {
        $panel->assertDontSee($text);
    }
})->with([
    'synced card' => [Role::Mitglied, '2027-01-05 12:00:00', ['monatskarte', '2027-02-05 12:00:00'], ['Voller Zugang bis 5. Februar 2027, 12:00 Uhr'], ['Freischaltung läuft', 'Kein Zugang']],
    'not synced yet' => [Role::Mitglied, '2027-01-05 12:00:00', [], ['Voller Zugang bis 5. Februar 2027', 'Freischaltung läuft, das dauert höchstens fünf Minuten'], ['Kein Zugang']],
    'active author' => [Role::Mitglied, null, ['wiki-autor', '2027-02-05 12:00:00'], ['Freier Zugang als aktiver Autor'], ['Freischaltung läuft', 'Kein Zugang']],
    'honorary member' => [Role::Ehrenmitglied, null, ['monatskarte', '2027-02-25 12:00:00'], ['Freier Zugang als Ehrenmitglied'], ['Freischaltung läuft', 'Kein Zugang']],
    'expired' => [Role::Mitglied, '2026-11-05 12:00:00', [], ['Kein Zugang', 'Zur Monatskarte'], ['Voller Zugang', 'Freischaltung läuft']],
]);

test('the privacy page describes the access only while it is used', function (): void {
    $this->get(route('datenschutz'))->assertOk()->assertSee('letzten 90 Tage');
    config(['maddraxikon.features.access_enabled' => false]);
    $this->get(route('datenschutz'))->assertOk()->assertDontSee('letzten 90 Tage');
});
