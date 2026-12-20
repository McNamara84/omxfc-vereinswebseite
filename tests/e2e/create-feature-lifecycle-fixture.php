<?php

use App\Enums\Role;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\User;
use App\Services\MaddraxiversumAccess;
use App\Services\RewardService;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'sqlite'
    || ! str_ends_with(config('database.connections.sqlite.database'), 'playwright.sqlite')) {
    throw new RuntimeException('This fixture requires the isolated Playwright database.');
}
$team = Team::membersTeam();
// Sample members must not trigger real geocoding during a map test.
User::whereNull('lat')->orWhereNull('lon')->update(['lat' => 52.52, 'lon' => 13.405]);
$user = User::factory()->create(['email' => 'features-'.Str::uuid().'@example.test', 'current_team_id' => $team->id, 'lat' => 52.52, 'lon' => 13.405]);
$role = match ($argv[1] ?? '') {
    'board-review' => Role::Vorstand,
    'country-buyer' => Role::Mitglied,
    default => Role::Admin,
};
$team->users()->attach($user, ['role' => $role->value]);
if (in_array($argv[1] ?? '', ['review', 'board-review'], true)) {
    $url = app(MapFeedbackLink::class)->url(['lat' => -33.87, 'lng' => 151.21, 'zoom' => 6, 'fog' => false]);
    echo json_encode(['email' => $user->email, 'url' => $url], JSON_THROW_ON_ERROR);

    return;
}
if (($argv[1] ?? '') === 'country-admin') {
    $user->incrementTeamPoints(145);
    $base = Reward::where('slug', MaddraxiversumAccess::BASE)->sole();
    app(RewardService::class)->purchaseReward($user, $base);
    echo json_encode(['email' => $user->email], JSON_THROW_ON_ERROR);

    return;
}
if ($role === Role::Mitglied) {
    $user->incrementTeamPoints(145);
    echo json_encode(['email' => $user->email], JSON_THROW_ON_ERROR);

    return;
}
foreach (Reward::where('category', 'Statistiken')->orWhereIn('slug', ['mitgliederkarte', ...MaddraxiversumAccess::slugs()])->get() as $reward) {
    RewardPurchase::create(['user_id' => $user->id, 'reward_id' => $reward->id, 'wallet_team_id' => $team->id, 'cost_baxx' => $reward->cost_baxx, 'purchased_at' => now()]);
}
echo json_encode(['email' => $user->email], JSON_THROW_ON_ERROR);
