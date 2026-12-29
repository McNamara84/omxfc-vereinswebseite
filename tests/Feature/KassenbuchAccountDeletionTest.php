<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\Role;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('bookings and balance survive the account deletion of their creator', function (Role $role): void {
    $creator = $this->actingMember($role);
    $team = Team::membersTeam();
    $income = KassenbuchEntry::factory()->einnahme(80.0)->create(['team_id' => $team->id, 'created_by' => $creator->id]);
    $expense = KassenbuchEntry::factory()->ausgabe(30.0)->create(['team_id' => $team->id, 'created_by' => $creator->id]);
    Kassenstand::updateOrCreate(['team_id' => $team->id], ['betrag' => 50.0, 'letzte_aktualisierung' => now()]);

    Livewire::test(DeleteUserForm::class)->set('password', 'password')->call('deleteUser')->assertHasNoErrors();

    $this->assertModelMissing($creator);
    $this->assertDatabaseHas('kassenbuch_entries', ['id' => $income->id, 'created_by' => null, 'betrag' => 80.0]);
    $this->assertDatabaseHas('kassenbuch_entries', ['id' => $expense->id, 'created_by' => null, 'betrag' => -30.0]);
    expect((float) KassenbuchEntry::where('team_id', $team->id)->sum('betrag'))->toBe(50.0)
        ->and((float) Kassenstand::where('team_id', $team->id)->value('betrag'))->toBe(50.0);
})->with([
    'Kassenwart' => Role::Kassenwart,
    'Vorstand' => Role::Vorstand,
    'Admin' => Role::Admin,
]);

test('soft deleted bookings survive the account deletion of their creator', function (): void {
    $creator = $this->createUserWithRole(Role::Kassenwart);
    $entry = KassenbuchEntry::factory()->create(['team_id' => Team::membersTeam()->id, 'created_by' => $creator->id]);
    $entry->delete();

    app(DeleteUser::class)->delete($creator);

    expect(KassenbuchEntry::onlyTrashed()->find($entry->id))->not->toBeNull()
        ->created_by->toBeNull();
});

test('bookings survive when an admin removes their creator from the club', function (): void {
    $creator = $this->createUserWithRole(Role::Kassenwart);
    $entry = KassenbuchEntry::factory()->create(['team_id' => Team::membersTeam()->id, 'created_by' => $creator->id]);
    $this->actingAdmin();

    $this->delete(route('mitglieder.remove', $creator))->assertSessionHas('status');

    $this->assertModelMissing($creator);
    $this->assertDatabaseHas('kassenbuch_entries', ['id' => $entry->id, 'created_by' => null]);
});

test('kassenbuch names a deleted creator without linking to a profile', function (): void {
    $creator = $this->createUserWithRole(Role::Kassenwart);
    $creatorName = $creator->name;
    $team = Team::membersTeam();
    KassenbuchEntry::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id, 'beschreibung' => 'Saalmiete']);
    app(DeleteUser::class)->delete($creator);
    $viewer = $this->actingKassenwart();
    KassenbuchEntry::factory()->create(['team_id' => $team->id, 'created_by' => $viewer->id, 'beschreibung' => 'Spende']);

    $this->get(route('kassenbuch.index'))
        ->assertOk()
        ->assertSee('Saalmiete')
        ->assertSee('Gelöschtes Konto')
        ->assertDontSee($creatorName)
        ->assertDontSee(route('profile.view', $creator->id).'"', false)
        ->assertSee(route('profile.view', $viewer->id).'"', false);
});

test('rolling back refuses to run while bookings of deleted accounts exist', function (): void {
    $creator = $this->createUserWithRole(Role::Kassenwart);
    $entry = KassenbuchEntry::factory()->create(['team_id' => Team::membersTeam()->id, 'created_by' => $creator->id]);
    app(DeleteUser::class)->delete($creator);
    $migration = require database_path('migrations/2026_12_31_120000_keep_kassenbuch_entries_of_deleted_users.php');

    expect(fn () => $migration->down())->toThrow(\RuntimeException::class, '1 Buchung');

    $this->assertDatabaseHas('kassenbuch_entries', ['id' => $entry->id, 'created_by' => null]);
});
