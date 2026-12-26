<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\KompendiumController;
use App\Livewire\KompendiumSuche;
use App\Services\KompendiumSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(KompendiumSearchLoggingTestFixtures::class);

afterEach(function (): void {
    Mockery::close();
});

test('livewire search records daily counters without query or account data', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $path = 'romane/maddrax/001 - Test.txt';
    $this->createIndexedRoman($user, $path, 'Aruula findet einen Hinweis.');
    $this->mockSearch([$path]);
    Livewire::actingAs($user)->test(KompendiumSuche::class)->set('query', 'Aruula')->call('performSearch')->assertHasNoErrors();
    expect(Schema::hasTable('kompendium_search_logs'))->toBeFalse()
        ->and(Schema::getColumnListing('kompendium_search_counters'))->toBe(['day', 'source', 'outcome', 'total', 'hybrid', 'slow']);
    $this->assertDatabaseHas('kompendium_search_counters', [
        'day' => today()->toDateString(), 'source' => 'search_submit', 'outcome' => 'hits',
        'total' => 1, 'hybrid' => 0, 'slow' => 0,
    ]);
});

test('stale index entries do not inflate counts and unnumbered titles remain searchable', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $path = 'romane/maddrax/Sonderband.txt';
    $this->createIndexedRoman($user, $path, 'Aruula findet einen Hinweis.');
    $this->mockSearch(['romane/maddrax/./Sonderband.txt', 'romane/maddrax/Entfernt.txt', $path], 2);

    $search = Livewire::actingAs($user)->test(KompendiumSuche::class);
    foreach (['Aruula', 'Aruula Hinweis'] as $query) {
        $search->set('query', $query)->call('performSearch')->assertHasNoErrors()
            ->assertCount('results', 1)->assertSet('results.0.romanNr', '???')
            ->assertSet('results.0.title', 'Sonderband');
    }

    $this->assertDatabaseCount('kompendium_search_counters', 1);
    $this->assertDatabaseHas('kompendium_search_counters', ['source' => 'search_submit', 'outcome' => 'hits', 'total' => 2]);
});

test('failed hybrid search counts as a hybrid error', function (): void {
    Storage::fake('private');
    config(['kompendium.search.mode' => 'hybrid', 'kompendium.search.index_variant' => 'hybrid', 'scout.driver' => 'typesense']);
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $this->partialMock(KompendiumSearchService::class, function ($mock) {
        $mock->shouldReceive('searchWithContext')->once()->andThrow(new \RuntimeException('Typesense hybrid search failed.'));
    });
    Livewire::actingAs($user)->test(KompendiumSuche::class)->set('query', 'Aruula')->call('performSearch')->assertSet('error', 'Bei der Suche ist ein Fehler aufgetreten. Bitte versuche es erneut.');
    $this->assertDatabaseHas('kompendium_search_counters', ['outcome' => 'error', 'hybrid' => 1, 'slow' => 0]);
});

test('filter and sort changes are counted but load more is not', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $paths = [];
    foreach (range(1, 6) as $number) {
        $path = sprintf('romane/maddrax/%03d - Maddrax Treffer %d.txt', $number, $number);
        $this->createIndexedRoman($user, $path, 'Aruula findet einen Hinweis.', 'maddrax', $number);
        $paths[] = $path;
    }
    $missionPath = 'romane/missionmars/001 - Mars Treffer.txt';
    $this->createIndexedRoman($user, $missionPath, 'Aruula findet einen Hinweis.', 'missionmars', 1);
    $paths[] = $missionPath;
    $this->mockSearch($paths, 4);
    Livewire::actingAs($user)->test(KompendiumSuche::class)->set('query', 'Aruula')->call('performSearch')->call('loadMore')->set('selectedSerien', ['maddrax'])->set('direction', 'asc');
    expect((int) DB::table('kompendium_search_counters')->sum('total'))->toBe(3)
        ->and((int) DB::table('kompendium_search_counters')->where('source', 'search_submit')->sum('total'))->toBe(1)
        ->and((int) DB::table('kompendium_search_counters')->where('source', 'filter_change')->sum('total'))->toBe(1)
        ->and((int) DB::table('kompendium_search_counters')->where('source', 'sort_change')->sum('total'))->toBe(1);
});

test('negative only query counts as invalid', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    Livewire::actingAs($user)->test(KompendiumSuche::class)->set('query', 'NOT Aruula')->call('performSearch')->assertSet('error', 'Bitte gib mindestens einen positiven Suchbegriff ein.');
    $this->assertDatabaseHas('kompendium_search_counters', ['outcome' => 'invalid', 'total' => 1]);
});

test('livewire rejects query longer than search limit without counting', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    Livewire::actingAs($user)->test(KompendiumSuche::class)->set('query', str_repeat('a', KompendiumSearchService::MAX_QUERY_LENGTH + 1))->call('performSearch')->assertSet('error', 'Bitte gib maximal '.KompendiumSearchService::MAX_QUERY_LENGTH.' Zeichen ein.')->assertSet('results', []);
    expect((int) DB::table('kompendium_search_counters')->sum('total'))->toBe(0);
});

test('admin and member searches count towards the same total', function (): void {
    Storage::fake('private');
    $admin = $this->actingAdmin();
    $this->purchaseKompendiumForUser($admin);
    $path = 'romane/maddrax/001 - Admin Test.txt';
    $this->createIndexedRoman($admin, $path, 'Admin findet Aruula.');
    $this->mockSearch([$path], 2);
    Livewire::actingAs($admin)->test(KompendiumSuche::class)->set('query', 'Aruula')->call('performSearch');
    $member = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($member);
    Livewire::actingAs($member)->test(KompendiumSuche::class)->set('query', 'Admin')->call('performSearch');
    $this->assertDatabaseCount('kompendium_search_counters', 1);
    $this->assertDatabaseHas('kompendium_search_counters', ['source' => 'search_submit', 'total' => 2]);
});

test('api search counts only first page', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $paths = [];
    foreach (range(1, 7) as $number) {
        $path = sprintf('romane/maddrax/%03d - Api Treffer %d.txt', $number, $number);
        $this->createIndexedRoman($user, $path, 'ApiSuchwort kommt hier vor.', 'maddrax', $number);
        $paths[] = $path;
    }
    $this->mockSearch($paths, 2);
    $this->getJson('/kompendium/suche?q=ApiSuchwort&page=1')->assertOk();
    $this->getJson('/kompendium/suche?q=ApiSuchwort&page=2')->assertOk();
    $this->assertDatabaseCount('kompendium_search_counters', 1);
    $this->assertDatabaseHas('kompendium_search_counters', ['source' => 'api_search', 'total' => 1]);
});

test('api search rejects query longer than search limit without counting', function (): void {
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $this->getJson('/kompendium/suche?q='.str_repeat('a', KompendiumSearchService::MAX_QUERY_LENGTH + 1))->assertStatus(422)->assertJsonValidationErrors(['q']);
    expect((int) DB::table('kompendium_search_counters')->sum('total'))->toBe(0);
});

test('search without kompendium access does not change counters', function (): void {
    $this->actingMember(Role::Mitglied);
    $this->getJson('/kompendium/suche?q=Aruula')->assertStatus(403);
    expect((int) DB::table('kompendium_search_counters')->sum('total'))->toBe(0);
});

test('the search controller also denies unauthenticated requests before counting', function (): void {
    $response = app(KompendiumController::class)->search(Request::create('/kompendium/suche', 'GET', ['q' => 'Aruula']));
    expect($response->getStatusCode())->toBe(403);
    $this->assertDatabaseCount('kompendium_search_counters', 0);
});

test('listing a newly indexed series preserves its unknown label without counting a search', function (): void {
    Storage::fake('private');
    $user = $this->actingMemberWithPoints(150);
    $this->purchaseKompendiumForUser($user);
    $this->createIndexedRoman($user, 'romane/sonderreihe/001 - Titel.txt', 'Probe', 'sonderreihe');

    $this->getJson('/kompendium/serien')->assertOk()->assertJsonPath('sonderreihe', 'sonderreihe');
    $this->assertDatabaseCount('kompendium_search_counters', 0);
});
