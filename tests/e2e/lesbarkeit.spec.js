import AxeBuilder from '@axe-core/playwright';
import { login } from './utils/login.js';
import { test, expect } from './test-support.js';

const wcagTags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

test.beforeEach(async ({ page }) => {
    // Avatars come from a third party and are irrelevant for these checks.
    await page.route('https://ui-avatars.com/**', route => route.fulfill({
        contentType: 'image/svg+xml',
        body: '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"/>',
    }));
});

const expectNoAxeViolations = async page => {
    const { violations } = await new AxeBuilder({ page }).withTags(wcagTags)
        .exclude('#nprogress [role="bar"]').analyze();

    expect(violations, violations.map(({ id, nodes }) => `${id}: ${nodes.map(node => node.target).join(', ')}`).join('\n')).toEqual([]);
};

// Decorative pseudo elements make axe rate text as "incomplete" instead of measuring it.
const expectReadableText = async (page, selector) => {
    const { violations, incomplete, passes } = await new AxeBuilder({ page })
        .options({ checks: { 'color-contrast': { options: { ignorePseudo: true } } } })
        .withRules(['color-contrast']).include(selector).analyze();
    const unreadable = [...violations, ...incomplete].flatMap(({ nodes }) => nodes)
        .map(({ html, any }) => `${html} ${JSON.stringify(any[0]?.data)}`);

    expect(unreadable).toEqual([]);
    expect(passes.flatMap(({ nodes }) => nodes)).not.toHaveLength(0);
};

test.describe('EARDRAX progress meters', () => {
    test.beforeEach(async ({ page }) => {
        await login(page, 'playwright-reader@example.com');
        await page.goto('/hoerbuecher');
        await expect(page.getByRole('progressbar', { name: /^Fortschritt der Folge/ }).first()).toBeVisible();
    });

    test('overview and details are readable and have no axe violations', async ({ page }) => {
        await expectReadableText(page, '.mx-records tbody');
        await expectNoAxeViolations(page);

        await page.getByRole('link', { name: /Hörbuchfolge F999/ }).click();
        await expect(page).toHaveURL(/\/hoerbuecher\/\d+$/);
        await expect(page.getByRole('progressbar', { name: 'Rollenbesetzung: 1 von 2' })).toBeVisible();
        await expectReadableText(page, '.mx-episode-detail');
        await expectNoAxeViolations(page);
    });

    for (const width of [320, 375]) {
        test(`longest status and highest value fit into their cells at ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 812 });
            const meter = page.getByRole('progressbar', { name: /^Fortschritt der Folge/ }).first();
            await meter.evaluate(bar => {
                const [label, value] = bar.parentElement.querySelectorAll('span');
                label.textContent = 'Veröffentlichungsplanung';
                value.textContent = '100 %';
            });
            await expect(page.getByText('Veröffentlichungsplanung', { exact: true }).last()).toBeVisible();

            const overflowing = await page.locator('.mx-records tbody td').evaluateAll(cells => cells
                .filter(cell => cell.scrollWidth > cell.clientWidth)
                .map(cell => `${cell.dataset.label}: ${cell.scrollWidth} > ${cell.clientWidth}`));
            expect(overflowing).toEqual([]);
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        });
    }
});

const pageBackground = 'rgb(17, 17, 16)';
const backgrounds = locator => locator.evaluateAll(elements => elements.map(element => getComputedStyle(element).backgroundColor));

for (const path of ['/statistiken', '/kompendium', '/downloads']) {
    test(`header badges on ${path} are opaque and readable`, async ({ page }) => {
        await login(page, 'playwright-reader@example.com');
        await page.goto(path);
        const badges = page.locator('.omxfc-header-actions .badge-outline');
        await expect(badges.first()).toBeVisible();

        expect([...new Set(await backgrounds(badges))]).toEqual([pageBackground]);
        await expectReadableText(page, '.omxfc-header-actions');
    });
}

test('activity date lines cover the scrolling feed across its full width', async ({ page }) => {
    await login(page, 'ux-mitglied@example.com');
    const headings = page.getByTestId('activity-day-heading');
    await headings.first().scrollIntoViewIfNeeded();
    await expect(headings.first()).toBeVisible();

    expect([...new Set(await backgrounds(headings))]).toEqual([pageBackground]);
    const uncovered = await headings.evaluateAll(elements => elements.filter(element => {
        const line = element.getBoundingClientRect();
        const list = element.parentElement.getBoundingClientRect();

        return Math.abs(line.left - list.left) > 1 || Math.abs(line.right - list.right) > 1;
    }).length);
    expect(uncovered).toBe(0);
});
