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
use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumCoasts;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use Database\Seeders\RewardSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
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
    Livewire::test(BelohnungenIndex::class)->assertSee('Zuerst Maddraxiversum freischalten')
        ->call('purchase', $country->id, 10)->call('purchase', $base->id, 100);
    expect(RewardPurchase::where('user_id', $user->id)->count())->toBe(0);
    $user->incrementTeamPoints(1);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $base->id, 100)->assertSee('Zur Karte');
    expect($service->getAvailableBaxx($user))->toBe(0);
    $this->postJson($url, ['cost' => 10])->assertUnprocessable()->assertJsonPath('wallet.availableBaxx', 0);
    expect(RewardPurchase::where('user_id', $user->id)->sole()->cost_baxx)->toBe(100);
});

test('the table and fog charge the same wallet only once in any order', function (): void {
    $user = $this->actingMember('Mitglied', 145);
    $this->actingAs($user);
    $prices = [100, 20, 50, 10, 20, 50, 25, 10, 10, 10, 10, 50, 10, 10, 10];
    $rewards = Reward::whereIn('slug', MaddraxiversumAccess::slugs())->get()->keyBy('slug');
    expect($rewards)->toHaveCount(count($prices));
    foreach (MaddraxiversumAccess::slugs() as $index => $slug) {
        expect($rewards[$slug]->cost_baxx)->toBe($prices[$index]);
    }
    $base = $rewards['maddraxiversum'];
    $sveedi = $rewards['maddraxiversum-sveedi'];
    $suizza = $rewards['maddraxiversum-suizza'];
    $service = app(RewardService::class);
    $this->get('/belohnungen')->assertOk()
        ->assertSeeInOrder(['Maddraxiversum · Länder und Reiserouten', '100 Baxx', 'Suizza', 'Doyzland', 'Beljeq', 'Fraace', 'Britana', 'Sveedi', 'Thul’Izela', 'New York (Bundesstaat)', 'New Jersey', 'Sylvaania', 'District of Columbia']);
    Livewire::test(BelohnungenIndex::class)->set('categoryFilter', 'Maddraxiversum')
        ->call('purchase', $base->id)->call('purchase', $base->id, 1);
    expect($service->getAvailableBaxx($user))->toBe(145);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $base->id, 100)
        ->assertSee('Noch 5 Baxx nötig')->assertDontSee('Zuerst Maddraxiversum freischalten');
    expect($service->getAvailableBaxx($user))->toBe(45);
    $initial = $this->get('/maddraxiversum')->assertOk()->assertSee('Neu-Drytor')->assertSee('En’jak')
        ->assertDontSee('Kalskroona')->assertDontSee('Züri')->assertDontSee('Amerdaam')->assertDontSee('Plymeth');
    expect($initial->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and($initial->viewData('places'))->toHaveCount(59)
        ->and(array_column($initial->viewData('offers'), 'cost'))->toBe(array_slice($prices, 1, count(MaddraxiversumAccess::COUNTRIES)))
        ->and(array_column($initial->viewData('cycleOffers'), 'cost'))->toBe([10, 10, 10]);
    $url = route('maddraxiversum.purchase', 'sveedi');
    $this->postJson($url, ['cost' => 25])->assertCreated()->assertExactJson(['cost' => 25]);
    $this->postJson($url, ['cost' => 25])->assertUnprocessable()->assertJsonCount(10, 'offers');
    Livewire::test(BelohnungenIndex::class)->call('purchase', $sveedi->id, 25);
    expect($service->getAvailableBaxx($user))->toBe(20);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('Kalskroona')->assertDontSee('Züri')->assertDontSee('Kobenhachen');
    expect($map->viewData('places'))->toHaveCount(72)
        ->and(array_column($map->viewData('offers'), 'country'))->not->toContain('sveedi');
    Livewire::test(BelohnungenIndex::class)->call('purchase', $suizza->id, 20)
        ->set('filter', 'freigeschaltet')->assertSee('Suizza')->assertSee('Sveedi')->assertDontSee('Doyzland');
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertUnprocessable();
    $map = $this->actingAs($user->fresh())->get('/maddraxiversum')->assertSee('Kalskroona')->assertSee('Züri');
    expect($map->viewData('places'))->toHaveCount(77)
        ->and($map->viewData('offers'))->toHaveCount(9)
        ->and($service->getAvailableBaxx($user))->toBe(0)
        ->and(RewardPurchase::where('user_id', $user->id)->count())->toBe(3)
        ->and(Activity::where('user_id', $user->id)->where('action', 'reward_unlocked')->count())->toBe(3);
});

test('honorary membership grants only the base and country purchases survive losing it', function (): void {
    $user = $this->actingMember('Ehrenmitglied', 150);
    $this->actingAs($user);
    $service = app(RewardService::class);
    $base = Reward::where('slug', 'maddraxiversum')->sole();
    Livewire::test(BelohnungenIndex::class)->assertSee('Grundzugang als Ehrenmitglied')->call('purchase', $base->id, 100);
    $base->update(['is_active' => false]);
    Livewire::test(BelohnungenIndex::class)->assertSee('Grundzugang als Ehrenmitglied');
    $base->update(['is_active' => true]);
    $this->postJson(route('maddraxiversum.purchase', 'britana'), ['cost' => 50])->assertCreated();
    $map = $this->get('/maddraxiversum')->assertSee('Plymeth')->assertSee('Subplymouth II')
        ->assertDontSee('Caalaj')->assertDontSee('Le Havre');
    expect($map->viewData('places'))->toHaveCount(105)->and($service->getAvailableBaxx($user))->toBe(100);
    Team::membersTeam()->users()->updateExistingPivot($user->id, ['role' => 'Mitglied']);
    $this->actingAs($user->fresh())->get('/maddraxiversum')->assertViewHas('showMap', false);
    Livewire::test(BelohnungenIndex::class)->assertSee('Gekauft · Grundzugang fehlt')->call('purchase', $base->id, 100);
    $this->get('/maddraxiversum')->assertSee('Plymeth');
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
    Livewire::test(BelohnungenIndex::class)->assertSee('Grundzugang als Ehrenmitglied')->call('purchase', $base->id, 100);
    $this->assertDatabaseMissing('reward_purchases', ['user_id' => $honorary->id, 'reward_id' => $base->id]);
    $this->postJson(route('maddraxiversum.purchase', 'suizza'), ['cost' => 20])->assertCreated();
    $base->update(['is_active' => false]);
    Livewire::test(BelohnungenIndex::class)->assertSee('Grundzugang als Ehrenmitglied')->assertDontSee('Gekauft · Grundzugang fehlt');
    $this->get('/maddraxiversum')->assertSee('Züri');
    expect(app(RewardService::class)->getAvailableBaxx($honorary))->toBe(100);

    $this->actingAs($member->fresh())->get('/maddraxiversum')->assertViewHas('showMap', false);
    Livewire::test(BelohnungenIndex::class)->assertDontSee('Grundzugang als Ehrenmitglied');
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
    $this->actingAs($user)->get('/maddraxiversum')->assertSee('Züri');
    Livewire::test(BelohnungenIndex::class)->set('filter', 'freigeschaltet')->assertSee('Suizza');
    $service->refundPurchase($first, $admin);
    $this->get('/maddraxiversum')->assertViewHas('showMap', false);
    $this->get('/maddraxiversum/karte/ittalya/0/0/0')->assertForbidden();
    expect($service->getAvailableBaxx($user))->toBe(100);
    $service->purchaseReward($user, $base);
    $this->get('/maddraxiversum')->assertSee('Züri');
    $service->refundPurchase($second, $admin);
    $this->get('/maddraxiversum')->assertDontSee('Züri')->assertSee('Suizza')->assertSee('Erscheint mit dem nächsten Update');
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
    Livewire::test(BelohnungenIndex::class)->call('purchase', $reward->id, 10)
        ->assertSee("purchase({$reward->id}, 15)", false);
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
    expect($map->viewData('places'))->toHaveCount(59)->and($map->viewData('offers'))->toHaveCount(11)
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
]);

test('all masks grant exactly their countries and the corresponding places', function (): void {
    $counts = ['suizza' => 5, 'doyzland' => 55, 'beljeq' => 4, 'fraace' => 17, 'britana' => 46, 'sveedi' => 13, 'thul-izela' => 3, 'new-york' => 7, 'new-jersey' => 3, 'sylvaania' => 12, 'district-of-columbia' => 7];
    $combinations = 1 << count($counts);
    $places = json_decode(file_get_contents(resource_path('maps/maddraxiversum/places.json')), true, flags: JSON_THROW_ON_ERROR);
    $keys = [];
    foreach (range(0, $combinations - 1) as $mask) {
        $countries = [];
        foreach (array_keys($counts) as $bit => $key) {
            if ($mask & (1 << $bit)) {
                $countries[] = $key;
            }
        }
        $fog = new MaddraxiversumFog($countries);
        $keys[] = $fog->fingerprint();
        foreach (MaddraxiversumAccess::COUNTRIES as $key => $point) {
            $this->assertSame(in_array($key, $countries, true) ? $key : null, $fog->regionAt(...$point), $key);
        }
        $expected = ['ittalya' => 21, 'sea' => 38] + array_intersect_key($counts, array_flip($countries));
        $visible = array_filter($places, fn ($place) => $fog->allows($place['region']) && $fog->contains($place['lat'], $place['lon']));
        $this->assertEquals($expected, array_count_values(array_column($visible, 'region')));
    }
    expect(array_unique($keys))->toHaveCount($combinations)
        ->and((new MaddraxiversumFog(['world', 'danmaak']))->fingerprint())->toBe($keys[0])
        ->and((new MaddraxiversumFog(array_reverse(array_keys($counts))))->fingerprint())->toBe(array_last($keys));
});

test('Thul’Izela unlocks the three island sites and the local stages of MX 28 together', function (): void {
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $labels = route('maddraxiversum.labels', 'ittalya');
    $tile = '/maddraxiversum/karte/ittalya/12/1799/1089';
    $this->actingAs($this->unlockedMapMember(['sveedi'], [2]));
    $this->get('/maddraxiversum')->assertDontSee('Thul’reygavee')->assertDontSee('Lager der Izekos')->assertDontSee('Eiskuppel');
    $this->getJson($journeys)->assertOk()->assertDontSee('Arena der Götter')->assertDontSee('Izekos');
    $this->getJson($labels)->assertOk()->assertDontSee('Hvuravellir');
    $hidden = imagecreatefromstring($this->get($tile)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 214, 18))->toBe(0);
    $coast = imagecreatefromstring($this->get('/maddraxiversum/karte/ittalya/6/28/17')->assertOk()->streamedContent());
    expect(imagecolorat($coast, 48, 16))->toBe(0)
        ->and(imagecolorat($coast, 48, 155))->toBeGreaterThan(0);

    $buyer = $this->actingMember('Ehrenmitglied', 10);
    $this->grantJourneyCycles($buyer, [2]);
    $this->actingAs($buyer)->postJson(route('maddraxiversum.purchase', 'thul-izela'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    expect(app(RewardService::class)->getAvailableBaxx($buyer))->toBe(0);
    $visible = imagecreatefromstring($this->get($tile)->assertOk()->streamedContent());
    expect(imagecolorat($visible, 214, 18))->toBeGreaterThan(0);
    $places = collect($this->get('/maddraxiversum')->assertOk()->viewData('places'))->keyBy('name');
    expect($places)->toHaveCount(62)
        ->and($places['Thul’reygavee']['nearby'])->toBe(['Eiskuppel'])
        ->and($places['Lager der Izekos'])->toMatchArray(['minZoom' => 9, 'lat' => 64.0085, 'lon' => -22.251])
        ->and($places['Eiskuppel']['layouts'][11]['offset'])->toBe([0, -34])
        ->and($places['Eiskuppel']['layouts'][12]['offset'])->toBe([0, -50]);
    $levels = $this->getJson($labels)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('Thul’Izela', $names, true))->toBe($zoom <= 9)
            ->and(in_array('Hvuravellir', $names, true))->toBe($zoom >= 9);
    }
    $catalog = $this->getJson($journeys)->assertOk()->assertDontSee('Dreizehn Inseln')->json();
    $book = collect($catalog['books'])->sole('number', 28);
    $legs = collect($catalog['legs'])->where('book', 28)->values();
    expect($book['point'])->toBe([64.15, -21.933333])
        ->and($legs->pluck('mode')->all())->toBe(['sea', 'foot', 'sea', 'foot'])
        ->and($legs[0]['place'])->toBe('Über See nach Thul’Izela')
        ->and(array_last($legs[1]['path']))->toBe([64.0085, -22.251])
        ->and(array_last($legs[3]['path']))->toBe([64.127, -21.811]);

    $this->actingAs($this->unlockedMapMember(['thul-izela', 'sveedi'], [2]))->getJson($journeys)
        ->assertOk()->assertJsonFragment(['place' => 'Dreizehn Inseln → Thul’Izela'])->assertDontSee('fogText');
});

test('New York unlocks Nuu’ork, both falls and MX 25–26 while the Kanda bank stays hidden', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $this->grantJourneyCycles($member, [2]);
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $labels = route('maddraxiversum.labels', 'ittalya');
    $falls = '/maddraxiversum/karte/ittalya/12/1148/1503';
    $harbour = '/maddraxiversum/karte/ittalya/12/1205/1540';
    $this->actingAs($member)->get('/maddraxiversum')->assertDontSee('Grancentation')->assertDontSee('Calypso');
    $this->getJson($labels)->assertOk()->assertDontSee('Nigaara Falls')->assertDontSee('Long Island');
    $initial = $this->getJson($journeys)->assertOk()->json();
    expect(array_column($initial['books'], 'number'))->not->toContain(25, 26)
        ->and(array_column($initial['legs'], 'book'))->not->toContain(25);
    $hidden = imagecreatefromstring($this->get($harbour)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 250, 4))->toBe(0)
        ->and(imagecolorat($hidden, 137, 94))->toBe(0)
        ->and(imagecolorat($hidden, 124, 94))->toBe(0);

    $this->postJson(route('maddraxiversum.purchase', 'new-york'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    // Auch der Sicherheitsrand westlich der Statue muss nach dem Kauf wieder Wasser zeigen.
    $bay = imagecreatefromstring($this->get($harbour)->assertOk()->streamedContent());
    expect(imagecolorat($bay, 250, 4))->toBeGreaterThan(0)
        ->and(imagecolorat($bay, 137, 94))->toBeGreaterThan(0)
        ->and(imagecolorat($bay, 124, 94))->toBeGreaterThan(0);
    $places = collect($this->get('/maddraxiversum')->assertOk()->viewData('places'))->keyBy('name');
    expect($places)->toHaveCount(66)
        ->and($places['Nuu’ork']['minZoom'])->toBe(7)
        ->and($places['Nuu’ork']['nearby'])->toHaveCount(6)
        ->and($places['Grancentation']['description'])->toContain('Gran’tral')
        ->and($places->has('Gran’tral'))->toBeFalse()
        ->and($places['World Trade Center']['layouts'][12]['fogAnchors'][0])->toBe([4, -29]);
    $levels = $this->getJson($labels)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('New York', $names, true))->toBe($zoom <= 9)
            ->and(in_array('Nigaara Falls', $names, true))->toBe($zoom >= 10)
            ->and(in_array('Ziegeninsel', $names, true))->toBe($zoom === 12)
            ->and($names)->not->toContain('Kanda');
    }
    $catalog = $this->getJson($journeys)->assertOk()->assertDontSee('Phillia')->json();
    expect(array_column($catalog['books'], 'number'))->toContain(25, 26)
        ->and(collect($catalog['legs'])->sole('book', 25)['title'])->toBe('SANTANNA');
    $tile = imagecreatefromstring($this->get($falls)->assertOk()->streamedContent());
    expect(imagecolorat($tile, 75, 223))->toBeGreaterThan(0)
        ->and(imagecolorat($tile, 92, 190))->toBeGreaterThan(0)
        ->and(imagecolorat($tile, 63, 191))->toBe(0)
        ->and(imagecolorat($tile, 56, 216))->toBe(0);
});

test('the Potomac, Waashton and the selected west bank sites require the separate 50 Baxx purchase', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 50);
    $this->grantJourneyCycles($member, [2]);
    $this->actingAs($member);
    $purchase = route('maddraxiversum.purchase', 'district-of-columbia');
    $plan = '/maddraxiversum/karte/ittalya/waashton/pentagon';
    $world = '/maddraxiversum/karte/welt/waashton/pentagon';
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $tile = '/maddraxiversum/karte/ittalya/12/1171/1567';
    $this->get('/maddraxiversum')->assertOk()->assertSee('District of Columbia')
        ->assertDontSee('data-city-plan')->assertDontSee('Foggy Bottom');
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->getJson($journeys)->assertDontSee('Waashton')->assertDontSee('Pentagon-Bunker');
    $hidden = imagecreatefromstring($this->get($tile)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 132, 22))->toBe(0);
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 50])->assertCreated()->assertExactJson(['cost' => 50]);
    $this->postJson($purchase, ['cost' => 50])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);

    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-city-plan')->assertSee('Foggy Bottom');
    $places = collect($map->viewData('places'))->whereNotNull('cityPlan')->keyBy('name');
    expect($places->keys()->all())->toEqualCanonicalizing([
        'Waashton', 'Pentagon-Bunker', 'Hydritenstation', 'Maarina am Tidal Basin', 'Mayfair', 'Eerokaar', 'Takeo Industries',
    ])->and($places['Hydritenstation']['type'])->toBe('station')
        ->and($places['Pentagon-Bunker']['minZoom'])->toBe(11)
        ->and(array_column($map->viewData('offers'), 'country'))->not->toContain('district-of-columbia');
    $fog = new MaddraxiversumFog(['district-of-columbia']);
    $base = new MaddraxiversumFog;
    foreach ([[38.875188, -77.049031], [38.89625, -77.060059], [38.884897, -77.034592], [38.879167, -77.072222]] as $point) {
        expect($base->contains(...$point))->toBeFalse()
            ->and($fog->regionAt(...$point))->toBe('district-of-columbia');
    }
    // Der Potomac südlich der Grenze bleibt frei. Am Anacostia und an
    // der Westküste verschwinden die überstehenden groben Rasterzellen.
    foreach ([$base, $fog] as $mask) {
        expect($mask->regionAt(38.796507, -77.025318))->toBe('sea')
            ->and($mask->contains(38.955805, -76.927471))->toBeFalse()
            ->and($mask->contains(38.803731, -77.07304))->toBeFalse();
    }
    expect($fog->contains(38.88, -77.11))->toBeFalse()
        ->and($fog->contains(39.04, -77.05))->toBeFalse();
    $this->get($world)->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/waashton/unknown')->assertNotFound();
    $response = $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $image = imagecreatefromstring($response->streamedContent());
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and(imagecolorat($image, 580, 415))->toBeGreaterThan(0)
        ->and(imagecolorat($image, 12, 790))->toBe(0);
    $response = $this->getJson($journeys)->assertOk();
    $books = collect($response->json('books'))->keyBy('number');
    expect($books->keys()->all())->toContain(29, 30, 31, 37, 38)->not->toContain(27, 36)
        ->and($books[30]['sub'])->toBe('Virtuelle Reise')
        ->and($books[32]['body'])->toContain('Waashton')
        ->and($books[38]['body'])->toContain('Kennedy Center')
        ->and(array_column($response->json('legs'), 'title'))->toContain('Flucht im Luftkissenboot');
});

test('Waashton plan access follows the reviewed map and the active layer', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $fog = route('maddraxiversum.waashton', ['ittalya', 'stadtplan']);
    $world = route('maddraxiversum.waashton', ['welt', 'stadtplan']);
    $this->get($fog)->assertForbidden();
    $this->get($world)->assertOk()->assertHeader('Content-Type', 'image/webp');

    $this->actingAs($this->actingMember('Vorstand'));
    $position = ['lat' => 38.895, 'lng' => -77.036667, 'zoom' => 12, 'fog' => true];
    $link = app(MapFeedbackLink::class);
    $without = $link->url($position, []);
    $this->get($without)->assertOk()->assertDontSee('data-city-plan');
    $this->get($fog.'?'.parse_url($without, PHP_URL_QUERY))->assertForbidden();
    $with = $link->url($position, ['district-of-columbia']);
    $query = '?'.parse_url($with, PHP_URL_QUERY);
    $this->get($with)->assertOk()->assertSee('data-city-plan')->assertDontSee('data-plan-fog');
    $this->get($fog.$query)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get($world.$query)->assertForbidden();
    $this->get($fog)->assertForbidden();
});

test('the Waashton city plan has a closed navigation graph and registered images for all eleven views', function (): void {
    $plan = File::json(resource_path('maps/maddraxiversum/waashton.json'));
    $sections = $plan['sections'];
    $fog = new MaddraxiversumFog(['district-of-columbia']);
    $points = [];
    expect($sections)->toHaveCount(11)->and($plan['sites'])->toHaveCount(63);
    foreach ($sections as $name => $section) {
        $image = getimagesize(resource_path("maps/maddraxiversum/waashton/{$name}.webp"));
        expect(array_slice($image, 0, 3))->toBe([1152, 812, IMAGETYPE_WEBP])
            ->and($section['scale'])->toBeIn([4, 8])
            ->and($sections)->toHaveKey($section['next']);
        [$left, $top] = $section['origin'];
        $world = (256 << 12) * $section['scale'];
        foreach ($section['points'] as $point) {
            $points[] = $point['site'];
            $lat = rad2deg(atan(sinh(M_PI * (1 - 2 * ($top + $point['y']) / $world))));
            $lon = 360 * ($left + $point['x']) / $world - 180;
            $this->assertSame('district-of-columbia', $fog->regionAt($lat, $lon), $name.' / '.$point['site']);
            expect($plan['sites'])->toHaveKey($point['site'])
                ->and($sections)->toHaveKey($point['next'])
                ->and($point['x'])->toBeBetween(0, 1152)
                ->and($point['y'])->toBeBetween(0, 812);
        }
    }
    expect($points)->toHaveCount(85)->and(array_unique($points))->toHaveSameSize($plan['sites']);
});

test('Sylvaania unlocks twelve places, its terrain and MX 27 without the neighbouring states', function (): void {
    $user = $this->actingMember('Ehrenmitglied', 10);
    $this->grantJourneyCycles($user, [2]);
    $this->actingAs($user);
    $labels = route('maddraxiversum.labels', 'ittalya');
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $valley = '/maddraxiversum/karte/ittalya/12/1153/1550';
    $initial = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Millers Crossing')->viewData('places');
    $this->getJson($labels)->assertOk()->assertDontSee('Sylvaania');
    $this->getJson($journeys)->assertOk()->assertDontSee('Phillia');
    $hidden = imagecreatefromstring($this->get($valley)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 128, 98))->toBe(0);

    $this->postJson(route('maddraxiversum.purchase', 'sylvaania'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-place-plan="Oorvisto"', false)->assertSee('Millers Crossing');
    $places = collect($map->viewData('places'))->keyBy('name');
    expect(app(RewardService::class)->getAvailableBaxx($user))->toBe(0)
        ->and(array_column($map->viewData('offers'), 'country'))->toContain('new-york', 'new-jersey')->not->toContain('sylvaania')
        ->and($places->keys()->diff(array_column($initial, 'name'))->values()->all())->toEqualCanonicalizing([
            'Phillia', 'Pittsburgh', 'Aoona', 'Oorvisto', 'Aarville', 'Fort Potsdam', 'Morrow-See', 'Haasrobb Inn',
            'Solomon’s Flames', 'Hotel Carnivora', 'Hütte der Borowiin', 'Versteck der Pistenpiraten',
        ])
        ->and($places['Aoona']['aliases'])->toContain('Altoona')
        ->and($places['Oorvisto']['nearby'])->toBe(['Morrow-See', 'Haasrobb Inn'])
        ->and($places['Morrow-See'])->toMatchArray(['minZoom' => 11, 'symbol' => 'reservoir'])
        ->and($places['Haasrobb Inn']['minZoom'])->toBe(12)
        ->and($places['Hotel Carnivora']['type'])->toBe('history');

    $visible = imagecreatefromstring($this->get($valley)->assertOk()->streamedContent());
    expect(imagecolorat($visible, 128, 98))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 63, 31))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 148, 146))->toBeGreaterThan(0);
    $levels = $this->getJson($labels)->assertOk()->assertDontSee('Long Island')->assertDontSee('New Jersey')->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('Sylvaania', $names, true))->toBe($zoom <= 8)
            ->and(in_array('Alleghenys', $names, true))->toBe(in_array($zoom, [8, 9, 10], true))
            ->and(in_array('Eriesee', $names, true))->toBe($zoom === 12);
    }

    $catalog = $this->getJson($journeys)->assertOk()->assertDontSee('Nuu’ork')->assertDontSee('Waashton')->json();
    $point = [$places['Phillia']['lat'], $places['Phillia']['lon']];
    $leg = collect($catalog['legs'])->sole('book', 27);
    expect(collect($catalog['books'])->sole('number', 27)['point'])->toBe($point)
        ->and($leg['mode'])->toBe('ride')
        ->and(array_last($leg['path']))->toBe($point);

    $this->actingAs($this->unlockedMapMember(['new-york', 'new-jersey', 'sylvaania'], [2]));
    $legs = collect($this->getJson($journeys)->assertOk()->json('legs'))->where('book', 27);
    expect($legs->pluck('title')->all())->toBe(['Über die Gletscher', 'Auf dem Rhiffalo'])
        ->and(array_last($legs->first()['path']))->toBe($legs->last()['path'][0]);
});

test('New Jersey costs 10 Baxx independently of New York and the free Alanta-See', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $labels = route('maddraxiversum.labels', 'ittalya');
    $avalon = '/maddraxiversum/karte/ittalya/12/1198/1563';
    $this->actingAs($member);
    $before = $this->get('/maddraxiversum')->assertOk()->viewData('places');
    expect(array_column($before, 'name'))->toContain('Drytor', 'Hykton', 'Bunker der Keloids')
        ->not->toContain('Atlantic City', 'Avalon', 'Perth Amboy');
    $this->getJson($labels)->assertOk()->assertDontSee('New Jersey')->assertDontSee('Raritan River');
    $hidden = imagecreatefromstring($this->get($avalon)->assertOk()->streamedContent());
    expect(imagecolorat($hidden, 103, 65))->toBe(0)
        ->and(imagecolorat($hidden, 90, 71))->toBe(0)
        ->and(imagecolorat($hidden, 247, 15))->toBe(0);

    $this->postJson(route('maddraxiversum.purchase', 'new-jersey'), ['cost' => 10])
        ->assertCreated()->assertExactJson(['cost' => 10]);
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Grancentation');
    $places = collect($map->viewData('places'))->keyBy('name');
    expect($places->keys()->diff(array_column($before, 'name'))->values()->all())
        ->toEqualCanonicalizing(['Atlantic City', 'Avalon', 'Perth Amboy'])
        ->and($places['Atlantic City'])->toMatchArray(['type' => 'city', 'minZoom' => 7])
        ->and($places['Avalon'])->toMatchArray(['type' => 'ruin', 'minZoom' => 8, 'lat' => 39.146754, 'lon' => -74.671436])
        ->and($places['Perth Amboy'])->toMatchArray(['type' => 'history', 'minZoom' => 10])
        ->and(array_column($map->viewData('offers'), 'country'))->toContain('new-york')->not->toContain('new-jersey');
    $visible = imagecreatefromstring($this->get($avalon)->assertOk()->streamedContent());
    expect(imagecolorat($visible, 103, 65))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 90, 71))->toBeGreaterThan(0)
        ->and(imagecolorat($visible, 247, 15))->toBeGreaterThan(0);
    $levels = $this->getJson($labels)->assertOk()->assertDontSee('Long Island')->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = array_column($levels[$zoom], 'name');
        expect(in_array('New Jersey', $names, true))->toBe(in_array($zoom, [8, 9], true))
            ->and(in_array('Keloid Island', $names, true))->toBe($zoom >= 10)
            ->and(in_array('Raritan River', $names, true))->toBe($zoom >= 11);
    }
    expect(array_column($levels[10], 'name'))->toContain('Arthur Kill');
});

test('the New Jersey shoreline and New York enclaves remain separate in the bay', function (): void {
    $jersey = new MaddraxiversumFog(['new-jersey']);
    $york = new MaddraxiversumFog(['new-york']);
    foreach ([[40.68925, -74.0445], [40.58, -74.15], [40.712778, -74.005833]] as $point) {
        $this->assertFalse($jersey->contains(...$point), implode(',', $point));
        $this->assertSame('new-york', $york->regionAt(...$point), implode(',', $point));
    }
    foreach ([[40.506667, -74.265556], [39.146754, -74.671436], [39.372553, -74.440994]] as $point) {
        $this->assertFalse($york->contains(...$point), implode(',', $point));
        $this->assertSame('new-jersey', $jersey->regionAt(...$point), implode(',', $point));
    }
    // Die überflutete Fläche der Enklave Ellis Island bleibt außerhalb von New Jersey.
    expect($jersey->regionAt(40.6994, -74.0395))->toBe('sea')
        ->and($york->regionAt(40.6994, -74.0395))->toBe('new-york')
        ->and($jersey->contains(39.95, -75.163))->toBeFalse();
    $both = new MaddraxiversumPlaces(new MaddraxiversumFog(['new-jersey', 'new-york']));
    expect(collect($both->catalog(false))->sole('name', 'Perth Amboy')['description'])->toContain('Grancentation');
});

test('the Nordmeer includes the island settlements and Torkur without a separate purchase', function (): void {
    $user = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($user)->get('/maddraxiversum')->assertOk();
    $places = collect($map->viewData('places'))->keyBy('name');
    foreach (['Byornia' => 9, 'Skölnirziti' => 10, 'Dorf der Hoggads' => 10, 'Torkur' => 6] as $name => $zoom) {
        expect($places[$name]['minZoom'])->toBe($zoom);
    }
    expect($places['Torkur']['type'])->toBe('hydrit')
        ->and(array_keys($places['Torkur']['depthProfiles']))->toBe([10, 11, 12])
        ->and($places->has('Thul’reygavee'))->toBeFalse()
        ->and(RewardPurchase::where('user_id', $user->id)->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'nordmeer'), ['cost' => 1])->assertNotFound();

    $sea = new MaddraxiversumFog;
    foreach ([[69.6517, 18.9556], [74.503611, 19.001111], [78.99479, 30.15368],
        [78.306, 15.685], [61.932837, -175.472616], [70, -179.9], [70, 179.9], [70, -180], [70, 180], [52, 178], [83, 18.4]] as $point) {
        $this->assertSame('sea', $sea->regionAt(...$point), implode(',', $point));
    }
    foreach ([[69.65, 19.01], [62.466667, 6.166667], [65.636793, -168.090287], [66.383, 72.561],
        [68.75, 161.329167], [64.147, -21.942]] as $point) {
        $this->assertFalse($sea->contains(...$point), implode(',', $point));
    }
    expect($sea->revealsLabel(61, 179.95, 7, 100, 24))->toBeTrue();
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($levels[5], 'name'))->toContain('Nebelinseln', 'Byorn', 'Eilov Duum')
        ->and(array_column($levels[7], 'name'))->toContain('Meera-See', 'Spizborgh', 'Beringstraße')
        ->and(array_column($levels[12], 'name'))->toContain('Tromsoy', 'Jammerberg', 'Fort Nyflheim', 'Pier');
});

test('the Pazifa-See opens with the map and keeps the adjacent countries private', function (): void {
    $member = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $places = collect($map->viewData('places'))->keyBy('name');
    foreach (['Gilam’esh’gad' => 6, 'Sub’Sisco' => 7, 'Honuulu' => 7, 'Igin’dir' => 7, 'Ahipara' => 7,
        'Sisco South' => 11, 'Forschungsstation' => 12] as $name => $zoom) {
        expect($places[$name]['minZoom'])->toBe($zoom);
    }
    expect($places['Gilam’esh’gad']['type'])->toBe('abandoned')
        ->and($places['Forschungsstation']['nearby'])->toBe(['Gilam’esh’gad'])
        ->and($places['Sub’Sisco']['nearby'])->toBe(['Sisco South'])
        ->and($places['Igin’dir']['depthProfiles'][12]['depths'][24])->toBe(15)
        ->and($places['Igin’dir']['note'])->toContain('2550', 'Transportröhre')
        ->and($places['Honuulu']['note'])->not->toContain('Tschiang')
        ->and(RewardPurchase::where('user_id', $member->id)->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'pazifa'), ['cost' => 1])->assertNotFound();

    $fog = new MaddraxiversumFog;
    foreach ([[0, -180], [0, 180], [26.7, -110.9], [35.736, 171.084], [6.614, 141.302], [-11.993, -148.46],
        [5.34, 132.22], [-.964, -90.99], [21.145, -156.94], [-35.157, 173.126], [-27.122, -109.35]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    // Oase, San’andra-See, Nipoo, Philippinen, Neginee, Noseyland und das Festland an der Westküste Meerakas.
    foreach ([[37.618972, -122.374889], [37.5, -122.22], [35.69, 139.69], [9.7970725, 125.2721455],
        [-6.25, 144.1], [-36.85, 174.77], [53.439317, -129.321679]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($levels[7], 'name'))->toContain('Hawaii', 'Gookal-See', 'Molokai', 'Galapagos-Inseln')
        ->and(array_column($levels[12], 'name'))->toContain('Vulkaninsel', 'Kalan Nauri', 'Tal der Schiffe', 'Meeresfalte', 'Shipwreck Bay')
        ->toContain('Augustus Island', 'Fernish’gar’neh');
    foreach ($levels as $labels) {
        foreach (array_column($labels, 'focus') as $target) {
            expect($fog->contains($target['lat'], $target['lon']))->toBeTrue();
        }
    }
});

test('the remaining seas open with the map but do not grant access to neighbouring countries', function (): void {
    $member = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk()->assertSee('data-polar-overview', false);
    /** @var list<array{name: string, nearby?: list<string>, depthProfiles?: array<int, array{centerDepth: int}>}> $markers */
    $markers = $map->viewData('places');
    $places = array_column($markers, null, 'name');
    $profiles = $places['Rymaris']['depthProfiles'] ?? [];
    expect(array_keys($places))
        ->toContain('Rymaris', 'Corallblu', 'Forschungskolonie', 'Zembrettina', 'Château d’If', 'Zirkus der Hoffnung', 'Rønne', 'Gudhjem')
        ->not->toContain('Monacco', 'Belfast', 'Dabblin', 'Bodrum', 'Troodos', 'Poti', 'Nydda', 'Berbow')
        ->and($places['Triest']['nearby'] ?? [])->toBe(['Grotta Gigante'])
        ->and($places['Rymaris'])->toMatchArray([
            'type' => 'hydrit', 'lat' => 42.11080969, 'lon' => 16.9956727, 'minZoom' => 7, 'diagram' => 'rymaris',
        ])
        ->and(array_keys($profiles))->toBe(range(8, 12))
        ->and($profiles[12]['centerDepth'])->toBe(502);
    $this->assertDatabaseMissing(RewardPurchase::class, ['user_id' => $member->id]);
    $this->postJson(route('maddraxiversum.purchase', 'randmeere'), ['cost' => 1])->assertNotFound();

    $fog = new MaddraxiversumFog;
    // Irische See, St.-Georgs-Kanal, Bristolkanal, Man, Lundy, Koos und Majooca.
    foreach ([[53.87, -5.4], [52.006, -5.885], [51.329, -3.692], [54.14, -4.52], [51.175, -4.678],
        [36.88, 27.308], [39.54, 2.951], [55.698, -5.37], [42.11081, 16.995673], [44.351, 33.281],
        [41.926, 50.8], [36.801, 53.188], [85.05, 0], [85.05, -180], [85.05, 180]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    foreach ([[53.13, -8.12], [35.197, 24.968], [34.93606, 32.86291], [34.998, 33.107], [35.33, 33.35], [37.03408, 27.43226],
        [54.597, -5.93], [42.15151, 41.66502], [36.1, 53.188]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    /** @var array<int, list<array{name: string, lat: float, scene?: array{polar?: bool, profile?: array{depths: list<int>}}}>> $levels */
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()
        ->assertDontSee('Bristolkanal')->assertDontSee('Irische See')->assertDontSee('St.-Georgs-Kanal')->json('levels');
    $detail = array_column($levels[12], null, 'name');
    expect(array_column($levels[6], null, 'name')['Nordpolarmeer']['scene']['polar'] ?? false)->toBeTrue()
        ->and(array_column($levels[7], 'name'))->toContain('Midmeer', 'Aadrya', 'Schwarzes Meer', 'Kaspisches Meer')
        ->and(array_keys($detail))->toContain('Kirkall-Kaverne', 'Koos', 'Majooca', 'Nebelinseln', 'Männerinsel')
        ->and($detail['Kirkall-Kaverne']['scene']['profile']['depths'] ?? [])->toHaveCount(48)
        ->and($detail['Nebelinseln']['lat'])->toBeBetween(38, 39)
        ->and(array_column($levels[5], null, 'name')['Nebelinseln']['lat'])->toBeBetween(78, 79);
});

test('the polar overview requires base access even after an authorized request', function (): void {
    $url = route('maddraxiversum.polar');
    $image = $this->actingAs($this->actingMember('Ehrenmitglied'))->get($url)->assertOk()
        ->assertHeader('Content-Type', 'image/png');
    expect($image->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->actingAs($this->actingMember())->get($url)->assertForbidden();
});

test('the Midaa-See and the Southern Ocean share base access and keep mainland sites private', function (): void {
    $member = $this->actingMember('Ehrenmitglied');
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $places = collect($map->viewData('places'))->keyBy('name');
    foreach (['Orbargol' => 'hydrit', 'Arkta' => 'hydrit', 'Basis vor Mombassa' => 'station',
        'Samarco' => 'water', 'Bunker von Singapur' => 'bunker', 'Bunker der Alten' => 'bunker',
        'Schutzraum' => 'bunker'] as $name => $type) {
        expect($places[$name]['type'])->toBe($type)
            ->and($places[$name]['minZoom'])->toBe($type === 'bunker' ? 12 : 7)
            ->and($places[$name]['layouts'][12]['fogAnchors'])->not->toBeEmpty();
    }
    expect($places['Orbargol']['depthProfiles'][12]['centerDepth'])->toBe(369)
        ->and($places['Arkta']['depthProfiles'][12]['depths'])->toHaveCount(48)
        ->and($places->keys()->all())->not->toContain('Lanschie', 'Perth', 'Malindi', 'Kisaayo', 'Ansiraana')
        ->and(RewardPurchase::where('user_id', $member->id)->exists())->toBeFalse();
    $this->postJson(route('maddraxiversum.purchase', 'midaa'), ['cost' => 1])->assertNotFound();

    $fog = new MaddraxiversumFog;
    // Naturhafen, Gründerinseln, Familieninseln und die beiden Seiten der Datumsgrenze.
    foreach ([[-77.882, 166.184], [-78.045, 166.78], [-78.017, 166.897], [-78.061, 167.019],
        [-78.144, 167.38], [-78.149, 167.52], [-78.182, 167.435], [-64, -180], [-64, 180],
        [-15.295, 124.402], [-15.361, 124.551], [-10.475, 105.634], [-10.6197, 121.5774],
        [-12.241, 122.972], [-12.246, 123.056], [-12.261, 123.095], [24.733, 66.97]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    foreach ([[-77.893227, 166.081733], [-31.95, 115.85], [-3.217, 40.112], [-.358056, 42.54527],
        [-12.278, 49.29], [-18.75, 46.833], [7.63, 80.68], [.8, 101.4], [-7.6079, 110.2038]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($levels[3], 'name'))->toContain('Midaa-See')
        ->and(array_column($levels[5], 'name'))->toContain('Südpolarmeer', 'Ross-Meer')
        ->and(array_column($levels[7], 'name'))->toContain('Schelfland', 'Persischer Golf', 'Straße von Malakka')
        ->and(array_column($levels[12], 'name'))->toContain('Aypayat-Berg', 'Ashmore-Inseln', 'Hergé', 'Rozhkoi', 'Naturhafen')
        ->not->toContain('Tempel von Borabundu', 'Wyludas Festung', 'Srila', 'Sumra');
});

test('the fog follows the Caspian shore and the Antarctic bed across the old raster edges', function (): void {
    $fog = new MaddraxiversumFog;
    foreach ([[47.44, 49.0], [46.0, 46.07], [46.9, 47.8], [-78.0, -83.0]] as $point) {
        $this->assertFalse($fog->contains(...$point), implode(',', $point));
    }
    foreach ([[41.926, 50.8], [36.801, 53.188], [-78, -119], [-76, -105], [-75.48, -88]] as $point) {
        $this->assertSame('sea', $fog->regionAt(...$point), implode(',', $point));
    }
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    foreach (['2/0/3' => [173, 111], '6/10/54' => [216, 242], '9/86/439' => [193, 147], '12/694/3516' => [11, 153]] as $tile => [$x, $y]) {
        $image = imagecreatefromstring($this->get("/maddraxiversum/karte/ittalya/{$tile}")->assertOk()->streamedContent());
        $rgb = imagecolorsforindex($image, imagecolorat($image, $x, $y));
        $this->assertGreaterThan($rgb['red'], $rgb['blue'], $tile);
    }
});

test('the sea excludes the thirteen islands and the separate rock belonging to Sveedi', function (): void {
    $sea = new MaddraxiversumFog;
    $sveedi = new MaddraxiversumFog(['sveedi']);
    $all = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    // Delta und Gletscherzunge liegen im früheren Meerespolygon.
    foreach ([[64.016, -22.193], [64.0205, -22.143]] as $point) {
        expect($sea->contains(...$point))->toBeFalse()->and($all->regionAt(...$point))->toBe('thul-izela');
    }
    foreach ([
        [55.9244, 15.4624616], [55.9469158, 15.6956687], [55.9710032, 15.8471425], [55.8964511, 15.7901256],
        [55.8223145, 15.9538289], [55.7938646, 15.7525094], [55.7940441, 16.1098171], [56.0578885, 15.6301772],
        [56.0190704, 15.6226996], [55.840179, 15.2260609], [55.7574368, 15.3823211], [55.9391975, 15.1310909],
        [55.7492515, 15.6040967], [55.7395143, 15.1384956],
    ] as $point) {
        expect($sea->contains(...$point))->toBeFalse()->and($sveedi->regionAt(...$point))->toBe('sveedi');
    }
    foreach ([
        [55.675706, 12.578745], [17.971389, -76.793056],
        [54.182, 7.884], [60.84, 2.65], [51.466, 1.47], [39.26, -76.30], [-.032, -47.77],
    ] as $point) {
        expect($all->contains(...$point))->toBeFalse();
    }
    foreach ([[55.88224, 15.83817], [38.88, -74.14], [46, -28], [25.04375, -45.71458], [51.4348361, 1.4423283], [55.5, 3.2], [56.4, 17.0], [55.13, 14.915], [25, -90]] as $point) {
        $this->assertSame('sea', $sea->regionAt(...$point), implode(',', $point));
    }
    // Eine Seereise durch Doggarland muss auf beiden Seiten der Insel abbrechen.
    $paths = $sea->visiblePaths([[60.84, 2.1], [60.84, 3.2]]);
    expect($paths)->toHaveCount(2)->and($paths[0][1][1])->toBeLessThan(2.65)->and($paths[1][0][1])->toBeGreaterThan(2.65);
});

test('personal map layers do not leak through identical URLs or the admin world view', function (): void {
    $start = $this->actingMember('Ehrenmitglied');
    $owner = $this->unlockedMapMember(['sveedi']);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $labelUrl = route('maddraxiversum.labels', 'ittalya');
    $routeUrl = route('maddraxiversum.journeys', 'ittalya');
    foreach ([[$owner, true], [$start, false], [$admin, false], [$owner, true]] as [$user, $visible]) {
        $levels = $this->actingAs($user)->getJson($labelUrl)->assertOk()->json('levels');
        $books = $this->getJson($routeUrl)->assertOk()->assertDontSee('Plymeth')->assertDontSee('Caalaj')->json('books');
        $numbers = array_column($books, 'number');
        expect(in_array('Dreizehn Inseln', array_column($levels[10], 'name'), true))->toBe($visible)
            ->and(in_array('Lou’fer-Rin’go', array_column($levels[12], 'name'), true))->toBe($visible)
            ->and(in_array(24, $numbers, true))->toBe($visible)
            ->and(6)->not->toBeIn($numbers);
        $tile = $this->get('/maddraxiversum/karte/ittalya/12/2224/1277')->assertOk();
        expect(imagecolorat(imagecreatefromstring($tile->streamedContent()), 212, 250) !== 0)->toBe($visible);
    }
    $world = $this->actingAs($admin)->get('/maddraxiversum')->assertViewHas('canRevealWorld', true);
    expect($world->viewData('places'))->toHaveCount(271)
        ->and(array_filter($world->viewData('places'), fn ($place) => $place['visibleWithFog']))->toHaveCount(59);
    $this->getJson(route('maddraxiversum.labels', 'welt'))->assertOk()->assertSee('Doggarland');
    $this->actingAs($start)->getJson(route('maddraxiversum.labels', 'welt'))->assertForbidden();
});

test('Sylt and the MX 9 leg respect Doyzland and Suizza independently', function (): void {
    $labels = route('maddraxiversum.labels', 'ittalya');
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['suizza']))->getJson($labels)->assertOk()->assertDontSee('Sylt');
    foreach ([false, true] as $suizza) {
        $this->actingAs($this->unlockedMapMember($suizza ? ['suizza', 'doyzland'] : ['doyzland']));
        $names = array_column($this->getJson($labels)->assertOk()->json('levels.10'), 'name');
        $response = $this->getJson($journeys)->assertOk()->assertDontSee('fogText')->assertDontSee('requires');
        $leg = collect($response->json('legs'))->sole(fn ($leg) => ($leg['book'] ?? null) === 9 && $leg['path'][0] === [48.15, 10.94]);
        expect($names)->toContain('Sylt')
            ->and(array_column($response->json('books'), 'number'))->toContain(9)
            ->and($leg['title'])->toBe('Zu Fuß mit den Pilgern')
            ->and($leg['place'])->toBe($suizza ? 'Züri → Ethera' : 'Auf dem Weg nach Ethera');
        if (! $suizza) {
            $this->assertStringNotContainsString('Züri', json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        }
    }

    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin)->getJson(route('maddraxiversum.journeys', 'welt'))->assertOk()
        ->assertJsonFragment(['place' => 'Züri → Ethera'])->assertDontSee('fogText');
});

test('both Sveedi cards mention Beelinn only with Doyzland unlocked', function (): void {
    foreach ([['sveedi'], ['sveedi', 'doyzland']] as $countries) {
        $map = $this->actingAs($this->unlockedMapMember($countries))->get('/maddraxiversum')->assertOk()->assertDontSee('fogText');
        $places = collect($map->viewData('places'));
        $world = collect((new MaddraxiversumPlaces(new MaddraxiversumFog($countries)))->catalog(true));
        foreach (['Upsalaa', 'Gustaavs-Bunker'] as $name) {
            $description = $places->sole('name', $name)['description'];
            $adminCard = $world->sole('name', $name);
            expect($description)->toContain('Anastaasa')
                ->and(str_contains($description, 'Beelinn'))->toBe(in_array('doyzland', $countries, true))
                ->and($adminCard['description'])->toContain('Beelinn')
                ->and($adminCard['fogText']['description'] ?? $adminCard['description'])->toBe($description);
        }
    }
});

test('journey text and cross-border details respect the purchased end points', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $fraace = $this->unlockedMapMember(['fraace'], [4]);
    $justFrance = $this->actingAs($fraace)->getJson($url)->assertOk()->assertDontSee('Folkestone')->assertDontSee('Leeds');
    $tunnel = collect($justFrance->json('books'))->sole('number', 16);
    expect($tunnel['sub'])->toBe('Unter dem Ärmelkanal');
    $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertDontSee('Beljeq');
    $tile = '/maddraxiversum/karte/ittalya/12/2122/1450';
    $this->assertGreaterThan(0, imagecolorat(imagecreatefromstring($this->get($tile)->assertOk()->streamedContent()), 11, 45));

    $both = $this->unlockedMapMember(['fraace', 'britana'], [4]);
    $books = collect($this->actingAs($both)->getJson($url)->assertOk()->json('books'));
    expect($books->sole('number', 16)['sub'])->toBe('Zwischen Caalaj und Folkestone')
        ->and($books->sole('number', 98)['place'])->toBe('Vernon und Leeds');

    $this->actingAs($this->unlockedMapMember(['suizza']))->get('/maddraxiversum')
        ->assertSee('Baasel')->assertDontSee('Berlin')->assertDontSee('Beelinn');
    $this->actingAs($this->unlockedMapMember(['sveedi']))->get('/maddraxiversum')
        ->assertSee('Stockholm')->assertDontSee('Landán')->assertDontSee('Kobenhachen');
});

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
})->with([
    ['suizza', 20], ['doyzland', 50], ['beljeq', 10],
    ['fraace', 20], ['britana', 50], ['sveedi', 25], ['thul-izela', 10], ['new-york', 10], ['new-jersey', 10], ['sylvaania', 10],
    ['district-of-columbia', 50],
]);

test('coast blocks are complete and corrupt coverage fails closed', function (): void {
    $path = resource_path('maps/maddraxiversum/fog/coasts.json');
    $index = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $coasts = new MaddraxiversumCoasts;
    expect(iterator_count($coasts->rings(-180, -90, 180, 90)))->toBeGreaterThan(10000);
    // Am nordwestlichen Rand von Phillia greift nur der zusätzliche Umriss aus dem Ortskatalog.
    expect($coasts->onLand(39.9547, -75.1659))->toBeTrue();
    $gap = $corrupt = $index;
    $gap[1][4]++;
    $corrupt[0][6] = str_repeat('0', 64);
    // Die Prüfsumme kann auch für einen falsch geschnittenen Block stimmen.
    $binary = resource_path('maps/maddraxiversum/fog/coasts.bin');
    $incomplete = $index;
    $incomplete[0][5]--;
    $incomplete[0][6] = hash('sha256', file_get_contents($binary, false, null, 0, $incomplete[0][5]));
    $incomplete[1][4]--;
    $incomplete[1][5]++;
    File::partialMock()->shouldReceive('get')->with($path)
        ->andReturn('[]', json_encode($gap), json_encode($corrupt), json_encode($incomplete));
    $load = static fn () => (new MaddraxiversumCoasts)->rings(-180, -90, 180, 90)->current();
    expect($load)->toThrow(RuntimeException::class, 'Der Küstenindex ist unvollständig.')
        ->toThrow(RuntimeException::class, 'Der Küstenindex hat eine Lücke.')
        ->toThrow(RuntimeException::class, 'Die Küstenmaske ist unvollständig.')
        ->toThrow(RuntimeException::class, 'Die Küstenmaske ist beschädigt.');
});
