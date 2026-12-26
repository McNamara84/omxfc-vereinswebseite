<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Veranstaltung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;

trait FantreffenVipAuthorsTestFixtures
{
    use CreatesUserWithRole;
    use RefreshDatabase;

    protected Veranstaltung $veranstaltung;

    protected function vipAuthorsRoute(): string
    {
        return route('admin.veranstaltungen.vip-authors', ['veranstaltung' => $this->veranstaltung]);
    }

    protected function publicEventRoute(): string
    {
        return route('veranstaltungen.show', ['veranstaltung' => $this->veranstaltung]);
    }
}
