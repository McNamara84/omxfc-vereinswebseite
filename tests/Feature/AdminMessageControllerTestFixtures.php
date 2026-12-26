<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait AdminMessageControllerTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function actingAdmin(): User
    {
        return $this->createUserWithRole(Role::Admin);
    }

    private function actingMember(): User
    {
        return $this->createUserWithRole(Role::Mitglied);
    }
}
