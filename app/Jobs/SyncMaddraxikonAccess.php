<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Services\Maddraxikon\MaddraxikonAccessSynchronizer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Überträgt geänderte Monatskarten und freie Zugänge in das Wiki. */
#[Tries(3)]
#[Timeout(240)]
#[Backoff([30, 120])]
class SyncMaddraxikonAccess implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    /** Startet den Abgleich nach einer Änderung sofort, statt auf den nächsten Lauf zu warten. */
    public static function request(): void
    {
        if (MaddraxikonAccess::enabled()) {
            self::dispatch()->afterCommit();
        }
    }

    public function handle(MaddraxikonAccessSynchronizer $synchronizer): void
    {
        $synchronizer->syncMembers();
    }

    public function uniqueId(): string
    {
        return (string) config('maddraxikon.wiki_key', 'maddraxikon-de').':access';
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('SyncMaddraxikonAccess ist endgültig fehlgeschlagen.', [
            'wiki_key' => (string) config('maddraxikon.wiki_key', 'maddraxikon-de'),
            'exception_category' => $exception ? class_basename($exception) : null,
        ]);
    }
}
