import { login } from './utils/login.js';
import { expect, test } from './test-support.js';

test.describe('Kompendium Admin Dashboard', () => {
    test.beforeEach(async ({ page }) => {
        // Admin-Login
        await login(page, 'info@maddraxikon.com');
    });

    test('admin can access the admin dashboard', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Verwende data-testid für stabile Selektoren
        await page.waitForLoadState('networkidle');
        await expect(page.getByTestId('page-header')).toContainText('Kompendium-Administration');
    });

    test('displays statistics cards correctly', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Prüfe ob Statistik-Karten angezeigt werden
        await expect(page.getByTestId('stats-section')).toBeVisible();
    });

    test('displays upload form', async ({ page }) => {
        await page.goto('/kompendium/admin');

        await expect(page.getByTestId('upload-card')).toBeVisible();
        await expect(page.getByText('Serie (falls nicht automatisch erkannt)')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Hochladen' })).toBeVisible();
    });

    test('shows novels in table', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Prüfe ob die Tabelle existiert
        await expect(page.getByTestId('novels-table')).toBeVisible();

        // Prüfe auf Seeder-Daten - verwende spezifische Zelle
        await expect(page.getByRole('cell', { name: 'Der Gott aus dem Eis', exact: true })).toBeVisible();
    });

    test('can filter by series', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Standard-Tab ist Maddrax - prüfe dass Maddrax-Roman sichtbar ist
        await expect(page.getByRole('cell', { name: 'Der Gott aus dem Eis', exact: true })).toBeVisible();

        // Auf Mission Mars Tab klicken
        await page.getByTestId('tab-missionmars').click();

        // Warten bis Livewire die Mission-Mars-Daten gerendert hat
        await expect(page.getByRole('cell', { name: 'Expedition zum roten Planeten', exact: true })).toBeVisible();

        // Maddrax Romane sollten nicht sichtbar sein
        await expect(page.getByRole('cell', { name: 'Der Gott aus dem Eis', exact: true })).not.toBeVisible();
    });

    test('can filter by status', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Filter auf "indexiert" setzen - verwende data-testid
        const filterSection = page.getByTestId('filter-section');
        await filterSection.getByLabel('Status').selectOption('indexiert');

        // Warten bis Livewire die gefilterten Daten gerendert hat
        await expect(page.getByRole('cell', { name: 'Stadt ohne Hoffnung', exact: true })).toBeVisible();

        // Nicht indexierter Roman sollte nicht sichtbar sein
        await expect(page.getByRole('cell', { name: 'Der Gott aus dem Eis', exact: true })).not.toBeVisible();
    });

    test('can search for novels', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Suche nach einem Roman - verwende data-testid
        await page.getByTestId('search-input').fill('Dämonen');

        // Warten bis Livewire die Suche ausgeführt hat (debounce + Render)
        await expect(page.getByRole('cell', { name: 'Dämonen der Vergangenheit', exact: true })).toBeVisible();

        // Andere Romane sollten nicht sichtbar sein
        await expect(page.getByRole('cell', { name: 'Der Gott aus dem Eis', exact: true })).not.toBeVisible();
    });

    test('shows status badges correctly', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Prüfe ob Status-Badges angezeigt werden
        const table = page.getByTestId('novels-table');

        // Es sollten verschiedene Status-Badges existieren
        await expect(table.getByTestId('roman-status-hochgeladen').first()).toBeVisible();
    });

    test('shows action buttons for novels', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Für hochgeladene Romane sollte der Indexieren-Button sichtbar sein
        await expect(page.getByRole('button', { name: 'Indexieren' }).first()).toBeVisible();
    });

    // Upload-Test auskommentiert da er wegen Livewire-Timing instabil ist
    // Der Upload wird durch PHPUnit Feature-Tests abgedeckt
    test.skip('can upload a new novel file', async ({ page }) => {
        test.setTimeout(30_000);

        await page.goto('/kompendium/admin');

        // Erstelle eine Test-TXT-Datei
        const testFileName = '100 - Playwright Testroman.txt';
        const testContent = 'Dies ist ein Testroman für Playwright E2E-Tests.';

        // Wähle die Serie - verwende das vollständige Label
        await page.getByLabel('Serie (falls nicht automatisch erkannt)').selectOption('maddrax');

        // Lade die Datei hoch
        const fileInput = page.locator('input[type="file"]');
        await fileInput.setInputFiles({
            name: testFileName,
            mimeType: 'text/plain',
            buffer: Buffer.from(testContent),
        });

        // Klicke auf Hochladen
        await page.getByRole('button', { name: 'Hochladen' }).click();

        // Warten bis Livewire den neuen Roman in der Tabelle zeigt
        await expect(page.getByText('Playwright Testroman')).toBeVisible();
    });

    test('shows novels with errors', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Filter auf "fehler" setzen - verwende data-testid
        const filterSection = page.getByTestId('filter-section');
        await filterSection.getByLabel('Status').selectOption('fehler');

        // Warten bis Livewire die Fehler-Romane gerendert hat
        const errorNovelCell = page.getByTestId('novels-table')
            .getByRole('cell')
            .filter({ hasText: 'Fehlerhafter Roman' });
        await expect(errorNovelCell).toBeVisible();
    });

    test('admin link visible on kompendium page', async ({ page }) => {
        await page.goto('/kompendium');

        // Der Admin-Link sollte für Admins sichtbar sein
        await expect(page.getByRole('link', { name: 'Kompendium verwalten' })).toBeVisible();
    });

    test('mass actions buttons are visible', async ({ page }) => {
        await page.goto('/kompendium/admin');

        // Massen-Aktionen sollten sichtbar sein
        await expect(page.getByRole('button', { name: 'Alle indexieren' })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Alle de-indexieren' })).toBeVisible();
    });

    test('requires a password before posting the ZIP export', async ({ page }) => {
        await page.goto('/kompendium/admin');

        const trigger = page.getByTestId('download-all-novels');
        await trigger.click();
        const form = page.getByRole('dialog').locator('form');
        await expect(form).toHaveAttribute('action', /\/kompendium\/admin\/romane\/herunterladen$/);
        await expect(form).toHaveAttribute('method', 'POST');
        await expect(form.locator('input[name="_token"]')).toHaveValue(/.+/);
        await expect(form.getByLabel('Aktuelles Passwort')).toBeFocused();
        await page.keyboard.press('Escape');
        await expect(trigger).toBeFocused();
        await trigger.click();
        await form.getByLabel('Aktuelles Passwort').fill('absichtlich-falsch');
        await form.getByRole('button', { name: 'ZIP herunterladen' }).click();
        await expect(page.getByText('Das eingegebene Passwort ist falsch.')).toBeVisible();
    });
});

test.describe('Kompendium Public Page', () => {
    test('kompendium page requires authentication', async ({ page }) => {
        await page.goto('/kompendium');

        // Kompendium erfordert Login - wird zur Login-Seite weitergeleitet
        await expect(page).toHaveURL(/\/login/);
    });

    test('public page shows no admin link for guests', async ({ page }) => {
        await page.goto('/kompendium');

        // Der Admin-Link sollte für Gäste nicht sichtbar sein
        await expect(page.getByRole('link', { name: 'Kompendium verwalten' })).not.toBeVisible();
    });
});
