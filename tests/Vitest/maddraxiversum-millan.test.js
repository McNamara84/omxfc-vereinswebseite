import { afterEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import { mountMaddraxiversum } from '../../resources/js/maddraxiversum';
import { mountAtlas } from '../../resources/js/maddraxiversum-millan';
import { camera, cameraLimits, pixels, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { feedbackPosition } from '../../resources/js/maddraxiversum-feedback';
import { purchaseViewport } from '../../resources/js/maddraxiversum-countries';
import grid from '../../resources/maps/maddraxiversum/millan/bounds.json';
import catalog from '../../resources/maps/maddraxiversum/millan/catalog.json';
import manifest from '../../resources/maps/maddraxiversum/millan/manifest.json';
import landan from '../../resources/maps/maddraxiversum/landan/catalog.json';
import landanManifest from '../../resources/maps/maddraxiversum/landan/manifest.json';
import parii from '../../resources/maps/maddraxiversum/parii/catalog.json';
import pariiManifest from '../../resources/maps/maddraxiversum/parii/manifest.json';
import inseln from '../../resources/maps/maddraxiversum/inseln/catalog.json';
import inselnManifest from '../../resources/maps/maddraxiversum/inseln/manifest.json';
import template from '../../resources/views/maddraxiversum/millan.blade.php?raw';

const center = L.latLng(45.4625, 9.186389);
let map, root, controller;
const find = selector => document.querySelector(selector);
const ready = () => vi.waitFor(() => expect(map.getZoom()).toBeGreaterThan(12));

function prepareMap() {
    const levels = Array.from({ length: 8 }, (_, i) => '<button data-level="' + (11 + i) + '"></button>');
    document.body.innerHTML = '<div><div data-map-controls><input data-maddraxiversum-labels checked type="checkbox">'
        + '<input data-maddraxiversum-fog checked type="checkbox"></div><div id="map" data-millan-url="/millan/__asset__?review=token" data-world-millan-url="/welt/__asset__"></div>'
        + template.replace(/@for[^]*?@endfor/, levels.join('')) + '</div>';
    root = find('#map');
    Object.defineProperties(root, { clientWidth: { value: 1000 }, clientHeight: { value: 720 } });
    vi.stubGlobal('ResizeObserver', class { observe() {} disconnect() {} });
    vi.stubGlobal('fetch', vi.fn(async () => ({
        ok: true, json: async () => ({ ...catalog, coverage: manifest.coverage }), blob: async () => new Blob(),
    })));
    vi.stubGlobal('Image', class {
        constructor() {
            const image = document.createElement('img');
            const [width, height] = root.dataset.inselnUrl ? inselnManifest.overview
                : root.dataset.pariiUrl ? pariiManifest.overview
                : root.dataset.landanUrl ? landanManifest.overview : [2304, 1792];
            Object.defineProperties(image, { naturalWidth: { value: width }, naturalHeight: { value: height } });
            image.decode = vi.fn().mockResolvedValue(undefined);
            return image;
        }
    });
    vi.stubGlobal('URL', class extends URL {
        static createObjectURL = vi.fn(() => 'blob:millan');
        static revokeObjectURL = vi.fn();
    });
}

function mount() {
    prepareMap();
    controller = new AbortController();
    map = L.map(root, { zoomAnimation: false, minZoom: 0, maxZoom: 12 }).setView(center, 12);
    return mountAtlas(root, map, L.control.scale().addTo(map), controller.signal);
}

afterEach(() => {
    controller?.abort();
    map?.remove();
    map = controller = null;
    document.body.replaceChildren();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

it.each([[390, 844], [1440, 900], [1441, 901], [3840, 2160], [5120, 1440]])(
    'keeps every corner of a %i × %i viewport inside the covered terrain', (width, height) => {
        const size = L.point(width, height);
        const projection = {
            getSize: () => size, project: L.CRS.EPSG3857.latLngToPoint.bind(L.CRS.EPSG3857),
            unproject: (p, z) => L.CRS.EPSG3857.pointToLatLng(L.point(p), z),
        };
        for (let z = 13; z <= 18; z++) {
            const c = cameraLimits(z, size);
            if (width === 5120 && z === 13) {
                expect(c).toBeNull();
                expect(camera(projection, center, z).zoom).toBe(14);
                expect(camera(projection, center, z, -1)).toBeNull();
                continue;
            }
            const [west, north, east, south] = pixels(grid.overview, z);
            for (const lat of [-55, 80]) for (const lng of [-170, 170]) {
                const view = camera(projection, L.latLng(lat, lng), z);
                const { x, y } = projection.project(view.center, z);
                expect(x - width/2 - west).toBeGreaterThanOrEqual(16);
                expect(y - height/2 - north).toBeGreaterThanOrEqual(16);
                expect(east - x - width/2).toBeGreaterThanOrEqual(16);
                expect(south - y - height/2).toBeGreaterThanOrEqual(16);
            }
        }
        expect(cameraLimits(18, L.point(200000, 900))).toBeNull();
    },
);

it('keeps 24 numbered places, 12 linked details, shared villages and all line vertices in bounds', () => {
    const ids = catalog.places.map(place => place.id);
    expect(new Set(ids).size).toBe(36);
    expect(ids.slice(0, 24)).toEqual(Array.from({ length: 24 }, (_, i) => String(i + 1).padStart(2, '0')));
    expect(catalog.places[19].points).toHaveLength(15);
    for (const place of catalog.places) {
        if (place.id.length === 3) expect(ids.slice(0, 24)).toContain(place.parent);
        for (const [lng, lat] of place.points) expect(positionZoom({ lat, lng }, place.zoom)).toBe(place.zoom);
    }
    for (const [lng, lat] of Object.values(catalog.lines).flat()) expect(positionZoom({ lat, lng }, 13)).toBe(13);
});

it('validates detail links, feedback and purchase return on both sides of the local zoom boundary', () => {
    mount();
    for (const [point, max] of [[center, 18], [{ lat: 45.583333, lng: 9.266667 }, 15], [{ lat: 47, lng: 10 }, 12]]) {
        expect(positionZoom(point, 19)).toBe(max);
        for (const zoom of [max, max + 1]) {
            const saved = { lat: point.lat, lng: point.lng, zoom };
            root.dataset.feedbackPosition = JSON.stringify(saved);
            sessionStorage.setItem('omxfc.maddraxiversum.afterPurchase', JSON.stringify(saved));
            expect(purchaseViewport()).toEqual(zoom === max ? saved : null);
            expect(feedbackPosition(root, 12)).toEqual(zoom === max ? { ...saved, fog: true } : null);
        }
    }
});

it('holds the previous world view until decoding finishes and never re-enters after navigation', async () => {
    const service = mount();
    expect(fetch).not.toHaveBeenCalled();
    const pending = Promise.withResolvers();
    fetch.mockReturnValueOnce(pending.promise);
    map.zoomIn();
    expect(map.getZoom()).toBe(12);
    expect(fetch.mock.calls.map(([url]) => url)).toEqual([
        '/millan/katalog?review=token', '/millan/uebersicht?review=token', '/millan/panorama?review=token',
    ]);
    map.setView([47, 10], 11, { animate: false });
    expect(fetch.mock.calls[0][1].signal.aborted).toBe(true);
    pending.resolve({ ok: true, json: () => catalog });
    await new Promise(resolve => setTimeout(resolve, 0));
    expect(service.active).toBe(false);
    map.setView([47, 10], 18);
    expect(map.getZoom()).toBe(12);
    expect(fetch).toHaveBeenCalledTimes(3);
});

it('supports independent layers, directory, detail and full cleanup on a real Leaflet map', async () => {
    const service = mount();
    service.jump('millan');
    await ready();
    expect(map.options.maxBoundsViscosity).toBe(1);
    expect(map.options.inertia).toBe(false);
    expect(map.getZoom()).toBe(15);
    expect(root.querySelector('.leaflet-image-layer').getAttribute('alt')).toBe('');
    expect(find('[data-pin="01"]').getAttribute('aria-label')).toBe('1 Domo');
    expect(find('[data-pin="05"]').getAttribute('aria-label')).toBe('5 Kloster, Santa Maria delle Grazie');
    expect(find('[data-pin="19f"]').getAttribute('aria-label')).toBe('19f Kranhaus, Cravellis Kranhaus');
    for (const [key, history, sewer] of [['history', true, false], ['sewer', true, true], ['history', false, true], ['sewer', false, false]]) {
        find('[data-layer=' + key + ']').click();
        expect(find('[data-history-key]').hidden).toBe(!history);
        expect(find('[data-sewer-key]').hidden).toBe(!sewer);
    }
    find('[data-millan-directory]').click();
    expect(document.querySelectorAll('#millan-index button')).toHaveLength(36);
    find('#millan-index [data-locate="09"]').click();
    find('[data-millan-sewer]').click();
    expect(find('[data-millan-dogs]').hidden).toBe(false);
    find('[data-region=sansiiro]').click();
    expect(find('[data-layer=sewer]').checked).toBe(true);
    find('[data-millan-back]').click();
    expect(map.getZoom()).toBe(12);
    expect(map.getCenter().distanceTo(center)).toBeLessThan(1);
    expect(service.active).toBe(false);
    service.jump('montsaa');
    await ready();
    map.zoomIn();
    expect(map.getZoom()).toBe(15);
    expect(find('.millan-story h3').textContent).toBe('Montsaa');
    expect(find('[data-layer=sewer]').checked).toBe(false);
    controller.abort();
    expect(find('[data-millan]').hidden).toBe(true);
    expect(find('.millan-markers')).toBeNull();
    expect(URL.revokeObjectURL).toHaveBeenCalled();
});

it('opens the island overview, follows every directory entry and drops hidden Sund targets on a layer change', async () => {
    const service = mount();
    root.dataset.inselnUrl = '/ittalya/inseln/__asset__?review=token';
    root.dataset.worldInselnUrl = '/welt/inseln/__asset__';
    const filtered = structuredClone(inseln);
    filtered.places = filtered.places.filter(p => !['54', '56'].includes(p.id));
    delete filtered.plates['kalter-sund']['54'];
    delete filtered.plates['kalter-sund']['56'];
    fetch.mockImplementation(async url => ({
        ok: true, blob: async () => new Blob(),
        json: async () => ({ ...(url.startsWith('/welt') ? inseln : filtered), coverage: inselnManifest.coverage }),
    }));
    const plate = find('.atlas-plate');
    plate.showModal = () => { plate.open = true; };
    plate.close = () => { plate.open = false; };
    const close = () => plate.querySelector('[data-plate-close]').click();
    const directory = find('[data-millan-directory]');
    const home = L.latLng(56.161111, 15.5875);
    map.setView(home, 12, { animate: false });
    map.fire('atlasjump', { name: 'inseln' });
    await ready();
    expect(plate.open).toBe(true);
    expect(plate.dataset.plate).toBe('inselgruppe');
    find('[data-spot="01"]').click();
    expect(map.getZoom()).toBe(16);
    expect(directory.textContent).toBe('Alle 55 Orte');
    find('[data-layer=sewer]').click();
    expect(find('[data-pin="03"]').hidden).toBe(false);
    find('[data-layer=sewer]').click();
    expect(find('[data-pin="03"]').hidden).toBe(true);
    expect(await service.changeFog(false, null)).toBe(true);
    expect(directory.textContent).toBe('Alle 57 Orte');
    for (const p of inseln.places) {
        directory.click();
        const before = map.getCenter();
        find('#millan-index [data-locate="' + p.id + '"]').click();
        if (p.section) {
            expect(plate.open).toBe(true);
            expect(plate.querySelector('h3').textContent).toBe(p.id + ' · ' + p.title);
            close();
            expect(map.getCenter()).toEqual(before);
        } else {
            expect(find('.millan-story h3').textContent).toBe(p.title);
            if (p.points) expect(map.getCenter().distanceTo([...p.points[0]].reverse())).toBeLessThan(1);
        }
    }
    directory.click();
    const search = find('[data-inseln-search]');
    search.value = 'eluu';
    search.dispatchEvent(new Event('input'));
    expect(find('#millan-index [data-locate="27"]').hidden).toBe(false);
    expect(find('#millan-index [data-locate="01"]').hidden).toBe(true);
    find('#millan-index [data-locate="27"]').click();
    find('[data-cut=kalter-sund]').click();
    find('[data-compare]').click();
    expect(plate.dataset.plate).toBe('maennerinsel');
    find('[data-compare]').click();
    find('[data-spot="54"]').click();
    expect(await service.changeFog(true, null)).toBe(true);
    expect(plate.open).toBe(false);
    expect(document.body.textContent).not.toContain('Kobenhachen');
    expect(find('[data-cut=kalter-sund] img').src).toContain('/ittalya/inseln/kalter-sund?review=token');
    find('[data-millan-back]').click();
    expect(map.getCenter().distanceTo(home)).toBeLessThan(1);
}, 15000);

it('explores Parii with 34 directory entries, two sections and four distinct breaches', async () => {
    const service = mount();
    root.dataset.pariiUrl = '/parii/__asset__?review=token';
    fetch.mockResolvedValue({
        ok: true, json: async () => ({ ...parii, coverage: pariiManifest.coverage }), blob: async () => new Blob(),
    });
    const plate = find('.atlas-plate');
    plate.showModal = () => { plate.open = true; };
    plate.close = () => { plate.open = false; };
    const home = L.latLng(48.856667, 2.351667);
    map.setView(home, 12, { animate: false });
    expect(service.canJump('parii')).toBe(true);
    service.jump('parii');
    await ready();
    expect(find('.millan-story h3').textContent).toBe('Zwischen Turm und Palast');
    expect(find('[data-pin="01"]').hidden).toBe(false);
    expect(find('[data-pin="02"]').hidden).toBe(false);
    expect(find('[data-layer=history]').closest('label').hidden).toBe(true);
    expect(find('[data-cut=turmschnitt] img').src).toContain('/parii/turmschnitt?review=token');
    find('[data-layer=labels]').click();
    expect(find('[data-pin="01"] em').hidden).toBe(true);
    expect(find('[data-pin="01"]').hidden).toBe(false);
    expect(find('[data-maddraxiversum-labels]').checked).toBe(true);
    const viewpoint = map.getCenter();
    for (const [cut, id] of [['turmschnitt', '32'], ['palastschnitt', '24']]) {
        find('[data-cut="' + cut + '"]').click();
        expect(plate.querySelector('h3').textContent.startsWith(id)).toBe(true);
        expect(plate.querySelector('img').src).toContain('/parii/' + cut + '?review=token');
        plate.querySelector('img').dispatchEvent(new Event('error'));
        expect(plate.querySelector('.atlas-drawing div').hidden).toBe(true);
        plate.querySelector('.atlas-choices button').click();
        plate.querySelector('[data-plate-close]').click();
        expect(map.getCenter()).toEqual(viewpoint);
    }
    for (const main of parii.places) {
        for (const place of [main, ...(main.alternatives ?? [])]) {
            find('[data-millan-directory]').click();
            const before = map.getCenter();
            find('#millan-index [data-locate="' + place.id + '"]').click();
            if (place.section) {
                expect(plate.open).toBe(true);
                expect(plate.querySelector('h3').textContent).toBe(place.id + ' · ' + place.title);
                plate.querySelector('[data-plate-close]').click();
                expect(map.getCenter()).toEqual(before);
            } else {
                expect(find('.millan-story h3').textContent).toBe(place.title);
                if (place.points) {
                    expect(find('[data-pin="' + place.id + '"] b').textContent).toBe(main.id);
                    expect(map.getCenter().distanceTo([...place.points[0]].reverse())).toBeLessThan(1);
                }
            }
        }
    }
    find('[data-region=pariiWall]').click();
    expect(plate.querySelector('img').src).toContain('/parii/dornenwall?review=token');
    plate.querySelectorAll('.atlas-choices button')[1].click();
    expect(plate.open).toBe(false);
    expect(find('.millan-story h3').textContent).toBe('Festung Eccon');
    find('[data-layer=sewer]').click();
    expect(find('[data-pin="30"]').hidden).toBe(false);
    expect(find('[data-pin="31"]').hidden).toBe(false);
    find('[data-pin="31"]').click();
    expect(plate.querySelector('h3').textContent).toBe('31 · Gewölbe');
    plate.querySelector('[data-plate-close]').click();
    find('[data-millan-back]').click();
    expect(map.getZoom()).toBe(12);
    expect(map.getCenter().distanceTo(home)).toBeLessThan(1);
    expect(find('[data-cut] img').hasAttribute('src')).toBe(false);
    map.setZoom(13);
    await ready();
    expect(map.getCenter().distanceTo(home)).toBeLessThan(1);
    map.setView([49.08, 2.48], 13);
    expect(map.getCenter().distanceTo([48.85837, 2.29448])).toBeLessThan(25000);
    const origin = map.getPixelOrigin().add(map.getSize().divideBy(2));
    const drag = map.dragging._draggable;
    for (const [dx, dy] of [[3100, 0], [0, -3100], [-3100, 0], [0, 3100]]) {
        drag._newPos = origin.subtract(map.project([48.85837, 2.29448])).add([dx, dy]);
        drag.fire('predrag');
        const distance = map.unproject(origin.subtract(drag._newPos)).distanceTo([48.85837, 2.29448]);
        expect(distance).toBeLessThan(25000);
        expect(distance).toBeGreaterThan(24990);
    }
    find('[data-cut=palastschnitt]').click();
    await service.changeFog(false);
    expect(plate.open).toBe(false);
    expect(plate.querySelector('img').hasAttribute('src')).toBe(false);
    expect(find('[data-cut] img').hasAttribute('src')).toBe(false);
    expect(service.active).toBe(false);
});

it('enters Landán from each marker and keeps all 59 destinations reachable on the same Leaflet map', async () => {
    const service = mount();
    root.dataset.landanUrl = '/landan/__asset__?review=token';
    fetch.mockResolvedValue({
        ok: true, json: async () => ({ ...landan, coverage: landanManifest.coverage }), blob: async () => new Blob(),
    });
    const plate = find('.atlas-plate');
    plate.showModal = () => { plate.open = true; };
    plate.close = () => { plate.open = false; };
    const home = L.latLng(51.505, -0.124);
    map.setView(home, 12, { animate: false });
    expect(service.canJump('landan')).toBe(true);
    service.jump('landan');
    await ready();
    expect(find('.millan-story h3').textContent).toBe('Im Krater der City');
    expect(find('[data-pin="05"]').hidden).toBe(false);
    expect(find('[data-pin="08"]').hidden).toBe(false);
    expect(find('[data-layer=history]').closest('label').hidden).toBe(true);
    expect(find('[data-layer=sewer]').closest('label').hidden).toBe(true);
    expect(find('[data-distant] img').src).toContain('/landan/umland?review=token');
    for (const main of landan.places) {
        for (const place of [main, ...(main.alternatives ?? [])]) {
            find('[data-millan-directory]').click();
            find('#millan-index [data-locate="' + place.id + '"]').click();
            if (place.position) {
                expect(plate.open).toBe(true);
                expect(plate.querySelector('h3').textContent).toBe(main.id + ' · ' + place.title);
                plate.querySelector('[data-plate-close]').click();
            } else {
                expect(find('.millan-story h3').textContent).toBe(place.title);
                expect(find('[data-millan-body]').textContent).toBe(place.body);
                expect(find('[data-pin="' + place.id + '"] b').textContent).toBe(main.id);
                expect(map.getZoom()).toBe(place.zoom);
                if (main.group) expect(find('[data-millan-related] [aria-current=true]').textContent).toBe(place.title);
            }
        }
    }
    find('[data-region=landan]').click();
    expect(map.getZoom()).toBe(15);
    find('[data-millan-back]').click();
    expect(map.getCenter().distanceTo(home)).toBeLessThan(1);
    service.jump('landanBunker');
    await ready();
    expect(map.getZoom()).toBe(17);
    for (const [id, letter] of [['29', 'A'], ['31', 'D']]) {
        if (id === '31') find('[data-millan-related] [data-locate="31"]').click();
        const viewpoint = map.getCenter();
        find('[data-feature]').click();
        expect(plate.querySelector('h3').textContent.startsWith(letter)).toBe(true);
        plate.querySelector('[data-plate-close]').click();
        expect(map.getCenter().equals(viewpoint)).toBe(true);
        expect(find('[data-pin="' + id + '"]').getAttribute('aria-pressed')).toBe('true');
    }
    await service.changeFog(false, null);
    expect(service.active).toBe(false);
    expect(find('.millan-markers')).toBeNull();
    expect(find('[data-distant] img').hasAttribute('src')).toBe(false);
});

it('offers a retry instead of switching on a missing overview and preserves the previous fog layer on failure', async () => {
    const service = mount();
    fetch.mockResolvedValueOnce({ ok: false, status: 403 });
    service.jump('millan');
    await vi.waitFor(() => expect(find('.millan-status button').hidden).toBe(false));
    expect(service.active).toBe(false);
    find('.millan-status button').click();
    await ready();
    fetch.mockResolvedValueOnce({ ok: false, status: 404 });
    expect(await service.changeFog(false, null)).toBe(false);
    expect(map.getZoom()).toBe(15);
    expect(find('[data-layer=fog]').checked).toBe(true);
});

it.each([true, false])('keeps the active terrain on error and restores the chosen world tiles after leaving Millan (fog %s)', async fog => {
    prepareMap();
    root.insertAdjacentHTML('afterend', '<dialog id="mission-modal"></dialog><h3 id="mission-title"></h3>'
        + '<p id="mission-description"></p><span id="mission-duration"></span><button id="start-mission"></button>');
    find('dialog').close = vi.fn();
    Object.assign(root.dataset, {
        feedbackPosition: JSON.stringify({ lat: center.lat, lng: center.lng, zoom: 15, fog }),
        maxZoom: '12', worldZoom: '6', seaZoom: '9',
        tileUrl: '/fog/{z}/{x}/{y}', worldTileUrl: '/world/{z}/{x}/{y}',
    });
    const worldToggle = find('[data-maddraxiversum-fog]');
    const cityToggle = find('[data-layer=fog]');
    const dispose = mountMaddraxiversum(root);
    try {
        await vi.waitFor(() => expect(find('[data-millan]').hidden).toBe(false));
        const previous = root.querySelector('.leaflet-image-layer');
        expect(previous).not.toBeNull();
        expect(cityToggle.checked).toBe(fog);

        fetch.mockResolvedValueOnce({ ok: false, status: 403 });
        cityToggle.click();
        expect(worldToggle.disabled).toBe(true);
        await vi.waitFor(() => expect(worldToggle.disabled).toBe(false));
        expect(worldToggle.checked).toBe(fog);
        expect(cityToggle.checked).toBe(fog);
        expect(root.querySelector('.leaflet-image-layer')).toBe(previous);

        cityToggle.click();
        await vi.waitFor(() => expect(worldToggle.disabled).toBe(false));
        expect(worldToggle.checked).toBe(!fog);
        expect(cityToggle.checked).toBe(!fog);
        expect(previous.isConnected).toBe(false);
        find('[data-millan-back]').click();
        expect(find('[data-millan]').hidden).toBe(true);
        const layer = fog ? 'world' : 'fog';
        expect(root.querySelector(`img[src^="/${layer}/12/"]`)).not.toBeNull();
    } finally {
        dispose();
    }
});

it('keeps the decoded overview while using Z15 tiles if the panorama is missing', async () => {
    const service = mount();
    const get = fetch.getMockImplementation();
    fetch.mockImplementation(url => url.includes('panorama') ? Promise.resolve({ ok: false, status: 404 }) : get(url));
    service.jump('millan');
    await ready();
    expect(root.querySelectorAll('img.leaflet-image-layer')).toHaveLength(1);
    const tile = root.querySelector('img[src*="/millan/15/"]');
    expect(tile.src).toContain('?review=token');
    tile.dispatchEvent(new Event('error'));
    expect(tile.style.visibility).toBe('hidden');
    expect(service.active).toBe(true);
    expect(root.querySelector('img.leaflet-image-layer').naturalWidth).toBe(2304);
});

it('checks the pointer for quick zooms and constrains two-finger gestures without enabling detail elsewhere', async () => {
    mount();
    map.setView([45.4625, 9.365], 12, { animate: false });
    map.setZoomAround(L.point(999, 360), 15);
    expect(fetch).not.toHaveBeenCalled();
    map.setView(center, 12, { animate: false });
    const gesture = (name, radius) => {
        const event = new Event(name, { bubbles: true, cancelable: true });
        event.touches = [{ clientX: 500-radius, clientY: 360 }, { clientX: 500+radius, clientY: 360 }];
        root.dispatchEvent(event);
    };
    gesture('touchstart', 35);
    gesture('touchmove', 70);
    await ready();
    expect(map.getZoom()).toBe(13);
    gesture('touchmove', 280);
    expect(map.getZoom()).toBe(15);
    gesture('touchend', 0);
    map.setZoomAround(L.point(500, 360), 18);
    expect(map.getZoom()).toBe(18);
    map.setZoom(11);
    expect(map.getZoom()).toBe(11);
    expect(map.getMaxZoom()).toBe(12);
});
