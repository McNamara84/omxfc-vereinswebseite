import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import http from '../../resources/js/http/client';
import { mountMapLabels } from '../../resources/js/maddraxiversum-labels';
import { createJourneyLayer } from '../../resources/js/maddraxiversum-paths';

vi.mock('../../resources/js/http/client', () => ({ default: { get: vi.fn() } }));

let root, toggle, map, controller;
const label = (name, lon = 0) => ({ name, lat: 0, lon, kind: 'region', width: 120, height: 26, size: 20, spacing: 1 });
const range = (name, lon = 0) => ({
    ...label(name, lon), kind: 'range', angle: -45, textWidth: 140, width: 117, height: 117,
});
const peak = (name, lon = 0) => ({
    ...label(name, lon), kind: 'peak', size: 16, diameter: 12, anchorX: -10, anchorY: 10, height: 20,
});
const catalog = (...labels) => ({ data: { margin: 5, levels: { 6: labels } } });
const names = () => [...root.querySelectorAll('.maddraxiversum-label')].map(node => node.textContent);
const paint = () => vi.advanceTimersByTimeAsync(20);
const mount = () => mountMapLabels(root, map, toggle, controller.signal);

beforeEach(() => {
    vi.useFakeTimers();
    controller = new AbortController();
    document.body.innerHTML = '<div id="map" data-labels-url="/fog" data-world-labels-url="/world"></div>'
        + '<div data-map-controls><input type="checkbox" checked></div>';
    toggle = document.querySelector('input');
    root = document.querySelector('#map');
    Object.defineProperties(root, { clientWidth: { value: 800, configurable: true }, clientHeight: { value: 600 } });
    map = L.map(root, { zoomAnimation: false, zoomControl: false, attributionControl: false }).setView([0, 0], 6);
    http.get.mockResolvedValue(catalog(label('Alanta-See')));
});

afterEach(() => {
    controller.abort();
    map.remove();
    vi.restoreAllMocks();
    vi.useRealTimers();
    localStorage.clear();
});

it('opens an island detail in the displayed world copy using a real button', async () => {
    map.setView([21.3, 202.14], 6);
    http.get.mockResolvedValue(catalog({
        ...label('Hawaii', -157.86), lat: 21.3, focus: { lat: 21.323, lon: -157.868, zoom: 12 },
    }));
    mount();
    await paint();
    const button = root.querySelector('.maddraxiversum-label button');
    expect(button.getAttribute('aria-label')).toBe('Hawaii · Zoomstufe 12');
    button.click();
    await paint();
    expect(map.getZoom()).toBe(12);
    expect(map.getCenter().lng).toBeCloseTo(202.132, 3);
    expect(document.activeElement).toBe(root);
});

it('loads the polar projection only on request and closes it when the map is unmounted', async () => {
    root.insertAdjacentHTML('afterend', '<dialog data-polar-overview><img data-src="/polar"></dialog>');
    const dialog = document.querySelector('[data-polar-overview]');
    dialog.showModal = vi.fn(() => { dialog.open = true; });
    dialog.close = vi.fn(() => { dialog.open = false; });
    http.get.mockResolvedValue(catalog({
        ...label('Nordpolarmeer'), scene: { title: 'Nordpolarmeer', polar: true, source: 'MX 51', url: '/wiki' },
    }));
    mount();
    await paint();
    root.querySelector('.maddraxiversum-label button').click();
    const open = root.querySelector('.map-scene button[aria-haspopup="dialog"]');
    expect(open.textContent).toBe('Zur Polansicht');
    expect(dialog.querySelector('img').hasAttribute('src')).toBe(false);
    open.click();
    expect(dialog.querySelector('img').getAttribute('src')).toBe('/polar');
    expect(dialog.open).toBe(true);
    controller.abort();
    expect(dialog.close).toHaveBeenCalledOnce();
});

it('shows the scene and depth profile only while the shared labels are on', async () => {
    http.get.mockResolvedValue(catalog({
        ...label('Kalan Nauri'),
        scene: {
            title: 'Kalan Nauri', body: 'Das Atoll ist vollständig versunken.', source: 'MX 230',
            url: 'https://de.maddraxikon.com/index.php?title=Pazifa-See',
            profile: { km: 43, depths: [4248, 483, 4612], caption: 'Der Atollrand' },
        },
    }));
    mount();
    await paint();
    const button = root.querySelector('.maddraxiversum-label button');
    button.click();
    expect(button.getAttribute('aria-expanded')).toBe('true');
    expect(root.querySelector('.map-scene p').textContent).toContain('versunken');
    expect(root.querySelector('.map-scene figure').textContent).toContain('Schnittmitte ca. 483 m');
    expect(root.querySelector('.map-scene a').textContent).toContain('MX 230');
    toggle.click();
    await vi.advanceTimersByTimeAsync(220); // Leaflet blendet Popups über 200 ms aus.
    expect(root.querySelector('.map-scene')).toBeNull();
    expect(names()).toEqual([]);
});

it('reserves the feedback button footprint only while it is visible', async () => {
    const button = document.createElement('button');
    button.className = 'map-feedback-trigger';
    button.getBoundingClientRect = () => ({ left: 400, right: 510, top: 280, bottom: 316 });
    root.after(button);
    mount();
    await paint();
    expect(names()).toEqual([]);
    button.hidden = true;
    map.fire('feedbackchange');
    await paint();
    expect(names()).toEqual(['Alanta-See']);
});

it('keeps only whole, non-overlapping labels and recomputes them after pan and zoom', async () => {
    http.get.mockResolvedValue(catalog(label('A'), label('B', 1), label('C', 8), label('D', -5)));
    toggle.parentElement.getBoundingClientRect = () => ({ left: 100, right: 180, top: 280, bottom: 320 });
    mount();
    await paint();
    expect(names()).toEqual(['A']);
    expect(map.getPane('maddraxiversum-labels').querySelector('.maddraxiversum-label').tabIndex).toBe(-1);
    map.setView([0, 4], 6, { animate: false });
    await paint();
    expect(names()).toEqual(['B', 'C']);
    map.setZoom(0);
    await paint();
    expect(names()).toEqual([]);
    map.setView([0, 0], 6);
    await paint();
    expect(names()).toEqual(['A']);
    expect(http.get).toHaveBeenCalledTimes(1);
});

it('uses another section of a long river after panning without repeating its name', async () => {
    http.get.mockResolvedValue(catalog({ ...label('Elb', -4), alternatives: [label('Elb', 4)] }));
    mount();
    await paint();
    expect(names()).toEqual(['Elb']);
    const first = root.querySelector('.maddraxiversum-label');
    map.setView([0, 6], 6, { animate: false });
    await paint();
    expect(names()).toEqual(['Elb']);
    expect(first.isConnected).toBe(false);
    expect(http.get).toHaveBeenCalledOnce();
});

it('starts on, remembers the choice and does not request names while switched off', async () => {
    mount();
    await paint();
    expect(toggle.checked).toBe(true);
    toggle.click();
    expect(names()).toEqual([]);
    controller.abort();
    controller = new AbortController();
    toggle.checked = true;
    const { setFog: changeFog } = mount();
    expect(toggle.checked).toBe(false);
    changeFog(false);
    expect(http.get).toHaveBeenCalledTimes(1);
    http.get.mockResolvedValue(catalog(label('Calfoonien')));
    toggle.click();
    await paint();
    expect(http.get).toHaveBeenLastCalledWith('/world', { signal: controller.signal });
    expect(names()).toEqual(['Calfoonien']);
    changeFog(true);
    expect(names()).toEqual([]);
});

it('toggles both mountain layers with the other names and keeps the volcanic ring on its summit', async () => {
    http.get.mockResolvedValue(catalog(label('Afra', -6), range('Himalaya'), {
        ...peak('Kilmaaro', 4), elevation: '5.895 m', height: 36, anchorY: 18, volcano: true,
    }));
    mount();
    await paint();
    const dot = root.querySelector('.mountain-point.volcano');
    expect(dot.style.left).toBe('-10px');
    expect(dot.style.top).toBe('18px');
    expect(root.querySelector('.maddraxiversum-label--peak small').textContent).toBe('5.895 m');
    expect(root.querySelector('.maddraxiversum-label--range span').style.transform).toContain('rotate(-45deg)');
    toggle.click();
    expect(names()).toEqual([]);
    toggle.click();
    await paint();
    expect(names()).toHaveLength(3);
    expect(http.get).toHaveBeenCalledOnce();
});

it('keeps the summit and its offset caption together at the edge and around city markers', async () => {
    http.get.mockResolvedValue(catalog(peak('K2'), peak('Lorly', 7), peak('Gipfel', -9)));
    mount();
    await paint();
    expect(names()).toEqual(['K2']);
    expect(root.querySelector('.volcano')).toBeNull();
    const city = L.marker([0, 0], { icon: L.divIcon() }).addTo(map);
    city.getElement().getBoundingClientRect = () => ({ left: 390, top: 290, right: 399, bottom: 310 });
    await paint();
    expect(names()).toEqual([]);
    city.remove();
    await paint();
    expect(names()).toEqual(['K2']);
});

it('uses the compact range on narrow maps and protects both journey names and route lines', async () => {
    const compact = { ...range('Eisgebirge'), angle: -20 };
    http.get.mockResolvedValue(catalog({ ...range('Eisgebirge'), compact }));
    Object.defineProperty(root, 'clientWidth', { value: 390 });
    map.invalidateSize();
    mount();
    await paint();
    expect(root.querySelector('.maddraxiversum-label--range span').style.transform).toContain('rotate(-20deg)');
    const place = document.createElement('span');
    place.className = 'journey-name';
    place.textContent = 'Eisgebirge';
    root.append(place);
    map.fire('journeychange');
    await paint();
    expect(names()).toEqual([]);
    place.remove();
    map.fire('journeychange', { paths: [[L.point(0, 300), L.point(390, 300)]] });
    map.fire('journeychange');
    await paint();
    expect(names()).toEqual([]);
    map.fire('journeychange', { paths: [] });
    await paint();
    expect(names()).toEqual(['Eisgebirge']);
});

it('moves the Hudson name to a clear anchor while the Meeraka route crosses its first position', async () => {
    const hudson = { ...label('Hudson'), kind: 'sea', avoidRoutes: true };
    http.get.mockResolvedValue(catalog({ ...hudson, alternatives: [{ ...hudson, lat: 2 }] }));
    mount();
    await paint();
    const position = () => L.DomUtil.getPosition(root.querySelector('.maddraxiversum-label--sea')).y;
    const first = position();
    map.fire('journeychange', { paths: [[L.point(0, 300), L.point(800, 300)]] });
    await paint();
    expect(names()).toEqual(['Hudson']);
    expect(position()).toBeLessThan(first);
    map.fire('journeychange', { paths: [] });
    await paint();
    expect(position()).toBe(first);
});

it('keeps only one Kleines Meer even when the lake and the novel caption have room for both', async () => {
    http.get.mockResolvedValue(catalog({ ...label('Kleines Meer', 4), kind: 'sea' }));
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    mount();
    draw({ books: [{ number: 7, place: 'Kleines Meer', point: [0, 0], labelZoom: 5 }], legs: [], fog: true });
    await paint();
    expect(root.querySelector('.journey-name').textContent).toBe('Kleines Meer');
    expect(names()).toEqual([]);
    draw(null);
    await paint();
    expect(names()).toEqual(['Kleines Meer']);
});

it('keeps range and summit collisions aligned with the route before moveend', async () => {
    http.get.mockResolvedValue(catalog(range('Eisgebirge'), { ...peak('Vesuv', 4), lat: -3 }));
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    mount();
    draw({ books: [], legs: [{ who: 'both', path: [[0, -1], [0, 1]] }], fog: true });
    await paint();
    expect(names()).toEqual(['Vesuv']);

    // Beim Ziehen rückt der Gipfel an die bisherige Bildschirmposition der Route.
    const pane = map.getPane('mapPane');
    const offset = map.latLngToContainerPoint([0, 0]).subtract(map.latLngToContainerPoint([-3, 4]));
    L.DomUtil.setPosition(pane, offset);
    map.fire('move');
    map.fire('journeychange'); // Layoutänderung ohne neue Routengeometrie.
    await paint();
    expect(names()).toEqual(['Vesuv']);

    map.fire('moveend');
    await paint();
    expect(names()).toEqual(['Vesuv']);
    L.DomUtil.setPosition(pane, L.point(0, 0));
    map.fire('move');
    await paint();
    expect(names()).toEqual(['Vesuv']);
    draw(null);
    await paint();
    expect(names().sort()).toEqual(['Eisgebirge', 'Vesuv']);
});

it('leaves room beside tilted ranges but rejects a crossing name', async () => {
    const corner = { ...label('A', -1.1), lat: 1.1, width: 18, height: 18 };
    const crossing = { ...corner, name: 'B', lon: 1.1 };
    http.get.mockResolvedValue(catalog(range('Sierra Nevada'), corner, crossing));
    mount();
    await paint();
    expect(names()).toEqual(['Sierra Nevada', 'A']);
});

it('does not show a late world response through the fog and removes the layer on navigation', async () => {
    const { setFog: changeFog } = mount();
    await paint();
    const pending = Promise.withResolvers();
    http.get.mockReturnValueOnce(pending.promise);
    changeFog(false);
    changeFog(true);
    pending.resolve(catalog(label('Calfoonien')));
    await paint();
    expect(names()).toEqual(['Alanta-See']);
    changeFog(false);
    await paint();
    expect(names()).toEqual(['Calfoonien']);
    controller.abort();
    map.fire('move');
    await paint();
    expect(names()).toEqual([]);
});

it('works without local storage and renders text without interpreting markup', async () => {
    const storage = Object.getPrototypeOf(localStorage);
    vi.spyOn(storage, 'getItem').mockImplementation(() => { throw new Error('blocked'); });
    vi.spyOn(storage, 'setItem').mockImplementation(() => { throw new Error('blocked'); });
    http.get.mockResolvedValue(catalog(label('<b>Test</b>')));
    mount();
    await paint();
    expect(names()).toEqual(['<b>Test</b>']);
    expect(root.querySelector('b')).toBeNull();
    toggle.click();
    expect(names()).toEqual([]);
});

it('waits for a single request on rapid changes and ignores completion after disposal', async () => {
    const pending = Promise.withResolvers();
    http.get.mockReturnValueOnce(pending.promise);
    mount();
    toggle.click();
    toggle.click();
    expect(http.get).toHaveBeenCalledTimes(1);
    controller.abort();
    pending.resolve(catalog(label('Alanta-See')));
    await paint();
    expect(names()).toEqual([]);
});

it('retries a failed catalogue after toggling without falling back to world data', async () => {
    const errors = vi.spyOn(console, 'error').mockImplementation(() => {});
    http.get.mockRejectedValueOnce(new Error('offline'));
    mount();
    await paint();
    expect(names()).toEqual([]);
    expect(errors).toHaveBeenCalledOnce();
    toggle.click();
    toggle.click();
    await paint();
    expect(http.get.mock.calls.map(([url]) => url)).toEqual(['/fog', '/fog']);
    expect(names()).toEqual(['Alanta-See']);
});

it('uses one copy of each world label across the dateline and remeasures after loading fonts', async () => {
    const fonts = new EventTarget();
    Object.defineProperty(document, 'fonts', { configurable: true, value: fonts });
    try {
        const { setFog: changeFog } = mount();
        await paint();
        map.setView([0, 360], 6, { animate: false });
        await paint();
        expect(names()).toEqual([]);
        changeFog(false);
        await paint();
        expect(names()).toEqual(['Alanta-See']);
        map.setView([0, 0], 6, { animate: false });
        await paint();
        expect(names()).toEqual(['Alanta-See']);
        vi.spyOn(HTMLElement.prototype, 'offsetWidth', 'get').mockReturnValue(160);
        fonts.dispatchEvent(new Event('loadingdone'));
        await paint();
        expect(root.querySelector('.maddraxiversum-label span').style.transform).toBe('scaleX(0.75)');
    } finally {
        delete document.fonts;
    }
});

it('shares one catalogue request between the map and the search', async () => {
    const layer = mount();
    const [first, second] = await Promise.all([layer.catalog(), layer.catalog()]);
    expect(http.get).toHaveBeenCalledOnce();
    expect(first).toBe(second);
    expect(first.levels[6][0].name).toBe('Alanta-See');
});

it('loads names for the search while labels stay switched off and retries after an error', async () => {
    localStorage.setItem('omxfc.maddraxiversum.labels', 'off');
    vi.spyOn(console, 'error').mockImplementation(() => {});
    http.get.mockRejectedValueOnce(new Error('offline'));
    const layer = mount();
    expect(http.get).not.toHaveBeenCalled();
    expect(await layer.catalog()).toBeNull();
    expect((await layer.catalog()).levels[6]).toHaveLength(1);
    await paint();
    expect(names()).toEqual([]);
    layer.setFog(false);
    await layer.catalog();
    expect(http.get).toHaveBeenLastCalledWith('/world', expect.anything());
});
