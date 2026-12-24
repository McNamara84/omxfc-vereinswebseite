<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TodoStatus;
use App\Models\Team;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(TodoLivewireTestFixtures::class);

test('administration is hidden and inaccessible without responsibilities', function (): void {
    $this->actingMember();
    $this->get(route('bereiche'))->assertOk()->assertDontSee(route('verwaltung.index'));
    foreach (['index', 'antraege', 'spielleitung'] as $page) {
        $this->get(route('verwaltung.'.$page))->assertForbidden();
    }
});

test('the board landing page counts only open tasks and links to the existing workflows', function (Role $role): void {
    $person = $this->createUserWithRole(Role::Anwaerter);
    $member = $this->createUserWithRole(Role::Mitglied);
    $reviewer = $this->actingMember($role);
    $todo = $this->createTodo($reviewer, ['status' => TodoStatus::Completed, 'assigned_to' => $member->id]);
    $this->createTodo($reviewer);

    $response = $this->get(route('verwaltung.index'))->assertOk()
        ->assertSeeText('1 offener Antrag')->assertSeeText('1 offener Nachweis')
        ->assertSee(route('todos.index', ['filter' => 'pending']))
        ->assertSee(route('admin.veranstaltungen.index'))->assertSee(route('kassenbuch.index'))
        ->assertDontSee(route('verwaltung.spielleitung'))->assertDontSee($person->email);

    if ($role === Role::Admin) {
        $response->assertSee(route('kompendium.admin.search-statistics'))->assertSee(route('rewards.admin.maddraxikon'));
    } else {
        $response->assertDontSee(route('kompendium.admin.search-statistics'))->assertDontSee(route('rewards.admin.maddraxikon'));
    }

    $this->get(route('verwaltung.antraege'))->assertOk()->assertSee($person->email)
        ->assertDontSee($member->email)->assertSee(route('anwaerter.approve', $person))->assertSee(route('anwaerter.reject', $person));

    $this->get(route('todos.show', $todo))->assertOk()->assertSee('Nachbesserung anfragen');
})->with([Role::Vorstand, Role::Kassenwart, Role::Admin]);

test('completed decisions disappear from the list even when the previous page is revisited', function (string $action): void {
    Mail::fake();
    $applicant = $this->createUserWithRole(Role::Anwaerter);
    $this->actingMember(Role::Vorstand);
    $this->from(route('verwaltung.antraege'))->post(route('anwaerter.'.$action, $applicant))->assertRedirect(route('verwaltung.antraege'));
    $this->get(route('verwaltung.antraege'))->assertOk()->assertDontSee($applicant->email)->assertSeeText('keine offenen Mitgliedsanträge');
    $this->get(route('verwaltung.index'))->assertOk()->assertSeeText('0 offene Anträge');
})->with(['approve', 'reject']);

test('changing the active group preserves membership review but removes the ledger', function (): void {
    $board = $this->actingMember(Role::Vorstand);
    $group = Team::factory()->create(['name' => 'AG Test', 'personal_team' => false]);
    $group->users()->attach($board, ['role' => Role::Mitglied->value]);
    $board->switchTeam($group);
    $this->actingAs($board->refresh());
    $this->get(route('verwaltung.index'))->assertOk()->assertSee(route('verwaltung.antraege'))
        ->assertSee(route('admin.veranstaltungen.index'))->assertDontSee(route('kassenbuch.index'));
    $this->get(route('verwaltung.antraege'))->assertOk();
});

test('only active game leaders get the game management links', function (): void {
    $leader = $this->actingMember();
    $group = Team::factory()->create(['name' => 'AG Rollenspiel', 'personal_team' => false, 'user_id' => $leader->id]);
    $group->users()->attach($leader, ['role' => Role::Mitglied->value]);
    $this->actingAs($leader->refresh());

    $this->get(route('verwaltung.index'))->assertOk()->assertSee(route('teams.show', $group))
        ->assertSee(route('verwaltung.spielleitung'))->assertDontSee(route('verwaltung.antraege'))->assertDontSee(route('kassenbuch.index'));
    $this->get(route('verwaltung.antraege'))->assertForbidden();
    $this->get(route('verwaltung.spielleitung'))->assertOk()->assertSee(route('rpg.adventures.index'))
        ->assertSee(route('rpg.npcs.create'))->assertSee(route('rpg.advancements.index'))->assertSeeText('Keine offenen Anträge.')
        ->assertSee(route('verwaltung.index'));
    $group->users()->detach($leader);
    $this->get(route('verwaltung.spielleitung'))->assertForbidden();
    $this->get(route('verwaltung.index'))->assertDontSee(route('verwaltung.spielleitung'));
});
