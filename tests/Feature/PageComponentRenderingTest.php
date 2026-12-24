<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('public page component only renders a surface when requested', function (): void {
    $plain = Blade::render('<x-public-page>Inhalt</x-public-page>');
    $surface = Blade::render('<x-public-page surface>Inhalt</x-public-page>');

    expect($plain)->toContain('max-w-6xl', 'Inhalt')->not->toContain('bg-base-100')
        ->and($surface)->toContain('max-w-6xl', 'bg-base-100', 'Inhalt');
});

test('member page component renders with its default width', function (): void {
    expect(Blade::render('<x-member-page>Inhalt</x-member-page>'))
        ->toContain('max-w-7xl', 'Inhalt');
});

test('chronik renders the timeline inside the public page frame', function (): void {
    $response = $this->get('/chronik')->assertOk();
    $page = new Crawler($response->getContent());

    expect($page->filter('main#main-content .mx-frame.mx-timeline'))->toHaveCount(1);
});

test('dashboard renders the command center inside the member layout', function (): void {
    $team = Team::membersTeam();
    $user = User::factory()->create(['current_team_id' => $team->id]);
    $team->users()->attach($user, ['role' => Role::Mitglied->value]);
    $response = $this->actingAs($user)->get('/dashboard')->assertOk();
    $page = new Crawler($response->getContent());

    expect($page->filter('#main-content .mx-command-hero h1'))->toHaveCount(1)
        ->and($page->filter('#main-content .mx-command-grid'))->toHaveCount(1);
});
