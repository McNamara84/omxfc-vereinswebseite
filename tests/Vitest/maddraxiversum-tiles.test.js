import { expect, it, vi } from 'vitest';
import L from 'leaflet';
import { mountMaddraxiversum } from '../../resources/js/maddraxiversum';

// Use Leaflet's grid here. Calling createTile directly skips its bounds check and wrapping.
it.each([
    ['Kratersee, open water', 55, 117, 3379, 1295],
    ['Standort des Wandlers', 57.5, 120, 3413, 1244],
    ['Kristallfestung', 62.028, 129.4173, 3520, 1141],
    ['Tjumen', 57.155, 65.54, 2793, 1251],
    ['Chanty-Mansijsk', 61, 69.02, 2833, 1166],
    ['Nydda', 66.383, 72.561, 2873, 1027],
    ['Yaamal', 67.9, 74.9, 2900, 983],
    ['Waarza', 52.216667, 21.033333, 2287, 1348],
    ['Gdaans', 54.350556, 18.652778, 2260, 1308],
    ['Stcezetcin', 53.4285, 14.5528, 2213, 1326],
    ['Konrburg', 54.733333, 20.483333, 2281, 1300],
    ['Preeysi', 49.783333, 22.766667, 2307, 1392],
    ['Riesengebirge', 50.793, 15.739722, 2227, 1374],
    ['Ural', 60, 59.5, 2724, 1189],
    ['Tura-Pass', 58.8, 59.3, 2722, 1216],
    ['Osthang', 58.1, 59.65, 2726, 1231],
    ['Perm', 58.010455, 56.229443, 2687, 1233],
    ['Perm II', 58.3, 55.7, 2681, 1227],
    ['Kams’koe-See', 58.1544, 56.34132, 2689, 1230],
    ['Westhang des Urals', 58.665, 58.74, 2716, 1219],
    ['Syktywkar', 61.667, 50.817, 2626, 1150],
    ['Manaraga', 65.04374, 59.75539, 2727, 1064],
    ['Manpupuner', 62.25778, 59.29806, 2722, 1136],
    ['Lagtai', 47.338823, 104.282227, 3234, 1434],
    ['Bucht der Jüdischen Autonomen Oblast', 48.52, 134.146, 3574, 1414],
    ['Torkur', 61.932837, -175.472616, 51, 1144],
    ['Torkur east of 180°', 61.932837, 184.527384, 51, 1144],
    ['Bering Sea west of −180°', 62.1655, -183.0322, 4061, 1138],
    ['Honuulu east of 180°', 21.316, 202.14, 251, 1799],
    ['Vulkaninsel west of −180°', 35.736, -188.916, 3994, 1612],
    ['Gilam’esh’gad', 11.366389, 142.599722, 3670, 1917],
    ['Sub’Sisco', 37.791996, -122.404105, 655, 1582],
    ['Nordpolarmeer near the map edge', 84.94, 14, 2207, 14],
    ['Irische See', 53.87, -5.4, 1986, 1317],
    ['St.-Georgs-Kanal', 52.006, -5.885, 1981, 1352],
    ['Bristolkanal', 51.329, -3.692, 2005, 1365],
    ['Rymaris', 42.11080969, 16.9956727, 2241, 1518],
    ['Kaspisches Meer', 36.801, 53.188, 2653, 1597],
])('requests the fogged base and detail tiles at %s', (_, lat, lng, column, row) => {
    document.body.innerHTML = `
        <div id="map" data-max-zoom="12" data-world-zoom="6" data-sea-zoom="9"
             data-tile-url="/karten/erde/karte/ittalya/{z}/{x}/{y}"
            data-feedback-position='{"lat":60,"lng":0,"zoom":5,"fog":true}'></div>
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
        // Auch Z6 mit einem Zoom erreichen. Beim reinen Verschieben rundet
        // Leaflet kurze Strecken in der Nähe des Startpunkts auf ganze Pixel.
        for (let z = 6; z <= 12; z++) {
            map.setView([lat, lng], z, { animate: false });
            // Bei Z6 liegt Honuulu so nah am Rand von fogBounds, dass Leaflet
            // den Mittelpunkt begrenzt. Die gewählte Weltkopie muss sichtbar bleiben.
            expect(map.getBounds().contains([lat, lng])).toBe(true);
            if (z > 6 || lng < 200) expect(map.getCenter().lng).toBeCloseTo(lng, 3);
            const x = column >> (12 - z);
            const y = row >> (12 - z);
            const url = `/karten/erde/karte/ittalya/${z}/${x}/${y}`;
            expect(root.querySelector(`img.leaflet-tile[src="${url}"]`), url).not.toBeNull();
        }
    } finally {
        unmount();
        createMap.mockRestore();
    }
});
