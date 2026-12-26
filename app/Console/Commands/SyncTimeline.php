<?php

namespace App\Console\Commands;

use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\Timeline\TimelineEditions;
use App\Services\Timeline\TimelineParser;
use Illuminate\Console\Command;

final class SyncTimeline extends Command
{
    #[\Override]
    protected $signature = 'zeitleiste:sync {--dry-run : Nur prüfen} {--retry : Abgelehnte Fassung erneut vorlegen}';

    #[\Override]
    protected $description = 'Zeitartikel bis einschließlich '.TimelineParser::IMPORT_END.' zur Freigabe durch die AG Maddraxikon importieren';

    public function handle(TimelineEditions $editions, MaddraxikonApiClient $client, TimelineParser $parser): int
    {
        $this->info($editions->sync($client, $parser, (bool) $this->option('dry-run'), (bool) $this->option('retry')));

        return self::SUCCESS;
    }
}
