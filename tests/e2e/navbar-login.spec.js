import { test, expect } from './test-support.js';

test('navbar shows login link for guests', async ({ page }) => {
  await page.goto('/');
  const link = page.getByRole('navigation', { name: 'Hauptnavigation' }).getByRole('link', { name: /Anmelden|Login/ });
  await expect(link).toHaveAttribute('href', /\/login$/);
});

test('login keeps validation feedback, password recovery and the return to login reachable', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 812 });
  await page.goto('/login');
  await page.getByTestId('login-email').fill('access-check@example.com');
  await page.getByTestId('login-password').fill('wrong-password');
  await page.getByTestId('login-submit').click();
  await expect(page.getByTestId('login-card')).toContainText('Es gibt ein Problem bei der Anmeldung.');
  await page.getByTestId('login-forgot-password').click();
  await expect(page.getByTestId('forgot-password-email')).toBeVisible();
  await page.getByRole('link', { name: 'Zum Login' }).click();
  await expect(page.getByRole('heading', { name: 'Anmelden', level: 1 })).toBeVisible();
  await expect(page.getByTestId('login-password')).toHaveValue('');
});
