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
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('Euree is included and each later cycle is a separate purchase across the map and rewards', function (): void {
    $member = $this->actingMember('Mitglied', 130);
    $this->actingAs($member);
    $shop = app(RewardService::class);
    $url = route('maddraxiversum.purchase-cycle', 2);
    $catalog = route('maddraxiversum.journeys', 'ittalya');
    $expedition = Reward::where('slug', 'maddraxiversum-reiserouten-expedition')->sole();
    $this->postJson($url, ['cost' => 10])->assertUnprocessable();
    $this->postJson($url.'?review=x', ['cost' => 10])->assertForbidden();
    $this->postJson($url)->assertJsonValidationErrors('cost');
    foreach ([1, 5, 99] as $cycle) {
        $this->postJson(route('maddraxiversum.purchase-cycle', $cycle), ['cost' => 10])->assertNotFound();
    }
    Livewire::test(BelohnungenIndex::class)->call('purchase', $expedition->id, 10);
    expect($shop->getAvailableBaxx($member))->toBe(130);
    $shop->purchaseReward($member, Reward::where('slug', MaddraxiversumAccess::BASE)->sole());
    $this->get('/belohnungen?bereich=maddraxiversum')->assertSeeInOrder(['Reiserouten · Meeraka', 'Reiserouten · Expedition', 'Reiserouten · Kratersee']);
    $free = $this->getJson($catalog)->assertOk()->json();
    expect(array_unique(array_column($free['books'], 'cycle')))->toBe([1])
        ->and(array_unique(array_column($free['legs'], 'cycle')))->toBe([1])
        ->and(array_column($free['cycles'], 'available'))->toBe([true, ...array_fill(1, count($free['cycles']) - 1, false)]);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $expedition->id)->call('purchase', $expedition->id, 1);
    expect($shop->getAvailableBaxx($member))->toBe(30);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $expedition->id, 10);
    $this->postJson(route('maddraxiversum.purchase-cycle', 3), ['cost' => 10])->assertUnprocessable();
    $withExpedition = $this->getJson($catalog)->assertOk()->assertJsonPath('cycles.2.available', true)->json();
    expect(array_values(array_unique(array_column($withExpedition['legs'], 'cycle'))))->toBe([1, 3])
        ->and(array_column($withExpedition['books'], 'number'))->toContain(58)->not->toContain(32, 98);
    $this->postJson($url, ['cost' => 10])->assertCreated()->assertExactJson(['cost' => 10]);
    $this->postJson($url, ['cost' => 10])->assertUnprocessable();
    $this->postJson(route('maddraxiversum.purchase-cycle', 4), ['cost' => 10])->assertCreated();
    $this->get('/maddraxiversum')->assertViewHas('cycleOffers', []);
    expect($shop->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->countries())->toBe([])
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1, 2, 3, 4]);
    $this->actingAs($this->actingMember('Ehrenmitglied'))->getJson($catalog)->assertExactJson($free);
});

test('a sales stop announces a country and a cycle, preserves ownership and blocks both purchase paths', function (): void {
    $admin = $this->actingMember('Admin');
    $buyer = $this->actingMember('Ehrenmitglied', 40);
    $owner = $this->actingMember('Ehrenmitglied', 40);
    $shop = app(RewardService::class);
    $reward = Reward::where('slug', 'maddraxiversum-reiserouten-meeraka')->sole();
    $country = Reward::where('slug', 'maddraxiversum-beljeq')->sole();
    $purchase = $shop->purchaseReward($owner, $reward, 10);
    $shop->purchaseReward($owner, $country, 10);
    $this->actingAs($admin);
    Livewire::test(BelohnungenAdmin::class)->call('toggleRewardActive', $reward->id)->call('toggleRewardActive', $country->id);
    $notice = 'Erscheint mit dem nächsten Update';
    $map = $this->actingAs($buyer)->get('/maddraxiversum')->assertSee($notice);
    expect($map->viewData('cycleOffers')[2]['notice'])->toBe($notice)
        ->and($map->viewData('offers')[2]['notice'])->toBe($notice);
    $this->get('/belohnungen?bereich=maddraxiversum')->assertSeeInOrder(['Beljeq', $notice, 'Reiserouten · Meeraka', $notice])
        ->assertDontSee("reviewPurchase({$reward->id}, 10)", false)->assertDontSee("reviewPurchase({$country->id}, 10)", false);
    $url = route('maddraxiversum.purchase-cycle', 2);
    $this->postJson($url, ['cost' => 10])->assertUnprocessable()->assertJsonPath('cycleOffers.2.notice', $notice);
    $this->postJson(route('maddraxiversum.purchase', 'beljeq'), ['cost' => 10])->assertUnprocessable();
    Livewire::test(BelohnungenIndex::class)->call('purchase', $reward->id, 10)->call('purchase', $country->id, 10);
    expect(RewardPurchase::where('user_id', $buyer->id)->exists())->toBeFalse();
    $this->actingAs($owner)->get('/belohnungen?bereich=maddraxiversum')->assertDontSee($notice);
    $catalog = route('maddraxiversum.journeys', 'ittalya');
    $this->getJson($catalog)->assertJsonPath('cycles.1.available', true);
    $shop->refundPurchase($purchase, $admin);
    $this->getJson($catalog)->assertJsonPath('cycles.1.available', false)->assertJsonMissing(['cycle' => 2]);
    $reward->refresh()->update(['is_active' => true, 'cost_baxx' => 15]);
    $this->postJson($url, ['cost' => 10])->assertUnprocessable()->assertJsonPath('cycleOffers.2.cost', 15);
    $this->postJson($url, ['cost' => 15])->assertCreated();
    expect($shop->getAvailableBaxx($owner))->toBe(15);
});

test('admins can release selected countries and cycles together without changing prices or the remaining offers', function (): void {
    $selected = ['maddraxiversum-sylvaania', 'maddraxiversum-new-jersey', 'maddraxiversum-reiserouten-meeraka'];
    $later = 'maddraxiversum-reiserouten-expedition';
    Reward::whereIn('slug', [...$selected, $later])->update(['is_active' => false, 'cost_baxx' => 17]);
    $this->actingAs($this->actingMember('Mitglied'));
    Livewire::test(BelohnungenAdmin::class)->assertForbidden();
    $this->actingAs($this->actingMember('Admin'));
    Livewire::test(BelohnungenAdmin::class)
        ->call('publishMapRewards')->assertHasErrors('mapRelease')
        ->set('mapRelease', [MaddraxiversumAccess::BASE, ...$selected])->call('publishMapRewards')->assertHasErrors('mapRelease.0')
        ->set('mapRelease', $selected)->call('publishMapRewards')->assertHasNoErrors()->assertSet('mapRelease', []);
    expect(Reward::active()->whereIn('slug', $selected)->where('cost_baxx', 17)->count())->toBe(3)
        ->and(Reward::where('slug', $later)->sole()->is_active)->toBeFalse()
        ->and(RewardPurchase::count())->toBe(0);
});

test('world access alone does not grant paid reports and a feedback link preserves the reported selection', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $world = route('maddraxiversum.journeys', 'welt');
    $this->actingAs($admin)->getJson($world)->assertJsonCount(24, 'books')->assertDontSee('TWILIGHT OF THE GODS');
    $link = app(MapFeedbackLink::class)->url(['lat' => 57.9, 'lng' => 9.3, 'zoom' => 6, 'fog' => false], [], [1, 2]);
    $this->getJson($world.'?'.parse_url($link, PHP_URL_QUERY))->assertJsonCount(49, 'books')
        ->assertSee('TWILIGHT OF THE GODS')->assertJsonMissing(['cycle' => 3]);
    $this->getJson($world)->assertJsonCount(24, 'books');
});

test('journey migration restores rolled back offers while preserving admin decisions and purchases', function (): void {
    $migration = require database_path('migrations/2026_12_22_180000_add_maddraxiversum_journey_cycles.php');
    $member = $this->unlockedMapMember([], [4]);
    $reward = Reward::where('slug', 'maddraxiversum-reiserouten-meeraka')->sole();
    $reward->update(['is_active' => false, 'cost_baxx' => 17]);
    $migration->down();
    $this->actingAs($member)->get('/belohnungen?bereich=maddraxiversum')->assertDontSee('Reiserouten · Expedition')->assertSee('Reiserouten · Kratersee');
    expect(array_keys(MaddraxiversumAccess::forUser($member)->cycleOffers()))->toBe([2]);
    $migration->up();
    $migration->up();
    expect($reward->fresh()->cost_baxx)->toBe(17)->and($reward->fresh()->is_active)->toBeFalse()
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1, 4])
        ->and(array_keys(MaddraxiversumAccess::forUser($member)->cycleOffers()))->toBe([2, 3]);
});

test('the MX 28 hovercraft crosses the Danish straits and rounds southern Norway by sea', function (): void {
    $leg = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs'])->sole('title', 'TWILIGHT OF THE GODS');
    $sea = new MaddraxiversumFog;
    $crossing = array_slice($leg['path'], 0, -1);
    expect($leg['cycle'])->toBe(2)->and($leg['book'])->toBe(28)
        ->and($crossing)->toContain([57.9, 9.3])
        ->and($sea->visiblePaths($crossing))->toBe([$crossing]);
});

test('the MX 38 hovercraft reaches Nuu’ork and the Potomac without cutting across the mainland or islands', function (): void {
    $legs = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs']);
    $leg = $legs->sole('title', 'Über die Alanta-See');
    $path = $leg['path'];
    $departure = array_last($legs->sole('title', 'Entlang der Eisküste')['path']);
    $harbour = array_last($legs->sole('book', 25)['path']);
    $sea = new MaddraxiversumFog;
    $withPorts = new MaddraxiversumFog(['thul-izela', 'district-of-columbia']);

    expect($leg)->toMatchArray(['book' => 38, 'cycle' => 2, 'mode' => 'sea', 'who' => 'aruula'])
        ->and($path[0])->toBe($departure)
        ->and(array_last($path))->not->toBe($legs->sole('title', 'Flucht im Luftkissenboot')['path'][0])
        ->and($withPorts->visiblePaths($path))->toBe([$path]);

    // Nur die beiden Häfen dürfen den frei sichtbaren Seeweg begrenzen.
    // visiblePaths prüft in Web Mercator auch die Strecken zwischen den Stützpunkten.
    $parts = $sea->visiblePaths($path);
    expect($parts)->toHaveCount(1)
        ->and($parts[0])->toContain($harbour, [39.8, -74.1853], [37.01, -75.85], [38.798, -77.026]);
});

test('the MX 38 report keeps coastal stops private even when the entire waterway is visible', function (): void {
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $ports = ['thul-izela', 'district-of-columbia'];
    foreach ([[], ['new-york'], ['new-jersey'], ['new-york', 'new-jersey']] as $stops) {
        $this->actingAs($this->unlockedMapMember([...$ports, ...$stops], [2]));
        $legs = $this->getJson($journeys)->assertOk()->assertDontSee('fogText')->json('legs');
        $body = collect($legs)->sole('title', 'Über die Alanta-See')['body'];
        expect(str_contains($body, 'Nuu’ork'))->toBe(count($stops) === 2)
            ->and(str_contains($body, 'Mulays Stamm'))->toBe(count($stops) === 2);
    }
});
