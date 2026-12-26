<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait MitgliederIndexAccessibilityTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function createMember(Role $role): User
    {
        return $this->createUserWithRole($role);
    }
}
