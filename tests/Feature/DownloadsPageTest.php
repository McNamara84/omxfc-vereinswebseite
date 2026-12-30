<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Download;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('downloads page shows member context and category sections', function (): void {
    $this->actingMember();
    Download::factory()->create(['title' => 'Bauanleitung A', 'category' => 'Klemmbaustein-Anleitungen', 'description' => 'Anleitung für ein neues Clubprojekt.']);
    $response = $this->withoutVite()->get('/downloads');
    $response->assertOk();
    $response->assertSeeText('Downloads');
    $response->assertSeeText('Download-Bibliothek');
    $response->assertSeeText('Zugriff und Freischaltung');
    $response->assertSeeText('Was du hier findest');
    $response->assertSeeText('Klemmbaustein-Anleitungen');
});

test('downloads page counts files in German', function (): void {
    $this->actingMember();
    Download::factory()->create(['category' => 'Einzeln']);
    Download::factory()->count(2)->create(['category' => 'Doppelt']);
    $this->withoutVite()->get('/downloads')->assertOk()
        ->assertSeeText('1 Datei in diesem Bereich')->assertSeeText('2 Dateien in diesem Bereich');
});
