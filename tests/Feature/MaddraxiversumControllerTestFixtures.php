<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\User;
use App\Services\MaddraxiversumAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesUserWithRole;

trait MaddraxiversumControllerTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private function actingMember(string $role = 'Mitglied', int $points = 0): User
    {
        $user = $this->createUserWithRole($role);
        if ($points > 0) {
            $user->incrementTeamPoints($points);
        }

        return $user;
    }

    /**
     * Erstellt die Maddraxiversum-Belohnung und kauft sie für den User.
     */
    private function purchaseMaddraxiversumReward(User $user): void
    {
        $reward = Reward::firstOrCreate(['slug' => 'maddraxiversum'], ['title' => 'Maddraxiversum', 'description' => 'Zugang zum Maddraxiversum', 'category' => 'Minispiele', 'cost_baxx' => 100, 'is_active' => true, 'sort_order' => 0]);
        RewardPurchase::factory()->create(['user_id' => $user->id, 'wallet_team_id' => Team::membersTeam()->id, 'reward_id' => $reward->id, 'cost_baxx' => $reward->cost_baxx]);
    }

    private function grantJourneyCycles(User $user, array $cycles = [2, 3, 4]): void
    {
        foreach ($cycles as $number) {
            $reward = Reward::where('slug', MaddraxiversumAccess::slug(MaddraxiversumAccess::CYCLES[$number]))->sole();
            $user->incrementTeamPoints($reward->cost_baxx);
            RewardPurchase::factory()->create([
                'user_id' => $user->id, 'reward_id' => $reward->id,
                'wallet_team_id' => Team::membersTeam()->id, 'cost_baxx' => $reward->cost_baxx,
            ]);
        }
    }

    private function grantMapSearch(User $user): void
    {
        $reward = Reward::where('slug', MaddraxiversumAccess::slug(MaddraxiversumAccess::SEARCH))->sole();
        $user->incrementTeamPoints($reward->cost_baxx);
        RewardPurchase::factory()->create([
            'user_id' => $user->id, 'reward_id' => $reward->id,
            'wallet_team_id' => Team::membersTeam()->id, 'cost_baxx' => $reward->cost_baxx,
        ]);
    }

    private function unlockedMapMember(?array $countries = null, array $cycles = [], bool $withTwoFactor = false): User
    {
        $user = $this->createUserWithRole('Ehrenmitglied', $withTwoFactor);
        $this->grantJourneyCycles($user, $cycles);
        foreach ($countries ?? array_keys(MaddraxiversumAccess::COUNTRIES) as $country) {
            $reward = Reward::where('slug', MaddraxiversumAccess::slug($country))->sole();
            RewardPurchase::factory()->create([
                'user_id' => $user->id, 'reward_id' => $reward->id,
                'wallet_team_id' => Team::membersTeam()->id, 'cost_baxx' => $reward->cost_baxx,
            ]);
        }

        return $user;
    }

    /** Alle Orte der Karte, wie sie der Browser nach dem Öffnen nachlädt. */
    private function mapPlaces(): array
    {
        return $this->getJson('/maddraxiversum/orte')->assertOk()->json();
    }

    /** Katalog eines Regionsplans, wie ihn der Browser beim Öffnen des Plans erhält. */
    private function regionPlan(string $atlas, string $query = ''): array
    {
        return $this->get(route('maddraxiversum.region-plan', $atlas).$query)->assertOk()->viewData('plan');
    }

    /** Ein gesperrter Plan fehlt in der Karte und bleibt auch über die direkte Adresse zu. */
    private function assertRegionPlanLocked(TestResponse $page, string $atlas): void
    {
        $this->assertNotContains($atlas, $page->viewData('regionPlans'));
        $this->get(route('maddraxiversum.region-plan', $atlas))->assertForbidden();
    }

    private function startMission(User $user): void
    {
        $this->postJson('/mission/starten', ['name' => 'Testmission', 'origin' => 'A', 'destination' => 'B', 'travel_duration' => 10, 'mission_duration' => 20]);
    }
}
