import { test, expect } from './test-support.js';

test('footer version links to the Changelog page', async ({ page }) => {
  await page.goto('/');
  const version = page.getByRole('contentinfo').getByRole('link', { name: /^Version \d+\.\d+\.\d+ – Changelog$/ });
  await expect(version).toHaveText(/^Version \d+\.\d+\.\d+$/);
  await version.click();
  await expect(page).toHaveURL(/\/changelog$/);
  await expect(page.getByRole('heading', { level: 1, name: 'Changelog' })).toBeVisible();
});
