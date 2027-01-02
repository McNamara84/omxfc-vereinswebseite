<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\BelohnungenAdmin;
use App\Livewire\BelohnungenIndex;
use App\Models\Activity;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Services\MaddraxiversumAccess;
use App\Services\RewardService;
use Database\Seeders\RewardSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

const MADDRAXIVERSUM_COUNTRY_PRICES = [
    ['suizza', 20], ['doyzland', 50], ['beljeq', 10], ['fraace', 20],
    ['britana', 50], ['sveedi', 25], ['thul-izela', 10], ['new-york', 10],
    ['new-jersey', 10], ['sylvaania', 10], ['district-of-columbia', 50], ['maryland', 30],
    ['floydaa', 30], ['virginia', 30], ['tennessee', 20], ['north-carolina', 15],
    ['south-carolina', 10], ['georgia', 10], ['texx', 10], ['arkansas', 10],
    ['new-mexico', 30], ['oklahoma', 30], ['arizona', 20], ['nevada', 20],
    ['calfoonien', 50], ['oregon', 20], ['washington', 20], ['britisch-kolumbien', 20], ['yukon', 20], ['alaska', 20], ['tschukotka', 20], ['nordwest-territorien', 20],
    ['jakutien', 20], ['krasnojarsk', 20], ['irkutsk', 20], ['tuwa', 20],
    ['chabarowsk', 20], ['amur', 20], ['juedische-autonome-oblast', 20], ['primorje', 20],
    ['kore', 20], ['mongolei', 20], ['cinna', 20], ['kasachstan', 20], ['magadan', 20], ['tjumen', 20], ['komi', 20], ['perm', 20], ['poolen', 30],
];

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('the base costs 100 and countries cannot be bought ahead of it', function (): void {
    $base = Reward::where('slug', 'maddraxiversum')->sole();
    $country = Reward::where('slug', 'maddraxiversum-beljeq')->sole();
    $url = route('maddraxiversum.purchase', 'beljeq');
    $this->postJson($url, ['cost' => 10])->assertUnauthorized();
    $user = $this->actingMember('Mitglied', 99);
    $this->actingAs($user)->get('/maddraxiversum')->assertOk()->assertViewHas('showMap', false)
        ->assertDontSee('data-country-offers')->assertDontSee('data-places');
    $this->postJson($url, ['cost' => 10])->assertUnprocessable()->assertJsonPath('offers', []);
    $this->postJson(route('maddraxiversum.purchase', 'ittalya'), ['cost' => 1])->assertNotFound();
    $this->postJson(route('maddraxiversum.purchase', 'danmaak'), ['cost' => 1])->assertNotFound();
    $this->postJson($url, [])->assertJsonValidationErrors('cost');
    $this->postJson($url.'?review=x', ['cost' => 10])->assertForbidden();
    $service = app(RewardService::class);
    expect(fn () => $service->purchaseReward($user, $country))->toThrow(ValidationException::class);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertSee('Zuerst Maddraxiversum freischalten')
        ->call('purchase', $country->id, 10)->call('purchase', $base->id, 100);
    expect(RewardPurchase::where('user_id', $user->id)->count())->toBe(0);
    $user->incrementTeamPoints(1);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->call('purchase', $base->id, 100)->assertSee('Zur Karte');
    expect($service->getAvailableBaxx($user))->toBe(0);
    $this->postJson($url, ['cost' => 10])->assertUnprocessable()->assertJsonPath('wallet.availableBaxx', 0);
    expect(RewardPurchase::where('user_id', $user->id)->sole()->cost_baxx)->toBe(100);
});

test('the catalogue and fog charge the same wallet only once in any order', function (): void {
    $user = $this->actingMember('Mitglied', 145);
    $this->actingAs($user);
    expect(array_column(MADDRAXIVERSUM_COUNTRY_PRICES, 0))->toBe(array_keys(MaddraxiversumAccess::COUNTRIES));
    $countryPrices = array_column(MADDRAXIVERSUM_COUNTRY_PRICES, 1);
    $prices = [100, ...$countryPrices, 10, 10, 10, 50];
    $rewards = Reward::whereIn('slug', MaddraxiversumAccess::slugs())->get()->keyBy('slug');
    expect($rewards)->toHaveCount(count($prices));
    foreach (MaddraxiversumAccess::slugs() as $index => $slug) {
        expect($rewards[$slug]->cost_baxx)->toBe($prices[$index]);
    }
    $base = $rewards['maddraxiversum'];
    $sveedi = $rewards['maddraxiversum-sveedi'];
    $suizza = $rewards['maddraxiversum-suizza'];
    $service = app(RewardService::class);
    $this->get('/belohnungen?bereich=maddraxiversum')->assertOk()
        ->assertSeeInOrder(['Grundzugang', '100 Baxx', 'Maddraxiversum · Länder, Reiserouten und Suche', 'Suizza', 'Doyzland', 'Beljeq', 'Fraace', 'Britana', 'Sveedi', 'Thul’Izela', 'New York (Bundesstaat)', 'New Jersey', 'Sylvaania', 'District of Columbia']);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->set('categoryFilter', 'Maddraxiversum')
        ->call('purchase', $base->id)->call('purchase', $base->id, 1);
    expect($service->getAvailableBaxx($user))->toBe(145);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->call('purchase', $base->id, 100)
        ->assertSee('5 Baxx fehlen')->assertDontSee('Zuerst Maddraxiversum freischalten');
    expect($service->getAvailableBaxx($user))->toBe(45);
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee(['Neu-Drytor', 'En’jak'])
        ->assertDontSee(['Kalskroona', 'Züri', 'Amerdaam', 'Plymeth']);
    $initial = $this->get('/maddraxiversum')->assertOk()->assertDontSee(['Kalskroona', 'Züri', 'Amerdaam', 'Plymeth']);
    expect($initial->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and($this->mapPlaces())->toHaveCount(71)
        ->and(array_column($initial->viewData('offers'), 'cost'))->toBe($countryPrices)
        ->and(array_column($initial->viewData('cycleOffers'), 'cost'))->toBe([10, 10, 10]);
    $url = route('maddraxiversum.purchase', 'sveedi');
    $this->postJson($url, ['cost' => 25])->assertCreated()->assertExactJson(['cost' => 25]);
    $this->postJson($url, ['cost' => 25])->assertUnprocessable()->assertJsonCount(count(MaddraxiversumAccess::COUNTRIES) - 1, 'offers');
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->call('purchase', $sveedi->id, 25);
    expect($service->getAvailableBaxx($user))->toBe(20);
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Kalskroona')->assertDontSee(['Züri', 'Kobenhachen']);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee(['Züri', 'Kobenhachen']);
    expect($this->mapPlaces())->toHaveCount(84)
        ->and(array_column($map->viewData('offers'), 'country'))->not->toContain('sveedi');
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->call('purchase', $suizza->id, 20)
        ->set('filter', 'freigeschaltet')->assertSee('Suizza')->assertSee('Sveedi')->assertDontSee('Doyzland');
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertUnprocessable();
    $map = $this->actingAs($user->fresh())->get('/maddraxiversum')->assertOk();
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee(['Kalskroona', 'Züri']);
    expect($this->mapPlaces())->toHaveCount(89)
        ->and($map->viewData('offers'))->toHaveCount(count(MaddraxiversumAccess::COUNTRIES) - 2)
        ->and($service->getAvailableBaxx($user))->toBe(0)
        ->and(RewardPurchase::where('user_id', $user->id)->count())->toBe(3)
        ->and(Activity::where('user_id', $user->id)->where('action', 'reward_unlocked')->count())->toBe(3);
});

test('honorary membership grants only the base and country purchases survive losing it', function (): void {
    $user = $this->actingMember('Ehrenmitglied', 150);
    $this->actingAs($user);
    $service = app(RewardService::class);
    $base = Reward::where('slug', 'maddraxiversum')->sole();
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertSee('Grundzugang als Ehrenmitglied')->call('purchase', $base->id, 100);
    $base->update(['is_active' => false]);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertSee('Grundzugang als Ehrenmitglied');
    $base->update(['is_active' => true]);
    $this->postJson(route('maddraxiversum.purchase', 'britana'), ['cost' => 50])->assertCreated();
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee(['Plymeth', 'Subplymouth II'])->assertDontSee(['Caalaj', 'Le Havre']);
    $this->get('/maddraxiversum')->assertOk()->assertDontSee(['Caalaj', 'Le Havre']);
    expect($this->mapPlaces())->toHaveCount(117)->and($service->getAvailableBaxx($user))->toBe(100);
    Team::membersTeam()->users()->updateExistingPivot($user->id, ['role' => 'Mitglied']);
    $this->actingAs($user->fresh())->get('/maddraxiversum')->assertViewHas('showMap', false);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertSee('Gekauft · Grundzugang fehlt')->call('purchase', $base->id, 100);
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Plymeth');
    expect($service->getAvailableBaxx($user))->toBe(0);
});

test('only honorary membership in the club grants the base while a working group is selected', function (): void {
    $group = Team::factory()->create(['personal_team' => false, 'name' => 'AG Karte']);
    $honorary = $this->actingMember('Ehrenmitglied', 120);
    $member = $this->actingMember('Mitglied', 120);
    $group->users()->attach($honorary, ['role' => 'Mitglied']);
    $group->users()->attach($member, ['role' => 'Ehrenmitglied']);
    $honorary->forceFill(['current_team_id' => $group->id])->save();
    $member->forceFill(['current_team_id' => $group->id])->save();
    $base = Reward::where('slug', MaddraxiversumAccess::BASE)->sole();

    $this->actingAs($honorary->fresh())->get('/maddraxiversum')->assertViewHas('showMap', true);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertSee('Grundzugang als Ehrenmitglied')->call('purchase', $base->id, 100);
    $this->assertDatabaseMissing('reward_purchases', ['user_id' => $honorary->id, 'reward_id' => $base->id]);
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertCreated();
    $base->update(['is_active' => false]);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertSee('Grundzugang als Ehrenmitglied')->assertDontSee('Gekauft · Grundzugang fehlt');
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Züri');
    expect(app(RewardService::class)->getAvailableBaxx($honorary))->toBe(100);

    $this->actingAs($member->fresh())->get('/maddraxiversum')->assertViewHas('showMap', false);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->assertDontSee('Grundzugang als Ehrenmitglied');
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertUnprocessable();
});

test('deactivation preserves ownership, a base refund suspends it and a country refund removes it', function (): void {
    $user = $this->actingMember('Mitglied', 120);
    $admin = $this->actingMember('Admin');
    $service = app(RewardService::class);
    $base = Reward::where('slug', 'maddraxiversum')->sole();
    $suizza = Reward::where('slug', 'maddraxiversum-suizza')->sole();
    $first = $service->purchaseReward($user, $base);
    $second = $service->purchaseReward($user, $suizza);
    $suizza->update(['is_active' => false]);
    $this->actingAs($user)->get('/maddraxiversum/orte')->assertOk()->assertSee('Züri');
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->set('filter', 'freigeschaltet')->assertSee('Suizza');
    $service->refundPurchase($first, $admin);
    $this->get('/maddraxiversum')->assertViewHas('showMap', false);
    $this->get('/maddraxiversum/orte')->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/0/0/0')->assertForbidden();
    expect($service->getAvailableBaxx($user))->toBe(100);
    $service->purchaseReward($user, $base);
    $this->get('/maddraxiversum/orte')->assertOk()->assertSee('Züri');
    $service->refundPurchase($second, $admin);
    $this->get('/maddraxiversum')->assertDontSee('Züri')->assertSee('Suizza')->assertSee('Erscheint mit dem nächsten Update');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('Züri');
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertUnprocessable();
    expect($service->getAvailableBaxx($user))->toBe(20);
    $suizza->update(['is_active' => true]);
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertCreated();
    expect($service->getAvailableBaxx($user))->toBe(0);
});

test('admin prices apply to both purchase paths, stale confirmations never charge', function (): void {
    $reward = Reward::where('slug', 'maddraxiversum-beljeq')->sole();
    $owner = $this->actingMember('Ehrenmitglied', 10);
    $purchase = app(RewardService::class)->purchaseReward($owner, $reward);
    $buyer = $this->actingMember('Ehrenmitglied', 15);
    $this->actingAs($buyer)->get('/belohnungen/admin')->assertForbidden();
    Livewire::test(BelohnungenAdmin::class)->assertForbidden();
    $this->actingAs($this->actingMember('Admin'))->get('/maddraxiversum')->assertViewHas('showMap', false);
    Livewire::test(BelohnungenAdmin::class)->call('openEditReward', $reward->id)
        ->set('rewardCostBaxx', 0)->call('saveReward')->assertHasErrors('rewardCostBaxx')
        ->set('rewardCostBaxx', 15)->call('saveReward')->assertHasNoErrors();
    expect($reward->fresh()->cost_baxx)->toBe(15)->and($purchase->fresh()->cost_baxx)->toBe(10);
    $this->actingAs($buyer)->postJson(route('maddraxiversum.purchase', 'beljeq'), ['cost' => 10])
        ->assertUnprocessable()->assertJsonPath('offers.2.cost', 15)->assertJsonPath('wallet.availableBaxx', 15);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->call('purchase', $reward->id, 10)
        ->assertSee("reviewPurchase({$reward->id}, 15)", false);
    $service = app(RewardService::class);
    expect(fn () => $service->purchaseReward($buyer, $reward, 10))->toThrow(ValidationException::class)
        ->and($service->getAvailableBaxx($buyer))->toBe(15)
        ->and($this->get('/maddraxiversum')->viewData('offers')[2]['cost'])->toBe(15);
    $this->postJson(route('maddraxiversum.purchase', 'beljeq'), ['cost' => 15])->assertCreated();
    expect($service->getAvailableBaxx($buyer))->toBe(0);
});

test('a migration and seeding preserve old purchases, country prices and manual deactivation', function (string $slug, string $filename): void {
    $user = $this->actingMember('Mitglied', 9);
    $base = Reward::where('slug', 'maddraxiversum')->sole();
    $base->update(['cost_baxx' => 9]);
    $purchase = app(RewardService::class)->purchaseReward($user, $base);
    $country = Reward::where('slug', 'maddraxiversum-beljeq')->sole();
    $country->update(['cost_baxx' => 15, 'is_active' => false]);
    $region = Reward::where('slug', 'maddraxiversum-'.$slug)->sole();
    $region->update(['cost_baxx' => 12]);
    $extension = require database_path('migrations/'.$filename);
    $migration = require database_path('migrations/2026_12_20_120000_add_maddraxiversum_countries.php');
    $extension->down();
    expect($region->fresh()->is_active)->toBeFalse();
    $migration->down();
    $migration->up();
    $migration->up();
    $extension->up();
    $extension->up();
    $this->seed(RewardSeeder::class);
    expect($purchase->fresh()->cost_baxx)->toBe(9)
        ->and($base->fresh()->cost_baxx)->toBe(100)
        ->and($region->fresh()->cost_baxx)->toBe(12)
        ->and($region->fresh()->is_active)->toBeTrue()
        ->and($country->fresh()->cost_baxx)->toBe(15)
        ->and($country->fresh()->is_active)->toBeFalse()
        ->and(Reward::active()->whereIn('slug', MaddraxiversumAccess::slugs())->count())->toBe(count(MaddraxiversumAccess::slugs()) - 1)
        ->and(app(RewardService::class)->getAvailableBaxx($user))->toBe(0);
    $map = $this->actingAs($user)->get('/maddraxiversum')->assertOk();
    expect($this->mapPlaces())->toHaveCount(71)->and($map->viewData('offers'))->toHaveCount(count(MaddraxiversumAccess::COUNTRIES))
        ->and($map->viewData('offers')[2]['notice'])->toBe('Erscheint mit dem nächsten Update');
    $region->update(['is_active' => false]);
    $extension->down();
    $extension->up();
    expect($region->fresh()->is_active)->toBeFalse();
})->with([
    ['thul-izela', '2026_12_21_120000_add_maddraxiversum_thul_izela.php'],
    ['new-york', '2026_12_21_180000_add_maddraxiversum_new_york.php'],
    ['new-jersey', '2026_12_21_190000_add_maddraxiversum_new_jersey.php'],
    ['sylvaania', '2026_12_21_200000_add_maddraxiversum_sylvaania.php'],
    ['district-of-columbia', '2026_12_22_160000_add_maddraxiversum_district_of_columbia.php'],
    ['maryland', '2026_12_26_140000_add_maddraxiversum_maryland.php'],
    ['floydaa', '2026_12_26_190000_add_maddraxiversum_floydaa.php'],
    ['virginia', '2026_12_27_100000_add_maddraxiversum_virginia.php'],
    ['tennessee', '2026_12_27_110000_add_maddraxiversum_tennessee.php'],
    ['north-carolina', '2026_12_27_120000_add_maddraxiversum_north_carolina.php'],
    ['south-carolina', '2026_12_27_130000_add_maddraxiversum_south_carolina.php'],
    ['georgia', '2026_12_27_140000_add_maddraxiversum_georgia.php'],
    ['texx', '2026_12_27_160000_add_maddraxiversum_texx.php'],
    ['arkansas', '2026_12_27_220000_add_maddraxiversum_arkansas.php'],
    ['new-mexico', '2026_12_28_120000_add_maddraxiversum_new_mexico.php'],
    ['oklahoma', '2026_12_28_160000_add_maddraxiversum_oklahoma.php'],
    ['arizona', '2026_12_28_180000_add_maddraxiversum_arizona.php'],
    ['nevada', '2026_12_29_110000_add_maddraxiversum_nevada.php'],
    ['calfoonien', '2026_12_30_110000_add_maddraxiversum_calfoonien.php'],
    ['oregon', '2026_12_31_110000_add_maddraxiversum_oregon.php'],
    ['washington', '2026_12_31_120000_add_maddraxiversum_washington.php'],
    ['britisch-kolumbien', '2026_12_31_130000_add_maddraxiversum_britisch_kolumbien.php'],
    ['yukon', '2026_12_31_140000_add_maddraxiversum_yukon.php'],
    ['alaska', '2026_12_31_150000_add_maddraxiversum_alaska.php'],
    ['tschukotka', '2026_12_31_160000_add_maddraxiversum_tschukotka.php'],
    ['nordwest-territorien', '2026_12_31_170000_add_maddraxiversum_nordwest_territorien.php'],
    ['jakutien', '2026_12_31_190000_add_maddraxiversum_kratersee_anrainer.php'],
    ['magadan', '2026_12_31_200000_add_maddraxiversum_magadan.php'],
    ['tjumen', '2027_01_01_100000_add_maddraxiversum_tjumen.php'],
    ['komi', '2027_01_01_110000_add_maddraxiversum_komi.php'],
    ['perm', '2027_01_02_080000_add_maddraxiversum_perm.php'],
    ['poolen', '2027_01_02_100000_add_maddraxiversum_poolen.php'],
]);

test('each country can be purchased first from the map at its own price', function (string $country, int $price): void {
    $user = $this->actingMember('Ehrenmitglied', $price);
    $this->actingAs($user)->postJson(route('maddraxiversum.purchase', $country), ['cost' => $price])
        ->assertCreated()->assertExactJson(['cost' => $price]);
    $access = MaddraxiversumAccess::forUser($user);
    $purchase = RewardPurchase::where('user_id', $user->id)->sole();
    expect($access->offers())->toHaveCount(count(MaddraxiversumAccess::COUNTRIES) - 1)
        ->and(array_column($access->offers(), 'country'))->not->toContain($country)
        ->and($access->fog()->allows($country))->toBeTrue()
        ->and($purchase->cost_baxx)->toBe($price)
        ->and($purchase->wallet_team_id)->toBe(Team::membersTeam()->id)
        ->and(app(RewardService::class)->getAvailableBaxx($user))->toBe(0);
})->with(MADDRAXIVERSUM_COUNTRY_PRICES);
