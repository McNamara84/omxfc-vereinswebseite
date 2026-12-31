<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AudiobookEpisode;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('episode type accessor', function (): void {
    $special = AudiobookEpisode::create(['episode_number' => 'SE1', 'title' => 'Special', 'author' => 'Author', 'planned_release_date' => '2025-01-01', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    $regular = AudiobookEpisode::create(['episode_number' => 'F1', 'title' => 'Regular', 'author' => 'Author', 'planned_release_date' => '2025-01-01', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    expect($special->episode_type)->toBe('se')
        ->and($special->isSpecialEdition())->toBeTrue()
        ->and($regular->episode_type)->toBe('regular')
        ->and($regular->isSpecialEdition())->toBeFalse();
});

test('all roles filled accessor', function (): void {
    $complete = AudiobookEpisode::create(['episode_number' => 'F2', 'title' => 'Complete', 'author' => 'Author', 'planned_release_date' => '2025-01-01', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 2, 'roles_filled' => 2, 'notes' => null]);
    $incomplete = AudiobookEpisode::create(['episode_number' => 'F3', 'title' => 'Incomplete', 'author' => 'Author', 'planned_release_date' => '2025-01-01', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 2, 'roles_filled' => 1, 'notes' => null]);
    expect($complete->all_roles_filled)->toBeTrue()
        ->and($incomplete->all_roles_filled)->toBeFalse();
});

test('release year accessor', function (): void {
    $fullDate = AudiobookEpisode::create(['episode_number' => 'F4', 'title' => 'Full', 'author' => 'Author', 'planned_release_date' => '15.06.2024', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    $monthYear = AudiobookEpisode::create(['episode_number' => 'F5', 'title' => 'MonthYear', 'author' => 'Author', 'planned_release_date' => '06.2024', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    $yearOnly = AudiobookEpisode::create(['episode_number' => 'F6', 'title' => 'YearOnly', 'author' => 'Author', 'planned_release_date' => '2024', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    expect($fullDate->release_year)->toBe(2024)
        ->and($monthYear->release_year)->toBe(2024)
        ->and($yearOnly->release_year)->toBe(2024);
});

test('release year accessor handles invalid date', function (): void {
    $invalid = AudiobookEpisode::create(['episode_number' => 'F7', 'title' => 'Invalid', 'author' => 'Author', 'planned_release_date' => 'not-a-date', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    expect($invalid->planned_release_date_parsed)->toBeNull()
        ->and($invalid->release_year)->toBeNull();
});

test('release year accessor handles nonexistent date', function (): void {
    $invalid = AudiobookEpisode::create(['episode_number' => 'F8', 'title' => 'Invalid', 'author' => 'Author', 'planned_release_date' => '31.02.2024', 'status' => 'Skripterstellung', 'responsible_user_id' => null, 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0, 'notes' => null]);
    expect($invalid->planned_release_date_parsed)->toBeNull()
        ->and($invalid->release_year)->toBeNull();
});

test('planned release period ignores the current time', function (string $date, string $start, string $end, bool $exact, ?string $label): void {
    Carbon::setTestNow('2026-12-29 09:30:00');
    $episode = new AudiobookEpisode(['planned_release_date' => $date]);
    expect($episode->planned_release_date_parsed->toDateTimeString())->toBe($start)
        ->and($episode->planned_release_end->toDateTimeString())->toBe($end)
        ->and($episode->hasExactReleaseDate())->toBe($exact)
        ->and($episode->plannedReleasePeriodLabel())->toBe($label);
})->with([
    'day' => ['14.01.2027', '2027-01-14 00:00:00', '2027-01-14 00:00:00', true, null],
    'month' => ['01.2027', '2027-01-01 00:00:00', '2027-01-31 00:00:00', false, 'Januar 2027'],
    'leap month' => ['02.2028', '2028-02-01 00:00:00', '2028-02-29 00:00:00', false, 'Februar 2028'],
    'year' => ['2027', '2027-01-01 00:00:00', '2027-12-31 00:00:00', false, '2027'],
]);

test('planned release period is empty for unusable dates', function (?string $date): void {
    $episode = new AudiobookEpisode(['planned_release_date' => $date]);
    expect($episode->planned_release_date_parsed)->toBeNull()
        ->and($episode->planned_release_end)->toBeNull()
        ->and($episode->hasExactReleaseDate())->toBeFalse()
        ->and($episode->plannedReleasePeriodLabel())->toBeNull();
})->with(['text' => 'not-a-date', 'missing' => null, 'nonexistent day' => '31.02.2027']);

test('planned month is named in german regardless of the application locale', function (): void {
    app()->setLocale('en');
    expect((new AudiobookEpisode(['planned_release_date' => '12.2027']))->plannedReleasePeriodLabel())->toBe('Dezember 2027');
});

test('only unreleased episodes become overdue after their planned period', function (string $now, string $date, string $status, bool $overdue): void {
    Carbon::setTestNow($now);
    $episode = new AudiobookEpisode(['planned_release_date' => $date, 'status' => $status]);
    expect($episode->isOverdue())->toBe($overdue)
        ->and($episode->isReleased())->toBe($status === 'Veröffentlichung');
})->with([
    'last second of the year' => ['2026-12-31 23:59:59', '2026', 'Rollenbesetzung', false],
    'new year' => ['2027-01-01 00:00:00', '2026', 'Rollenbesetzung', true],
    'released before new year' => ['2027-01-01 00:00:00', '2026', 'Veröffentlichung', false],
    'past month' => ['2026-12-30 09:30:00', '11.2026', 'Audiobearbeitung', true],
    'planning is not released' => ['2026-12-30 09:30:00', '09.09.2025', 'Veröffentlichungsplanung', true],
    'release day' => ['2026-12-30 09:30:00', '30.12.2026', 'Grafiken', false],
    'invalid date' => ['2026-12-30 09:30:00', 'not-a-date', 'Grafiken', false],
]);

test('episode has open roles while a role has neither member nor speaker', function (array $roles, bool $open): void {
    $episode = AudiobookEpisode::create(['episode_number' => 'F9', 'title' => 'Rollen', 'author' => 'Author', 'planned_release_date' => '2027', 'status' => 'Rollenbesetzung', 'progress' => 0, 'roles_total' => 0, 'roles_filled' => 0]);
    $episode->roles()->createMany($roles);
    expect($episode->hasOpenRoles())->toBe($open);
})->with([
    'without roles' => [[], false],
    'guest speaker only' => [[['name' => 'Matthew Drax', 'speaker_name' => 'Gastsprecher']], false],
    'one of two free' => [[['name' => 'Matthew Drax', 'speaker_name' => 'Gastsprecher'], ['name' => 'Aruula']], true],
]);

test('only a bare year counts as year only release date', function (?string $date, bool $yearOnly): void {
    expect((new AudiobookEpisode(['planned_release_date' => $date]))->hasYearOnlyReleaseDate())->toBe($yearOnly);
})->with([
    'year' => ['2027', true],
    'month' => ['01.2027', false],
    'day' => ['14.01.2027', false],
    'missing' => [null, false],
]);
