<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Jetstream\DeleteUser;
use App\Enums\Role;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use App\Services\RpgAccess;
use App\Services\TeamSuccession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

covers(TeamSuccession::class, DeleteUser::class);

beforeEach(function (): void {
    $this->club = Team::membersTeam();
    $this->club->users()->detach();
});

function workingGroupLedBy(User $leader, string $name = 'AG Test'): Team
{
    $group = Team::query()->firstOrNew(['name' => $name])->fill(['user_id' => $leader->id, 'personal_team' => false]);
    $group->save();
    $group->users()->attach($leader, ['role' => Role::Mitglied->value]);

    return $group;
}

test('the members team and its cash book pass to the longest serving board member', function (array $roles, int $successor): void {
    $candidates = array_map(fn (Role $role): User => $this->createUserWithRole($role), $roles);
    $owner = $this->actingMember(Role::Admin);
    $this->club->update(['user_id' => $owner->id]);
    $entry = KassenbuchEntry::factory()->create(['team_id' => $this->club->id, 'created_by' => $owner->id]);
    Kassenstand::updateOrCreate(['team_id' => $this->club->id], ['betrag' => 50.0, 'letzte_aktualisierung' => now()]);

    Livewire::test(DeleteUserForm::class)->set('password', 'password')->call('deleteUser')->assertHasNoErrors();

    $this->assertModelMissing($owner);
    expect($this->club->fresh()->user_id)->toBe($candidates[$successor]->id)
        ->and($candidates[$successor]->fresh()->role())->toBe($roles[$successor]);
    $this->assertModelExists($entry);
    $this->assertDatabaseHas('kassenstand', ['team_id' => $this->club->id, 'betrag' => 50.0]);
})->with([
    'admin before everyone else' => [[Role::Mitglied, Role::Kassenwart, Role::Vorstand, Role::Admin, Role::Admin], 3],
    'board without another admin' => [[Role::Mitglied, Role::Kassenwart, Role::Vorstand], 2],
    'treasurer as last resort' => [[Role::Ehrenmitglied, Role::Kassenwart], 1],
]);

test('the account stays while nobody could take over the members team', function (): void {
    $this->createUserWithRole(Role::Mitglied);
    $owner = $this->actingMember(Role::Admin);
    $this->club->update(['user_id' => $owner->id]);

    Livewire::test(DeleteUserForm::class)->call('confirmUserDeletion')->set('password', 'password')->call('deleteUser')
        ->assertHasErrors(['account'])
        ->assertSee('Niemand sonst ist Admin, Vorstand oder Kassenwart');

    expect($this->club->fresh()->user_id)->toBe($owner->id)
        ->and($owner->fresh()->role())->toBe(Role::Admin);
});

test('a working group passes to its longest serving member', function (?string $selectedBy): void {
    $this->createUserWithRole(Role::Admin);
    $first = $this->createUserWithRole(Role::Mitglied);
    $second = $this->createUserWithRole(Role::Vorstand);
    $leader = $this->actingMember(Role::Mitglied);
    $group = workingGroupLedBy($leader);
    $group->users()->attach($first, ['role' => Role::Mitwirkender->value]);
    $group->users()->attach($second, ['role' => Role::Mitwirkender->value]);
    if ($selectedBy !== null) {
        ($selectedBy === 'leader' ? $leader : $first)->forceFill(['current_team_id' => $group->id])->save();
    }

    Livewire::test(DeleteUserForm::class)->set('password', 'password')->call('deleteUser')->assertHasNoErrors();

    $this->assertModelMissing($leader);
    expect($group->fresh()->user_id)->toBe($first->id)
        ->and($group->users()->orderBy('users.id')->pluck('role', 'users.id')->all())
        ->toBe([$first->id => Role::Mitglied->value, $second->id => Role::Mitwirkender->value]);
    $this->actingAs($first->fresh())->get(route('teams.show', $group))->assertOk();
})->with(['selected by nobody' => null, 'selected by the leader' => 'leader', 'selected by a member' => 'member']);

test('applicants and leftovers of deleted accounts do not take over a working group', function (): void {
    $leader = $this->createUserWithRole(Role::Mitglied);
    $group = workingGroupLedBy($leader);
    Membership::query()->create(['team_id' => $group->id, 'user_id' => $leader->id + 1000, 'role' => Role::Mitwirkender->value]);
    $group->users()->attach($this->createUserWithRole(Role::Anwaerter), ['role' => Role::Mitwirkender->value]);
    $member = $this->createUserWithRole(Role::Ehrenmitglied);
    $group->users()->attach($member, ['role' => Role::Mitwirkender->value]);

    app(DeleteUser::class)->delete($leader);

    expect($group->fresh()->user_id)->toBe($member->id);
});

test('a working group without another member passes to the club admin', function (): void {
    $admin = $this->createUserWithRole(Role::Admin);
    $leader = $this->createUserWithRole(Role::Mitglied);
    $group = workingGroupLedBy($leader);

    app(DeleteUser::class)->delete($leader);

    expect($group->fresh()->user_id)->toBe($admin->id);
    $this->assertDatabaseHas('team_user', ['team_id' => $group->id, 'user_id' => $admin->id, 'role' => Role::Admin->value]);
});

test('the role playing group keeps its item types and gets a working leader', function (): void {
    $leader = $this->createUserWithRole(Role::Mitglied);
    $member = $this->createUserWithRole(Role::Mitglied);
    $group = workingGroupLedBy($leader, 'AG Rollenspiel');
    $group->users()->attach($member, ['role' => Role::Mitwirkender->value]);
    DB::table('rpg_ammunition_profiles')->insert(['team_id' => $group->id, 'reference' => 'test-profile', 'name' => 'Pfeile', 'unit' => 'Stück']);

    app(DeleteUser::class)->delete($leader);

    $this->assertDatabaseHas('rpg_ammunition_profiles', ['team_id' => $group->id, 'reference' => 'test-profile']);
    expect(app(RpgAccess::class)->isLeader($member->fresh()))->toBeTrue();
});

test('a selected personal team disappears together with its owner', function (): void {
    $user = User::factory()->withPersonalTeam()->create();
    $personalTeam = $user->ownedTeams()->sole();
    $user->forceFill(['current_team_id' => $personalTeam->id])->save();

    app(DeleteUser::class)->delete($user);

    $this->assertModelMissing($user);
    $this->assertModelMissing($personalTeam);
});

test('removing or rejecting someone hands over their working group', function (Role $role, string $method, string $route): void {
    $leader = $this->createUserWithRole($role);
    $member = $this->createUserWithRole(Role::Mitglied);
    $group = workingGroupLedBy($leader);
    $group->users()->attach($member, ['role' => Role::Mitwirkender->value]);
    $leader->createToken('Test');
    $this->actingAdmin();

    $this->{$method}(route($route, $leader))->assertSessionHas('status');

    $this->assertModelMissing($leader);
    $this->assertDatabaseMissing('team_user', ['user_id' => $leader->id]);
    $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $leader->id, 'tokenable_type' => User::class]);
    expect($group->fresh()->user_id)->toBe($member->id);
    $this->actingAs($member->fresh())->get(route('teams.show', $group))->assertOk();
})->with([
    'removed member' => [Role::Mitglied, 'delete', 'mitglieder.remove'],
    'rejected applicant' => [Role::Anwaerter, 'post', 'anwaerter.reject'],
]);
