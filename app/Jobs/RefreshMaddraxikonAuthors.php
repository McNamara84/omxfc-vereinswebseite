<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Maddraxikon\MaddraxikonAccessSynchronizer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Erkennt aktive Autorinnen und Autoren und gibt ihnen freien Zugang. */
#[Tries(3)]
#[Timeout(240)]
#[Backoff([300, 1800])]
class RefreshMaddraxikonAuthors implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function handle(MaddraxikonAccessSynchronizer $synchronizer): void
    {
        $synchronizer->refreshAuthors();
    }

    public function uniqueId(): string
    {
        return (string) config('maddraxikon.wiki_key', 'maddraxikon-de').':authors';
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('RefreshMaddraxikonAuthors ist endgültig fehlgeschlagen.', [
            'wiki_key' => (string) config('maddraxikon.wiki_key', 'maddraxikon-de'),
            'exception_category' => $exception ? class_basename($exception) : null,
        ]);
    }
}
