<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait DashboardControllerTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function actingAdmin(): User
    {
        return $this->createUserWithRole(Role::Admin);
    }

    private function createApplicant(): User
    {
        $team = Team::membersTeam();
        $user = User::factory()->create(['current_team_id' => $team->id]);
        $team->users()->attach($user, ['role' => Role::Anwaerter->value]);

        return $user;
    }
}
