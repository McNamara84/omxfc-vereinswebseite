import { test, expect } from './test-support.js';

const login = async (page, email, password = 'password') => {
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await page.click('button[type="submit"]');
    await page.waitForURL((url) => !url.pathname.endsWith('/login'), { waitUntil: 'domcontentloaded' });
};

test.describe('Dashboard overview', () => {
    const expectDashboardMetrics = async (page) => {
        const metricGroups = page.locator('[data-testid^="dashboard-metric-group-"]');
        const metrics = page.locator(
            '[data-testid^="dashboard-metric-"]:not([data-testid^="dashboard-metric-group-"])',
        );

        await expect(metricGroups).toHaveCount(3);
        await expect(metrics).toHaveCount(11);
    };

    test('admin sees dashboard insights, applicants and verification task', async ({ page }) => {
        await login(page, 'info@maddraxikon.com');

        await expect(page).toHaveURL(/\/dashboard$/);
        await expectDashboardMetrics(page);

        await expect(page.getByTestId('dashboard-applicants-panel')).toBeVisible();
        await expect(page.getByTestId('dashboard-applicant-row').first()).toBeVisible();
        await expect(page.getByTestId('dashboard-task-verification')).toBeVisible();
        await expect(page.getByTestId('dashboard-quick-actions')).toHaveCount(0);
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Wudan zum Gruße');

        const topUsers = page.locator('[data-dashboard-top-users]');
        await expect(topUsers).toBeVisible();
        await expect(topUsers).toHaveAttribute('aria-label', /Top 3 Baxx-Sammler/i);
        await expect(topUsers.locator('[data-dashboard-top-summary]')).toContainText(/Top 3 Baxx-Sammler/i);
    });

    test('member sees dashboard without applicant management', async ({ page }) => {
        await login(page, 'playwright-member@example.com');
        await expect(page).toHaveURL(/\/dashboard$/);

        await expect(page.getByTestId('dashboard-applicants-panel')).toHaveCount(0);
        await expect(page.getByTestId('dashboard-task-verification')).toHaveCount(0);
        await expect(page.getByTestId('dashboard-quick-actions')).toHaveCount(0);
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Wudan zum Gruße');

        await expectDashboardMetrics(page);
        await expect(page.locator('[data-dashboard-top-summary]')).toContainText(/Top 3 Baxx-Sammler/i);
    });

    test('mobile task cards keep their text and links inside the dashboard panel', async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 844 });
        await login(page, 'info@maddraxikon.com');

        const panel = page.getByTestId('dashboard-tasks');
        const task = page.getByTestId('dashboard-task-verification');
        await expect(task).toBeVisible();
        await expect(task.locator('strong')).toBeVisible();

        const bounds = await panel.boundingBox();
        const card = await task.boundingBox();
        expect(card.x).toBeGreaterThanOrEqual(bounds.x);
        expect(card.x + card.width).toBeLessThanOrEqual(bounds.x + bounds.width);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375);
    });
});
