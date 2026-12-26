import { test, expect } from './test-support.js';

test('datenschutz page has data protection contact email', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/datenschutz');
  await expect(page).toHaveURL(/\/datenschutz$/);
  const link = page.getByRole('link', { name: 'vorstand@maddrax-fanclub.de' });
  await expect(link).toHaveAttribute('href', 'mailto:vorstand@maddrax-fanclub.de');
  await expect(page.locator('#hosting')).toContainText('Emmy-Noether-Straße 10, 76131 Karlsruhe');
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
});

test('the AG privacy link opens the correct section without losing the message', async ({ page }) => {
  await page.goto('/arbeitsgruppen');
  await page.getByRole('link', { name: /Kontakt zur Arbeitsgruppe/ }).first().click();
  const form = page.getByTestId('ag-contact-form');
  const message = form.locator('textarea');
  await message.fill('Nachricht vor dem Lesen');
  const privacy = form.getByRole('link', { name: /Datenschutzerklärung/ });
  const [notice] = await Promise.all([page.waitForEvent('popup'), privacy.click()]);
  await expect(notice).toHaveURL(/\/datenschutz#ag-kontakt$/);
  await expect(notice.locator('#ag-kontakt')).toBeInViewport();
  await notice.close();
  await expect(message).toHaveValue('Nachricht vor dem Lesen');
});

async function login(page, email) {
  await page.goto('/login');
  await page.locator('[name=email]').fill(email);
  await page.locator('[name=password]').fill('password');
  await page.locator('[name=password]').press('Enter');
  await expect(page).toHaveURL(/\/dashboard$/);
  await expect(page.locator('[data-dashboard-activity-feed]:not([aria-busy="true"])')).toBeAttached();
}

test('the Kompendium search explains the daily counters before a search', async ({ page }) => {
  await login(page, 'playwright-kompendium@example.com');
  await page.goto('/kompendium');
  await expect(page.getByTestId('kompendium-search')).toHaveAccessibleDescription(/weder deinen Suchtext noch deine Konto-ID/);
  const link = page.locator('#kompendium-search-privacy a');
  const [notice] = await Promise.all([page.waitForEvent('popup'), link.click()]);
  await expect(notice).toHaveURL(/\/datenschutz#kompendium$/);
  await expect(notice.locator('#kompendium')).toContainText('Die Suchstatistik speichert ausschließlich Tageszähler');
  await notice.close();
});

test('admin charts work without a member selector or individual visit data', async ({ page }) => {
  await login(page, 'ux-admin@example.com');
  await page.goto('/admin/statistiken');
  await expect(page.locator('#admin-charts-config')).toHaveAttribute('data-initialized', 'true');
  await expect(page.locator('#userSelect, #userVisitsChart, [data-user-visit-data]')).toHaveCount(0);
  const weekdays = page.getByLabel('Wochentag auswählen');
  await weekdays.selectOption({ label: 'Mittwoch' });
  await expect(weekdays).toHaveValue('2');
  await expect(page.locator('#hourlyVisitsWeekdayChart')).toBeVisible();
});

test('the Kompendium dashboard offers aggregate filters only', async ({ page }) => {
  await login(page, 'ux-admin@example.com');
  await page.goto('/kompendium/admin/suchstatistik');
  const dashboard = page.getByTestId('kompendium-search-statistics-dashboard');
  await expect(dashboard).toBeVisible();
  await expect(dashboard.getByText('Die Statistik enthält keine Suchtexte oder Kontodaten.', { exact: false })).toBeVisible();
  await expect(dashboard.getByTestId('search-statistics-user')).toHaveCount(0);
  await expect(dashboard.getByTestId('search-statistics-term')).toHaveCount(0);
  const outcome = dashboard.getByTestId('search-statistics-outcome');
  await outcome.selectOption({ label: 'Ohne Treffer' });
  await expect(outcome).toHaveValue('empty');
  await dashboard.getByRole('button', { name: 'Filter zurücksetzen' }).click();
  await expect(outcome).toHaveValue('');
});
