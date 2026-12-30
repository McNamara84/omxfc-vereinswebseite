<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUploadImages;
use Tests\Concerns\CreatesUserWithRole;

trait ArbeitsgruppenControllerTestFixtures
{
    use CreatesUploadImages;
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function createMemberWithRole(string $role = 'Mitglied'): User
    {
        return $this->createUserWithRole($role);
    }
}
