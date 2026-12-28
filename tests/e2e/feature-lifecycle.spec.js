import AxeBuilder from '@axe-core/playwright';
import { login as loginWithPassword } from './utils/login.js';
import { expect, test } from './test-support.js';
import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createPhpProcess } from './utils/php.js';
import { captureViewport } from './utils/ux-screenshots.js';

const heavy = /\/(?:leaflet|chart-|charts-|karte-|maddraxiversum-|char-editor-|rpg-checks-|rpg-progression-|rpg-combats-)/;
function fixture(...args) {
    const command = createPhpProcess(['tests/e2e/create-feature-lifecycle-fixture.php', ...args], { env: process.env });
    const result = spawnSync(command.command, command.args, { env: process.env, shell: command.shell, encoding: 'utf8', windowsHide: true });
    if (result.status !== 0) throw new Error(result.stderr || result.error?.message);
    return JSON.parse(result.stdout.trim());
}
async function login(page, email = fixture().email) {
    await loginWithPassword(page, email);
    await expect(page.locator('[data-dashboard-activity-feed]:not([aria-busy="true"])')).toBeAttached();
}
async function navigate(page, path) {
    await page.evaluate(path => window.Livewire.navigate(path), path);
    await page.waitForURL(url => url.pathname === path);
}
function openWorldMap(page) {
    // The serial PHP server may still be rendering the previous map's tiles.
    // Avoid restarting the same navigation after the default eight seconds.
    return page.goto('/maddraxiversum', { timeout: 30_000 });
}
async function zoomToMax(page) {
    const zoomIn = page.locator('#map .leaflet-control-zoom-in');
    await expect.poll(async () => {
        if (await zoomIn.getAttribute('aria-disabled') === 'true') return true;
        await zoomIn.click({ modifiers: ['Shift'] });
        return false;
    }, { intervals: [500] }).toBe(true);
}
async function expectMapLayer(page, active) {
    // Leaflet requests different tiles as the bounds of the revealed regions change.
    const inactive = active === 'ittalya' ? 'welt' : 'ittalya';
    const tile = page.locator(`#map .leaflet-tile-loaded[src*="/maddraxiversum/karte/${active}/6/"]`).first();
    // The local PHP server serves the previous viewport and the new layer in sequence.
    await expect(tile).toBeVisible({ timeout: 15_000 });
    await expect(tile).toHaveJSProperty('naturalWidth', 256);
    await expect(page.locator(`#map img[src*="/maddraxiversum/karte/${inactive}/"]`)).toHaveCount(0);
}
const ready = (page, selector) => expect(page.locator(selector).first()).toHaveAttribute('data-feature-state', 'ready');
test.beforeEach(async ({ page }) => {
    page.on('dialog', dialog => dialog.accept());
    await page.route(/tile\.openstreetmap\.org/, route => route.fulfill({ status: 200, contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=', 'base64') }));
    await page.route('**/maddraxikon-staedte', route => route.fulfill({ json: { query: { results: {} } } }));
});

// A serial describe block would still allow separate browser projects to edit the same row.
const countryTest = test.extend({
    beljeqPrice: [async ({}, use) => {
        const { owner } = fixture('lock-beljeq');
        try {
            await use();
        } finally {
            fixture('restore-beljeq', owner);
        }
    }, { auto: true, timeout: 390_000 }],
});

test('a cycle purchased in the map chooser is selected and shares ownership with rewards', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await openWorldMap(page);
    const controls = page.locator('[data-map-controls]');
    const chooser = page.locator('#journey-chooser');
    const dialog = page.locator('[data-country-dialog]');
    await controls.getByRole('button', { name: 'Alle Zyklen' }).click();
    await chooser.getByRole('button', { name: /Meeraka für 10 Baxx/ }).click();
    await expect(dialog).toContainText('Danach bleiben 35 Baxx');
    await dialog.getByRole('button', { name: 'Für 10 Baxx freischalten' }).click();
    await expect(controls.getByRole('checkbox', { name: /Meeraka/ })).toBeChecked({ timeout: 30_000 });
    await expect(controls.getByRole('checkbox', { name: /Euree/ })).toBeChecked();
    await page.goto('/belohnungen');
    const table = page.getByRole('table', { name: /Maddraxiversum/ });
    await expect(table.getByRole('row').filter({ hasText: 'Reiserouten · Meeraka' })).toContainText('Freigeschaltet');
    await table.getByRole('button', { name: 'Freischalten für Reiserouten · Kratersee' }).click();
    await expect(table.getByRole('row').filter({ hasText: 'Reiserouten · Kratersee' })).toContainText('Freigeschaltet');
    await openWorldMap(page);
    await expect(controls.getByRole('checkbox', { name: /Kratersee/ })).toBeVisible();
    await expect(controls.getByRole('button', { name: /Expedition für 10 Baxx/ })).toBeVisible();
});

countryTest('a member unlocks the map, Sveedi in the fog and Suizza in the table', async ({ page }) => {
    test.setTimeout(150_000);
    const email = fixture('country-buyer').email;
    await page.setViewportSize({ width: 1440, height: 1180 });
    await login(page, email);
    await page.evaluate(() => localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cities":true}'));
    const wikiRequests = [];
    page.on('request', request => {
        if (new URL(request.url()).pathname === '/maddraxikon-staedte') wikiRequests.push(request.url());
    });
    await page.goto('/belohnungen');
    const table = page.getByRole('table', { name: /Maddraxiversum/ });
    await expect(table.locator('caption')).toContainText('Pazifa-See');
    await expect(table.locator('caption')).toContainText('Midaa-See');
    await expect(table.locator('caption')).toContainText('Südpolarmeer');
    const countries = [
        'suizza', 'doyzland', 'beljeq', 'fraace', 'britana', 'sveedi', 'thul-izela', 'new-york',
        'new-jersey', 'sylvaania', 'district-of-columbia', 'maryland', 'floydaa', 'virginia', 'tennessee', 'north-carolina', 'south-carolina', 'georgia', 'texx', 'arkansas', 'new-mexico', 'oklahoma', 'arizona',
    ];
    const cycles = ['Meeraka', 'Expedition', 'Kratersee'];
    await expect(table.getByText('Zuerst Maddraxiversum freischalten')).toHaveCount(countries.length + cycles.length + 1);
    for (const name of cycles) {
        await expect(table.getByRole('row').filter({ hasText: 'Reiserouten · ' + name })).toContainText('10 Baxx');
    }
    await expect(table.getByRole('row').filter({ hasText: 'Ortssuche' })).toContainText('50 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Tennessee' })).toContainText('20 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'North Carolina' })).toContainText('15 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'South Carolina' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Georgia' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Texx' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Arkansas' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'New Mexico' })).toContainText('30 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Oklahoma' })).toContainText('30 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Arizona' })).toContainText('20 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Virginia' })).toContainText('30 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Floydaa' })).toContainText('30 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Maryland' })).toContainText('30 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'District of Columbia' })).toContainText('50 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'New York (Bundesstaat)' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Sylvaania' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'New Jersey' })).toContainText('10 Baxx');
    await expect(table.getByRole('row').filter({ hasText: 'Thul’Izela' })).toContainText('10 Baxx');
    await table.getByRole('button', { name: 'Freischalten für Maddraxiversum', exact: true }).click();
    await expect(table.getByText('Freigeschaltet', { exact: true })).toHaveCount(1);
    await table.getByRole('link', { name: 'Zur Karte' }).click();
    const map = page.locator('#map');
    const catalog = JSON.parse(readFileSync(new URL('../../resources/maps/maddraxiversum/places.json', import.meta.url), 'utf8'));
    const expectPlaces = async (...countries) => {
        const regions = ['ittalya', 'sea', ...countries];
        const expected = catalog.filter(place => regions.includes(place.region)).map(place => place.name);
        const actual = await map.evaluate(element => JSON.parse(element.dataset.places).map(place => place.name));
        expect(actual.sort()).toEqual(expected.sort());
    };
    await ready(page, '[data-maddraxiversum-map]');
    await expectPlaces();
    await expect(page.locator('[data-maddraxiversum-cities]')).toBeChecked();
    await expect(page.locator('[data-maddraxiversum-wiki-cities]')).toHaveCount(0);
    await page.getByRole('button', { name: 'Kartensteuerung' }).click();
    const offer = map.getByRole('button', { name: /Sveedi .*25 Baxx freischalten/ });
    await expect(offer).toBeVisible();
    await offer.focus();
    await page.keyboard.press('Enter');
    const dialog = page.locator('[data-country-dialog]');
    await expect(dialog).toContainText('45 Baxx. Danach bleiben 20 Baxx.');
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
    await expect(offer).toBeFocused();
    await offer.click();
    const purchase = page.waitForResponse('**/laender/sveedi/freischalten');
    await dialog.getByRole('button', { name: 'Für 25 Baxx freischalten' }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /Kalskroona/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expect(offer).toHaveCount(0);
    await expectPlaces('sveedi');
    await page.setViewportSize({ width: 390, height: 840 });
    await page.goto('/belohnungen');
    await table.getByRole('button', { name: 'Freischalten für Suizza' }).click();
    await expect(table.getByText('Freigeschaltet', { exact: true })).toHaveCount(3);
    await page.context().clearCookies();
    await login(page, email);
    await openWorldMap(page);
    await ready(page, '[data-maddraxiversum-map]');
    await expectPlaces('sveedi', 'suizza');
    await expect(page.locator('[data-maddraxiversum-wiki-cities]')).toHaveCount(0);
    await expect(map.locator('img[src*="StadtMarker.png"]')).toHaveCount(0);
    expect(wikiRequests).toEqual([]);
    const state = await map.evaluate(element => ({
        balance: JSON.parse(element.dataset.countryWallet).availableBaxx,
        countries: JSON.parse(element.dataset.countryOffers).map(offer => offer.country),
    }));
    expect(state).toEqual({
        balance: 0,
        countries: countries.filter(country => !['sveedi', 'suizza'].includes(country)),
    });
    const button = map.locator('.country-unlock').first();
    await expect(button).toBeVisible();
    await button.click();
    const choice = dialog.locator('[data-country-list] button').first();
    if (await choice.isVisible()) await choice.click();
    await expect(dialog).toContainText('Dir fehlen noch');
    await expect(dialog.locator('[data-country-confirm]')).toBeHidden();
});

countryTest('admin world view hides offers and a price change requires a fresh confirmation', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await openWorldMap(page);
    await ready(page, '[data-maddraxiversum-map]');
    const fog = page.getByRole('checkbox', { name: 'Kartennebel' });
    const buttons = page.locator('#map .country-unlock');
    await expect(buttons.first()).toBeVisible();
    await fog.uncheck();
    await expect(buttons).toHaveCount(0);
    await fog.check();
    await page.getByRole('button', { name: 'Beljeq für 10 Baxx freischalten' }).click();
    const dialog = page.locator('[data-country-dialog]');
    const editor = await page.context().newPage();
    try {
        await editor.goto('/belohnungen/admin', { timeout: 60_000 });
        await editor.getByRole('button', { name: 'Beljeq · 10 Baxx' }).click();
        await editor.locator('input[wire\\:model="rewardCostBaxx"]').fill('15');
        await editor.locator('[wire\\:click="saveReward"]').click();
        await expect(editor.getByRole('button', { name: 'Beljeq · 15 Baxx' })).toBeVisible();
        const response = page.waitForResponse('**/laender/beljeq/freischalten');
        await dialog.getByRole('button', { name: 'Für 10 Baxx freischalten' }).click();
        expect((await response).status()).toBe(422);
        await expect(dialog.getByRole('alert')).toContainText('Preis hat sich auf 15 Baxx geändert');
        await expect(dialog).toContainText('45 Baxx. Danach bleiben 30 Baxx.');
        await dialog.getByRole('button', { name: 'Abbrechen' }).click();
        await expect(page.getByRole('button', { name: 'Beljeq für 15 Baxx freischalten' })).toBeVisible();
    } finally {
        await editor.close();
    }
});

test('ordinary pages and locked feature pages exclude heavy modules', async ({ page }) => {
    const scripts = [];
    page.on('request', request => { if (request.resourceType() === 'script') scripts.push(request.url()); });
    await page.goto('/');
    await page.goto('/login');
    expect(scripts.filter(url => heavy.test(url))).toEqual([]);
    await login(page, 'playwright-map-locked@example.com');
    await page.goto('/mitglieder/karte');
    await expect(page.getByText('Mitgliederkarte freischalten')).toBeVisible();
    expect(await page.locator('[data-member-map-enabled]').count()).toBe(0);
    expect(scripts.filter(url => /leaflet|\/karte-/.test(url))).toEqual([]);
});

test('maps, charts and RPG survive Livewire navigation and browser history', async ({ page }) => {
    test.setTimeout(120_000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await login(page);
    await page.goto('/mitglieder');
    for (let visit = 0; visit < 2; visit++) {
        await navigate(page, '/mitglieder/karte');
        await ready(page, '[data-member-map-enabled]');
        await expect(page.locator('.leaflet-container')).toHaveCount(1);
        await expect(page.locator('.leaflet-control-container')).toHaveCount(1);
        await navigate(page, '/maddraxiversum');
        await ready(page, '[data-maddraxiversum-map]');
        await expect(page.locator('.leaflet-container')).toHaveCount(1);
        const fog = page.getByRole('checkbox', { name: 'Kartennebel' });
        await expect(fog).toBeChecked();
        await zoomToMax(page);
        await expectMapLayer(page, 'ittalya');
        await fog.uncheck();
        await expectMapLayer(page, 'welt');
        await fog.check();
        await expectMapLayer(page, 'ittalya');
        await navigate(page, '/admin/statistiken');
        await ready(page, '#admin-charts-config');
        await expect(page.locator('.leaflet-container')).toHaveCount(0);
        await navigate(page, '/statistiken');
        await ready(page, 'canvas[data-statistik-chart]');
        await navigate(page, '/rpg/char-editor');
        await ready(page, '[data-feature="char-editor"]');
        await page.getByLabel('Spielername').fill('Ungespeichert');
        await page.evaluate(() => document.dispatchEvent(new Event('features:retry')));
        await expect(page.getByLabel('Spielername')).toHaveValue('Ungespeichert');
        await navigate(page, '/mitglieder');
    }
    await page.goBack();
    await ready(page, '[data-feature="char-editor"]');
    await page.goForward();
    await expect(page.locator('[data-feature="char-editor"]')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('map feedback follows the expanded sidebar and keeps the selected location and suggestion', async ({ page }) => {
    test.setTimeout(240_000);
    await page.setViewportSize({ width: 1680, height: 1100 });
    await login(page);
    await page.goto('/maddraxiversum', { timeout: 60_000 });
    await expect(page.locator('[data-maddraxiversum-map]')).toHaveAttribute('data-feature-state', 'ready', { timeout: 30_000 });
    const map = page.locator('#map');
    const feedback = page.getByRole('button', { name: 'Feedback zur Karte geben' });
    const controls = page.locator('[data-map-controls]');
    const fold = page.getByRole('button', { name: 'Kartensteuerung' });
    const filters = page.getByRole('button', { name: 'Routenfilter' });
    const legend = page.getByRole('button', { name: 'Legende der Transportmittel' });
    const screenshot = async name => {
        if (process.env.PLAYWRIGHT_MAP_SCREENSHOTS !== '1') return;
        await expect(map.locator('.leaflet-tile-loaded').first()).toBeVisible({ timeout: 60_000 });
        await page.waitForLoadState('networkidle', { timeout: 90_000 });
        await page.evaluate(() => document.fonts.ready);
        await page.mouse.move(1, 1);
        await map.screenshot({ path: `docs/UX-Screenshots/maddraxiversum-${name}.png`, animations: 'disabled' });
    };
    await expect(page.locator('.website-feedback-root')).toHaveCount(0);
    await expect(map.getByRole('link', { name: 'Maddraxikon' })).toHaveAttribute('href', 'https://de.maddraxikon.com/');
    const attribution = map.locator('.leaflet-control-attribution');
    await expect(attribution.getByRole('link', { name: 'OpenMapTiles' })).toHaveAttribute('href', 'https://openmaptiles.org/');
    await expect(attribution.getByRole('link', { name: 'OpenStreetMap' })).toHaveAttribute('href', 'https://www.openstreetmap.org/copyright');
    await map.getByRole('button', { name: 'Alle Kartenquellen anzeigen' }).click();
    const sources = page.getByRole('dialog', { name: 'Kartenquellen' });
    await expect(sources.getByRole('link', { name: 'Maddraxikon' })).toHaveAttribute('href', 'https://de.maddraxikon.com/');
    await sources.getByText('Zurück zur Karte').click();
    await page.getByRole('checkbox', { name: 'Kartennebel' }).uncheck();
    await expect(attribution.getByRole('link', { name: 'OpenStreetMap' })).toBeVisible();
    await expect(filters).toHaveAttribute('aria-expanded', 'true');
    await legend.click();
    await expect(page.locator('#journey-legend')).toBeVisible();
    await expect(feedback).toBeVisible();
    const box = await feedback.boundingBox();
    expect((await controls.boundingBox()).x - (box.x + box.width)).toBeCloseTo(12, 0);
    await screenshot('desktop-offen');
    await feedback.click();
    await map.press('Enter');
    const message = page.getByLabel('Dein Vorschlag');
    await message.fill('Die Markierung soll beim Schließen der Filter bleiben.');
    await filters.press('Escape');
    await expect(message).toHaveValue(/Markierung/);
    await expect(map.locator('.map-feedback-pin')).toBeVisible();
    await message.press('Escape');
    await expect(feedback).toBeVisible();
    await fold.click();
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await expect.poll(() => feedback.evaluate(button => button.getBoundingClientRect().x)).toBeGreaterThan(box.x + 300);
    await screenshot('desktop-geschlossen');

    await page.setViewportSize({ width: 430, height: 932 });
    await expect(feedback).toBeVisible();
    await fold.click();
    await expect(feedback).toBeHidden();
    if (await filters.getAttribute('aria-expanded') === 'false') await filters.click();
    await expect(page.locator('#journey-legend')).toBeVisible();
    const expanded = await controls.boundingBox();
    expect(expanded.y + expanded.height).toBeLessThan((await map.locator('.leaflet-control-attribution').boundingBox()).y);
    await screenshot('mobil-offen');
    await fold.click();
    await expect(feedback).toBeVisible();
    await screenshot('mobil-geschlossen');

    await feedback.click();
    await expect(page.getByText('Mit Enter wählst du die Kartenmitte.', { exact: false })).toBeVisible();
    await map.click({ position: { x: 130, y: 170 } });
    await message.fill('Bitte den Gewässernamen weiter nach Norden verschieben.');
    const coordinates = page.locator('[data-coordinates]');
    const initial = await coordinates.textContent();
    await page.getByRole('button', { name: 'Ändern', exact: true }).click();
    await map.click({ position: { x: 178, y: 246 } });
    await expect(coordinates).not.toHaveText(initial);
    await expect(message).toHaveValue(/Gewässernamen/);
    await expect(map.locator('.map-feedback-pin svg')).toBeVisible();
    await screenshot('mobil-vorschlag');
    await page.route('**/maddraxiversum/feedback', route => route.fulfill({
        status: 503, json: { message: 'Der Versand ist derzeit nicht möglich.' },
    }), { times: 1 });
    await page.getByRole('button', { name: 'Vorschlag senden' }).click();
    await expect(message).toBeFocused();
    await expect(message).toHaveValue(/Gewässernamen/);
    const response = page.waitForResponse('**/maddraxiversum/feedback');
    await page.getByRole('button', { name: 'Vorschlag senden' }).click();
    const submitted = await response;
    expect(submitted.status()).toBe(200);
    expect(submitted.request().postDataJSON().fog).toBe(false);
    await expect(page.locator('[data-feedback-success]')).toBeVisible();
    await expect(map.locator('.map-feedback-pin')).toHaveCount(0);
    await feedback.click();
    await map.press('Enter');
    await expect(message).toHaveValue('');
    await message.press('Escape');
    await expect(feedback).toBeFocused();
});

for (const [mode, layer] of [['review', 'welt'], ['board-review', 'ittalya']]) {
    test(`map feedback review centers the pin on the authorized ${layer} layer without the map reward`, async ({ page }) => {
        test.setTimeout(150_000);
        const reviewer = fixture(mode);
        await login(page, reviewer.email);
        await page.evaluate(() => localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3,4]}'));
        const url = new URL(reviewer.url);
        const catalog = page.waitForResponse(response => new URL(response.url()).pathname.endsWith(`/${layer}/reiserouten`));
        await page.goto(url.pathname + url.search, { timeout: 60_000 });
        expect((await catalog).ok()).toBe(true);
        await expect(page.locator('[data-journey-choose]')).toBeEnabled({ timeout: 30_000 });
        const map = page.locator('#map');
        if (layer === 'welt') {
            await expect(page.locator('[data-maddraxiversum-wiki-cities]')).toHaveAttribute('data-wiki-cities-url',
                new URL('/maddraxikon-staedte' + url.search, page.url()).href);
            await expect(map.locator('.leaflet-tile-loaded[src*="/welt/6/"]').first()).toBeVisible({ timeout: 30_000 });
            await expect(map.locator('img[src*="/karte/ittalya/"]')).toHaveCount(0);
        } else {
            await expect(page.locator('[data-maddraxiversum-wiki-cities]')).toHaveCount(0);
            await expect(map).not.toHaveAttribute('data-world-tile-url');
            await expect(map.locator('img[src*="/karte/welt/"]')).toHaveCount(0);
        }
        await expect(page.locator('[data-map-feedback]')).toHaveCount(0);
        const marker = map.locator('.map-feedback-pin');
        await expect(marker).toBeVisible();
        const bounds = await map.boundingBox();
        const pin = await marker.boundingBox();
        expect(Math.abs(pin.x + 24 - bounds.x - bounds.width / 2)).toBeLessThan(2);
        expect(Math.abs(pin.y + 45 - bounds.y - bounds.height / 2)).toBeLessThan(2);
    });
}

test('a board member can inspect the reported Suizza tile, label and place card only through the review link', async ({ page }) => {
    test.setTimeout(120_000);
    const reviewer = fixture('country-review');
    await login(page, reviewer.email);
    const url = new URL(reviewer.url);
    await page.goto(url.pathname + url.search);
    await ready(page, '[data-maddraxiversum-map]');
    const tile = page.locator('#map .leaflet-tile-loaded[src*="/karte/ittalya/12/2145/1435?review="]');
    await expect(page.locator('[data-maddraxiversum-wiki-cities]')).toHaveCount(0);
    await expect(tile).toHaveJSProperty('naturalWidth', 256, { timeout: 30_000 });
    const pixel = await tile.evaluate(image => {
        const context = document.createElement('canvas').getContext('2d');
        context.drawImage(image, 112, 5, 1, 1, 0, 0, 1, 1);
        return Array.from(context.getImageData(0, 0, 1, 1).data.slice(0, 3));
    });
    expect(pixel).not.toEqual([0, 0, 0]);
    await expect(page.locator('#map .maddraxiversum-label--place').filter({ hasText: /^Züri$/ })).toBeVisible();
    await page.getByRole('button', { name: 'Züri · Ruinenstadt' }).press('Enter');
    await expect(page.locator('[data-place-card]')).toContainText('Goldene Gruft');
    await expect(page.locator('[data-country-dialog]')).toHaveCount(0);
    await openWorldMap(page);
    await expect(page.locator('[data-maddraxiversum-map]')).toHaveCount(0);
    await expect(page.getByText('Du musst diese Belohnung zuerst', { exact: false })).toBeVisible();
});

test('Millan opens on the world map, keeps the full viewport covered and restores the world controls', async ({ page }) => {
    test.setTimeout(270_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('country-admin').email);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const requests = [];
    page.on('request', request => {
        if (request.url().includes('/millan/')) requests.push(request.url());
    });
    await page.goto('/maddraxiversum?lat=45.4625&lng=9.186389&zoom=12', { timeout: 60_000 });
    const map = page.locator('#map');
    await ready(page, '[data-maddraxiversum-map]');
    expect(requests).toEqual([]);
    await map.getByRole('button', { name: 'Millan · Ruinenstadt' }).click();
    await page.getByRole('button', { name: 'Millan erkunden' }).click();
    const ui = page.locator('[data-millan]');
    const current = ui.locator('[data-level][aria-current=true]:visible');
    await expect(current).toHaveAttribute('data-level', '15', { timeout: 60_000 });
    const background = map.locator('img.leaflet-image-layer').first();
    await expect(background).toHaveJSProperty('naturalWidth', 2304);
    await expect(map.locator('img.leaflet-image-layer').nth(1)).toHaveJSProperty('naturalHeight', 1280);
    await expect(ui.locator('[data-millan-back]')).toBeInViewport({ ratio: 1 });
    await expect(map.locator('.place-pin,[data-novel]')).toHaveCount(0);
    await ui.getByLabel('Historische Spuren').check();
    await ui.getByLabel('Kanalisation', { exact: true }).check();
    await ui.getByRole('button', { name: 'Sansiiro', exact: true }).click();
    await expect(current).toHaveAttribute('data-level', '16');
    await expect(map.locator('.leaflet-tile-loaded[src*="/millan/16/"]').first()).toBeVisible({ timeout: 45_000 });
    await expect(ui.locator('[data-layer=history]')).toBeChecked();
    await expect(ui.locator('[data-layer=sewer]')).toBeChecked();
    await ui.locator('[data-millan-directory]').click();
    await expect(ui.locator('#millan-index button')).toHaveCount(36);
    await ui.locator('#millan-index [data-locate="19f"]').click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Cravellis Kranhaus');
    await page.keyboard.press('Escape');
    await expect(map.locator('[data-pin="19f"]')).toBeFocused();
    await ui.getByLabel('Kartennebel').uncheck();
    await expect.poll(() => requests.some(url => url.includes('/welt/millan/uebersicht'))).toBe(true);
    await expect(page.locator('[data-maddraxiversum-fog]')).toBeEnabled({ timeout: 30_000 });
    await page.setViewportSize({ width: 390, height: 844 });
    await ui.getByRole('button', { name: 'Stadtkern', exact: true }).click();
    await expect(current).toHaveAttribute('data-level', '15');
    await expect(ui.locator('[data-millan-back]')).toBeInViewport({ ratio: 1 });
    await ui.getByRole('button', { name: 'Umland', exact: true }).click();
    const box = await map.boundingBox();
    await page.mouse.move(box.x + box.width/2, box.y + box.height/2);
    await page.mouse.down();
    await page.mouse.move(-5000, 5000, { steps: 8 });
    const bounds = await background.boundingBox();
    expect(bounds.x).toBeLessThan(box.x);
    expect(bounds.y).toBeLessThan(box.y);
    expect(bounds.x + bounds.width).toBeGreaterThan(box.x + box.width);
    expect(bounds.y + bounds.height).toBeGreaterThan(box.y + box.height);
    await page.mouse.up();
    await ui.getByRole('button', { name: 'Zur Weltkarte' }).click();
    await expect(ui).toBeHidden();
    await expect(map.getByRole('button', { name: 'Millan · Ruinenstadt' })).toBeVisible();
    const worldBox = await map.boundingBox();
    await page.mouse.move(worldBox.x + worldBox.width / 2, worldBox.y + worldBox.height / 2);
    await page.mouse.wheel(0, -120);
    await expect(current).toHaveAttribute('data-level', '13', { timeout: 60_000 });
    await expect(ui.locator('[data-layer=history]')).not.toBeChecked();
    await expect(ui.locator('[data-layer=sewer]')).not.toBeChecked();
    expect(errors).toEqual([]);
});

test('MAPDRAX fills the space below the header and folds its controls on narrow screens', async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('layout').email);
    await openWorldMap(page);
    const map = page.getByRole('region', { name: 'Interaktive Weltkarte MAPDRAX' });
    const fold = page.getByRole('button', { name: 'Kartensteuerung' });
    await ready(page, '[data-maddraxiversum-map]');
    await expect(fold).toHaveAttribute('aria-expanded', 'true');
    const matchesHeight = () => map.evaluate(element => {
        const { top, bottom } = element.getBoundingClientRect();
        const header = document.querySelector('.mx-member-bar').getBoundingClientRect();
        return Math.abs(top - header.bottom) < 2 && Math.abs(bottom - innerHeight) < 2;
    });
    await expect.poll(matchesHeight).toBe(true);
    await expect(map.locator('.leaflet-tile-loaded').first()).toBeVisible({ timeout: 45_000 });
    await captureViewport(page, 'mapdrax');
    const before = await map.boundingBox();
    await page.getByRole('button', { name: 'Seitenleiste umschalten' }).click();
    await expect.poll(async () => (await map.boundingBox()).width).toBeGreaterThan(before.width);
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await expect.poll(matchesHeight).toBe(true);
    await expect(page.locator('.map-feedback-trigger')).toBeInViewport();
    await captureViewport(page, 'mapdrax');
    await fold.click();
    await expect(page.locator('#map-settings')).toBeVisible();
    await expect(page.locator('.leaflet-control-attribution')).toBeInViewport();
});

test('the map starts without wiki markers or a selected novel and remembers the folded controls', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1915, height: 943 });
    await login(page);
    await page.evaluate(() => localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cities":true}'));
    await page.route('**/maddraxikon-staedte', route => route.fulfill({ json: { query: { results: {
        // Keep the switch test independent of future additions to the curated map.
        'Wiki-Teststadt': { visibleWithFog: true, printouts: { Koordinaten: [{ lat: 47.22, lon: -1.55 }] } },
        Ambuur: { visibleWithFog: true, printouts: { Koordinaten: [{ lat: 53.55, lon: 9.99 }] } },
    } } } }));
    await openWorldMap(page);
    const fold = page.getByRole('button', { name: 'Kartensteuerung' });
    const wiki = page.getByRole('checkbox', { name: 'Wiki-Städte' });
    const marker = page.locator('#map img[title="Wiki-Teststadt"]');
    const novel = page.locator('#map [data-novel="21"]');
    await expect(novel).toHaveAttribute('aria-pressed', 'false');
    await expect(page.locator('[data-maddraxiversum-map]')).toBeInViewport({ ratio: 1 });
    await expect(page.locator('[data-journey-card]')).toBeHidden();
    await expect(page.getByRole('navigation', { name: 'Brotkrumen' })).toHaveCount(0);
    await expect(wiki).not.toBeChecked();
    await expect(marker).toHaveCount(0);
    await wiki.check();
    await expect(marker).toBeVisible();
    await expect(page.locator('#map img[title="Ambuur"]')).toHaveCount(0);
    await fold.press('Enter');
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('#map-settings')).toBeHidden();
    await expect(marker).toBeVisible();
    await novel.click();
    await expect(page.locator('[data-journey-card]')).toContainText('Plymeth');
    await page.reload();
    await expect(novel).toHaveAttribute('aria-pressed', 'false');
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator('[data-journey-card]')).toBeHidden();
    await fold.press('Space');
    await expect(fold).toHaveAttribute('aria-expanded', 'true');
    await expect(wiki).not.toBeChecked();
    await expect(marker).toHaveCount(0);
});

test('map labels remember their own switch and never reveal hidden names with fog', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1280, height: 900 });
    await login(page);
    await openWorldMap(page);
    const labels = page.getByRole('checkbox', { name: 'Beschriftungen' });
    const fog = page.getByRole('checkbox', { name: 'Kartennebel' });
    const names = page.locator('#map .maddraxiversum-label');
    const atlantic = names.filter({ hasText: 'Alanta-See' });
    const meeraka = names.filter({ hasText: 'Meeraka' });
    await expect(labels).toBeChecked();
    await expect(page.locator('[data-journey-view]')).toHaveCount(0);
    await page.locator('[data-map-controls]').getByRole('checkbox', { name: /Meeraka/ }).check();
    await expect(atlantic).toBeVisible();
    await expect(meeraka).toHaveCount(0);
    await fog.uncheck();
    await expect(meeraka).toBeVisible();
    await labels.uncheck();
    await expect(names).toHaveCount(0);
    await expect(fog).not.toBeChecked();
    await page.reload();
    await ready(page, '[data-maddraxiversum-map]');
    await expect(labels).not.toBeChecked();
    await expect(fog).toBeChecked();
    await expect(names).toHaveCount(0);
    await labels.check();
    await expect(page.locator('[data-map-controls]').getByRole('checkbox', { name: /Meeraka/ })).toBeChecked();
    // After reloading with labels disabled the first click fetches the fog catalogue.
    await expect(atlantic).toBeVisible({ timeout: 15_000 });
    await expect(meeraka).toHaveCount(0);
});

test('map labels switch ranges and summits together while the same relief tiles stay loaded', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    // The feature is ready before the asynchronous label catalogue has arrived.
    const [labelsLoaded] = await Promise.all([
        page.waitForResponse('**/karte/ittalya/beschriftungen'),
        openWorldMap(page),
    ]);
    expect(labelsLoaded.ok()).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    const labels = page.getByRole('checkbox', { name: 'Beschriftungen' });
    const fog = page.getByRole('checkbox', { name: 'Kartennebel' });
    const range = page.locator('#map .maddraxiversum-label--range').filter({ hasText: 'Eisgebirge' });
    const peak = page.locator('#map .maddraxiversum-label--peak').filter({ hasText: 'Vesuv' });
    await page.getByRole('checkbox', { name: 'Reiserouten' }).uncheck();
    await expect(peak.locator('.volcano')).toBeVisible();
    await expect(range).toHaveCount(0);
    const worldLabels = page.waitForResponse('**/karte/welt/beschriftungen');
    await fog.uncheck();
    expect((await worldLabels).ok()).toBe(true);
    await expect(range).toBeVisible();
    await expect(range).toHaveCSS('pointer-events', 'none');
    await expect(peak).toBeVisible();
    const tile = page.locator('#map .leaflet-tile-loaded[src*="/karte/welt/5/"]').first();
    await expect(tile).toBeVisible();
    const source = await tile.getAttribute('src');
    await labels.uncheck();
    await expect(page.locator('#map .maddraxiversum-label')).toHaveCount(0);
    await expect(tile).toHaveAttribute('src', source);
    await labels.check();
    await expect(range).toBeVisible();
    await expect(peak).toBeVisible();
    await fog.check();
    await expect(range).toHaveCount(0);
    await expect(peak).toBeVisible();
});

test('Bolluna labels the city once and keeps MX 2 clear of the city name', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    await openWorldMap(page);
    await ready(page, '[data-maddraxiversum-map]');
    // Erst auf Zoom 8 wechseln, dann den Schauplatz zwischen den Bedienfeldern zentrieren.
    await page.locator('#map .leaflet-control-zoom-in').click({ modifiers: ['Shift'] });
    await expectMapLayer(page, 'ittalya');
    await page.getByRole('button', { name: 'Romanliste' }).click();
    await page.locator('#journey-list').getByRole('button', { name: /Stadt der Verdammten/ }).click();
    await expect(page.getByRole('button', { name: 'Bolluna · Ruinenstadt' })).toBeInViewport();

    const name = page.locator('#map .maddraxiversum-label--place').filter({ hasText: /^Bolluna$/ });
    const caption = page.locator('#map .journey-name').filter({ hasText: /^Bolluna$/ });
    const novel = page.locator('#map [data-novel="2"]');
    await expect(novel).toHaveAttribute('aria-pressed', 'true');
    await expect(name).toBeInViewport();
    await expect(caption).toHaveCount(0);
    expect(await name.evaluate(element => {
        const a = element.getBoundingClientRect();
        return [...document.querySelectorAll('#map .journey-marker, #map .journey-name')].some(other => {
            const b = other.getBoundingClientRect();
            return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top;
        });
    })).toBe(false);
    await page.getByRole('checkbox', { name: 'Beschriftungen' }).uncheck();
    await expect(name).toHaveCount(0);
    await expect(caption).toHaveCount(0);
    await page.locator('[data-journey-card] [data-journey-close]').click();
    await novel.click();
    await expect(page.locator('[data-journey-card]')).toContainText('Stadt der Verdammten');
});

test('Rooma has a single interactive marker and shares its label switch with the map', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    await openWorldMap(page);
    await ready(page, '[data-maddraxiversum-map]');
    await zoomToMax(page);
    await page.getByRole('button', { name: 'Romanliste' }).click();
    await page.locator('#journey-list').getByRole('button', { name: /Rom sehen und sterben/ }).click();

    const marker = page.getByRole('button', { name: 'Rooma · Früherer Standort' });
    const name = page.locator('.maddraxiversum-label--place').filter({ hasText: 'Rooma' });
    const card = page.locator('[data-place-card]');
    await expect(marker).toBeInViewport();
    const fold = page.getByRole('button', { name: 'Kartensteuerung' });
    await fold.click();
    await marker.press('Enter');
    await expect(page.locator('[data-journey-card]')).toBeHidden();
    await expect(card).toBeVisible();
    await expect(card).toContainText('Was von Rooma blieb');
    await card.getByRole('button', { name: '2549' }).click();
    await expect(card).toContainText('Stadt der Cesaren-Welt');
    await page.keyboard.press('Escape');
    await expect(marker).toBeFocused();
    await expect(fold).toHaveAttribute('aria-expanded', 'false');
    await fold.click();
    await expect(name).toBeVisible();
    const labels = page.getByRole('checkbox', { name: 'Beschriftungen' });
    await labels.uncheck();
    await expect(name).toHaveCount(0);
    await marker.press('Space');
    await expect(card).toContainText('Was von Rooma blieb');
    await page.getByRole('checkbox', { name: 'Früherer Ort' }).uncheck();
    await expect(marker).toHaveCount(0);
    await expect(card).toBeHidden();
});

async function visitFogMap(page, lat, lng, zoom = 12) {
    await page.evaluate(position => {
        sessionStorage.setItem('omxfc.maddraxiversum.afterPurchase', JSON.stringify(position));
    }, { lat, lng, zoom });
    await page.goto('/maddraxiversum', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expect(page.getByRole('checkbox', { name: 'Kartennebel' })).toBeChecked();
}

async function expectDetailTiles(page, tile, zoom = 12, timeout = 15_000) {
    await expect(page.locator(`#map .leaflet-tile-loaded[src$="/karte/ittalya/${zoom}/${tile}"]`))
        .toHaveJSProperty('naturalWidth', 256, { timeout });
    const detailTiles = page.locator(`#map img.leaflet-tile[src*="/karte/ittalya/${zoom}/"]`);
    await expect.poll(() => detailTiles.evaluateAll(images =>
        images.length > 1 && images.every(image => image.complete && image.naturalWidth === 256)
    ), { timeout }).toBe(true);
}

test('New Jersey unlocks its coastal places separately from New York', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 40.12, -74.62, 8);
    const map = page.locator('#map');
    const harbour = map.getByRole('button', { name: 'Atlantic City · Fischersiedlung' });
    const village = map.getByRole('button', { name: 'Avalon · Zerstörtes Fischerdorf' });
    const former = map.getByRole('button', { name: 'Perth Amboy · Früherer Ort' });
    await expect(harbour).toHaveCount(0);
    await expect(village).toHaveCount(0);
    await map.getByRole('button', { name: 'New Jersey für 10 Baxx freischalten' }).click();
    const purchase = page.waitForResponse('**/laender/new-jersey/freischalten');
    await page.locator('[data-country-dialog]').getByRole('button', { name: 'Für 10 Baxx freischalten' }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /Atlantic City/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '75/97', 8);
    await expect(map.locator('.maddraxiversum-label--region').filter({ hasText: /^New Jersey$/ })).toBeInViewport();
    await expect(harbour).toBeInViewport();
    await expect(village).toBeInViewport();
    await expect(former).toHaveCount(0);
    await expect(map).toHaveAttribute('data-country-offers', /new-york/);
    await expect(map.getByRole('button', { name: /Nuu’ork ·/ })).toHaveCount(0);

    const labels = page.getByRole('checkbox', { name: 'Beschriftungen' });
    const villageName = map.locator('.maddraxiversum-label--place').filter({ hasText: /^Avalon$/ });
    await expect(villageName).toBeInViewport();
    await labels.uncheck();
    await expect(villageName).toHaveCount(0);
    await expect(village).toBeInViewport();
    await labels.check();
    await expect(villageName).toBeInViewport();
    await harbour.press('Enter');
    await page.getByRole('button', { name: 'Avalon · Z12' }).click();
    await expectDetailTiles(page, '1198/1563');
    await village.press('Enter');
    await expect(page.locator('[data-place-card]')).toContainText('Bibliothek');
    await visitFogMap(page, 40.508, -74.26);
    await expectDetailTiles(page, '1203/1543');
    await former.press('Space');
    await expect(page.locator('[data-place-card]')).toContainText('2039');
    await expect(page.locator('[data-place-card]')).not.toContainText('Grancentation');
});

test('the free island opens the Maryland offer and the purchase restores its Z12 plan', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 39.26, -76.3);
    const map = page.locator('#map');
    const island = map.getByRole('button', { name: 'Insel der Höllenhunde · Insel' });
    const preview = map.getByRole('button', { name: 'Insel der Höllenhunde · Ortsblatt freischalten' });
    await expect(island).toHaveCount(0);
    await preview.press('Enter');
    const buy = page.getByRole('button', { name: 'Für 30 Baxx freischalten' });
    await expect(buy).toBeEnabled();
    const purchase = page.waitForResponse('**/laender/maryland/freischalten');
    await buy.click();
    expect((await purchase).status()).toBe(201);
    await expect(island).toBeInViewport({ timeout: 30_000 });
    await expect(preview).toHaveCount(0);
    await expectDetailTiles(page, '1179/1561');
    await island.click();
    const open = page.getByRole('button', { name: 'Zum vergrößerten Ortsplan' });
    await open.click();
    const plan = page.getByRole('dialog', { name: 'Ortspläne von Maryland' });
    await expect(plan.locator('img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await expect(plan.locator('img')).toHaveAttribute('src', /ittalya\/maryland\/hoellenhunde/);
    await plan.getByRole('group', { name: 'Schauplätze' }).getByRole('button', { name: 'Bootsgrotte' }).click();
    await expect(plan.locator('h3')).toHaveText('Bootsgrotte');
    await plan.getByLabel('Beschriftungen').uncheck();
    await expect(plan.locator('.city-plan-label').first()).toBeHidden();
    await page.setViewportSize({ width: 390, height: 844 });
    await plan.getByRole('button', { name: 'Ostufer', exact: true }).click();
    const sites = plan.getByRole('group', { name: 'Schauplätze' });
    for (const name of ['Wirtshaus & Hof', 'Dorfplatz']) {
        await sites.getByRole('button', { name, exact: true }).click();
        await expect(plan.locator('h3')).toHaveText(name);
    }
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.keyboard.press('Escape');
    await expect(open).toBeFocused();
});

test('South Carolina unlocks both cities and keeps Chaalston at the same point in the coastal comparison', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 33.95, -80.95, 10);
    const map = page.locator('#map');
    await map.getByRole('button', { name: /South Carolina .*10 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/south-carolina/freischalten');
    await page.getByRole('button', { name: 'Für 10 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /Coolamba/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '281/409', 10, 60_000);
    await visitFogMap(page, 32.776475, -79.931051);
    await expectDetailTiles(page, '1138/1652', 12, 60_000);
    await map.getByRole('button', { name: /^Chaalston ·/ }).click();
    await page.getByRole('button', { name: 'Chaalston und die Bucht' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von South Carolina' });
    const terrain = dialog.locator('.city-plan-map img');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.getByText('Die Übergabe', { exact: true })).toBeVisible();
    await expect(dialog.locator('[data-site]')).toHaveCount(1);
    await dialog.locator('[data-plan-next]').click();
    await expect(terrain).toHaveAttribute('src', /south-carolina\/hoehenmodell/);
    await expect(terrain).toBeVisible();
    await expect(terrain).toHaveJSProperty('complete', true);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('.plan-reference')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-plan-groups] [data-section="binnenland"]').click();
    await dialog.locator('[data-plan-sections] [data-section="coolamba"]').click();
    await expect(terrain).toHaveAttribute('src', /south-carolina\/coolamba/);
    await expect(terrain).toBeVisible();
    await expect(terrain).toHaveJSProperty('complete', true);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await dialog.locator('[data-site="coolamba"]').press('Enter');
    await expect(dialog.getByText('Im Nordosten', { exact: true })).toBeVisible();
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label')).toBeHidden();
    await expect(dialog.locator('[data-site="coolamba"]')).toBeVisible();
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="south-carolina"]')
        .withTags(['wcag2a', 'wcag2aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('Arizona unlocks for 20 Baxx and links the Graancan to the refuge and the Dam', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 34.286667, -111.656944, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Jourlain')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Arizona .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/arizona/freischalten');
    await page.getByRole('button', { name: 'Für 20 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 36.048266, -111.923904);
    await expectDetailTiles(page, '774/1607', 12, 60_000);
    await map.getByRole('button', { name: /^Zuflucht der Kinder ·/ }).click();
    await page.getByRole('button', { name: 'Zum Lageplan der Zuflucht' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Arizona' });
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-scale]')).toBeHidden();
    await dialog.locator('[data-site="wasserfall"]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Wasserfall');
    await dialog.locator('[data-site="colorado"]').press('Enter');
    await dialog.locator('[data-plan-next]').press('Space');
    await expect(dialog.locator('.city-plan-map img')).toHaveAttribute('src', /arizona\/zuflucht/);
    await expect(dialog.locator('[data-plan-scale]')).toBeVisible();
    await dialog.locator('[data-plan-groups] [data-section="dam"]').click();
    await dialog.locator('[data-plan-sections] [data-section="innenplan"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2517');
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-site="halle"]').press('Enter');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Halle des Heilens');
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label').first()).toBeHidden();
    await expect(dialog.locator('[data-site="halle"]')).toBeVisible();
});

test('Oklahoma unlocks for 30 Baxx and links the station, the 2528 workshop and the caves', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 35.4, -97.8, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Tal der Nebel')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Oklahoma .*30 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/oklahoma/freischalten');
    await page.getByRole('button', { name: 'Für 30 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 35.4688, -97.516417);
    await expectDetailTiles(page, '938/1615', 12, 60_000);
    await expect(map.getByRole('button', { name: /^Oklahoma City ·/ })).toBeVisible();
    await map.getByRole('button', { name: /^Bahnhof ·/ }).click();
    await page.getByRole('button', { name: 'Zum Bahnhof von Oklahoma City' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Oklahoma' });
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152);
    const station = dialog.getByRole('button', { name: 'Endstation' });
    await expect(station.locator('small')).toHaveCSS('position', 'static');
    await expect(station.locator('small')).toHaveText('Trans-Meeraka-Express');
    await dialog.getByRole('button', { name: 'Zeitfenster' }).click();
    await dialog.getByRole('button', { name: 'Retrologen', exact: true }).click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2528');
    await expect(dialog.getByRole('button', { name: 'Werkstatt von Bob' })).toBeVisible();
    await dialog.getByRole('button', { name: 'Höhlen', exact: true }).click();
    await dialog.getByRole('button', { name: 'Kleinere Höhle' }).click();
    await dialog.locator('[data-plan-next]').press('Enter');
    await expect(dialog.locator('[data-plan-surface]')).toHaveJSProperty('naturalWidth', 1152);
    expect(await dialog.locator('.oklahoma-shore .place-symbol').evaluate(symbol =>
        getComputedStyle(symbol, '::before').display
    )).not.toBe('none');
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-plan-chapters] [data-section="heiliger-ort"]').press('Space');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Heiliger Ort');
    await dialog.locator('[data-plan-next]').click();
    await expect(dialog.locator('.city-plan-map img')).toHaveAttribute('src', /oklahoma\/quellsee/);
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label').first()).toBeHidden();
});

test('New Mexico unlocks independently for 30 Baxx and links the entrance to the depth plan', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 34.35, -106.14, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Zugang zum Zweiten Eden')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /New Mexico .*30 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/new-mexico/freischalten');
    await page.getByRole('button', { name: 'Für 30 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 36.2701, -107.7225);
    await expectDetailTiles(page, '822/1604', 12, 60_000);
    await map.getByRole('button', { name: /^Zugang zum Zweiten Eden ·/ }).click();
    await page.getByRole('button', { name: 'Tiefenplan öffnen' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von New Mexico' });
    await expect(dialog.locator('.city-plan-map')).toBeHidden();
    await dialog.locator('[data-plan-diagram="tiefenplan"] button[data-section="deposito"]').press('Enter');
    await expect(dialog.locator('[data-plan-diagram="deposito"]')).toBeVisible();
    await expect(dialog.locator('[data-plan-sections] button[data-section="deposito"]')).toBeFocused();
    await dialog.locator('[data-plan-next]').press('Space');
    await expect(dialog.locator('[data-plan-diagram="tiefe"]')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-plan-sections] button[data-section="tiefengrund"]').click();
    await expect(dialog.locator('[data-plan-diagram="tiefengrund"]')).toBeVisible();
    await dialog.locator('[data-plan-next]').click();
    const terrain = dialog.locator('.city-plan-map img');
    await expect(terrain).toHaveAttribute('src', /new-mexico\/eingang/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-profile]')).toBeHidden();
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label').first()).toBeHidden();
});

test('Arkansas unlocks the stone viaduct and the western bank for 10 Baxx', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 34.904722, -92.438889, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Steinviadukt')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Arkansas .*10 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/arkansas/freischalten');
    await page.getByRole('button', { name: 'Für 10 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 35.456892, -93.907642);
    await expectDetailTiles(page, '979/1616', 12, 60_000);
    await map.getByRole('button', { name: /^Steinviadukt ·/ }).click();
    await page.getByRole('button', { name: 'Zum Steinviadukt' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Arkansas' });
    const terrain = dialog.locator('.city-plan-map img');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-art="viadukt"]')).toBeVisible();
    await dialog.locator('[data-plan-next]').click();
    await expect(terrain).toHaveAttribute('src', /arkansas\/brueckenplan/);
    await dialog.locator('[data-site="mitte"]').click();
    await dialog.locator('[data-plan-next]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Die Kupplung');
    await dialog.locator('[data-plan-next]').click();
    await expect(dialog.locator('[data-plan-profile]')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-section="osten"]').click();
    await dialog.locator('[data-section="westufer"]').click();
    await expect(terrain).toHaveAttribute('src', /arkansas\/westufer/);
    await expect(dialog.locator('[data-site="westufer"]')).toBeVisible();
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label')).toBeHidden();
    await expect(dialog.locator('[data-site="westufer"]')).toBeVisible();
});

test('Texx unlocks the Panhandle and links the city plans and historical cutaways', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 31.666667, -99.45, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Fort Woodsboro')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Texx .*10 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/texx/freischalten');
    await page.getByRole('button', { name: 'Für 10 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 35.199167, -101.845);
    await expectDetailTiles(page, '889/1619', 12, 60_000);
    await map.getByRole('button', { name: /^Amarillo ·/ }).click();
    await page.getByRole('button', { name: 'Zum Medical Science Center' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Texx' });
    const terrain = dialog.locator('.city-plan-map img');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await dialog.locator('[data-site="amarillo-medical-science-center"] .city-plan-label').click();
    await dialog.locator('[data-plan-next]').click();
    await expect(terrain).toHaveAttribute('src', /texx\/medical-center/);
    await dialog.locator('[data-section="tower"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2521');
    await dialog.locator('[data-site="tower-4"]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Wartungshalle');
    await expect(dialog.locator('[data-plan-diagram="tower"] [data-plan-caption]')).toContainText('QUEEN VICTORIA');
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-section="greet-playns"]').click();
    await dialog.locator('[data-section="fort"]').click();
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-art="fort"]')).toBeVisible();
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label').first()).toBeHidden();
    await dialog.locator('[data-section="woodsboro"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2556');
    await expect(dialog.locator('[data-plan-art="fort"]')).toBeHidden();
    await expect(dialog.locator('[data-site="woodsboro"]')).toBeVisible();
});

test('Georgia unlocks Alentaa, the farm and the historical plans for 10 Baxx', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 32.683333, -83.416667, 10);
    const map = page.locator('#map');
    // Admins may also see the world catalogue. Only the personal fog flag changes on purchase.
    const farmVisible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Sutton-Farm')?.visibleWithFog
    );
    expect(await farmVisible()).toBe(false);
    await map.getByRole('button', { name: /Georgia .*10 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/georgia/freischalten');
    await page.getByRole('button', { name: 'Für 10 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(farmVisible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '274/413', 10, 60_000);
    await visitFogMap(page, 33.756944, -84.390278);
    await expectDetailTiles(page, '1087/1639', 12, 60_000);
    await map.getByRole('button', { name: /^Alentaa ·/ }).click();
    await page.getByRole('button', { name: 'Alentaa und seine Schauplätze' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Georgia' });
    const terrain = dialog.locator('.city-plan-map img');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.getByText('Die Stadt der Doggars', { exact: true })).toBeVisible();
    const next = dialog.locator('[data-plan-next]');
    await next.click();
    await expect(terrain).toHaveAttribute('src', /georgia\/stadtplan/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('p.plan-annotation')).toContainText('gemeinsamen Ortsblatt');
    await expect(dialog.locator('[data-site]')).toHaveCount(3);
    await dialog.getByRole('button', { name: 'Großer Ring' }).press('Enter');
    await expect(dialog.locator('[data-plan-description]')).toContainText('von Taylor');
    await dialog.locator('[data-plan-groups] [data-section="umgebung"]').click();
    await dialog.locator('[data-section="sutton-farm"]').click();
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await dialog.locator('[data-site="sutton-farm"]').press('Space');
    await next.click();
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-art="hofstelle"]')).toBeVisible();
    await next.click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2555');
    await expect(dialog.locator('[data-plan-art="hofstelle"]')).toBeHidden();
    await expect(dialog.locator('[data-plan-art="hof"]')).toBeVisible();
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await dialog.locator('[data-site="brunnen"] .city-plan-label').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Brunnen');
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-section="rollfeld"]').click();
    await expect(terrain).toHaveAttribute('src', /georgia\/rollfeld/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2117');
    const hole = dialog.locator('[data-site="eisloch"]');
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(hole.locator('.city-plan-label')).toBeHidden();
    await expect(dialog.locator('p.plan-annotation')).toBeHidden();
    await hole.press('Enter');
    await expect(dialog.locator('[data-plan-description]')).toContainText('Oktopoo');
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="georgia"]')
        .withTags(['wcag2a', 'wcag2aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('North Carolina unlocks Roanoke and the XL-339 plans for 15 Baxx', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 35.5, -80, 10);
    const map = page.locator('#map');
    await map.getByRole('button', { name: /North Carolina .*15 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/north-carolina/freischalten');
    await page.getByRole('button', { name: 'Für 15 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /XL-339/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '284/403', 10, 60_000);
    await visitFogMap(page, 35.938333, -75.709722);
    await expectDetailTiles(page, '1186/1609', 12, 60_000);
    await map.getByRole('button', { name: /^Roanoke ·/ }).click();
    await page.getByRole('button', { name: 'Roanoke und die Klippe' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von North Carolina' });
    const plans = dialog.locator('.nc-figure img');
    await expect(plans).toHaveCount(7);
    await expect.poll(() => plans.evaluateAll(images => images.every(image => image.naturalWidth > 0))).toBe(true);
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    const next = dialog.locator('[data-plan-next]');
    await next.click();
    const tunnel = dialog.getByRole('button', { name: '3 · Tunnel' });
    await tunnel.locator('.nc-pin').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Tunnel');
    await dialog.locator('[data-plan-diagram="klippe"] [data-plan-reset]').click();
    await next.click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('1587');
    await next.click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('1588');
    await dialog.locator('[data-plan-groups] [data-section="roanoke-research"]').click();
    await next.click();
    await next.click();
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.setViewportSize({ width: 390, height: 844 });
    const mess = dialog.getByRole('button', { name: '5 · Messe' });
    await mess.press('Space');
    await expect(dialog.locator('[data-plan-description]')).toContainText('Meer');
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(mess.locator('.nc-pin')).toBeHidden();
    await expect(mess).toBeVisible();
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="north-carolina"]')
        .withTags(['wcag2a', 'wcag2aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('Tennessee unlocks Godswill, the 2517 bridges and Greaseland for 20 Baxx', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 35.81, -86.05, 10);
    const map = page.locator('#map');
    await map.getByRole('button', { name: /Tennessee .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/tennessee/freischalten');
    await page.getByRole('button', { name: 'Für 20 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /Godswill/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '267/402', 10, 60_000);
    await visitFogMap(page, 35.972778, -83.942222);
    await expectDetailTiles(page, '1092/1608', 12, 60_000);
    await map.getByRole('button', { name: /^Godswill ·/ }).click();
    await page.getByRole('button', { name: 'Godswill und St. Pain' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Tennessee' });
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await dialog.locator('[data-plan-next]').click();
    await expect(dialog.getByRole('button', { name: '2 · Schankhaus' })).toBeVisible();
    await dialog.locator('[data-plan-next]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2517');
    await expect(dialog.locator('.tn-hut')).toHaveCount(120);
    await dialog.getByRole('button', { name: '5 · Gefängnis' }).press('Enter');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Gefängnis');
    await dialog.locator('[data-plan-groups] [data-section="suedviertel"]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-section="anwesen"]').click();
    await dialog.locator('[data-plan-next]').click();
    await dialog.locator('[data-plan-next]').click();
    const mirror = dialog.getByRole('button', { name: '6 · Wandspiegel' });
    await mirror.press('Space');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Wandspiegel');
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(mirror.locator('strong')).toBeHidden();
    await expect(mirror.locator('.tn-number')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('Virginia unlocks Armystan and the historical Norfolk base for 30 Baxx', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1280, height: 900 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 37.56, -78.65, 10);
    const map = page.locator('#map');
    await map.getByRole('button', { name: /Virginia .*30 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/virginia/freischalten');
    await page.getByRole('button', { name: 'Für 30 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /Armystan/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '288/396', 10, 60_000);
    await visitFogMap(page, 36.63115, -80.732017);
    await expectDetailTiles(page, '1129/1599', 12, 60_000);
    await map.getByRole('button', { name: /^Armystan ·/ }).click();
    await page.getByRole('button', { name: 'Armystan und die Grotte' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Virginia' });
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await dialog.getByRole('button', { name: 'Zum Ausschnitt · Schnitt' }).click();
    await dialog.getByRole('button', { name: '03 · Luke im Computersaal', exact: true }).press('Enter');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Luke im Computersaal');
    await expect(dialog.locator('[data-plan-surface]')).toHaveJSProperty('naturalWidth', 1152);
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.armystan-rooms span').first()).toBeHidden();
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-plan-groups] [data-section="kueste"]').click();
    await dialog.getByRole('button', { name: 'Basis 2554', exact: true }).click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2554');
    await expect(dialog.locator('.plan-exclusion')).toBeVisible();
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await dialog.locator('[data-section="naval-station"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2556');
    await expect(dialog.locator('.plan-exclusion')).toHaveCount(0);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('Floydaa unlocks Tor’is and the historical plans for 30 Baxx', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1200, height: 800 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 28.34, -81.55, 9);
    const map = page.locator('#map');
    await map.getByRole('button', { name: /Floydaa .*30 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/floydaa/freischalten');
    await page.getByRole('button', { name: 'Für 30 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect(map).toHaveAttribute('data-places', /Tor’is/, { timeout: 30_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await expectDetailTiles(page, '140/213', 9, 30_000);
    await visitFogMap(page, 26.94945, -80.78872);
    await expectDetailTiles(page, '1128/1729', 12, 30_000);
    await map.getByRole('button', { name: /^Tor’is ·/ }).click();
    await page.getByRole('button', { name: 'Zum Seeschnitt von Tor’is' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Floydaa' });
    await dialog.getByRole('button', { name: '03 · Bewachte Zugänge' }).press('Enter');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Bewachte Zugänge');
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.toris-name').first()).toBeHidden();
    await dialog.getByRole('button', { name: 'Canaral', exact: true }).click();
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2517');
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.getByRole('button', { name: 'Rückblick', exact: true }).click();
    await dialog.getByRole('button', { name: 'Perrine', exact: true }).first().click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Perrine');
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
});

test('Waashton unlocks for 50 Baxx and shares labels and fog with its city plan', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 38.8955, -76.987);
    const map = page.locator('#map');
    const city = map.getByRole('button', { name: 'Waashton · Stadt' });
    await expect(city).toHaveCount(0);
    await map.getByRole('button', { name: 'District of Columbia für 50 Baxx freischalten' }).click();
    const purchase = page.waitForResponse('**/laender/district-of-columbia/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect(city).toBeInViewport({ timeout: 30_000 });
    await expect(map).toHaveAttribute('data-country-offers', /sylvaania/);
    // Verify the actual purchase reload, including its restored Z12 viewport.
    await expectDetailTiles(page, '1171/1566');
    const names = map.locator('.maddraxiversum-label--place');
    for (const name of ['Waashton', 'Hydritenstation', 'Pentagon-Bunker', 'Maarina am Tidal Basin', 'Eerokaar', 'Mayfair', 'Takeo Industries']) {
        await expect(names.filter({ hasText: name })).toBeInViewport();
    }
    await city.press('Enter');
    const open = page.locator('[data-place-zoom]');
    await open.click();
    const plan = page.getByRole('dialog', { name: 'Stadtplan von Waashton' });
    await expect(plan.locator('img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    const house = plan.getByRole('group', { name: 'Schauplätze' }).getByRole('button', { name: 'Weißes Haus' });
    await house.click();
    await expect(plan.locator('h3')).toHaveText('Das Weiße Haus');
    await plan.locator('[data-plan-next]').click();
    await expect(plan.locator('h3')).toHaveText('Am Weißen Haus');
    await plan.getByLabel('Beschriftungen').uncheck();
    await expect(plan.locator('.city-plan-label').first()).toBeHidden();
    await plan.getByLabel('Kartennebel').uncheck();
    await expect(plan.locator('img')).toHaveAttribute('src', /welt\/waashton\/weisses-haus/);
    await page.keyboard.press('Escape');
    await expect(plan).toBeHidden();
    await expect(open).toBeFocused();
    await expect(page.locator('[data-maddraxiversum-labels]')).not.toBeChecked();
    await expect(page.locator('[data-maddraxiversum-fog]')).not.toBeChecked();
});

test('Sylvaania opens the three sites around Oorvisto without unlocking the neighbouring states', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 40.9, -77.716667, 8);
    const map = page.locator('#map');
    const state = map.locator('.maddraxiversum-label--region').filter({ hasText: /^Sylvaania$/ });
    await expect(state).toHaveCount(0);
    await map.getByRole('button', { name: 'Sylvaania für 10 Baxx freischalten' }).click();
    const purchase = page.waitForResponse('**/laender/sylvaania/freischalten');
    await page.locator('[data-country-dialog]').getByRole('button', { name: 'Für 10 Baxx freischalten' }).click();
    expect((await purchase).status()).toBe(201);
    await expect(state).toBeInViewport({ timeout: 30_000 });
    await expect(map).toHaveAttribute('data-country-offers', /new-york/);
    await expect(map).toHaveAttribute('data-country-offers', /new-jersey/);
    await visitFogMap(page, 40.0185, -78.618);
    await expectDetailTiles(page, '1153/1550');
    const card = page.locator('[data-place-card]');
    for (const name of ['Oorvisto', 'Morrow-See', 'Haasrobb Inn']) {
        await expect(map.locator('.maddraxiversum-label--place').getByText(name, { exact: true })).toBeVisible();
        await map.getByRole('button', { name: new RegExp('^' + name + ' ·') }).press('Enter');
        await expect(card.locator('[data-place-field="name"]')).toHaveText(name);
        await page.keyboard.press('Escape');
    }
    await map.getByRole('button', { name: 'Oorvisto · Kleinstadt' }).press('Enter');
    const enlarge = card.getByRole('button', { name: 'Zum vergrößerten Ortsplan' });
    await enlarge.click();
    const plan = page.getByRole('dialog', { name: 'Ortsplan von Oorvisto' });
    await expect(plan).toHaveAccessibleDescription(/Morrow-See liegt nordwestlich der Stadt.*Haasrobb Inn am südöstlichen Ortsausgang/);
    await expect(plan.locator('img')).toHaveJSProperty('naturalWidth', 256);
    await expect(plan.getByRole('listitem')).toHaveCount(10);
    const legend = await plan.getByRole('list').ariaSnapshot();
    expect(legend).toContain('am Südostende des Morrow-Sees, nördlich von Oorvisto');
    expect(legend).toContain('unmittelbar nördlich des Haasrobb Inn');
    await expect(plan.locator('img')).toHaveAttribute('src', /\/karte\/ittalya\/12\/1153\/1550$/);
    await page.keyboard.press('Escape');
    await expect(enlarge).toBeFocused();
    await enlarge.press('Enter');
    await page.setViewportSize({ width: 390, height: 844 });
    await expect.poll(() => plan.evaluate(element => element.scrollWidth <= element.clientWidth)).toBe(true);
    await plan.getByRole('button', { name: 'Haasrobb Inn' }).click();
    await expect(plan).toBeHidden();
    await expect(card.locator('[data-place-field="name"]')).toHaveText('Haasrobb Inn');
});

test('the Nordmeer shows Byornia and Torkur on the detailed map with fog', async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    const visit = async (lat, lng, tile, name) => {
        await visitFogMap(page, lat, lng);
        await expectDetailTiles(page, tile);
        await page.getByRole('button', { name, exact: true }).press('Enter');
    };

    await visit(74.503611, 19.001111, '2264/747', 'Byornia · Hafenstadt');
    const fort = page.locator('#map .maddraxiversum-label').filter({ hasText: 'Fort Nyflheim' });
    await expect(fort).toBeVisible({ timeout: 15_000 });
    await page.keyboard.press('Escape');
    await expect(fort).toHaveCount(0);

    await visit(61.932837, -175.472616, '51/1144', 'Torkur · Hydritenstadt');
    const card = page.locator('[data-place-card]');
    await expect(card).toContainText('Hydrosseum');
    await expect(card.getByRole('figure')).toContainText('11 km von West nach Ost');
});

test('Sub’Sisco keeps a single name clear of both Expedition markers under fog', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    // Ein manueller Zykluswechsel zentriert die gesamte Expedition.
    await page.evaluate(() => localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3]}'));
    await visitFogMap(page, 37.791996, -122.404105, 8);
    await expect(page.locator('[data-map-controls]').getByRole('checkbox', { name: /Expedition/ })).toBeChecked();
    const map = page.locator('#map');
    const name = map.locator('.maddraxiversum-label--place').filter({ hasText: /^Sub’Sisco$/ });
    await expect(map.locator('[data-novel="58"]')).toBeInViewport();
    await expect(map.locator('[data-novel="59"]')).toBeInViewport();
    await expect(name).toBeInViewport();
    await expect(map.locator('.journey-name').filter({ hasText: 'Sub’Sisco' })).toHaveCount(0);
    await map.locator('[data-novel="59"]').click();
    await expect(page.locator('[data-journey-card]')).toContainText('Das Experiment');
    await expect(name).toBeInViewport();
});

test('the Pazifa-See opens the atoll profile and the two separate Mariana sites under fog', async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    await visitFogMap(page, -11.993, -148.46, 8);
    const map = page.locator('#map');
    await map.getByRole('button', { name: 'Kalan Nauri · Zoomstufe 12' }).press('Enter');
    await expectDetailTiles(page, '358/2185');
    await map.getByRole('button', { name: 'Kalan Nauri · Schauplatz öffnen' }).press('Space');
    await expect(map.locator('.map-scene figure')).toContainText('Schnittmitte ca. 483 m');
    await expect(map.locator('.map-scene h3')).toBeInViewport();
    const labels = page.getByRole('checkbox', { name: 'Beschriftungen' });
    await labels.uncheck();
    await expect(map.locator('.map-scene')).toHaveCount(0);
    await labels.check();

    await visitFogMap(page, 11.361, 142.587);
    await expectDetailTiles(page, '3670/1917');
    await expect(map.getByRole('button', { name: 'Gilam’esh’gad · Verlassene Hydritenstadt' })).toBeVisible();
    await map.getByRole('button', { name: 'Forschungsstation · Station der Hydriten' }).press('Enter');
    const card = page.locator('[data-place-card]');
    await expect(card).toContainText('Fria’na');
    await expect(card.getByRole('figure')).toContainText('43 km von West nach Ost');
});

test('the two Midaa-See labels off Ausala zoom to Orbargol and the Ashmore islands', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    const map = page.locator('#map');
    const sea = map.getByRole('button', { name: 'Midaa-See · Zoomstufe 12' });

    await visitFogMap(page, -13.760728, 120.215149, 8);
    await sea.click();
    await expectDetailTiles(page, '3434/2214');
    await expect(map.getByRole('button', { name: 'Orbargol · Hydritenstadt' })).toBeInViewport();

    await visitFogMap(page, -13.549881, 124.370728, 8);
    await sea.press('Enter');
    await expectDetailTiles(page, '3447/2188');
    await expect(map.getByRole('button', { name: 'Ashmore-Inseln · Schauplatz öffnen' })).toBeInViewport();
});

test('the Midaa-See opens Orbargol and the offshore Schelfland islands with fog', async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    await visitFogMap(page, -14.46, 121.885, 7);
    const map = page.locator('#map');
    await map.getByRole('button', { name: 'Orbargol · Hydritenstadt' }).press('Enter');
    const card = page.locator('[data-place-card]');
    await card.getByRole('button', { name: 'Zur Detailansicht · Z12' }).press('Space');
    await expectDetailTiles(page, '3434/2214');
    const plan = card.getByAltText(/Stadtplan von Orbargol/);
    await expect.poll(() => plan.evaluate(image => image.naturalWidth)).toBeGreaterThan(0);
    await expect(card.getByRole('figure')).toContainText('Schnittmitte ca. 369 m');

    await visitFogMap(page, -78.034, 166.85);
    await expectDetailTiles(page, '3946/3517');
    await map.getByRole('button', { name: 'Hergé · Schauplatz öffnen' }).press('Enter');
    await expect(map.locator('.map-scene')).toContainText('Biotief');
});

test('Dreizehn Inseln open from Sveedi and keep the map under the sections on desktop and mobile', async ({ page }, testInfo) => {
    test.setTimeout(300_000);
    page.setDefaultNavigationTimeout(60_000);
    await page.setViewportSize({ width: 1512, height: 916 });
    await login(page);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', r => {
        if (r.url().includes('/inseln/') && r.status() >= 400) errors.push(r.url());
    });
    await page.goto('/maddraxiversum?lat=56.161111&lng=15.5875&zoom=12', { timeout: 90_000 });
    await ready(page, '[data-maddraxiversum-map]');
    const map = page.locator('#map');
    const ui = page.locator('[data-millan]');
    const dialog = ui.locator('dialog');
    const title = ui.locator('.millan-story h3');
    const directory = ui.locator('[data-millan-directory]');
    const shot = async name => {
        await ui.locator('dialog[open] img').evaluateAll(images => Promise.all(images.map(img => img.decode())));
        if (name === 'burg' || name === 'dorf-mobil') {
            await expect.poll(() => map.locator('img.leaflet-tile[src*="/inseln/16/"]').evaluateAll(tiles =>
                tiles.length > 0 && tiles.every(img => img.complete && img.naturalWidth === 256
                    && img.classList.contains('leaflet-tile-loaded'))), { timeout: 60_000 }).toBe(true);
        }
        await page.screenshot({ path: testInfo.outputPath('inseln-' + name + '.png') });
    };
    await map.getByRole('button', { name: /Kalskroona · Bewohnte Ruinenstadt/ }).press('Enter');
    await page.getByRole('button', { name: 'Dreizehn Inseln erkunden' }).click();
    await expect(dialog).toHaveAttribute('data-plate', 'inselgruppe', { timeout: 60_000 });
    await expect(dialog.locator('[data-spot]')).toHaveCount(19);
    await shot('gruppe');
    await dialog.locator('[data-spot="01"]').click();
    await expect(title).toHaveText('Königsfestung');
    await expect(map.locator('.leaflet-tile-loaded[src*="/inseln/16/35597/20447"]').first()).toBeVisible({ timeout: 60_000 });
    await shot('burg');
    await ui.locator('[data-level="18"]').click();
    await expect(map.locator('.leaflet-tile-loaded[src*="/inseln/18/142389/81790"]').first()).toBeVisible({ timeout: 60_000 });
    await ui.locator('[data-cut=festungsschnitt]').click();
    for (const id of ['35a', '35b', '35c', '03', '48']) {
        await dialog.locator('[data-spot="' + id + '"]').click();
        await expect(dialog.locator('h3')).toContainText(id + ' · ');
    }
    await shot('schnitt');
    await page.keyboard.press('Escape');
    await expect(ui.locator('[data-level="18"]')).toHaveAttribute('aria-current', 'true');
    const paths = ui.locator('[data-layer=sewer]');
    await expect(paths).not.toBeChecked();
    await paths.check();
    await expect(map.locator('.leaflet-overlay-pane path').first()).toBeVisible();
    await paths.uncheck();
    await expect(map.locator('[data-pin="03"]')).toBeHidden();
    await ui.locator('[data-cut=kalter-sund]').click();
    await expect(dialog.locator('[data-spot="54"]')).toHaveCount(0);
    await dialog.locator('[data-compare]').click();
    await dialog.locator('[data-spot="51c"]').click();
    await expect(dialog.locator('h3')).toHaveText('51c · Rønne');
    await dialog.locator('[data-compare]').click();
    await expect(dialog.locator('h2')).toHaveText('Kalter Sund');
    await page.keyboard.press('Escape');

    await page.setViewportSize({ width: 390, height: 844 });
    await directory.click();
    await ui.locator('[data-inseln-search]').fill('Dorf am Palast');
    await ui.locator('#millan-index [data-locate="02"]').click();
    await expect(title).toHaveText('Hauptsiedlung');
    await expect(map.locator('.leaflet-tile-loaded[src*="/inseln/16/35585/20458"]').first()).toBeVisible({ timeout: 60_000 });
    await shot('dorf-mobil');
    await directory.click();
    await ui.locator('[data-inseln-search]').fill('21d');
    await ui.locator('#millan-index [data-locate="21d"]').click();
    await expect(title).toHaveText('Pfahldorf am Nordhafen');
    await ui.locator('[data-region=inseln]').click();
    await shot('gruppe-mobil');
    await dialog.locator('[data-spot="27"]').click();
    await expect(title).toHaveText('Lou’fer-Rin’go');
    await ui.locator('[data-millan-back]').click();
    await expect(ui).toBeHidden();
    await expect(map.locator('[data-pin]')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('Parii opens from the Fraace ruin, keeps the map under both sections and reaches all four breaches', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    page.setDefaultNavigationTimeout(60_000);
    await page.setViewportSize({ width: 1512, height: 916 });
    await login(page);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', r => {
        if (r.url().includes('/parii/') && r.status() >= 400) errors.push(r.url());
    });
    await page.goto('/maddraxiversum?lat=48.856667&lng=2.351667&zoom=12', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    const map = page.locator('#map');
    const ui = page.locator('[data-millan]');
    const title = ui.locator('.millan-story h3');
    const city = map.getByRole('button', { name: 'Parii · Ruinenstadt · Austausch 2549' });
    const dialog = ui.locator('dialog');
    const directory = ui.locator('[data-millan-directory]');
    const open = async () => {
        await city.press('Enter');
        await page.getByRole('button', { name: 'Parii erkunden' }).click();
        await expect(title).toHaveText('Zwischen Turm und Palast', { timeout: 60_000 });
        for (const id of ['01', '02']) await expect(map.locator('[data-pin="' + id + '"]')).toBeVisible();
    };
    const shot = async name => {
        await ui.locator('dialog[open] img').evaluateAll(images => Promise.all(images.map(img => img.decode())));
        await expect.poll(() => map.locator('img.leaflet-tile[src*="/parii/"]').evaluateAll(tiles =>
            tiles.every(img => img.complete && img.naturalWidth === 256 && img.classList.contains('leaflet-tile-loaded'))),
        { timeout: 45_000 }).toBe(true);
        await page.screenshot({ path: testInfo.outputPath('parii-' + name + '.png') });
    };
    await open();
    await expect(ui.locator('[data-layer=history]')).toBeHidden();
    await expect(directory).toHaveText('Alle 34 Orte');
    await expect(ui.locator('[data-cut=turmschnitt] img')).toHaveJSProperty('naturalWidth', 1536, { timeout: 30_000 });
    await shot('seine');
    await ui.locator('[data-region=pariiStadt]').click();
    await expect(title).toHaveText('Innerhalb des Rings');
    await shot('stadt');
    await ui.locator('[data-region=turm]').click();
    await ui.locator('[data-layer=sewer]').check();
    await expect(map.locator('[data-pin="31"]')).toBeVisible();
    await expect(map.locator('.leaflet-tile-loaded[src*="/parii/16/33185/22545"]').first()).toBeVisible({ timeout: 45_000 });
    await shot('turm');
    const cut = ui.locator('[data-cut=turmschnitt]');
    await cut.press('Enter');
    await expect(dialog.locator('h3')).toHaveText('32 · Zweite Plattform');
    await dialog.locator('.atlas-choices button').first().click();
    await expect(dialog.locator('h3')).toHaveText('31 · Gewölbe');
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1536);
    await shot('schnitt');
    await page.keyboard.press('Escape');
    await expect(cut).toBeFocused();
    await expect(ui.locator('[data-layer=sewer]')).toBeChecked();
    await ui.locator('[data-region=palast]').click();
    await map.locator('[data-pin="23"]').click();
    await expect(dialog.locator('h3')).toHaveText('23 · Glaspyramide');
    await dialog.locator('.atlas-choices button').nth(1).click();
    await expect(dialog.locator('h3')).toHaveText('24 · Thronsaal');
    await dialog.getByRole('button', { name: 'Zurück zur Karte' }).click();
    await ui.locator('[data-region=pariiInsel]').click();
    await expect(map.locator('[data-pin="03"]')).toBeVisible();
    await ui.locator('[data-region=gassen]').click();
    await ui.locator('[data-level="18"]').click();
    await expect(map.locator('.leaflet-tile-loaded[src*="/parii/18/132758/90195"]').first()).toBeVisible({ timeout: 45_000 });
    await expect(map.locator('[data-pin="10"]')).toBeVisible();
    await shot('gassen');
    await ui.locator('[data-millan-back]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await open();
    await expect(cut).toBeInViewport();
    await shot('mobil');
    await ui.locator('[data-cut=palastschnitt]').click();
    await expect(dialog.locator('h3')).toHaveText('24 · Thronsaal');
    await page.keyboard.press('Escape');
    await ui.locator('[data-region=pariiWall]').click();
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1536);
    await shot('wall');
    await dialog.locator('.atlas-choices button').filter({ hasText: 'Nordosten' }).click();
    await expect(title).toHaveText('Durchbruch im Nordosten');
    for (const [id, direction] of [['47c', 'Südosten'], ['47d', 'Südwesten'], ['47a', 'Norden']]) {
        await ui.locator('[data-millan-related] [data-locate="' + id + '"]').click();
        await expect(title).toHaveText('Durchbruch im ' + direction);
    }
    await directory.click();
    await ui.locator('#millan-index [data-locate="07"]').click();
    await expect(title).toHaveText('La Sante');
    await ui.locator('[data-millan-back]').click();
    await expect(city).toBeInViewport();
    expect(errors).toEqual([]);
});

test('Landán opens from both world markers and preserves the map under the plates', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    page.setDefaultNavigationTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', r => {
        if (r.url().includes('/landan/') && r.status() >= 400) errors.push(r.url());
    });
    await page.goto('/maddraxiversum?lat=51.505&lng=-0.124&zoom=12', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    const map = page.locator('#map');
    const ui = page.locator('[data-millan]');
    const title = ui.locator('.millan-story h3');
    const current = ui.locator('[data-level][aria-current=true]:visible');
    const city = map.getByRole('button', { name: 'Landán · Ruinenstadt' });
    const bunker = map.getByRole('button', { name: 'Bunker London · Verlassener Bunker' });
    const openLake = async () => {
        await city.press('Enter');
        await page.getByRole('button', { name: 'Landán erkunden' }).click();
        await expect(title).toHaveText('Im Krater der City', { timeout: 60_000 });
        await expect(map.locator('[data-pin="05"]')).toBeVisible();
        await expect(map.locator('[data-pin="08"]')).toBeVisible();
    };
    await openLake();
    await expect(ui.locator('[data-layer=history]')).toBeHidden();
    await expect(ui.locator('[data-layer=sewer]')).toBeHidden();
    await expect(map.locator('img.leaflet-image-layer').first()).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath('landan-see.png') });
    await ui.getByRole('button', { name: 'Zur Tempelinsel' }).click();
    await expect(current).toHaveAttribute('data-level', '18');
    await expect(map.locator('.leaflet-tile-loaded[src*="/landan/18/131007/87161"]').first()).toBeVisible({ timeout: 45_000 });
    await page.screenshot({ path: testInfo.outputPath('landan-tempel.png') });
    const directory = ui.locator('[data-millan-directory]');
    const index = ui.locator('#millan-index');
    await directory.click();
    await expect(index.locator('section button')).toHaveCount(45);
    await index.locator('summary').click();
    await expect(index.locator('details button')).toHaveCount(21);
    await index.locator('details [data-locate="03b"]').click();
    await expect(title).toHaveText('Waterloo Bridge');
    await ui.locator('[data-millan-related] [data-locate="03e"]').click();
    await expect(title).toHaveText('Brücke an der Klinik');
    await ui.locator('[data-millan-back]').click();
    await bunker.press('Enter');
    await page.getByRole('button', { name: 'Bunkertor erkunden' }).click();
    await expect(title).toHaveText('Bunkertor', { timeout: 60_000 });
    await expect(current).toHaveAttribute('data-level', '17');
    const gate = map.locator('[data-pin="29"]');
    await expect(gate).toHaveAttribute('aria-pressed', 'true');
    const position = await gate.boundingBox();
    const cutaway = ui.getByRole('button', { name: 'Bunkerschnitt öffnen' });
    await cutaway.press('Enter');
    const dialog = ui.locator('dialog');
    await expect(dialog.locator('h3')).toHaveText('A · Das aufgerissene Tor');
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1536, { timeout: 45_000 });
    await dialog.locator('[data-plate-labels]').click();
    await expect(dialog.locator('[data-plate-labels]')).toHaveAttribute('aria-pressed', 'false');
    await dialog.locator('[data-plate-labels]').click();
    await dialog.locator('.atlas-drawing button').nth(2).click();
    await expect(dialog.locator('h3')).toHaveText('C · Der Geheimgang');
    await page.screenshot({ path: testInfo.outputPath('landan-schnitt.png') });
    await page.keyboard.press('Escape');
    await expect(cutaway).toBeFocused();
    expect(await gate.boundingBox()).toEqual(position);
    await ui.locator('[data-millan-related] [data-locate="31"]').click();
    await cutaway.click();
    await expect(dialog.locator('h3')).toHaveText('D · Im Brückensockel');
    await expect(dialog.locator('[data-plate-labels]')).toHaveAttribute('aria-pressed', 'true');
    await dialog.locator('header [data-plate-close]').click();
    await expect(title).toHaveText('Westminster Bridge');
    await ui.locator('[data-millan-back]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await openLake();
    await expect(current).toHaveAttribute('data-level', /^(13|14)$/);
    await page.screenshot({ path: testInfo.outputPath('landan-mobil.png') });
    await directory.click();
    await index.locator('section [data-locate="45"]').click();
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1536, { timeout: 45_000 });
    await expect(dialog.locator('.atlas-drawing button')).toHaveCount(9);
    await dialog.locator('.atlas-choices button').last().click();
    await expect(dialog.locator('h3')).toHaveText('45 · Dörfer auf den Osthügeln');
    await page.screenshot({ path: testInfo.outputPath('landan-umland.png') });
    await page.keyboard.press('Escape');
    await expect(directory).toBeFocused();
    await expect(title).toHaveText('Im Krater der City');
    await ui.locator('[data-millan-back]').click();
    await expect(city).toBeVisible();
    expect(errors).toEqual([]);
});

test('Bryssels opens at the Atomium and keeps the map under both illustrations', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    page.setDefaultNavigationTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', r => {
        if (r.url().includes('/bryssels/') && r.status() >= 400) errors.push(r.url());
    });
    await page.goto('/maddraxiversum?lat=50.895&lng=4.341&zoom=12', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    const map = page.locator('#map');
    const ui = page.locator('[data-millan]');
    const current = ui.locator('[data-level][aria-current=true]:visible');
    const village = map.getByRole('button', { name: 'Bryssels · Dorf' });
    await expect(village).toHaveCount(1);
    await village.press('Enter');
    await page.getByRole('button', { name: 'Bryssels erkunden' }).click();
    await expect(current).toHaveAttribute('data-level', '16', { timeout: 60_000 });
    await expect(ui.locator('[data-layer=history]')).toBeHidden();
    await expect(ui.locator('[data-layer=sewer]')).toBeHidden();
    await expect(ui.locator('.coellen-controls')).toBeHidden();
    const pin = map.locator('[data-pin="01"]');
    await expect(pin).toBeVisible();
    await expect(map.locator('.leaflet-tile-loaded[src*="/bryssels/16/"]').first()).toBeVisible({ timeout: 45_000 });
    await page.screenshot({ path: testInfo.outputPath('bryssels-desktop.png') });
    const center = await pin.boundingBox();
    const spheres = ui.getByRole('button', { name: 'Kugeln ansehen' });
    await spheres.press('Enter');
    const dialog = ui.locator('dialog');
    const image = dialog.locator('img');
    await expect(image).toHaveJSProperty('naturalWidth', 900, { timeout: 45_000 });
    await dialog.locator('.atlas-drawing button').filter({ hasText: 'C' }).click();
    await expect(dialog.locator('h3')).toHaveText('C · Das letzte Seil');
    await dialog.locator('[data-compare]').click();
    await expect(image).toHaveAttribute('src', /kugeln-2516/);
    await expect(dialog.locator('h3')).toHaveText('C · Der Korbaufzug');
    await expect(image).toHaveJSProperty('naturalWidth', 900, { timeout: 45_000 });
    await page.screenshot({ path: testInfo.outputPath('bryssels-2516.png') });
    await page.keyboard.press('Escape');
    await expect(spheres).toBeFocused();
    expect(await pin.boundingBox()).toEqual(center);
    await ui.locator('[data-region=kugeln]').click();
    await expect(image).toHaveAttribute('src', /kugeln$/);
    await page.keyboard.press('Escape');
    const directory = ui.locator('[data-millan-directory]');
    const index = ui.locator('#millan-index');
    await directory.click();
    await expect(index.locator('button')).toHaveCount(37);
    await index.locator('[data-locate="30"]').click();
    await expect(current).toHaveAttribute('data-level', '15');
    await expect(ui.locator('[data-level="16"]')).toBeDisabled();
    await ui.locator('[data-region=suedtor]').click();
    await expect(current).toHaveAttribute('data-level', '17');
    await ui.locator('[data-level="18"]').click();
    await expect(current).toHaveAttribute('data-level', '18');
    await map.focus();
    await page.keyboard.press('ArrowRight');
    await expect(map.locator('img.leaflet-image-layer').first()).toBeVisible();
    await ui.locator('[data-region=bryssels]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(ui.locator('footer [data-distant]')).toBeVisible();
    await expect(current).toHaveAttribute('data-level', '16');
    const gate = map.locator('[data-pin="12"]');
    await expect(gate).toBeVisible();
    await expect.poll(() => gate.evaluate(button => button.getBoundingClientRect().bottom
        <= document.querySelector('#map .leaflet-control-attribution').getBoundingClientRect().top + 1)).toBe(true);
    await page.screenshot({ path: testInfo.outputPath('bryssels-mobile.png') });
    await directory.click();
    await index.locator('[data-locate="37"]').click();
    await expect(dialog.locator('h3')).toHaveText('37 · Versunkenes Land');
    await expect(image).toHaveJSProperty('naturalWidth', 1536, { timeout: 45_000 });
    await dialog.locator('.atlas-drawing button').filter({ hasText: '35' }).click();
    await expect(dialog.locator('h3')).toHaveText('35 · Dorf in den Dünen');
    await page.screenshot({ path: testInfo.outputPath('bryssels-beljeq.png') });
    await dialog.locator('header [data-plate-close]').click();
    await expect(current).toHaveAttribute('data-level', '16');
    await directory.click();
    await index.locator('[data-locate="28"]').click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Basilika von Koekelberg');
    await ui.locator('[data-site="1"]').click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Justizpalast');
    await ui.locator('[data-millan-back]').click();
    await expect(ui).toBeHidden();
    await expect(village).toBeVisible();
    expect(errors).toEqual([]);
});

test('Coellen opens the transferred city with its historical wall, sewers and two riverbanks', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    page.setDefaultNavigationTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', r => {
        if (r.url().includes('/coellen/') && r.status() >= 400) errors.push(r.url());
    });
    await page.goto('/maddraxiversum?lat=50.938056&lng=6.956944&zoom=12', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    const map = page.locator('#map');
    const ui = page.locator('[data-millan]');
    const current = ui.locator('[data-level][aria-current=true]:visible');
    const city = map.getByRole('button', { name: 'Coellen · Stadt der Coellen-Welt' });
    await city.press('Enter');
    await page.getByRole('button', { name: 'Coellen erkunden' }).click();
    await expect(current).toHaveAttribute('data-level', '15', { timeout: 60_000 });
    await expect(map.locator('[data-pin="01"]')).toBeVisible();
    await expect(map.locator('[data-pin="12"]')).toBeHidden();
    await expect(ui.locator('[data-mobile-hall]')).toBeHidden();
    await page.screenshot({ path: testInfo.outputPath('coellen-desktop.png') });
    const dialog = ui.locator('dialog');
    await ui.locator('[data-year="2549"]').click();
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1100, { timeout: 45_000 });
    await dialog.getByRole('button', { name: 'Siegburger Feste', exact: true }).click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Siegburger Feste');
    await expect(ui.locator('[data-level="16"]')).toBeDisabled();
    await ui.locator('[data-year="2551"]').click();
    await expect(ui.locator('[data-layer=sewer]')).toBeChecked();
    await expect(ui.locator('[data-ring]')).toBeHidden();
    const crater = map.locator('[data-pin="24"]');
    await expect(crater).toBeVisible();
    const before = await crater.boundingBox();
    await ui.locator('[data-hall]').click();
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1536, { timeout: 45_000 });
    await dialog.getByRole('button', { name: 'Klinkergewölbe', exact: true }).click();
    await expect(dialog.locator('p')).toContainText('fünf Meter');
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    expect(await crater.boundingBox()).toEqual(before);
    await ui.locator('[data-year="2556"]').click();
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(ui.locator('[data-hall]')).toBeHidden();
    await ui.locator('[data-mobile-hall]').press('Enter');
    await expect(dialog).toHaveAttribute('data-plate', 'saal');
    await dialog.locator('header [data-plate-close]').click();
    await expect(ui.locator('[data-mobile-hall]')).toBeFocused();
    await ui.locator('[data-millan-directory]').click();
    await expect(ui.locator('#millan-index button')).toHaveCount(30);
    await ui.locator('#millan-index [data-locate="17"]').click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Coellen-Burg');
    await ui.getByRole('button', { name: 'Zum Hochschulkrater' }).click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Krater der Hochschule');
    await ui.getByRole('button', { name: 'Zum Kesselgrund' }).click();
    await expect(current).toHaveAttribute('data-level', '18');
    await expect(map.locator('.leaflet-tile-loaded[src*="/coellen/18/"]').first()).toBeVisible({ timeout: 60_000 });
    await page.screenshot({ path: testInfo.outputPath('coellen-mobile.png') });
    await ui.getByRole('button', { name: 'Zum Kraterrand' }).click();
    await expect(current).toHaveAttribute('data-level', '16');
    await ui.locator('[data-region=rhein]').click();
    const box = await map.boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.mouse.move(-6500, 6500, { steps: 8 });
    const bounds = await map.locator('img.leaflet-image-layer').first().boundingBox();
    expect(bounds.x).toBeLessThan(box.x);
    expect(bounds.y).toBeLessThan(box.y);
    expect(bounds.x + bounds.width).toBeGreaterThan(box.x + box.width);
    expect(bounds.y + bounds.height).toBeGreaterThan(box.y + box.height);
    await page.mouse.up();
    await ui.locator('[data-millan-back]').click();
    await expect(ui).toBeHidden();
    await expect(city).toBeVisible();
    expect(errors).toEqual([]);
});

test('Züri opens on the same map with the vault, both shores, historical paths and the steppe', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    page.setDefaultNavigationTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page);
    const errors = [];
    const failures = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', r => {
        if (r.url().includes('/zueri/') && r.status() >= 400) failures.push(r.url());
    });
    await page.goto('/maddraxiversum?lat=47.3677&lng=8.5397&zoom=12', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    const map = page.locator('#map');
    const ui = page.locator('[data-millan]');
    const current = ui.locator('[data-level][aria-current=true]:visible');
    await map.getByRole('button', { name: 'Züri · Ruinenstadt' }).press('Enter');
    await expect(page.getByRole('button', { name: 'Züri erkunden' })).toBeVisible();
    await page.getByRole('button', { name: 'Züri erkunden' }).click();
    await expect(current).toHaveAttribute('data-level', '15', { timeout: 60_000 });
    await expect(map.locator('[data-pin="01"]')).toBeVisible();
    await expect(ui.getByLabel('Kanalisation')).toBeHidden();
    await expect(ui.locator('[data-feature] img')).toHaveJSProperty('naturalWidth', 384, { timeout: 45_000 });
    await page.screenshot({ path: testInfo.outputPath('zueri-desktop.png') });
    const before = await map.locator('[data-pin="01"]').boundingBox();
    await ui.getByRole('button', { name: /Schnitt durch die Gruft/ }).click();
    const dialog = ui.locator('dialog');
    await expect(dialog.locator('img')).toHaveJSProperty('naturalWidth', 1536, { timeout: 40_000 });
    await dialog.getByRole('button', { name: 'Goldsaal', exact: true }).click();
    await expect(dialog.locator('p')).toContainText('zehn Meter');
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    expect(await map.locator('[data-pin="01"]').boundingBox()).toEqual(before);
    await page.keyboard.press('Escape');
    await ui.getByLabel('Historische Wege').check();
    await ui.locator('[data-route=boat]').click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Nächtliche Überfahrt');
    await ui.getByRole('button', { name: 'Tempel', exact: true }).click();
    await expect(current).toHaveAttribute('data-level', '16');
    await expect(ui.locator('[data-layer=history]')).toBeChecked();
    await ui.getByRole('button', { name: 'Dorf', exact: true }).click();
    await expect(map.locator('[data-pin="25"]')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await ui.getByRole('button', { name: 'Zürisee', exact: true }).click();
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: 'Bleimine', exact: true }).click();
    await expect(current).toHaveAttribute('data-level', '15');
    await expect(ui.locator('[data-step="1"]')).toBeDisabled();
    await ui.locator('[data-millan-directory]').click();
    await expect(ui.locator('#millan-index button')).toHaveCount(26);
    await ui.locator('#millan-index [data-locate="01"]').click();
    await expect(ui.locator('.millan-story h3')).toHaveText('Goldene Gruft');
    await page.keyboard.press('Escape');
    await expect(map.locator('[data-pin="01"]')).toBeFocused();
    await page.screenshot({ path: testInfo.outputPath('zueri-mobile.png') });
    await ui.getByRole('button', { name: 'Zur Weltkarte' }).click();
    await expect(ui).toBeHidden();
    await expect(map.getByRole('button', { name: 'Züri · Ruinenstadt' })).toBeVisible();
    expect(errors).toEqual([]);
    expect(failures).toEqual([]);
});

test('Suizza loads the Zürichsee detail tiles at zoom 12 with and without fog', async ({ page }) => {
    test.setTimeout(300_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    await page.goto('/maddraxiversum', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await zoomToMax(page);

    await page.getByRole('button', { name: 'Romanliste' }).click();
    await page.locator('#journey-list').getByRole('button', { name: /Der schlafende König/ }).click();
    const tile = layer => page.locator(`#map .leaflet-tile-loaded[src$="/karte/${layer}/12/2145/1435"]`);
    // The test server serves the whole viewport's tile requests sequentially.
    await expect(tile('ittalya')).toHaveJSProperty('naturalWidth', 256, { timeout: 90_000 });
    const city = page.getByRole('button', { name: 'Züri · Ruinenstadt' });
    const bunker = page.getByRole('button', { name: 'Bunker de Broglies · Ehemaliger Bunker' });
    await expect(city).toBeInViewport();
    await expect(page.locator('#map .maddraxiversum-label--place').filter({ hasText: /^Züri$/ })).toBeVisible();
    await expect(page.locator('#map [data-novel="8"]')).toBeInViewport();
    await expect(page.locator('#map .journey-name').filter({ hasText: /^Züri$/ })).toHaveCount(0);
    await expect(bunker).toBeInViewport();
    await city.press('Enter');
    await expect(page.locator('[data-place-card]')).toContainText('Goldene Gruft');
    await page.keyboard.press('Escape');
    await expect(city).toBeFocused();
    await page.getByRole('checkbox', { name: 'Reiserouten' }).uncheck();
    await expect(page.locator('.maddraxiversum-label').filter({ hasText: 'Zürichsee' })).toBeVisible();
    await page.getByRole('checkbox', { name: 'Kartennebel' }).uncheck();
    await expect(tile('welt')).toHaveJSProperty('naturalWidth', 256, { timeout: 90_000 });
    await expect(tile('ittalya')).toHaveCount(0);
    await page.getByRole('checkbox', { name: 'Städte', exact: true }).uncheck();
    await expect(city).toHaveCount(0);
    await bunker.press('Enter');
    await expect(page.locator('[data-place-card]')).toContainText('Broglianer-Tempel');
    await page.keyboard.press('Escape');
    await expect(bunker).toBeFocused();
    await page.getByRole('checkbox', { name: 'Bunker', exact: true }).uncheck();
    await expect(bunker).toHaveCount(0);
});

for (const { region, name, category, novel, title, crop, heading, cycle } of [
    { region: 'Beljeq', name: 'Bryssels', category: 'Dorf', novel: 15, title: /Die Heiler/, crop: '2097/1373', heading: 'Am Fuß des Atomiums' },
    { region: 'Britana', name: 'Landán', category: 'Ruinenstadt', novel: 17, title: /Blick in die Vergangenheit/, crop: '2046/1361', heading: 'Eine Insel im Kratersee' },
    { region: 'Fraace', name: 'Parii', category: 'Ruinenstadt · Austausch 2549', novel: 14, title: /Der Tod über Paris/, crop: '2074/1409', heading: 'Die Stadt der Taratzen' },
    { region: 'Alanta-See', name: 'Hykton', category: 'Hydritenstadt', novel: 32, title: /Seelenträger/, crop: '1196/1571', heading: 'Hauptstadt des Neun-Städte-Bundes', cycle: /Meeraka/ },
]) {
    test(`${region} loads west of 5°E and shares the ${name} name with MX ${novel}`, async ({ page }) => {
        test.setTimeout(60_000);
        await page.setViewportSize({ width: 1440, height: 1000 });
        await login(page);
        await openWorldMap(page);
        await ready(page, '[data-maddraxiversum-map]');
        if (cycle) await page.getByRole('checkbox', { name: cycle }).check();
        await zoomToMax(page);
        await page.getByRole('button', { name: 'Romanliste' }).click();
        await page.locator('#journey-list').getByRole('button', { name: title }).click();

        const tile = page.locator(`#map .leaflet-tile-loaded[src$="/karte/ittalya/12/${crop}"]`);
        await expect(tile).toHaveJSProperty('naturalWidth', 256, { timeout: 15_000 });
        const city = page.getByRole('button', { name: `${name} · ${category}` });
        await expect(city).toBeInViewport();
        await expect(page.locator(`#map [data-novel="${novel}"]`)).toBeInViewport();
        await expect(page.locator('#map .maddraxiversum-label--place').filter({ hasText: name })).toBeVisible();
        await expect(page.locator('#map .journey-name').filter({ hasText: name })).toHaveCount(0);
        await city.press('Enter');
        await expect(page.locator('[data-place-card]')).toContainText(heading);
        await expect(page.locator('[data-journey-card]')).toBeHidden();
        if (region === 'Alanta-See') {
            await page.getByRole('checkbox', { name: 'Alle Hydritenorte' }).uncheck();
            await expect(city).toHaveCount(0);
            await expect(page.locator('[data-place-card]')).toBeHidden();
            await expect(page.locator('#map .journey-name').filter({ hasText: name })).toHaveCount(0);
            await page.getByRole('checkbox', { name: 'Alle Hydritenorte' }).check();
            await expect(city).toBeVisible();
        }
    });
}

test('journeys filter figures, transport and cycles and remove hidden novels immediately', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page);
    const [journeysLoaded] = await Promise.all([
        page.waitForResponse('**/karte/ittalya/reiserouten'),
        openWorldMap(page),
    ]);
    expect(journeysLoaded.ok()).toBe(true);
    const controls = page.locator('[data-map-controls]');
    const detail = page.locator('[data-journey-card]');
    const marker = number => page.locator(`[data-novel="${number}"]`);
    const journeys = controls.getByRole('checkbox', { name: 'Reiserouten' });
    await expect(marker(21)).toHaveAttribute('aria-pressed', 'false');
    await expect(detail).toBeHidden();
    await marker(21).click();
    await expect(detail).toContainText('Plymeth');
    await marker(22).click();
    await expect(detail).toContainText('Subplymouth I');
    await controls.getByText('Matt', { exact: true }).first().click();
    await expect(marker(22)).toHaveCount(0);
    await expect(marker(23)).toHaveCount(1);
    await controls.getByText('Aruula', { exact: true }).first().click();
    await expect(marker(23)).toHaveCount(0);
    await expect(marker(22)).toHaveCount(1);
    await controls.getByText('Beide').click();
    const modes = controls.getByRole('checkbox', { name: 'Transportmittel anzeigen' });
    await expect(page.locator('.journey-badge').first()).toBeVisible();
    await modes.uncheck();
    await expect(page.locator('.journey-badge, .leaflet-journeys-pane [stroke-dasharray]')).toHaveCount(0);
    await expect(marker(21)).toHaveCount(1);
    await controls.getByRole('button', { name: 'Alle Zyklen' }).click();
    const chooser = page.getByRole('dialog', { name: 'Zyklen' });
    await chooser.getByRole('button', { name: 'Keine' }).click();
    await expect(page.locator('[data-novel]')).toHaveCount(0);
    await chooser.getByRole('checkbox', { name: /Meeraka/ }).check();
    await chooser.getByRole('button', { name: 'Fertig' }).click();
    await expect(marker(21)).toHaveCount(0);
    const fog = controls.getByRole('checkbox', { name: 'Kartennebel' });
    const worldJourneys = page.waitForResponse('**/karte/welt/reiserouten');
    await fog.uncheck();
    expect((await worldJourneys).ok()).toBe(true);
    await expect(marker(46)).toHaveCount(1);
    const list = controls.getByRole('button', { name: 'Romanliste' });
    await expect(list).toBeEnabled();
    await list.click();
    await expect(list).toHaveAttribute('aria-expanded', 'true');
    await page.locator('[data-journey-books]').getByRole('button', { name: /Viva Las Vegas!/ }).click();
    await expect(detail).toContainText('Viva Las Vegas!');
    await fog.check();
    await expect(detail).toBeHidden();
    await expect(page.locator('[data-journey-books]')).not.toContainText('Las Vegas');
    await expect(marker(46)).toHaveCount(0);
    await journeys.uncheck();
    await page.reload();
    await ready(page, '[data-maddraxiversum-map]');
    await expect(journeys).not.toBeChecked();
    await expect(page.locator('.journey-marker')).toHaveCount(0);
    await journeys.check();
    await expect(modes).not.toBeChecked();
    await expect(controls.getByRole('checkbox', { name: /Meeraka/ })).toBeChecked({ timeout: 15_000 });
});

test('Expedition and Kratersee switch independently and clear private route details when fog returns', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page);
    await openWorldMap(page);
    const controls = page.locator('[data-map-controls]');
    const cycle = name => controls.getByRole('checkbox', { name });
    const openBook = async name => {
        await controls.getByRole('button', { name: 'Romanliste' }).click();
        await page.locator('#journey-list').getByRole('button', { name }).click();
    };
    const card = page.locator('[data-journey-card]');
    await cycle(/Expedition/).check();
    await cycle(/Euree/).uncheck();
    await cycle('Kartennebel').uncheck();
    await page.locator('[data-novel="50"]').click({ trial: true });
    await openBook(/Im Orbit/);
    await expect(card).toContainText('Im Orbit');
    await expect(card).toContainText('Canaral → ISS → Amarillo');
    await expect(page.locator('[data-novel="51"]')).toHaveCount(0);
    await cycle(/Kratersee/).check();
    await expect(page.locator('.journey-views, .journey-inset')).toHaveCount(0);
    await openBook(/Der Preis des Überlebens/);
    await expect(page.locator('[data-novel="66"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(card).toContainText('Der Preis des Überlebens');
    await cycle(/Expedition/).uncheck();
    await expect(page.locator('[data-novel="66"]')).toHaveCount(0);
    await page.locator('.journey-estimate').click();
    await expect(card).toContainText('Flucht durch die Taiga');
    await expect(page.locator('[data-novel="84"]')).toHaveCount(0);
    await openBook(/Das Geheimnis der Kristalle/);
    await expect(page.locator('[data-novel="82"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(card).toContainText('Transportqualle');
    await controls.getByRole('button', { name: 'Etappen' }).click();
    await page.getByRole('button', { name: /Flucht durch die Taiga/ }).press('Enter');
    await expect(card).toContainText('grobe Schätzung');
    await cycle('Kartennebel').check();
    await expect(card).toBeHidden();
    await expect(page.locator('[data-journey-books]')).toBeEmpty();
    await expect(page.locator('[data-novel="82"], .journey-estimate')).toHaveCount(0);
});

test('journeys keep selected markers clear of both panels and offer overlapping stages', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1016, height: 680 });
    await login(page);
    await openWorldMap(page);
    const controls = page.locator('[data-map-controls]');
    const detail = page.locator('[data-journey-card]');
    const books = controls.getByRole('button', { name: 'Romanliste' });
    await expect(books).toBeEnabled();
    await books.click();
    await page.locator('#journey-list').getByRole('button', { name: /Stadt der Verdammten/ }).click();
    const marker = page.locator('[data-novel="2"]');
    await expect(marker).toHaveAttribute('aria-pressed', 'true');
    const position = await marker.boundingBox();
    const card = await detail.boundingBox();
    const panel = await controls.boundingBox();
    expect(position.x).toBeGreaterThan(card.x + card.width);
    expect(position.x + position.width).toBeLessThan(panel.x);
    // MX 2's marker is offset 28px right and 5px up from the shared path in Bolluna.
    for (const title of ['In die Altstadt', 'Zurück zum Flughafen']) {
        await page.mouse.click(position.x + position.width / 2 - 28, position.y + position.height / 2 + 5);
        const choices = page.getByRole('complementary', { name: 'Etappe auswählen' });
        await choices.getByRole('button', { name: new RegExp(title) }).click();
        await expect(detail.getByRole('heading', { name: title })).toBeFocused();
    }
});

test('journeys expose mixed and underwater reports through the keyboard stage list', async ({ page }) => {
    test.setTimeout(60_000);
    await login(page);
    await openWorldMap(page);
    const controls = page.locator('[data-map-controls]');
    const stages = controls.getByRole('button', { name: 'Etappen' });
    await expect(stages).toBeEnabled();
    await controls.getByRole('checkbox', { name: /Meeraka/ }).check();
    const list = page.getByRole('complementary', { name: 'Etappen' });
    for (const [title, key] of [['Getrennte Wege in Millan', 'Enter'], ['Unter Wasser zur KIEW', 'Space']]) {
        await stages.press('Enter');
        await list.getByRole('button', { name: new RegExp(title) }).press(key);
        await expect(page.getByRole('heading', { name: title })).toBeFocused();
        await page.keyboard.press('Escape');
        await expect(page.locator('[data-journey-card]')).toBeHidden();
    }
});

test('mobile route filters leave room for the map and navigate to individual novels', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page);
    await page.route('**/maddraxiversum/karte/ittalya/reiserouten', route => route.fulfill({ status: 503 }), { times: 1 });
    await openWorldMap(page);
    await ready(page, '[data-maddraxiversum-map]');
    const filter = page.getByRole('button', { name: 'Routenfilter' });
    await expect(filter).toHaveAttribute('aria-expanded', 'false');
    const status = page.locator('[data-journey-status]');
    await expect(status).toContainText('Reiserouten konnten nicht geladen werden');
    await status.getByRole('button', { name: 'Erneut versuchen' }).click();
    await expect(status).toBeEmpty({ timeout: 15_000 });
    await filter.click();
    await expect(page.locator('[data-journey-card]')).toBeHidden();
    const list = page.getByRole('button', { name: 'Romanliste', exact: true });
    await expect(list).toBeEnabled();
    await list.click();
    await expect(filter).toHaveAttribute('aria-expanded', 'false');
    const panel = await page.locator('[data-map-controls]').boundingBox();
    const novels = await page.locator('#journey-list').boundingBox();
    expect(novels.y).toBeGreaterThan(panel.y + panel.height);
    await page.locator('[data-journey-books]').getByRole('button', { name: /Blick in die Vergangenheit/ }).click();
    await expect(page.locator('[data-journey-card]')).toContainText('British Museum');
    await expect(page.locator('[data-novel="17"]')).toHaveAttribute('aria-pressed', 'true');
    await page.locator('[data-novel="18"]').click();
    await expect(page.locator('[data-journey-card]')).toContainText('Westminster Hall');
});

test('navigation cancels a delayed RPG import and the next visit initializes once', async ({ page }) => {
    test.setTimeout(60_000);
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await login(page);
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    let requested;
    const request = new Promise(resolve => { requested = resolve; });
    await page.route('**/char-editor-*.js', async route => { requested(); await gate; await route.continue(); });
    await navigate(page, '/rpg/char-editor');
    await request;
    await expect(page.locator('[data-feature="char-editor"]')).toHaveAttribute('data-feature-state', 'loading');
    await navigate(page, '/mitglieder');
    release();
    await navigate(page, '/rpg/char-editor');
    await ready(page, '[data-feature="char-editor"]');
    await page.getByLabel('Spielername').fill('Nachgeladen');
    await expect(page.getByLabel('Spielername')).toHaveValue('Nachgeladen');
    expect(errors).toEqual([]);
});

test('failed feature imports offer a working retry', async ({ page }) => {
    test.setTimeout(60_000);
    await login(page);
    let fail = true;
    await page.route('**/char-editor-*.js', route => {
        if (fail) { fail = false; return route.abort(); }
        return route.continue();
    });
    await navigate(page, '/rpg/char-editor');
    await expect(page.locator('[data-feature="char-editor"]')).toHaveAttribute('data-feature-state', 'error');
    await page.locator('[data-feature-retry]').click();
    await ready(page, '[data-feature="char-editor"]');
    await expect(page.getByLabel('Spielername')).toBeVisible();
});

test('retry reloads a failed stylesheet for the Maddraxiversum map', async ({ page }) => {
    test.setTimeout(60_000);
    await login(page);
    const leafletStylesheet = '**/build/assets/leaflet-*.css';
    await page.route(leafletStylesheet, route => route.abort(), { times: 1 });

    await navigate(page, '/maddraxiversum');
    await expect(page.locator('[data-maddraxiversum-map]')).toHaveAttribute('data-feature-state', 'error');

    const [stylesheet] = await Promise.all([
        page.waitForResponse(leafletStylesheet),
        page.locator('[data-feature-retry]').click(),
    ]);
    expect(stylesheet.ok()).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await expect(page.locator('.leaflet-container')).toHaveCount(1);
});

test('map search finds present-day names, respects the fog and works on a phone', async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page);
    await visitFogMap(page, 41.9, 12.5, 6);
    const open = page.getByRole('button', { name: 'Orte suchen' });
    const input = page.getByRole('combobox', { name: 'Ort oder Landschaft suchen' });
    const panel = page.getByRole('search', { name: 'Orte auf der Karte suchen' });
    await open.click();
    await input.fill('Köln');
    await expect(panel.getByRole('option').first()).toContainText('Coellen');
    expect((await new AxeBuilder({ page }).include('#map-search').analyze()).violations).toEqual([]);
    await input.press('Enter');
    await expect(page.locator('#place-title')).toContainText('Coellen');
    await expect(page.locator('#place-title')).toBeFocused();

    await open.click();
    await input.fill('Berbow');
    await expect(panel.getByRole('option')).toHaveCount(0);
    await expect(panel.getByText('Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung.')).toBeVisible();
    await page.getByRole('checkbox', { name: 'Kartennebel' }).uncheck();
    await expect(panel.getByRole('option')).toHaveCount(1);

    // Im Querformat bleiben Trefferzahl und Treffer neben dem Feedback-Knopf erreichbar.
    await page.setViewportSize({ width: 844, height: 390 });
    await input.fill('po');
    await expect(panel.getByRole('status')).toHaveText(/^8 von \d+ Treffern\./);
    await expect(panel.getByRole('status')).toBeInViewport({ ratio: 1 });
    await panel.getByRole('option').nth(2).click({ trial: true, position: { x: 420, y: 10 } });

    await page.setViewportSize({ width: 390, height: 844 });
    await input.fill('Alpen');
    const box = await panel.boundingBox();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(390);
    await expect(input).toHaveCSS('font-size', /^(1[6-9]|2\d)/);
    await panel.getByRole('option', { name: /Eisgebirge/ }).click();
    await expect(page.locator('.map-search-ring')).toBeInViewport();
    await expect(panel).toBeHidden();

    // Die Ortswahl für das Feedback räumt die offene Suche weg.
    await open.click();
    await expect(panel).toBeVisible();
    await page.getByRole('button', { name: 'Feedback zur Karte geben' }).click();
    await expect(page.locator('[data-pick-position]')).toBeVisible();
    await expect(panel).toBeHidden();
});

test('the map search costs 50 Baxx on the map and is open after the reload', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page, fixture('search-buyer').email);
    await openWorldMap(page);
    await ready(page, '[data-maddraxiversum-map]');
    await expect(page.locator('#map-search')).toHaveCount(0);
    const locked = page.getByRole('button', { name: 'Ortssuche freischalten' });
    const dialog = page.getByRole('dialog', { name: 'Ortssuche freischalten' });
    await locked.click();
    await expect(dialog).toContainText('Guthaben vor dem Kauf: 50 Baxx. Danach bleiben 0 Baxx.');
    expect((await new AxeBuilder({ page }).include('[data-country-dialog]').include('.map-search-toggle').analyze()).violations).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(locked).toBeFocused();

    await locked.click();
    const purchase = page.waitForResponse('**/maddraxiversum/ortssuche/freischalten');
    await dialog.getByRole('button', { name: 'Für 50 Baxx freischalten' }).click();
    expect((await purchase).status()).toBe(201);
    const input = page.getByRole('combobox', { name: 'Ort oder Landschaft suchen' });
    await expect(input).toBeFocused({ timeout: 30_000 });
    await expect(locked).toHaveCount(0);
    await input.fill('Rom');
    await expect(page.getByRole('option').first()).toContainText('Rooma');
    await input.fill('Köln');
    await expect(page.getByRole('option').filter({ hasText: 'Coellen' })).toHaveCount(0);

    await page.goto('/belohnungen');
    const row = page.getByRole('table', { name: /Maddraxiversum/ }).getByRole('row').filter({ hasText: 'Ortssuche' });
    await expect(row).toContainText('Freigeschaltet');
});
