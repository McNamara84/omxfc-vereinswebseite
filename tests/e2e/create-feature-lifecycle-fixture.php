<?php

use App\Enums\Role;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\User;
use App\Services\MaddraxiversumAccess;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use Database\Seeders\PlaywrightSuiteSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'sqlite'
    || ! str_ends_with(config('database.connections.sqlite.database'), 'playwright.sqlite')) {
    throw new RuntimeException('This fixture requires the isolated Playwright database.');
}
if (in_array($argv[1] ?? '', ['lock-beljeq', 'restore-beljeq'], true)) {
    // The array cache is process-local. Waiting workers must not write to playwright.sqlite.
    $lock = Cache::store('file')->lock('playwright-beljeq-price', 180, $argv[2] ?? null);
    $restore = $argv[1] === 'restore-beljeq';
    if ($restore) {
        if (! $lock->isOwnedByCurrentProcess()) {
            throw new RuntimeException('The Beljeq price fixture no longer owns its lock.');
        }
    } else {
        $lock->block(360);
    }

    try {
        // Reset before every attempt as well as after failures or timeouts.
        Reward::where('slug', MaddraxiversumAccess::slug('beljeq'))->sole()->update(['cost_baxx' => 10]);
        echo json_encode(['owner' => $lock->owner()], JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        $lock->release();
        throw $exception;
    }
    if ($restore) {
        $lock->release();
    }

    return;
}
$team = Team::membersTeam();
// Sample members must not trigger real geocoding during a map test.
User::whereNull('lat')->orWhereNull('lon')->update(['lat' => 52.52, 'lon' => 13.405]);
$identity = ($argv[1] ?? '') === 'layout'
    ? ['name' => 'Mara Mitglied', 'vorname' => 'Mara', 'nachname' => 'Mitglied']
    : [];
$role = match ($argv[1] ?? '') {
    'board-review', 'country-review' => Role::Vorstand,
    'country-buyer', 'search-buyer', 'layout' => Role::Mitglied,
    default => Role::Admin,
};
$user = User::factory()->when($role === Role::Admin, fn ($factory) => $factory->withTwoFactorAuthentication(PlaywrightSuiteSeeder::TWO_FACTOR_SECRET))
    ->create([...$identity, 'email' => 'features-'.Str::uuid().'@example.test', 'current_team_id' => $team->id, 'lat' => 52.52, 'lon' => 13.405]);
$team->users()->attach($user, ['role' => $role->value]);
if (in_array($argv[1] ?? '', ['review', 'board-review', 'country-review'], true)) {
    $links = app(MapFeedbackLink::class);
    $url = $argv[1] === 'country-review'
        ? $links->url(['lat' => 47.37174, 'lng' => 8.54226, 'zoom' => 12, 'fog' => true], ['suizza'])
        : $links->url(['lat' => -33.87, 'lng' => 151.21, 'zoom' => 6, 'fog' => false]);
    echo json_encode(['email' => $user->email, 'url' => $url], JSON_THROW_ON_ERROR);

    return;
}
if (in_array($argv[1] ?? '', ['country-admin', 'country-buyer', 'district-admin', 'search-buyer'], true)) {
    $user->incrementTeamPoints(in_array($argv[1], ['district-admin', 'search-buyer'], true) ? 150 : 145);
    $rewards = $argv[1] === 'country-buyer' ? [] : [Reward::where('slug', MaddraxiversumAccess::BASE)->sole()];
} else {
    $slugs = MaddraxiversumAccess::slugs();
    $lockedCountry = match ($argv[1] ?? '') {
        'without-nevada' => 'nevada',
        'without-alaska' => 'alaska',
        default => null,
    };
    if ($lockedCountry !== null) {
        $slugs = array_diff($slugs, [MaddraxiversumAccess::slug($lockedCountry)]);
    }
    $rewards = Reward::where('category', 'Statistiken')->orWhereIn('slug', ['mitgliederkarte', ...$slugs])->get();
}
foreach ($rewards as $reward) {
    RewardPurchase::create(['user_id' => $user->id, 'reward_id' => $reward->id, 'wallet_team_id' => $team->id, 'cost_baxx' => $reward->cost_baxx, 'purchased_at' => now()]);
}
echo json_encode(['email' => $user->email], JSON_THROW_ON_ERROR);
