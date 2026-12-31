import { login as loginWithPassword } from './utils/login.js';
import { test, expect } from './test-support.js';

// WebKit updates scrollWidth after the viewport change has been reported.
async function expectPageToFit(page, width, description) {
    await expect.poll(() => page.evaluate(expected => innerWidth === expected
        && document.documentElement.scrollWidth <= innerWidth, width),
    { message: `${description} at ${width}px`, timeout: 2_000 }).toBe(true);
}

test('audiobooks and statistics show labelled records at 375px', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 844 });
    await loginWithPassword(page, 'playwright-reader@example.com');
    for (const url of ['/hoerbuecher', '/statistiken']) {
        await page.goto(url);
        const table = page.locator('.mx-records:visible').first();
        await expect(table.locator('td[data-label]:visible').first()).toBeVisible();
        expect(await table.evaluate(element =>
            element.parentElement.scrollWidth <= element.parentElement.clientWidth
            && [...element.querySelectorAll('td')].every(cell => getComputedStyle(cell).display === 'block')
        ), url).toBe(true);
        await expectPageToFit(page, 375, url);
    }
});

test('navigation and task labels remain readable across responsive boundaries', async ({ page }) => {
    test.setTimeout(90_000);
    const widths = [320, 390, 480, 640, 720, 768, 1023, 1024, 1279, 1280, 1536];
    await loginWithPassword(page, 'ux-admin@example.com');
    await expect(page).toHaveURL(/\/dashboard$/);
    const loadedFonts = await page.evaluate(async () => {
        await document.fonts.ready;
        return [...document.fonts].filter(font => font.status === 'loaded').map(font => font.family.replaceAll(/["']/g, ''));
    });
    expect(loadedFonts).toEqual(expect.arrayContaining(['Figtree Variable', 'Anton', 'Barlow Condensed']));
    await page.locator('[data-dashboard-details]').evaluateAll(sections => sections.forEach(section => { section.open = true; }));
    await expect(page.locator('#dashboard-details-community')).toHaveAttribute('open');
    const wallet = page.locator('.mx-wallet-link');
    await page.evaluate(() => {
        window.dispatchEvent(new CustomEvent('baxx-updated', { detail: { balance: 1234567890 } }));
        const name = 'MaximilianAlexandertestDoppelname';
        document.querySelector('.mx-command-hero h1 span').textContent = name + '!';
        document.querySelector('[data-testid="profile-menu-trigger"] .truncate').textContent = name;
    });
    await expect(wallet).toHaveAccessibleName('1234567890 Baxx verfügbar · Mein Baxx-Konto');
    await expect(wallet).toHaveAttribute('href', /\/belohnungen\?konto=1$/);
    for (const width of widths) {
        await page.setViewportSize({ width, height: 900 });
        const tasks = page.getByTestId('dashboard-tasks');
        await expect(tasks.getByRole('link', { name: /Alle Challenges/ })).toBeVisible();
        const labelsFit = await tasks.locator('a, strong, h2').evaluateAll(labels => labels.every(label => label.scrollWidth <= label.clientWidth + 1));
        expect(labelsFit, `member labels at ${width}px`).toBe(true);
        await expectPageToFit(page, width, 'member');
        await expect.poll(() => wallet.evaluate(link => link.scrollWidth <= link.clientWidth + 1
            && link.scrollHeight <= link.clientHeight + 1), { message: `Baxx link at ${width}px` }).toBe(true);
        await expect(page.getByTestId('profile-menu-trigger')).toBeInViewport({ ratio: 1 });
    }
    await page.goto('/?ansicht=oeffentlich');
    for (const width of widths) {
        await page.setViewportSize({ width, height: 900 });
        await expectPageToFit(page, width, 'public');
    }
});

test('public pages retain a usable layout at narrow widths', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 320, height: 812 });
    for (const url of ['/', '/verein', '/baxx', '/kontakt', '/mitglied-werden', '/mitglied-werden/erfolgreich', '/mitglied-werden/bestaetigt', '/chronik', '/ehrenmitglieder', '/arbeitsgruppen', '/satzung', '/termine', '/spenden', '/changelog', '/impressum', '/datenschutz', '/login', '/register', '/forgot-password', '/fanfiction-teaser', '/hoerbuecher', '/veranstaltungen/aktuell']) {
        const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
        expect(response.status(), url).toBeLessThan(400);
        await expect(page.locator('#main-content')).toBeVisible();
        await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
        await expectPageToFit(page, 320, url);
    }
});

for (const role of ['admin', 'vorstand', 'kassenwart', 'mitglied']) {
    test(`all menu destinations render for ${role}`, async ({ page }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1440, height: 1000 });
        await loginWithPassword(page, `ux-${role}@example.com`);
        await expect(page).toHaveURL(/\/dashboard$/);
        await expect(page.locator('[data-dashboard-activity-feed]:not([aria-busy="true"])')).toBeAttached({ timeout: 30_000 });
        const links = await page.getByTestId('member-sidebar-navigation').locator('a[href]').evaluateAll(elements => [...new Set(elements.map(element => element.href))]);
        expect(links.length).toBeGreaterThan(10);
        for (const url of links) {
            // Finish one request, including a large member list, before navigating again.
            const response = await page.mainFrame().goto(url, { waitUntil: 'domcontentloaded', timeout: 30_000 });
            expect(response.status(), url).toBe(200);
            await expect(page.getByRole('heading', { name: '500', exact: true })).toHaveCount(0);
            await expect(page.locator('#main-content')).toBeVisible();
            if (new URL(url).pathname === '/dashboard') {
                await expect(page.locator('[data-dashboard-activity-feed]:not([aria-busy="true"])')).toBeAttached({ timeout: 30_000 });
            }
        }
    });
}

test('Einschlag adapts to tablet, phone and desktop widths without clipping navigation or images', async ({ page }) => {
    test.setTimeout(90_000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    for (const url of ['/', '/verein', '/baxx', '/kontakt', '/mitglied-werden']) {
        await page.goto(url);
        await page.evaluate(async () => {
            await document.fonts.ready;
            for (const image of document.images) {
                image.loading = 'eager';
            }
        });
        for (const width of [320, 390, 768, 1023, 1024, 1099, 1100, 1279, 1280, 1440]) {
            await page.setViewportSize({ width, height: 844 });
            await expectPageToFit(page, width, url);
            if (url === '/mitglied-werden') {
                const street = await page.locator('[name=strasse]').boundingBox();
                const number = await page.locator('[name=hausnummer]').boundingBox();
                const steps = await page.locator('#antrag > div').first().boundingBox();
                const form = await page.getByTestId('mitglied-werden-form').boundingBox();
                if (width < 1100) {
                    expect(form.y).toBeGreaterThan(steps.y + steps.height);
                } else {
                    expect(form.width).toBeGreaterThan(steps.width);
                    expect(form.x).toBeGreaterThan(steps.x + steps.width);
                }
                if (width < 768) {
                    expect(number.y).toBeGreaterThan(street.y);
                } else {
                    expect(street.width).toBeGreaterThan(number.width);
                }
            }
        }
        await expect.poll(() => page.evaluate(() => [...document.querySelectorAll('main img, header img')]
            .filter(image => !image.naturalWidth).map(image => image.src))).toEqual([]);
        await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);
    }
    expect(errors).toEqual([]);
});
