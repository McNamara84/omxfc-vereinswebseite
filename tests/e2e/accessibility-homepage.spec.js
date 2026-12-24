import { test, expect } from './test-support.js';
import AxeBuilder from '@axe-core/playwright';

test.describe('Accessibility checks', () => {
  test('Homepage meets WCAG AA guidelines', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');

    const menuToggle = page.locator('button[aria-controls="mobile-navigation"]');

    await expect(menuToggle).toHaveAccessibleName('Menü öffnen');
    await expect(menuToggle).toHaveAttribute('aria-expanded', 'false');

    await menuToggle.click();
    await expect(menuToggle).toHaveAttribute('aria-expanded', 'true');
    await expect(menuToggle).toHaveAccessibleName('Menü schließen');
    await expect(page.getByTestId('mobile-navigation-menu')).toBeVisible();

    const accessibilityScanResults = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa'])
      // Livewire wire:navigate Progress-Bar (NProgress) nutzt ungültiges role="bar"
      .exclude('#nprogress [role="bar"]')
      .analyze();

    const formattedViolations = accessibilityScanResults.violations
      .map((violation) => {
        const targets = violation.nodes
          .flatMap((node) => node.target)
          .join(', ');
        return `${violation.id}: ${violation.help} -> ${targets}`;
      })
      .join('\n');

    expect(accessibilityScanResults.violations, formattedViolations).toEqual([]);
  });
});
