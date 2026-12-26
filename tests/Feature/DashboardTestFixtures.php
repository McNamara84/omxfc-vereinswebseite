<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait DashboardTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;
}
