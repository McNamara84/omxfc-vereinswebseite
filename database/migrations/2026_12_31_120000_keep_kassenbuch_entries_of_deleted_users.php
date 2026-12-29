<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buchungen bleiben erhalten, wenn das Konto ihres Erstellers gelöscht wird.
     */
    public function up(): void
    {
        Schema::table('kassenbuch_entries', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::table('kassenbuch_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->change();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Buchungen gelöschter Konten haben keinen Ersteller mehr. Das alte Schema
     * kann sie nicht aufnehmen, und löschen darf die Rücknahme sie nicht.
     */
    public function down(): void
    {
        $orphaned = DB::table('kassenbuch_entries')->whereNull('created_by')->count();

        if ($orphaned > 0) {
            throw new RuntimeException(
                "Rücknahme abgebrochen: {$orphaned} Buchung(en) im Kassenbuch gehören zu gelöschten Konten. "
                .'Trage dort zuerst in created_by ein bestehendes Konto ein.'
            );
        }

        Schema::table('kassenbuch_entries', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::table('kassenbuch_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable(false)->change();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
