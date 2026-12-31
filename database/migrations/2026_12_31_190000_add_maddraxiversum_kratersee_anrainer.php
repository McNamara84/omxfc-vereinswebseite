<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array COUNTRIES = [
        'jakutien' => 'Jakutien',
        'krasnojarsk' => 'Region Krasnojarsk',
        'irkutsk' => 'Oblast Irkutsk',
        'tuwa' => 'Republik Tuwa',
        'chabarowsk' => 'Region Chabarowsk',
        'amur' => 'Oblast Amur',
        'juedische-autonome-oblast' => 'Jüdische Autonome Oblast',
        'primorje' => 'Primorje',
        'kore' => 'Kore',
        'mongolei' => 'Mongolei',
        'cinna' => 'Cinna',
        'kasachstan' => 'Kasachstan',
    ];

    public function up(): void
    {
        $order = 33;
        foreach (self::COUNTRIES as $key => $title) {
            $order++;
            $slug = 'maddraxiversum-'.$key;
            $reward = DB::table('rewards')->where('slug', $slug);
            if ($reward->exists()) {
                $reward->where('disabled_by_rollback', true)->update([
                    'disabled_by_rollback' => false, 'is_active' => true, 'updated_at' => now(),
                ]);

                continue;
            }

            DB::table('rewards')->insert([
                'slug' => $slug,
                'title' => $title,
                'description' => "Schaltet das Gebiet {$title} mit seinen Ortsblättern bis Zoomstufe 12 frei. Der Kratersee ist bereits im Grundzugang enthalten.",
                'category' => 'Maddraxiversum',
                'cost_baxx' => 20,
                'sort_order' => $order,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $slugs = array_map(static fn (string $key): string => 'maddraxiversum-'.$key, array_keys(self::COUNTRIES));
        DB::table('rewards')->whereIn('slug', $slugs)->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_rollback' => true, 'updated_at' => now()]);
    }
};
