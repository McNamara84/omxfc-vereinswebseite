<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Totals from before the statistics were limited to HTML pages.
        DB::table('visit_counters')
            ->where('metric', 'section')
            ->where(fn (Builder $query) => $query
                ->whereIn('bucket', ['/livewire', '/mary'])
                ->orWhere('bucket', 'like', '/livewire-%'))
            ->delete();
    }

    public function down(): void
    {
        // The deleted totals cannot be restored.
    }
};
