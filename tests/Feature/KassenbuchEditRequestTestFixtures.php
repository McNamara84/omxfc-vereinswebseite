<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KassenbuchEntryType;
use App\Models\KassenbuchEntry;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait KassenbuchEditRequestTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    private Team $team;

    private function createKassenbuchEntry(User $creator, float $betrag = 50.0): KassenbuchEntry
    {
        return KassenbuchEntry::create(['team_id' => $this->team->id, 'created_by' => $creator->id, 'buchungsdatum' => now(), 'betrag' => $betrag, 'beschreibung' => 'Test-Eintrag', 'typ' => KassenbuchEntryType::Einnahme->value]);
    }
}
