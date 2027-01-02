import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import L from 'leaflet';
import http from '../../resources/js/http/client';
import journeys from '../../resources/maps/maddraxiversum/journeys.json';
import places from '../../resources/maps/maddraxiversum/places.json';
import maryland from '../../resources/maps/maddraxiversum/maryland.json';
import floydaa from '../../resources/maps/maddraxiversum/floydaa.json';
import virginia from '../../resources/maps/maddraxiversum/virginia.json';
import northCarolina from '../../resources/maps/maddraxiversum/north-carolina.json';
import southCarolina from '../../resources/maps/maddraxiversum/south-carolina.json';
import texx from '../../resources/maps/maddraxiversum/texx.json';
import texxPlans from '../../resources/views/maddraxiversum/texx-plans.blade.php?raw';
import newMexico from '../../resources/maps/maddraxiversum/new-mexico.json';
import arizona from '../../resources/maps/maddraxiversum/arizona.json';
import nevada from '../../resources/maps/maddraxiversum/nevada.json';
import calfoonien from '../../resources/maps/maddraxiversum/calfoonien.json';
import oregon from '../../resources/maps/maddraxiversum/oregon.json';
import washington from '../../resources/maps/maddraxiversum/washington.json';
import britischKolumbien from '../../resources/maps/maddraxiversum/britisch-kolumbien.json';
import yukon from '../../resources/maps/maddraxiversum/yukon.json';
import alaska from '../../resources/maps/maddraxiversum/alaska.json';
import tschukotka from '../../resources/maps/maddraxiversum/tschukotka.json';
import tjumen from '../../resources/maps/maddraxiversum/tjumen.json';
import komi from '../../resources/maps/maddraxiversum/komi.json';
import perm from '../../resources/maps/maddraxiversum/perm.json';
import poolen from '../../resources/maps/maddraxiversum/poolen.json';
import swerdlowsk from '../../resources/maps/maddraxiversum/swerdlowsk.json';
import magadan from '../../resources/maps/maddraxiversum/magadan.json';
import nordwestTerritorien from '../../resources/maps/maddraxiversum/nordwest-territorien.json';
import oklahoma from '../../resources/maps/maddraxiversum/oklahoma.json';
import arkansas from '../../resources/maps/maddraxiversum/arkansas.json';
import arkansasPlans from '../../resources/views/maddraxiversum/arkansas-plans.blade.php?raw';
import georgia from '../../resources/maps/maddraxiversum/georgia.json';
import georgiaPlans from '../../resources/views/maddraxiversum/georgia-plans.blade.php?raw';
import tennessee from '../../resources/maps/maddraxiversum/tennessee.json';
import waashton from '../../resources/maps/maddraxiversum/waashton.json';
import cityPlanTemplate from '../../resources/views/maddraxiversum/city-plan.blade.php?raw';
import { mountMapLabels } from '../../resources/js/maddraxiversum-labels';
import { mountMapPlaces } from '../../resources/js/maddraxiversum-places';
import { createJourneyLayer } from '../../resources/js/maddraxiversum-paths';

vi.mock('../../resources/js/http/client', () => ({ default: { get: vi.fn() } }));

const find = selector => document.querySelector(selector);
const pins = () => [...document.querySelectorAll('.place-pin')];
const pin = name => find(`.place-pin[aria-label^="${name} ·"]`);
const names = () => [...document.querySelectorAll('.maddraxiversum-label--place')].map(node => node.textContent);
const captions = () => [...document.querySelectorAll('.journey-name')].map(node => node.textContent);
const jsonResponse = { data: { margin: 5, levels: {} } };
const settle = () => vi.advanceTimersByTimeAsync(0);
const paint = () => vi.advanceTimersByTimeAsync(30);
const filter = type => find(`[data-place-filter="${type}"]`).click();
const types = ['city', 'ruin', 'water', 'history', 'tech', 'bunker', 'hydritenorte', 'hydrit', 'abandoned', 'station'];
const fields = ['name', 'category', 'heading', 'description', 'note', 'source'];
let map, root, controller, cities, labels, card, plan, media, catalog;

function mount() {
    mountMapLabels(root, map, labels, controller.signal);
    return mountMapPlaces(root, catalog, map, cities, controller.signal);
}

beforeEach(() => {
    vi.useFakeTimers();
    controller = new AbortController();
    media = new EventTarget();
    vi.stubGlobal('matchMedia', () => media);
    document.body.innerHTML = `
        <div id="map" data-labels-url="/labels" tabindex="0"
             data-tile-url="/karte/ittalya/{z}/{x}/{y}?review=token"
             data-world-tile-url="/karte/welt/{z}/{x}/{y}"></div>
        <div data-map-controls>
            <input id="labels" data-maddraxiversum-labels type="checkbox" checked><input id="cities" data-maddraxiversum-cities type="checkbox" checked>
            <div data-place-controls>
                <details></details>
                <div data-hydritenorte hidden><details></details></div>
                ${types.map(type => `<input type="checkbox" data-place-filter="${type}" checked>`).join('')}
            </div>
            <aside data-place-card hidden>
                <h2 tabindex="-1" id="place-title"><span class="place-symbol"></span></h2>
                ${fields.map(field => `<span data-place-field="${field}"></span>`).join('')}
                <div data-place-years>
                    ${[2516, 2549, 2557].map(year => `<button data-place-year="${year}"></button>`).join('')}
                </div>
                <a></a><button data-place-close></button><button data-place-focus></button><button data-place-zoom></button><p role="alert" data-place-plan-error></p>
            </aside>
        </div>
        <dialog data-place-plan="Oorvisto">
            <button type="button" autofocus>Schließen</button>
            <div class="place-plan-map"><img alt=""></div>
        </dialog>`;
    root = find('#map');
    cities = find('#cities');
    labels = find('#labels');
    card = find('[data-place-card]');
    plan = find('[data-place-plan]');
    plan.showModal = vi.fn(() => { plan.open = true; });
    plan.close = vi.fn(() => { plan.open = false; });
    Object.defineProperties(root, { clientWidth: { value: 1300, configurable: true }, clientHeight: { value: 850 } });
    map = L.map(root, { zoomAnimation: false, zoomControl: false, attributionControl: false }).setView([40, 13], 6);
    // Synthetische Anker für die Layoutprüfung. Den realen Nebel prüft der PHP-Test.
    const box = { width: 96, height: 24, size: 19, diameter: 28, anchors: [[-23, 12]], fogAnchors: [[119, 12], [-23, 12]] };
    catalog = places.map(place => ({
        ...place, previewFor: undefined, visibleWithFog: true,
        layouts: Object.fromEntries(Array.from({ length: 13 - place.minZoom }, (_, i) => [
            place.minZoom + i,
            place.offsets?.[place.minZoom + i] ? { ...box, offset: place.offsets[place.minZoom + i] }
                : place.minZoom + i === (place.offsetZoom ?? place.minZoom) && place.offset ? { ...box, offset: place.offset } : box,
        ])),
    }));
    http.get.mockResolvedValue(jsonResponse);
    HTMLDialogElement.prototype.showModal = vi.fn(function () { this.open = true; });
    HTMLDialogElement.prototype.close = vi.fn(function () { this.open = false; });
});

afterEach(() => {
    controller.abort();
    map.remove();
    localStorage.clear();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    vi.useRealTimers();
});

it('offers the two Landán actions independently and respects ruin and bunker filters', async () => {
    const atlas = { canJump: vi.fn(target => target === 'landan'), jump: vi.fn() };
    mountMapPlaces(root, catalog, map, cities, controller.signal, true, atlas);
    map.setView([51.505, -0.124], 12);
    await paint();
    const action = find('[data-place-zoom] + button');
    pin('Landán').click();
    expect(action.hidden).toBe(false);
    expect(action.textContent).toBe('Landán erkunden');
    action.click();
    expect(atlas.jump).toHaveBeenCalledWith('landan');
    pin('Bunker London').click();
    expect(action.hidden).toBe(true);
    filter('ruin');
    await paint();
    expect(pin('Landán')).toBeNull();
    atlas.canJump.mockReturnValue(true);
    pin('Bunker London').click();
    expect(action.textContent).toBe('Bunkertor erkunden');
    expect(action.hidden).toBe(false);
    action.click();
    expect(atlas.jump).toHaveBeenCalledWith('landanBunker');
    filter('bunker');
    await paint();
    expect(pin('Bunker London')).toBeNull();
});

it('keeps the research station separate from Gilam’esh’gad and filters the two independently', async () => {
    mount();
    const point = [11.361, 142.587];
    map.setView(point, 11);
    await paint();
    expect(pin('Forschungsstation')).toBeNull();
    pin('Gilam’esh’gad').click();
    expect(card.querySelector('figcaption').textContent).toContain('86 km');
    map.setView(point, 12);
    await paint();
    expect(names()).toContain('Gilam’esh’gad');
    expect(names()).toContain('Forschungsstation');
    expect(card.querySelector('figcaption').textContent).toContain('43 km');
    filter('station');
    expect(pin('Forschungsstation')).toBeNull();
    expect(pin('Gilam’esh’gad')).not.toBeNull();
    filter('station');
    pin('Forschungsstation').click();
    expect(card.textContent).toContain('Fria’na');
    expect(card.querySelector('figure').textContent).toContain('Fuß des modellierten Massivs');
});

it('keeps the submerged city and Sisco South on their separate marker layers', async () => {
    mount();
    map.setView([37.72, -122.404], 10);
    await paint();
    expect(pin('Sisco South')).toBeNull();
    map.setZoom(11);
    await paint();
    expect(names()).toContain('Sisco South');
    expect(names()).toContain('Sub’Sisco');
    filter('hydritenorte');
    expect(pin('Sub’Sisco')).toBeNull();
    expect(pin('Sisco South')).not.toBeNull();
});

it.each([
    ['Orbargol', 'hydrit', 'Südtor', 369],
    ['Rymaris', 'hydrit', 'Hydrosseum', 502],
    ['Basis vor Mombassa', 'station', 'Kuppeln', 181],
    ['Samarco', 'water', 'Anleger', 21],
])('opens the Z12 diagram for %s and keeps it with the selected layer', async (name, type, description, depth) => {
    const place = places.find(entry => entry.name === name);
    mount();
    map.setView([place.lat, place.lon], 7);
    await paint();
    pin(name).click();
    expect(card.querySelector('.place-diagram')).toBeNull();
    find('[data-place-zoom]').click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(document.activeElement).toBe(find('#place-title'));
    expect(card.querySelector('.place-diagram').alt).toContain(description);
    const point = name === 'Rymaris' ? 'Stadt' : 'Mitte';
    expect(card.querySelector('[role="img"]').getAttribute('aria-label')).toContain(`${point} ${depth} m`);
    expect(card.querySelector('figure span.at-city')).not.toBeNull();
    map.setZoom(11);
    expect(card.querySelector('.place-diagram')).toBeNull();
    filter(type);
    expect(card.hidden).toBe(true);
    expect(pin(name)).toBeNull();
});

it('keeps Torkur in the visible copy of the Bering Sea and scales the model profile with zoom', async () => {
    const torkur = places.find(place => place.name === 'Torkur');
    const position = [torkur.lat, torkur.lon + 360];
    mount();
    map.setView(position, 6);
    await paint();
    expect(names()).toContain('Torkur');
    expect(pin('Torkur')).not.toBeNull();
    cities.click();
    pin('Torkur').click();
    expect(card.textContent).toContain('Hydrosseum');
    expect(card.querySelector('figure')).toBeNull();
    for (const [zoom, distance] of [[10, 44], [11, 22], [12, 11]]) {
        map.setView(position, zoom);
        expect(card.querySelector('figcaption').textContent).toContain(distance + ' km');
        expect(card.querySelector('[role="img"]').getAttribute('aria-label')).toContain('Stadt 93 m');
        expect(card.querySelectorAll('figure span')).toHaveLength(35);
    }
    map.setView(position, 9);
    expect(card.querySelector('figure')).toBeNull();
    filter('hydritenorte');
    expect(card.hidden).toBe(true);
    expect(pin('Torkur')).toBeNull();
    map.setView([torkur.lat, torkur.lon], 12);
    filter('hydritenorte');
    expect(pin('Torkur')).not.toBeNull();
});

it('only labels the pier with the village card open and the shared names enabled', async () => {
    const village = places.find(place => place.name === 'Dorf der Hoggads');
    const pier = { name: 'Pier', kind: 'landscape', place: village.name, lat: 78.994802, lon: 30.189779, width: 34, height: 19, size: 15 };
    http.get.mockResolvedValue({ data: { margin: 5, levels: { 12: [pier] } } });
    mount();
    map.setView([village.lat, village.lon], 12);
    await paint();
    const details = () => root.querySelector('.maddraxiversum-label--landscape');
    expect(details()).toBeNull();
    pin(village.name).click();
    await paint();
    expect(details().textContent).toBe('Pier');
    labels.click();
    await paint();
    expect(details()).toBeNull();
    labels.click();
    await paint();
    expect(details().textContent).toBe('Pier');
    find('[data-place-close]').click();
    await paint();
    expect(details()).toBeNull();
});

it.each(['Upsalaa', 'Gustaavs-Bunker'])('updates the open %s card when an admin changes the fog layer', name => {
    const layer = mount();
    map.setView([59.859722, 17.641111], 12);
    pin(name).click();
    expect(card.textContent).not.toContain('Beelinn');
    layer.setFog(false);
    expect(card.textContent).toContain('Beelinn');
    layer.setFog(true);
    expect(card.textContent).not.toContain('Beelinn');
});

it('keeps the dome distinct from the ruins and switches both names and both markers together', async () => {
    mount();
    map.setView([64.14, -21.88], 10);
    expect(pin('Thul’reygavee')).toBeTruthy();
    expect(pin('Eiskuppel')).toBeNull();
    map.setZoom(11);
    await paint();
    expect(names()).toContain('Eiskuppel');
    expect(pin('Eiskuppel').querySelector('.place-dome')).toBeTruthy();
    expect(pin('Eiskuppel').querySelector('.place-leader')).toBeNull();
    pin('Eiskuppel').click();
    expect(card.textContent).toContain('duCODE');
    expect(card.querySelector('.place-dome')).toBeTruthy();
    labels.click();
    await paint();
    expect(names()).toEqual([]);
    expect(pin('Eiskuppel')).toBeTruthy();
    filter('ruin');
    expect(pin('Eiskuppel')).toBeNull();
    expect(pin('Thul’reygavee')).toBeNull();
    expect(card.hidden).toBe(true);
});

it('reveals the seven Nuu’ork markers in stages and keeps Gran’tral on the Grancentation card', async () => {
    map.setView([40.747, -73.987], 10);
    const layer = mount();
    expect(layer.replaces("Nuu'ork")).toBe(true);
    expect(layer.replaces("Gran'tral")).toBe(true);
    expect(pin('Nuu’ork')).toBeTruthy();
    expect(pin('Grancentation')).toBeNull();
    expect(pin('La’berty')).toBeNull();
    map.setZoom(11);
    await paint();
    for (const name of ['New City Hall', 'Calypso', 'Grancentation']) {
        expect(pin(name).querySelector('.place-bunker')).toBeTruthy();
    }
    expect(pin('Gran’tral')).toBeNull();
    expect(pin('La’berty').querySelector('.place-landmark')).toBeTruthy();
    expect(pin('World Trade Center')).toBeNull();
    expect(pin('Central Park Zoo')).toBeNull();
    pin('Grancentation').click();
    expect(card.textContent).toContain('Gran’tral');
    expect(card.querySelector('a').href).toContain('title=Grancentation');
    map.setZoom(12);
    await paint();
    expect(pins()).toHaveLength(7);
    expect(pin('World Trade Center').querySelector('.place-landmark')).toBeTruthy();
    expect(pin('Central Park Zoo').querySelector('.place-landmark')).toBeTruthy();
    filter('bunker');
    expect(card.hidden).toBe(true);
    expect(pins()).toHaveLength(4);
    labels.click();
    await paint();
    expect(names()).toEqual([]);
    pin('World Trade Center').click();
    expect(card.querySelector('.place-landmark')).toBeTruthy();
    filter('ruin');
    expect(pins()).toHaveLength(0);
});

it('covers every place with native terrain at each detail zoom before falling back to parent tiles', () => {
    const catalogues = Object.values(import.meta.glob('../../resources/maps/maddraxiversum/*/coverage.json', {
        import: 'default', eager: true,
    }));
    for (const { name, lat, lon } of places) {
        for (let z = 7; z <= 12; z++) {
            const { x, y } = map.project([lat, lon], z).divideBy(256).floor();
            const native = catalogues.some(catalogue => catalogue[z]?.[y]?.some((start, i, ranges) =>
                i % 2 === 0 && start <= x && x <= ranges[i + 1]));
            expect(native, name + ' · ' + [z, x, y].join('/')).toBe(true);
        }
    }
});

it.each([5, 6, 7, 8, 9, 10, 11, 12])('introduces all places assigned to zoom %i at their threshold', zoom => {
    mount();
    for (const { name, lat, lon } of places.filter(place => place.minZoom === zoom)) {
        map.setView([lat, lon], zoom - 1, { animate: false });
        expect(pin(name), name).toBeNull();
        map.setZoom(zoom);
        expect(pin(name), name).toBeTruthy();
    }
});

it('replaces old wiki hits and remembers the selected place filters', () => {
    const layer = mount();
    expect(layer.replaces('Rooma')).toBe(true);
    expect(layer.replaces('Rom (Cesaren-Welt)')).toBe(true);
    for (const hit of ['Berlin', 'Beelinn', 'Berlin (Hexenjäger-Welt)', 'Pottsdam (Stadt)', 'Ruupod', 'Coellen (Coellen-Welt)']) {
        expect(layer.replaces(hit)).toBe(true);
    }
    for (const hit of ['Züri', 'Baasel', 'Geneeva', 'Aire-la-Ville', 'Flühli', 'Meyrin', 'Poorta', 'Russin', 'Sankt Moritz', 'Versoix']) {
        expect(layer.replaces(hit)).toBe(true);
    }
    for (const hit of ['Bryssels', 'Brüssel', 'Antwerpen', 'Moong', 'Mons', 'Ostende']) {
        expect(layer.replaces(hit)).toBe(true);
    }
    for (const hit of ['Landán', 'London (Apokalypse-2012-Welt)', 'Plymouth', 'Community London', 'Community Birmingham', 'Dorf der Technos']) {
        expect(layer.replaces(hit)).toBe(true);
    }
    for (const hit of [
        'Parii', 'Parii (Stadt)', 'Parii (Taratzen-Welt)', 'Paris', 'Community Le Havre', 'St. Genis Laval', 'Niec',
        'Amboise', 'Boulogne-sur-Mer', 'Ferney', 'Metz', 'Reims', 'Verdun', 'Versailles', 'Wimereux (Euree)',
    ]) {
        expect(layer.replaces(hit)).toBe(true);
    }
    for (const hit of ['Waashton', 'Washington', 'Washington D.C.', 'Washington, D.C.', 'Pentagon-Bunker']) {
        expect(layer.replaces(hit)).toBe(true);
    }
    expect(layer.replaces('Quantico')).toBe(true);
    for (const hit of ['Waarza', 'Gdaans', 'Dansk', 'Steedinen', 'Kungsberch']) {
        expect(layer.replaces(hit)).toBe(true);
    }
    expect(layer.replaces('Unbekannter Ort')).toBe(false);
    map.setZoom(4);
    expect(pins()).toHaveLength(0);
    map.setView([44.8, 11], 8);
    expect(pin('Millan')).toBeTruthy();
    filter('ruin');
    expect(pin('Millan')).toBeNull();
    expect(pin('Triest')).toBeTruthy();
    filter('history');
    expect(pin('Rooma')).toBeNull();
    map.setView([47.37, 8.54], 12);
    expect(pin('Züri')).toBeNull();
    expect(pin('Triest')).toBeNull();
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.places')).ruin).toBe(false);
    filter('ruin');
    expect(pin('Züri').querySelector('.place-ruin')).toBeTruthy();
    map.setView([45.65, 13.7667], 12);
    expect(pin('Triest')).toBeTruthy();
    controller.abort();
    expect(pins()).toHaveLength(0);
});

it('uses the single label toggle for names, keeps markers operable and keeps Rooma on the 2557 map', async () => {
    map.setZoom(7);
    mount();
    await paint();
    expect(names()).toHaveLength(7);
    expect(names()).toEqual(expect.arrayContaining(['Rymaris', 'Corallblu']));
    const label = [...root.querySelectorAll('.maddraxiversum-label--place')].find(el => el.textContent === 'Rooma');
    label.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    expect(document.activeElement).toBe(find('#place-title'));
    expect(card.textContent).toContain('Früherer Standort');
    find('[data-place-year="2549"]').click();
    expect(card.textContent).toContain('Stadt der Cesaren-Welt');
    expect(card.querySelector('a').href).toContain('Rom_(Cesaren-Welt)');
    find('[data-place-year="2516"]').click();
    expect(card.textContent).toContain('Aufstand in Rooma');
    expect(pin('Rooma').querySelector('.place-history')).toBeTruthy();
    const markers = pins();
    labels.click();
    expect(names()).toEqual([]);
    expect(pins()).toEqual(markers);
    card.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(document.activeElement).toBe(pin('Rooma'));
    pin('Rooma').click();
    expect(find('[data-place-year="2557"]').getAttribute('aria-pressed')).toBe('true');
    cities.focus();
    cities.click();
    expect(card.hidden).toBe(true);
    expect(document.activeElement).toBe(cities);
    expect(pins()).toHaveLength(2);
    labels.click();
    await paint();
    expect(names().sort()).toEqual(['Corallblu', 'Rymaris']);
    cities.click();
    await paint();
    expect(names()).toHaveLength(7);
});

it('returns focus from the Rooma sheet to the map when wheel zoom removes the marker', async () => {
    map.setZoom(7);
    mount();
    pin('Rooma').click();
    expect(document.activeElement).toBe(find('#place-title'));

    root.dispatchEvent(new WheelEvent('wheel', { deltaY: 60, clientX: 650, clientY: 425 }));
    await vi.advanceTimersByTimeAsync(map.options.wheelDebounceTime);
    expect(map.getZoom()).toBe(6);
    expect(card.hidden).toBe(true);
    expect(pin('Rooma')).toBeNull();
    expect(document.activeElement).toBe(root);
});

it('keeps only the refuge near Triest and draws it once for either or both independent layers', async () => {
    map.setView([45.65, 13.7667], 8);
    mount();
    expect(pin('Rymaris')).toBeNull();
    expect(pin('Grotta Gigante')).toBeNull();
    pin('Triest').click();
    expect(find('[data-place-zoom]').textContent).toBe('Grotta Gigante · Z12');
    find('[data-place-zoom]').click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(names().sort()).toEqual(['Grotta Gigante', 'Triest']);
    expect(root.querySelectorAll('.place-pin .place-cave')).toHaveLength(1);
    pin('Grotta Gigante').click();
    expect(card.textContent).toContain('Technos bei Borgo');
    filter('bunker');
    expect(card.hidden).toBe(false);
    filter('tech');
    expect(card.hidden).toBe(true);
    expect(pin('Grotta Gigante')).toBeNull();
    filter('bunker');
    cities.click();
    await paint();
    expect(names()).toEqual(['Grotta Gigante']);
    pin('Grotta Gigante').click();
    map.setZoom(11);
    expect(card.hidden).toBe(true);
    expect(pins()).toHaveLength(0);
});

it('switches fog and world copies and keeps names in sync with filters and the visible map', async () => {
    const data = structuredClone(catalog);
    data.find(place => place.name === 'Paleemo').visibleWithFog = false;
    catalog = data;
    localStorage.setItem('omxfc.maddraxiversum.places', '{"bunker":false}');
    const layer = mount();
    map.setZoom(7);
    expect(pin('Paleemo')).toBeNull();
    expect(find('[data-place-filter="bunker"]').checked).toBe(false);
    layer.setFog(false);
    map.setView([40, 373], 7);
    await paint();
    expect(names()).toContain('Paleemo');
    pin('Paleemo').click();
    layer.setFog(true);
    await paint();
    expect(pin('Paleemo')).toBeNull();
    expect(card.hidden).toBe(true);
    expect(names()).toEqual([]);
    expect(find('[data-place-controls]').hidden).toBe(true);
});

it.each([
    ['Züri', 'Bunker de Broglies', false],
    ['Geneeva', 'Schutzraum Russin', true],
    ['Kalskroona', 'Erdhütte des Feuerrohrpriesters', false],
])('opens the separate shelter near %s on its own zoom level when enabled', async (city, target, mobile) => {
    media.matches = mobile;
    if (mobile) {
        Object.defineProperty(root, 'clientWidth', { value: 366 });
        map.invalidateSize();
    }
    const place = places.find(entry => entry.name === city);
    map.setView([place.lat, place.lon], place.minZoom);
    mount();
    pin(city).click();
    const zoom = find('[data-place-zoom]');
    expect(zoom.textContent).toBe(target + ' · Z12');
    expect(pin(target)).toBeNull();
    filter('bunker');
    expect(zoom.hidden).toBe(true);
    filter('bunker');
    expect(zoom.hidden).toBe(false);
    zoom.click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(pin(target).tabIndex).toBe(0);
    expect(names()).toContain(target);
    expect(document.activeElement).toBe(root);
    map.setView([place.lat, place.lon], 12, { animate: false });
    pin(city).click();
    expect(zoom.hidden).toBe(true);
});

it('shows a single two-line label for the shelter outside Kalskroona', async () => {
    const data = structuredClone(catalog);
    const shelter = data.find(place => place.name === 'Erdhütte des Feuerrohrpriesters');
    Object.assign(shelter.layouts[12], { width: 232, height: 63, wrapAfter: shelter.wrapAfter });
    catalog = data;
    map.setView([shelter.lat, shelter.lon], 12);
    const layer = mount();
    await paint();
    const name = find('.maddraxiversum-label--place.place-bunker span');
    expect(name.textContent).toBe(shelter.name);
    expect(name.querySelector('br').nextSibling.textContent).toBe('Feuerrohrpriesters');
    expect(layer.replaces('Bunker Kalskroona')).toBe(true);
    expect(pin('Bunker Kalskroona')).toBeNull();
});

it('keeps the name of the Gustaavs-Bunker on screen after following the link from Upsalaa on mobile', async () => {
    media.matches = true;
    Object.defineProperty(root, 'clientWidth', { value: 366 });
    map.invalidateSize();
    const data = structuredClone(catalog);
    const bunker = data.find(place => place.name === 'Gustaavs-Bunker');
    // Richtige Breite und Ausweichpositionen des Z12-Katalogs auf dem schmalen Bildschirm.
    Object.assign(bunker.layouts[12], {
        width: 213, height: 32, diameter: 46, size: 25,
        fogAnchors: [[243, 16], [-30, 16], [106, 62], [106, -30]],
    });
    catalog = data;
    map.setView([59.859722, 17.641111], 9);
    mount();
    pin('Upsalaa').click();
    find('[data-place-zoom]').click();
    await paint();
    const point = map.latLngToContainerPoint([bunker.lat, bunker.lon]);
    expect(point.x).toBeGreaterThanOrEqual(112);
    expect(names()).toContain(bunker.name);
    expect(pin('Upsalaa')).toBeTruthy();
});

it('keeps the two settlements on the southern island distinct when toggling labels', async () => {
    map.setView([55.8036, 15.96], 11);
    mount();
    pin('Dorf an der Landzunge').click();
    expect(pin('Befestigte Hauptsiedlung')).toBeNull();
    find('[data-place-zoom]').click();
    await paint();
    expect(names()).toEqual(expect.arrayContaining(['Dorf an der Landzunge', 'Befestigte Hauptsiedlung']));
    labels.click();
    await paint();
    expect(names()).toEqual([]);
    pin('Befestigte Hauptsiedlung').click();
    expect(card.textContent).toContain('Im Inneren der Südinsel');
});

it('keeps Suizza shelters separate from cities and Techno communities and restores focus on zooming out', async () => {
    map.setView([47.37, 8.54], 12);
    mount();
    filter('tech');
    cities.click();
    await paint();
    expect(pin('Züri')).toBeNull();
    expect(names()).toEqual(['Bunker de Broglies']);
    pin('Bunker de Broglies').click();
    expect(card.textContent).toContain('Ehemaliger Bunker');
    expect(card.querySelector('a').href).toContain('Broglianer-Tempel');
    map.setZoom(11);
    expect(pin('Bunker de Broglies')).toBeNull();
    expect(document.activeElement).toBe(root);

    map.setView([46.1876, 6.013], 12);
    await paint();
    expect(names()).toEqual(['Schutzraum Russin']);
    filter('tech');
    filter('bunker');
    await paint();
    expect(pins()).toHaveLength(0);
    expect(names()).toEqual([]);
    cities.click();
    await paint();
    expect(names()).toEqual(['Geneeva']);
    expect(pin('Russin')).toBeNull();
});

it('keeps the underground bunker clickable at the same coordinates as Tysburk', async () => {
    map.setView([51.433438, 6.766144], 12);
    mount();
    await paint();
    const town = pin('Tysburk');
    const bunker = pin('Bunker Tysburk');
    const position = button => L.DomUtil.getPosition(button.closest('.leaflet-marker-icon'));
    expect(position(bunker).subtract(position(town))).toEqual(L.point(72, 35));
    expect(bunker.querySelector('.place-leader')).toBeTruthy();
    expect(names()).toContain('Tysburk');
    expect(names()).toContain('Bunker Tysburk');
    town.click();
    expect(card.textContent).toContain('Am Rand von Ruupod');
    bunker.click();
    expect(card.textContent).toContain('Im alten U-Bahn-Netz');
    filter('bunker');
    expect(pin('Bunker Tysburk')).toBeNull();
    expect(pin('Tysburk')).toBeTruthy();
});

it('keeps Moong and Milans Bunker independently selectable and shares the label switch', async () => {
    map.setView([50.453333, 3.949167], 10);
    mount();
    pin('Moong').click();
    expect(card.textContent).toContain('Dorf');
    expect(pin('Milans Bunker')).toBeNull();
    const zoom = find('[data-place-zoom]');
    expect(zoom.textContent).toContain('Milans Bunker');
    zoom.click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(names()).toEqual(expect.arrayContaining(['Moong', 'Milans Bunker']));
    labels.click();
    await paint();
    expect(names()).toHaveLength(0);
    pin('Milans Bunker').click();
    expect(card.textContent).toContain('Lage angenähert');
    cities.click();
    expect(pin('Moong')).toBeNull();
    expect(pin('Milans Bunker')).toBeTruthy();
    filter('bunker');
    expect(card.hidden).toBe(true);
    expect(pin('Milans Bunker')).toBeNull();
});

it('distinguishes the ruins of Le Havre from the abandoned bunker', async () => {
    map.setView([49.493889, 0.107778], 8);
    mount();
    pin('Le Havre').click();
    expect(card.textContent).toContain('Ruinen an der Mündung');
    expect(pin('Bunker Le Havre')).toBeNull();
    find('[data-place-zoom]').click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(names()).toEqual(expect.arrayContaining(['Le Havre', 'Bunker Le Havre']));
    pin('Bunker Le Havre').click();
    expect(card.textContent).toContain('Verlassener Bunker');
    filter('bunker');
    expect(pin('Bunker Le Havre')).toBeNull();
    expect(pin('Le Havre')).toBeTruthy();
});

it('shows St. Genis Laval once when either bunker or community is enabled', async () => {
    map.setView([45.758889, 4.841389], 7);
    mount();
    pin('Liion').click();
    find('[data-place-zoom]').click();
    await paint();
    expect(names().filter(name => name === 'St. Genis Laval')).toHaveLength(1);
    expect(pin('St. Genis Laval').querySelector('.place-tech')).toBeTruthy();
    cities.click();
    filter('bunker');
    pin('St. Genis Laval').click();
    expect(card.textContent).toContain('Unter dem Observatorium');
    filter('tech');
    expect(card.hidden).toBe(true);
    expect(pin('St. Genis Laval')).toBeNull();
    filter('bunker');
    expect(pin('St. Genis Laval')).toBeTruthy();
    expect(pin('Liion')).toBeNull();
});

it('keeps the MX 15 book marker but only one Bryssels caption from Z7', async () => {
    const book = journeys.books.find(entry => entry.number === 15);
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    mount();
    const state = { books: [book], legs: [], figure: 'both', transport: true, fog: true };
    map.setView(book.point, 6, { animate: false });
    draw(state);
    await paint();
    expect(captions()).toContain('Bryssels');
    map.setZoom(7);
    draw(state);
    await paint();
    expect(names()).toContain('Bryssels');
    expect(captions()).not.toContain('Bryssels');
    expect(find('[data-novel="15"]')).toBeTruthy();
});

it('keeps Beelinn in the novel but only shows Berlin on the 2557 map', async () => {
    const book = journeys.books.find(entry => entry.number === 11);
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    mount();
    const state = { books: [book], legs: [], figure: 'both', transport: true, fog: false };
    map.setView(book.point, 6, { animate: false });
    draw(state);
    await paint();
    expect(captions()).toContain('Beelinn');
    map.setZoom(7);
    draw(state);
    await paint();
    expect(names()).toContain('Berlin');
    expect(captions()).not.toContain('Beelinn');
    expect(find('[data-novel="11"]')).toBeTruthy();
});

it('keeps the harbour and the two entrances to Subplymouth independently selectable', async () => {
    map.setView([50.3719, -4.136], 7);
    mount();
    pin('Plymeth').click();
    expect(pin('Subplymouth I')).toBeNull();
    find('[data-place-zoom]').click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(names()).toEqual(expect.arrayContaining(['Plymeth', 'Subplymouth I', 'Subplymouth II']));
    expect(pin('Subplymouth I').querySelector('.place-leader')).toBeTruthy();
    pin('Subplymouth I').click();
    expect(card.textContent).toContain('Am alten Nordbahnhof');
    pin('Subplymouth II').click();
    expect(card.textContent).toContain('Unter der Chemiefabrik');
    filter('bunker');
    expect(pin('Plymeth')).toBeTruthy();
    expect(pin('Subplymouth I')).toBeNull();
    expect(pin('Subplymouth II')).toBeNull();
    expect(card.hidden).toBe(true);
});

it('shows the village on Guunsay as a settlement and keeps the rock off Sainpeert clear', async () => {
    map.setView([49.475, -2.54], 9);
    mount();
    filter('tech');
    expect(pin('Dorf der Technos')).toBeNull();
    map.setZoom(10);
    expect(pin('Dorf der Technos').querySelector('.place-settlement')).toBeTruthy();
    expect(pin('Sainpeert').querySelector('.place-leader')).toBeNull();
    map.setZoom(11);
    expect(pin('Sainpeert').querySelector('.place-leader')).toBeTruthy();
    map.setZoom(12);
    expect(pin('Sainpeert').querySelector('.place-leader')).toBeNull();
    cities.click();
    expect(pin('Dorf der Technos')).toBeNull();
});

it('filters Hydritenorte independently of surface cities and keeps the master switch available', async () => {
    map.setView([38.85, -74.45], 8);
    const layer = mount();
    const group = find('[data-hydritenorte]');
    expect(group.hidden).toBe(false);
    expect(group.querySelector('details').open).toBe(true);
    expect(layer.replaces('Drytor (Stadt)')).toBe(true);
    expect(layer.replaces("En'jak")).toBe(true);
    cities.click();
    await paint();
    expect(pin('Nuu’ork')).toBeNull();
    expect(names()).toContain('Hykton');
    filter('abandoned');
    expect(pin('Drytor')).toBeNull();
    pin('Hykton').click();
    expect(find('[data-place-field="category"]').textContent).toBe('Hydritenstadt');
    filter('hydritenorte');
    expect(card.hidden).toBe(true);
    expect(pin('Hykton')).toBeNull();
    expect(group.hidden).toBe(false);
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.places')))
        .toMatchObject({ hydritenorte: false, hydrit: true, abandoned: false, station: true });
    filter('hydritenorte');
    expect(pin('Hykton')).toBeTruthy();
    expect(pin('Drytor')).toBeNull();
    filter('hydrit');
    filter('abandoned');
    expect(pin('Hykton')).toBeNull();
    expect(pin('Drytor')).toBeTruthy();
    map.setView([51.435, 1.442], 9);
    expect(pin('En’jak')).toBeTruthy();
    filter('station');
    expect(pin('En’jak')).toBeNull();
    map.setView([41.9, 12.5], 10);
    expect(group.hidden).toBe(false);
    filter('station');
    expect(pin('Corallblu')).toBeTruthy();
    map.setView([47.37, 8.54], 10);
    expect(group.hidden).toBe(true);
});

it('scrolls the opened Hydritenorte group into the mobile panel without scrolling the page', async () => {
    media.matches = true;
    map.setView([51.435, 1.442], 9);
    mount();
    const panel = find('[data-map-controls]');
    const group = find('[data-hydritenorte] details');
    expect(group.open).toBe(false);
    vi.spyOn(panel, 'getBoundingClientRect').mockReturnValue({ bottom: 400 });
    vi.spyOn(group, 'getBoundingClientRect').mockReturnValue({ bottom: 454 });
    group.open = true;
    group.dispatchEvent(new Event('toggle'));
    expect(panel.scrollTop).toBe(54);
    expect(window.scrollY).toBe(0);
});

it.each([
    ['Landán', 17], ['Plymeth', 21], ['Subplymouth I', 22], ['Nuu’ork', 25], ['Nuu’ork', 26], ['Thul’reygavee', 28],
    ['Hykton', 32], ['Drytor', 33], ['Sub’Sisco', 58], ['Sub’Sisco', 59], ['Amerdaam', 96], ['Vernon', 98],
])('labels %s once across the four cycles', async (name, number) => {
    const city = places.find(place => place.name === name);
    const select = vi.fn();
    const draw = createJourneyLayer(map, '', select, vi.fn(), controller.signal);
    map.setView([city.lat, city.lon], city.minZoom);
    mount();
    draw({ books: journeys.books, legs: journeys.legs, figure: 'both', transport: true, fog: false, selected: number });
    await paint();
    expect(names().filter(text => text === name)).toHaveLength(1);
    expect(captions()).not.toContain(name);
    find('[data-novel="' + number + '"]').click();
    expect(select).toHaveBeenCalledWith(journeys.books.find(book => book.number === number));
    labels.click();
    await paint();
    expect(captions()).not.toContain(name);
    expect(names()).not.toContain(name);
    expect(pin(name)).toBeTruthy();
});

it('keeps the reservoir, diner and town individually selectable under the shared switches', async () => {
    map.setView([40.0185, -78.618], 11);
    mount();
    await paint();
    expect(pin('Haasrobb Inn')).toBeNull();
    expect(pin('Morrow-See').querySelector('.place-reservoir')).toBeTruthy();
    pin('Oorvisto').click();
    expect(find('[data-place-zoom]').hasAttribute('aria-haspopup')).toBe(false);
    find('[data-place-zoom]').click();
    await paint();
    expect(map.getZoom()).toBe(12);
    for (const name of ['Morrow-See', 'Oorvisto', 'Haasrobb Inn']) {
        expect(names()).toContain(name);
        pin(name).click();
        expect(card.querySelector('[data-place-field="name"]').textContent).toBe(name);
        find('[data-place-close]').click();
    }
    labels.click();
    await paint();
    expect(names()).toHaveLength(0);
    expect(pin('Haasrobb Inn')).toBeTruthy();
    cities.click();
    await paint();
    expect(pins()).toHaveLength(0);
});

// Der Server liefert den Plan erst auf Anfrage. Alle übrigen Adressen antworten wie im beforeEach.
function servePlans(plans) {
    root.dataset.regionPlans = JSON.stringify(Object.keys(plans));
    root.dataset.regionPlanUrl = '/plan/__atlas__?review=token';
    http.get.mockImplementation(url => {
        const atlas = url.match(/^\/plan\/([a-z-]+)\?review=token$/)?.[1];
        return atlas ? plans[atlas]() : Promise.resolve(jsonResponse);
    });
}

const planRequests = () => http.get.mock.calls.filter(([url]) => url.startsWith('/plan/')).map(([url]) => url);

function cityPlanHtml(name = 'Waashton', admin = true) {
    const template = document.createElement('template');
    template.innerHTML = cityPlanTemplate.replace(/{{.*?}}/g, '');
    const dialog = template.content.querySelector('[data-city-plan]');
    const atlas = places.find(p => p.name === name).planAtlas ?? 'waashton';
    dialog.dataset.atlas = atlas;
    const catalogue = { maryland, waashton, floydaa, virginia, tennessee, 'north-carolina': northCarolina, 'south-carolina': southCarolina, georgia, texx, arkansas, 'new-mexico': newMexico, oklahoma, arizona, nevada, calfoonien, oregon, washington, 'britisch-kolumbien': britischKolumbien, yukon, alaska, tschukotka, 'nordwest-territorien': nordwestTerritorien, magadan, tjumen, komi, perm, poolen, swerdlowsk }[atlas];
    if (['magadan', 'tjumen', 'komi', 'perm', 'swerdlowsk'].includes(atlas)) dialog.querySelector('[data-plan-landmarks]').remove();
    else dialog.querySelectorAll('[data-plan-stamp], .magadan-house').forEach(node => node.remove());
    if (atlas === 'arkansas') dialog.querySelector('[data-plan-lines]').insertAdjacentHTML('beforebegin', arkansasPlans);
    if (atlas === 'texx') dialog.querySelector('[data-plan-lines]').insertAdjacentHTML('beforebegin', texxPlans);
    if (atlas === 'georgia') dialog.querySelector('[data-plan-lines]').insertAdjacentHTML('beforebegin', georgiaPlans);
    const sections = Object.fromEntries(Object.entries(catalogue.sections).map(([id, section]) =>
        [id, { ...catalogue.views?.[section.view], ...section }]));
    dialog.dataset.cityPlan = JSON.stringify({ ...catalogue, sections });
    if (atlas === 'calfoonien') {
        dialog.querySelector('.city-plan-map').insertAdjacentHTML('beforeend', `
            <button data-plan-for="san-jose" data-section="san-jose-plan" hidden>Detailplan öffnen</button>
            <section data-plan-for="san-jose-plan" hidden><button data-section="san-jose">Plan schließen</button></section>
        `);
    }
    const profiles = Object.entries(catalogue.sections).filter(([, section]) => section.profile);
    if (profiles.length) {
        const profile = document.createElement('section');
        profile.dataset.planProfile = '';
        if (atlas === 'virginia') profile.innerHTML = '<img data-plan-surface="armystan" alt="">';
        if (atlas === 'oklahoma') {
            profile.innerHTML = '<img data-plan-surface="hoehlen" alt=""><section data-plan-chapters></section>';
            for (const [id, chapter] of Object.entries(oklahoma.chapters)) {
                const button = document.createElement('button');
                button.dataset.section = id;
                button.textContent = chapter.name;
                profile.querySelector('section').append(button);
            }
        }
        for (const [id, section] of profiles) {
            const sheet = section.drawing || section.diagram ? document.createElement('section') : profile;
            if (section.drawing || section.diagram) {
                sheet.dataset.planDiagram = id;
                for (const row of section.diagram?.rows ?? []) {
                    for (const item of [row, ...row.cells]) {
                        if (!item.section) continue;
                        const button = document.createElement('button');
                        button.dataset.section = item.section;
                        button.textContent = item.title ?? item.name;
                        sheet.append(button);
                    }
                }
                if (section.drawing?.hint) sheet.innerHTML = '<button data-plan-reset></button><p data-plan-caption></p>';
                profile.append(sheet);
            }
            for (const point of section.points) {
                const button = document.createElement('button');
                button.dataset.site = point.site;
                sheet.append(button);
            }
        }
        dialog.querySelector('.city-plan-scroll').prepend(profile);
    }
    dialog.dataset.imageUrl = '/karte/ittalya/' + atlas + '/__section__?review=token';
    dialog.dataset.worldImageUrl = '/karte/welt/' + atlas + '/__section__';
    if (!admin) {
        dialog.querySelector('[data-plan-fog]').remove();
        delete dialog.dataset.worldImageUrl;
    }
    return { atlas, html: dialog.outerHTML };
}

async function openCityPlan(name = 'Waashton', admin = true, fog = true) {
    const { atlas, html } = cityPlanHtml(name, admin);
    servePlans({ [atlas]: () => Promise.resolve({ data: html }) });
    if (admin) document.body.insertAdjacentHTML('beforeend', '<input type="checkbox" data-maddraxiversum-fog checked>');
    const place = places.find(p => p.name === name && p.cityPlan);
    map.setView([place.lat, place.lon], place.minZoom);
    const layer = mount();
    if (!fog) {
        find('[data-maddraxiversum-fog]').checked = false;
        layer.setFog(false);
    }
    find('[data-maddraxiversum-fog]')?.addEventListener('change', event => layer.setFog(event.target.checked));
    pin(name).click();
    find('[data-place-zoom]').click();
    await settle();
    const dialog = find('[data-city-plan]');
    expect(dialog.showModal).toHaveBeenCalledOnce();
    return dialog;
}

function deferred() {
    const result = {};
    result.promise = new Promise((resolve, reject) => Object.assign(result, { resolve, reject }));
    return result;
}

async function expandNotes() {
    const notes = find('.place-notes');
    notes.open = true;
    await settle();
    return notes;
}

it.each(places.filter(place => place.mapTopic))('shows $name on the map through Z12 with its own sources', async place => {
    servePlans({ [place.planAtlas]: async () => ({ data: cityPlanHtml(place.name, false).html }) });
    const layer = mount();
    layer.show(place.name);
    const notes = await expandNotes();
    expect(notes.querySelector('select').value).toBe(place.mapTopic);
    expect(notes.querySelector('a').href).toMatch(/^https:\/\//);
    expect(find('dialog[open]')).toBeNull();
    const zoom = find('[data-place-focus]');
    if (place.minZoom < 12) {
        expect(zoom.hidden).toBe(false);
        zoom.click();
    }
    expect(map.getZoom()).toBe(12);
    expect(zoom.hidden).toBe(true);
    expect(pin(place.name).getAttribute('aria-expanded')).toBe('true');
    expect(find('dialog[open]')).toBeNull();
    expect(find('[data-place-zoom]').hidden).toBe(!place.cityPlan);
});

it('keeps the supplementary local history in the former Virginia map excerpts', async () => {
    servePlans({ virginia: async () => ({ data: cityPlanHtml('Langley', false).html }) });
    mount().show('Langley');
    const notes = await expandNotes();
    expect(notes.textContent).toContain('Der ehemalige Sitz der CIA');
    expect(notes.textContent).toContain('Die Bahn verlief unterirdisch.');
    filter('history');
    expect(find('.place-notes')).toBeNull();
});

it('keeps Konrburg at its actual point and connects its distant fog label to the marker', async () => {
    const city = catalog.find(place => place.name === 'Konrburg');
    city.layouts[9] = { ...city.layouts[9], fogAnchors: [city.labelAnchors[9][1]] };
    mount();
    map.setView([city.lat, city.lon], 9);
    await paint();
    const caption = [...document.querySelectorAll('.maddraxiversum-label--place')].find(label => label.textContent === city.name);
    expect(caption.querySelector('.place-leader').style.width).toBe('183px');
    expect(pin(city.name).querySelector('.place-leader')).toBeNull();
    map.setZoom(12);
    await paint();
    expect(names()).toContain(city.name);
    expect(find('.maddraxiversum-label--place .place-leader')).toBeNull();
});

it('centres the estimated bridge area on the Weixel crossing even when its marker is displaced', async () => {
    const bridge = catalog.find(place => place.name === 'Weixelbrücke');
    mount();
    map.setView([bridge.lat, bridge.lon], 11);
    await paint();
    const circle = pin(bridge.name).querySelector('.place-estimate');
    expect(circle.style.translate).toBe('-86px -24px');
    expect(parseFloat(circle.style.width)).toBeCloseTo(85.5, 0);
    map.setZoom(12);
    await paint();
    expect(pin(bridge.name).querySelector('.place-estimate')).toBeNull();
});

it('shares a single 80 km estimate between the pass and the outpost only at Z6 to Z8', async () => {
    servePlans({ swerdlowsk: async () => ({ data: cityPlanHtml('Tura-Pass', false).html }) });
    const layer = mount();
    for (const zoom of [6, 7, 8, 9]) {
        map.setView([58.8, 59.3], zoom);
        await paint();
        const circles = pin('Tura-Pass').querySelectorAll('.place-estimate');
        if (zoom >= 8) expect(pin('Außenposten').querySelector('.place-estimate')).toBeNull();
        expect(circles).toHaveLength(zoom <= 8 ? 1 : 0);
        if (zoom <= 8) {
            const metresPerPixel = 2 * Math.PI * 6371000 * Math.cos(58.8 * Math.PI / 180) / (256 << zoom);
            expect(parseFloat(circles[0].style.width)).toBeCloseTo(160000 / metresPerPixel, 1);
        }
    }
    expect(pin('Außenposten').querySelector('.place-leader')).not.toBeNull();
    expect(pin('Tura-Pass').querySelector('.place-leader')).toBeNull();
    layer.show('Außenposten');
    const notes = await expandNotes();
    expect(notes.querySelector('select').value).toBe('post12');
    expect(find('[data-city-plan]')).toBeNull();
});

it('keeps the two Perm bunkers selectable below the surface and scales the estimated area with zoom', async () => {
    servePlans({ perm: async () => ({ data: cityPlanHtml('Perm', false).html }) });
    const layer = mount();
    map.setView([58.16, 56], 10);
    await paint();
    expect(pin('Perm I').querySelector('.place-leader').style.width).toBe('68px');
    expect(pin('Perm').querySelector('.place-leader')).toBeNull();
    const estimate = () => pin('Perm II').querySelector('.place-estimate');
    expect(parseFloat(estimate().style.width)).toBeCloseTo(374, -1);
    filter('bunker');
    expect(pin('Perm I')).toBeNull();
    expect(pin('Perm II')).toBeNull();
    expect(pin('Perm')).not.toBeNull();
    layer.show('Perm II');
    map.setView([58.3, 55.7], 11);
    await paint();
    expect(parseFloat(estimate().style.width)).toBeCloseTo(747, -1);
    expect(pin('Militärlager').querySelector('.place-leader').style.width).toBe('72px');
    const notes = await expandNotes();
    expect(notes.querySelector('select').value).toBe('bunker12');
    expect(notes.textContent).toContain('44,7 km');
    find('[data-place-focus]').click();
    expect(map.getZoom()).toBe(12);
    expect(estimate()).toBeNull();
    expect(find('[data-city-plan]')).toBeNull();
});

it('keeps the Ural sources on the world map while zooming into Manaraga', async () => {
    servePlans({ komi: async () => ({ data: cityPlanHtml('Manaraga', false).html }) });
    const layer = mount();
    layer.show('Manaraga');
    expect(planRequests()).toEqual([]);
    expect(find('[data-place-zoom]').hidden).toBe(true);
    const center = map.getCenter();
    const notes = await expandNotes();
    const select = notes.querySelector('select');
    const source = () => notes.querySelector('a');
    expect(source().textContent).toBe('Geografie · Manaraga');
    expect(source().href).toBe('https://en.wikipedia.org/wiki/Manaraga');
    select.value = 'm1';
    select.dispatchEvent(new Event('change'));
    expect(source().textContent).toBe('Im Maddraxikon lesen');
    expect(source().href).toBe('https://de.maddraxikon.com/index.php?title=Ural');
    expect(map.getCenter()).toEqual(center);
    expect(map.getZoom()).toBe(8);
    find('[data-place-focus]').click();
    expect(map.getZoom()).toBe(12);
    expect(notes.open).toBe(true);
    expect(document.activeElement).toBe(find('#place-title'));
    expect(find('[data-city-plan]')).toBeNull();
    layer.show('Manpupuner');
    expect((await expandNotes()).querySelector('a').textContent).toBe('Geografie · Manpupuner');
    expect(planRequests()).toHaveLength(1);
    controller.abort();
    expect(find('.place-notes')).toBeNull();
});

it('does not replace a new place with a late answer from the previous region', async () => {
    const slow = deferred();
    servePlans({
        magadan: () => slow.promise,
        tjumen: async () => ({ data: cityPlanHtml('Tjumen', false).html }),
    });
    const layer = mount();
    layer.show('Fünffingerfelsen');
    const previous = await expandNotes();
    expect(previous.getAttribute('aria-busy')).toBe('true');
    layer.show('Tjumen');
    const current = await expandNotes();
    slow.resolve({ data: cityPlanHtml('Fünffingerfelsen', false).html });
    await settle();
    expect(previous.isConnected).toBe(false);
    expect(current.querySelector('select').value).toBe('s12');
    expect(find('dialog[open]')).toBeNull();
});

it('retries failed reading material without taking the map away', async () => {
    const serve = vi.fn().mockRejectedValueOnce(new Error('HTTP 503'))
        .mockResolvedValue({ data: cityPlanHtml('Magadan', false).html });
    servePlans({ magadan: serve });
    const layer = mount();
    layer.show('Magadan');
    const notes = await expandNotes();
    expect(notes.textContent).toContain('Laden fehlgeschlagen');
    notes.open = false;
    await expandNotes();
    expect(notes.querySelector('select').value).toBe('z12');
    expect(serve).toHaveBeenCalledTimes(2);
    expect(find('dialog[open]')).toBeNull();
});

it('keeps the fortress and its floors separate from geographic navigation', async () => {
    const dialog = await openCityPlan('Namenlose Stadt', false);
    const plan = selector => dialog.querySelector(selector);
    expect(plan('[data-section="z4"]')).toBeNull();
    expect(plan('.magadan-house').hidden).toBe(false);
    plan('.magadan-house [data-section="p9"]').click();
    expect(plan('[data-plan-title]').textContent).toBe('Im dritten Stock');
    plan('[data-plan-next]').click();
    expect(plan('.magadan-house [data-section="p10"]').getAttribute('aria-pressed')).toBe('true');
    expect(plan('[data-plan-next]').hidden).toBe(true);
});

it('leaves only drawings and their valid links inside the Nydda plan', async () => {
    const dialog = await openCityPlan('Nydda', false);
    expect(dialog.querySelector('[data-section="z12"]')).toBeNull();
    expect(dialog.querySelector('[data-section="north"]')).toBeNull();
    dialog.querySelector('[data-plan-points] [data-section="citadel"]').click();
    dialog.querySelector('[data-plan-next]').click();
    dialog.querySelector('[data-plan-points] [data-section="cell"]').click();
    expect(dialog.querySelector('[data-plan-title]').textContent).toBe('Der Kerker');
    expect(dialog.querySelector('[data-plan-next]').hidden).toBe(true);
});

describe('region plans on demand', () => {
    const arizonaPlaces = places.filter(place => place.planAtlas === 'arizona' && place.cityPlan);
    const button = () => find('[data-place-zoom]');
    const alert = () => find('[data-place-plan-error]');
    let response, html;

    beforeEach(() => {
        ({ html } = cityPlanHtml('Dam'));
        response = deferred();
        document.body.insertAdjacentHTML('beforeend', '<input type="checkbox" data-maddraxiversum-fog checked>');
        servePlans({ arizona: () => response.promise });
        const { lat, lon, minZoom } = places.find(place => place.name === 'Dam');
        map.setView([lat, lon], minZoom);
    });

    it('loads a plan with its place card and opens it without another request', async () => {
        mount();
        expect(planRequests()).toEqual([]);
        pin('Dam').click();
        expect(planRequests()).toEqual(['/plan/arizona?review=token']);
        response.resolve({ data: html });
        await settle();
        expect(find('[data-city-plan]').open).toBe(false);
        button().click();
        await settle();
        expect(find('[data-city-plan]').open).toBe(true);
        expect(planRequests()).toHaveLength(1);
    });

    it('tells the member while the plan is loading', async () => {
        mount();
        pin('Dam').click();
        const label = button().textContent;
        expect(button().hasAttribute('aria-busy')).toBe(false);
        button().click();
        expect(button().getAttribute('aria-busy')).toBe('true');
        expect(button().textContent).toBe('Plan wird geladen …');
        button().click();
        response.resolve({ data: html });
        await settle();
        expect(find('[data-city-plan]').showModal).toHaveBeenCalledOnce();
        expect(button().hasAttribute('aria-busy')).toBe(false);
        expect(button().textContent).toBe(label);
    });

    it.each([
        ['another place is chosen', () => pin(arizonaPlaces.find(place => place.name !== 'Dam' && pin(place.name)).name).click()],
        ['the card is closed', () => find('[data-place-close]').click()],
        ['the card is closed and opened again', () => { find('[data-place-close]').click(); pin('Dam').click(); }],
    ])('does not open a plan after %s', async (_, leave) => {
        mount();
        pin('Dam').click();
        button().click();
        leave();
        response.resolve({ data: html });
        await settle();
        expect(find('[data-city-plan]').open).toBe(false);
        expect(button().hasAttribute('aria-busy')).toBe(false);
    });

    it('uses the current fog when the plan arrives', async () => {
        const layer = mount();
        pin('Dam').click();
        button().click();
        layer.setFog(false);
        response.resolve({ data: html });
        await settle();
        expect(find('[data-city-plan]').open).toBe(true);
        expect(find('[data-plan-fog]').checked).toBe(false);
        expect(find('[data-city-plan] .city-plan-map img').getAttribute('src')).toContain('/karte/welt/arizona/');
    });

    it('offers a retry after a failed plan', async () => {
        const answers = [() => Promise.reject(new Error('HTTP 500')), () => Promise.reject(new Error('HTTP 500')), () => Promise.resolve({ data: html })];
        servePlans({ arizona: () => answers.shift()() });
        mount();
        pin('Dam').click();
        const label = button().textContent;
        await settle();
        // Das stille Vorladen meldet nichts, solange niemand den Plan sehen will.
        expect(alert().textContent).toBe('');
        button().click();
        await settle();
        expect(alert().getAttribute('role')).toBe('alert');
        expect(alert().textContent).toBe('Der Plan konnte nicht geladen werden.');
        expect(button().textContent).toBe(label);
        button().click();
        expect(alert().textContent).toBe('');
        await settle();
        expect(planRequests()).toHaveLength(3);
        expect(find('[data-city-plan]').open).toBe(true);
    });

    it('clears the message with the card', async () => {
        servePlans({ arizona: () => Promise.reject(new Error('HTTP 500')) });
        mount();
        pin('Dam').click();
        button().click();
        await settle();
        expect(alert().textContent).not.toBe('');
        find('[data-place-close]').click();
        pin('Dam').click();
        expect(alert().textContent).toBe('');
    });

    it('reports a login page instead of a plan as a failure', async () => {
        response.resolve({ data: '<!DOCTYPE html><html><body>Anmelden</body></html>' });
        mount();
        pin('Dam').click();
        button().click();
        await settle();
        expect(alert().textContent).toBe('Der Plan konnte nicht geladen werden.');
    });

    it('offers no plan for regions the server did not list', () => {
        servePlans({ nevada: () => response.promise });
        mount();
        pin('Dam').click();
        expect(planRequests()).toEqual([]);
        expect(button().textContent).not.toContain('plan');
    });
});

it.each([
    ['Fort McPherson', 'nwtpc', 10, 'kryo', 'Kryo 3'],
    ['Dorf der Inuit', 'dorfplan', 5, 'qasgig', 'Das Qasgig'],
    ['Lager der Eisherrscher', 'zeltlager', 7, 'roehren', 'Röhren aus Knochen'],
])('opens the historical plan at %s and describes each landmark', async (name, plan, count, site, title) => {
    const dialog = await openCityPlan(name, false);
    const select = selector => dialog.querySelector(selector);
    if (name === 'Fort McPherson') select('[data-plan-next]').click();
    expect(select('img').getAttribute('src')).toBe('/karte/ittalya/nordwest-territorien/' + plan + '?review=token');
    expect(select('[data-plan-year]').textContent).toBe('2518');
    const list = select('[data-plan-landmarks]');
    expect(list.children).toHaveLength(count);
    for (const button of list.children) expect(button.getAttribute('aria-description')).toBeTruthy();
    list.querySelector('[data-site="' + site + '"]').click();
    expect(select('[data-plan-title]').textContent).toBe(title);
    expect(select('[data-section="yukon"]')).toBeNull();
});

it('returns from the western pass to a local map when the fog is restored', async () => {
    const dialog = await openCityPlan('Fort McPherson');
    const select = selector => dialog.querySelector(selector);
    expect(select('[data-section="pass"]')).toBeNull();
    select('[data-plan-fog]').click();
    select('[data-section="weiterflug"]').click();
    select('[data-section="pass"]').click();
    expect(select('img').getAttribute('src')).toBe('/karte/welt/nordwest-territorien/pass');
    select('[data-plan-fog]').click();
    expect(select('[data-section="pass"]')).toBeNull();
    expect(select('img').getAttribute('src')).toBe('/karte/ittalya/nordwest-territorien/lage?review=token');
});

it.each([
    ['Tscherskij', 'hafen', '2521', 'wiese', 'Die Ballonwiese'],
    ['Platz der metallenen Skelette', 'arena', '2518', 'flugzeug', 'Golkhans Plattform'],
])('opens the historical plan from %s and offers nine keyboard-accessible landmarks', async (name, plan, year, site, title) => {
    const dialog = await openCityPlan(name, false);
    dialog.querySelector('[data-plan-next]').click();
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/ittalya/tschukotka/' + plan + '?review=token');
    expect(dialog.querySelector('[data-plan-year]').textContent).toBe(year);
    const list = dialog.querySelector('[data-plan-landmarks]');
    expect(list.children).toHaveLength(9);
    const button = list.querySelector('[data-site="' + site + '"]');
    expect(button.getAttribute('aria-description')).toBeTruthy();
    button.click();
    expect(dialog.querySelector('[data-plan-title]').textContent).toBe(title);
    expect(dialog.querySelector('[data-section="festung"]')).toBeNull();
});

it('keeps the preview of the fortress outside the fogged Tschukotka atlas', async () => {
    const dialog = await openCityPlan('Tscherskij');
    const select = selector => dialog.querySelector(selector);
    expect(select('[data-section="furt"]')).toBeNull();
    select('[data-plan-fog]').click();
    select('[data-section="furt"]').click();
    select('[data-section="festung"]').click();
    expect(select('img').getAttribute('src')).toBe('/karte/welt/tschukotka/festung');
    expect(select('[data-plan-landmarks]').children).toHaveLength(10);
    expect(select('[data-plan-points]').querySelectorAll('[data-site]')).toHaveLength(7);
    select('[data-plan-landmarks] [data-site="arbeitszimmer"]').click();
    select('[data-plan-next]').click();
    expect(select('[data-plan-title]').textContent).toBe('Im dritten Stock');
    select('[data-plan-back]').click();
    expect(document.activeElement.dataset.site).toBe('zelle');
    select('[data-plan-fog]').click();
    expect(select('[data-section="furt"]')).toBeNull();
    expect(select('img').getAttribute('src')).toBe('/karte/ittalya/tschukotka/lage?review=token');
});

it('opens Berbow once, follows its harbour to the tavern cellar and keeps labels off', async () => {
    expect(places.filter(place => place.name === 'Berbow')).toHaveLength(1);
    const dialog = await openCityPlan('Berbow', false);
    const select = selector => dialog.querySelector(selector);
    const next = select('[data-plan-next]');
    const landmarks = select('[data-plan-landmarks]');
    const plan = view => expect(select('img').getAttribute('src')).toBe('/karte/ittalya/alaska/' + view + '?review=token');
    plan('berbow');
    expect(select('[data-plan-year]').textContent).toBe('2557');
    select('[data-plan-labels]').click();
    next.click();
    plan('hafen');
    expect(select('[data-plan-year]').textContent).toBe('2518');
    expect(landmarks.children).toHaveLength(8);
    const tavern = landmarks.querySelector('[data-site="schenke"]');
    expect(tavern.getAttribute('aria-description')).toContain('Stege');
    tavern.click();
    next.click();
    plan('schenke');
    expect(landmarks.children).toHaveLength(6);
    landmarks.querySelector('[data-site="geheimraum"]').click();
    expect(select('[data-plan-title]').textContent).toBe('Unter dem Keller');
    next.click();
    plan('hafen');
    expect(select('[data-plan-title]').textContent).toBe('Das Ende der Fahrt');
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
});

it.each([
    ['Fort Yukon', 'stadt', 'bresche', 'Aikos Manöver'],
    ['Missionsstation', 'kapelle', 'versteck', 'GRÜNs Versteck'],
])('opens the eight historical landmarks of %s without changing the map layer', async (name, plan, target, title) => {
    const dialog = await openCityPlan(name, false);
    dialog.querySelector('[data-plan-next]').click();
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/ittalya/alaska/' + plan + '?review=token');
    const list = dialog.querySelector('[data-plan-landmarks]');
    expect(list.children).toHaveLength(8);
    list.querySelector('[data-site="' + target + '"]').click();
    expect(dialog.querySelector('[data-plan-title]').textContent).toBe(title);
});

it('opens the historical Yukon sections from one Citysphere marker and preserves the label setting', async () => {
    const dialog = await openCityPlan('Citysphere 01', false);
    const select = selector => dialog.querySelector(selector);
    const next = select('[data-plan-next]');
    const landmarks = select('[data-plan-landmarks]');
    const plan = view => expect(select('img').getAttribute('src')).toBe('/karte/ittalya/yukon/' + view + '?review=token');
    plan('mayo');
    expect(select('[data-plan-year]').textContent).toBe('2557');
    select('[data-plan-labels]').click();
    next.click();
    plan('kuppel');
    expect(select('[data-plan-year]').textContent).toBe('2518');
    expect(landmarks.children).toHaveLength(8);
    const tower = landmarks.querySelector('[data-site="turm"]');
    expect(tower.getAttribute('aria-description')).toContain('Plaza');
    tower.click();
    next.click();
    plan('turm');
    expect(landmarks.children).toHaveLength(8);
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    landmarks.querySelector('[data-site="lastenkorb"]').click();
    next.click();
    plan('stadtpark');
    expect(landmarks.hidden).toBe(true);
    next.click();
    plan('lavasee');
    next.click();
    plan('mayo');
});

it('links the Vancouver street plan to the three historical interiors without losing the label setting', async () => {
    const dialog = await openCityPlan('Wenkuuwa', false);
    const select = selector => dialog.querySelector(selector);
    const sites = select('[data-plan-landmarks]');
    const step = (site, view, count) => {
        sites.querySelector('[data-site="' + site + '"]').click();
        select('[data-plan-next]').click();
        expect(select('img').getAttribute('src')).toBe('/karte/ittalya/britisch-kolumbien/' + view + '?review=token');
        expect(sites.children).toHaveLength(count);
    };
    expect(select('[data-plan-year]').textContent).toBe('2518');
    expect(sites.children).toHaveLength(4);
    expect(select('[data-plan-points] [data-site="ankunft"]').getAttribute('aria-description')).toContain('Südwesten');
    select('[data-plan-labels]').click();
    step('amturm', 'turm', 8);
    step('schleuse', 'bahn', 7);
    step('geroell', 'buch', 7);
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    expect(select('[data-site="flucht"] .plan-pin-number').textContent).toBe('7');
    sites.querySelector('[data-site="lesesaal"]').click();
    expect(select('[data-plan-title]').textContent).toBe('Ein Saal ohne Bücher');
});

it('shows the fortress only in the island flashback and returns to the cave', async () => {
    const dialog = await openCityPlan('Felseninsel', false);
    const select = selector => dialog.querySelector(selector);
    const next = select('[data-plan-next]');
    expect(select('[data-plan-year]').textContent).toBe('2557');
    next.click();
    expect(select('[data-plan-year]').textContent).toBe('2518');
    select('[data-plan-landmarks] [data-site="baum"]').click();
    expect(select('[data-plan-year]').textContent).toBe('um 2218');
    select('[data-plan-landmarks] [data-site="trug"]').click();
    expect(select('[data-plan-year]').textContent).toBe('2518');
    next.click();
    expect(select('img').getAttribute('src')).toContain('/britisch-kolumbien/trug');
    next.click();
    expect(select('[data-plan-title]').textContent).toBe('Eine Burg aus Gedanken');
    next.click();
    expect(select('[data-plan-title]').textContent).toBe('Was im Fels bleibt');
    expect(select('[data-plan-landmarks] [aria-pressed=true]').dataset.site).toBe('stasis');
    next.click();
    expect(select('[data-plan-year]').textContent).toBe('2557');
});

it('follows Washington landmarks through the guarded tunnel and keeps the slide separate', async () => {
    const dialog = await openCityPlan('Sjettle', false);
    const select = selector => dialog.querySelector(selector);
    const next = select('[data-plan-next]');
    const list = select('[data-plan-landmarks]');
    const url = section => expect(select('img').getAttribute('src')).toBe('/karte/ittalya/washington/' + section + '?review=token');
    url('sjettle');
    expect(list.hidden).toBe(true);
    next.click();
    url('stadtplan');
    expect(list.children).toHaveLength(7);
    expect(select('[data-plan-year]').textContent).toBe('2545');
    next.click();
    expect(select('[data-plan-title]').textContent).toBe('Die Talennsho');
    const temple = list.querySelector('[data-site="hool"]');
    temple.click();
    const pin = select('[data-plan-points] [data-site="hool"]');
    expect(pin.getAttribute('aria-description')).toBe(temple.getAttribute('aria-description'));
    expect(pin.getAttribute('aria-label')).toBe('3 Hool-Futs-Tempel');
    expect(pin.getAttribute('aria-pressed')).toBe('true');
    next.click();
    url('eiswand');
    expect(list.children).toHaveLength(6);
    expect(select('[data-plan-title]').textContent).toBe('Der bewachte Tunnel');
    expect(select('.plan-measure').getAttribute('x1')).toBe('265');
    expect(select('.plan-name-measure').textContent).toBe('50 m am Boden');
    next.click();
    url('nihwana');
    expect(select('[data-plan-title]').textContent).toBe('Aus Sjettle');
    expect(list.querySelector('[aria-pressed=true]').dataset.site).toBe('talweg');
    next.click();
    url('eiswand');
    expect(select('[data-plan-title]').textContent).toBe('Das Loch in der Wand');
    select('[data-plan-back]').click();
    expect(document.activeElement).toBe(select('[data-plan-points] [data-site="rutsche"]'));
    select('[data-plan-labels]').click();
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    expect(select('[data-site="rutsche"] .plan-pin-number').textContent).toBe('4');
    controller.abort();
    expect(dialog.open).toBe(false);
});

it('keeps Deer Meadow and the northern stop in the 1992 chapter with separate directions', async () => {
    const dialog = await openCityPlan('Nih’wana', false);
    const select = selector => dialog.querySelector(selector);
    const jump = id => select('[data-section="' + id + '"]').click();
    expect(select('img').getAttribute('src')).toContain('/washington/nihwana');
    jump('rueckblick');
    expect(select('[data-plan-year]').textContent).toBe('1992');
    expect(select('[data-site="inn"]').getAttribute('aria-description')).toContain('Highway 2');
    select('[data-site="deer"]').click();
    select('[data-plan-next]').click();
    expect(select('img').getAttribute('src')).toContain('/washington/ortsplan');
    expect(select('[data-plan-landmarks]').children).toHaveLength(8);
    select('[data-plan-landmarks] [data-site="sheriff"]').click();
    select('[data-plan-next]').click();
    expect(select('[data-plan-title]').textContent).toBe('Im Wald');
    expect(select('[data-plan-landmarks]').hidden).toBe(true);
    jump('zugang');
    jump('flusslage');
    expect(select('.plan-name-measure').textContent).toContain('200 km');
    expect(select('.plan-measure').getAttribute('y2')).toBe('654');
    jump('eisgrenze');
    expect(select('.plan-measure')).toBeNull();
    expect(select('.plan-annotation').textContent).toContain('50 m');
});

it('links the numbered harbour and Mol tunnel landmarks, including keyboard focus and the shared labels toggle', async () => {
    const dialog = await openCityPlan('Pootland', false);
    const select = selector => dialog.querySelector(selector);
    const list = select('[data-plan-landmarks]');
    const next = select('[data-plan-next]');
    expect(list.hidden).toBe(true);
    next.click();
    expect(select('img').getAttribute('src')).toBe('/karte/ittalya/oregon/hafenplan?review=token');
    expect(select('[data-plan-year]').textContent).toBe('2518');
    expect(select('[data-plan-scale]').hidden).toBe(true);
    expect(list.hidden).toBe(false);
    expect(list.children).toHaveLength(7);
    const villa = list.querySelector('[data-site="villa"]');
    const pin = select('[data-plan-points] [data-site="villa"]');
    expect(villa.getAttribute('aria-description')).toBe(pin.getAttribute('aria-description'));
    expect(pin.querySelector('.plan-pin-number').textContent).toBe('7');
    expect(pin.getAttribute('aria-label')).toBe('7 Maadis Villa');
    expect(pin.textContent).toBe(pin.getAttribute('aria-label'));
    villa.click();
    expect(pin.getAttribute('aria-pressed')).toBe('true');
    expect(select('[data-plan-title]').textContent).toBe('Maadis Villa');
    select('[data-plan-back]').click();
    expect(document.activeElement).toBe(villa);
    select('[data-plan-labels]').click();
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    pin.click();
    expect(villa.getAttribute('aria-pressed')).toBe('true');
    next.click();
    expect(select('img').getAttribute('src')).toContain('/oregon/mol-gaenge');
    expect(list.children).toHaveLength(4);
    expect(list.contains(villa)).toBe(false);
    select('[data-plan-points] [data-site="dampflok"]').click();
    expect(select('[data-plan-title]').textContent).toBe('Der Weiße Mol');
    expect(list.querySelector('[data-site="dampflok"]').getAttribute('aria-pressed')).toBe('true');
    next.click();
    expect(list.hidden).toBe(true);
    expect(list.children).toHaveLength(0);
    expect(select('[data-plan-scale]').hidden).toBe(false);
});

it('links the Strip before the explosion to the crater and keeps the water tunnel schematic', async () => {
    const dialog = await openCityPlan('Las Vegas', false);
    const select = selector => dialog.querySelector(selector);
    const jump = (nav, section) => select('[data-plan-' + nav + '] [data-section="' + section + '"]').click();
    expect(select('[data-plan-zoom]').textContent).toContain('Z12');
    jump('groups', 'spielhaeuser');
    expect(select('[data-plan-year]').textContent).toBe('2517');
    expect(select('[data-plan-scale]').hidden).toBe(true);
    select('[data-site="seesaws-pallas-vorher"]').click();
    select('[data-plan-next]').click();
    expect(select('[data-plan-year]').textContent).toBe('2527');
    expect(select('[data-plan-scale]').hidden).toBe(false);
    jump('groups', 'lake-mead');
    jump('sections', 'wasserstollen');
    expect(select('[data-plan-zoom]').textContent).toContain('Schema');
    expect(select('[data-site="schacht"]').getAttribute('aria-description')).toBe('Rechts im Plan');
    select('[data-site="schacht"]').click();
    select('[data-plan-next]').click();
    expect(select('.city-plan-map img').getAttribute('src')).toBe('/karte/ittalya/nevada/freemont?review=token');
});

it('opens and closes the San José inset without leaving its paid atlas', async () => {
    const dialog = await openCityPlan('San José', false);
    const open = dialog.querySelector('[data-plan-for="san-jose"]');
    const inset = dialog.querySelector('[data-plan-for="san-jose-plan"]');
    expect(open.hidden).toBe(false);
    expect(inset.hidden).toBe(true);
    open.click();
    expect(open.hidden).toBe(true);
    expect(inset.hidden).toBe(false);
    expect(dialog.querySelector('[data-plan-scale]').hidden).toBe(true);
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/ittalya/calfoonien/san-jose-plan?review=token');
    inset.querySelector('button').click();
    expect(inset.hidden).toBe(true);
    expect(dialog.querySelector('[data-plan-scale]').hidden).toBe(false);
    expect(document.activeElement.dataset.section).toBe('san-jose');
});

it('connects the Graancan map to the refuge and restores its scale on the way back', async () => {
    const dialog = await openCityPlan('Zuflucht der Kinder', false);
    const select = selector => dialog.querySelector(selector);
    expect(select('[data-plan-scale]').hidden).toBe(true);
    expect(select('[data-plan-zoom]').textContent).toContain('Schema');
    expect(select('[data-site="wasserfall"]').getAttribute('aria-description')).toBe('Oben in der Mitte im Plan');
    select('[data-site="wasserfall"]').click();
    expect(select('[data-plan-title]').textContent).toBe('Wasserfall');
    select('[data-plan-next]').click();
    expect(select('.city-plan-map img').getAttribute('src')).toBe('/karte/ittalya/arizona/wasserfall?review=token');
    select('[data-site="colorado"]').click();
    select('[data-plan-next]').click();
    expect(select('[data-plan-scale]').hidden).toBe(false);
    expect(select('[data-plan-scale]').textContent).toBe('3 km');
    expect(select('[data-plan-zoom]').textContent).toContain('Z12');
});

it('keeps the Lake Mead comparison tied to the fog and the interior at 2517', async () => {
    const dialog = await openCityPlan('Dam');
    const select = selector => dialog.querySelector(selector);
    select('[data-plan-sections] [data-section="fundort"]').click();
    expect(select('.plan-world').textContent).toContain('MX 46');
    expect(dialog.classList.contains('city-plan-fog')).toBe(true);
    select('[data-plan-fog]').click();
    expect(dialog.classList.contains('city-plan-fog')).toBe(false);
    expect(select('.city-plan-map img').getAttribute('src')).toBe('/karte/welt/arizona/fundort');
    select('[data-plan-sections] [data-section="innenplan"]').click();
    expect(select('[data-plan-year]').textContent).toBe('2517');
    select('[data-site="halle"]').click();
    expect(select('[data-plan-title]').textContent).toBe('Halle des Heilens');
    select('[data-plan-fog]').click();
    expect(dialog.classList.contains('city-plan-fog')).toBe(true);
    expect(select('[data-site="halle"]').getAttribute('aria-pressed')).toBe('true');
});

it('keeps the Oklahoma City station tied to its real position and separates the 2528 workshop', async () => {
    const dialog = await openCityPlan('Oklahoma City', false);
    const select = selector => dialog.querySelector(selector);
    select('[data-plan-groups] [data-section="uebersicht"]').click();
    select('[data-plan-sections] [data-section="stadt"]').click();
    const line = select('[data-plan-lines] line');
    expect(['x1', 'y1', 'x2', 'y2'].map(key => Number(line.getAttribute(key)))).toEqual([509, 439, 471, 388]);
    select('[data-site="bahnhof"]').click();
    select('[data-plan-next]').click();
    expect(select('.city-plan-map img').getAttribute('src')).toBe('/karte/ittalya/oklahoma/bahnhof?review=token');
    select('[data-plan-groups] [data-section="canton-lake"]').click();
    select('[data-plan-sections] [data-section="retrologen"]').click();
    expect(select('[data-plan-year]').textContent).toBe('2528');
    expect(select('[data-plan-points]').textContent).toContain('Werkstatt von Bob');
    expect(select('[data-plan-points]').textContent).toContain('Orginali Street');
});

it('opens the cave chapters at the spring lake, switching fog without losing the current chapter', async () => {
    const dialog = await openCityPlan('Tal der Nebel');
    const select = selector => dialog.querySelector(selector);
    select('[data-plan-groups] [data-section="hoehlen"]').click();
    select('[data-site="hoehlen-kleinere-hoehle"]').click();
    select('[data-plan-next]').click();
    const active = () => select('[data-plan-chapters] [aria-current="true"]').dataset.section;
    expect(active()).toBe('erinnerungen');
    expect(select('[data-plan-surface]').getAttribute('src')).toBe('/karte/ittalya/oklahoma/hoehlen?review=token');
    select('[data-plan-chapters] [data-section="heiliger-ort"]').click();
    select('[data-plan-fog]').click();
    expect(select('[data-plan-surface]').getAttribute('src')).toBe('/karte/welt/oklahoma/hoehlen');
    expect(active()).toBe('heiliger-ort');
    select('[data-plan-next]').click();
    expect(select('[data-plan-profile]').hidden).toBe(true);
    expect(select('.city-plan-map img').getAttribute('src')).toBe('/karte/welt/oklahoma/quellsee');
});

it('navigates from the single Eden entrance to the chambers and back to the surface', async () => {
    const dialog = await openCityPlan('Zugang zum Zweiten Eden', false);
    const select = selector => dialog.querySelector(selector);
    const current = () => select('[data-plan-diagram]:not([hidden])')?.dataset.planDiagram;
    expect(current()).toBe('tiefenplan');
    expect(select('.city-plan-map').hidden).toBe(true);
    expect(select('.city-plan-map img').hasAttribute('src')).toBe(false);
    select('[data-plan-diagram="tiefenplan"] button[data-section="deposito"]').click();
    expect(current()).toBe('deposito');
    expect(document.activeElement.dataset.section).toBe('deposito');
    for (const id of ['tiefe', 'vergessen', 'tiefengrund']) {
        select('[data-plan-next]').click();
        expect(current()).toBe(id);
    }
    select('[data-plan-next]').click();
    expect(current()).toBeUndefined();
    expect(select('[data-plan-profile]').hidden).toBe(true);
    expect(select('.city-plan-map').hidden).toBe(false);
    expect(select('.city-plan-map img').getAttribute('src')).toContain('/ittalya/new-mexico/eingang');
    expect(select('[data-plan-points]').textContent).not.toContain('Déposito');
});

it('shows the local details in Los Ranchos with the common map labels', async () => {
    const dialog = await openCityPlan('Los Ranchos');
    expect(dialog.querySelector('.city-plan-label small').textContent).toBe('Panzerflak am Scheitel');
    dialog.querySelector('[data-site="hafenplan-hafen-und-jail"]').click();
    expect(dialog.querySelector('[data-plan-title]').textContent).toContain('Hafen und Jail');
    dialog.querySelector('[data-plan-labels]').click();
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    dialog.querySelector('[data-plan-fog]').click();
    expect(dialog.querySelector('.city-plan-map img').getAttribute('src')).toBe('/karte/welt/new-mexico/hafenplan');
});

it('links the Arkansas rail crossing, the train and the elevation profile without drawing the paid ride', async () => {
    const dialog = await openCityPlan('Steinviadukt');
    const select = selector => dialog.querySelector(selector);
    const next = () => select('[data-plan-next]').click();
    const terrain = select('.city-plan-map img');
    expect(terrain.getAttribute('src')).toContain('/ittalya/arkansas/viadukt');
    expect(select('.plan-name-track').style.rotate).toBe('24deg');
    expect(select('[data-plan-art="viadukt"]').style.display).toBe('');
    next();
    expect(select('[data-plan-art="viadukt"]').style.display).toBe('none');
    expect(select('[data-plan-points]').querySelectorAll('button')).toHaveLength(3);
    select('[data-site="mitte"]').click();
    expect(select('[data-plan-description]').textContent).toContain('Kupplung');
    next();
    expect(select('[data-plan-title]').textContent).toBe('Die Kupplung');
    next();
    expect(select('[data-plan-profile]').hidden).toBe(false);
    expect(select('.city-plan-map').hidden).toBe(true);
    select('[data-section="interstate"]').click();
    expect(select('[data-plan-profile]').hidden).toBe(true);
    expect(select('[data-plan-art="interstate"]')).toBeNull();
    expect(dialog.dataset.cityPlan).not.toContain('Rhiffalos');
    select('[data-section="osten"]').click();
    select('[data-section="westufer"]').click();
    expect(select('[data-site="westufer"]').getAttribute('aria-description')).toContain('westlich des Miispii');
    expect(select('[data-site="memvess"]')).toBeNull();
    select('[data-plan-fog]').click();
    expect(terrain.getAttribute('src')).toBe('/karte/welt/arkansas/westufer');
});

it('opens the Texx city sites, cutaways and historical plans without mixing their time periods', async () => {
    const dialog = await openCityPlan('Saan’tono');
    const select = selector => dialog.querySelector(selector);
    const goto = id => select('[data-section="' + id + '"]').click();
    const terrain = select('.city-plan-map img');
    expect(terrain.getAttribute('src')).toContain('/ittalya/texx/saan-tono');
    expect(select('[data-plan-points]').querySelectorAll('button')).toHaveLength(6);
    select('[data-site="saan-tono-alamo"] .city-plan-label').click();
    select('[data-plan-next]').click();
    expect(select('[data-plan-year]').textContent).toBe('2555');
    expect(select('[data-plan-art="alamo"]').style.display).toBe('');
    select('[data-plan-labels]').click();
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    goto('keller');
    const sheet = select('[data-plan-diagram="keller"]');
    expect(sheet.hidden).toBe(false);
    expect(select('.city-plan-map').hidden).toBe(true);
    expect(select('[data-plan-art="alamo"]').style.display).toBe('none');
    sheet.querySelector('[data-site="keller-4"]').click();
    expect(select('[data-plan-title]').textContent).toBe('Die tiefere Brutkammer');
    expect(sheet.querySelector('[data-plan-caption]').textContent).toContain('2555');
    sheet.querySelector('[data-plan-reset]').click();
    expect(select('[data-plan-title]').textContent).toBe('Die Snäkkenfarm');
    select('[data-plan-fog]').click();
    goto('praerie');
    goto('tower');
    expect(sheet.hidden).toBe(true);
    expect(select('[data-plan-diagram="tower"]').hidden).toBe(false);
    goto('greet-playns');
    goto('fort');
    expect(select('[data-plan-year]').textContent).toBe('2517');
    expect(terrain.getAttribute('src')).toBe('/karte/welt/texx/fort');
    expect(select('[data-plan-art="fort"]').style.display).toBe('');
    goto('woodsboro');
    expect(select('[data-plan-year]').textContent).toBe('2557');
    expect(select('[data-plan-art="fort"]').style.display).toBe('none');
    expect(select('[data-site="woodsboro"]').classList.contains('plan-marker')).toBe(true);
});

it('opens one Alentaa marker with three city sites and keeps the labels linked to the map', async () => {
    const dialog = await openCityPlan('Alentaa', false);
    const image = dialog.querySelector('img');
    expect(dialog.querySelectorAll('[data-site]')).toHaveLength(1);
    expect(dialog.querySelector('details').open).toBe(true);
    expect(dialog.querySelector('summary').textContent).toBe('Die Stadt der Doggars');
    dialog.querySelector('[data-plan-next]').click();
    expect(image.getAttribute('src')).toBe('/karte/ittalya/georgia/stadtplan?review=token');
    expect(dialog.querySelector('p.plan-annotation').textContent).toContain('gemeinsamen Ortsblatt');
    expect(dialog.querySelectorAll('[data-site]')).toHaveLength(3);
    expect(dialog.querySelectorAll('svg line')).toHaveLength(3);
    dialog.querySelector('[data-site="ring"]').click();
    expect(dialog.querySelector('[data-plan-title]').textContent).toBe('Großer Ring');
    dialog.querySelector('[data-plan-labels]').click();
    expect(labels.checked).toBe(false);
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    expect(dialog.querySelector('[data-site="ring"]').getAttribute('aria-description')).toContain('Südwesten');
});

it('switches Georgia drawings and scale bars with the time and detail level of the plan', async () => {
    const dialog = await openCityPlan('Sutton-Farm');
    const drawing = () => [...dialog.querySelectorAll('[data-plan-art]')]
        .filter(group => group.style.display !== 'none').map(group => group.dataset.planArt);
    const currentYear = () => dialog.querySelector('[data-plan-year]').textContent;
    const scale = dialog.querySelector('[data-plan-scale]');
    expect(drawing()).toEqual([]);
    dialog.querySelector('[data-plan-next]').click();
    expect(drawing()).toEqual(['hofstelle']);
    expect(currentYear()).toBe('2557');
    expect(scale.textContent).toBe('200 m');
    expect(scale.style.getPropertyValue('--scale-width')).toBe(georgia.sections.hofstelle.scaleWidth / 11.52 + 'cqw');
    dialog.querySelector('[data-plan-next]').click();
    expect(currentYear()).toBe('2555');
    expect(drawing()).toEqual(['hof']);
    expect(dialog.querySelector('p.plan-annotation')).toBeNull();
    expect(dialog.querySelectorAll('[data-site]')).toHaveLength(8);
    dialog.querySelector('[data-section="rollfeld"]').click();
    expect(currentYear()).toBe('2117');
    expect(drawing()).toEqual(['rollfeld']);
    expect(scale.textContent).toBe('500 m');
    dialog.querySelector('[data-site="eisloch"]').click();
    expect(dialog.querySelector('[data-plan-description]').textContent).toContain('Oktopoo');
    dialog.querySelector('[data-plan-next]').click();
    expect(currentYear()).toBe('2557');
    expect(drawing()).toEqual([]);
    expect(dialog.querySelectorAll('[data-site]')).toHaveLength(1);
    dialog.querySelector('[data-plan-fog]').click();
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/welt/georgia/flughafen');
});

it('keeps the handover and recruitment at one Chaalston marker and switches to the same bay at +8 m', async () => {
    const dialog = await openCityPlan('Chaalston', false);
    const card = dialog.querySelector('details');
    const image = dialog.querySelector('.city-plan-map img');
    expect(image.getAttribute('src')).toBe('/karte/ittalya/south-carolina/chaalston?review=token');
    image.dispatchEvent(new Event('load'));
    expect(image.style.visibility).toBe('');
    expect(dialog.querySelectorAll('[data-site]')).toHaveLength(1);
    expect(card.open).toBe(true);
    expect(card.querySelector('summary').textContent).toBe('Kaliils Lieferung');
    expect(card.textContent).toContain('angeworben');
    dialog.querySelector('[data-plan-next]').click();
    expect(image.getAttribute('src')).toBe('/karte/ittalya/south-carolina/hoehenmodell?review=token');
    expect(image.style.visibility).toBe('hidden');
    image.dispatchEvent(new Event('load'));
    expect(image.style.visibility).toBe('');
    expect(card.open).toBe(false);
    expect(card.classList.contains('city-plan-story')).toBe(false);
    expect(dialog.querySelector('[data-site="vergleich"]').style.left).toBe('50%');
    expect(dialog.querySelector('[data-plan-year]').textContent).toBe('Modell +8 m');
    dialog.querySelector('[data-site="vergleich"]').click();
    dialog.querySelector('[data-plan-next]').click();
    expect(dialog.querySelector('[data-plan-year]').textContent).toBe('2557');
    expect(dialog.querySelector('[data-site="chaalston"]').style.left).toBe('50%');
});

it('opens Coolamba with directions and returns focus to the city when the story closes', async () => {
    const dialog = await openCityPlan('Coolamba');
    const marker = dialog.querySelector('[data-site="coolamba"]');
    expect(marker.getAttribute('aria-description')).toContain('Flussgabel');
    expect(dialog.querySelector('.city-plan-story').textContent).toContain('Reemont');
    dialog.querySelector('[data-plan-back]').click();
    expect(document.activeElement).toBe(marker);
    expect(dialog.querySelector('details').open).toBe(false);
    marker.click();
    expect(dialog.querySelector('details').open).toBe(true);
    dialog.querySelector('[data-plan-next]').click();
    expect(dialog.querySelector('[data-plan-title]').textContent).toBe('Im Auwald');
});

it('navigates the projected Waashton sites and mirrors the map controls in both directions', async () => {
    const dialog = await openCityPlan();
    const image = dialog.querySelector('img');
    expect(image.getAttribute('src')).toBe('/karte/ittalya/waashton/stadtplan?review=token');
    expect(dialog.querySelectorAll('svg line')).toHaveLength(9);
    const house = find('[data-site="weisses-haus"]');
    expect(house.getAttribute('aria-description')).toContain('in der Mitte');
    expect(parseFloat(house.style.left)).toBeCloseTo(476 / 11.52);
    expect(parseFloat(house.style.top)).toBeCloseTo(397 / 8.12);
    house.querySelector('.city-plan-label').click();
    expect(house.getAttribute('aria-pressed')).toBe('true');
    expect(find('[data-plan-title]').textContent).toBe('Das Weiße Haus');
    expect(dialog.querySelector('footer a').href).toBe(waashton.sites['weisses-haus'].url);
    find('[data-plan-back]').click();
    expect(document.activeElement).toBe(house);
    expect(house.getAttribute('aria-pressed')).toBe('false');
    find('[data-plan-next]').click();
    expect(find('[data-plan-title]').textContent).toBe('Am Weißen Haus');
    expect(document.activeElement.dataset.section).toBe('weisses-haus');
    find('[data-plan-labels]').click();
    expect(labels.checked).toBe(false);
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    labels.click();
    expect(find('[data-plan-labels]').checked).toBe(true);
    find('[data-plan-fog]').click();
    expect(image.getAttribute('src')).toBe('/karte/welt/waashton/weisses-haus');
    find('[data-maddraxiversum-fog]').click();
    expect(image.getAttribute('src')).toBe('/karte/ittalya/waashton/weisses-haus?review=token');
    find('[data-plan-groups] [data-section="downtoon"]').click();
    find('[data-plan-sections] [data-section="pentagon"]').click();
    expect(find('[data-plan-title]').textContent).toBe('Die Militärbasis');
    image.dispatchEvent(new Event('error'));
    expect(find('[data-plan-error]').hidden).toBe(false);
    find('[data-plan-error] button').click();
    expect(find('[data-plan-error]').hidden).toBe(true);
    dialog.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(dialog.close).not.toHaveBeenCalled();
    find('[data-plan-map]').click();
    expect(dialog.open).toBe(false);
    expect(card.hidden).toBe(false);
});

it.each(places.filter(place => place.cityPlan))('opens the local section for $name without admin controls', async place => {
    const dialog = await openCityPlan(place.name, false);
    const url = '/karte/ittalya/' + (place.planAtlas ?? 'waashton') + '/' + place.cityPlan + '?review=token';
    const section = JSON.parse(dialog.dataset.cityPlan).sections[place.cityPlan];
    // Ein eigener Plan braucht eine Zeichnung, eine Vergrößerung oder zusätzliche Ortsmarken.
    const { profile, diagramImage, schema, scale, points } = section;
    expect(profile || diagramImage || schema || scale > 1 || points?.length).toBeTruthy();
    expect(dialog.querySelector('.city-plan-map img').getAttribute('src')).toBe(profile ? null : url);
    expect(dialog.querySelector('.city-plan-map').hidden).toBe(!!profile);
    expect(find('[data-site][aria-pressed="true"]')?.dataset.site).toBe(place.cityPlanSite);
    expect(find('[data-plan-fog]')).toBeNull();
    map.fire('journeyopen');
    expect(dialog.open).toBe(false);
    expect(card.hidden).toBe(true);
});

it('explores the Roanoke cliff and both XL-339 plans and resets the numbered details', async () => {
    const dialog = await openCityPlan('Roanoke', false);
    const click = key => dialog.querySelector('[data-section="' + key + '"]').click();
    const sheet = () => dialog.querySelector('[data-plan-diagram]:not([hidden])');
    const next = find('[data-plan-next]');
    next.click();
    expect(sheet().dataset.planDiagram).toBe('klippe');
    const caption = sheet().querySelector('[data-plan-caption]');
    sheet().querySelector('[data-site="klippe-3"]').click();
    expect(caption.textContent).toBe(northCarolina.sites['klippe-3'].description);
    sheet().querySelector('[data-plan-reset]').click();
    expect(caption.textContent).toBe(northCarolina.sections.klippe.drawing.hint);
    next.click();
    expect(find('[data-plan-year]').textContent).toBe('1587');
    next.click();
    expect(find('[data-plan-year]').textContent).toBe('1588');
    click('roanoke-research');
    expect(dialog.querySelector('.plan-facility')).not.toBeNull();
    for (const id of ['station', 'raumplan', 'hauptlabor']) {
        next.click();
        expect(sheet().dataset.planDiagram).toBe(id);
        expect(sheet().querySelector('[data-plan-caption]').textContent).toBe(northCarolina.sections[id].drawing.hint);
    }
    sheet().querySelector('[data-site="hauptlabor-2"]').click();
    expect(find('[data-plan-description]').textContent).toContain('Croatoan');
    next.click();
    expect(sheet().querySelector('[data-plan-caption]').textContent).toBe(northCarolina.sections.klippe.drawing.hint);
});

it('keeps the 2517 bridges in the historical plan and opens both floors of Graceland without requesting tiles for them', async () => {
    const dialog = await openCityPlan('Godswill', false);
    const mapImage = dialog.querySelector('.city-plan-map img');
    const sheet = () => dialog.querySelector('[data-plan-diagram]:not([hidden])')?.dataset.planDiagram;
    expect(mapImage.getAttribute('src')).toBe('/karte/ittalya/tennessee/godswill?review=token');
    expect(find('.plan-name-water').textContent).toBe('French Board');
    expect(find('[data-site="godswill"]').getAttribute('aria-label')).toBe('St. Pain · Ortsplan');
    find('[data-plan-next]').click();
    expect(sheet()).toBe('ringgraben');
    expect(find('.city-plan-map').hidden).toBe(true);
    find('[data-plan-next]').click();
    expect(sheet()).toBe('bruecken');
    expect(find('[data-plan-year]').textContent).toBe('2517');
    find('[data-site="bruecken-5"]').click();
    expect(find('[data-plan-title]').textContent).toBe('Gefängnis');
    find('[data-plan-back]').click();
    expect(find('[data-plan-title]').textContent).toBe('Vier Brücken');
    expect(mapImage.getAttribute('src')).toContain('tennessee/godswill');
    find('[data-plan-groups] [data-section="suedviertel"]').click();
    expect(find('[data-plan-profile]').hidden).toBe(true);
    expect(find('[data-site="memvess"]').classList.contains('plan-marker')).toBe(true);
    expect(dialog.querySelectorAll('svg line')).toHaveLength(2);
    find('[data-section="anwesen"]').click();
    for (const key of ['anwesen', 'erdgeschoss', 'obergeschoss']) {
        expect(sheet()).toBe(key);
        find('[data-plan-next]').click();
    }
    expect(sheet()).toBe('anwesen');
    expect(find('[data-plan-year]').textContent).toBe('2557');
    controller.abort();
    expect(dialog.open).toBe(false);
});

it('keeps the island in the Armystan profile protected and the three-mile perimeter in 2554', async () => {
    const dialog = await openCityPlan('Armystan');
    const surface = dialog.querySelector('[data-plan-surface]');
    expect(surface.hasAttribute('src')).toBe(false);
    find('[data-plan-next]').click();
    expect(find('[data-plan-zoom]').textContent).toContain('Schnitt');
    expect(surface.getAttribute('src')).toBe('/karte/ittalya/virginia/armystan?review=token');
    for (const button of dialog.querySelectorAll('[data-plan-profile] button')) {
        button.click();
        expect(find('[data-plan-title]').textContent).toBe(virginia.sites[button.dataset.site].title);
        expect(button.getAttribute('aria-pressed')).toBe('true');
    }
    find('[data-plan-fog]').click();
    expect(surface.getAttribute('src')).toBe('/karte/welt/virginia/armystan');
    surface.dispatchEvent(new Event('error'));
    expect(find('[data-plan-error]').hidden).toBe(false);
    find('[data-plan-error] button').click();
    expect(find('[data-plan-error]').hidden).toBe(true);
    find('[data-plan-groups] [data-section="kueste"]').click();
    expect(find('[data-plan-profile]').hidden).toBe(true);
    find('[data-plan-sections] [data-section="basis"]').click();
    expect(find('[data-plan-year]').textContent).toBe('2554');
    expect(find('circle.plan-exclusion').getAttribute('r')).toBe('158');
    find('[data-site="willis"]').click();
    expect(find('[data-plan-title]').textContent).toBe('Die Kommandozentrale');
    find('[data-plan-next]').click();
    expect(find('[data-plan-year]').textContent).toBe('2557');
    expect(find('circle.plan-exclusion')).toBeNull();
});

it('disposes of the open city plan on navigation', async () => {
    const dialog = await openCityPlan();
    controller.abort();
    expect(dialog.close).toHaveBeenCalledOnce();
    expect(dialog.open).toBe(false);
});

it('keeps the island marker public and switches between the purchase prompt and the admin sheet', () => {
    const data = structuredClone(catalog);
    const island = data.find(place => place.name === 'Insel der Höllenhunde');
    island.visibleWithFog = false;
    catalog = [island];
    root.dataset.placePreviews = JSON.stringify([{ ...island, previewFor: 'maryland' }]);
    const request = vi.fn();
    root.addEventListener('countryrequest', request);
    map.setView([island.lat, island.lon], 12);
    const layer = mount();
    const preview = pin(island.name);
    expect(preview.getAttribute('aria-haspopup')).toBe('dialog');
    expect(preview.hasAttribute('aria-expanded')).toBe(false);
    preview.click();
    expect(request.mock.calls[0][0].detail).toBe('maryland');
    expect(card.hidden).toBe(true);
    layer.setFog(false);
    expect(pins()).toHaveLength(1);
    pin(island.name).click();
    expect(card.hidden).toBe(false);
    expect(request).toHaveBeenCalledOnce();
    layer.setFog(true);
    expect(card.hidden).toBe(true);
    expect(pins()).toHaveLength(1);
});

it('opens the Tor’is profile, all four reports and the protected landscape in the same dialog', async () => {
    const dialog = await openCityPlan('Tor’is');
    const profile = find('[data-plan-profile]');
    expect(profile.hidden).toBe(false);
    expect(find('.city-plan-map').hidden).toBe(true);
    expect(dialog.querySelector('img').hasAttribute('src')).toBe(false);
    for (const mark of profile.children) {
        mark.click();
        expect(find('[data-plan-title]').textContent).toBe(floydaa.sites[mark.dataset.site].title);
        expect(mark.getAttribute('aria-pressed')).toBe('true');
        find('[data-plan-back]').click();
        expect(document.activeElement).toBe(mark);
    }
    find('[data-plan-labels]').click();
    expect(labels.checked).toBe(false);
    find('[data-plan-sections] [data-section="kelpwald"]').click();
    expect(profile.hidden).toBe(true);
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/ittalya/floydaa/kelpwald?review=token');
    find('[data-plan-fog]').click();
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/welt/floydaa/kelpwald');
    find('[data-plan-sections] [data-section="seeschnitt"]').click();
    dialog.querySelector('img').dispatchEvent(new Event('error'));
    expect(find('[data-plan-error]').hidden).toBe(true);
    controller.abort();
    expect(dialog.close).toHaveBeenCalledOnce();
});

it('separates the 2517 Canaral plans and the five older cities from the 2557 map', async () => {
    const dialog = await openCityPlan('Bunker Canaral', false);
    expect(find('[data-plan-title]').textContent).toBe('Bunker Canaral');
    expect(find('[data-plan-year]').textContent).toBe('2517');
    expect(find('[data-plan-zoom]').textContent).toContain('Z11');
    for (const [key, section] of Object.entries(floydaa.sections)) {
        const group = [...dialog.querySelectorAll('[data-plan-groups] button')].find(button => button.textContent === section.group);
        group.click();
        find('[data-plan-sections] [data-section="' + key + '"]').click();
        expect(find('[data-plan-year]').textContent).toBe(section.year);
        if (section.profile) continue;
        expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/ittalya/floydaa/' + key + '?review=token');
        expect(dialog.querySelectorAll('.plan-tunnel')).toHaveLength(key === 'tunnel' ? 1 : 0);
        for (const { site } of section.points) {
            find('[data-plan-points] [data-site="' + site + '"]').click();
            expect(find('[data-plan-title]').textContent).toBe(floydaa.sites[site].title);
            expect(find('[data-plan-kind]').textContent).toContain(section.year);
        }
    }
});

it('opens all seven Maryland plans and their numbered, labelled sites with the shared switches', async () => {
    const dialog = await openCityPlan('Baltimore');
    expect(find('[data-plan-zoom]').textContent).toContain('Maryland');
    expect(find('[data-plan-scale]').textContent).toBe('200 m');
    for (const [key, section] of Object.entries(maryland.sections)) {
        const group = [...dialog.querySelectorAll('[data-plan-groups] button')].find(item => item.textContent === section.group);
        group.click();
        find('[data-plan-sections] [data-section="' + key + '"]').click();
        expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/ittalya/maryland/' + key + '?review=token');
        expect(dialog.querySelectorAll('svg line')).toHaveLength(section.points.length);
        for (const point of section.points) {
            const button = find('[data-site="' + point.site + '"]');
            expect(button.getAttribute('aria-description')).toBe(point.direction);
            expect(button.querySelector('.city-plan-label').dataset.number).toBe(point.number);
            button.click();
            expect(find('[data-plan-title]').textContent).toBe(maryland.sites[point.site].title);
            expect(find('[data-plan-kind]').textContent).toContain(maryland.sites[point.site].category);
            find('[data-plan-back]').click();
            expect(document.activeElement).toBe(button);
        }
    }
    labels.click();
    expect(dialog.classList.contains('city-plan-unlabelled')).toBe(true);
    find('[data-plan-fog]').click();
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/welt/maryland/fort-haxter');
});

it('returns focus to the map when an admin restores fog over a locked district from the plan', async () => {
    catalog = catalog.map(place => place.cityPlan ? { ...place, visibleWithFog: false } : place);
    const dialog = await openCityPlan('Waashton', true, false);
    const fog = find('[data-plan-fog]');
    expect(fog.checked).toBe(false);
    fog.focus();
    fog.click();
    expect(dialog.open).toBe(false);
    expect(card.hidden).toBe(true);
    expect(pin('Waashton')).toBeNull();
    expect(document.activeElement).toBe(root);
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/karte/welt/waashton/stadtplan');
});

function openOorvistoPlan() {
    map.setView([40.0185, -78.618], 12);
    const layer = mount();
    pin('Oorvisto').click();
    find('[data-place-zoom]').click();
    expect(plan.showModal).toHaveBeenCalledOnce();
    return layer;
}

it('projects three plan buttons into the 256 × 172 crop and reloads the active tile layer on reopen', () => {
    const layer = openOorvistoPlan();
    const enlarge = find('[data-place-zoom]');
    expect(enlarge.getAttribute('aria-haspopup')).toBe('dialog');
    expect(enlarge.textContent).toBe('Zum vergrößerten Ortsplan');
    const image = plan.querySelector('img');
    expect(image.getAttribute('src')).toBe('/karte/ittalya/12/1153/1550?review=token');
    const area = plan.querySelector('.place-plan-map');
    const buttons = [...area.querySelectorAll('button')];
    expect(buttons).toHaveLength(3);
    // Prozentwerte relativ zum sichtbaren Ausschnitt der Kachel 1153/1550.
    for (const [name, left, top] of [
        ['Oorvisto', 50.187, 57.365],
        ['Morrow-See', 24.939, 18.597],
        ['Haasrobb Inn', 58.151, 85.002],
    ]) {
        const button = buttons.find(item => item.textContent === name);
        expect(button.style.left).toMatch(/%$/);
        expect(button.style.top).toMatch(/%$/);
        expect(parseFloat(button.style.left)).toBeCloseTo(left, 2);
        expect(parseFloat(button.style.top)).toBeCloseTo(top, 2);
    }
    plan.close();
    layer.setFog(false);
    enlarge.click();
    expect(image.getAttribute('src')).toBe('/karte/welt/12/1153/1550');
    expect(area.querySelectorAll('button')).toHaveLength(3);
    area.querySelector('.place-reservoir').click();
    expect(plan.open).toBe(false);
    expect(find('[data-place-field="name"]').textContent).toBe('Morrow-See');
    expect(document.activeElement).toBe(find('#place-title'));
    expect(enlarge.hidden).toBe(true);
    expect(enlarge.hasAttribute('aria-haspopup')).toBe(false);
});

it('brings an offscreen place back into view when selected from the plan', () => {
    openOorvistoPlan();
    map.setView([40, 13], 12);
    expect(pin('Haasrobb Inn')).toBeNull();
    plan.querySelector('.place-site').click();
    expect(plan.open).toBe(false);
    expect(pin('Haasrobb Inn').getAttribute('aria-expanded')).toBe('true');
    expect(find('[data-place-field="name"]').textContent).toBe('Haasrobb Inn');
});

it('leaves Escape to the open dialog before a second Escape closes the place sheet', () => {
    openOorvistoPlan();
    const escape = () => new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true });
    expect(plan.querySelector('button').dispatchEvent(escape())).toBe(true);
    expect(plan.close).not.toHaveBeenCalled();
    expect(card.hidden).toBe(false);
    // jsdom führt die native Escape-Aktion des Browsers nicht aus.
    plan.close();
    find('[data-place-zoom]').dispatchEvent(escape());
    expect(card.hidden).toBe(true);
    expect(document.activeElement).toBe(pin('Oorvisto'));
});

it.each(['dismiss', 'abort'])('closes the open plan with its place sheet on %s', action => {
    openOorvistoPlan();
    if (action === 'abort') controller.abort();
    else map.fire('journeyopen');
    expect(plan.close).toHaveBeenCalledOnce();
    expect(plan.open).toBe(false);
    expect(card.hidden).toBe(true);
});

it.each(['Bolluna', 'Rooma', 'Millan', 'Züri', 'Parii', 'Sub’Sisco', 'Phillia'])('hands %s from the journey to the city at its own zoom level', async name => {
    const city = places.find(place => place.name === name);
    const book = journeys.books.find(entry => entry.place === name);
    const select = vi.fn();
    const draw = createJourneyLayer(map, '', select, vi.fn(), controller.signal);
    mount();
    const state = { books: journeys.books, legs: journeys.legs, figure: 'both', transport: true, fog: false };
    map.setView(book.point, city.minZoom - 1, { animate: false });
    draw(state);
    await paint();
    expect(pin(name)).toBeNull();
    expect(captions().filter(text => text === name)).toHaveLength(1);
    labels.click();
    expect(captions()).not.toContain(name);
    labels.click();
    expect(captions()).toContain(name);

    map.setZoom(city.minZoom);
    draw({ ...state, selected: book.number });
    await paint();
    expect(pin(name)).toBeTruthy();
    expect(names().filter(text => text === name)).toHaveLength(1);
    expect(captions()).not.toContain(name);
    find(`[data-novel="${book.number}"]`).click();
    expect(select).toHaveBeenCalledWith(book);

    filter(city.type);
    await paint();
    expect(names()).not.toContain(name);
    expect(captions()).not.toContain(name);
    filter(city.type);
    map.setZoom(city.minZoom - 1);
    await paint();
    expect(captions()).toContain(name);
    expect(names()).not.toContain(name);
});

it('labels Canaral once across cycles 2 and 3 while keeping all three novel markers', () => {
    const books = journeys.books.filter(book => [36, 43, 50].includes(book.number));
    map.setView(books[0].point, 8);
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    draw({ books, legs: [], selected: 43, fog: false });
    expect(captions()).toEqual(['Canaral']);
    expect(root.querySelectorAll('[data-novel]')).toHaveLength(3);
    expect(find('[data-novel="43"]').getAttribute('aria-label')).toContain('Kampf um Cape Canaveral');
});

it('keeps book and city buttons distinct and does not restore disabled city names via journey captions', async () => {
    map.setView([44.493889, 11.342778], 8);
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    mount();
    draw({ books: [{ number: 2, place: 'Bolluna', who: 'both', point: [44.493889, 11.342778], labelZoom: 6 }], legs: [], fog: true });
    await paint();
    expect(find('[data-novel="2"]').style.left).not.toBe('650px');
    expect(pin('Bolluna')).toBeTruthy();
    expect(find('.journey-name')).toBeNull();
    labels.click();
    expect(names()).toEqual([]);
    expect(captions()).toEqual([]);
    pin('Bolluna').click();
    map.fire('journeyopen');
    expect(card.hidden).toBe(true);
});

it('keeps a compact panel usable without browser storage', async () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('disabled'); });
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('disabled'); });
    map.setZoom(7);
    mount();
    media.matches = true;
    media.dispatchEvent(new Event('change'));
    expect(find('details').open).toBe(false);
    filter('city');
    await paint();
    expect(names().sort()).toEqual(['Corallblu', 'Paleemo', 'Rooma', 'Rymaris']);
    pin('Rooma').click();
    find('[data-place-close]').click();
    expect(document.activeElement).toBe(pin('Rooma'));
});

it('lists only places the current layer may show', () => {
    catalog = catalog
        .map(place => ({
            Berbow: { ...place, visibleWithFog: false },
            Coellen: { ...place, fogText: { category: 'Stadt am Strom' } },
        })[place.name] ?? place);
    const layer = mount();
    const category = () => layer.searchable().find(place => place.name === 'Coellen').category;
    const names = () => layer.searchable().map(place => place.name);
    expect(names()).toContain('Coellen');
    expect(names()).not.toContain('Berbow');
    expect(layer.show('Berbow')).toBeNull();
    expect(category()).toBe('Stadt am Strom');
    layer.setFog(false);
    expect(names()).toContain('Berbow');
    expect(category()).toBe('Stadt der Coellen-Welt');
});

it('moves to a found place, zooms only as far as needed and opens its card', () => {
    const layer = mount();
    expect(layer.show('Coellen')).toEqual({ enabled: false });
    expect(map.getZoom()).toBe(7);
    expect(card.hidden).toBe(false);
    expect(card.textContent).toContain('Coellen');
    expect(document.activeElement.id).toBe('place-title');
    map.setZoom(11);
    layer.show('Rooma');
    expect(map.getZoom()).toBe(11);
    expect(card.textContent).toContain('Rooma');
});

it('switches a hidden category back on and remembers it', () => {
    const layer = mount();
    filter('city');
    cities.click();
    expect(layer.show('Coellen')).toEqual({ enabled: true });
    expect(cities.checked).toBe(true);
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.places')).city).toBe(true);
    filter('bunker');
    expect(layer.show('Hardt-Bunker')).toEqual({ enabled: true });
    expect(card.textContent).toContain('Hardt-Bunker');
});

it('takes the short way across the date line', () => {
    const layer = mount();
    map.setView([60, 179], 9);
    layer.show('Torkur');
    expect(map.getCenter().lng).toBeGreaterThan(180);
});

it('moves to a locked preview without opening the purchase dialog', () => {
    const request = vi.fn();
    root.addEventListener('countryrequest', request);
    const all = structuredClone(catalog);
    const island = all.find(place => place.name === 'Insel der Höllenhunde');
    catalog = all.filter(place => place !== island);
    root.dataset.placePreviews = JSON.stringify([{ ...island, previewFor: 'maryland' }]);
    expect(mount().show(island.name)).toEqual({ enabled: false });
    expect(request).not.toHaveBeenCalled();
    expect(document.activeElement).toBe(pin(island.name));
});
