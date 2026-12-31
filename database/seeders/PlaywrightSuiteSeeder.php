<?php

namespace Database\Seeders;

use App\Models\AudiobookEpisode;
use App\Models\Reward;
use App\Models\Team;
use App\Models\User;
use App\Services\RewardService;
use Illuminate\Database\Seeder;

class PlaywrightSuiteSeeder extends Seeder
{
    // RFC 6238, nur für die isolierten Browser-Tests in tests/e2e/utils/login.js.
    public const string TWO_FACTOR_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function run(): void
    {
        if (! app()->environment('testing') || config('database.default') !== 'sqlite'
            || ! str_ends_with(config('database.connections.sqlite.database'), 'playwright.sqlite')) {
            throw new \LogicException('Playwright fixtures require the isolated Playwright database.');
        }

        $this->call([
            RewardSeeder::class,
            BaxxEarningRuleSeeder::class,
            TodoCategorySeeder::class,
            TodoPlaywrightSeeder::class,
            DashboardSampleSeeder::class,
            ArbeitsgruppenPlaywrightSeeder::class,
            BookPlaywrightSeeder::class,
            FanfictionPlaywrightSeeder::class,
            KompendiumPlaywrightSeeder::class,
            FantreffenPlaywrightSeeder::class,
            CoverRatingPlaywrightSeeder::class,
            BildersuchePlaywrightSeeder::class,
            UxPreviewSeeder::class,
        ]);

        User::query()->whereIn('email', ['info@maddraxikon.com', 'ux-admin@example.com', 'ux-admin-unconfirmed@example.com'])
            ->update(User::factory()->withTwoFactorAuthentication(self::TWO_FACTOR_SECRET)->make()->only([
                'two_factor_secret', 'two_factor_confirmed_at', 'two_factor_recovery_codes',
            ]));

        $members = Team::membersTeam();
        $reader = User::factory()->create(['email' => 'playwright-reader@example.com', 'current_team_id' => $members->id]);
        $members->users()->attach($reader, ['role' => 'Mitglied']);
        foreach (['mitgliederkarte', 'statistik-top-romane'] as $slug) {
            $reward = Reward::where('slug', $slug)->firstOrFail();
            $reader->incrementTeamPoints($reward->cost_baxx);
            app(RewardService::class)->purchaseReward($reader, $reward);
        }
        $lastMonth = now()->subMonthNoOverflow()->format('m.Y');
        foreach ([
            ['F999', 'Flucht in die Todeszone', now()->addMonth()->format('d.m.Y'), 'Aufnahmensammlung', 50, 1, 2],
            ['F998', 'Überfällige Folge', $lastMonth, 'Korrekturlesung', 20, 1, 2],
            ['F997', 'Erschienene Folge', $lastMonth, 'Veröffentlichung', 100, 2, 2],
            ['F996', 'Folge ohne Rollen', now()->addYear()->format('Y'), 'Skripterstellung', 0, 0, 0],
        ] as [$number, $title, $date, $status, $progress, $filled, $total]) {
            $episode = AudiobookEpisode::create([
                'episode_number' => $number, 'title' => $title, 'author' => 'Schönenbröcher',
                'planned_release_date' => $date, 'status' => $status,
                'progress' => $progress, 'roles_total' => $total, 'roles_filled' => $filled,
            ]);
            for ($role = 1; $role <= $total; $role++) {
                $episode->roles()->create(['name' => 'Rolle '.$role, 'speaker_name' => $role <= $filled ? 'Testsprecher' : null]);
            }
        }

        // Für Testadressen keine externe Geokodierung beim Öffnen der Karte auslösen.
        User::query()->whereNull('lat')->orWhereNull('lon')->update(['lat' => 52.4, 'lon' => 13.1]);
    }
}
