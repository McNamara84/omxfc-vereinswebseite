<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Legt die Belohnung "Maddraxiversum" an.
 *
 * Der Zugriff auf /maddraxiversum setzt einen Kauf der Belohnung mit dem Slug
 * `maddraxiversum` voraus. Bisher wurde dieser Eintrag nur vom RewardSeeder
 * erzeugt, der in Produktion nicht läuft. Dort fehlte die Belohnung deshalb,
 * sodass sie weder eingelöst noch die Karte geöffnet werden konnte.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('rewards')->where('slug', 'maddraxiversum')->where('disabled_by_rollback', true)
            ->update(['is_active' => true, 'disabled_by_rollback' => false, 'updated_at' => now()]);

        if (! DB::table('rewards')->where('slug', 'maddraxiversum')->exists()) {
            DB::table('rewards')->insert([
                'slug' => 'maddraxiversum',
                'title' => 'Maddraxiversum',
                'description' => 'Exklusiver Beta-Zugang zur interaktiven Karte der Erde im Maddraxiversum, erstellt durch die AG MAPDRAX.',
                'category' => 'Maddraxiversum',
                'cost_baxx' => 9,
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Belohnung und Käufe bleiben erhalten; nur eine aktive Belohnung wird
        // als durch Rollback deaktiviert markiert, damit eine bewusste
        // Admin-Deaktivierung beim erneuten up() nicht überschrieben wird.
        DB::table('rewards')->where('slug', 'maddraxiversum')->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_rollback' => true, 'updated_at' => now()]);
    }
};
