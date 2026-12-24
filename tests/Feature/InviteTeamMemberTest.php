<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Jetstream\Features;
use Laravel\Jetstream\Http\Livewire\TeamMemberManager;
use Laravel\Jetstream\Mail\TeamInvitation;
use Livewire\Livewire;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('team members can be invited to team', function (): void {
    if (! Features::sendsTeamInvitations()) {
        $this->markTestSkipped('Team invitations not enabled.');
    }
    Mail::fake();
    $this->actingAs($user = User::factory()->withPersonalTeam()->create());
    Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])->set('addTeamMemberForm', ['email' => 'test@example.com', 'role' => Role::Admin->value])->call('addTeamMember');
    Mail::assertQueued(TeamInvitation::class);
    expect($user->currentTeam->fresh()->teamInvitations)->toHaveCount(1);
});

test('team member invitations can be cancelled', function (): void {
    if (! Features::sendsTeamInvitations()) {
        $this->markTestSkipped('Team invitations not enabled.');
    }
    Mail::fake();
    $this->actingAs($user = User::factory()->withPersonalTeam()->create());
    // Add the team member...
    $component = Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])->set('addTeamMemberForm', ['email' => 'test@example.com', 'role' => Role::Admin->value])->call('addTeamMember');
    $invitationId = $user->currentTeam->fresh()->teamInvitations->first()->id;
    // Cancel the team invitation...
    $component->call('cancelTeamInvitation', $invitationId);
    expect($user->currentTeam->fresh()->teamInvitations)->toHaveCount(0);
});

test('only the invited account can preview and then accept a signed invitation', function (): void {
    $owner = User::factory()->withPersonalTeam()->create();
    $team = $owner->currentTeam;
    $member = User::factory()->withPersonalTeam()->create();
    $invitation = $team->teamInvitations()->create(['email' => $member->email, 'role' => Role::Mitglied->value]);
    $preview = URL::signedRoute('team-invitations.preview', $invitation);
    $accept = URL::signedRoute('team-invitations.accept', $invitation);

    $this->withoutVite();
    (new TeamInvitation($invitation))->assertSeeInHtml($preview, false);
    $this->get($preview)->assertRedirect(route('login'));
    $this->actingAs($owner)->get($preview)->assertForbidden()->assertDontSee($accept);
    $this->actingAs($member)->get(URL::temporarySignedRoute('team-invitations.preview', now()->subMinute(), $invitation))->assertForbidden();
    $this->get($preview)->assertOk()->assertSeeText('Einladung annehmen')->assertSee($accept);
    $this->assertDatabaseHas('team_invitations', ['id' => $invitation->id]);
    $this->get($accept)->assertRedirect(config('fortify.home'));
    $this->assertDatabaseMissing('team_invitations', ['id' => $invitation->id]);
    $this->get($preview)->assertNotFound();
});
