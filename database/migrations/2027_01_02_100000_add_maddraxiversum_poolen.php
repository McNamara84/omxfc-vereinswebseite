<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string SLUG = 'maddraxiversum-poolen';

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
            'title' => 'Poolen',
            'description' => 'Schaltet ganz Poolen mit allen 31 Schauplätzen bis Zoomstufe 12 frei. Dazu gehören die Hafenstadt Gdaans, Waarza an der Weixel und das Riesengebirge. Erfordert den Grundzugang zum Maddraxiversum.',
            'category' => 'Maddraxiversum',
            'cost_baxx' => 30,
            'sort_order' => 50,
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
