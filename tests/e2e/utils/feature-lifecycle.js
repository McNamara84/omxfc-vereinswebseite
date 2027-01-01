import { spawnSync } from 'node:child_process';
import { expect } from '../test-support.js';
import { login as loginWithPassword } from './login.js';
import { createPhpProcess } from './php.js';

export function fixture(...args) {
    const command = createPhpProcess(['tests/e2e/create-feature-lifecycle-fixture.php', ...args], { env: process.env });
    const result = spawnSync(command.command, command.args, { env: process.env, shell: command.shell, encoding: 'utf8', windowsHide: true });
    if (result.status !== 0) throw new Error(result.stderr || result.error?.message);
    return JSON.parse(result.stdout.trim());
}

export async function login(page, email = fixture().email) {
    await loginWithPassword(page, email);
    await expect(page.locator('[data-dashboard-activity-feed]:not([aria-busy="true"])')).toBeAttached();
}

export async function ready(page, selector) {
    const feature = page.locator(selector).first();
    await expect(feature).toHaveAttribute('data-feature-state', 'ready');
    // The places arrive after the map itself.
    if (selector === '[data-maddraxiversum-map]') await expect(feature).toHaveAttribute('data-places-ready', '', { timeout: 30_000 });
}

/** The places the server sends to the open map. */
export const mapPlaces = page => page.locator('#map').evaluate(async map => (await fetch(map.dataset.placesUrl)).json());

/** After a purchase the map reloads and no longer offers the region. */
export async function purchased(page, country) {
    await expect(page.locator('#map')).not.toHaveAttribute('data-country-offers', new RegExp(`"${country}"`), { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
}

export async function preparePage({ page }) {
    page.on('dialog', dialog => dialog.accept());
    await page.route(/tile\.openstreetmap\.org/, route => route.fulfill({ status: 200, contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=', 'base64') }));
    await page.route('**/maddraxikon-staedte', route => route.fulfill({ json: { query: { results: {} } } }));
}

export async function visitMapAt(page, lat, lng, zoom = 12) {
    await page.evaluate(position => {
        sessionStorage.setItem('omxfc.maddraxiversum.afterPurchase', JSON.stringify(position));
    }, { lat, lng, zoom });
    await page.goto('/maddraxiversum', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
}

export async function visitFogMap(page, lat, lng, zoom = 12) {
    await visitMapAt(page, lat, lng, zoom);
    await expect(page.getByRole('checkbox', { name: 'Kartennebel' })).toBeChecked();
}

export async function expectDetailTiles(page, tile, zoom = 12, timeout = 15_000) {
    await expect(page.locator(`#map .leaflet-tile-loaded[src$="/karte/ittalya/${zoom}/${tile}"]`))
        .toHaveJSProperty('naturalWidth', 256, { timeout });
    const detailTiles = page.locator(`#map img.leaflet-tile[src*="/karte/ittalya/${zoom}/"]`);
    await expect.poll(() => detailTiles.evaluateAll(images =>
        images.length > 1 && images.every(image => image.complete && image.naturalWidth === 256)
    ), { timeout }).toBe(true);
}
