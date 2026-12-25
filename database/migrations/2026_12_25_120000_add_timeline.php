<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timeline_editions', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16)->index();
            $table->unsignedInteger('version')->default(1);
            $table->longText('snapshot');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('timeline_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->timestamp('acknowledged_at');
        });

        DB::table('timeline_editions')->insert([
            'status' => 'pending',
            'snapshot' => File::get(database_path('data/timeline-703.json')),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $reward = DB::table('rewards')->where('slug', 'zeitleiste');
        if (! $reward->exists()) {
            $reward->insert([
                'slug' => 'zeitleiste', 'title' => 'Zeitleiste',
                'description' => 'Erkunde die Geschichte des Maddraxiversums bis zum 10. Jahrhundert. Alle Erweiterungen sind enthalten. Ehrenmitglieder und die AG Maddraxikon haben freien Zugang.',
                'category' => 'Zeitleiste', 'cost_baxx' => 100, 'is_active' => true,
                'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $reward->where('disabled_by_rollback', true)->update(['is_active' => true, 'disabled_by_rollback' => false]);
        }
    }

    public function down(): void
    {
        DB::table('rewards')->where('slug', 'zeitleiste')->where('is_active', true)
            ->update(['is_active' => false, 'disabled_by_rollback' => true]);
        Schema::dropIfExists('timeline_preferences');
        Schema::dropIfExists('timeline_editions');
    }
};
