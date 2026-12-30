<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\MeetingRhythmType;
use App\Models\Meeting;
use App\Services\MeetingScheduleService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MeetingScheduleServiceTestFixtures::class);

beforeEach(function (): void {
    $this->service = app(MeetingScheduleService::class);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

test('it calculates next occurrence for monthly nth weekday', function (): void {
    Carbon::setTestNow('2026-05-14 12:00');
    $meeting = Meeting::factory()->make(['rhythm_type' => MeetingRhythmType::MonthlyNthWeekday, 'week_of_month' => 3, 'weekday' => 1, 'time_from' => '20:00']);
    $next = $this->service->nextOccurrence($meeting);
    expect($next)->not->toBeNull()
        ->and($next->equalTo(Carbon::parse('2026-05-18 20:00')))->toBeTrue()
        ->and($this->service->describe($meeting))->toBe('Monatlich am 3. Montag');
});

test('it calculates next occurrence for monthly day of month', function (): void {
    Carbon::setTestNow('2026-05-14 12:00');
    $meeting = Meeting::factory()->monthlyDayOfMonth(3)->make(['time_from' => '19:30']);
    $next = $this->service->nextOccurrence($meeting);
    expect($next)->not->toBeNull()
        ->and($next->equalTo(Carbon::parse('2026-06-03 19:30')))->toBeTrue()
        ->and($this->service->describe($meeting))->toBe('Monatlich jeden 3.');
});

test('it calculates next occurrence for every n weeks', function (): void {
    Carbon::setTestNow('2026-05-29 10:00');
    $meeting = Meeting::factory()->everyNWeeks(2, '2026-05-14')->make(['time_from' => '20:00']);
    $next = $this->service->nextOccurrence($meeting);
    expect($next)->not->toBeNull()
        ->and($next->equalTo(Carbon::parse('2026-06-11 20:00')))->toBeTrue()
        ->and($this->service->describe($meeting))->toBe('Zweiwöchentlich beginnend am 14.05.2026');
});

test('it keeps local wall clock time across dst for weekly meetings', function (): void {
    Carbon::setTestNow('2026-03-31 12:00');
    $meeting = Meeting::factory()->everyNWeeks(1, '2026-03-25')->make(['time_from' => '20:00']);
    $next = $this->service->nextOccurrence($meeting);
    expect($next)->not->toBeNull()
        ->and($next->format('Y-m-d H:i'))->toBe('2026-04-01 20:00')
        ->and($next->timezoneName)->toBe('Europe/Berlin');
});

test('it returns null for calculable meeting without start time', function (): void {
    Carbon::setTestNow('2026-05-03 12:00');
    $meeting = Meeting::factory()->monthlyDayOfMonth(3)->make(['time_from' => null]);
    expect($this->service->nextOccurrence($meeting))->toBeNull();
});

test('it returns null for note only meetings', function (): void {
    $meeting = Meeting::factory()->noteOnly('Nach Abstimmung im Forum')->make();
    expect($this->service->nextOccurrence($meeting))->toBeNull()
        ->and($this->service->describe($meeting))->toBe('Nach Abstimmung im Forum');
});

test('it lists every occurrence within a period', function (Meeting $meeting, string $from, string $until, array $expected): void {
    $occurrences = $this->service->occurrencesBetween($meeting, CarbonImmutable::parse($from), CarbonImmutable::parse($until));
    expect(array_map(fn (CarbonImmutable $date): string => $date->toAtomString(), $occurrences))->toBe($expected);
})->with([
    'every two weeks' => [
        fn (): Meeting => Meeting::factory()->everyNWeeks(2, '2026-01-13')->make(['time_from' => '20:00']),
        '2026-12-30', '2027-01-31', ['2027-01-12T20:00:00+01:00', '2027-01-26T20:00:00+01:00'],
    ],
    'day of month across daylight saving time' => [
        fn (): Meeting => Meeting::factory()->monthlyDayOfMonth(3)->make(['time_from' => '19:00']),
        '2027-03-01', '2027-04-30', ['2027-03-03T19:00:00+01:00', '2027-04-03T19:00:00+02:00'],
    ],
    'inclusive limits' => [
        fn (): Meeting => Meeting::factory()->monthlyDayOfMonth(3)->make(['time_from' => '19:00']),
        '2027-03-03 19:00', '2027-04-03 19:00', ['2027-03-03T19:00:00+01:00', '2027-04-03T19:00:00+02:00'],
    ],
    'note only' => [
        fn (): Meeting => Meeting::factory()->noteOnly()->make(),
        '2026-12-30', '2027-06-30', [],
    ],
]);
