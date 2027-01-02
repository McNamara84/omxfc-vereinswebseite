<?php

use App\Jobs\EvaluateMaddraxikonContributions;
use App\Jobs\EvaluateMaddraxikonStreaks;
use App\Jobs\RefreshMaddraxikonAuthors;
use App\Jobs\SyncCoverRatingCovers;
use App\Jobs\SyncMaddraxikonAccess;
use App\Jobs\SyncMaddraxikonContributions;
use App\Jobs\SyncMaddraxikonReviewRatings;
use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Support\CoverRatings\CoverSyncInterval;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$syncMinutes = clamp((int) config('maddraxikon.sync.interval_minutes', 15), 1, 59);
$ratingSyncMinutes = clamp((int) config('maddraxikon.ratings.sync_interval_minutes', 15), 1, 59);

Schedule::command('member-map:refresh')->hourly();
Schedule::command('calendar:refresh')->everyFifteenMinutes()->withoutOverlapping(10);
Schedule::command('zeitleiste:sync')->dailyAt('04:15')->timezone('Europe/Berlin')->withoutOverlapping(60);
Schedule::command('rpg:process-combats')->everyMinute()->withoutOverlapping(10);
Schedule::command('polls:archive-ended')->hourly();
Schedule::command('database-maintenance:cleanup')->daily();
Schedule::command('maddraxikon:prune-audit')
    ->monthlyOn(1, '03:30')
    ->name('maddraxikon:prune-audit')
    ->withoutOverlapping(30);
Schedule::command('maddraxikon:heartbeat')
    ->everyMinute()
    ->name('maddraxikon:scheduler-heartbeat');
Schedule::job(new SyncMaddraxikonContributions)
    ->cron("*/{$syncMinutes} * * * *")
    ->name('maddraxikon:sync-job')
    ->withoutOverlapping(15);
Schedule::job(new EvaluateMaddraxikonContributions)
    ->hourly()
    ->name('maddraxikon:evaluate-job')
    ->withoutOverlapping(60);
Schedule::job(new EvaluateMaddraxikonStreaks)
    ->hourlyAt(5)->name('maddraxikon:streaks-evaluate')->withoutOverlapping(60);
Schedule::job(new EvaluateMaddraxikonStreaks(recheck: true))
    ->hourlyAt(35)->name('maddraxikon:streaks-recheck')->withoutOverlapping(60);
Schedule::job(new SyncMaddraxikonReviewRatings)
    ->cron("*/{$ratingSyncMinutes} * * * *")
    ->name('maddraxikon:review-ratings-sync-job')
    ->withoutOverlapping(15);
Schedule::job(new SyncMaddraxikonAccess)
    ->everyFiveMinutes()
    ->name('maddraxikon:access-sync')
    ->withoutOverlapping(10)
    ->when(fn (): bool => MaddraxikonAccess::enabled());
Schedule::job(new RefreshMaddraxikonAuthors)
    ->dailyAt('04:45')
    ->timezone('Europe/Berlin')
    ->name('maddraxikon:authors-refresh')
    ->withoutOverlapping(60)
    ->when(fn (): bool => MaddraxikonAccess::enabled());

$coverSyncHours = CoverSyncInterval::normalize(
    (int) config(
        'cover-ratings.sync.interval_hours',
        CoverSyncInterval::DEFAULT_HOURS,
    ),
);
$coverSchedule = Schedule::job(new SyncCoverRatingCovers)
    ->name('cover-ratings:sync-job')
    ->withoutOverlapping(120);

if ($coverSyncHours >= 24) {
    $coverSchedule->dailyAt('03:15');
} else {
    $coverSchedule->cron("15 */{$coverSyncHours} * * *");
}
