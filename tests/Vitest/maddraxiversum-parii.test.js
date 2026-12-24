import L from 'leaflet';
import { expect, it } from 'vitest';
import { atlasAt, atlasUrl, camera, cameraLimits, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { pariiAtlas, pariiLocations, pariiPaths, pariiPin, pariiTargets, seineView } from '../../resources/js/maddraxiversum-parii';
import places from '../../resources/maps/maddraxiversum/places.json';
import journeys from '../../resources/maps/maddraxiversum/journeys.json';
import data from '../../resources/maps/maddraxiversum/parii/catalog.json';
import grid from '../../resources/maps/maddraxiversum/parii/bounds.json';
import manifest from '../../resources/maps/maddraxiversum/parii/manifest.json';

const locations = pariiLocations(data.places);
const site = id => locations.find(p => p.id === id);
const point = p => L.latLng([...p.points[0]].reverse());

it('keeps MX 14 and the Fraace marker separate from the centre of the wall', () => {
    expect(places.filter(p => p.region === 'fraace')).toHaveLength(17);
    const matches = places.filter(p => p.detailTarget === 'parii');
    expect(matches).toHaveLength(1);
    expect(matches[0]).toMatchObject({ name: 'Parii', type: 'ruin', minZoom: 7, lat: 48.856667, lon: 2.351667,
        aliases: ['Parii (Stadt)', 'Parii (Taratzen-Welt)', 'Paris'] });
    expect(journeys.books.find(b => b.number === 14).point).toEqual([48.85667, 2.35167]);
    expect(point(site('01')).distanceTo([matches[0].lat, matches[0].lon])).toBeGreaterThan(4100);
    expect(grid.circle).toEqual([48.85837, 2.29448, 25000]);
    const root = { dataset: { worldPariiUrl: '/welt/parii/__asset__' } };
    expect(atlasUrl(root, 'parii', true)).toBeFalsy();
    expect(atlasUrl(root, 'parii', false)).toBe(root.dataset.worldPariiUrl);
    for (const [tab, [center, zoom]] of Object.entries(pariiTargets)) {
        const p = L.latLng(center);
        expect(pariiAtlas.region(p, zoom)).toBe(tab);
        expect(atlasAt(p)).toBe('parii');
    }
});

it('indexes 34 entries and keeps decorative landmarks and the main world off the map', () => {
    const ids = data.places.map(p => p.id);
    expect(ids.map(Number)).toEqual(Array.from({ length: 47 }, (_, i) => i+1)
        .filter(n => n <= 14 || (n >= 23 && n <= 41) || n === 47));
    expect(pariiAtlas.groups.flatMap(([, start, end]) => ids.slice(start, end))).toEqual(ids);
    expect(locations.filter(p => p.number === '47').map(p => p.id)).toEqual(['47a', '47b', '47c', '47d']);
    expect(site('47').points).toBeUndefined();
    expect(new Set(site('47').alternatives.map(p => p.body)).size).toBe(4);
    expect(locations.filter(p => p.body.includes('Beelinn')).map(p => p.id)).toEqual(['36']);
    for (const p of locations.filter(p => p.points)) {
        expect(positionZoom(point(p), p.zoom, grid)).toBe(p.zoom);
        for (const id of p.related) expect(site(id)).toBeDefined();
        if (p.number === '47') {
            const distance = point(p).distanceTo(point(site('01')));
            expect(distance).toBeGreaterThan(24000);
            expect(distance).toBeLessThan(25000);
        }
    }
    for (const p of data.overview) expect(site(p.id).points).toHaveLength(1);
    expect(manifest.overview).toEqual([5376, 4864]);
    expect(manifest.coverage[15][0]).toEqual(grid.city.slice(1));
    expect(manifest.coverage[18]).toHaveLength(5);
});

it('uses two independent sections and one reconstructed sewer ending at the foot of the tower', () => {
    for (const [cut, ids] of [['turmschnitt', ['31', '32', '33', '34']], ['palastschnitt', ['23', '24', '25', '26', '27']]]) {
        const stations = locations.filter(p => p.section === cut);
        expect(stations.map(p => p.id)).toEqual(ids);
        for (const p of stations) expect(p.position.every(v => v > 0 && v < 100)).toBe(true);
    }
    expect(site('23').points).toEqual(site('24').points);
    expect(site('01').points).toEqual(site('31').points);
    expect(data.lines.sewer[0]).toEqual(site('30').points[0]);
    expect(data.lines.sewer.at(-1)).toEqual(site('31').points[0]);
    const map = L.map(document.createElement('div')).setView(point(site('01')), 16);
    for (const sewer of [false, true]) {
        expect(pariiPin(site('01'), sewer)).toBe(!sewer);
        expect(pariiPin(site('31'), sewer)).toBe(sewer);
        const group = pariiPaths(map, data.lines, sewer);
        expect(group.getLayers()).toHaveLength(sewer ? 2 : 0);
        group.remove();
    }
    map.remove();
});

it.each([[320, 200, 13], [390, 310, 13], [1000, 720, 14], [1152, 768, 15], [3840, 2160, 15], [5120, 1440, 15]])(
    'fits both banks and clips eight bearings on a %i × %i display', (width, height, expected) => {
        const map = {
            getSize: () => L.point(width, height),
            project: (p, z) => L.CRS.EPSG3857.latLngToPoint(L.latLng(p), z),
            unproject: (p, z) => L.CRS.EPSG3857.pointToLatLng(L.point(p), z),
        };
        const [center, zoom] = seineView(map);
        expect(zoom).toBe(expected);
        expect(pariiAtlas.region(center, zoom)).toBe('parii');
        const tower = point(site('01'));
        for (const p of [tower, point(site('02'))]) {
            const delta = map.project(p, zoom).subtract(map.project(center, zoom));
            expect(Math.abs(delta.x)).toBeLessThan(width/2 - 22);
            expect(Math.abs(delta.y)).toBeLessThan(height/2 - 22);
        }
        for (let z = 13; z <= 18; z++) expect(cameraLimits(z, map.getSize(), grid)).not.toBeNull();
        for (let i = 0; i < 8; i++) {
            const angle = i * Math.PI / 4;
            const outside = L.latLng(tower.lat + .27*Math.cos(angle), tower.lng + .41*Math.sin(angle));
            expect(positionZoom(outside, 13, grid)).toBe(12);
            const view = camera(map, outside, 15, 1, grid);
            expect(positionZoom(view.center, 15, grid)).toBe(15);
            expect(view.center.distanceTo(tower)).toBeGreaterThan(24990);
            expect(view.center.distanceTo(tower)).toBeLessThanOrEqual(25000);
        }
    });
