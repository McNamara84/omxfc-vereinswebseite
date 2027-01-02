import AxeBuilder from '@axe-core/playwright';
import { test, expect } from './test-support.js';
import { login } from './utils/login.js';

test('the map overview fits every width and opens the earth', async ({ page }, testInfo) => {
    await login(page, 'playwright-member@example.com');
    await page.goto('/karten');
    const maps = page.getByTestId('karten').getByRole('listitem');
    await expect(maps).toHaveCount(4);
    await expect(maps.getByText('Folgt', { exact: true })).toHaveCount(3);
    await expect(page.getByRole('link', { name: 'Karten', exact: true }).first()).toHaveAttribute('aria-current', 'page');

    for (const width of [320, 390, 768, 1280]) {
        await page.setViewportSize({ width, height: 900 });
        await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width}px`).toBe(true);
        await page.screenshot({ path: testInfo.outputPath(`karten-${width}.png`), fullPage: true });
    }
    const { violations } = await new AxeBuilder({ page }).include('.karten').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    expect(violations).toEqual([]);

    // Auch ein Klick auf das Bild öffnet die Karte.
    await maps.first().click({ position: { x: 40, y: 40 } });
    await expect(page).toHaveURL(/\/karten\/erde$/);
});
