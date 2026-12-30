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
