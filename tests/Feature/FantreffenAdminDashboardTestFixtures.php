<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Veranstaltung;
use App\Models\VeranstaltungsMerchartikel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait FantreffenAdminDashboardTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    protected Veranstaltung $veranstaltung;

    protected function dashboardRoute(): string
    {
        return route('admin.veranstaltungen.anmeldungen', ['veranstaltung' => $this->veranstaltung]);
    }

    protected function createMerchartikel(string $bezeichnung = 'T-Shirt', float $preis = 25.0, array $varianten = []): VeranstaltungsMerchartikel
    {
        $artikel = $this->veranstaltung->merchartikel()->create(['bezeichnung' => $bezeichnung, 'preis' => $preis, 'sort_order' => 0, 'is_active' => true]);
        foreach ($varianten as $index => $variante) {
            $artikel->varianten()->create(['bezeichnung' => $variante, 'sort_order' => $index, 'is_active' => true]);
        }

        return $artikel;
    }
}
