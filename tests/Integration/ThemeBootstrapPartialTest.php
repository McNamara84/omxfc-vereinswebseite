<?php

declare(strict_types=1);

namespace Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\Support\PhpunitMetadata;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('public and guest layouts render the final palette in the initial response', function (string $url): void {
    $this->withoutVite()->get($url)->assertOk()
        ->assertSee('data-theme="einschlag"', false)
        ->assertDontSee('mary-theme')
        ->assertDontSee('prefers-color-scheme')
        ->assertDontSee('theme-toggle');
})->with(['/', '/mitglied-werden', '/login']);

PhpunitMetadata::onFile(__FILE__, CoversNothing::class);
