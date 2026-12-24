import { test, expect } from './test-support.js';
import { gotoMitgliedWerden } from './utils/mitglied-werden.js';

for (const width of [390, 1440]) {
  test(`membership review, correction and submission at ${width}px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 900 });
    await gotoMitgliedWerden(page);
    await expect(page).toHaveURL(/\/mitglied-werden$/);
    await page.locator('input[name="vorname"]').fill('Max');
    await page.locator('input[name="nachname"]').fill('Mustermann');
    await page.locator('input[name="strasse"]').fill('Musterstraße');
    await page.locator('input[name="hausnummer"]').fill('1');
    await page.locator('input[name="plz"]').fill('12345');
    await page.locator('input[name="stadt"]').fill('Berlin');
    await page.locator('select[name="land"]').selectOption('Deutschland');
    await page.locator('input[name="mail"]').fill(`antrag-${Date.now()}@example.com`);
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
  });
}
