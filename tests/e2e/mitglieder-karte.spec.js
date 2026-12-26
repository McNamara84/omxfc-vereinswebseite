import { login } from './utils/login.js';
import { expect, test } from './test-support.js';

test.describe('Mitgliederkarte', () => {
    test('member with access sees the map with a readable legend', async ({ page }) => {
        await login(page, 'playwright-reader@example.com');

        await page.goto('/mitglieder/karte');

        await expect(page.getByRole('heading', { level: 1, name: 'Mitgliederkarte' })).toBeVisible();
        const mapRegion = page.locator('[data-member-map]');
        await expect(mapRegion).toHaveAttribute('role', 'region');
        await expect(mapRegion).toHaveAttribute('aria-label', 'Mitgliederkarte');
        await expect(page.locator('#member-map-note')).toBeVisible();
        await expect(mapRegion.locator('.legend')).toHaveCSS('color', 'rgb(31, 41, 55)');
        await expect(mapRegion.locator('.legend')).toHaveCSS('background-color', 'rgb(255, 255, 255)');
    });

    test('member without enough baxx sees preview overlay and earn-cta', async ({ page }) => {
        test.setTimeout(60_000);

        await login(page, 'playwright-map-locked@example.com');

        await page.goto('/mitglieder/karte');

        await expect(page.getByRole('heading', { level: 1, name: 'Mitgliederkarte' })).toBeVisible();
        await expect(page.getByText('Mitgliederkarte freischalten')).toBeVisible();
        await expect(page.locator('[data-member-map]')).toBeVisible();
        await expect(page.getByText(/Dir fehlen aktuell \d+ Baxx/)).toBeVisible();

        const earnBaxxCta = page.getByTestId('member-map-earn-baxx-cta');
        await expect(earnBaxxCta).toBeVisible();
        await expect(earnBaxxCta).toHaveRole('link');
        await expect(earnBaxxCta).toHaveAccessibleName('Zu Baxx verdienen');
        await expect(earnBaxxCta).toHaveAttribute('href', /\/aufgaben$/);
    });
});
