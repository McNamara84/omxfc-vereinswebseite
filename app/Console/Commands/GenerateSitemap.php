<?php

namespace App\Console\Commands;

use App\Services\PublicSitemap;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    #[\Override]
    protected $signature = 'sitemap:generate';

    #[\Override]
    protected $description = 'Aktualisiert die öffentliche Sitemap im Anwendungscache.';

    public function handle(PublicSitemap $sitemap): int
    {
        $sitemap->xml(refresh: true);
        $this->info('Sitemap aktualisiert.');

        return self::SUCCESS;
    }
}
