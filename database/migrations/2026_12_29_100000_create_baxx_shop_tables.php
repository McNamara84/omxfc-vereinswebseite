<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baxx_packages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('baxx')->unique();
            $table->unsignedInteger('price_cents');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('baxx_shop_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        DB::table('baxx_packages')->insert([
            ['baxx' => 1, 'price_cents' => 500, 'is_active' => true, ...$timestamps],
            ['baxx' => 5, 'price_cents' => 2000, 'is_active' => true, ...$timestamps],
        ]);
        DB::table('baxx_shop_settings')->insert(['is_active' => false, ...$timestamps]);
    }

    public function down(): void
    {
        Schema::dropIfExists('baxx_shop_settings');
        Schema::dropIfExists('baxx_packages');
    }
};
