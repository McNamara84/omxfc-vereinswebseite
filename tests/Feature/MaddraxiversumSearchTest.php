<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\BelohnungenAdmin;
use App\Livewire\BelohnungenIndex;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Services\MaddraxiversumAccess;
use App\Services\RewardService;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use Livewire\Livewire;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('the search costs 50 baxx, needs the base and is charged once across the map and rewards', function (): void {
    $member = $this->actingMember('Mitglied', 200);
    $search = Reward::where('slug', 'maddraxiversum-ortssuche')->sole();
    $url = route('maddraxiversum.purchase-search');
    $this->postJson($url, ['cost' => 50])->assertUnauthorized();
    $this->actingAs($member);
    $shop = app(RewardService::class);
    $this->postJson($url, ['cost' => 50])->assertUnprocessable()->assertJsonPath('searchOffer', null);
    $this->postJson($url)->assertJsonValidationErrors('cost');
    $this->postJson($url.'?review=x', ['cost' => 50])->assertForbidden();
    expect($search->cost_baxx)->toBe(50)->and($shop->getAvailableBaxx($member))->toBe(200);

    $shop->purchaseReward($member, Reward::where('slug', MaddraxiversumAccess::BASE)->sole());
    $access = MaddraxiversumAccess::forUser($member);
    expect($access->canSearch())->toBeFalse()
        ->and($access->searchOffer())->toBe(['search' => true, 'title' => 'Ortssuche', 'cost' => 50, 'notice' => null]);
    $this->postJson($url, ['cost' => 50])->assertCreated()->assertExactJson(['cost' => 50]);
    $this->postJson($url, ['cost' => 50])->assertUnprocessable()->assertJsonPath('searchOffer', null);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $search->id, 50);
    $access = MaddraxiversumAccess::forUser($member);
    expect($shop->getAvailableBaxx($member))->toBe(50)
        ->and($access->canSearch())->toBeTrue()
        ->and($access->searchOffer())->toBeNull();
});

test('the rewards page sells the search next to the countries and cycles', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 60);
    $search = Reward::where('slug', 'maddraxiversum-ortssuche')->sole();
    $this->actingAs($member)->get('/belohnungen?bereich=maddraxiversum')->assertOk()
        ->assertSeeInOrder(['Maddraxiversum · Länder, Reiserouten und Suche', 'Reiserouten · Kratersee', 'Ortssuche', '50 Baxx']);
    Livewire::test(BelohnungenIndex::class)->set('area', 'maddraxiversum')->call('purchase', $search->id, 50)->assertSee('Freigeschaltet');
    expect(RewardPurchase::where('user_id', $member->id)->sole()->reward_id)->toBe($search->id)
        ->and(app(RewardService::class)->getAvailableBaxx($member))->toBe(10);
});

test('admins change the search price for both purchase paths', function (): void {
    $search = Reward::where('slug', 'maddraxiversum-ortssuche')->sole();
    $url = route('maddraxiversum.purchase-search');
    config(['app.testing_minimal_belohnungen_admin' => false]);
    $this->actingAs($this->actingMember('Admin'));
    Livewire::test(BelohnungenAdmin::class)->assertSee('Ortssuche · 50 Baxx')
        ->call('openEditReward', $search->id)->set('rewardCostBaxx', 65)->call('saveReward')->assertHasNoErrors()
        ->assertSee('Ortssuche · 65 Baxx');

    $first = $this->actingMember('Ehrenmitglied', 65);
    $this->actingAs($first)->postJson($url, ['cost' => 50])->assertUnprocessable()
        ->assertJsonPath('searchOffer.cost', 65)->assertJsonPath('wallet.availableBaxx', 65);
    $this->postJson($url, ['cost' => 65])->assertCreated();
    $second = $this->actingMember('Ehrenmitglied', 65);
    $this->actingAs($second);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $search->id, 50);
    expect(app(RewardService::class)->getAvailableBaxx($second))->toBe(65);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $search->id, 65);
    expect(app(RewardService::class)->getAvailableBaxx($second))->toBe(0)
        ->and(app(RewardService::class)->getAvailableBaxx($first))->toBe(0);
});

test('a sales stop keeps the search for owners and shows a notice to others until its release', function (): void {
    $search = Reward::where('slug', 'maddraxiversum-ortssuche')->sole();
    $owner = $this->actingMember('Ehrenmitglied');
    $this->grantMapSearch($owner);
    $buyer = $this->actingMember('Ehrenmitglied', 50);
    $admin = $this->actingMember('Admin');
    config(['app.testing_minimal_belohnungen_admin' => false]);
    $this->actingAs($admin);
    Livewire::test(BelohnungenAdmin::class)->call('toggleRewardActive', $search->id);
    expect(MaddraxiversumAccess::forUser($owner)->canSearch())->toBeTrue()
        ->and(MaddraxiversumAccess::forUser($buyer)->searchOffer()['notice'])->toBe('Erscheint mit dem nächsten Update');
    $url = route('maddraxiversum.purchase-search');
    $this->actingAs($buyer)->postJson($url, ['cost' => 50])->assertUnprocessable()
        ->assertJsonPath('searchOffer.notice', 'Erscheint mit dem nächsten Update');
    $this->actingAs($admin);
    Livewire::test(BelohnungenAdmin::class)
        ->call('publishMapRewards')->assertSee('Wähle mindestens ein Angebot aus.')
        ->set('mapRelease', [$search->slug])->call('publishMapRewards')->assertHasNoErrors();
    $this->actingAs($buyer)->postJson($url, ['cost' => 50])->assertCreated();
});

test('base access alone does not include the search for any role', function (string $role): void {
    $user = $this->actingMember($role);
    if ($role !== 'Ehrenmitglied') {
        $this->purchaseMaddraxiversumReward($user);
    }
    $access = MaddraxiversumAccess::forUser($user);
    expect($access->hasAccess)->toBeTrue()->and($access->canSearch())->toBeFalse()->and($access->searchOffer())->not->toBeNull();
})->with(['Mitglied', 'Ehrenmitglied', 'Admin']);

test('refunding the base suspends the search and refunding the search removes it', function (): void {
    $user = $this->actingMember('Mitglied', 150);
    $admin = $this->actingMember('Admin');
    $shop = app(RewardService::class);
    $base = Reward::where('slug', MaddraxiversumAccess::BASE)->sole();
    $first = $shop->purchaseReward($user, $base);
    $search = $shop->purchaseReward($user, Reward::where('slug', 'maddraxiversum-ortssuche')->sole());
    $shop->refundPurchase($first, $admin);
    expect(MaddraxiversumAccess::forUser($user)->canSearch())->toBeFalse()
        ->and(MaddraxiversumAccess::forUser($user)->searchOffer())->toBeNull();
    $shop->purchaseReward($user, $base);
    expect(MaddraxiversumAccess::forUser($user)->canSearch())->toBeTrue();
    $shop->refundPurchase($search, $admin);
    expect(MaddraxiversumAccess::forUser($user)->canSearch())->toBeFalse()
        ->and($shop->getAvailableBaxx($user))->toBe(50);
});

test('the search migration restores a rolled back offer while preserving admin decisions and purchases', function (): void {
    $migration = require database_path('migrations/2026_12_27_150000_add_maddraxiversum_search.php');
    $owner = $this->actingMember('Ehrenmitglied');
    $this->grantMapSearch($owner);
    $visitor = $this->actingMember('Ehrenmitglied');
    $reward = Reward::where('slug', 'maddraxiversum-ortssuche')->sole();
    $reward->update(['cost_baxx' => 65]);
    $migration->down();
    expect($reward->fresh()->is_active)->toBeFalse()
        ->and(MaddraxiversumAccess::forUser($visitor)->searchOffer())->toBeNull()
        ->and(MaddraxiversumAccess::forUser($owner)->canSearch())->toBeTrue();
    $migration->up();
    $migration->up();
    expect(Reward::where('slug', 'maddraxiversum-ortssuche')->sole()->only('is_active', 'cost_baxx'))
        ->toBe(['is_active' => true, 'cost_baxx' => 65]);
    $reward->fresh()->update(['is_active' => false]);
    $migration->down();
    $migration->up();
    expect($reward->fresh()->is_active)->toBeFalse();
});

test('present-day names accompany only unlocked searches and labels that reach the client', function (): void {
    $url = '/maddraxiversum/karte/ittalya/beschriftungen';
    $this->actingAs($member = $this->unlockedMapMember([]));
    $this->getJson($url)->assertOk()->assertJsonMissingPath('searchNames');
    $this->grantMapSearch($member);
    $data = $this->getJson($url)->assertOk()->json();
    $names = collect($data['levels'])->flatten(1)->pluck('name')->unique()->all();
    expect($data['searchNames'])->toMatchArray(['Midmeer' => ['Mittelmeer'], 'Ittalya' => ['Italien']])
        ->not->toHaveKey('Floydaa')
        ->and(array_diff(array_keys($data['searchNames']), $names))->toBe([]);

    $this->actingAs($member = $this->unlockedMapMember());
    $this->grantMapSearch($member);
    expect($this->getJson($url)->json('searchNames'))->toMatchArray(['Floydaa' => ['Florida']]);
});

test('present-day place names follow the search and the visibility of their place', function (): void {
    $base = new MaddraxiversumPlaces(new MaddraxiversumFog([]));
    $places = collect($base->catalog(false));
    expect($places->firstWhere('name', 'Rooma')['searchNames'])->toBe(['Rom'])
        ->and($places->firstWhere('name', 'Coellen'))->toBeNull()
        ->and($places->pluck('searchNames')->flatten()->all())->not->toContain('Köln')
        ->and($base->previews(['maryland'])[0])->not->toHaveKey('searchNames');

    $this->actingAs($member = $this->unlockedMapMember([]));
    expect(collect($this->get('/maddraxiversum')->viewData('places'))->pluck('searchNames')->filter()->all())->toBe([]);
    $this->grantMapSearch($member);
    expect(collect($this->get('/maddraxiversum')->viewData('places'))->firstWhere('name', 'Rooma')['searchNames'])->toBe(['Rom']);
});

test('only an unlocked search puts the search field on the map', function (): void {
    $field = 'id="map-search"';
    $this->actingAs($this->actingMember())->get('/maddraxiversum')->assertOk()->assertDontSee($field, false);
    $this->actingAs($member = $this->unlockedMapMember());
    $this->get('/maddraxiversum')->assertOk()->assertDontSee($field, false);
    $this->grantMapSearch($member);
    $this->get('/maddraxiversum')->assertOk()->assertSee($field, false);

    $this->actingAs($admin = $this->actingMember('Admin'));
    $this->purchaseMaddraxiversumReward($admin);
    $this->grantMapSearch($admin);
    $this->get('/maddraxiversum')->assertOk()->assertSee($field, false);
    $review = app(MapFeedbackLink::class)->url(['lat' => 44, 'lng' => 11, 'zoom' => 9, 'fog' => true], [], []);
    $this->get($review)->assertOk()->assertDontSee($field, false);
});

test('the map offers the search on its own once every country and cycle is owned', function (): void {
    $parts = ['data-search-offer=', 'data-search-purchase="'.route('maddraxiversum.purchase-search').'"', 'data-country-dialog'];
    $this->actingAs($member = $this->unlockedMapMember(cycles: array_keys(MaddraxiversumAccess::CYCLES)));
    $page = $this->get('/maddraxiversum')->assertOk();
    foreach ($parts as $part) {
        $page->assertSee($part, false);
    }
    expect($page->viewData('searchOffer'))->toMatchArray(['title' => 'Ortssuche', 'cost' => 50]);

    $this->grantMapSearch($member);
    $page = $this->get('/maddraxiversum')->assertOk();
    foreach ($parts as $part) {
        $page->assertDontSee($part, false);
    }

    $this->actingAs($this->actingMember('Vorstand'));
    $review = app(MapFeedbackLink::class)->url(['lat' => 44, 'lng' => 11, 'zoom' => 9, 'fog' => true], [], []);
    $page = $this->get($review)->assertOk();
    foreach ($parts as $part) {
        $page->assertDontSee($part, false);
    }
});
