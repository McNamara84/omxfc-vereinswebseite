<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mond, Mars und Novis bekommen später eigene Belohnungen. Der Grundzugang zur Erde
 * heißt deshalb „Karte der Erde“. Der Slug bleibt, weil alle Freischaltungen an ihm hängen.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('rewards')->where('slug', 'maddraxiversum')
            ->update(['title' => 'Karte der Erde', 'updated_at' => now()]);
        $this->replaceInExtensions('Grundzugang zum Maddraxiversum', 'Grundzugang zur Karte der Erde');
    }

    public function down(): void
    {
        DB::table('rewards')->where('slug', 'maddraxiversum')->where('title', 'Karte der Erde')
            ->update(['title' => 'Maddraxiversum', 'updated_at' => now()]);
        $this->replaceInExtensions('Grundzugang zur Karte der Erde', 'Grundzugang zum Maddraxiversum');
    }

    private function replaceInExtensions(string $from, string $to): void
    {
        $extensions = DB::table('rewards')->where('slug', 'like', 'maddraxiversum-%')
            ->where('description', 'like', "%{$from}%")->get(['id', 'description']);
        foreach ($extensions as $extension) {
            DB::table('rewards')->where('id', $extension->id)->update([
                'description' => str_replace($from, $to, $extension->description),
                'updated_at' => now(),
            ]);
        }
    }
};
