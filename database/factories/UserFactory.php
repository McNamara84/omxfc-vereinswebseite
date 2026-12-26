<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Jetstream\Features;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'remember_token' => Str::random(10),
            'profile_photo_path' => null,
            'current_team_id' => 1,
            'vorname' => fake()->firstName(),
            'nachname' => fake()->lastName(),
            'strasse' => fake()->streetName(),
            'hausnummer' => strval(fake()->buildingNumber()),
            'plz' => fake()->postcode(),
            'stadt' => fake()->city(),
            'land' => fake()->country(),
            'telefon' => fake()->phoneNumber(),
            'verein_gefunden' => null,
            'mitgliedsbeitrag' => 12.00,
            'notify_new_review' => false,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withTwoFactorAuthentication(?string $secret = null): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => encrypt($secret ?? app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt(json_encode([Str::random(20)])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the user should have a personal team.
     */
    public function withPersonalTeam(?callable $callback = null): static
    {
        if (! Features::hasTeamFeatures()) {
            return $this->state([]);
        }

        return $this->has(
            Team::factory()
                ->state(fn (array $attributes, User $user) => [
                    'name' => $user->name.'\'s Team',
                    'user_id' => $user->getKey(),
                    'personal_team' => true,
                ])
                ->when(is_callable($callback), $callback),
            'ownedTeams'
        )->afterCreating(function (User $user) {
            if ($user->current_team_id === 1 && $user->ownedTeams()->exists()) {
                $user->forceFill([
                    'current_team_id' => $user->ownedTeams()->first()->id,
                ])->save();
            }
        });
    }
}
