import AxeBuilder from '@axe-core/playwright';
import { test, expect } from './test-support.js';

async function login(page, role) {
    await page.goto('/login');
    await page.locator('[name=email]').fill(`ux-${role}@example.com`);
    await page.locator('[name=password]').fill('password');
    await page.locator('[name=password]').press('Enter');
    await expect(page.getByTestId('dashboard-tasks')).toBeVisible();
    await expect(page.locator('[data-dashboard-activity-feed]:not([aria-busy="true"])')).toBeAttached({ timeout: 30_000 });
}

async function checkWidths(page, widths) {
    for (const width of widths) {
        await page.setViewportSize({ width, height: width < 600 ? 844 : 900 });
        await expect.poll(() => page.evaluate(expected => innerWidth === expected
            && document.documentElement.scrollWidth <= innerWidth, width),
        { message: `${page.url()} at ${width}px` }).toBe(true);
    }
}

test('management opens from the member menu and supports keyboard review without changing the application', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, 'admin');
    await page.getByTestId('member-sidebar-navigation').getByRole('link', { name: 'Verwaltung', exact: true }).click();
    const main = page.locator('#main-content');
    await expect(main.getByRole('heading', { name: 'Verwaltung', exact: true })).toBeVisible();
    await expect(main.getByRole('link', { name: /^Kassenbuch\b/ })).toBeVisible();
    const results = await new AxeBuilder({ page }).include('#main-content')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.map(item => [item.id, item.nodes.map(node => node.target)])).toEqual([]);
    if (process.env.UX_CAPTURE_SCREENSHOTS === '1') {
        await page.evaluate(() => document.fonts.ready);
        await page.mouse.move(0, 0);
        for (const [width, height] of [[1440, 900], [390, 844]]) {
            await page.setViewportSize({ width, height });
            await page.screenshot({ path: `docs/UX-Screenshots/verwaltung-${width}.png`, animations: 'disabled' });
        }
    }
    await checkWidths(page, [1440, 1280, 1279, 1024, 1023, 768, 720, 390, 320]);
    await main.getByRole('link', { name: /Mitgliedsanträge/ }).click();
    await expect(page).toHaveURL(/\/verwaltung\/mitgliedsantraege$/);
    const application = main.locator('details').filter({ hasText: 'Playwright Anwärter' }).first();
    await application.locator('summary').press('Enter');
    for (const action of ['Ablehnen', 'Annehmen']) {
        const button = application.getByRole('button', { name: action, exact: true });
        await button.press('Enter');
        const dialog = application.getByRole('dialog');
        await expect(dialog.getByRole('button', { name: 'Abbrechen' })).toBeFocused();
        await checkWidths(page, [390, 320]);
        await page.keyboard.press('Escape');
        await expect(dialog).toHaveCount(0);
        await expect(button).toBeFocused();
    }
    await page.reload();
    await expect(application).toBeVisible();
    await main.getByRole('navigation', { name: 'Am Seitenende' }).getByText('Verwaltung').click();
    await expect(main.getByRole('link', { name: /Mitgliedsanträge/ })).toBeVisible();
});

test('newsletter preview renders user content as text and cancellation sends nothing', async ({ page }) => {
    test.setTimeout(90_000);
    await login(page, 'vorstand');
    await page.goto('/verwaltung');
    const main = page.locator('#main-content');
    await main.getByRole('link', { name: 'Newsletter versenden' }).click();
    await expect(page).toHaveURL(/\/newsletter\/versenden$/);
    const sent = [];
    await page.route('**/newsletter/**', async route => {
        if (route.request().method() === 'POST') {
            sent.push(route.request().url());
            return route.abort();
        }
        await route.continue();
    });
    await expect(main.locator('dialog[x-ref=preview]')).toBeHidden();
    await main.locator('[name=subject]').fill('Neues aus Waashton');
    await main.locator('#topic-title-0').fill('Nächstes Treffen');
    await main.locator('#topic-content-0').fill('<strong>Rückblick</strong>');
    await main.getByRole('button', { name: 'Vorschau', exact: true }).click();
    const dialog = main.getByRole('dialog');
    await expect(dialog).toContainText('Neues aus Waashton');
    await expect(dialog).toContainText('<strong>Rückblick</strong>');
    await expect(dialog.getByRole('button', { name: 'Ja, versenden' })).toHaveCount(0);
    await checkWidths(page, [1440, 390, 320]);
    await page.keyboard.press('Escape');
    await main.getByRole('button', { name: 'Versenden', exact: true }).click();
    await expect(dialog.getByRole('button', { name: 'Ja, versenden' })).toBeVisible();
    await dialog.getByRole('button', { name: 'Abbrechen' }).click();
    await expect(main.locator('#topic-title-0')).toHaveValue('Nächstes Treffen');
    expect(sent).toEqual([]);
});

test('finance, event and archive tools fit mobile and tablet widths', async ({ page }) => {
    test.setTimeout(120_000);
    await login(page, 'admin');
    for (const path of ['/kassenbuch', '/admin/statistiken', '/admin/veranstaltungen', '/kompendium/admin', '/kompendium/admin/suchstatistik']) {
        const response = await page.goto(path);
        expect(response.ok(), path).toBe(true);
        await expect(page.locator('#main-content.mx-management h1')).toBeVisible();
        await checkWidths(page, [1440, 1280, 1024, 768, 390, 320]);
    }
});
