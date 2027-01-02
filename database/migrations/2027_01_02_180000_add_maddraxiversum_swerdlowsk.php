<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string SLUG = 'maddraxiversum-swerdlowsk';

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
            'title' => 'Oblast Swerdlowsk',
            'description' => 'Schaltet die Oblast Swerdlowsk mit dem Ural, dem Tura-Pass, dem früheren Außenposten und dem Osthang bis Zoomstufe 12 frei. Erfordert den Grundzugang zur Karte der Erde.',
            'category' => 'Maddraxiversum',
            'cost_baxx' => 10,
            'sort_order' => 51,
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
