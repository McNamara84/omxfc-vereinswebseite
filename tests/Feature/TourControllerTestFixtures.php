<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TourAssignmentSource;
use App\Enums\TourAssignmentStatus;
use App\Models\TourAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait TourControllerTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function createMember(bool $withTwoFactor = false): User
    {
        return $this->createUserWithRole(Role::Mitglied, $withTwoFactor);
    }

    private function createPendingAssignment(User $user, ?int $tourVersion = null): TourAssignment
    {
        return TourAssignment::create(['user_id' => $user->id, 'tour_key' => 'hauptmenue', 'tour_version' => $tourVersion ?? (int) config('tours.hauptmenue.version'), 'status' => TourAssignmentStatus::Pending, 'assigned_via' => TourAssignmentSource::System, 'assigned_by_user_id' => null, 'assigned_at' => now(), 'metadata' => []]);
    }
}
