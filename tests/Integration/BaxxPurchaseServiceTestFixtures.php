<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\BaxxPackage;
use App\Models\User;
use App\Services\Baxx\BaxxPurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait BaxxPurchaseServiceTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private BaxxPurchaseService $service;

    private User $member;

    private BaxxPackage $package;
}
