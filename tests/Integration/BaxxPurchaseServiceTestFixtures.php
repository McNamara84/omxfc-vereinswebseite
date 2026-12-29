<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\BaxxPackage;
use App\Models\User;
use App\Services\Baxx\BaxxPurchaseService;
use App\Services\RewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait BaxxPurchaseServiceTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private BaxxPurchaseService $service;

    private RewardService $rewards;

    private User $member;

    private User $treasurer;

    private BaxxPackage $package;
}
