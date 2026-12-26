<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('termine page offers only an external calendar link', function (): void {
    $this->get('/termine')->assertOk()->assertDontSee('<iframe', false)
        ->assertSee('href="https://calendar.google.com/calendar/embed?src=', false);
});

test('changelog page contains release notes container', function (): void {
    $this->get('/changelog')->assertOk()->assertSeeLivewire('changelog');
});
