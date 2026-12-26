import { test, expect } from './test-support.js';

for (const width of [390, 1440]) {
  test('the local agenda never contacts Google before following the external link at ' + width + 'px', async ({ page }) => {
    const external = [];
    await page.route(/^https?:\/\/(?:[^/]+\.)?(?:google\.com|googleapis\.com|gstatic\.com|googleusercontent\.com)\//, route => {
      external.push(route.request().url());
      return route.abort();
    });
    await page.setViewportSize({ width, height: 900 });
    await page.goto('/termine');
    await expect(page.getByRole('heading', { name: 'Vereinskalender' })).toBeVisible();
    const link = page.getByRole('link', { name: 'In Google Kalender öffnen' });
    await expect(link).toHaveAttribute('href', /^https:\/\/calendar\.google\.com\/calendar\/embed\?src=[a-f0-9]+%40group\.calendar\.google\.com&ctz=Europe%2FBerlin$/);
    await expect(link).toHaveAttribute('rel', /noreferrer/);
    await expect(page.locator('iframe')).toHaveCount(0);
    await expect(page.locator('.mx-calendar a[href$="/datenschutz#termine"]')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await page.setViewportSize({ width: width === 390 ? 1440 : 390, height: 900 });
    await link.scrollIntoViewIfNeeded();
    expect(external).toEqual([]);
  });
}
