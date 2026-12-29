<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baxx_purchases', function (Blueprint $table): void {
            $table->id();
            // Der Kauf bleibt nach einer Kontolöschung für das Kassenbuch erhalten.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('baxx');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('fee_cents')->default(0);
            $table->string('status', 20)->default('open');
            $table->timestamp('reported_at')->nullable();
            $table->date('paid_on')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baxx_purchases');
    }
};
