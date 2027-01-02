<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Livewire\BelohnungenIndex;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Models\Download;
use App\Models\Fanfiction;
use App\Models\ReviewBaxxSpecialOffer;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\ThreeDModel;
use App\Models\UserPoint;
use App\Services\MaddraxiversumAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('belohnungen page loads for authenticated member', function (): void {
    $this->actingMember();
    $this->get('/belohnungen')->assertOk()->assertSee('Belohnungen');
});

test('belohnungen redirects unauthenticated users', function (): void {
    $this->get('/belohnungen')->assertRedirect('/login');
});

test('belohnungen shows help text', function (): void {
    $this->actingMember();
    $this->get('/belohnungen')->assertOk()->assertSee('So funktioniert das Belohnungssystem');
});

test('belohnungen shows available baxx', function (): void {
    $user = $this->actingMemberWithPoints(15);
    $this->get('/belohnungen')->assertOk()->assertSee('15 Baxx');
});

test('belohnungen shows rewards grouped by category', function (): void {
    $this->actingMember();
    // Seeded rewards should be present (from config/rewards.php via RewardSeeder)
    $this->get('/belohnungen')->assertOk()->assertSee('Statistiken');
});

test('bildersuche category obeys the same visibility as its reward', function (bool $enabled, Role $role, bool $verified, bool $active, bool $visible): void {
    config(['bildersuche.enabled' => $enabled]);
    $user = $this->createUserWithRole($role);
    $user->forceFill(['email_verified_at' => $verified ? now() : null])->save();
    $this->actingAs($user);
    $reward = Reward::where('slug', 'bildersuche')->firstOrFail();
    $reward->update(['is_active' => $active]);
    $component = Livewire::test(BelohnungenIndex::class);
    expect(in_array('Bildersuche', $component->get('categories'), true))->toBe($visible);
    $rewardIds = $component->get('matches')->pluck('id')->all();
    expect(in_array($reward->id, $rewardIds, true))->toBe($visible);
    if ($visible) {
        $component->assertSee('value="Bildersuche"', false)->assertSee('Maddrax-Bildersuche');
    } else {
        $component->assertDontSee('value="Bildersuche"', false)->assertDontSee('Maddrax-Bildersuche');
    }
})->with([[false, Role::Mitglied, true, true, false], [true, Role::Mitglied, true, true, true], [true, Role::Anwaerter, true, true, false], [true, Role::Mitglied, false, true, true], [true, Role::Mitglied, true, false, false]]);

test('category remains available when it contains another visible reward', function (): void {
    config(['bildersuche.enabled' => false]);
    $this->actingMember();
    Reward::factory()->create(['category' => 'Bildersuche', 'title' => 'Weiteres sichtbares Angebot']);
    $component = Livewire::test(BelohnungenIndex::class)->set('categoryFilter', 'Bildersuche')->assertSee('Weiteres sichtbares Angebot')->assertDontSee('Maddrax-Bildersuche');
    expect($component->get('categories'))->toContain('Bildersuche');
});

test('category selection does not remove other visible categories', function (): void {
    config(['bildersuche.enabled' => true]);
    $this->actingMember();
    Reward::factory()->create(['category' => 'Andere Kategorie', 'title' => 'Weiteres Angebot']);
    $component = Livewire::test(BelohnungenIndex::class)->set('categoryFilter', 'Andere Kategorie')->assertSee('Weiteres Angebot')->assertDontSee('Maddrax-Bildersuche');
    expect($component->get('categories'))->toContain('Bildersuche')
        ->and($component->get('categories'))->toContain('Andere Kategorie');
    $component->set('categoryFilter', 'Bildersuche')->assertSee('Maddrax-Bildersuche')->assertDontSee('Weiteres Angebot');
});

test('purchase reward deducts baxx', function (): void {
    $user = $this->actingMemberWithPoints(10);
    $reward = Reward::factory()->create(['cost_baxx' => 5, 'slug' => 'test-purchase']);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $reward->id, $reward->cost_baxx);
    $this->assertDatabaseHas('reward_purchases', ['user_id' => $user->id, 'reward_id' => $reward->id, 'cost_baxx' => 5]);
});

test('belohnungen uses members team wallet when current team differs', function (): void {
    $user = $this->actingMemberWithPoints(15);
    $otherTeam = Team::factory()->create(['personal_team' => false, 'name' => 'Nebenverein']);
    $otherTeam->users()->attach($user, ['role' => Role::Mitglied->value]);
    UserPoint::create(['user_id' => $user->id, 'team_id' => $otherTeam->id, 'todo_id' => null, 'points' => 40]);
    $user->forceFill(['current_team_id' => $otherTeam->id])->save();
    $reward = Reward::factory()->create(['cost_baxx' => 10, 'slug' => 'members-wallet-livewire']);
    Livewire::actingAs($user->fresh())->test(BelohnungenIndex::class)->set('showHistory', true)->assertSeeInOrder(['Verdient', '15 Baxx'])->assertSeeText('15 Baxx verfügbar')->call('purchase', $reward->id, $reward->cost_baxx)->assertSeeText('5 Baxx verfügbar');
    $this->assertDatabaseHas('reward_purchases', ['user_id' => $user->id, 'reward_id' => $reward->id, 'cost_baxx' => 10]);
});

test('belohnungen shows wallet warning for ambiguous legacy purchase', function (): void {
    $user = $this->actingMemberWithPoints(15);
    $reward = Reward::factory()->create(['cost_baxx' => 10, 'slug' => 'legacy-baxx-warning']);
    RewardPurchase::factory()->create(['user_id' => $user->id, 'reward_id' => $reward->id, 'wallet_team_id' => null, 'cost_baxx' => 5]);
    $this->get('/belohnungen')->assertOk()->assertSee('Guthaben wird geprüft')->assertSee('ältere Käufe ohne eindeutige Wallet-Zuordnung');
});

test('purchase with insufficient baxx fails', function (): void {
    $this->actingMemberWithPoints(2);
    $reward = Reward::factory()->create(['cost_baxx' => 10, 'slug' => 'expensive']);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $reward->id, $reward->cost_baxx);
    $this->assertDatabaseMissing('reward_purchases', ['reward_id' => $reward->id]);
});

test('purchase already owned reward fails', function (): void {
    $user = $this->actingMemberWithPoints(20);
    $reward = Reward::factory()->create(['cost_baxx' => 5, 'slug' => 'owned']);
    $membersTeam = Team::membersTeam();
    expect($membersTeam)->not->toBeNull();
    RewardPurchase::factory()->create(['user_id' => $user->id, 'reward_id' => $reward->id, 'wallet_team_id' => $membersTeam->id, 'cost_baxx' => 5]);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $reward->id, $reward->cost_baxx);
    // Should still only have 1 purchase
    expect(RewardPurchase::where('user_id', $user->id)->where('reward_id', $reward->id)->active()->count())->toEqual(1);
});

test('purchase inactive reward fails', function (): void {
    $this->actingMemberWithPoints(20);
    $reward = Reward::factory()->inactive()->create(['cost_baxx' => 5, 'slug' => 'inactive']);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $reward->id, $reward->cost_baxx);
    $this->assertDatabaseMissing('reward_purchases', ['reward_id' => $reward->id]);
});

test('purchased rewards shown as unlocked', function (): void {
    $user = $this->actingMemberWithPoints(10);
    $reward = Reward::factory()->create(['cost_baxx' => 5, 'slug' => 'unlocked-test', 'category' => 'Lesen', 'title' => 'Freigeschaltetes Feature']);
    $membersTeam = Team::membersTeam();
    expect($membersTeam)->not->toBeNull();
    RewardPurchase::factory()->create(['user_id' => $user->id, 'reward_id' => $reward->id, 'wallet_team_id' => $membersTeam->id, 'cost_baxx' => 5]);
    $this->get('/belohnungen')->assertOk()->assertSee('Freigeschaltetes Feature')->assertSee('Freigeschaltet');
});

test('legacy kompendium purchase marks current reward as unlocked', function (): void {
    $user = $this->actingMemberWithPoints(120);
    $membersTeam = Team::membersTeam();
    expect($membersTeam)->not->toBeNull();
    Reward::updateOrCreate(['slug' => 'kompendium'], ['title' => 'Maddrax-Kompendium', 'description' => 'Aktueller Zugang zum Maddrax-Kompendium.', 'category' => 'Kompendium', 'cost_baxx' => 100, 'is_active' => true, 'sort_order' => 0]);
    $legacyReward = Reward::updateOrCreate(['slug' => 'kompendium-suche'], ['title' => 'Kompendium-Suche', 'description' => 'Legacy-Zugang zur Kompendium-Suche.', 'category' => 'Kompendium', 'cost_baxx' => 100, 'is_active' => false, 'sort_order' => 1]);
    RewardPurchase::create(['user_id' => $user->id, 'reward_id' => $legacyReward->id, 'wallet_team_id' => $membersTeam->id, 'cost_baxx' => 100, 'purchased_at' => now()]);
    Livewire::actingAs($user)->test(BelohnungenIndex::class)->set('filter', 'freigeschaltet')->assertSee('Maddrax-Kompendium')->assertSee('Freigeschaltet');
});

test('belohnungen shows prominent review special offer', function (): void {
    $this->actingMember();
    ReviewBaxxSpecialOffer::create(['points' => 2, 'every_count' => 1, 'ends_at' => now()->addDay(), 'is_active' => true]);
    $this->get('/belohnungen?konto=1')->assertOk()->assertSee('Sonderaktion')->assertSee('2 Baxx pro Rezension');
});

test('wallet history stays empty when the members team is unavailable', function (): void {
    $this->actingMemberWithPoints(15);
    Team::membersTeam()->update(['name' => 'Ehemaliges Mitgliederteam']);

    Livewire::test(BelohnungenIndex::class)
        ->set('showHistory', true)
        ->assertSee('Das Mitglieder-Team ist derzeit nicht verfügbar.')
        ->assertSee('Noch keine Buchungen.')
        ->assertDontSee('+15');
});

test('reward filters track purchases within the selected category', function (): void {
    $this->actingMemberWithPoints(15);
    $first = Reward::factory()->create(['category' => 'Lesen', 'title' => 'Lesearchiv', 'cost_baxx' => 10]);
    Reward::factory()->create(['category' => 'Lesen', 'title' => 'Leseliste', 'cost_baxx' => 5]);
    Reward::factory()->create(['category' => 'Medien', 'title' => 'Medienübersicht']);

    Livewire::test(BelohnungenIndex::class)
        ->set('categoryFilter', 'Lesen')
        ->set('filter', 'nicht_freigeschaltet')
        ->assertSee('Lesearchiv')->assertSee('Leseliste')->assertDontSee('Medienübersicht')
        ->call('purchase', $first->id, 10)
        ->assertDontSee('Lesearchiv')->assertSee('Leseliste')
        ->set('filter', 'freigeschaltet')
        ->assertSee('Lesearchiv')->assertDontSee('Leseliste')
        ->set('filter', 'alle')
        ->assertSee('Lesearchiv')->assertSee('Leseliste')->assertDontSee('Medienübersicht');
});

test('unconfirmed map purchases leave the wallet and navigation unchanged', function (): void {
    $user = $this->actingMemberWithPoints(150);
    $map = Reward::where('slug', MaddraxiversumAccess::BASE)->sole();

    Livewire::test(BelohnungenIndex::class)
        ->set('showHistory', true)
        ->call('purchase', $map->id)
        ->assertDispatched('toast', type: 'error', title: 'Fehler', description: 'Bitte bestätige zuerst den angezeigten Preis.')
        ->assertNotDispatched('refresh-navigation-menu')
        ->assertSeeText('150 Baxx verfügbar')->assertSee('+150');

    $this->assertDatabaseMissing('reward_purchases', ['user_id' => $user->id, 'reward_id' => $map->id]);
});

test('the wallet shows its own credits, purchases and refunds and refreshes the header after a purchase', function (): void {
    $user = $this->actingMemberWithPoints(15);
    $reward = Reward::factory()->create(['title' => 'Kartenarchiv', 'cost_baxx' => 10]);
    $component = Livewire::test(BelohnungenIndex::class)
        ->set('showHistory', true)->assertSee('+15')
        ->call('purchase', $reward->id, 10)
        ->assertDispatched('baxx-updated', balance: 5)
        ->assertDispatched('refresh-navigation-menu')
        ->assertSee('-10')->assertSeeText('5 Baxx verfügbar');

    $user->rewardPurchases()->where('reward_id', $reward->id)->update(['refunded_at' => now()]);
    $component->call('$refresh')->assertSee('Erstattung · Kartenarchiv')->assertSee('+10')->assertSeeText('15 Baxx verfügbar');
});

test('the wallet names bought baxx separately', function (): void {
    $user = $this->actingMemberWithPoints(3);
    $component = Livewire::test(BelohnungenIndex::class)->set('showHistory', true)->assertDontSee('Gekauft');
    BaxxPurchase::factory()->confirmed()->for($user)->create();

    $component->call('$refresh')
        ->assertSeeText('8 Baxx verfügbar')->assertSeeInOrder(['Verdient', '3 Baxx', 'Gekauft', '5 Baxx', 'Ausgegeben', '0 Baxx']);
});

test('the wallet history lists credited and refunded purchases', function (): void {
    $user = $this->actingMember();
    BaxxPurchase::factory()->reported()->for($user)->create(['baxx' => 99]);
    $purchase = BaxxPurchase::factory()->confirmed()->for($user)->create();
    $component = Livewire::test(BelohnungenIndex::class)
        ->set('showHistory', true)
        ->assertSee("Baxx-Kauf {$purchase->number}")->assertSee('+5')
        ->assertDontSee('+99')->assertDontSee('Erstattung');

    $purchase->update(['status' => BaxxPurchaseStatus::Refunded, 'closed_at' => now()]);
    $component->call('$refresh')
        ->assertSee("Erstattung · Baxx-Kauf {$purchase->number}")->assertSee('-5')->assertSee('+5');
});

test('the wallet links to the shop only while it is active', function (): void {
    $this->actingMember();
    $this->get('/belohnungen?konto=1')->assertOk()->assertDontSee('/baxx-kaufen');

    BaxxShopSetting::setPageActive(true);
    $this->get('/belohnungen?konto=1')->assertOk()->assertSeeHtml('href="'.route('baxx-kaufen').'"');
});

test('categories count their rewards in German', function (): void {
    $this->actingMember();
    Reward::factory()->create(['category' => 'Einzeln']);
    Reward::factory()->count(2)->create(['category' => 'Doppelt']);
    Livewire::test(BelohnungenIndex::class)->set('categoryFilter', 'Einzeln')
        ->assertSeeText('1 Belohnung')->assertDontSeeText('1 Belohnungen')->assertDontSeeText('Features')
        ->set('categoryFilter', 'Doppelt')->assertSeeText('2 Belohnungen');
});

test('the catalogue groups maps and statistics but a targeted search reveals individual offers', function (): void {
    $this->actingMemberWithPoints(125);

    $component = Livewire::test(BelohnungenIndex::class)
        ->assertSee('Karte der Erde')->assertSee('Statistiken')
        ->assertDontSee('Suizza')->assertDontSee('Top Teamplayer');

    expect($component->get('catalogue')->pluck('group')->filter()->values()->all())->toBe(['maddraxiversum', 'statistiken']);

    $component->set('search', 'suIZZa')
        ->assertSee('Suizza')->assertSee('Zuerst „Karte der Erde“ freischalten')
        ->assertDontSee('Doyzland')
        ->set('search', 'Statistiken')->assertDontSee('Top Teamplayer')
        ->set('area', 'statistiken')->assertSee('Top Teamplayer')
        ->set('area', 'maddraxiversum')->set('search', 'Weltkarte')
        ->assertSee('Suizza')->assertSee('Reiserouten')->assertSee('Ortssuche');
});

test('search combines descriptions, status and categories and can reset an empty result', function (): void {
    $this->actingMemberWithPoints(10);
    Reward::factory()->create(['title' => 'Handbuch', 'description' => 'Alles über Züri', 'category' => 'Lesen', 'cost_baxx' => 10]);
    Reward::factory()->create(['title' => 'Bilderband', 'description' => 'Fotos von Züri', 'category' => 'Bilder', 'cost_baxx' => 5]);
    Reward::factory()->create(['title' => 'Luxusausgabe', 'description' => 'Züri in Farbe', 'category' => 'Lesen', 'cost_baxx' => 11]);

    Livewire::test(BelohnungenIndex::class)
        ->set('categoryFilter', 'Lesen')->set('filter', 'einloesbar')->set('search', ' zuri ')
        ->assertSee('Handbuch')->assertDontSee('Bilderband')->assertDontSee('Luxusausgabe')
        ->set('filter', 'freigeschaltet')->assertSee('Keine passenden Belohnungen')
        ->call('resetFilters')->assertSet('search', '')->assertSet('filter', 'alle')->assertSet('categoryFilter', 'alle')
        ->assertSee('Handbuch')->assertSee('Bilderband')->assertSee('Luxusausgabe');
});

test('redeemable rewards respect prerequisites, availability, ownership and the remaining budget', function (): void {
    $this->actingMemberWithPoints(120);
    $base = Reward::where('slug', MaddraxiversumAccess::BASE)->sole();
    $country = Reward::where('slug', 'maddraxiversum-suizza')->sole();
    $future = Reward::where('slug', 'maddraxiversum-doyzland')->sole();
    $future->update(['is_active' => false, 'cost_baxx' => 1]);
    $expensive = Reward::factory()->create(['category' => 'Lesen', 'cost_baxx' => 21]);

    $component = Livewire::test(BelohnungenIndex::class)->set('filter', 'einloesbar');
    expect($component->get('matches')->keys()->all())->toContain($base->id, $expensive->id)->not->toContain($country->id);

    $component->call('reviewPurchase', $base->id, 100)->call('purchase', $base->id, 100);
    expect($component->get('matches')->keys()->all())->toContain($country->id)->not->toContain($base->id, $future->id, $expensive->id);
});

test('a wallet needing review never offers an immediate purchase', function (): void {
    $user = $this->actingMemberWithPoints(125);
    $legacy = Reward::factory()->create();
    RewardPurchase::factory()->create(['user_id' => $user->id, 'reward_id' => $legacy->id, 'wallet_team_id' => null]);

    Livewire::test(BelohnungenIndex::class)->set('filter', 'einloesbar')
        ->assertSee('Guthaben wird geprüft')->assertSee('Keine passenden Belohnungen');
});

test('the purchase preview requires the current price before spending baxx and opens the unlocked feature', function (): void {
    $user = $this->actingMemberWithPoints(15);
    $reward = Reward::where('slug', 'kompendium')->sole();
    $reward->update(['cost_baxx' => 5, 'is_active' => true]);

    $component = Livewire::test(BelohnungenIndex::class)
        ->call('reviewPurchase', $reward->id, 5)
        ->assertDispatched('review-reward')->assertSeeText('Danach verfügbar10 Baxx')
        ->assertSee('Jetzt freischalten')->assertSet('paid', null)
        ->call('purchase', $reward->id)->assertSee('Bitte bestätige zuerst den angezeigten Preis.')
        ->assertNotDispatched('refresh-navigation-menu');

    $reward->update(['cost_baxx' => 7]);
    $component->call('purchase', $reward->id, 5)
        ->assertSee('Der Preis hat sich auf 7 Baxx geändert')->assertSeeText('Danach verfügbar8 Baxx')
        ->assertNotDispatched('refresh-navigation-menu')->assertNotDispatched('reward-unlocked');
    $this->assertDatabaseMissing('reward_purchases', ['user_id' => $user->id, 'reward_id' => $reward->id]);

    $component->call('purchase', $reward->id, 7)
        ->assertDispatched('reward-unlocked')->assertDispatched('baxx-updated', balance: 8)
        ->assertDispatched('refresh-navigation-menu')->assertSet('paid', 7)
        ->assertSee('Weiterstöbern')->assertSee('Inhalt öffnen')->assertSee(route('kompendium.index'));
    $this->assertDatabaseHas('reward_purchases', ['user_id' => $user->id, 'reward_id' => $reward->id, 'cost_baxx' => 7]);
});

test('a reward withdrawn during confirmation cannot be bought', function (): void {
    $user = $this->actingMemberWithPoints(10);
    $reward = Reward::factory()->create(['cost_baxx' => 5, 'category' => 'Lesen']);
    $component = Livewire::test(BelohnungenIndex::class)->call('reviewPurchase', $reward->id, 5);
    $reward->update(['is_active' => false]);
    $component->call('purchase', $reward->id, 5)
        ->assertSee('Diese Belohnung ist derzeit nicht verfügbar.')->assertDontSee('Jetzt freischalten')
        ->assertNotDispatched('refresh-navigation-menu')->assertSeeText('10 Baxx verfügbar');
    $this->assertDatabaseMissing('reward_purchases', ['user_id' => $user->id, 'reward_id' => $reward->id]);
});

test('purchased downloads, stories and 3D models link to the associated content', function (): void {
    $user = $this->actingMemberWithPoints(25);
    $download = Download::factory()->create();
    $file = Reward::factory()->create(['category' => 'Downloads', 'download_id' => $download->id]);
    $story = Reward::factory()->create(['category' => 'Fanfiction']);
    $model = Reward::factory()->create(['category' => '3D-Modelle']);
    $fiction = Fanfiction::factory()->published()->create(['team_id' => Team::membersTeam()->id, 'reward_id' => $story->id]);
    $object = ThreeDModel::factory()->create(['reward_id' => $model->id]);

    foreach ([$file, $story, $model] as $reward) {
        RewardPurchase::factory()->create(['user_id' => $user->id, 'reward_id' => $reward->id, 'wallet_team_id' => Team::membersTeam()->id, 'cost_baxx' => 5]);
    }

    Livewire::test(BelohnungenIndex::class)->set('filter', 'freigeschaltet')
        ->assertSee(route('downloads.download', $download))->assertSee('Herunterladen')
        ->assertSee(route('fanfiction.show', $fiction))->assertSee(route('3d-modelle.show', $object));
});

test('authors can open their own published story without spending baxx and drafts remain hidden', function (): void {
    $user = $this->actingMemberWithPoints(10);
    $story = Reward::factory()->create(['category' => 'Fanfiction', 'cost_baxx' => 5]);
    $draft = Reward::factory()->create(['category' => 'Fanfiction', 'cost_baxx' => 5]);
    $author = ['user_id' => $user->id, 'team_id' => Team::membersTeam()->id];
    $fiction = Fanfiction::factory()->published()->create(['reward_id' => $story->id] + $author);
    Fanfiction::factory()->draft()->create(['reward_id' => $draft->id] + $author);

    Livewire::test(BelohnungenIndex::class)->set('categoryFilter', 'Fanfiction')
        ->assertSee('Deine Geschichte')->assertSee(route('fanfiction.show', $fiction))->assertDontSee($draft->title)
        ->set('filter', 'einloesbar')->assertSee('Keine passenden Belohnungen');
});
