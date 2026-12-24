import { test, expect } from './test-support.js';
import AxeBuilder from '@axe-core/playwright';

const analyzeContrast = async (page) =>
  new AxeBuilder({ page })
    .include('main')
    .withTags(['cat.color'])
    .withRules(['color-contrast'])
    .analyze();

for (const colorScheme of ['light', 'dark']) {
  test(`Einschlag ignores old preferences and OS changes from ${colorScheme}`, async ({ page }) => {
    await page.emulateMedia({ colorScheme });
    await page.addInitScript(() => {
      localStorage.setItem('mary-theme', JSON.stringify('caramellatte'));
      localStorage.setItem('omxfc-theme-explicit', '1');
    });
    await page.goto('/');
    const root = page.locator('html');
    await expect(root).toHaveAttribute('data-theme', 'einschlag');
    await expect(page.getByTestId('theme-toggle')).toHaveCount(0);
    const background = await root.evaluate(el => getComputedStyle(el).backgroundColor);
    await page.emulateMedia({ colorScheme: colorScheme === 'light' ? 'dark' : 'light' });
    await page.locator('main a[href$="/mitglied-werden"]').first().click();
    await expect(page).toHaveURL(/\/mitglied-werden$/);
    await expect(root).toHaveAttribute('data-theme', 'einschlag');
    await expect(root).toHaveCSS('background-color', background);
    await expect(page.getByTestId('theme-toggle')).toHaveCount(0);
  });
}

test('contrast on the public landing and application pages', async ({ page }) => {
  test.setTimeout(60_000);
  for (const path of ['/', '/verein', '/baxx', '/kontakt', '/mitglied-werden']) {
    await page.goto(path);
    const results = await analyzeContrast(page);
    expect.soft(results.violations, path).toEqual([]);
  }
});
