<?php

namespace App\Console\Commands;

use App\Services\PublicSitemap;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    #[\Override]
    protected $signature = 'sitemap:generate {--expected-url= : Öffentliche Basis-URL der Zielinstanz}';

    #[\Override]
    protected $description = 'Aktualisiert die öffentliche Sitemap im Anwendungscache.';

    public function handle(PublicSitemap $sitemap): int
    {
        $expected = $this->option('expected-url');
        if ($expected !== null && rtrim((string) config('app.url'), '/') !== rtrim($expected, '/')) {
            $this->error('APP_URL stimmt nicht mit der öffentlichen URL der Zielinstanz überein.');

            return self::FAILURE;
        }

        $sitemap->xml(refresh: true);
        $this->info('Sitemap aktualisiert.');

        return self::SUCCESS;
    }
}
