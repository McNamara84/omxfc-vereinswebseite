<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string SLUG = 'maddraxiversum-new-york';

    public function up(): void
    {
        $reward = DB::table('rewards')->where('slug', self::SLUG);
        if ($reward->exists()) {
            // Nur eine Deaktivierung durch den Rollback aufheben. Manuelle Preise bleiben erhalten.
            $reward->where('disabled_by_rollback', true)->update([
                'disabled_by_rollback' => false, 'is_active' => true, 'updated_at' => now(),
            ]);

            return;
        }

        DB::table('rewards')->insert([
            'slug' => self::SLUG,
            'title' => 'New York (Bundesstaat)',
            'description' => 'Schaltet den Bundesstaat New York mit Nuu’ork, Long Island und den Nigaara Falls auf der Maddraxiversum-Karte frei. Erfordert den Grundzugang.',
            'category' => 'Maddraxiversum',
            'cost_baxx' => 10,
            'sort_order' => 8,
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
