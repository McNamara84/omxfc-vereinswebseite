<?php

declare(strict_types=1);

test('Einschlag bleibt beim Wechsel der Systemdarstellung aktiv', function (): void {
    visit('/', ['waitUntil' => 'domcontentloaded'])
        ->inLightMode()
        ->assertSee('Willkommen')
        ->assertScript('document.documentElement.dataset.theme', 'einschlag')
        ->inDarkMode()
        ->assertScript('document.documentElement.dataset.theme', 'einschlag')
        ->assertScript('document.querySelectorAll("[data-testid=theme-toggle]").length', 0)
        ->assertNoJavaScriptErrors();
});
