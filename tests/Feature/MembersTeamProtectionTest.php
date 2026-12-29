<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\DeleteTeamForm;
use Laravel\Jetstream\Http\Livewire\UpdateTeamNameForm;
use Livewire\Livewire;
use LogicException;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->owner = $this->actingAdmin();
    $this->team = Team::membersTeam();
    $this->team->update(['user_id' => $this->owner->id]);
    $this->entry = KassenbuchEntry::factory()->create(['team_id' => $this->team->id, 'created_by' => $this->owner->id]);
    Kassenstand::updateOrCreate(['team_id' => $this->team->id], ['betrag' => 50.0, 'letzte_aktualisierung' => now()]);
});

test('the owner cannot delete the members team on the team page', function (): void {
    $this->get(route('teams.show', $this->team))->assertOk()->assertDontSee('team-loeschen');

    Livewire::test(DeleteTeamForm::class, ['team' => $this->team->fresh()])->call('deleteTeam')->assertForbidden();

    $this->assertModelExists($this->team);
    $this->assertModelExists($this->entry);
    $this->assertDatabaseHas('kassenstand', ['team_id' => $this->team->id, 'betrag' => 50.0]);
});

test('purging the members team is refused even when nobody has it selected', function (): void {
    User::query()->where('current_team_id', $this->team->id)->update(['current_team_id' => $this->team->id + 1000]);

    expect(fn () => $this->team->purge())->toThrow(LogicException::class, 'Mitglieder');

    $this->assertModelExists($this->team);
    $this->assertModelExists($this->entry);
    $this->assertDatabaseHas('team_user', ['team_id' => $this->team->id, 'user_id' => $this->owner->id]);
});

test('the members team keeps its name on the team page', function (): void {
    Livewire::test(UpdateTeamNameForm::class, ['team' => $this->team->fresh()])
        ->set('state.name', 'Archiv')->call('updateTeamName')->assertForbidden();

    expect($this->team->fresh()->name)->toBe('Mitglieder');
});

test('the members team keeps its name in the working group form', function (): void {
    $successor = $this->createUserWithRole(Role::Vorstand);

    $this->put(route('arbeitsgruppen.update', $this->team), ['name' => 'Archiv', 'leader_id' => $successor->id])
        ->assertSessionHasErrors(['name' => 'Das Team „Mitglieder“ kann nicht umbenannt werden.']);
    expect($this->team->fresh())->name->toBe('Mitglieder')->user_id->toBe($this->owner->id);

    $this->put(route('arbeitsgruppen.update', $this->team), ['name' => 'Mitglieder', 'leader_id' => $successor->id])
        ->assertSessionHasNoErrors();
    expect($this->team->fresh()->user_id)->toBe($successor->id);
});

test('deleting a working group moves everyone who had it selected to the members team', function (): void {
    $group = Team::factory()->create(['name' => 'AG Test', 'user_id' => $this->owner->id, 'personal_team' => false]);
    $member = $this->createUserWithRole(Role::Mitglied);
    $group->users()->attach($member, ['role' => Role::Mitwirkender->value]);
    $formerMember = $this->createUserWithRole(Role::Mitglied);
    User::query()->whereKey([$this->owner->id, $member->id, $formerMember->id])->update(['current_team_id' => $group->id]);

    Livewire::test(DeleteTeamForm::class, ['team' => $group->fresh()])->call('deleteTeam')->assertHasNoErrors();

    $this->assertModelMissing($group);
    $this->assertDatabaseMissing('team_user', ['team_id' => $group->id]);
    expect(User::query()->whereKey([$this->owner->id, $member->id, $formerMember->id])->pluck('current_team_id')->unique()->all())
        ->toBe([$this->team->id]);
});
