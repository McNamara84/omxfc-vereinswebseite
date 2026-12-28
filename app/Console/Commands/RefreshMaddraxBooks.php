<?php

namespace App\Console\Commands;

use App\Enums\BookType;
use App\Exceptions\MaddraxikonCrawlException;
use App\Services\Maddraxikon\MaddraxikonCandidateStore;
use App\Services\Maddraxikon\MaddraxikonCrawlDeadline;
use App\Services\Maddraxikon\MaddraxikonCrawler;
use App\Services\Maddraxikon\MaddraxikonRefreshCoordinator;
use App\Services\Maddraxikon\MaddraxikonRefreshFailureNotifier;
use App\Services\Maddraxikon\MaddraxikonRefreshLock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RefreshMaddraxBooks extends Command
{
    #[\Override]
    protected $signature = 'books:refresh
        {--series=all : Serien-Key oder all}
        {--dry-run : Kandidat erzeugen und validieren, aber nicht freigeben}
        {--promote= : Bereits validierten Kandidaten anhand seiner ID freigeben}';

    #[\Override]
    protected $description = 'Crawl, validate and atomically refresh Maddraxikon book data';

    public function handle(
        MaddraxikonCrawler $crawler,
        MaddraxikonCandidateStore $candidates,
        MaddraxikonRefreshCoordinator $coordinator,
        MaddraxikonRefreshLock $refreshLock,
        MaddraxikonRefreshFailureNotifier $failureNotifier,
    ): int {
        set_time_limit($refreshLock->executionTimeLimitSeconds());

        $promoteRequested = $this->input->hasParameterOption('--promote');
        $promote = $this->option('promote');

        if ($promoteRequested && (! is_string($promote) || trim($promote) === '')) {
            $this->error('--promote benötigt eine nicht leere Kandidaten-ID.');

            return self::INVALID;
        }

        if ($this->option('dry-run') && $promoteRequested) {
            $this->error('--dry-run und --promote können nicht kombiniert werden.');

            return self::INVALID;
        }

        $lock = null;

        try {
            $lock = $refreshLock->acquire();

            if ($lock === null) {
                $this->error('Ein anderer Maddraxikon-Romandaten-Refresh läuft bereits.');

                return self::FAILURE;
            }

            if ($promoteRequested) {
                return $this->promote($coordinator, trim((string) $promote));
            }

            $types = $this->selectedTypes((string) $this->option('series'));
            $deadline = MaddraxikonCrawlDeadline::afterSeconds($refreshLock->runtimeLimitSeconds());
            $failures = [];
            $updated = [];

            // Jede Serie wird für sich freigegeben, damit ein Fehler die übrigen nicht aufhält.
            foreach ($types as $type) {
                try {
                    $this->refreshSeries($type, $crawler, $candidates, $coordinator, $deadline);
                    $updated[] = $type->label();
                } catch (\Throwable $exception) {
                    $this->reportFailure($exception, $type->label());
                    $failures[$type->label()] = Str::limit($exception->getMessage(), 500, '…');
                }
            }

            if ($failures === []) {
                return self::SUCCESS;
            }

            if (! $this->option('dry-run')) {
                $failureNotifier->notify($failures, $updated);
            }

            return self::FAILURE;
        } catch (\Throwable $exception) {
            $this->reportFailure($exception);

            return self::FAILURE;
        } finally {
            $lock?->release();
        }
    }

    private function refreshSeries(
        BookType $type,
        MaddraxikonCrawler $crawler,
        MaddraxikonCandidateStore $candidates,
        MaddraxikonRefreshCoordinator $coordinator,
        MaddraxikonCrawlDeadline $deadline,
    ): void {
        $bar = null;
        $skipped = [];

        try {
            $datasets = $crawler->crawl(
                [$type],
                function (BookType $type, int $total) use (&$bar): void {
                    $this->info("Crawle {$type->label()} ({$total} Artikel) …");
                    $bar = $this->output->createProgressBar($total);
                    $bar->start();
                },
                function () use (&$bar): void {
                    $bar?->advance();
                },
                $deadline,
                function (BookType $type, string $message) use (&$skipped): void {
                    $skipped[] = $message;
                },
            );
        } finally {
            if ($bar !== null) {
                $this->newLine();
            }

            foreach ($skipped as $message) {
                $this->warn("Übersprungen: {$message}");
            }
        }

        $candidate = $candidates->stage($datasets);
        $this->info("Kandidat: {$candidate['id']}");
        $this->line("SHA-256: {$candidate['hash']}");

        if ($this->option('dry-run')) {
            $this->info('Dry-Run erfolgreich: Aktiver Datenbank-Snapshot, Buchdaten und Cache blieben unverändert.');

            return;
        }

        $this->promote($coordinator, $candidate['id']);
    }

    private function reportFailure(\Throwable $exception, ?string $series = null): void
    {
        $prefix = $series !== null ? "{$series}: " : '';

        if ($exception instanceof MaddraxikonCrawlException) {
            Log::error('Maddraxikon-Romandaten-Refresh abgelehnt.', [
                'series' => $series,
                'message' => $exception->getMessage(),
                'url' => $exception->url,
                'status' => $exception->statusCode,
            ]);
            $this->error($prefix.$exception->getMessage());

            return;
        }

        report($exception);
        $this->error("{$prefix}Maddraxikon-Romandaten konnten nicht sicher aktualisiert werden: {$exception->getMessage()}");
    }

    /** @return list<BookType> */
    private function selectedTypes(string $series): array
    {
        if ($series === 'all') {
            return BookType::cases();
        }

        $type = BookType::fromKey($series);

        if ($type === null) {
            throw new MaddraxikonCrawlException(
                "Unbekannte Reihe {$series}. Erlaubt: all, ".
                implode(', ', array_map(static fn (BookType $item): string => $item->key(), BookType::cases()))
            );
        }

        return [$type];
    }

    private function promote(MaddraxikonRefreshCoordinator $coordinator, string $candidateId): int
    {
        $counts = $coordinator->promote($candidateId);

        foreach ($counts as $seriesKey => $count) {
            $unit = $count === 1 ? 'Datensatz' : 'Datensätze';
            $this->info("Snapshot und Buchdaten für {$seriesKey} sicher aktualisiert ({$count} {$unit}).");
        }

        return self::SUCCESS;
    }
}
