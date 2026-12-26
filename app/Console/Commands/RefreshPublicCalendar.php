<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\PublicCalendar;
use Illuminate\Console\Command;
use Throwable;

class RefreshPublicCalendar extends Command
{
    #[\Override]
    protected $signature = 'calendar:refresh';

    #[\Override]
    protected $description = 'Öffentliche Vereinstermine aus Google Kalender aktualisieren.';

    public function handle(PublicCalendar $calendar): int
    {
        try {
            $count = $calendar->refresh();
        } catch (Throwable $exception) {
            $this->error('Kalender konnte nicht aktualisiert werden. Der bisherige Stand bleibt bis zum Ablauf erhalten. ('.$exception::class.')');

            return self::FAILURE;
        }

        $this->info("{$count} Termine eingelesen.");

        return self::SUCCESS;
    }
}
