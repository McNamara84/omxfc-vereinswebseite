<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array REWARDS = [
        'maddraxiversum-reiserouten-meeraka' => 'Meeraka',
        'maddraxiversum-reiserouten-expedition' => 'Expedition',
        'maddraxiversum-reiserouten-kratersee' => 'Kratersee',
    ];

    public function up(): void
    {
        $order = 11;
        foreach (self::REWARDS as $slug => $name) {
            $order++;
            $reward = DB::table('rewards')->where('slug', $slug);
            if ($reward->exists()) {
                $reward->where('disabled_by_rollback', true)->update([
                    'disabled_by_rollback' => false, 'is_active' => true, 'updated_at' => now(),
                ]);

                continue;
            }

            DB::table('rewards')->insert([
                'slug' => $slug,
                'title' => 'Reiserouten · '.$name,
                'description' => "Schaltet die Reiserouten von Matt und Aruula im Zyklus „{$name}“ frei. Erfordert den Grundzugang zum Maddraxiversum.",
                'category' => 'Maddraxiversum',
                'cost_baxx' => 10,
                'sort_order' => $order,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('rewards')->whereIn('slug', array_keys(self::REWARDS))->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_rollback' => true, 'updated_at' => now()]);
    }
};
