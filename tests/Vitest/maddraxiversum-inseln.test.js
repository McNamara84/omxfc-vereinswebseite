import L from 'leaflet';
import { expect, it } from 'vitest';
import { atlasAt, camera, cameraLimits, detailArea, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { inselnAtlas, inselnPaths, inselnPin, inselnTargets, islandPlaces } from '../../resources/js/maddraxiversum-inseln';
import places from '../../resources/maps/maddraxiversum/places.json';
import journeys from '../../resources/maps/maddraxiversum/journeys.json';
import data from '../../resources/maps/maddraxiversum/inseln/catalog.json';
import grid from '../../resources/maps/maddraxiversum/inseln/bounds.json';
import manifest from '../../resources/maps/maddraxiversum/inseln/manifest.json';
import mask from '../../resources/maps/maddraxiversum/fog/sveedi.json';

const site = id => data.places.find(p => p.id === id);
const point = p => L.latLng([...p.points[0]].reverse());

it('registers the thirteen islands and the separate former Eluu rock without a second purchase', () => {
    expect(Object.keys(mask).filter(key => key.startsWith('Insel '))).toHaveLength(14);
    expect(mask['Insel 27']).toBeDefined();
    expect(point(site('27')).lat).toBeLessThan(point(site('02')).lat);
    expect(point(site('27')).lng).toBeLessThan(point(site('02')).lng);
    expect(site('27').aliases).toContain('Eluu-Insel');
    expect(places.filter(p => p.region === 'sveedi')).toHaveLength(13);
    expect(places.find(p => p.name === 'Dorf am Palast')).toBeUndefined();
    expect(site('02').aliases).toContain('Dorf am Palast');
    for (const p of places.filter(p => islandPlaces[p.detailTarget])) {
        expect([p.lon, p.lat]).toEqual(site(islandPlaces[p.detailTarget]).points[0]);
    }
    expect(journeys.books.find(b => b.number === 24).point).toEqual([...site('01').points[0]].reverse());
});

it('indexes 57 entries and 19 subentries with valid targets on the map or the appropriate plate', () => {
    const ids = data.places.map(p => p.id);
    expect(ids.filter(id => id.length === 2).map(Number)).toEqual(Array.from({ length: 57 }, (_, i) => i+1));
    expect(new Set(ids).size).toBe(76);
    expect(inselnAtlas.groups.flatMap(([, start, end]) => ids.slice(start, end))).toEqual(ids);
    for (const p of data.places) {
        if (p.points) expect(positionZoom(point(p), p.zoom, grid)).toBe(p.zoom);
        else if (p.section) expect(data.plates[p.section][p.id]).toHaveLength(2);
        else expect(['22', '23', '26']).toContain(p.id);
        for (const id of p.related ?? []) expect(site(id)).toBeDefined();
    }
    for (const key of Object.keys(inselnAtlas.tabs)) {
        const [coords, zoom] = inselnTargets[key];
        expect(atlasAt(L.latLng(coords))).toBe('inseln');
        expect(inselnAtlas.region(L.latLng(coords), zoom)).toBe(key);
    }
    for (const [tab, id] of Object.entries({ inselnHaupt: '10', inselnBerg: '11', inselnSpeer: '21b', inselnKueste: '28', inselnFels: '27' })) {
        expect(L.latLng(inselnTargets[tab][0]).equals(point(site(id)))).toBe(true);
    }
    expect(manifest.coverage[13]).toEqual([grid.country.slice(1)]);
    expect(Object.keys(grid.areas)).toHaveLength(6);
    expect(Object.keys(data.plates.inselgruppe)).toHaveLength(19);
    expect(Object.keys(data.plates.festungsschnitt).sort()).toEqual(['03', '35', '35a', '35b', '35c', '48']);
});

it('hides both secret paths and their exits by default, keeping the north bay accessible', () => {
    const map = L.map(document.createElement('div')).setView(point(site('01')), 14);
    expect(inselnPaths(map, data.lines, false)).toBeNull();
    for (const id of ['03', '48']) {
        expect(inselnPin(site(id), false, 15)).toBe(false);
        expect(inselnPin(site(id), true, 15)).toBe(true);
    }
    expect(inselnPin(site('04'), false, 14)).toBe(true);
    expect(data.lines.nord[0]).toEqual(site('01').points[0]);
    expect(data.lines.sued.at(-1)).toEqual(site('48').points[0]);
    const layer = inselnPaths(map, data.lines, true);
    expect(layer.getLayers()).toHaveLength(data.lines.exits.length + 4);
    layer.remove();
    map.remove();
});

it.each([[320, 568], [390, 844], [1512, 916], [1441, 901], [3840, 2160], [5120, 1440]])(
    'keeps a %i × %i camera in its active island even if the zoom centre falls at sea', (width, height) => {
        const map = {
            getSize: () => L.point(width, height),
            project: (p, z) => L.CRS.EPSG3857.latLngToPoint(L.latLng(p), z),
            unproject: (p, z) => L.CRS.EPSG3857.pointToLatLng(L.point(p), z),
        };
        const between = L.latLng(inselnTargets.inselnWest[0]);
        expect(positionZoom(between, 18, grid)).toBe(15);
        expect(cameraLimits(16, map.getSize(), grid, between)).toBeNull();
        for (const key of Object.keys(grid.areas)) {
            const focus = L.latLng(inselnTargets[key][0]);
            expect(detailArea(focus, grid)).toBe(key);
            for (let z = 13; z <= 18; z++) {
                const c = cameraLimits(z, map.getSize(), grid, focus);
                const view = camera(map, between, z, 1, grid, focus);
                const pixel = map.project(view.center, z);
                expect(view.zoom).toBe(z);
                expect(Math.min(pixel.x-c.west, c.east-pixel.x, pixel.y-c.north, c.south-pixel.y)).toBeGreaterThan(-1e-6);
            }
        }
    });
