<?php

use App\Services\Timeline\TimelineExpansion2012;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('rewards')->where('slug', 'zeitleiste')
                ->where('description', 'Erkunde die Geschichte des Maddraxiversums bis zum 10. Jahrhundert. Alle Erweiterungen sind enthalten. Ehrenmitglieder und die AG Maddraxikon haben freien Zugang.')
                ->update(['description' => 'Erkunde die Geschichte des Maddraxiversums. Alle Erweiterungen sind enthalten. Ehrenmitglieder und die AG Maddraxikon haben freien Zugang.', 'updated_at' => now()]);

            $edition = DB::table('timeline_editions')->latest('id')->lockForUpdate()->firstOrFail();
            $base = json_decode($edition->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $initial = $edition->status === 'pending' && $edition->version === 1
                && $base === File::json(database_path('data/timeline-703.json'));

            // Leave editorial work and rejected editions to the normal sync process.
            if (! $initial && $edition->status !== 'published') {
                return;
            }

            $expanded = TimelineExpansion2012::extend($base);
            if ($expanded === $base) {
                return;
            }

            $values = [
                'snapshot' => json_encode($expanded, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];
            if ($initial) {
                DB::table('timeline_editions')->where('id', $edition->id)->update($values + ['version' => $edition->version + 1]);

                return;
            }
            DB::table('timeline_editions')->insert($values + ['status' => 'pending', 'created_at' => now()]);
        });
    }

    public function down(): void
    {
        // An edition may already be edited or published. Keep the review history intact.
    }
};
