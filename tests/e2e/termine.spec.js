import { test, expect } from './test-support.js';

test('termine page contains link to Google Kalender', async ({ page }) => {
  await page.goto('/termine');
  await expect(page).toHaveURL(/\/termine$/);
  const link = page.getByRole('link', { name: 'Google Kalender' });
  await expect(link).toHaveAttribute('href', /https?:\/\/calendar\.google\.com/);
});

test('calendar switches layouts and keeps its fallback link when the embed is blocked', async ({ page }) => {
  await page.route('https://calendar.google.com/**', route => route.abort());
  await page.setViewportSize({ width: 1280, height: 800 });
  await page.goto('/termine');
  const calendar = page.locator('iframe[title="Vereinskalender des OMXFC"]');
  await expect(calendar).toHaveAttribute('src', /calendar\.google\.com/);
  await expect(calendar).not.toHaveAttribute('src', /mode=AGENDA/);
  await page.setViewportSize({ width: 375, height: 812 });
  await expect(calendar).toHaveAttribute('src', /mode=AGENDA/);
  await expect(page.getByRole('link', { name: /In Google Kalender öffnen/ })).toBeVisible();
});
