import { test, expect } from './test-support.js';

test('navbar shows login link for guests', async ({ page }) => {
  await page.goto('/');
  const link = page.getByRole('navigation', { name: 'Hauptnavigation' }).getByRole('link', { name: /Anmelden|Login/ });
  await expect(link).toHaveAttribute('href', /\/login$/);
});
