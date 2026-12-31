import AxeBuilder from '@axe-core/playwright';
import { expect, test } from './test-support.js';
import { expectDetailTiles, fixture, login, preparePage, ready, visitFogMap } from './utils/feature-lifecycle.js';
import { expectReadableText, iconContrast } from './utils/readability.js';

test.beforeEach(preparePage);

test('map controls stay readable at every zoom level', async ({ page }) => {
    test.setTimeout(150_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page);
    const controls = page.locator('[data-map-controls]');
    for (const zoom of [5, 12]) {
        await visitFogMap(page, 38.59, -74.84, zoom);
        // From 861 px on, the groups with the place types are unfolded as soon as places are in view.
        if (zoom === 12) await expect(controls.getByText('Verlassene Städte')).toBeVisible();
        await expectReadableText(page, '[data-map-controls]');
    }

    const contrasts = {};
    await page.locator('#map').getByRole('button', { name: 'Hykton · Hydritenstadt' }).press('Enter');
    const closePlace = page.locator('[data-place-close]');
    contrasts.place = await iconContrast(closePlace.locator('img'));
    await closePlace.hover();
    contrasts.placeHover = await iconContrast(closePlace.locator('img'));
    await closePlace.click();
    await page.getByRole('button', { name: 'Alle Kartenquellen anzeigen' }).click();
    const closeSources = page.getByRole('button', { name: 'Kartenquellen schließen' });
    contrasts.sources = await iconContrast(closeSources.locator('svg'));
    await closeSources.hover();
    contrasts.sourcesHover = await iconContrast(closeSources.locator('svg'));
    await closeSources.click();
    // Opening a place folds the route filters.
    await controls.getByRole('button', { name: 'Routenfilter' }).click();
    for (const [name, panel] of [['Romanliste', '#journey-list'], ['Etappen', '#journey-list'], ['Alle Zyklen', '#journey-chooser']]) {
        await controls.getByRole('button', { name }).click();
        const close = page.locator(`${panel} header [data-journey-close]`);
        contrasts[name] = await iconContrast(close.locator('img'));
        await close.click();
        await expect(close).toBeHidden();
    }
    await controls.getByRole('button', { name: 'Romanliste' }).click();
    await page.locator('[data-journey-books] button').first().click();
    contrasts.novel = await iconContrast(page.locator('[data-journey-card] [data-journey-close] img'));
    expect(Object.entries(contrasts).filter(([, contrast]) => contrast < 3)).toEqual([]);
});

test('map switches stand next to their own label on small screens', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 50.5, 5, 5);
    for (const [width, columns] of [[375, 2], [320, 1]]) {
        await page.setViewportSize({ width, height: 720 });
        const settings = page.getByRole('button', { name: 'Kartensteuerung' });
        if (await settings.getAttribute('aria-expanded') === 'false') await settings.click();
        await expect(page.getByRole('checkbox', { name: 'Kartennebel' })).toBeVisible();
        const labels = await page.locator('.place-switches').evaluate(group => {
            const rows = [...group.querySelectorAll('label')].map(label => {
                const range = document.createRange();
                range.selectNodeContents(label.lastChild);

                return { name: label.textContent.trim(), text: range.getBoundingClientRect(), toggle: label.querySelector('input').getBoundingClientRect() };
            });
            const middle = box => (box.top + box.bottom) / 2;
            const distance = (a, b) => Math.hypot(
                Math.max(0, a.left - b.right, b.left - a.right), Math.max(0, a.top - b.bottom, b.top - a.bottom),
            );

            return rows.map(({ name, text, toggle }) => ({
                name,
                offset: Math.abs(middle(text) - middle(toggle)),
                lineHeight: text.height,
                nearest: rows.toSorted((a, b) => distance(text, a.toggle) - distance(text, b.toggle))[0].name,
                column: Math.round(toggle.left),
            }));
        });
        expect(labels.map(({ name }) => name)).toEqual(['Beschriftungen', 'Städte', 'Kartennebel', 'Wiki-Städte']);
        for (const { name, offset, lineHeight, nearest } of labels) {
            expect(offset, `${name}, ${width} px`).toBeLessThanOrEqual(4);
            expect(lineHeight, `${name}, ${width} px`).toBeLessThan(24);
            expect(nearest, `${width} px`).toBe(name);
        }
        expect(new Set(labels.map(({ column }) => column)).size, `${width} px`).toBe(columns);
    }
});

test('unlock signs show the whole region name on small screens', async ({ page }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 66.66667, 171, 5);
    await page.setViewportSize({ width: 375, height: 720 });
    const sign = page.locator('#map').getByRole('button', { name: /^Tschukotka für/ });
    await expect(sign).toBeInViewport();
    const cutOff = await sign.evaluate(async button => {
        const name = button.querySelector('span');
        const measure = (region, limit) => {
            name.textContent = region;
            const { height } = button.getBoundingClientRect();

            return name.scrollWidth <= name.clientWidth && height <= limit ? [] : [[region, name.scrollWidth, name.clientWidth, height]];
        };
        const regions = ['Tschukotka', 'Nordwest-Territorien', 'New York (Bundesstaat)', 'District of Columbia', 'Washington'];
        const offers = regions.flatMap(region => measure(region, 62));
        button.querySelector('strong').className = 'country-notice';
        button.querySelector('strong').textContent = 'Erscheint mit dem nächsten Update';
        // Firefox still reports the old padding and font size until the next frame.
        await new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)));

        // The map reserves 41 px above and below the centre of a sign with a notice.
        return [...offers, ...regions.flatMap(region => measure(region, 76))];
    });
    expect(cutOff).toEqual([]);
});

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

test('Nevada unlocks for 20 Baxx and connects Las Vegas to the Strip and the historical plans', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('country-admin').email);
    await visitFogMap(page, 38.585, -116.98, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Las Vegas')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Nevada .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/nevada/freischalten');
    await page.getByRole('button', { name: 'Für 20 Baxx freischalten', exact: true }).click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 36.175, -115.136389);
    await expectDetailTiles(page, '738/1605', 12, 60_000);
    await map.getByRole('button', { name: 'Las Vegas · Stadt', exact: true }).click();
    await page.getByRole('button', { name: 'Zum Stadtplan von Las Vegas' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Nevada' });
    const terrain = dialog.locator('.city-plan-map img');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('[data-plan-zoom]')).toContainText('Z12');
    await dialog.locator('[data-plan-groups] [data-section="spielhaeuser"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2517');
    await expect(dialog.locator('[data-plan-scale]')).toBeHidden();
    await dialog.locator('[data-site="seesaws-pallas-vorher"]').press('Enter');
    await dialog.locator('[data-plan-next]').press('Space');
    await expect(terrain).toHaveAttribute('src', /nevada\/krater/);
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2527');
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.locator('[data-plan-groups] [data-section="prison"]').click();
    await dialog.locator('[data-plan-sections] [data-section="homey"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2011');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label').first()).toBeHidden();
    await expect(dialog.locator('[data-site="homey-airport"]').first()).toBeVisible();
});

test('Calfoonien unlocks for 50 Baxx and links the El’ay map to its interactive historical plan', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 37.08, -119.68, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'El’ay')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Calfoonien .*50 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/calfoonien/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 34.052222, -118.243611);
    await expectDetailTiles(page, '702/1635', 12, 60_000);
    await map.getByRole('button', { name: 'El’ay · Stadt', exact: true }).click();
    await page.getByRole('button', { name: 'Zum Atlas von Calfoonien' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Calfoonien' });
    await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152);
    await dialog.locator('[data-plan-next]').press('Enter');
    const plan = dialog.locator('[data-plan-for="stadtplan"]');
    await expect(plan).toBeVisible();
    await expect(plan.getByText('Tempel der Lady', { exact: true })).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="calfoonien"]')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await plan.locator('[data-section="arco-plaza"]').press('Space');
    await expect(plan).toBeHidden();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2517–2521');
    await expect(dialog.locator('[data-plan-scale]')).toBeVisible();
});

test('Oregon unlocks for 20 Baxx and connects Pootland to its historical harbour and Mol tunnels', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 43.935833, -120.575, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Pootland')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Oregon .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/oregon/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 45.52, -122.681944);
    await expectDetailTiles(page, '652/1465', 12, 60_000);
    await map.getByRole('button', { name: 'Pootland · Hafenstadt', exact: true }).click();
    await page.getByRole('button', { name: 'Zum Atlas von Oregon' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Oregon' });
    const terrain = dialog.locator('.city-plan-map img');
    const next = dialog.locator('[data-plan-next]');
    const list = dialog.locator('[data-plan-landmarks]');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await next.press('Enter');
    await expect(list.getByRole('button')).toHaveCount(7);
    const checkPlan = async () => {
        const scan = await new AxeBuilder({ page })
            .include('dialog[data-atlas="oregon"]')
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .analyze();
        expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    };
    await checkPlan();
    await list.locator('[data-site="villa"]').press('Space');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Maadis Villa');
    await expect(dialog.locator('[data-plan-points] [data-site="villa"]')).toHaveAttribute('aria-pressed', 'true');
    await page.setViewportSize({ width: 390, height: 844 });
    await next.press('Enter');
    await expect(list.getByRole('button')).toHaveCount(4);
    await expect(terrain).toHaveAttribute('src', /\/oregon\/mol-gaenge/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await dialog.getByLabel('Beschriftungen').uncheck();
    await expect(dialog.locator('.city-plan-label').first()).toBeHidden();
    await expect(dialog.locator('.plan-pin-number').last()).toBeVisible();
    await list.locator('[data-site="dampflok"]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Der Weiße Mol');
    await checkPlan();
});

test('Washington unlocks Sjettle, the ice wall and the valley separately from the Expedition', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 47.504596, -120.504539, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Sjettle')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Washington .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/washington/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 47.62, -122.326);
    await expectDetailTiles(page, '656/1430', 12, 60_000);
    await expect(map.getByRole('button', { name: 'Spees’Nhidl · Aussichtsturm', exact: true })).toBeVisible();
    await expect(map.getByRole('button', { name: 'Nih’wana · Tal im Gletscher', exact: true })).toBeVisible();
    await map.getByRole('button', { name: 'Sjettle · Stadt', exact: true }).click();
    await page.getByRole('button', { name: 'Zum Atlas von Washington' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Washington' });
    const terrain = dialog.locator('.city-plan-map img');
    const next = dialog.locator('[data-plan-next]');
    const list = dialog.locator('[data-plan-landmarks]');
    await expect(dialog.locator('[data-plan-groups]')).not.toContainText('Expedition');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await next.press('Enter');
    await expect(list.getByRole('button')).toHaveCount(7);
    await list.locator('[data-site="hool"]').press('Space');
    await next.press('Enter');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Der bewachte Tunnel');
    await expect(terrain).toHaveAttribute('src', /\/washington\/eiswand/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.locator('.plan-name-measure')).toHaveText('50 m am Boden');
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="washington"]')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.setViewportSize({ width: 390, height: 844 });
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/washington\/nihwana/);
    await expect(list.locator('[data-site="talweg"]')).toHaveAttribute('aria-pressed', 'true');
    await dialog.getByLabel('Beschriftungen').uncheck();
    await list.locator('[data-site="hof"]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Die Gasflamme');
    await dialog.locator('[data-plan-groups] [data-section="ortsplan"]').click();
    await expect(dialog.locator('[data-plan-year]')).toHaveText('1992');
    await expect(list.getByRole('button')).toHaveCount(8);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
});

test('British Columbia unlocks Wenkuuwa and the three historical interiors independently of the Expedition', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 53.726669, -127.647621, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Wenkuuwa')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Britisch-Kolumbien .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/britisch-kolumbien/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 49.273, -123.12);
    await expectDetailTiles(page, '647/1402', 12, 60_000);
    await expect(map.getByRole('button', { name: 'Merril Building · Stadthaus', exact: true })).toBeVisible();
    await map.getByRole('button', { name: 'Wenkuuwa · Ruinenstadt', exact: true }).click();
    await page.getByRole('button', { name: 'Zum Stadtplan von Wenkuuwa' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze von Britisch-Kolumbien' });
    const terrain = dialog.locator('.city-plan-map img');
    const next = dialog.locator('[data-plan-next]');
    const list = dialog.locator('[data-plan-landmarks]');
    await expect(dialog.locator('[data-plan-groups]')).not.toContainText('Expedition');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(list.getByRole('button')).toHaveCount(4);
    await list.locator('[data-site="amturm"]').press('Space');
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/britisch-kolumbien\/turm/);
    await expect(list.getByRole('button')).toHaveCount(8);
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="britisch-kolumbien"]')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.getByLabel('Beschriftungen').uncheck();
    await list.locator('[data-site="schleuse"]').click();
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/britisch-kolumbien\/bahn/);
    await list.locator('[data-site="geroell"]').click();
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/britisch-kolumbien\/buch/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await list.locator('[data-site="lesesaal"]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Ein Saal ohne Bücher');
});

test('Yukon unlocks the historical Citysphere and Central Tower independently of the Expedition', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 64.282327, -135, 10);
    const map = page.locator('#map');
    const visible = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).find(place => place.name === 'Citysphere 01')?.visibleWithFog
    );
    expect(await visible()).toBe(false);
    await map.getByRole('button', { name: /Yukon-Territorium .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/yukon/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(visible, { timeout: 30_000 }).toBe(true);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 63.59137, -135.9044);
    await expectDetailTiles(page, '501/1102', 12, 60_000);
    await map.getByRole('button', { name: 'Citysphere 01 · Früherer Ort', exact: true }).press('Enter');
    await page.getByRole('button', { name: 'Zur Citysphere bei Mayo' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze im Yukon-Territorium' });
    const terrain = dialog.locator('.city-plan-map img');
    const next = dialog.locator('[data-plan-next]');
    const list = dialog.locator('[data-plan-landmarks]');
    await expect(dialog.locator('[data-plan-groups]')).not.toContainText('Expedition');
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2556');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await next.press('Enter');
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2518');
    await expect(list.getByRole('button')).toHaveCount(8);
    await list.locator('[data-site="turm"]').press('Space');
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/yukon\/turm/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(list.getByRole('button')).toHaveCount(8);
    await list.locator('[data-site="zellen"]').press('Enter');
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Unter der Wache');
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="yukon"]')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.getByLabel('Beschriftungen').uncheck();
    await list.locator('[data-site="lastenkorb"]').click();
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/yukon\/stadtpark/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(dialog.getByLabel('Beschriftungen')).not.toBeChecked();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Der letzte Ausbruch');
});

test('Alaska opens Berbow and the historical tavern without buying the Expedition', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 64.5, -153.8, 10);
    const map = page.locator('#map');
    const berbow = () => map.evaluate(element =>
        JSON.parse(element.dataset.places).filter(place => place.name === 'Berbow' && place.visibleWithFog).length
    );
    expect(await berbow()).toBe(0);
    await map.getByRole('button', { name: /Alaska .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/alaska/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(berbow, { timeout: 30_000 }).toBe(1);
    await ready(page, '[data-maddraxiversum-map]');
    await visitFogMap(page, 65.636793, -168.090287);
    await expectDetailTiles(page, '135/1048', 12, 60_000);
    await map.getByRole('button', { name: 'Berbow · Fischerdorf', exact: true }).press('Enter');
    await page.getByRole('button', { name: 'Zum Hafen von Berbow' }).click();
    const dialog = page.getByRole('dialog', { name: 'Schauplätze in Alaska' });
    const terrain = dialog.locator('.city-plan-map img');
    const next = dialog.locator('[data-plan-next]');
    const list = dialog.locator('[data-plan-landmarks]');
    await expect(dialog.locator('[data-plan-groups]')).not.toContainText('Expedition');
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2556');
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await next.press('Enter');
    await expect(dialog.locator('[data-plan-year]')).toHaveText('2518');
    await expect(list.getByRole('button')).toHaveCount(8);
    await list.locator('[data-site="schenke"]').press('Space');
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/alaska\/schenke/);
    await expect(terrain).toHaveJSProperty('naturalWidth', 1152);
    await expect(list.getByRole('button')).toHaveCount(6);
    const scan = await new AxeBuilder({ page })
        .include('dialog[data-atlas="alaska"]')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    expect(scan.violations.map(({ id, nodes }) => [id, nodes.map(node => node.target)])).toEqual([]);
    await page.setViewportSize({ width: 390, height: 844 });
    await dialog.getByLabel('Beschriftungen').uncheck();
    await list.locator('[data-site="geheimraum"]').click();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Unter dem Keller');
    await next.press('Enter');
    await expect(terrain).toHaveAttribute('src', /\/alaska\/hafen/);
    await expect(dialog.getByLabel('Beschriftungen')).not.toBeChecked();
    await expect(dialog.locator('[data-plan-title]')).toHaveText('Das Ende der Fahrt');
});

test('Tschukotka opens the ruined port and the arena across the date line without a cycle purchase', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 66.66667, 171, 10);
    const map = page.locator('#map');
    const offer = map.getByRole('button', { name: /Tschukotka .*20 Baxx freischalten/ });
    await expect(offer).toBeInViewport();
    // Von Berbow aus ist nur die Ostspitze sichtbar. Der Hauptpunkt bei −189° liegt außerhalb.
    await visitFogMap(page, 65.64, -168.09, 6);
    await offer.click();
    const purchase = page.waitForResponse('**/laender/tschukotka/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(() => map.evaluate(element =>
        JSON.parse(element.dataset.places).filter(place => place.planAtlas === 'tschukotka' && place.visibleWithFog).length
    ), { timeout: 30_000 }).toBe(2);
    await ready(page, '[data-maddraxiversum-map]');
    await expect(offer).toHaveCount(0);
    for (const [lat, lon, tile, place, action, year, site, title] of [
        [68.75, 161.329167, '3883/957', 'Tscherskij · Ruinenort', 'Zum Hafen von 2521', '2521', 'wiese', 'Die Ballonwiese'],
        [66.02735, -173.9582, '68/1037', 'Platz der metallenen Skelette · Früherer Ort', 'Zum Lagerplan von 2518', '2518', 'flugzeug', 'Golkhans Plattform'],
    ]) {
        await visitFogMap(page, lat, lon);
        await expectDetailTiles(page, tile, 12, 60_000);
        await map.getByRole('button', { name: place, exact: true }).press('Enter');
        await page.getByRole('button', { name: action }).click();
        const dialog = page.getByRole('dialog', { name: 'Schauplätze in Tschukotka' });
        await expect(dialog.locator('[data-plan-groups]')).not.toContainText('Expedition');
        await expect(dialog.locator('[data-plan-groups]')).not.toContainText('Nachbargebiete');
        await dialog.locator('[data-plan-next]').press('Enter');
        await expect(dialog.locator('[data-plan-year]')).toHaveText(year);
        await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152);
        const list = dialog.locator('[data-plan-landmarks]');
        await expect(list.getByRole('button')).toHaveCount(9);
        await list.locator('[data-site="' + site + '"]').press('Space');
        await expect(dialog.locator('[data-plan-title]')).toHaveText(title);
    }
});

test('the Northwest Territories purchase opens Fort McPherson, the Inuit village and the camp without the Expedition', async ({ page }) => {
    test.setTimeout(210_000);
    await page.setViewportSize({ width: 1440, height: 980 });
    await login(page, fixture('district-admin').email);
    await visitFogMap(page, 65.016667, -117.95, 10);
    const map = page.locator('#map');
    await map.getByRole('button', { name: /Nordwest-Territorien .*20 Baxx freischalten/ }).click();
    const purchase = page.waitForResponse('**/laender/nordwest-territorien/freischalten');
    await page.locator('[data-country-confirm]').click();
    expect((await purchase).status()).toBe(201);
    await expect.poll(() => map.evaluate(element =>
        JSON.parse(element.dataset.places).filter(place => place.planAtlas === 'nordwest-territorien' && place.visibleWithFog).length
    ), { timeout: 30_000 }).toBe(8);
    await ready(page, '[data-maddraxiversum-map]');
    // Beide Ufer des Peel River sind im selben Z12-Ausschnitt zu sehen.
    await visitFogMap(page, 67.433333, -134.883333);
    for (const [tile, place, action, count, site, title] of [
        ['513/997', 'Fort McPherson · Ruinenort', 'Zum Fort und zur NWTPC', 10, 'kryo', 'Kryo 3'],
        ['512/997', 'Dorf der Inuit · Dorf', 'Zum Dorfplan von 2518', 5, 'qasgig', 'Das Qasgig'],
        ['655/1048', 'Lager der Eisherrscher · Zeltlager', 'Zum Lagerplan von 2518', 7, 'roehren', 'Röhren aus Knochen'],
    ]) {
        if (site === 'roehren') await visitFogMap(page, 65.65, -122.345);
        await expectDetailTiles(page, tile, 12, 60_000);
        await map.getByRole('button', { name: place, exact: true }).press('Enter');
        await page.getByRole('button', { name: action }).click();
        const dialog = page.getByRole('dialog', { name: 'Schauplätze in den Nordwest-Territorien' });
        await expect(dialog.locator('[data-plan-groups]')).not.toContainText('MX 66');
        if (site === 'kryo') await dialog.locator('[data-plan-next]').press('Enter');
        await expect(dialog.locator('[data-plan-year]')).toHaveText('2518');
        await expect(dialog.locator('.city-plan-map img')).toHaveJSProperty('naturalWidth', 1152);
        const list = dialog.locator('[data-plan-landmarks]');
        await expect(list.getByRole('button')).toHaveCount(count);
        await list.locator('[data-site="' + site + '"]').press('Space');
        await expect(dialog.locator('[data-plan-title]')).toHaveText(title);
        await dialog.getByRole('button', { name: 'Plan schließen' }).click();
    }
});
