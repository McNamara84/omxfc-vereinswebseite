<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\VisitStatistics;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Large;
use Tests\Support\PhpunitMetadata;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(AdminPageTestFixtures::class);

test('admin route denied for unauthorized roles', function (): void {
    $member = $this->memberUser();
    $this->actingAs($member)->get('/admin/statistiken')->assertStatus(403);
});

test('admin route allows vorstand and kassenwart', function (): void {
    $vorstand = $this->vorstandUser();
    $kassenwart = $this->kassenwartUser();
    $this->actingAs($vorstand)->get('/admin/statistiken')->assertOk();
    $this->actingAs($kassenwart)->get('/admin/statistiken')->assertOk();
});

test('statistik charts render with accessible wrapper', function (): void {
    $admin = $this->adminUser();
    $response = $this->actingAs($admin)->get('/admin/statistiken');
    $response->assertOk();
    $response->assertSee('data-chart-wrapper', false);
    $response->assertSee('role="img"', false);
    $response->assertSee('aria-labelledby="homepage-visits-heading"', false);
});

test('successful page views increment separate counters without identifiable data', function (): void {
    $this->travelTo(now()->setDate(2026, 12, 21)->setTime(16, 12, 34));
    $member = $this->memberUser();
    Route::middleware('web')->get('/berichte/{id}', fn () => response('OK'));
    Route::middleware('web')->post('/berichte', fn () => response('OK'));

    $this->get('/berichte/privat')->assertOk();
    $this->actingAs($member)->post('/berichte')->assertOk();
    $this->get('/admin/statistiken')->assertForbidden();
    $this->withHeader('Purpose', 'prefetch')->get('/berichte/privat')->assertOk();
    $this->assertDatabaseCount('visit_counters', 0);

    $this->withHeaders(['Purpose' => '', 'User-Agent' => 'Mozilla/5.0 (Android) Chrome/121.0.0.0 PrivateAgent']);
    $this->get('/berichte/privat?token=geheim')->assertOk();
    $this->get('/berichte/123')->assertOk();
    $this->actingAs($this->memberUser())->get('/berichte/456')->assertOk();

    expect(Schema::hasTable('page_visits'))->toBeFalse()
        ->and(Schema::hasTable('member_client_snapshots'))->toBeFalse()
        ->and(Schema::getColumnListing('visit_counters'))->toBe(['metric', 'bucket', 'total']);
    $this->assertDatabaseCount('visit_counters', 6);
    foreach (['section' => '/berichte', 'day' => '2026-12-21', 'weekday_hour' => '1-16',
        'browser' => 'Google Chrome', 'family' => 'Chromium', 'device' => 'Mobilgerät'] as $metric => $bucket) {
        $this->assertDatabaseHas('visit_counters', ['metric' => $metric, 'bucket' => $bucket, 'total' => 3]);
    }

    $this->actingAs($this->adminUser())->get('/admin/statistiken')->assertOk()
        ->assertViewMissing('userVisitData')->assertDontSee('data-user-visit-data')
        ->assertDontSee('userSelect')->assertDontSee('userVisitsChart')
        ->assertDontSee('PrivateAgent')->assertDontSee('/berichte/privat')
        ->assertSeeText('Google Chrome')->assertSeeText('Chromium')->assertSeeText('Mobilgerät')
        ->assertSeeText('/berichte')->assertSee('hourlyVisitsWeekdayChart');
});

test('counts include repeated views while homepage and distinct members stay out of route charts', function (): void {
    $this->travelTo(now()->setDate(2026, 12, 21)->setTime(11, 0));
    $stats = app(VisitStatistics::class);
    $stats->record('/', null);
    $this->travel(1)->day();
    $stats->record('/', null);
    $stats->record('rezensionen/{book}', 'Firefox/123.0');
    $stats->record('rezensionen/{book}/edit', 'Firefox/123.0');
    $this->actingAs($this->adminUser())->get('/admin/statistiken')->assertOk()
        ->assertViewHas('homepageVisits', 2)
        ->assertViewHas('visitData', fn ($rows) => $rows->all() === [['path' => '/rezensionen', 'total' => 2]])
        ->assertViewHas('dailyVisits', fn ($card) => $card['today'] === 3 && $card['yesterday'] === 1
            && $card['trend'] === 2 && $card['series']->count() === 7)
        ->assertViewHas('activityData', fn ($data) => $data[0][11] === 1 && $data[1][11] === 3 && $data['all'][11] === 4)
        ->assertViewHas('activityTimeline', fn ($timeline) => count($timeline) === 168)
        ->assertDontSeeText('Daily Active Users')->assertSeeText('Aufrufe heute');
});

test('migration verifies totals, separates old browser counts and removes identifying records', function (): void {
    $admin = $this->adminUser();
    $member = $this->memberUser();
    $migration = require database_path('migrations/2026_12_26_120000_aggregate_visit_statistics.php');
    $migration->down();
    foreach (['', '/?ref=geheim', '/rezensionen/123/edit', '/rezensionen/456', '/geheimer-wert'] as $index => $path) {
        DB::table('page_visits')->insert([
            'user_id' => $index % 2 ? $member->id : $admin->id,
            'path' => $path,
            'created_at' => $index === 0 ? null : '2026-12-21 17:26:30',
        ]);
    }

    foreach ([$admin, $member] as $user) {
        DB::table('member_client_snapshots')->insert([
            'user_id' => $user->id,
            'user_agent_hash' => 'old-hash',
            'user_agent' => 'Firefox/124.0',
        ]);
    }

    $migration->up();
    expect(Schema::hasTable('page_visits'))->toBeFalse()
        ->and(Schema::hasTable('member_client_snapshots'))->toBeFalse()
        ->and(DB::table('visit_counters')->get()->toJson())->not->toContain('geheim', 'old-hash', '124.0', '17:26');
    foreach (['/' => 2, '/rezensionen' => 2, '/sonstige' => 1] as $bucket => $total) {
        $this->assertDatabaseHas('visit_counters', ['metric' => 'section', 'bucket' => $bucket, 'total' => $total]);
    }
    $this->assertDatabaseHas('visit_counters', ['metric' => 'day', 'bucket' => '2026-12-21', 'total' => 4]);
    $this->assertDatabaseHas('visit_counters', ['metric' => 'weekday_hour', 'bucket' => '1-17', 'total' => 4]);
    $this->assertDatabaseHas('visit_counters', ['metric' => 'legacy_browser', 'bucket' => 'Mozilla Firefox', 'total' => 2]);
    $this->assertDatabaseMissing('visit_counters', ['metric' => 'browser']);
    $this->actingAs($admin)->get('/admin/statistiken')->assertOk()
        ->assertSeeText('Browser und Geräte vor der Umstellung')->assertSeeText('Mozilla Firefox')
        ->assertDontSeeText($member->name);
    expect(fn () => $migration->down())->toThrow(\RuntimeException::class);
});

test('a mismatching total keeps the source records and a retry does not double count them', function (): void {
    $migration = require database_path('migrations/2026_12_26_120000_aggregate_visit_statistics.php');
    (require database_path('migrations/2025_09_25_052816_create_member_client_snapshots_table.php'))->up();
    DB::table('member_client_snapshots')->insert([
        'user_id' => $this->memberUser()->id,
        'user_agent_hash' => 'previous-hash',
        'user_agent' => 'Firefox/124.0',
    ]);
    DB::table('visit_counters')->insert(['metric' => 'legacy_device', 'bucket' => 'stale', 'total' => 1]);

    expect(fn () => $migration->up())->toThrow(\RuntimeException::class, 'Unvollständige Übernahme');
    $this->assertDatabaseCount('member_client_snapshots', 1);
    DB::table('visit_counters')->where('bucket', 'stale')->delete();
    $migration->up();
    expect(Schema::hasTable('member_client_snapshots'))->toBeFalse();
    $this->assertDatabaseHas('visit_counters', ['metric' => 'legacy_browser', 'bucket' => 'Mozilla Firefox', 'total' => 1]);
});

test('the cleanup removes only visit totals of technical routes', function (): void {
    $kept = [
        ['metric' => 'day', 'bucket' => '2026-12-21', 'total' => 90],
        ['metric' => 'legacy_browser', 'bucket' => '/mary', 'total' => 1],
        ['metric' => 'section', 'bucket' => '/rezensionen', 'total' => 7],
        ['metric' => 'section', 'bucket' => '/sonstige', 'total' => 3],
    ];
    DB::table('visit_counters')->insert([
        ...$kept,
        ['metric' => 'section', 'bucket' => '/livewire', 'total' => 20],
        ['metric' => 'section', 'bucket' => '/livewire-1a2b3c4d', 'total' => 50],
        ['metric' => 'section', 'bucket' => '/mary', 'total' => 10],
    ]);
    $migration = require database_path('migrations/2026_12_31_180000_remove_technical_visit_sections.php');
    $migration->up();
    $migration->up();

    $rows = DB::table('visit_counters')->orderBy('metric')->orderBy('bucket')->get(['metric', 'bucket', 'total'])
        ->map(fn ($row) => (array) $row)->all();
    expect($rows)->toBe($kept);
});

PhpunitMetadata::onFile(__FILE__, Large::class);
