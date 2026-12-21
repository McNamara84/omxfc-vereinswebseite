import { expect, it, vi } from 'vitest';
import L from 'leaflet';
import { mountMaddraxiversum } from '../../resources/js/maddraxiversum';

// Use Leaflet's grid here. Calling createTile directly skips its bounds check and wrapping.
it.each([
    ['Torkur', 61.932837, -175.472616, 51, 1144],
    ['Torkur east of 180°', 61.932837, 184.527384, 51, 1144],
    ['Bering Sea west of −180°', 62.1655, -183.0322, 4061, 1138],
    ['Honuulu east of 180°', 21.316, 202.14, 251, 1799],
    ['Vulkaninsel west of −180°', 35.736, -188.916, 3994, 1612],
    ['Gilam’esh’gad', 11.366389, 142.599722, 3670, 1917],
    ['Sub’Sisco', 37.791996, -122.404105, 655, 1582],
])('requests the fogged base and detail tiles at %s', (_, lat, lng, column, row) => {
    document.body.innerHTML = `
        <div id="map" data-max-zoom="12" data-world-zoom="6" data-sea-zoom="9"
             data-tile-url="/maddraxiversum/karte/ittalya/{z}/{x}/{y}"
             data-feedback-position='{"lat":60,"lng":0,"zoom":6,"fog":true}'></div>
        <dialog id="mission-modal">
            <h3 id="mission-title"></h3><p id="mission-description"></p>
            <span id="mission-duration"></span><button id="start-mission"></button>
        </dialog>`;
    const root = document.getElementById('map');
    Object.defineProperties(root, { clientWidth: { value: 1024 }, clientHeight: { value: 768 } });
    document.querySelector('dialog').close = vi.fn();
    const createMap = vi.spyOn(L, 'map');
    const unmount = mountMaddraxiversum(root);
    try {
        const map = createMap.mock.results[0].value;
        for (let z = 6; z <= 12; z++) {
            map.setView([lat, lng], z, { animate: false });
            // Bei Z6 liegt Honuulu so nah am Rand von fogBounds, dass Leaflet
            // den Mittelpunkt begrenzt. Die gewählte Weltkopie muss sichtbar bleiben.
            expect(map.getBounds().contains([lat, lng])).toBe(true);
            if (z > 6 || lng < 200) expect(map.getCenter().lng).toBeCloseTo(lng, 3);
            const x = column >> (12 - z);
            const y = row >> (12 - z);
            const url = `/maddraxiversum/karte/ittalya/${z}/${x}/${y}`;
            expect(root.querySelector(`img.leaflet-tile[src="${url}"]`), url).not.toBeNull();
        }
    } finally {
        unmount();
        createMap.mockRestore();
    }
});
