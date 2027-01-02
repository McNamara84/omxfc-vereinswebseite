<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('maddraxikon_start_month_at')->nullable();
        });

        // Ohne Bezug zum Mitglied: Auch aktive Autoren außerhalb des Vereins stehen hier,
        // und nach dem Löschen eines Kontos muss die Gruppe im Wiki noch entfernt werden.
        Schema::create('maddraxikon_access_grants', function (Blueprint $table): void {
            $table->id();
            $table->string('wiki_key', 64);
            $table->unsignedBigInteger('wiki_user_id');
            $table->string('wiki_username');
            $table->string('group', 64);
            $table->timestamp('synced_until')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['wiki_key', 'wiki_user_id', 'group'], 'maddraxikon_access_grants_unique');
        });

        DB::table('rewards')->insertOrIgnore([
            'slug' => 'maddraxikon-monatskarte',
            'title' => 'Maddraxikon-Monatskarte',
            'description' => 'Voller Zugang zum Maddraxikon für einen Monat. Ein weiterer Kauf verlängert deinen Zugang um einen Monat, es geht kein Tag verloren.',
            'category' => 'Maddraxikon',
            'cost_baxx' => 10,
            'is_active' => false,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $reward = DB::table('rewards')->where('slug', 'maddraxikon-monatskarte');
        if (DB::table('reward_purchases')->whereIn('reward_id', (clone $reward)->select('id'))->exists()
            || DB::table('maddraxikon_access_grants')->exists()) {
            throw new RuntimeException('Monatskarten oder Wiki-Freischaltungen sind vorhanden. Käufe und Laufzeiten müssen erhalten bleiben.');
        }

        $reward->delete();
        Schema::dropIfExists('maddraxikon_access_grants');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('maddraxikon_start_month_at');
        });
    }
};
