import AxeBuilder from '@axe-core/playwright';
import { test, expect } from './test-support.js';
import { fixture, login } from './utils/feature-lifecycle.js';

test('a closed section loads its novels when it is opened with the keyboard', async ({ page }) => {
    await login(page, fixture().email);
    await page.goto('/rezensionen');
    const sections = page.getByTestId('rezensionen-abschnitt');
    // Der neueste Zyklus ist offen, der nächste Abschnitt noch leer.
    await expect(sections.nth(0).getByRole('checkbox')).toBeChecked();
    await expect(sections.nth(0).locator('a[href*="/rezensionen/"]').first()).toBeVisible();
    const older = sections.nth(1);
    await expect(older.locator('a[href*="/rezensionen/"]')).toHaveCount(0);

    const toggle = older.getByRole('checkbox');
    for (let count = 0; count < 200 && !await toggle.evaluate(input => input === document.activeElement); count++) {
        await page.keyboard.press('Tab');
    }
    await expect(toggle).toBeFocused();
    await page.keyboard.press('Space');
    await expect(older.locator('a[href*="/rezensionen/"]').first()).toBeVisible();
    await expect(toggle).toBeChecked();
    await expect(toggle).toBeFocused();
    await expect(older.getByRole('status')).toHaveCount(0);

    const result = await new AxeBuilder({ page }).include('#main-content').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(result.violations).toEqual([]);
});
