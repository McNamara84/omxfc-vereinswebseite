<?php

declare(strict_types=1);

use App\Services\KompendiumSearchAnalyticsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kompendium_search_counters')) {
            Schema::create('kompendium_search_counters', function (Blueprint $table): void {
                // An empty day keeps undated legacy rows separate from actual dates.
                $table->string('day', 10);
                $table->string('source', 20);
                $table->string('outcome', 12);
                $table->unsignedBigInteger('total');
                $table->unsignedBigInteger('hybrid');
                $table->unsignedBigInteger('slow');
                $table->primary(['day', 'source', 'outcome']);
            });
        }

        if (! Schema::hasTable('kompendium_search_logs')) {
            return;
        }

        $counters = [];
        $logs = DB::table('kompendium_search_logs')
            ->select('id', 'created_at', 'source', 'results_count', 'status', 'search_mode', 'duration_ms');
        foreach ($logs->lazyById(2000) as $log) {
            $day = $log->created_at ? (new DateTimeImmutable($log->created_at))->format('Y-m-d') : '';
            $row = KompendiumSearchAnalyticsService::counters(
                $log->source, (int) $log->results_count, $log->status, $log->search_mode,
                $log->duration_ms === null ? null : (int) $log->duration_ms,
            );
            $key = $day.'|'.$row['source'].'|'.$row['outcome'];
            if (! isset($counters[$key])) {
                $counters[$key] = ['day' => $day] + $row;

                continue;
            }

            $counters[$key]['total']++;
            $counters[$key]['hybrid'] += $row['hybrid'];
            $counters[$key]['slow'] += $row['slow'];
        }

        // MariaDB commits DDL independently. A retry replaces, never adds, each total.
        foreach (array_chunk($counters, 150) as $chunk) {
            DB::table('kompendium_search_counters')->upsert($chunk, ['day', 'source', 'outcome'], ['total', 'hybrid', 'slow']);
        }

        $expected = DB::table('kompendium_search_logs')->count();
        $stored = DB::table('kompendium_search_counters');
        if ((int) $stored->sum('total') !== $expected || $stored->count() !== count($counters)) {
            throw new RuntimeException('Unvollständige Übernahme der Suchstatistik. Die Suchprotokolle bleiben erhalten.');
        }

        foreach ($stored->orderBy('day')->orderBy('source')->orderBy('outcome')->lazy(1000) as $row) {
            $key = $row->day.'|'.$row->source.'|'.$row->outcome;
            foreach (['total', 'hybrid', 'slow'] as $metric) {
                if (($counters[$key][$metric] ?? null) !== (int) $row->{$metric}) {
                    throw new RuntimeException('Abweichende Suchstatistik. Die Suchprotokolle bleiben erhalten.');
                }
            }
        }

        Schema::drop('kompendium_search_logs');
    }

    public function down(): void
    {
        if (DB::table('kompendium_search_counters')->exists()) {
            throw new RuntimeException('Einzelne Suchvorgänge lassen sich aus den Summen nicht wiederherstellen.');
        }

        (require __DIR__.'/2026_06_07_130000_create_kompendium_search_logs_table.php')->up();
        (require __DIR__.'/2026_09_19_060000_add_search_telemetry_to_kompendium_search_logs_table.php')->up();
        Schema::drop('kompendium_search_counters');
    }
};
