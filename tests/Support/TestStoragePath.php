<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\ParallelTesting;

/**
 * Mehrere Testdateien legen sich ein eigenes Storage-Verzeichnis an und löschen
 * es danach. Bei parallelen Läufen braucht jeder Prozess dafür ein eigenes.
 */
final class TestStoragePath
{
    public static function forProcess(): string
    {
        $token = ParallelTesting::token();

        return base_path('storage/testing'.($token ? '-'.$token : ''));
    }
}
