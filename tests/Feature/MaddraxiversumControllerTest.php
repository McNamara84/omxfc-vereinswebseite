<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BaxxEarningRule;
use App\Models\MaddraxiversumBaxxSpecialOffer;
use App\Models\Reward;
use App\Models\Team;
use App\Models\UserPoint;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\MaddraxiversumAccess;
use App\Services\RewardService;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    Config::set('app.testing_minimal_layout', true);
});

test('maddraxikon redirects to the existing member map', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'))
        ->get('/maddraxikon')->assertRedirectToRoute('maddraxiversum.index');
});

test('MAPDRAX omits the member breadcrumbs and keeps its page title while the member map retains breadcrumbs', function (): void {
    Config::set('app.testing_minimal_layout', false);
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $this->get(route('maddraxiversum.index'))->assertOk()
        ->assertSee('<title>MAPDRAX – Offizieller MADDRAX Fanclub e. V.</title>', false)
        ->assertDontSee('website-feedback-root')
        ->assertSee('data-map-feedback')
        ->assertSee('href="https://de.maddraxikon.com/">Maddraxikon</a>', false)
        ->assertSee('Contains OS data')
        ->assertSee('produced using Copernicus WorldDEM-30')
        ->assertSee('OpenStreetMap-Mitwirkende')
        ->assertDontSee('aria-label="Brotkrumen"', false);
    $this->get(route('mitglieder.karte'))->assertOk()
        ->assertSee('website-feedback-root')
        ->assertSee('aria-label="Brotkrumen"', false);
});

test('index shows map when user has unlocked reward', function (): void {
    $user = $this->actingMember('Mitglied', 15);
    $this->purchaseMaddraxiversumReward($user);
    $this->actingAs($user);
    $response = $this->get('/maddraxiversum');
    $response->assertOk();
    $response->assertViewIs('maddraxiversum.index');
    $response->assertViewHas('showMap', true);
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Grotta Gigante');
    $response->assertSee('data-tile-url="'.url('maddraxiversum/karte/ittalya/{z}/{x}/{y}').'"', false)
        ->assertSee('data-max-zoom="12"', false)
        ->assertSee('data-world-zoom="6"', false)
        ->assertSee('data-maddraxiversum-labels checked', false)
        ->assertSee('data-maddraxiversum-cities checked', false)
        ->assertDontSee('data-maddraxiversum-wiki-cities')
        ->assertDontSee('maddraxikon-staedte')
        ->assertSee('aria-controls="map-settings"', false)
        ->assertSee('data-place-filter="tech"', false)
        ->assertSee('data-place-filter="bunker"', false)
        ->assertSee('data-sea-zoom="9"', false)
        ->assertSee('data-place-filter="hydritenorte"', false)
        ->assertSee('data-place-filter="hydrit"', false)
        ->assertSee('data-place-filter="abandoned"', false)
        ->assertSee('data-place-filter="station"', false)
        ->assertDontSee('Ortsregister')
        ->assertDontSee('Relief 2556')
        ->assertSee('data-maddraxiversum-journeys checked', false)
        ->assertDontSee('data-journey-view')
        ->assertDontSee('Atlantikübersicht')
        ->assertSee('data-journeys-url="'.route('maddraxiversum.journeys', 'ittalya').'"', false)
        ->assertDontSee('data-world-journeys-url')
        ->assertSee('data-labels-url="'.route('maddraxiversum.labels', 'ittalya').'"', false)
        ->assertDontSee('data-world-labels-url')
        ->assertDontSee('data-world-tile-url')
        ->assertDontSee('data-maddraxiversum-fog');
});

test('index hides map when reward not purchased', function (): void {
    $user = $this->actingMember('Mitglied', 2);
    $this->actingAs($user);
    $response = $this->get('/maddraxiversum');
    $response->assertOk();
    $response->assertViewHas('showMap', false);
    $response->assertDontSee('data-tile-url');
    $response->assertDontSee('data-places')->assertDontSee('Grotta Gigante');
    $response->assertSee('Belohnungen einlösen');
});

test('index shows effective maddraxiversum rule when reward is locked', function (): void {
    $user = $this->actingMember('Mitglied', 2);
    $this->actingAs($user);
    MaddraxiversumBaxxSpecialOffer::create(['points' => 4, 'every_count' => 2, 'ends_at' => now()->addDay(), 'is_active' => true]);
    $response = $this->get('/maddraxiversum');
    $response->assertOk();
    $response->assertSee('Aktuelle Vergaberegel für Missionen');
    $response->assertSee('4 Baxx pro 2 Missionen');
    $response->assertSee('Sonderaktion: Jetzt für einen begrenzten Zeitraum 2 Baxx pro Mission!');
});

test('only club admins with map access can enable or request legacy wiki markers', function (): void {
    $this->mock(MaddraxikonApiClient::class)->shouldReceive('mapCities')->never();
    $this->getJson('/maddraxikon-staedte')->assertUnauthorized();
    $this->actingAs($this->actingMember('Admin'))->getJson('/maddraxikon-staedte')->assertForbidden();
    foreach (['Mitglied', 'Mitwirkender', 'Kassenwart', 'Vorstand'] as $role) {
        $user = $this->actingMember($role);
        $this->purchaseMaddraxiversumReward($user);
        $this->actingAs($user)->get('/maddraxiversum')->assertOk()->assertSee('data-maddraxiversum-cities')
            ->assertDontSee('Wiki-Städte')->assertDontSee('data-maddraxiversum-wiki-cities')->assertDontSee('maddraxikon-staedte');
        $this->getJson('/maddraxikon-staedte?nebel=aus')->assertForbidden();
    }

    $owner = $this->unlockedMapMember(withTwoFactor: true);
    $this->actingAs($owner)->get('/maddraxiversum')->assertOk()->assertDontSee('Wiki-Städte');
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Züri');
    $this->getJson('/maddraxikon-staedte')->assertForbidden();
    $group = Team::factory()->create(['personal_team' => false, 'name' => 'AG Karte']);
    $group->users()->attach($owner, ['role' => 'Admin']);
    $owner->forceFill(['current_team_id' => $group->id])->save();
    $this->actingAs($owner->fresh())->get('/maddraxiversum')->assertOk()->assertDontSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertForbidden();
});

test('wiki access follows the club admin role across a team switch and ends when the role is revoked', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $group = Team::factory()->create(['personal_team' => false, 'name' => 'AG Karte']);
    $group->users()->attach($admin, ['role' => 'Mitglied']);
    $admin->forceFill(['current_team_id' => $group->id])->save();
    $this->mock(MaddraxikonApiClient::class)->shouldReceive('mapCities')->once()->andReturn([]);
    $this->actingAs($admin->fresh())->get('/maddraxiversum')->assertOk()->assertSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertOk();

    Team::membersTeam()->users()->updateExistingPivot($admin->id, ['role' => 'Mitglied']);
    $this->actingAs($admin->fresh())->get('/maddraxiversum')->assertOk()
        ->assertSee('data-maddraxiversum-cities')->assertDontSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertForbidden();
});

test('admins can inspect legacy wiki markers with their world access or a restricted review link', function (): void {
    $city = fn (float $lat, float $lon) => ['printouts' => ['Koordinaten' => [compact('lat', 'lon')]]];
    Http::fake(['de.maddraxikon.com/*' => Http::response(['query' => ['results' => [
        'Rooma' => $city(41.9, 12.48),
        'Paleemo' => $city(38.12, 13.36),
        'Caglaari' => $city(39.22, 9.12),
        'Züri' => $city(47.37174, 8.54226),
        'Geneeva' => $city(46.204444, 6.143056),
        'Baasel' => $city(47.55814, 7.58769),
        'Constanz' => $city(47.66336, 9.17598),
        'Ambuur' => $city(53.550556, 9.993333),
        'Beelinn' => $city(52.518611, 13.408333),
        'Aarachne' => $city(50.775278, 6.083889),
        'Praaha' => $city(50.088611, 14.421389),
        'Metz' => $city(49.119722, 6.176944),
        'Parii' => $city(48.856667, 2.351667),
        'Noont' => $city(47.217222, -1.553889),
        'Bryssels' => $city(50.843333, 4.363056),
        'Moong' => $city(50.453333, 3.949167),
        'Antwerpen' => $city(51.216667, 4.4),
        'Ostende' => $city(51.216667, 2.9),
        'Landán' => $city(51.50939, -0.11832),
        'Holyhead' => $city(53.309, -4.633),
        'Hivernal City' => $city(52.864387, 0.172972),
        'Sainpeert' => $city(49.455, -2.538611),
        'Cornock' => $city(49.453, -2.526),
        'Portland' => $city(50.55, -2.44),
        'Nordsee' => $city(51.2, 1.86),
        'Amerdaam' => $city(52.370197, 4.890444),
        'Doggarland' => $city(60.84, 2.65),
        'Blutnadel' => $city(54.182, 7.884),
        'Insel bei En’jak' => $city(51.466, 1.47),
        'Orkney' => $city(59.02, -2.98),
        'Shetland' => $city(60.24, -1.24),
        'Skagerrak' => $city(57.88, 9.35),
        'Bergen' => $city(60.38, 5.34),
        'Aalsuund' => $city(62.466667, 6.166667),
        'Eindhoven' => $city(51.44, 5.48),
        'Atlantik' => $city(49.69, -5.8),
        'Paan’ma' => $city(8.61, -80.1),
        'Keloid Island' => $city(38.88, -74.14),
        'Südatlantik' => $city(-37.11, -12.28),
        'Thul’reygavee' => $city(64.15, -21.93),
        'Thul’Izela im Inland' => $city(65, -18),
        'Groland im Inland' => $city(63, -46),
        'Faunland im Inland' => $city(48.5, -56),
        'Eirii im Inland' => $city(53.13, -8.12),
        'Mittelmeer' => $city(40, 3),
        'Nordpolarmeer' => $city(75, -20),
        'Südpolarmeer' => $city(-61, 0),
        'Portpatrick' => $city(54.845, -5.124167),
        'Edinburgh' => $city(55.950278, -3.190556),
        'Dabblin' => $city(53.35, -6.26),
        'Sark' => $city(49.43, -2.36),
        'Herm' => $city(49.47, -2.45),
        'Jethou' => $city(49.46, -2.467),
        'Jersey' => $city(49.19, -2.11),
        'Alderney' => $city(49.71, -2.19),
        'Kobenhachen' => $city(55.675706, 12.578745),
        'Kalskroona' => $city(56.161111, 15.5875),
        'Stockholm' => $city(59.325, 18.070833),
        'Dreizehn Inseln' => $city(56.05, 15.65),
        'Männerinsel' => $city(55.13, 14.915),
        'Åland' => $city(60.18, 19.94),
        'Osloo' => $city(59.91, 10.75),
        'Hellsinki' => $city(60.166667, 24.933333),
        'Gdaans' => $city(54.350556, 18.652778),
        'Sankt Petersburg' => $city(59.933333, 30.266667),
        'Maastricht' => $city(50.85, 5.69),
        'Luxemburg' => $city(49.61, 6.13),
        'Monacco' => $city(43.73, 7.42),
        'Korsika' => $city(42.4, 9),
        'Waashton' => $city(38.9, -77.04),
        'Neu-Drytor' => $city(25.04375, -45.71458),
        'Unbekannt' => ['printouts' => []],
    ]]])]);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin)->get('/maddraxiversum')->assertOk()
        ->assertSee('Wiki-Städte')->assertSee('data-maddraxiversum-wiki-cities autocomplete="off"', false)
        ->assertSee('data-wiki-cities-url="'.url('maddraxikon-staedte').'"', false);
    $reviewUrl = static function (array $countries): string {
        $url = app(MapFeedbackLink::class)->url(['lat' => 45, 'lng' => 10, 'zoom' => 8, 'fog' => true], $countries);

        return '/maddraxikon-staedte?nebel=aus&'.parse_url($url, PHP_URL_QUERY);
    };
    $this->getJson($reviewUrl([]))
        ->assertOk()->assertJsonCount(4, 'query.results')
        ->assertJsonPath('query.results.Rooma.visibleWithFog', true)
        ->assertJsonPath('query.results.Neu-Drytor.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Gdaans')
        ->assertJsonMissingPath('query.results.Züri')
        ->assertJsonMissingPath('query.results.Amerdaam');
    $this->getJson($reviewUrl(array_keys(MaddraxiversumAccess::COUNTRIES)))
        ->assertOk()->assertJsonCount(32, 'query.results')
        ->assertJsonPath('query.results.Waashton.visibleWithFog', true)
        ->assertJsonPath('query.results.Rooma.visibleWithFog', true)
        ->assertJsonPath('query.results.Paleemo.visibleWithFog', true)
        ->assertJsonPath('query.results.Caglaari.visibleWithFog', true)
        ->assertJsonPath('query.results.Züri.visibleWithFog', true)
        ->assertJsonPath('query.results.Geneeva.visibleWithFog', true)
        ->assertJsonPath('query.results.Baasel.visibleWithFog', true)
        ->assertJsonPath('query.results.Constanz.visibleWithFog', true)
        ->assertJsonPath('query.results.Ambuur.visibleWithFog', true)
        ->assertJsonPath('query.results.Beelinn.visibleWithFog', true)
        ->assertJsonPath('query.results.Aarachne.visibleWithFog', true)
        ->assertJsonPath('query.results.Metz.visibleWithFog', true)
        ->assertJsonPath('query.results.Parii.visibleWithFog', true)
        ->assertJsonPath('query.results.Noont.visibleWithFog', true)
        ->assertJsonPath('query.results.Bryssels.visibleWithFog', true)
        ->assertJsonPath('query.results.Moong.visibleWithFog', true)
        ->assertJsonPath('query.results.Antwerpen.visibleWithFog', true)
        ->assertJsonPath('query.results.Ostende.visibleWithFog', true)
        ->assertJsonPath('query.results.Landán.visibleWithFog', true)
        ->assertJsonPath('query.results.Holyhead.visibleWithFog', true)
        ->assertJsonPath('query.results.Hivernal City.visibleWithFog', true)
        ->assertJsonPath('query.results.Sainpeert.visibleWithFog', true)
        ->assertJsonPath('query.results.Cornock.visibleWithFog', true)
        ->assertJsonPath('query.results.Portland.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Nordsee')
        ->assertJsonMissingPath('query.results.Amerdaam')
        ->assertJsonMissingPath('query.results.Doggarland')
        ->assertJsonMissingPath('query.results.Blutnadel')
        ->assertJsonMissingPath('query.results.Insel bei En’jak')
        ->assertJsonMissingPath('query.results.Orkney')
        ->assertJsonMissingPath('query.results.Shetland')
        ->assertJsonMissingPath('query.results.Skagerrak')
        ->assertJsonMissingPath('query.results.Bergen')
        ->assertJsonMissingPath('query.results.Aalsuund')
        ->assertJsonMissingPath('query.results.Eindhoven')
        ->assertJsonMissingPath('query.results.Atlantik')
        ->assertJsonMissingPath('query.results.Paan’ma')
        ->assertJsonMissingPath('query.results.Keloid Island')
        ->assertJsonMissingPath('query.results.Südatlantik')
        ->assertJsonPath('query.results.Thul’reygavee.visibleWithFog', true)
        ->assertJsonPath('query.results.Thul’Izela im Inland.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Groland im Inland')
        ->assertJsonMissingPath('query.results.Faunland im Inland')
        ->assertJsonMissingPath('query.results.Eirii im Inland')
        ->assertJsonMissingPath('query.results.Mittelmeer')
        ->assertJsonMissingPath('query.results.Nordpolarmeer')
        ->assertJsonMissingPath('query.results.Südpolarmeer')
        ->assertJsonMissingPath('query.results.Portpatrick')
        ->assertJsonMissingPath('query.results.Edinburgh')
        ->assertJsonMissingPath('query.results.Dabblin')
        ->assertJsonMissingPath('query.results.Sark')
        ->assertJsonMissingPath('query.results.Herm')
        ->assertJsonMissingPath('query.results.Jethou')
        ->assertJsonMissingPath('query.results.Jersey')
        ->assertJsonMissingPath('query.results.Alderney')
        ->assertJsonMissingPath('query.results.Kobenhachen')
        ->assertJsonPath('query.results.Kalskroona.visibleWithFog', true)
        ->assertJsonPath('query.results.Stockholm.visibleWithFog', true)
        ->assertJsonPath('query.results.Dreizehn Inseln.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Männerinsel')
        ->assertJsonMissingPath('query.results.Åland')
        ->assertJsonMissingPath('query.results.Osloo')
        ->assertJsonMissingPath('query.results.Hellsinki')
        ->assertJsonPath('query.results.Gdaans.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Sankt Petersburg')
        ->assertJsonMissingPath('query.results.Maastricht')
        ->assertJsonMissingPath('query.results.Luxemburg')
        ->assertJsonPath('query.results.Korsika.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Monacco');
    $this->getJson('/maddraxikon-staedte')->assertOk()
        ->assertJsonMissingPath('query.results.Unbekannt')
        ->assertJsonPath('query.results.Neu-Drytor.visibleWithFog', true)
        ->assertJsonPath('query.results.Rooma.visibleWithFog', true)
        ->assertJsonPath('query.results.Praaha.visibleWithFog', false)
        ->assertJsonPath('query.results.Amerdaam.visibleWithFog', false)
        ->assertJsonPath('query.results.Bergen.visibleWithFog', false)
        ->assertJsonPath('query.results.Paan’ma.visibleWithFog', false)
        ->assertJsonPath('query.results.Groland im Inland.visibleWithFog', false)
        ->assertJsonPath('query.results.Landán.visibleWithFog', false)
        ->assertJsonPath('query.results.Edinburgh.visibleWithFog', false)
        ->assertJsonPath('query.results.Dabblin.visibleWithFog', false)
        ->assertJsonPath('query.results.Bryssels.visibleWithFog', false)
        ->assertJsonPath('query.results.Maastricht.visibleWithFog', false)
        ->assertJsonPath('query.results.Luxemburg.visibleWithFog', false)
        ->assertJsonPath('query.results.Metz.visibleWithFog', false)
        ->assertJsonPath('query.results.Monacco.visibleWithFog', false)
        ->assertJsonPath('query.results.Waashton.visibleWithFog', false);
});

test('get mission status returns none when no mission exists', function (): void {
    $user = $this->actingMember();
    $this->actingAs($user);
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'none']);
});

test('get mission status reports progression', function (): void {
    Carbon::setTestNow('2025-01-01 12:00:00');
    $user = $this->actingMember();
    $this->actingAs($user);
    $this->startMission($user);
    Carbon::setTestNow('2025-01-01 12:00:05');
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'traveling', 'current_location' => 'A']);
    Carbon::setTestNow('2025-01-01 12:00:15');
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'traveling', 'current_location' => 'A']);
    Carbon::setTestNow('2025-01-01 12:01:00');
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'traveling', 'current_location' => 'A']);
});

test('check mission status marks completed and awards points from effective rule', function (): void {
    Carbon::setTestNow('2025-01-01 12:00:00');
    $user = $this->actingMember();
    $this->actingAs($user);
    BaxxEarningRule::updateOrCreate(['action_key' => 'maddraxiversum_mission'], ['label' => 'Maddraxiversum-Mission', 'description' => 'Testregel', 'points' => 7, 'every_count' => 1, 'is_active' => true]);
    $this->startMission($user);
    Carbon::setTestNow('2025-01-01 12:00:45');
    $this->postJson('/mission/status-pruefen')->assertOk()->assertJson(['status' => 'completed']);
    $this->assertDatabaseHas('missions', ['user_id' => $user->id, 'completed' => true]);
    $this->assertDatabaseHas('user_points', ['user_id' => $user->id, 'team_id' => $user->currentTeam->id, 'points' => 7]);
});

test('check mission status uses active special offer rule', function (): void {
    Carbon::setTestNow('2025-01-01 12:00:00');
    $user = $this->actingMember();
    $this->actingAs($user);
    MaddraxiversumBaxxSpecialOffer::create(['points' => 11, 'every_count' => 1, 'ends_at' => now()->addDay(), 'is_active' => true]);
    $this->startMission($user);
    Carbon::setTestNow('2025-01-01 12:00:45');
    $this->postJson('/mission/status-pruefen')->assertOk()->assertJson(['status' => 'completed']);
    $this->assertDatabaseHas('user_points', ['user_id' => $user->id, 'team_id' => $user->currentTeam->id, 'points' => 11]);
    expect(UserPoint::count())->toBe(1);
});

test('migration provides a purchasable maddraxiversum reward that unlocks the map', function (): void {
    // The test seeder already creates the reward; remove it so only the migration can provide it.
    Reward::where('slug', 'maddraxiversum')->delete();
    (require database_path('migrations/2026_12_11_120000_add_maddraxiversum_reward.php'))->up();

    $reward = Reward::where('slug', 'maddraxiversum')->sole();
    expect($reward->is_active)->toBeTrue()
        ->and($reward->cost_baxx)->toBe(9)
        ->and($reward->category)->toBe('Maddraxiversum');

    $user = $this->actingMember('Mitglied', 9);
    $this->actingAs($user);
    $this->get('/maddraxiversum')->assertViewHas('showMap', false);

    app(RewardService::class)->purchaseReward($user, $reward);

    $this->get('/maddraxiversum')->assertOk()->assertViewHas('showMap', true);
});

test('maddraxiversum reward migration keeps purchases and admin changes across rollbacks', function (): void {
    $reward = Reward::where('slug', 'maddraxiversum')->firstOrFail();
    $user = $this->actingMember('Mitglied', 9);
    $this->purchaseMaddraxiversumReward($user);
    $reward->update(['cost_baxx' => 20]);
    $migration = require database_path('migrations/2026_12_11_120000_add_maddraxiversum_reward.php');

    $migration->down();
    $migration->down();
    expect($reward->fresh()->is_active)->toBeFalse()
        ->and($user->hasUnlockedReward('maddraxiversum'))->toBeTrue();

    $migration->up();
    $migration->up();
    expect($reward->fresh()->is_active)->toBeTrue()
        ->and($reward->fresh()->cost_baxx)->toBe(20)
        ->and(Reward::where('slug', 'maddraxiversum')->count())->toBe(1);

    $reward->update(['is_active' => false]);
    $migration->up();
    expect($reward->fresh()->is_active)->toBeFalse();
});

test('maddraxiversum reward migration adds the rollback column when it is missing', function (): void {
    Reward::where('slug', 'maddraxiversum')->delete();
    Schema::table('rewards', fn (Blueprint $table) => $table->dropColumn('disabled_by_rollback'));

    (require database_path('migrations/2026_12_11_120000_add_maddraxiversum_reward.php'))->up();

    expect(Schema::hasColumn('rewards', 'disabled_by_rollback'))->toBeTrue()
        ->and(Reward::where('slug', 'maddraxiversum')->sole()->is_active)->toBeTrue();
});
