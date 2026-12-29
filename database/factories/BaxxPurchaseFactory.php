<?php

namespace Database\Factories;

use App\Enums\BaxxPurchaseStatus;
use App\Models\BaxxPurchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BaxxPurchase>
 */
class BaxxPurchaseFactory extends Factory
{
    #[\Override]
    protected $model = BaxxPurchase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'baxx' => 5,
            'price_cents' => 2000,
            'fee_cents' => 0,
            'status' => BaxxPurchaseStatus::Open,
        ];
    }

    public function reported(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BaxxPurchaseStatus::Reported,
            'reported_at' => now(),
        ]);
    }

    public function confirmed(): static
    {
        return $this->reported()->state(fn (array $attributes) => [
            'status' => BaxxPurchaseStatus::Confirmed,
            'paid_on' => today(),
            'confirmed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BaxxPurchaseStatus::Cancelled,
            'closed_at' => now(),
        ]);
    }

    public function refunded(): static
    {
        return $this->confirmed()->state(fn (array $attributes) => [
            'status' => BaxxPurchaseStatus::Refunded,
            'closed_at' => now(),
        ]);
    }
}
