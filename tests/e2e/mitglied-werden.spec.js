import { test, expect } from './test-support.js';
import { gotoMitgliedWerden } from './utils/mitglied-werden.js';
import { createFixture } from './utils/ux-fixture.js';

for (const width of [390, 1440]) {
  test(`membership review, correction and submission at ${width}px`, async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width, height: width === 390 ? 844 : 900 });
    await gotoMitgliedWerden(page);
    await expect(page).toHaveURL(/\/mitglied-werden$/);
    const privacy = page.getByTestId('mitglied-werden-form').getByRole('link', { name: /Datenschutzerklärung/ });
    await expect(privacy).toHaveAttribute('href', /\/datenschutz#mitgliedsantrag$/);
    await expect(privacy).toHaveAttribute('target', '_blank');
    await page.locator('input[name="vorname"]').fill('Max');
    await page.locator('input[name="nachname"]').fill('Mustermann');
    await page.locator('input[name="strasse"]').fill('Musterstraße');
    await page.locator('input[name="hausnummer"]').fill('1');
    await page.locator('input[name="plz"]').fill('12345');
    await page.locator('input[name="stadt"]').fill('Berlin');
    await page.locator('select[name="land"]').selectOption('Deutschland');
    const email = `antrag-${Date.now()}-${width}@example.com`;
    await page.locator('input[name="mail"]').fill(email);
    await page.locator('input[name="passwort"]').fill('Passwort1');
    await page.locator('input[name="passwort_confirmation"]').fill('Passwort1');
    const submitButton = page.getByRole('button', { name: 'Antrag prüfen' });
    await expect(submitButton).toBeDisabled();
    await page.getByRole('checkbox', { name: /Satzung/ }).check();
    await expect(submitButton).toBeEnabled();
    await submitButton.click();
    const review = page.getByRole('heading', { name: 'Antrag abschicken' });
    await expect(review).toBeVisible();
    await expect(review).toBeFocused();
    await expect(privacy).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await expect(page.getByText('Max Mustermann')).toBeVisible();
    await expect(page.locator('input[type="password"]')).toHaveCount(0);
    await page.getByRole('button', { name: 'Angaben ändern' }).click();
    await expect(page.locator('[name="stadt"]')).toHaveValue('Berlin');
    await page.locator('[name="stadt"]').fill('Aachen');
    await expect(page.locator('[name="passwort"]')).toBeEmpty();
    await page.locator('[name="passwort"]').fill('Passwort1');
    await page.locator('[name="passwort_confirmation"]').fill('Passwort1');
    await submitButton.click();
    await expect(review).toBeVisible();
    await expect(page.getByText('12345 Aachen')).toBeVisible();
    await page.getByRole('button', { name: 'Antrag absenden' }).click();
    await expect(page).toHaveURL(/\/mitglied-werden\/erfolgreich$/);
    await expect(page.getByText('Prüfe dein Postfach')).toBeVisible();

    const origin = new URL(page.url());
    const { url } = createFixture('verification', email, origin.port);
    const link = new URL(url);
    expect(link.origin).toBe(origin.origin);
    const incomplete = await page.goto(link.pathname);
    expect(incomplete.status()).toBe(403);
    await expect(page.getByRole('heading', { level: 1, name: 'Link ungültig' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Zum Kontakt', exact: true })).toBeVisible();

    await page.goto(url);
    await expect(page).toHaveURL(/\/mitglied-werden\/bestaetigt$/);
    await expect(page.getByRole('heading', { level: 1, name: 'E-Mail bestätigt' })).toBeVisible();
    await page.reload();
    await expect(page.getByTestId('member-sidebar-navigation')).toHaveCount(0);
  });
}
