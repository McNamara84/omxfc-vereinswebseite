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
        test.setTimeout(90_000);
        await expectReadableText(page, '.mx-records tbody');
        await expectNoAxeViolations(page);

        await page.getByRole('link', { name: /Hörbuchfolge F999/ }).click();
        await expect(page).toHaveURL(/\/hoerbuecher\/\d+$/);
        await expect(page.getByRole('progressbar', { name: 'Rollenbesetzung: 1 von 2' })).toBeVisible();
        await expectReadableText(page, '.mx-episode-detail');
        await expectNoAxeViolations(page);
    });

    test('tiles list exactly the episodes they count and released episodes stay hidden', async ({ page }) => {
        const links = page.locator('.mx-records tbody tr').getByRole('link', { name: /^Hörbuchfolge/ });
        const expectEpisodes = numbers => expect.poll(async () => (await links.allTextContents())
            .map(text => text.trim()).sort()).toEqual(numbers);
        await expectEpisodes(['F996', 'F998', 'F999']);

        await expect(page.locator('[data-open-episodes]')).toHaveAttribute('data-open-episodes', '2');
        for (const tile of ['[data-unfilled-roles]', '[data-open-episodes]']) {
            await page.getByLabel('Nach Typ filtern').selectOption('se');
            await expectEpisodes([]);
            await page.locator(tile).click();
            await expectEpisodes(['F998', 'F999']);
        }

        await page.getByLabel('Unbesetzt', { exact: true }).uncheck();
        await expectEpisodes(['F996', 'F998', 'F999']);
        await page.getByLabel('Unveröffentlicht', { exact: true }).uncheck();
        await expectEpisodes(['F996', 'F997', 'F998', 'F999']);
    });

    for (const width of [768, 1024]) {
        test(`next release tile shows its whole text at ${width} px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            const tile = page.locator('#card-next-event');
            await expect(tile).toContainText('Flucht in die Todeszone');
            await tile.evaluate(element => { element.querySelector('.text-xl').textContent = 'September 2027'; });
            await expect(tile).toContainText('September 2027');

            const clipped = await tile.evaluate(element => [...element.querySelectorAll('*')]
                .filter(child => child.scrollWidth > child.clientWidth && getComputedStyle(child).overflowX === 'hidden')
                .map(child => `${child.textContent.replace(/\s+/g, ' ').trim()}: ${child.scrollWidth} > ${child.clientWidth}`));
            expect(clipped).toEqual([]);
        });
    }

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

// Lazy sections load while scrolling, so the end is only reached once the page stops growing.
const scrollToEnd = async page => {
    let previousHeight = -1;
    await expect.poll(async () => {
        const height = await page.evaluate(() => {
            scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' });

            return document.documentElement.scrollHeight;
        });
        await page.waitForLoadState('networkidle');
        const stable = height === previousHeight;
        previousHeight = height;

        return stable;
    }, { intervals: [500], timeout: 20_000 }).toBe(true);
};

test.describe('Feedback button on small screens', () => {
    test.beforeEach(async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 812 });
        await login(page, 'ux-mitglied@example.com');
    });

    test('shrinks to its icon and keeps its accessible name', async ({ page }) => {
        const trigger = page.getByTestId('website-feedback-trigger');
        await expect(trigger).toHaveAccessibleName('Feedback zur Vereinswebsite geben');
        await expect(trigger.getByText('Feedback', { exact: true })).toBeHidden();
        const { width, height } = await trigger.boundingBox();
        expect({ width: Math.round(width), height: Math.round(height) }).toEqual({ width: 48, height: 48 });

        await page.setViewportSize({ width: 1280, height: 812 });
        await expect(trigger.getByText('Feedback', { exact: true })).toBeVisible();
    });

    for (const path of ['/dashboard', '/bereiche', '/hoerbuecher', '/statistiken', '/?ansicht=oeffentlich']) {
        test(`covers nothing at the end of ${path}`, async ({ page }) => {
            await page.goto(path);
            await expect(page.getByTestId('website-feedback-trigger')).toBeVisible();
            if (path === '/dashboard') await expect(page.getByTestId('activity-day-heading').first()).toBeVisible();
            await scrollToEnd(page);
            const covered = await page.evaluate(() => {
                const button = document.querySelector('[data-testid="website-feedback-trigger"]').getBoundingClientRect();
                const isVisible = element => !element.closest('.website-feedback-root')
                    && element.checkVisibility({ opacityProperty: true, visibilityProperty: true });
                const isCovered = target => [...target.getClientRects()].some(box => box.left < button.right && box.right > button.left
                    && box.top < button.bottom && box.bottom > button.top);
                const controls = [...document.querySelectorAll('a[href], button, input, select, textarea, summary')]
                    .filter(element => isVisible(element) && isCovered(element)).map(element => element.outerHTML.slice(0, 160));
                const texts = [];
                const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
                while (walker.nextNode()) {
                    const range = document.createRange();
                    range.selectNodeContents(walker.currentNode);
                    if (walker.currentNode.data.trim() && isVisible(walker.currentNode.parentElement) && isCovered(range)) texts.push(walker.currentNode.data.trim());
                }

                return [...controls, ...texts];
            });
            expect(covered).toEqual([]);
        });
    }
});
