<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;

trait ActivityFeedTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function actingMember(Role $role = Role::Mitglied): User
    {
        return $this->createUserWithRole($role);
    }

    private function dashboardWithLoadedFeed(): TestResponse
    {
        // A preceding Livewire interaction flushes its test configuration, so
        // enable resolved rendering immediately before each content assertion.
        // DashboardActivityFeedTest separately covers the deferred response.
        Livewire::withoutLazyLoading();

        return $this->get('/dashboard');
    }
}
