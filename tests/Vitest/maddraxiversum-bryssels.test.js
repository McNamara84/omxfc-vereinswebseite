import L from 'leaflet';
import { expect, it } from 'vitest';
import { atlasAt, atlasUrl, cameraLimits, pixels, positionZoom } from '../../resources/js/maddraxiversum-millan-bounds';
import { brysselsAtlas, brysselsTargets } from '../../resources/js/maddraxiversum-bryssels';
import { mountPlate } from '../../resources/js/maddraxiversum-zueri';
import template from '../../resources/views/maddraxiversum/millan.blade.php?raw';
import places from '../../resources/maps/maddraxiversum/places.json';
import journeys from '../../resources/maps/maddraxiversum/journeys.json';
import data from '../../resources/maps/maddraxiversum/bryssels/catalog.json';
import grid from '../../resources/maps/maddraxiversum/bryssels/bounds.json';
import manifest from '../../resources/maps/maddraxiversum/bryssels/manifest.json';

it('moves the only Bryssels marker to the MX 15 anchor while retaining the old town only inside the atlas', () => {
    const matches = places.filter(p => p.name === 'Bryssels' || p.aliases?.includes('Brüssel'));
    expect(matches).toHaveLength(1);
    const [city] = matches;
    expect(city).toMatchObject({ type: 'city', category: 'Dorf', detailTarget: 'bryssels', minZoom: 7 });
    expect(journeys.books.find(b => b.number === 15).point).toEqual([city.lat, city.lon]);
    expect(data.places[0].points).toEqual([[city.lon, city.lat]]);
    expect(data.places[24].points).toEqual([[4.363056, 50.843333]]);
    expect(places.some(p => p.lat === 50.843333 && p.lon === 4.363056)).toBe(false);
    expect(brysselsTargets.bryssels[1]).toBe(16);
});

it('keeps 31 local places, all their sites and six schematic destinations in one ordered directory', () => {
    const ids = data.places.map(p => p.id);
    expect(ids).toEqual(Array.from({ length: 37 }, (_, i) => String(i + 1).padStart(2, '0')));
    expect(brysselsAtlas.groups.flatMap(([, start, end]) => ids.slice(start, end))).toEqual(ids);
    expect(data.places.filter(p => p.sites).map(p => [p.id, p.points.length])).toEqual([['10', 2], ['23', 2], ['28', 3]]);
    for (const place of data.places.slice(0, 31)) {
        for (const [lng, lat] of place.points) {
            expect(atlasAt({ lat, lng })).toBe('bryssels');
            expect(positionZoom({ lat, lng }, place.zoom, grid)).toBe(place.zoom);
        }
        for (const ref of place.related) expect(ids.slice(0, 31)).toContain(ref);
    }
    for (const place of data.places.slice(31)) {
        expect(place.points).toBeUndefined();
        expect(place.position).toHaveLength(2);
        expect(place.position.every(n => n > 0 && n < 100)).toBe(true);
    }
    expect(data.places[34].position[0]).toBeGreaterThan(50);
    expect(data.places[34].position[1]).toBeLessThan(50);
    expect(Object.keys(data.lines).sort()).toEqual(['03', '22']);
    for (const [name, [center, zoom]] of Object.entries(brysselsTargets)) {
        expect(brysselsAtlas.region(L.latLng(center), zoom)).toBe(name);
    }
});

it('keeps the complete camera over Beljeq for every zoom and limits the airport to Z15', () => {
    const root = { dataset: { worldBrysselsUrl: '/welt/bryssels/__asset__' } };
    expect(atlasUrl(root, 'bryssels', true)).toBeFalsy();
    expect(atlasUrl(root, 'bryssels', false)).toBe(root.dataset.worldBrysselsUrl);
    expect(positionZoom(L.latLng(50.9, 4.485), 18)).toBe(15);
    expect(positionZoom(L.latLng(50.895, 4.341), 18)).toBe(18);
    expect(manifest.overview).toEqual([3840, 2816]);
    for (const [width, height] of [[390, 844], [1440, 900], [1441, 901], [3840, 2160], [5120, 1440]]) {
        for (let z = 13; z <= 18; z++) {
            const [x0, y0, x1, y1] = pixels(grid.overview, z);
            const c = cameraLimits(z, L.point(width, height), grid);
            expect(c.west - width / 2).toBeGreaterThan(x0);
            expect(c.east + width / 2).toBeLessThan(x1);
            expect(c.north - height / 2).toBeGreaterThan(y0);
            expect(c.south + height / 2).toBeLessThan(y1);
        }
    }
});

it('keeps the selected detail across a comparison and never carries the past into a new view', () => {
    const shell = document.createElement('div');
    shell.innerHTML = template;
    const dialog = shell.querySelector('dialog');
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => { dialog.open = false; };
    const controller = new AbortController();
    const plate = mountPlate(dialog, controller.signal);
    const url = '/bryssels/__asset__?review=token';
    const title = () => dialog.querySelector('h3').textContent;
    const toggle = dialog.querySelector('[data-compare]');
    const asset = dialog.querySelector('img');
    plate.open('kugeln', data, url);
    expect(dialog.querySelectorAll('.atlas-drawing button')).toHaveLength(4);
    dialog.querySelector('.atlas-choices button:nth-child(3)').click();
    expect(title()).toBe('C · Das letzte Seil');
    toggle.click();
    expect(asset.src).toContain('/kugeln-2516?review=token');
    expect(title()).toBe('C · Der Korbaufzug');
    toggle.click();
    expect(title()).toBe('C · Das letzte Seil');
    toggle.click();
    plate.close();
    plate.open('kugeln', data, url);
    expect(asset.src).toContain('/kugeln?review=token');
    plate.close();
    plate.open('beljeq', data, url, null, '35');
    expect(toggle.hidden).toBe(true);
    expect(title()).toBe('35 · Dorf in den Dünen');
    expect(dialog.querySelectorAll('.atlas-drawing button')).toHaveLength(6);
    dialog.querySelector('.atlas-choices button:last-child').click();
    expect(title()).toBe('37 · Versunkenes Land');
    controller.abort();
    expect(dialog.open).toBe(false);
    expect(asset.hasAttribute('src')).toBe(false);
});
