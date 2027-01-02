import AxeBuilder from '@axe-core/playwright';
import { expect, test } from './test-support.js';
import { readFileSync } from 'node:fs';
import { expectDetailTiles, fixture, login, mapPlaces, preparePage, purchased, ready, visitFogMap, visitMapAt } from './utils/feature-lifecycle.js';
import { captureViewport } from './utils/ux-screenshots.js';

const heavy = /\/(?:leaflet|chart-|charts-|karte-|maddraxiversum-|char-editor-|rpg-checks-|rpg-progression-|rpg-combats-)/;
async function navigate(page, path) {
    await page.evaluate(path => window.Livewire.navigate(path), path);
    await page.waitForURL(url => url.pathname === path);
}
function openWorldMap(page) {
    // The serial PHP server may still be rendering the previous map's tiles.
    // Avoid restarting the same navigation after the default eight seconds.
    return page.goto('/karten/erde', { timeout: 30_000 });
}
// The serial PHP server answers the places first, so journeys and labels can take longer than an assertion waits.
async function loadFogJourneys(page, action) {
    const [journeysLoaded] = await Promise.all([
        page.waitForResponse('**/karte/ittalya/reiserouten'),
        action(),
    ]);
    expect(journeysLoaded.ok()).toBe(true);
}

async function openMapRewards(page) {
    await page.goto('/belohnungen');
    await page.getByRole('article').filter({ has: page.getByRole('heading', { name: 'Karte der Erde', exact: true }) })
        .getByRole('link').click();
    const catalogue = page.getByRole('region', { name: /Karte der Erde/ });
    await expect(catalogue).toBeVisible();
    return catalogue;
}

async function unlockReward(page, name) {
    await page.getByRole('button', { name: 'Freischalten für ' + name, exact: true }).click();
    const review = page.getByRole('dialog');
    await expect(review).toContainText('Danach verfügbar');
    await review.getByRole('button', { name: 'Jetzt freischalten' }).click();
    await expect(review).toContainText('Neues Guthaben');
    await review.getByRole('button', { name: 'Weiterstöbern' }).click();
}

async function zoomToMax(page) {
    const zoomIn = page.locator('#map .leaflet-control-zoom-in');
    // Firefox can stand still for several seconds while it draws a new zoom level.
    await expect.poll(async () => {
        if (await zoomIn.getAttribute('aria-disabled') === 'true') return true;
        await zoomIn.click({ modifiers: ['Shift'] });
        return false;
    }, { intervals: [500], timeout: 30_000 }).toBe(true);
}
async function openNovel(page, name) {
    const list = page.locator('#journey-list');
    const card = page.locator('[data-journey-card]');
    // Firefox can drop a click while the map is still being drawn, so check what each click has opened.
    await expect(async () => {
        if (await card.isVisible()) return;
        if (await list.isHidden()) await page.getByRole('button', { name: 'Romanliste' }).click();
        await expect(list).toBeVisible({ timeout: 2_000 });
        await list.getByRole('button', { name }).click();
        await expect(card).toBeVisible({ timeout: 2_000 });
    }).toPass({ timeout: 60_000 });
}
async function expectMapLayer(page, active) {
    // Leaflet requests different tiles as the bounds of the revealed regions change.
    const inactive = active === 'ittalya' ? 'welt' : 'ittalya';
    const tile = page.locator(`#map .leaflet-tile-loaded[src*="/karten/erde/karte/${active}/6/"]`).first();
    // The local PHP server serves the previous viewport and the new layer in sequence.
    await expect(tile).toBeVisible({ timeout: 15_000 });
    await expect(tile).toHaveJSProperty('naturalWidth', 256);
    await expect(page.locator(`#map img[src*="/karten/erde/karte/${inactive}/"]`)).toHaveCount(0);
}

test.beforeEach(preparePage);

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
    const catalogue = await openMapRewards(page);
    await catalogue.getByRole('button', { name: 'Reiserouten' }).click();
    await expect(catalogue.getByRole('article').filter({ hasText: 'Reiserouten · Meeraka' })).toContainText('Freigeschaltet');
    await unlockReward(page, 'Reiserouten · Kratersee');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Reiserouten · Kratersee' })).toContainText('Freigeschaltet');
    await openWorldMap(page);
    await expect(controls.getByRole('checkbox', { name: /Kratersee/ })).toBeVisible();
    await expect(controls.getByRole('button', { name: /Expedition für 10 Baxx/ })).toBeVisible();
});

countryTest('a member unlocks the map, Sveedi in the fog and Suizza in the catalogue', async ({ page }) => {
    test.setTimeout(150_000);
    const email = fixture('country-buyer').email;
    await page.setViewportSize({ width: 1440, height: 1180 });
    await login(page, email);
    await page.evaluate(() => localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cities":true}'));
    const wikiRequests = [];
    page.on('request', request => {
        if (new URL(request.url()).pathname === '/maddraxikon-staedte') wikiRequests.push(request.url());
    });
    const catalogue = await openMapRewards(page);
    await page.getByRole('button', { name: 'Was ist dabei?' }).click();
    const included = page.getByRole('dialog', { name: 'Dein Grundzugang' });
    await expect(included).toContainText('Pazifa-See');
    await expect(included).toContainText('Midaa-See');
    await expect(included).toContainText('Südpolarmeer');
    await expect(included).toContainText('Kratersee');
    await included.getByRole('button', { name: 'Zurück zur Auswahl' }).click();
    const countries = [
        'suizza', 'doyzland', 'beljeq', 'fraace', 'britana', 'sveedi', 'thul-izela', 'new-york',
        'new-jersey', 'sylvaania', 'district-of-columbia', 'maryland', 'floydaa', 'virginia', 'tennessee', 'north-carolina', 'south-carolina', 'georgia', 'texx', 'arkansas', 'new-mexico', 'oklahoma', 'arizona', 'nevada', 'calfoonien', 'oregon', 'washington', 'britisch-kolumbien', 'yukon', 'alaska', 'tschukotka', 'nordwest-territorien',
        'jakutien', 'krasnojarsk', 'irkutsk', 'tuwa', 'chabarowsk', 'amur', 'juedische-autonome-oblast', 'primorje',
        'kore', 'mongolei', 'cinna', 'kasachstan', 'magadan', 'tjumen', 'komi', 'perm', 'poolen', 'swerdlowsk',
    ];
    const cycles = ['Meeraka', 'Expedition', 'Kratersee'];
    await expect(catalogue.getByText('Zuerst „Karte der Erde“ freischalten')).toHaveCount(countries.length + cycles.length + 1);
    await catalogue.getByRole('button', { name: 'Reiserouten' }).click();
    for (const name of cycles) {
        await expect(catalogue.getByRole('article').filter({ hasText: 'Reiserouten · ' + name })).toContainText('10 Baxx');
    }
    await catalogue.getByRole('button', { name: 'Ortssuche' }).click();
    await expect(catalogue.getByRole('article').filter({ hasText: 'Ortssuche' })).toContainText('50 Baxx');
    await catalogue.getByRole('button', { name: 'Länder' }).click();
    await expect(catalogue.getByRole('article').filter({ hasText: 'Tennessee' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'North Carolina' })).toContainText('15 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'South Carolina' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Georgia' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Texx' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Arkansas' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'New Mexico' })).toContainText('30 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Oklahoma' })).toContainText('30 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Arizona' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Nevada' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Calfoonien' })).toContainText('50 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Oregon' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Washington' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Britisch-Kolumbien' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Yukon-Territorium' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Alaska' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Tschukotka' })).toContainText('20 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Nordwest-Territorien' })).toContainText('20 Baxx');
    for (const name of ['Jakutien', 'Region Krasnojarsk', 'Oblast Irkutsk', 'Republik Tuwa', 'Region Chabarowsk', 'Oblast Amur',
        'Jüdische Autonome Oblast', 'Primorje', 'Kore', 'Mongolei', 'Cinna', 'Kasachstan', 'Oblast Magadan', 'Oblast Tjumen', 'Republik Komi', 'Region Perm']) {
        await expect(catalogue.getByRole('article').filter({ has: page.getByRole('heading', { name, exact: true }) })).toContainText('20 Baxx');
    }
    await expect(catalogue.getByRole('article').filter({ hasText: 'Oblast Swerdlowsk' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Poolen' })).toContainText('30 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Virginia' })).toContainText('30 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Floydaa' })).toContainText('30 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Maryland' })).toContainText('30 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'District of Columbia' })).toContainText('50 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'New York (Bundesstaat)' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Sylvaania' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'New Jersey' })).toContainText('10 Baxx');
    await expect(catalogue.getByRole('article').filter({ hasText: 'Thul’Izela' })).toContainText('10 Baxx');
    await unlockReward(page, 'Karte der Erde');
    await expect(page.getByText('Grundzugang freigeschaltet')).toBeVisible();
    await page.getByRole('link', { name: 'Zur Karte', exact: true }).click();
    const map = page.locator('#map');
    const catalog = JSON.parse(readFileSync(new URL('../../resources/maps/maddraxiversum/places.json', import.meta.url), 'utf8'));
    const expectPlaces = async (...countries) => {
        const regions = ['ittalya', 'sea', ...countries];
        const expected = catalog.filter(place => regions.includes(place.region)).map(place => place.name);
        const actual = (await mapPlaces(page)).map(place => place.name);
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
    await purchased(page, 'sveedi');
    await expect(offer).toHaveCount(0);
    await expectPlaces('sveedi');
    await page.setViewportSize({ width: 390, height: 840 });
    await openMapRewards(page);
    await unlockReward(page, 'Suizza');
    await expect(page.getByText('Grundzugang freigeschaltet')).toBeVisible();
    await expect(catalogue.getByText('Freigeschaltet', { exact: true })).toHaveCount(2);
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

async function purchaseOnMap(page, key, title, lat, lng, zoom, price = 20) {
    await visitMapAt(page, lat, lng, zoom);
    const map = page.locator('#map');
    const settings = page.locator('#map-settings');
    const controls = page.getByRole('button', { name: 'Kartensteuerung' });
    if (await settings.isHidden()) await controls.click();
    await expect(settings.getByRole('button', { name: /erkunden/i })).toHaveCount(0);
    await controls.click();
    const offer = map.getByRole('button', { name: title + ' für ' + price + ' Baxx freischalten' });
    await offer.press('Enter');
    const purchase = page.locator('[data-country-dialog]');
    await expect(purchase).toContainText(`50 Baxx. Danach bleiben ${50 - price} Baxx.`);
    await purchase.getByRole('button', { name: `Für ${price} Baxx freischalten` }).click();
    await purchased(page, key);
    await expect(offer).toHaveCount(0);
    await expect(page.locator('dialog[open], [data-kratersee], .journey-regions')).toHaveCount(0);
    // Am ursprünglichen Mittelpunkt muss dieselbe Kachel auf derselben Zoomstufe liegen.
    const x = Math.floor((lng + 180) * 2 ** zoom / 360);
    const y = Math.floor((1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) * 2 ** (zoom - 1));
    await expect(map.locator(`img.leaflet-tile-loaded[src$="/karte/ittalya/${zoom}/${x}/${y}"]`))
        .toBeInViewport({ timeout: 20_000 });
}

async function openMapPin(page, name) {
    const pin = page.locator(`#map .place-pin[aria-label^="${name} ·"]`);
    await expect(pin).toBeInViewport({ timeout: 15_000 });
    await pin.press('Enter');
    await expect(page.locator('#place-title')).toHaveText(name);
}

test('Magadan keeps the Ko’yma on the world map and offers the historic fortress at its marker', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('search-buyer').email);
    await purchaseOnMap(page, 'magadan', 'Oblast Magadan', 62.55, 152.8, 9);
    await openMapPin(page, 'Fünffingerfelsen');
    await page.locator('.place-notes summary').click();
    const topics = page.locator('.place-notes select');
    await expect(topics).toHaveValue('finger');
    await topics.selectOption('dock');
    await expect(page.locator('.place-notes')).toContainText('WANJA');
    await expect(page.locator('dialog[open]')).toHaveCount(0);
    await page.locator('[data-place-close]').click();
    await openMapPin(page, 'Namenlose Stadt');
    const trigger = page.getByRole('button', { name: 'Zum Festungsplan von 2521' });
    await trigger.press('Enter');
    const plan = page.locator('[data-city-plan][data-atlas="magadan"]');
    await expect(plan.locator('[data-section="z4"]')).toHaveCount(0);
    await plan.locator('.magadan-house [data-section="p9"]').press('Enter');
    await expect(plan.locator('[data-plan-year]')).toHaveText('2521');
    await expect(plan.locator('.city-plan-map > img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await page.setViewportSize({ width: 390, height: 844 });
    await plan.locator('[data-plan-next]').click();
    await expect(plan.locator('.magadan-house [data-section="p10"]')).toBeInViewport();
    await expect(plan.locator('[data-plan-title]')).toHaveText('Über der Zelle');
    expect(await plan.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
    expect((await new AxeBuilder({ page }).include('[data-city-plan]').analyze()).violations).toEqual([]);
    await plan.locator('[data-plan-map]').click();
    await expect(trigger).toBeFocused();
});

test('one Poolen purchase keeps the map open from Waarza to the harbour of Gdaans', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('search-buyer').email);
    await purchaseOnMap(page, 'poolen', 'Poolen', 52.09, 19.32, 6, 30);
    const places = await mapPlaces(page);
    expect(places.filter(place => place.planAtlas === 'poolen')).toHaveLength(31);
    expect(places.some(place => place.name === 'Berlin')).toBe(false);
    await openMapPin(page, 'Waarza');
    const card = page.locator('[data-place-card]');
    await card.getByRole('button', { name: 'Auf der Karte vergrößern' }).press('Enter');
    await expect(page.locator('#map .place-z12 .place-pin[aria-label^="Waarza ·"]')).toBeInViewport();
    await page.keyboard.press('Escape');
    await openMapPin(page, 'Jonkathedral');
    await card.locator('.place-notes summary').press('Enter');
    await expect(card.locator('select')).toHaveValue('jonkathedral12');
    await expect(card.locator('.place-notes a')).toHaveAttribute('href', 'https://de.maddraxikon.com/index.php?title=Jonkathedral');
    await expect(page.locator('[data-city-plan]')).toHaveCount(0);
    await page.keyboard.press('Escape');
    await openMapPin(page, 'Königsschloss');
    await page.keyboard.press('Escape');
    await page.setViewportSize({ width: 390, height: 844 });
    await visitMapAt(page, 54.350556, 18.652778);
    await expectDetailTiles(page, '2260/1308', 12, 30_000);
    await openMapPin(page, 'Zum goldenen Anker');
    await expect(card).toContainText('Mihaa');
    expect(await card.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
    expect((await new AxeBuilder({ page }).include('[data-place-card]').analyze()).violations).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(page.locator('#map .place-pin[aria-label^="Zum goldenen Anker ·"]')).toBeFocused();
    await openMapPin(page, 'Festung');
});

test('Swerdlowsk opens for 10 Baxx and keeps the pass and the outpost selectable on the same map', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('search-buyer').email);
    await purchaseOnMap(page, 'swerdlowsk', 'Oblast Swerdlowsk', 59.125, 61.55, 6, 10);
    const places = await mapPlaces(page);
    expect(places.filter(place => place.planAtlas === 'swerdlowsk')).toHaveLength(4);
    expect(places.some(place => ['perm', 'tjumen'].includes(place.planAtlas))).toBe(false);
    const card = page.locator('[data-place-card]');
    await expect(page.locator('#map .place-estimate')).toBeVisible();
    await expect(page.locator('#map .maddraxiversum-label--region').filter({ hasText: 'Swerdlowsk' })).toBeInViewport({ timeout: 15_000 });
    await openMapPin(page, 'Ural');
    await page.keyboard.press('Escape');
    await openMapPin(page, 'Tura-Pass');
    await expect(card).toContainText('±80 km');
    await card.getByRole('button', { name: 'Auf der Karte vergrößern' }).press('Enter');
    await expect(page.locator('#map .place-z12 .place-pin[aria-label^="Tura-Pass ·"]')).toBeInViewport();
    await expect(page.locator('#map .place-estimate')).toHaveCount(0);
    await expectDetailTiles(page, '2722/1216', 12, 30_000);
    await page.keyboard.press('Escape');
    await page.setViewportSize({ width: 390, height: 844 });
    await visitMapAt(page, 58.8, 59.3, 8);
    await expect(page.locator('#map .maddraxiversum-label--place').filter({ hasText: 'Außenposten ≈' })).toBeInViewport({ timeout: 15_000 });
    await openMapPin(page, 'Osthang');
    await page.keyboard.press('Escape');
    await openMapPin(page, 'Außenposten');
    await expect(card).toContainText('Nikati Rostow');
    await card.locator('.place-notes summary').press('Enter');
    await expect(card.locator('select')).toHaveValue('post12');
    await expect(card.locator('.place-notes a')).toHaveAttribute('href', 'https://de.maddraxikon.com/index.php?title=2519');
    await expect(page.locator('[data-city-plan]')).toHaveCount(0);
    expect(await card.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
    expect((await new AxeBuilder({ page }).include('[data-place-card]').analyze()).violations).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(page.locator('#map .place-pin[aria-label^="Außenposten ·"]')).toBeFocused();
});

test('one Perm purchase opens the city and both bunkers on the same map up to Z12', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('search-buyer').email);
    await purchaseOnMap(page, 'perm', 'Region Perm', 58.16, 56, 10);
    const places = await mapPlaces(page);
    expect(places.filter(place => place.planAtlas === 'perm')).toHaveLength(7);
    expect(places.some(place => place.planAtlas === 'komi')).toBe(false);
    await expect(page.locator('#map .place-estimate')).toBeVisible();
    await openMapPin(page, 'Perm II');
    const card = page.locator('[data-place-card]');
    await expect(card).toContainText('±15 km');
    await page.keyboard.press('Escape');
    await openMapPin(page, 'Perm');
    await page.keyboard.press('Escape');
    await openMapPin(page, 'Perm I');
    await card.getByRole('button', { name: 'Auf der Karte vergrößern' }).press('Enter');
    await expect(page.locator('#map .place-z12 .place-pin[aria-label^="Perm I ·"]')).toBeInViewport();
    await expect(page.locator('#place-title')).toBeFocused();
    await card.locator('.place-notes summary').press('Enter');
    await expect(card.locator('select')).toHaveValue('peter12');
    await expect(card.locator('.place-notes a')).toHaveAttribute('href', 'https://de.maddraxikon.com/index.php?title=Perm_I');
    await expect(page.locator('[data-city-plan]')).toHaveCount(0);
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(card.locator('select')).toBeInViewport({ ratio: 0.95 });
    expect(await card.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
    expect((await new AxeBuilder({ page }).include('[data-place-card]').analyze()).violations).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(page.locator('#map .place-pin[aria-label^="Perm I ·"]')).toBeFocused();
});

test('one Komi purchase keeps the viewport and zooms to Z12 without a second map', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('search-buyer').email);
    await purchaseOnMap(page, 'komi', 'Republik Komi', 64, 54, 8);
    await openMapPin(page, 'Uchta');
    const card = page.locator('[data-place-card]');
    await card.getByRole('button', { name: 'Auf der Karte vergrößern' }).press('Enter');
    await expect(page.locator('#map .leaflet-control-zoom-in')).toHaveAttribute('aria-disabled', 'true');
    await expect(page.locator('#map .place-z12 .place-pin[aria-label^="Uchta ·"]')).toBeInViewport();
    await expect(page.locator('#place-title')).toBeFocused();
    await card.locator('.place-notes summary').press('Enter');
    const topics = card.locator('select');
    await expect(topics).toHaveValue('u12');
    await topics.selectOption('m1');
    await expect(card.locator('.place-notes a')).toHaveAttribute('href', 'https://de.maddraxikon.com/index.php?title=Ural');
    await expect(page.locator('[data-city-plan]')).toHaveCount(0);
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(topics).toBeInViewport({ ratio: 0.95 });
    expect(await card.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
    expect((await new AxeBuilder({ page }).include('[data-place-card]').analyze()).violations).toEqual([]);
    await page.keyboard.press('Escape');
    await expect(card).toBeHidden();
    await expect(page.locator('#map .place-pin[aria-label^="Uchta ·"]')).toBeFocused();
    const places = await mapPlaces(page);
    expect(places.filter(p => p.planAtlas === 'komi')).toHaveLength(6);
    expect(places.some(p => p.planAtlas === 'tjumen')).toBe(false);
});

test('one Tjumen purchase keeps the map and opens the Nydda drawing only on request', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('search-buyer').email);
    await purchaseOnMap(page, 'tjumen', 'Oblast Tjumen', 65, 72.25, 7);
    await openMapPin(page, 'Nydda');
    const trigger = page.getByRole('button', { name: 'Stadtplan von Nydda · Mai 2519' });
    await trigger.press('Enter');
    const plan = page.locator('[data-city-plan][data-atlas="tjumen"]');
    const title = plan.locator('[data-plan-title]');
    await expect(plan.locator('[data-section="z12"]')).toHaveCount(0);
    await expect(title).toHaveText('Das Tor von Nydda');
    await expect(plan.locator('[data-plan-year]')).toHaveText('2519');
    await expect(plan.locator('.city-plan-map > img')).toHaveJSProperty('naturalWidth', 1152, { timeout: 15_000 });
    await plan.locator('[data-plan-points] [data-section="citadel"]').click();
    await plan.locator('[data-plan-next]').click();
    await plan.locator('[data-plan-points] [data-section="cell"]').click();
    await expect(title).toHaveText('Der Kerker');
    await page.setViewportSize({ width: 390, height: 844 });
    await plan.locator('[data-plan-sections] [data-section="ruin"]').press('Enter');
    await plan.locator('[data-plan-next]').click();
    await expect(title).toHaveText('Das Labyrinth');
    expect(await plan.evaluate(el => el.scrollWidth <= el.clientWidth)).toBe(true);
    expect((await new AxeBuilder({ page }).include('[data-city-plan]').analyze()).violations).toEqual([]);
    await plan.locator('[data-plan-map]').click();
    await expect(trigger).toBeFocused();
});

test('the free Kratersee and a paid shore have notes on the same world map', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('search-buyer').email);
    await visitMapAt(page, 57.5, 120, 7);
    await openMapPin(page, 'Standort des Wandlers');
    await page.locator('.place-notes summary').click();
    await expect(page.locator('.place-notes')).toContainText('Grundzugang');
    expect((await mapPlaces(page)).some(p => p.name === 'Kristallfestung')).toBe(false);
    await purchaseOnMap(page, 'jakutien', 'Jakutien', 66, 133, 7);
    await visitMapAt(page, 62.028, 129.4173, 9);
    await openMapPin(page, 'Kristallfestung');
    await page.getByRole('button', { name: 'Auf der Karte vergrößern' }).click();
    await expect(page.locator('#map .place-z12 .place-pin[aria-label^="Kristallfestung ·"]')).toBeInViewport();
    await page.locator('.place-notes summary').click();
    await expect(page.locator('.place-notes optgroup')).toHaveAttribute('label', 'Jakutien');
    await expect(page.locator('dialog[open]')).toHaveCount(0);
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
    // At the initial zoom level, Beljeq and Doyzland share one sign.
    await page.locator('#map .leaflet-control-zoom-in').click();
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
        await navigate(page, '/karten/erde');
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
    await page.goto('/karten/erde', { timeout: 60_000 });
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
    await page.route('**/karten/erde/feedback', route => route.fulfill({
        status: 503, json: { message: 'Der Versand ist derzeit nicht möglich.' },
    }), { times: 1 });
    await page.getByRole('button', { name: 'Vorschlag senden' }).click();
    await expect(message).toBeFocused();
    await expect(message).toHaveValue(/Gewässernamen/);
    const response = page.waitForResponse('**/karten/erde/feedback');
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
    await page.goto('/karten/erde?lat=45.4625&lng=9.186389&zoom=12', { timeout: 60_000 });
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
    const map = page.getByRole('region', { name: 'Interaktive Karte der Erde im Jahr 2557' });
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

test('missing places can be requested again and leave the zoom buttons free on a phone', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page, fixture('layout').email);
    await page.route('**/karten/erde/orte*', route => route.fulfill({ status: 503 }), { times: 1 });
    await openWorldMap(page);
    const retry = page.locator('[data-places-status]').getByRole('button', { name: 'Erneut versuchen' });
    await expect(retry).toBeVisible({ timeout: 30_000 });
    const [panel, zoom] = await Promise.all([page.locator('[data-map-controls]').boundingBox(), page.locator('.leaflet-control-zoom').boundingBox()]);
    expect(panel.x).toBeGreaterThanOrEqual(zoom.x + zoom.width);
    await retry.click();
    await ready(page, '[data-maddraxiversum-map]');
    await expect(page.locator('[data-places-status]')).toBeEmpty();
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
    await loadFogJourneys(page, () => openWorldMap(page));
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
    await loadFogJourneys(page, () => page.reload());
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
    await loadFogJourneys(page, () => openWorldMap(page));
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
    await loadFogJourneys(page, () => page.reload());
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
    await page.goto('/karten/erde?lat=56.161111&lng=15.5875&zoom=12', { timeout: 90_000 });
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
    await page.goto('/karten/erde?lat=48.856667&lng=2.351667&zoom=12', { timeout: 60_000 });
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
    await page.goto('/karten/erde?lat=51.505&lng=-0.124&zoom=12', { timeout: 60_000 });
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
    await page.goto('/karten/erde?lat=50.895&lng=4.341&zoom=12', { timeout: 60_000 });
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
    await page.goto('/karten/erde?lat=50.938056&lng=6.956944&zoom=12', { timeout: 60_000 });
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
    await expect(ui.locator('.millan-story h3')).toHaveText('Der Blackout');
    await page.setViewportSize({ width: 390, height: 844 });
    await ui.locator('[data-year="2557"]').click();
    await expect(ui.locator('[data-year="2557"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(ui.locator('[data-layer=sewer]')).not.toBeChecked();
    await expect(ui.locator('.millan-story h3')).not.toHaveText('Der Blackout');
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
    await page.goto('/karten/erde?lat=47.3677&lng=8.5397&zoom=12', { timeout: 60_000 });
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
    await page.goto('/karten/erde', { timeout: 60_000 });
    await ready(page, '[data-maddraxiversum-map]');
    await zoomToMax(page);

    await openNovel(page, /Der schlafende König/);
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
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page, fixture('without-nevada').email);
    await loadFogJourneys(page, () => openWorldMap(page));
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
    await expect(page.locator('.journey-badge')).toHaveCount(0);
    // Die geschätzten Abschnitte von MX 8 und 9 bleiben auch ohne Transportmittel gestrichelt.
    const patterns = page.locator('.leaflet-journeys-pane [stroke-dasharray]');
    await expect.poll(() => patterns.evaluateAll(paths => paths.map(path => path.getAttribute('stroke-dasharray'))))
        .toEqual(['7 5', '7 5']);
    await expect(marker(21)).toHaveCount(1);
    await controls.getByRole('button', { name: 'Alle Zyklen' }).click();
    const chooser = page.getByRole('dialog', { name: 'Zyklen' });
    await chooser.getByRole('button', { name: 'Keine' }).click();
    await expect(page.locator('[data-novel]')).toHaveCount(0);
    await chooser.getByRole('checkbox', { name: /Meeraka/ }).check();
    await chooser.getByRole('button', { name: 'Fertig' }).click();
    await expect(marker(21)).toHaveCount(0);
    const fog = controls.getByRole('checkbox', { name: 'Kartennebel' });
    await expect(marker(45)).toHaveCount(1);
    await expect(marker(46)).toHaveCount(0);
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
    // Sipapu bleibt nach dem erneuten Laden sichtbar, Las Vegas bleibt gesperrt.
    await expect(marker(45)).toHaveCount(1);
    await expect(marker(46)).toHaveCount(0);
    await journeys.uncheck();
    await page.reload();
    await ready(page, '[data-maddraxiversum-map]');
    await expect(journeys).not.toBeChecked();
    await expect(page.locator('.journey-marker')).toHaveCount(0);
    await loadFogJourneys(page, () => journeys.check());
    await expect(modes).not.toBeChecked();
    await expect(controls.getByRole('checkbox', { name: /Meeraka/ })).toBeChecked();
});

test('Expedition and Kratersee switch independently and clear private route details when fog returns', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page);
    await loadFogJourneys(page, () => openWorldMap(page));
    const controls = page.locator('[data-map-controls]');
    const cycle = name => controls.getByRole('checkbox', { name });
    const openBook = async name => {
        await controls.getByRole('button', { name: 'Romanliste' }).click();
        await page.locator('#journey-list').getByRole('button', { name }).click();
    };
    const card = page.locator('[data-journey-card]');
    const expedition = cycle(/Expedition/);
    await expect(expedition).not.toBeChecked();
    await expedition.press('Space');
    await expect(expedition).toBeChecked();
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
    await expedition.uncheck();
    await expect(page.locator('[data-novel="66"]')).toHaveCount(0);
    await page.getByRole('button', { name: 'MX 84 · Flucht durch die Taiga · geschätzt', exact: true }).click();
    await expect(card).toContainText('Flucht durch die Taiga');
    await expect(page.locator('[data-novel="84"]')).toHaveCount(0);
    await openBook(/Das Geheimnis der Kristalle/);
    await expect(page.locator('[data-novel="82"]')).toHaveAttribute('aria-pressed', 'true');
    await expect(card).toContainText('Transportqualle');
    await controls.getByRole('button', { name: 'Etappen' }).click();
    await page.locator('#journey-list').getByRole('button', { name: /Flucht durch die Taiga/ }).press('Enter');
    await expect(card).toContainText('grobe Schätzung');
    await cycle('Kartennebel').check();
    await expect(card).toBeHidden();
    await expect(page.locator('[data-journey-books]')).toBeEmpty();
    await expect(page.getByRole('button', { name: /Flucht durch die Taiga/ })).toHaveCount(0);
    await openBook(/Das Geheimnis der Kristalle/);
    await expect(page.locator('[data-novel="82"]')).toHaveAttribute('aria-pressed', 'true');
});

test('journeys keep selected markers clear of both panels and offer overlapping stages', async ({ page }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1016, height: 680 });
    await login(page);
    await loadFogJourneys(page, () => openWorldMap(page));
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
    await loadFogJourneys(page, () => openWorldMap(page));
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
    await page.route('**/karten/erde/karte/ittalya/reiserouten', route => route.fulfill({ status: 503 }), { times: 1 });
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

    await navigate(page, '/karten/erde');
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
    test.setTimeout(180_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    // Berbow belongs to Alaska. Keep that purchase out of this admin's map.
    await login(page, fixture('without-alaska').email);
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
    // An empty list is also possible while the landscape catalogue is loading.
    const status = panel.getByRole('status');
    await expect(status).toHaveText('Nichts gefunden. Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung.', { timeout: 60_000 });
    await expect(status).toBeVisible();
    await expect(panel.getByRole('option')).toHaveCount(0);
    await page.getByRole('checkbox', { name: 'Kartennebel' }).uncheck();
    await expect(panel.getByRole('option')).toHaveText([/Berbow/]);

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
    const purchase = page.waitForResponse('**/karten/erde/ortssuche/freischalten');
    await dialog.getByRole('button', { name: 'Für 50 Baxx freischalten' }).click();
    expect((await purchase).status()).toBe(201);
    const input = page.getByRole('combobox', { name: 'Ort oder Landschaft suchen' });
    await expect(input).toBeFocused({ timeout: 30_000 });
    await expect(locked).toHaveCount(0);
    await input.fill('Rom');
    await expect(page.getByRole('option').first()).toContainText('Rooma');
    await input.fill('Köln');
    await expect(page.getByRole('option').filter({ hasText: 'Coellen' })).toHaveCount(0);

    const catalogue = await openMapRewards(page);
    await catalogue.getByRole('button', { name: 'Ortssuche' }).click();
    const row = catalogue.getByRole('article').filter({ hasText: 'Ortssuche' });
    await expect(row).toContainText('Freigeschaltet');
});
