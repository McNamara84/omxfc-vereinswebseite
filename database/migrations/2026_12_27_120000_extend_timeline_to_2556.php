<?php

use App\Services\Timeline\TimelineExpansion2012;
use App\Services\Timeline\TimelineExpansion2516;
use App\Services\Timeline\TimelineExpansion2556;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $edition = DB::table('timeline_editions')->latest('id')->lockForUpdate()->firstOrFail();
            $base = json_decode($edition->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $initial = $edition->status === 'pending' && $edition->version === 3
                && ! DB::table('timeline_editions')->where('id', '<', $edition->id)->exists()
                && $base === TimelineExpansion2556::previousDefault();

            // Let the regular sync handle deferred or rejected reviews.
            if (! $initial && $edition->status !== 'published') {
                return;
            }

            $expanded = TimelineExpansion2556::extend(TimelineExpansion2516::extend(TimelineExpansion2012::extend($base)));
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
        // Keep reviewed and published editions, including any subsequent editorial changes.
    }
};
