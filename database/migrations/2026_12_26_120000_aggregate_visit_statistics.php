<?php

declare(strict_types=1);

use App\Services\VisitStatistics;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('visit_counters')) {
            Schema::create('visit_counters', function (Blueprint $table): void {
                $table->string('metric', 32);
                $table->string('bucket', 128);
                $table->unsignedBigInteger('total');
                $table->primary(['metric', 'bucket']);
            });
        }

        // Run while the site is in maintenance mode. MariaDB commits DDL
        // separately, so a retry must be able to resume between the two drops.
        $statistics = app(VisitStatistics::class);
        if (Schema::hasTable('page_visits')) {
            $sections = ['/' => true];
            foreach (Route::getRoutes() as $route) {
                $segment = explode('/', trim($route->uri(), '/'), 2)[0];
                if (preg_match('/^[a-z0-9-]+$/D', $segment)) {
                    $sections['/'.$segment] = true;
                }
            }

            $totals = [];
            foreach (DB::table('page_visits')->select('id', 'path', 'created_at')->lazyById(2000) as $row) {
                $section = '/'.explode('/', ltrim(explode('?', $row->path, 2)[0], '/'), 2)[0];
                $buckets = $statistics->visitBuckets(
                    isset($sections[$section]) ? $section : '/sonstige',
                    $row->created_at ? new DateTimeImmutable($row->created_at) : null,
                );

                foreach ($buckets as $metric => $bucket) {
                    $totals[$metric][$bucket] = ($totals[$metric][$bucket] ?? 0) + 1;
                }
            }

            $this->store($totals);
            $this->verify('section', DB::table('page_visits')->count());
            $dated = DB::table('page_visits')->whereNotNull('created_at')->count();
            $this->verify('day', $dated);
            $this->verify('weekday_hour', $dated);
        }

        if (Schema::hasTable('member_client_snapshots')) {
            $totals = [];
            foreach (DB::table('member_client_snapshots')->select('id', 'user_agent')->lazyById(1000) as $row) {
                foreach ($statistics->clientBuckets($row->user_agent) as $metric => $bucket) {
                    $metric = 'legacy_'.$metric;
                    $totals[$metric][$bucket] = ($totals[$metric][$bucket] ?? 0) + 1;
                }
            }

            $this->store($totals);
            $count = DB::table('member_client_snapshots')->count();
            foreach (['legacy_browser', 'legacy_family', 'legacy_device'] as $metric) {
                $this->verify($metric, $count);
            }
        }

        Schema::dropIfExists('page_visits');
        Schema::dropIfExists('member_client_snapshots');
    }

    private function store(array $totals): void
    {
        foreach ($totals as $metric => $counts) {
            $rows = [];
            foreach ($counts as $bucket => $total) {
                $rows[] = compact('metric', 'bucket', 'total');
            }

            foreach (array_chunk($rows, 250) as $chunk) {
                DB::table('visit_counters')->upsert($chunk, ['metric', 'bucket'], ['total']);
            }
        }
    }

    private function verify(string $metric, int $expected): void
    {
        if ((int) DB::table('visit_counters')->where('metric', $metric)->sum('total') !== $expected) {
            throw new RuntimeException("Unvollständige Übernahme der Statistik für {$metric}. Die Einzelprotokolle bleiben erhalten.");
        }
    }

    public function down(): void
    {
        if (DB::table('visit_counters')->exists()) {
            throw new RuntimeException('Einzelprotokolle lassen sich aus den Summen nicht wiederherstellen.');
        }

        Schema::create('page_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
        (require __DIR__.'/2025_09_25_052816_create_member_client_snapshots_table.php')->up();
        Schema::drop('visit_counters');
    }
};
