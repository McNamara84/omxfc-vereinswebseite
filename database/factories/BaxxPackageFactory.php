<?php

namespace Database\Factories;

use App\Models\BaxxPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BaxxPackage>
 */
class BaxxPackageFactory extends Factory
{
    #[\Override]
    protected $model = BaxxPackage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Die Migration legt bereits Pakete mit 1 und 5 Baxx an.
            'baxx' => $this->faker->unique()->numberBetween(10, 1000),
            'price_cents' => $this->faker->numberBetween(100, 100000),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
