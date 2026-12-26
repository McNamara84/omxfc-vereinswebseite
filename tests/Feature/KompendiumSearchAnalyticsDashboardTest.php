<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\KompendiumSearchAnalyticsDashboard;
use App\Services\KompendiumSearchAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('admin can access search statistics dashboard', function (): void {
    $admin = $this->actingAdmin();
    $this->actingAs($admin)->get(route('kompendium.admin.search-statistics'))->assertOk()->assertSeeLivewire(KompendiumSearchAnalyticsDashboard::class);
});

test('non admin cannot access search statistics dashboard', function (): void {
    $member = $this->actingMember(Role::Mitglied);
    $this->actingAs($member)->get(route('kompendium.admin.search-statistics'))->assertStatus(403);
});

test('guest is redirected from search statistics dashboard', function (): void {
    $this->get(route('kompendium.admin.search-statistics'))->assertRedirect(route('login'));
});

test('statistics show only daily counts and filter by date source and outcome', function (): void {
    $admin = $this->actingAdmin();
    $this->travelTo(now()->setDate(2026, 12, 20)->setTime(20, 0));
    $analytics = app(KompendiumSearchAnalyticsService::class);
    $analytics->record('search_submit', 3, searchMode: 'hybrid', durationMs: 1000);
    $analytics->record('search_submit', 2, durationMs: 999);
    $analytics->record('search_submit', 1, searchMode: 'hybrid', durationMs: 1023);
    $this->travel(1)->day();
    $analytics->record('api_search', 0);
    $analytics->record('filter_change', 0, 'error');
    $analytics->record('sort_change', 0, 'no_positive_operands');

    $report = $analytics->report('2026-12-20', '2026-12-21', '', '');
    expect($report['total'])->toBe(6)
        ->and($report['hybrid'])->toBe(2)
        ->and($report['slow'])->toBe(2)
        ->and($report['outcomes']->get('empty'))->toBe(1)
        ->and($report['days']->all())->toBe(['2026-12-20' => 3, '2026-12-21' => 3])
        ->and($report)->not->toHaveKeys(['unique_users', 'top_query']);

    Livewire::actingAs($admin)->test(KompendiumSearchAnalyticsDashboard::class)
        ->assertDontSeeHtml('search-statistics-user')
        ->assertDontSeeHtml('search-statistics-term')
        ->assertDontSee('Nutzerstatistik')
        ->assertViewHas('report', fn ($report) => $report['total'] === 6)
        ->set('from', '2026-12-21')->assertViewHas('report', fn ($report) => $report['total'] === 3)
        ->set('source', 'api_search')->assertViewHas('report', fn ($report) => $report['total'] === 1)
        ->set('outcome', 'hits')->assertSee('Keine Suchanfragen für diese Auswahl.')
        ->call('resetFilters')->set('to', '2026-12-20')->assertViewHas('report', fn ($report) => $report['total'] === 3);
});

test('dashboard can reset all counters irrespective of the selected filters', function (): void {
    $admin = $this->actingAdmin();
    $analytics = app(KompendiumSearchAnalyticsService::class);
    $analytics->record('search_submit', 3);
    $analytics->record('api_search', 0);
    Livewire::actingAs($admin)->test(KompendiumSearchAnalyticsDashboard::class)
        ->assertDontSee('Export')->set('source', 'api_search')->call('resetCounters')
        ->assertSee('Die Suchstatistik wurde zurückgesetzt.')->assertSee('Keine Suchanfragen für diese Auswahl.');
    $this->assertDatabaseCount('kompendium_search_counters', 0);
});

test('migration verifies the counts and drops search texts roles and account data', function (): void {
    $migration = require database_path('migrations/2026_12_26_120100_aggregate_kompendium_search_statistics.php');
    $migration->down();
    foreach ([$this->actingAdmin(), $this->createUserWithRole(Role::Mitglied), null] as $i => $user) {
        DB::table('kompendium_search_logs')->insert([
            'user_id' => $user?->id, 'query' => 'Private Eingabe', 'normalized_query' => 'private eingabe',
            'parsed_query' => json_encode(['terms' => ['geheim']]), 'selected_serien' => '["geheim"]',
            'created_at' => $user ? '2026-12-20 23:52:29' : null,
            'source' => $user ? 'search_submit' : 'geheime-quelle', 'is_admin_search' => $i === 0,
            'search_mode' => $i === 1 ? 'hybrid' : 'lexical', 'duration_ms' => $i === 0 ? 1234 : null,
            'results_count' => $user ? 3 : 0,
        ]);
    }

    $migration->up();
    expect(Schema::hasTable('kompendium_search_logs'))->toBeFalse()
        ->and(DB::table('kompendium_search_counters')->get()->toJson())->not->toContain('geheim', 'eingabe', '23:52', '1234');
    $this->assertDatabaseCount('kompendium_search_counters', 2);
    $this->assertDatabaseHas('kompendium_search_counters', [
        'day' => '2026-12-20', 'source' => 'search_submit', 'outcome' => 'hits', 'total' => 2, 'slow' => 1, 'hybrid' => 1,
    ]);
    $this->assertDatabaseHas('kompendium_search_counters', ['day' => '', 'source' => 'other', 'outcome' => 'empty', 'total' => 1]);
    expect(fn () => $migration->down())->toThrow(\RuntimeException::class, 'Einzelne Suchvorgänge');
});

test('a failed import keeps the search logs and retrying does not duplicate counters', function (): void {
    $migration = require database_path('migrations/2026_12_26_120100_aggregate_kompendium_search_statistics.php');
    (require database_path('migrations/2026_06_07_130000_create_kompendium_search_logs_table.php'))->up();
    (require database_path('migrations/2026_09_19_060000_add_search_telemetry_to_kompendium_search_logs_table.php'))->up();
    DB::table('kompendium_search_logs')->insert(['query' => 'Test', 'normalized_query' => 'test']);
    app(KompendiumSearchAnalyticsService::class)->record('api_search', 1);
    expect(fn () => $migration->up())->toThrow(\RuntimeException::class, 'Unvollständige Übernahme');
    $this->assertDatabaseCount('kompendium_search_logs', 1);
    DB::table('kompendium_search_counters')->where('source', 'api_search')->delete();
    $migration->up();
    $this->assertDatabaseHas('kompendium_search_counters', ['source' => 'search_submit', 'total' => 1]);
    expect(Schema::hasTable('kompendium_search_logs'))->toBeFalse();
});
