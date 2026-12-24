<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Activity;
use App\Models\User;

test('zeigt die Kommandozentrale responsiv und lädt den feed automatisch nach', function (): void {
    $member = $this->actingMember(Role::Mitglied, [
        'email_verified_at' => now(),
        'vorname' => 'Mara',
    ]);

    foreach (range(1, 18) as $minutesAgo) {
        Activity::query()->create([
            'user_id' => $member->id,
            'subject_type' => User::class,
            'subject_id' => $member->id,
            'action' => 'member_approved',
            'created_at' => now()->subMinutes($minutesAgo),
            'updated_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    $page = visit('/', ['waitUntil' => 'domcontentloaded'])
        ->inLightMode()
        ->resize(1440, 1000)
        ->assertSee('Kommandozentrale')
        ->assertPathIs('/dashboard')
        ->assertSee('Wudan zum Gruße, Mara!')
        ->assertSee('Zu erledigen')
        ->assertSee('Deine Baxx')
        ->assertSee('Vereinszahlen')
        ->assertScript('document.querySelectorAll("[data-testid=dashboard-quick-actions], [data-testid=dashboard-metric-next-reward]").length', 0)
        ->assertVisible('[data-testid="dashboard-tasks"]')
        ->assertVisible('[data-testid="dashboard-metric-group-important"]')
        ->assertVisible('[data-testid="dashboard-metric-group-wallet"]')
        ->assertVisible('[data-testid="dashboard-metric-group-community"]')
        ->assertVisible('[data-testid="activity-filters"]')
        ->assertVisible('[data-dashboard-feed-load-more]')
        ->assertScript('document.querySelectorAll("[data-testid^=dashboard-metric-]:not([data-testid^=dashboard-metric-group-])").length', 11)
        ->assertScript('Boolean(document.querySelector("[data-testid=dashboard-tasks]").compareDocumentPosition(document.querySelector("[data-testid=dashboard-metric-group-important]")) & Node.DOCUMENT_POSITION_FOLLOWING)', true)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavaScriptErrors()
        ->screenshot(true, 'dashboard-redesign-desktop');

    $page->script('document.querySelector("[data-dashboard-feed-sentinel]")?.scrollIntoView({ block: "center" })');
    $page->assertSee('Ende des Aktivitätsverlaufs')
        ->assertScript('document.querySelectorAll("[data-testid=dashboard-activity]").length', 18)
        ->assertNoJavaScriptErrors();

    $page->resize(390, 844)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertVisible('[data-testid="dashboard-metric-group-important"]')
        ->assertVisible('[data-testid="activity-filters"]')
        ->assertNoJavaScriptErrors()
        ->screenshot(true, 'dashboard-redesign-mobile');
});
