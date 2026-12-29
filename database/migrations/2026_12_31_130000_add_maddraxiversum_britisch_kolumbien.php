<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string SLUG = 'maddraxiversum-britisch-kolumbien';

    public function up(): void
    {
        $reward = DB::table('rewards')->where('slug', self::SLUG);
        if ($reward->exists()) {
            $reward->where('disabled_by_rollback', true)->update([
                'disabled_by_rollback' => false, 'is_active' => true, 'updated_at' => now(),
            ]);

            return;
        }

        DB::table('rewards')->insert([
            'slug' => self::SLUG,
            'title' => 'Britisch-Kolumbien',
            'description' => 'Schaltet Britisch-Kolumbien mit Wenkuuwa, dem Merril Building und der Felseninsel des Traumkraken bis Zoomstufe 12 frei. Erfordert den Grundzugang zum Maddraxiversum.',
            'category' => 'Maddraxiversum',
            'cost_baxx' => 20,
            'sort_order' => 29,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('rewards')->where('slug', self::SLUG)->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_rollback' => true, 'updated_at' => now()]);
    }
};
