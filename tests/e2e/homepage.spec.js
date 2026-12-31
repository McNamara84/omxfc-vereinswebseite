import { test, expect } from './test-support.js';

test('homepage shows MADDRAX Fanclub title', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveTitle(/MADDRAX Fanclub/);
});

const currentYear = Number(new Intl.DateTimeFormat('en', { timeZone: 'Europe/Berlin', year: 'numeric' }).format(new Date()));
const storyYear = String(currentYear + 530);

test('the hero switches years without moving its call to action and respects reduced motion', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/');
    const hero = page.getByRole('heading', { name: 'Willkommen im Jahr ' + storyYear, level: 1 });
    const year = hero.locator('.mx-year');
    const pause = hero.getByRole('checkbox', { name: 'Jahreswechsel anhalten' });
    const measure = time => year.evaluate((element, milliseconds) => {
        const digits = [...element.querySelectorAll('span')];
        for (const digit of digits) {
            const change = digit.getAnimations().find(animation => animation.animationName === 'mx-year-swap');
            change.pause();
            change.currentTime = milliseconds;
        }
        return {
            visible: digits.find(digit => getComputedStyle(digit).opacity === '1')?.textContent,
            top: document.querySelector('.mx-hero-actions').getBoundingClientRect().top,
        };
    }, time);

    // The shared browser fixture shortens all animations to one frame.
    await page.locator('#playwright-disable-motion').evaluate(style => style.remove());
    await page.evaluate(() => document.fonts.ready);
    const start = await measure(1000);
    expect(start.visible).toBe(storyYear);
    expect(await measure(5000)).toEqual({ visible: String(currentYear), top: start.top });
    expect(await measure(9000)).toEqual(start);
    await pause.focus();
    await page.keyboard.press('Space');
    await expect(pause).toBeChecked();
    await expect(year.locator('span').first()).toHaveCSS('opacity', '1');
    await page.keyboard.press('Space');
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expect(pause).toBeHidden();
    await expect(year.locator('span').first()).toHaveCSS('animation-name', 'none');
    await expect(year.locator('span').last()).toHaveCSS('opacity', '0');
});

test('the six Baxx cards open accessible previews and return focus to the card', async ({ page }) => {
    await page.goto('/');
    await page.waitForFunction(() => window.Alpine !== undefined);
    const section = page.locator('#baxx');
    const cards = section.locator('article');
    const dialog = page.getByRole('dialog');
    await expect(cards).toHaveCount(6);

    for (const card of await cards.all()) {
        const link = card.getByRole('link');
        await link.focus();
        await page.keyboard.press('Enter');
        await expect(dialog).toHaveAccessibleName(new RegExp(await link.textContent(), 'i'));
        await expect(dialog.getByRole('button', { name: /schließen/i })).toBeFocused();
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(link).toBeFocused();
    }

    await section.getByRole('link', { name: /Modelle & Bauanleitungen/i }).click();
    await expect(dialog).toContainText('PROTO');
    await expect(dialog).toContainText('FBX');
    await dialog.getByRole('button', { name: /So funktionieren Baxx/i }).click();
    await expect(dialog).toHaveAccessibleName(/So funktionieren Baxx/i);
    await expect(dialog.getByRole('listitem')).toHaveCount(3);
    await dialog.getByRole('button', { name: /Zur Übersicht/i }).click();
    await expect(dialog).toBeHidden();
});

test('the mobile timeline comes first and MAPDRAX toggles each route independently', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await page.waitForFunction(() => window.Alpine !== undefined);
    const section = page.locator('#baxx');
    const timeline = section.getByRole('link', { name: /^Zeitleiste$/i });
    const map = section.getByRole('link', { name: /Interaktive Weltkarte/i });
    await page.evaluate(() => document.fonts.ready);
    expect((await timeline.boundingBox()).y).toBeLessThan((await map.boundingBox()).y);
    await timeline.click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('link', { name: /Zur Zeitleiste/i })).toHaveAttribute('href', /\/zeitleiste\/vorschau$/);
    await dialog.getByRole('button', { name: /schließen/i }).click();
    await map.click();
    await expect(dialog.getByRole('radio', { name: 'Beide' })).toBeChecked();
    const matt = dialog.locator('.mx-route-matt');
    const aruula = dialog.locator('.mx-route-aruula');
    await expect(matt).toBeVisible();
    await expect(aruula).toBeVisible();
    await dialog.getByRole('radio', { name: 'Matt' }).check();
    await expect(matt).toBeVisible();
    await expect(aruula).toBeHidden();
    await page.keyboard.press('ArrowRight');
    await expect(matt).toBeHidden();
    await expect(aruula).toBeVisible();
    await page.keyboard.press('Escape');
    await map.click();
    await expect(dialog.getByRole('radio', { name: 'Beide' })).toBeChecked();
    expect(await dialog.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
});
