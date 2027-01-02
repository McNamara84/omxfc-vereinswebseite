<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\BelohnungenIndex;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Support\Navigation\NavigationBuilder;
use App\Support\Navigation\NavigationSearch;
use Database\Seeders\RewardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

function grundzugang(): Reward
{
    $reward = Reward::firstOrCreate(['slug' => 'maddraxiversum'], ['title' => 'Karte der Erde', 'description' => 'Karte', 'category' => 'Maddraxiversum']);
    $reward->update(['cost_baxx' => 100, 'is_active' => true]);

    return $reward;
}

test('the overview links the earth and announces the other maps', function (): void {
    grundzugang();
    $page = $this->actingAs($this->createUserWithRole(Role::Mitglied))->get('/karten')->assertOk()
        ->assertSee('<title>Karten – Offizieller MADDRAX Fanclub e. V.</title>', false);
    $maps = new Crawler($page->getContent())->filter('[data-testid="karten"] > li');

    expect($maps->each(fn (Crawler $map): string => $map->filter('h2')->text()))->toBe([
        'Die Erde im Jahr 2557', 'Der Mond im Jahr 2557', 'Der Mars im Jahr 2557', 'Novis im Jahr 2557',
    ])
        ->and($maps->filter('a')->each(fn (Crawler $link): ?string => $link->attr('href')))->toBe([route('karten.erde.index')])
        ->and($maps->each(fn (Crawler $map): bool => str_contains($map->text(), 'Folgt')))->toBe([false, true, true, true])
        ->and($maps->first()->text())->toContain('Grundzugang für 100 Baxx')->not->toContain('Freigeschaltet');
});

test('the overview shows who can already open the earth', function (): void {
    $reward = grundzugang();
    $member = $this->createUserWithRole(Role::Mitglied);
    RewardPurchase::factory()->create(['user_id' => $member->id, 'reward_id' => $reward->id, 'wallet_team_id' => Team::membersTeam()->id]);

    foreach ([$member, $this->createUserWithRole(Role::Ehrenmitglied)] as $user) {
        $this->actingAs($user)->get(route('karten.index'))->assertOk()
            ->assertSeeText('Freigeschaltet')->assertDontSeeText('Grundzugang für');
    }
});

test('a withdrawn offer leaves the overview without a price', function (): void {
    grundzugang()->update(['is_active' => false]);
    $this->actingAs($this->createUserWithRole(Role::Mitglied))->get('/karten')->assertOk()
        ->assertSeeText('Die Erde im Jahr 2557')->assertSeeText('Zurzeit nicht erhältlich')->assertDontSeeText('Grundzugang für');
});

test('guests and applicants cannot open the overview', function (): void {
    $this->get('/karten')->assertRedirect(route('login'));
    $this->actingAs($this->createUserWithRole(Role::Anwaerter))->get('/karten')->assertRedirect();
});

test('the menu opens the overview and still answers to the former names', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $entry = collect(app(NavigationBuilder::class)->build($member)['sections'])->pluck('items')->collapse()->firstWhere('title', 'Karten');
    expect($entry['href'])->toBe(url('/karten'));

    foreach (['Karten', 'MAPDRAX', 'Maddraxiversum', 'Weltkarte'] as $query) {
        $results = app(NavigationSearch::class)->search($member, $query, 'member');
        expect(array_column($results, 'link', 'name'))->toHaveKey('Karten', url('/karten'));
    }
});

test('the earth map belongs to the menu entry and carries its own title', function (): void {
    $this->actingAs($this->createUserWithRole(Role::Ehrenmitglied))->get('/karten/erde')->assertOk()
        ->assertSee('<title>Die Erde im Jahr 2557 – Offizieller MADDRAX Fanclub e. V.</title>', false)
        ->assertSee('<h1 class="sr-only">Die Erde im Jahr 2557</h1>', false);
});

test('former addresses keep their path, parameters and method', function (): void {
    $this->actingAs($this->createUserWithRole(Role::Mitglied));
    foreach ([
        '/maddraxiversum' => '/karten/erde',
        '/maddraxiversum?lat=50.94&lng=6.96&zoom=15&fog=0' => '/karten/erde?lat=50.94&lng=6.96&zoom=15&fog=0',
        '/maddraxiversum?review=eyJ%2Bab%2Fc%3D%3D' => '/karten/erde?review=eyJ%2Bab%2Fc%3D%3D',
        '/maddraxiversum/karte/ittalya/3/4/2?review=a%2Bb' => '/karten/erde/karte/ittalya/3/4/2?review=a%2Bb',
    ] as $old => $new) {
        $this->get($old)->assertStatus(308)->assertRedirect(url($new));
    }
    $this->post('/maddraxiversum/ortssuche/freischalten')->assertStatus(308)
        ->assertRedirect(url('/karten/erde/ortssuche/freischalten'));
});

test('members keep their unlocked map when its reward is renamed', function (): void {
    $reward = grundzugang();
    $reward->update(['title' => 'Maddraxiversum']);
    $country = Reward::where('slug', 'maddraxiversum-poolen')->sole();
    $country->update(['description' => 'Schaltet Poolen frei. Erfordert den Grundzugang zum Maddraxiversum.']);
    $member = $this->createUserWithRole(Role::Mitglied);
    $purchase = RewardPurchase::factory()->create(['user_id' => $member->id, 'reward_id' => $reward->id, 'wallet_team_id' => Team::membersTeam()->id]);

    $migration = require database_path('migrations/2027_01_02_120000_rename_maddraxiversum_reward.php');
    $migration->up();

    expect($reward->refresh())->title->toBe('Karte der Erde')->slug->toBe('maddraxiversum')->cost_baxx->toBe(100)
        ->and($purchase->refresh()->reward_id)->toBe($reward->id)
        ->and($country->refresh()->description)->toBe('Schaltet Poolen frei. Erfordert den Grundzugang zur Karte der Erde.');
    $this->actingAs($member)->get('/karten/erde')->assertOk()->assertViewHas('showMap', true);
    $this->get('/karten')->assertSeeText('Freigeschaltet');
    Livewire::test(BelohnungenIndex::class)->assertSee('Karte der Erde')
        ->set('area', 'maddraxiversum')->assertSee('Grundzugang freigeschaltet')->assertDontSee('Zuerst „Karte der Erde“ freischalten');

    $migration->down();
    expect($reward->refresh()->title)->toBe('Maddraxiversum')
        ->and($country->refresh()->description)->toEndWith('Grundzugang zum Maddraxiversum.');
});

test('seeding never adds a second reward for the earth map', function (): void {
    Reward::where('slug', 'maddraxiversum')->delete();
    $this->seed(RewardSeeder::class);
    $this->seed(RewardSeeder::class);

    expect(Reward::where('title', 'Karte der Erde')->sole())->slug->toBe('maddraxiversum')->category->toBe('Maddraxiversum')
        ->and(Reward::where('slug', 'karte-der-erde')->exists())->toBeFalse();
});

test('the maps describe the year 2557 while the blackout stays in 2556', function (): void {
    $root = resource_path('maps/maddraxiversum');
    $years = collect(File::glob($root.'/*.json'))->flatMap(function (string $file): array {
        $catalog = File::json($file);

        return array_column([...array_values($catalog['sections'] ?? []), ...array_values($catalog['sites'] ?? [])], 'year');
    });
    $events = collect(File::json($root.'/coellen/catalog.json')['events'])->pluck('title', 'year');

    expect($years->all())->toContain('2557')->not->toContain('2556')
        ->and($events->get('2556'))->toBe('Der Blackout');
});
