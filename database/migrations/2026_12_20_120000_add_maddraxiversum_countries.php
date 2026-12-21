<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array COUNTRIES = [
        'suizza' => ['Suizza', 20],
        'doyzland' => ['Doyzland', 50],
        'beljeq' => ['Beljeq', 10],
        'fraace' => ['Fraace', 20],
        'britana' => ['Britana', 50],
        'sveedi' => ['Sveedi und die Dreizehn Inseln', 25],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('rewards')->where('slug', 'maddraxiversum')->update([
                'cost_baxx' => 100,
                'description' => 'Zugang zur Karte mit Ittalya, den Wasserflächen der Alanta-See und ihrer Randmeere sowie den Unterwasserorten.',
                'updated_at' => now(),
            ]);

            $order = 0;
            foreach (self::COUNTRIES as $key => [$name, $price]) {
                $slug = 'maddraxiversum-'.$key;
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
                    'title' => $name,
                    'description' => "Schaltet {$name} auf der Maddraxiversum-Karte frei. Erfordert den Grundzugang.",
                    'category' => 'Maddraxiversum',
                    'cost_baxx' => $price,
                    'sort_order' => $order,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        $slugs = array_map(fn (string $key): string => 'maddraxiversum-'.$key, array_keys(self::COUNTRIES));
        DB::table('rewards')->whereIn('slug', $slugs)->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_rollback' => true, 'updated_at' => now()]);
    }
};
