import L from 'leaflet';
import { expect, it } from 'vitest';
import { atlasAt, atlasUrl, cameraLimits, pixels, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { lakeView, landanAtlas, landanLocations, landanTargets } from '../../resources/js/maddraxiversum-landan';
import { mountPlate } from '../../resources/js/maddraxiversum-zueri';
import template from '../../resources/views/maddraxiversum/millan.blade.php?raw';
import places from '../../resources/maps/maddraxiversum/places.json';
import journeys from '../../resources/maps/maddraxiversum/journeys.json';
import data from '../../resources/maps/maddraxiversum/landan/catalog.json';
import grid from '../../resources/maps/maddraxiversum/landan/bounds.json';
import manifest from '../../resources/maps/maddraxiversum/landan/manifest.json';

const locations = landanLocations(data.places);

it('preserves both world markers, aliases and the MX 17 journey separate from the temple', () => {
    const matches = places.filter(p => p.detailTarget?.startsWith('landan'));
    expect(matches).toHaveLength(2);
    expect(matches[0]).toMatchObject({ name: 'Landán', type: 'ruin', detailTarget: 'landan', lat: 51.5108, lon: -0.1224,
        aliases: ['London', 'London (Apokalypse-2012-Welt)'], minZoom: 7 });
    expect(matches[1]).toMatchObject({ name: 'Bunker London', type: 'bunker', detailTarget: 'landanBunker',
        lat: 51.499444, lon: -0.124167, aliases: ['Community London'], minZoom: 12 });
    expect(journeys.books.find(b => b.number === 17).point).toEqual([51.5194, -0.127]);
    expect(data.places[4].points[0]).toEqual([-0.08843, 51.5142]);
    for (const [tab, [center, zoom]] of Object.entries(landanTargets)) {
        const point = L.latLng(center);
        expect(landanAtlas.region(point, zoom)).toBe(tab === 'landanBunker' ? 'westminster' : tab);
        expect(atlasAt(point)).toBe('landan');
    }
    const root = { dataset: { worldLandanUrl: '/welt/landan/__asset__' } };
    expect(atlasUrl(root, 'landan', true)).toBeFalsy();
    expect(atlasUrl(root, 'landan', false)).toBe(root.dataset.worldLandanUrl);
});

it('indexes 45 groups with 59 distinct destinations, keeping the regional diagram outside Leaflet', () => {
    const ids = data.places.map(p => p.id);
    expect(ids).toEqual(Array.from({ length: 45 }, (_, i) => String(i + 1).padStart(2, '0')));
    expect(landanAtlas.groups.flatMap(([, start, end]) => ids.slice(start, end))).toEqual(ids);
    expect(new Set(locations.map(p => p.id)).size).toBe(59);
    expect(data.places.filter(p => p.group).map(p => p.id)).toEqual(['02', '03', '12', '18', '21', '25', '45']);
    expect(locations.filter(p => p.number === '03').map(p => p.title)).toEqual([
        'Hungerford Bridge', 'Waterloo Bridge', 'Blackfriars Bridge', 'Vauxhall Bridge', 'Brücke an der Klinik',
    ]);
    const local = locations.filter(p => p.points);
    expect(local).toHaveLength(50);
    for (const place of local) {
        const [[lng, lat]] = place.points;
        expect(positionZoom({ lat, lng }, place.zoom, grid)).toBe(place.zoom);
        for (const ref of place.related) expect(local.some(p => p.id === ref)).toBe(true);
        expect(place.source && place.state && place.location && place.body).toBeTruthy();
    }
    for (const place of [...locations.filter(p => p.number >= '38'), ...data.stations]) {
        expect(place.points).toBeUndefined();
        expect(place.position).toHaveLength(2);
        expect(place.position.every(n => n > 0 && n < 100)).toBe(true);
    }
    for (const sheet of [locations.filter(p => p.position), data.stations]) {
        for (const [i, { position: [x, y] }] of sheet.entries()) {
            for (const { position: [a, b] } of sheet.slice(i + 1)) {
                expect(Math.max(Math.abs(x-a)*3.2, Math.abs(y-b)*3.2*2/3)).toBeGreaterThanOrEqual(44);
            }
        }
    }
});

it.each([[390, 310, 14], [360, 240, 13], [1152, 768, 15], [1441, 901, 16], [3840, 2160, 16], [5120, 1440, 16]])(
    'fits island and towers into %i × %i with room for controls', (width, height, expected) => {
        const map = {
            getSize: () => L.point(width, height),
            project: (p, z) => L.CRS.EPSG3857.latLngToPoint(L.latLng(p), z),
            unproject: (p, z) => L.CRS.EPSG3857.pointToLatLng(p, z),
        };
        const [center, zoom] = lakeView(map);
        expect(zoom).toBe(expected);
        expect(landanAtlas.region(center, zoom)).toBe('landan');
        for (const p of [[51.5142, -0.08843], [51.5064, -0.0769], [51.5046, -0.0731]]) {
            const delta = map.project(p, zoom).subtract(map.project(center, zoom));
            expect(Math.abs(delta.x)).toBeLessThan(width/2 - 22);
            expect(Math.abs(delta.y)).toBeLessThan(height/2 - 22);
        }
        expect(manifest.overview).toEqual([4096, 3072]);
        for (let z = 13; z <= 18; z++) {
            const [west, north, east, south] = pixels(grid.overview, z);
            const c = cameraLimits(z, map.getSize(), grid);
            expect(c.west - width/2).toBeGreaterThan(west);
            expect(c.east + width/2).toBeLessThan(east);
            expect(c.north - height/2).toBeGreaterThan(north);
            expect(c.south + height/2).toBeLessThan(south);
        }
    });

it('starts the bunker at either entrance, preserves signed URLs and distinguishes both villages', () => {
    const shell = document.createElement('div');
    shell.innerHTML = template;
    const dialog = shell.querySelector('dialog');
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => { dialog.open = false; };
    const controller = new AbortController();
    const plate = mountPlate(dialog, controller.signal);
    const url = '/landan/__asset__?review=token';
    const title = () => dialog.querySelector('h3').textContent;
    const image = dialog.querySelector('img');
    plate.open('bunker', data, url, null, 'D');
    expect(image.src).toContain('/bunker?review=token');
    expect(title()).toBe('D · Im Brückensockel');
    const labels = dialog.querySelector('[data-plate-labels]');
    labels.click();
    expect(labels.getAttribute('aria-pressed')).toBe('false');
    expect(dialog.querySelectorAll('.atlas-drawing button')).toHaveLength(4);
    dialog.querySelector('.atlas-choices button:nth-child(2)').click();
    expect(title()).toBe('B · Die Vorhalle');
    plate.close();
    plate.open('bunker', data, url);
    expect(title()).toBe('A · Das aufgerissene Tor');
    expect(labels.getAttribute('aria-pressed')).toBe('true');
    plate.close();
    plate.open('umland', { places: locations }, url, null, '45b');
    expect(title()).toBe('45 · Dörfer auf den Osthügeln');
    expect(dialog.querySelectorAll('.atlas-drawing button')).toHaveLength(9);
    dialog.querySelector('.atlas-choices button:nth-child(8)').click();
    expect(title()).toBe('45 · Dörfer auf den Westhügeln');
    expect(dialog.querySelector('[data-compare]').hidden).toBe(true);
    controller.abort();
    expect(dialog.open).toBe(false);
    expect(image.hasAttribute('src')).toBe(false);
});
