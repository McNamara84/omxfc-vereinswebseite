import L from 'leaflet';
import { afterEach, expect, it, vi } from 'vitest';
import { mountAtlas } from '../../resources/js/maddraxiversum-millan';
import { atlasAt, cameraLimits, pixels, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { feedbackPosition } from '../../resources/js/maddraxiversum-feedback';
import { zueriRegion } from '../../resources/js/maddraxiversum-zueri';
import grid from '../../resources/maps/maddraxiversum/zueri/bounds.json';
import data from '../../resources/maps/maddraxiversum/zueri/catalog.json';
import manifest from '../../resources/maps/maddraxiversum/zueri/manifest.json';
import journeys from '../../resources/maps/maddraxiversum/journeys.json';
import places from '../../resources/maps/maddraxiversum/places.json';
import millan from '../../resources/maps/maddraxiversum/millan/catalog.json';
import other from '../../resources/maps/maddraxiversum/millan/manifest.json';
import template from '../../resources/views/maddraxiversum/millan.blade.php?raw';

const center = L.latLng(47.3677, 8.5397);
const find = selector => document.querySelector(selector);
let map, controller;

function mount(personal = true) {
    const levels = Array.from({ length: 8 }, (_, i) => '<button data-level="' + (11 + i) + '"></button>');
    document.body.innerHTML = '<div><input data-maddraxiversum-labels checked type="checkbox">'
        + '<input data-maddraxiversum-fog checked type="checkbox"><div id="map" data-millan-url="/millan/__asset__" '
        + 'data-world-zueri-url="/welt/zueri/__asset__"></div>'
        + template.replace(/@for[^]*?@endfor/, levels.join('')) + '</div>';
    const root = find('#map');
    const dialog = find('.atlas-plate');
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => { dialog.open = false; };
    if (personal) root.dataset.zueriUrl = '/zueri/__asset__?review=token';
    Object.defineProperties(root, { clientWidth: { value: 1000 }, clientHeight: { value: 720 } });
    vi.stubGlobal('ResizeObserver', class { observe() {} disconnect() {} });
    vi.stubGlobal('fetch', vi.fn(async url => ({
        ok: true,
        json: async () => url.includes('millan') ? { ...millan, coverage: other.coverage } : { ...data, coverage: manifest.coverage },
        blob: async () => new Blob([], { type: url.includes('millan') ? 'image/millan' : 'image/zueri' }),
    })));
    vi.stubGlobal('Image', class {
        constructor() {
            const img = document.createElement('img');
            img.decode = async () => {
                const [w, h] = img.src.includes('millan') ? [2304, 1792] : manifest.overview;
                Object.defineProperties(img, { naturalWidth: { value: w }, naturalHeight: { value: h } });
            };
            return img;
        }
    });
    vi.stubGlobal('URL', class extends URL {
        static createObjectURL = blob => 'blob:' + blob.type;
        static revokeObjectURL = vi.fn();
    });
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

it('keeps 26 numbered places separate from paths and internal vault stations', () => {
    const ids = data.places.map(p => p.id);
    expect(ids).toEqual(Array.from({ length: 26 }, (_, i) => String(i + 1).padStart(2, '0')));
    expect(data.routes.map(r => r.id)).toEqual(Object.keys(data.lines));
    for (const item of [...data.places, ...data.routes]) {
        for (const key of item.related) expect(ids).toContain(key);
    }
    for (const place of data.places) {
        for (const [lng, lat] of place.points) {
            expect(atlasAt({ lat, lng })).toBe('zueri');
            expect(positionZoom({ lat, lng }, place.zoom)).toBe(place.zoom);
        }
    }
    expect(data.lines.boat[0]).toEqual(data.places[25].points[0]);
    expect(data.lines.foot[0]).toEqual(data.lines.boat.at(-1));
    expect(data.lines.foot.at(-1)).toEqual(data.places[0].points[0]);
    expect(zueriRegion(center, 15)).toBe('zueri');
    expect(zueriRegion({ lat: 47.33, lng: 8.5397 }, 15)).toBe('temple');
});

it('matches the MX 8 landing and the bunker across the world and detail maps', () => {
    const boat = journeys.legs.find(leg => leg.book === 8 && leg.mode === 'sea');
    expect(boat.path).toEqual(data.lines.boat.map(([lng, lat]) => [lat, lng]));
    const bunker = places.find(place => place.detailTarget === 'temple');
    expect([bunker.lon, bunker.lat]).toEqual(data.places.find(p => p.id === '15').points[0]);
});

it.each([[390, 844], [1440, 900], [1441, 901], [3840, 2160], [5120, 1440]])(
    'keeps the Suizza overview behind all camera positions at %i × %i', (x, y) => {
        for (let z = 13; z <= 18; z++) {
            const c = cameraLimits(z, { x, y }, grid);
            const [west, north, east, south] = pixels(grid.overview, z);
            expect(Math.min(c.west - x/2 - west, c.north - y/2 - north,
                east - c.east - x/2, south - c.south - y/2)).toBeGreaterThanOrEqual(17);
        }
    },
);

it('allows admin world access only on the active layer and clears every image on returning to fog', async () => {
    const atlas = mount(false);
    const root = find('#map');
    expect(atlas.canJump('zueri')).toBe(false);
    expect(map.getMaxZoom()).toBe(12);
    root.dataset.feedbackPosition = JSON.stringify({ ...center, zoom: 18, fog: true });
    expect(feedbackPosition(root, 12)).toBeNull();
    await atlas.changeFog(false, null);
    atlas.jump('temple');
    await vi.waitFor(() => expect(atlas.active).toBe(true));
    expect(find('.millan-story h3').textContent).toBe('Tempel des schlafenden Königs');
    await atlas.changeFog(true, null);
    expect(find('[data-millan]').hidden).toBe(true);
    expect(find('.leaflet-image-layer')).toBeNull();
    expect(map.getZoom()).toBe(12);
    expect(fetch.mock.calls.every(([url]) => url.startsWith('/welt/zueri/'))).toBe(true);
});

it('keeps the viewport through the cutaway, links historical paths and reuses the map for Millan', async () => {
    const atlas = mount();
    atlas.jump('zueri');
    await vi.waitFor(() => expect(map.getZoom()).toBe(15));
    expect(find('[data-layer=sewer]').closest('label').hidden).toBe(true);
    expect(find('.atlas-plate img').getAttribute('src')).toBeNull();
    const before = map.getCenter();
    find('[data-feature]').click();
    expect(find('.atlas-plate').open).toBe(true);
    expect(find('.atlas-plate img').src).toContain('/zueri/gruft?review=token');
    expect(document.querySelectorAll('.atlas-choices button')).toHaveLength(4);
    find('.atlas-choices button:last-child').click();
    expect(find('.atlas-description h3').textContent).toContain('Goldsaal');
    find('[data-plate-close]').click();
    expect(find('.atlas-plate').open).toBe(false);
    expect(map.getCenter()).toEqual(before);
    expect(map.getZoom()).toBe(15);
    find('[data-millan-close]').click();
    find('[data-layer=history]').click();
    find('[data-route=boat]').click();
    expect(find('.millan-story h3').textContent).toBe('Nächtliche Überfahrt');
    find('[data-millan-directory]').click();
    expect(document.querySelectorAll('#millan-index button')).toHaveLength(26);
    find('#millan-index [data-locate="17"]').click();
    map.zoomIn();
    expect(map.getZoom()).toBe(15);
    expect(map.getCenter().lng).toBeCloseTo(9.003);
    find('[data-millan-back]').click();
    atlas.jump('millan');
    await vi.waitFor(() => expect(map.getZoom()).toBe(15));
    expect(document.querySelectorAll('#millan-index button')).toHaveLength(36);
    expect(find('[data-layer=sewer]').closest('label').hidden).toBe(false);
    expect(find('[data-layer=history]').checked).toBe(false);
    expect(find('[data-routes]').children).toHaveLength(0);
});
