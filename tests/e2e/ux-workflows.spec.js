import { login as loginWithPassword } from './utils/login.js';
import AxeBuilder from '@axe-core/playwright';
import { clickAndWaitForLivewireUpdate, test, expect } from './test-support.js';
import { createFixture } from './utils/ux-fixture.js';
import { captureViewport } from './utils/ux-screenshots.js';

async function login(page, email, password = 'password') {
    await loginWithPassword(page, email, password);
    await expect(page).toHaveURL(/\/dashboard$/);
}

test('membership validation preserves values and focuses linked server errors', async ({ page }) => {
    await page.goto('/mitglied-werden');
    const form = page.getByTestId('mitglied-werden-form');
    await form.locator('[name=vorname]').fill('Mara');
    await form.getByRole('checkbox', { name: /Satzung/ }).check();
    await expect(page.getByTestId('mitglied-submit')).toBeEnabled();
    // Exercise server-side validation even when the client's required checks are bypassed.
    await form.evaluate(element => { element.noValidate = true; element.requestSubmit(); });
    const summary = page.locator('[data-ux-error-summary]');
    await expect(summary).toBeVisible();
    await expect(summary).toBeFocused();
    await expect(form.locator('[name=vorname]')).toHaveValue('Mara');
    await summary.getByRole('link', { name: 'Nachname ist erforderlich.' }).click();
    await expect(form.locator('[name=nachname]')).toBeFocused();
    const result = await new AxeBuilder({ page }).include('[data-testid="mitglied-werden-form"]').withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(result.violations).toEqual([]);
});

test('profile keeps password fields aligned and confirms a password change', async ({ page }) => {
    test.setTimeout(90_000);
    const { email } = createFixture('password');
    await login(page, email);
    await page.goto('/user/profile');
    const panel = page.locator('[data-tour-profile-key="profile-password"]');
    const current = panel.getByLabel('Aktuelles Passwort', { exact: true });
    const password = panel.getByLabel('Neues Passwort', { exact: true });
    const confirmation = panel.getByLabel('Neues Passwort bestätigen', { exact: true });
    await current.fill('password');
    await password.fill('Beispiel-2027!');
    await confirmation.fill('Beispiel-2557!');
    await page.evaluate(() => document.fonts.ready);

    for (const [width, height] of [[1440, 900], [390, 844], [320, 420]]) {
        await page.setViewportSize({ width, height });
        if (width !== 320) await captureViewport(page, 'passwort', panel);
        for (const field of [current, password, confirmation]) {
            await field.focus();
            await field.scrollIntoViewIfNeeded();
            await expect(field).toBeInViewport({ ratio: 1 });
            const fits = await field.evaluate(input => {
                const frame = input.closest('.input');
                const bounds = frame.getBoundingClientRect();
                const toggle = frame.querySelector('button').getBoundingClientRect();
                const box = input.getBoundingClientRect();
                return box.top >= bounds.top && box.bottom <= bounds.bottom
                    && box.right <= bounds.right && box.left >= toggle.right
                    && toggle.top >= bounds.top && toggle.bottom <= bounds.bottom;
            });
            expect(fits, `${await field.getAttribute('aria-label')} at ${width}px`).toBe(true);
        }
    }

    const toggle = panel.getByRole('button', { name: 'Passwort anzeigen' }).nth(1);
    await toggle.press('Enter');
    await expect(password).toHaveAttribute('type', 'text');
    await panel.getByRole('button', { name: 'Passwort verbergen' }).press('Enter');
    await expect(password).toHaveAttribute('type', 'password');
    const save = panel.getByRole('button', { name: 'Speichern' });
    await clickAndWaitForLivewireUpdate(page, save);
    await expect(password).toHaveAttribute('aria-invalid', 'true');
    await expect(panel.locator('#password-error')).toContainText(/\S/);
    await confirmation.fill('Beispiel-2027!');
    await clickAndWaitForLivewireUpdate(page, save);
    await expect(password).toHaveAttribute('aria-invalid', 'false');
    for (const field of [current, password, confirmation]) await expect(field).toBeEmpty();
    // The change is only complete if the new password works in a fresh session.
    await page.context().clearCookies();
    await login(page, email, 'Beispiel-2027!');
});

test('review editing protects unsaved text and saves without an extra leave prompt', async ({ page }) => {
    const fixture = createFixture('review');
    await login(page, fixture.email);
    await page.goto(`/rezensionen/${fixture.bookId}/erstellen`);
    const form = page.locator('form[data-guard-dirty]');
    await expect(form).toBeVisible();
    await form.getByRole('textbox', { name: 'Rezensionstitel', exact: true }).fill('Eine Reise durch die Welt von Maddrax');
    const text = 'Dieser Roman bietet eine spannende Geschichte und interessante Figuren. Besonders überzeugend sind die Atmosphäre und die überraschenden Wendungen, die zum Weiterlesen einladen.';
    await page.getByTestId('review-markdown-input').fill(text);
    const cancelDialog = page.waitForEvent('dialog');
    const cancelClick = form.getByRole('link', { name: 'Abbrechen', exact: true }).click();
    const dialog = await cancelDialog;
    expect(dialog.type()).toBe('confirm');
    await dialog.dismiss();
    await cancelClick;
    await expect(page).toHaveURL(/\/erstellen$/);
    await expect(page.getByTestId('review-markdown-input')).toHaveValue(text);
    const dialogs = [];
    page.on('dialog', async dialog => { dialogs.push(dialog.message()); await dialog.accept(); });
    await form.getByRole('button', { name: 'Rezension absenden', exact: true }).click();
    await expect(page).toHaveURL(new RegExp(`/rezensionen/${fixture.bookId}$`));
    await expect(page.getByText('Eine Reise durch die Welt von Maddrax', { exact: true })).toBeVisible();
    expect(dialogs).toEqual([]);
    await page.locator('label[for^="comment-content-"]').click();
    await expect(page.locator('textarea[id^="comment-content-"]')).toBeFocused();
});

test('governance can reach pending challenges and confirm a completion', async ({ page }) => {
    const fixture = createFixture('challenge');
    await login(page, 'ux-vorstand@example.com');
    await page.getByTestId('dashboard-task-verification').click();
    await expect(page).toHaveURL(/filter=pending/);
    const row = page.getByRole('row').filter({ hasText: fixture.todoTitle });
    await expect(row).toHaveCount(1);
    const button = row.getByRole('button', { name: 'Abschluss bestätigen und Baxx vergeben', exact: true });
    await expect(button).toBeVisible();
    page.once('dialog', dialog => dialog.dismiss());
    await button.click();
    await expect(row).toBeVisible();
    page.once('dialog', dialog => dialog.accept());
    await button.click();
    await expect(row).toHaveCount(0);
    await expect(page).toHaveURL(/filter=pending/);
});

test('mobile dashboard tasks precede statistics and anchor opens governance details', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page, 'ux-admin@example.com');
    await expect(page.locator('#dashboard-applicants')).not.toHaveAttribute('open');
    await page.getByTestId('dashboard-task-applicants').click();
    await expect(page.locator('#dashboard-applicants')).toHaveAttribute('open');
    await expect(page.locator('#dashboard-applicants')).toBeFocused();
    await expect(page.getByTestId('dashboard-applicants-panel')).toBeVisible();
});
