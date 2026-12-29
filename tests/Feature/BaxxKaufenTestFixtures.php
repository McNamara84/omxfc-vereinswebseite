<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BaxxPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait BaxxKaufenTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private User $member;

    private BaxxPackage $package;
}
