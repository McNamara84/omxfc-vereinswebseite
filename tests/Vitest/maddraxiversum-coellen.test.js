import { expect, it } from 'vitest';
import L from 'leaflet';
import { atlasAt, atlasUrl, cameraLimits, pixels, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { coellenAction, coellenRegion, coellenTargets } from '../../resources/js/maddraxiversum-coellen';
import grid from '../../resources/maps/maddraxiversum/coellen/bounds.json';
import data from '../../resources/maps/maddraxiversum/coellen/catalog.json';
import places from '../../resources/maps/maddraxiversum/places.json';

const point = ([lng, lat]) => L.latLng(lat, lng);
const anchor = id => data.places.find(p => p.id === id).points[0];

it('retains the original numbering while excluding Hauptwelt sites and the historical hedge', () => {
    const ids = data.places.map(place => place.id);
    const omitted = [7, 8, 13, 14, 29, 35, 36, 37, 38];
    expect(ids).toEqual(Array.from({ length: 39 }, (_, i) => i + 1)
        .filter(i => !omitted.includes(i)).map(i => String(i).padStart(2, '0')));
    for (const entry of [...data.places, ...data.events, data.wall]) {
        for (const ref of entry.related) expect(ids).toContain(ref);
    }
    expect(data.events.map(e => e.year)).toEqual(['2549', '2550', '2551', '2556']);
    expect(data.wall.id).toBe('35');
    expect(data.overview.map(p => p.id)).toEqual(['32', '33', '34', '39']);
    expect(data.stations).toHaveLength(3);
    expect(data.places.filter(p => p.underground).map(p => p.id)).toEqual(['12', '25', '31']);
    for (const id of ['12', '24', '25', '31']) expect(data.lines.sewer.flat()).toContainEqual(anchor(id));
});

it('matches the 50 km world contour and its bend at Siegburg', () => {
    const city = places.find(p => p.name === 'Coellen');
    expect(city.detailTarget).toBe('coellen');
    const center = L.latLng(city.lat, city.lon);
    const wall = data.lines.wall.map(point);
    expect(wall[0]).toEqual(wall.at(-1));
    expect(wall[0]).toEqual(point(anchor('34')));
    expect(center.distanceTo(wall[0])).toBeCloseTo(23078, -1);
    expect(wall[180].distanceTo(wall[540])).toBeCloseTo(50000, -1);
    for (const place of data.places) {
        for (const coords of place.points) {
            const location = point(coords);
            expect(center.distanceTo(location)).toBeLessThan(25000);
            expect(atlasAt(location)).toBe('coellen');
            expect(positionZoom(location, place.zoom, grid)).toBe(place.zoom);
        }
    }
});

it('distinguishes all five areas and never borrows a world-only URL in personal mode', () => {
    for (const [region, [coords, zoom]] of Object.entries(coellenTargets)) {
        const center = L.latLng(coords);
        expect(coellenRegion(center, zoom)).toBe(region);
        expect(atlasAt(center)).toBe('coellen');
    }
    const root = { dataset: { worldCoellenUrl: '/welt/coellen/__asset__' } };
    expect(atlasUrl(root, 'coellen', true)).toBeFalsy();
    expect(atlasUrl(root, 'coellen', false)).toBe(root.dataset.worldCoellenUrl);
    expect(positionZoom(point(anchor('34')), 18)).toBe(15);
    expect(positionZoom(point(anchor('18')), 18)).toBe(18);
});

it('keeps the descent from the castle to the crater floor within site 18 on the right bank', () => {
    const region = 'schaelsick';
    const castle = data.places.find(p => p.id === '17');
    const crater = data.places.find(p => p.id === coellenAction(region, castle, 16).place);
    expect(crater.id).toBe('18');
    const { center, zoom } = coellenAction(region, crater, crater.zoom);
    expect(zoom).toBe(18);
    expect(coellenRegion(L.latLng(center), zoom)).toBe(region);
    expect(positionZoom(L.latLng(center), zoom, grid)).toBe(zoom);
    expect(coellenAction(region, crater, zoom).place).toBe(crater.id);
    expect(coellenAction(region, data.wall, 13)).toBeNull();
});

it.each([[390, 844], [1440, 900], [1441, 901], [3840, 2160], [5120, 1440]])(
    'keeps the Doyzland drag buffer covered at %i × %i', (x, y) => {
        for (let z = 13; z <= 18; z++) {
            const c = cameraLimits(z, { x, y }, grid);
            const [west, north, east, south] = pixels(grid.overview, z);
            expect(Math.min(c.west - x/2 - west, c.north - y/2 - north,
                east - c.east - x/2, south - c.south - y/2)).toBeGreaterThanOrEqual(17);
        }
    },
);
