import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => {
    const map = {
        on: vi.fn(), getZoom: vi.fn(() => 5), closePopup: vi.fn(), setView: vi.fn(), setMaxBounds: vi.fn(),
        attributionControl: { setPosition: vi.fn() }, invalidateSize: vi.fn(),
        addLayer: vi.fn(), fitBounds: vi.fn(), panTo: vi.fn(), removeLayer: vi.fn(), remove: vi.fn(),
    };
    const marker = { setLatLng: vi.fn(), addTo: vi.fn().mockReturnThis(), bindPopup: vi.fn().mockReturnThis() };
    const cluster = { addLayer: vi.fn() };
    const gliders = { addTo: vi.fn(), removeLayer: vi.fn() };
    const scale = { addTo: vi.fn().mockReturnThis(), getContainer: vi.fn(() => scale.container), container: {} };
    const setLabelFog = vi.fn();
    const mountMapLabels = vi.fn(() => ({ setFog: setLabelFog, catalog: vi.fn() }));
    const places = { replaces: name => ['Rooma', 'Züri'].includes(name), setFog: vi.fn(), openRegion: vi.fn() };
    return { map, marker, cluster, gliders, mountMapLabels, setLabelFog, places, mountMapPlaces: vi.fn(() => places), mountMapSearch: vi.fn(() => ({ setFog: vi.fn() })), MarkerClusterGroup: vi.fn(function MarkerClusterGroup() { return cluster; }), leaflet: {
        map: vi.fn(() => map), control: { scale: vi.fn(() => scale) },
        tileLayer: vi.fn(url => ({
            createTile: ({ z, x, y }) => url.replace('{z}', z).replace('{x}', x).replace('{y}', y),
        })),
        layerGroup: vi.fn(layers => layers ? { layers, addTo: vi.fn().mockReturnThis() } : gliders),
        icon: vi.fn(), marker: vi.fn(() => marker), divIcon: vi.fn(),
        latLngBounds: vi.fn(bounds => ({
            pad: vi.fn(() => bounds), getCenter: () => [4.5, -33.875],
            contains: point => {
                const [lat, lng] = Array.isArray(point) ? point : [point.lat, point.lng];
                return lat >= bounds[0][0] && lat <= bounds[1][0] && lng >= bounds[0][1] && lng <= bounds[1][1];
            },
        })),
    }, get: vi.fn(), post: vi.fn() };
});
vi.mock('leaflet', () => ({ default: mocks.leaflet }));
vi.mock('leaflet.markercluster', () => ({ MarkerClusterGroup: mocks.MarkerClusterGroup }));
vi.mock('../../resources/js/maddraxiversum-labels', () => ({ mountMapLabels: mocks.mountMapLabels }));
vi.mock('../../resources/js/maddraxiversum-places', () => ({ mountMapPlaces: mocks.mountMapPlaces }));
vi.mock('../../resources/js/maddraxiversum-search', () => ({ mountMapSearch: mocks.mountMapSearch }));
vi.mock('../../resources/js/http/client', () => ({ default: { get: mocks.get, post: mocks.post } }));
import { calculateBearing, mountMaddraxiversum } from '../../resources/js/maddraxiversum';
let cleanup, wikiCities;
const tick = async () => { await vi.advanceTimersByTimeAsync(0); };
beforeEach(() => {
    vi.useFakeTimers();
    vi.spyOn(console, 'log').mockImplementation(() => {});
    vi.spyOn(console, 'error').mockImplementation(() => {});
    window.alert = vi.fn();
    document.body.innerHTML = '<meta name="csrf-token" content="TOKEN"><div id="map" data-max-zoom="12" data-world-zoom="6" data-sea-zoom="9" data-tile-url="/maddraxiversum/karte/ittalya/{z}/{x}/{y}"></div><dialog id="mission-modal"></dialog><h3 id="mission-title"></h3><p id="mission-description"></p><span id="mission-duration"></span><button id="start-mission"></button>';
    document.querySelector('dialog').showModal = vi.fn();
    document.querySelector('dialog').close = vi.fn();
    wikiCities = document.createElement('input');
    wikiCities.type = 'checkbox';
    wikiCities.dataset.maddraxiversumWikiCities = '';
    wikiCities.dataset.wikiCitiesUrl = '/maddraxikon-staedte';
    document.body.appendChild(wikiCities);
    mocks.get.mockImplementation(url => Promise.resolve(url === '/maddraxikon-staedte'
        ? { data: { query: { results: {
            Waashton: { visibleWithFog: false, printouts: { Koordinaten: [{ lat: 38.9, lon: -77 }] }, fullurl: '/waashton' },
            Rooma: { visibleWithFog: true, printouts: { Koordinaten: [{ lat: 41.9, lon: 12.48 }] }, fullurl: '/rooma' },
            Züri: { visibleWithFog: true, printouts: { Koordinaten: [{ lat: 47.37174, lon: 8.54226 }] }, fullurl: '/zueri' },
            Ambuur: { visibleWithFog: true, printouts: { Koordinaten: [{ lat: 53.550556, lon: 9.993333 }] }, fullurl: '/ambuur' },
            Noont: { visibleWithFog: true, printouts: { Koordinaten: [{ lat: 47.217222, lon: -1.553889 }] }, fullurl: '/noont' },
            Empty: { printouts: {} },
            Unknown: { printouts: { Koordinaten: [{}] } },
        } } } }
        : { data: { status: 'none' } }));
    mocks.post.mockResolvedValue({ data: { status: 'completed' } });
});
afterEach(async () => { cleanup?.(); cleanup = undefined; await tick(); vi.useRealTimers(); vi.restoreAllMocks(); });
const mount = () => { cleanup = mountMaddraxiversum(document.getElementById('map')); };
const mountAdmin = () => {
    document.getElementById('map').dataset.worldTileUrl = '/maddraxiversum/karte/welt/{z}/{x}/{y}';
    const toggle = document.createElement('input');
    toggle.type = 'checkbox';
    toggle.dataset.maddraxiversumFog = '';
    document.body.appendChild(toggle);
    mount();
    return toggle;
};
const start = () => {
    const button = document.getElementById('start-mission');
    button.dataset.mission = JSON.stringify({ name: 'Test', destination: 'Salem', travel_duration: 1, mission_duration: 1 });
    button.click();
    return button;
};

describe('Maddraxiversum lifecycle', () => {
    it('re-measures the visible map on drawer changes and stops observing on cleanup', () => {
        const root = document.getElementById('map');
        const observe = vi.fn();
        const disconnect = vi.fn();
        let resize;
        vi.stubGlobal('ResizeObserver', class {
            constructor(callback) {
                resize = callback;
                this.observe = observe;
                this.disconnect = disconnect;
            }
        });
        try {
            mount();
            expect(observe).toHaveBeenCalledWith(root);
            resize();
            expect(mocks.map.invalidateSize).not.toHaveBeenCalled();
            Object.defineProperties(root, { clientWidth: { value: 390 }, clientHeight: { value: 765 } });
            resize();
            expect(mocks.map.invalidateSize).toHaveBeenCalledWith({ animate: false, debounceMoveend: true });
            cleanup();
            expect(disconnect).toHaveBeenCalledOnce();
            resize();
            expect(mocks.map.invalidateSize).toHaveBeenCalledOnce();
        } finally {
            vi.unstubAllGlobals();
        }
    });

    it('rejects an incomplete dialog before allocating map resources', () => {
        document.getElementById('start-mission').remove();
        expect(mount).toThrow('Missionsdialog ist unvollständig');
        expect(mocks.leaflet.map).not.toHaveBeenCalled();
    });
    it('silently ignores a status response after disposal and cleans up only once', async () => {
        let resolveStatus;
        mocks.get.mockImplementation(url => url === '/mission/status'
            ? new Promise(resolve => { resolveStatus = resolve; }) : Promise.resolve({ data: { query: { results: {} } } }));
        mount();
        cleanup(); cleanup(); cleanup = undefined;
        resolveStatus({ data: { status: 'none' } });
        await tick();
        expect(mocks.map.remove).toHaveBeenCalledTimes(1);
        expect(console.error).not.toHaveBeenCalled();
    });
    it('cancels both pending map requests when navigation is aborted', async () => {
        const navigation = new AbortController();
        cleanup = mountMaddraxiversum(document.getElementById('map'), { signal: navigation.signal });
        wikiCities.click();
        navigation.abort();
        await tick();
        expect(mocks.get.mock.calls.map(([url, options]) => [url, options.signal.aborted])).toEqual([
            ['/mission/status', true],
            ['/maddraxikon-staedte', true],
        ]);
        expect(mocks.leaflet.marker).not.toHaveBeenCalled();
        expect(console.error).not.toHaveBeenCalled();
    });
    it('calculates bearings including dateline crossings and identical coordinates', () => {
        expect(calculateBearing([0, 0], [1, 0])).toBeCloseTo(0);
        expect(calculateBearing([0, 0], [0, 1])).toBeCloseTo(90);
        expect(calculateBearing([0, 0], [-1, 0])).toBeCloseTo(180);
        expect(calculateBearing([0, 0], [0, -1])).toBeCloseTo(270);
        expect(calculateBearing([0, 0], [0, 0])).toBeCloseTo(0);
        expect(calculateBearing([10, 170], [10, -170])).toBeCloseTo(88.246, 3);
        expect(calculateBearing([-10, -170], [-10, 170])).toBeCloseTo(268.246, 3);
    });
    it('waits for city data when the zoom changes while the map is loading', async () => {
        mount();
        wikiCities.click();
        const zoomEnd = mocks.map.on.mock.calls.find(([event]) => event === 'zoomend')[1];
        zoomEnd();
        expect(mocks.map.addLayer).not.toHaveBeenCalled();
        expect(mocks.map.removeLayer).not.toHaveBeenCalled();
        mocks.map.getZoom.mockReturnValueOnce(3);
        await tick();
        expect(mocks.map.removeLayer).toHaveBeenCalledWith(mocks.cluster);
        zoomEnd();
        expect(mocks.map.addLayer).toHaveBeenCalledWith(mocks.cluster);
    });
    it('loads only the fog layer and visible cities and keeps small scales clear', async () => {
        mount(); wikiCities.click(); await tick();
        expect(mocks.leaflet.map).toHaveBeenCalledWith(document.getElementById('map'), expect.objectContaining({ minZoom: 0, maxZoom: 12 }));
        expect(mocks.map.attributionControl.setPosition).toHaveBeenCalledWith('bottomleft');
        const [[, west], [north, east]] = mocks.leaflet.map.mock.calls[0][1].maxBounds;
        expect(north).toBe(85.051129);
        expect(east).toBeGreaterThan(204);
        expect(west).toBeLessThan(-180);
        expect(mocks.leaflet.tileLayer).toHaveBeenCalledTimes(2);
        expect(mocks.leaflet.tileLayer).toHaveBeenCalledWith('/maddraxiversum/karte/ittalya/{z}/{x}/{y}', expect.objectContaining({
            minZoom: 0,
            maxNativeZoom: 6,
            maxZoom: 12,
        }));
        expect(mocks.leaflet.tileLayer.mock.calls[0][1].noWrap).toBeFalsy();
        expect(mocks.leaflet.marker).toHaveBeenCalledTimes(4);
        expect(mocks.leaflet.marker).toHaveBeenCalledWith([41.9, 12.48], expect.objectContaining({ title: 'Rooma' }));
        expect(mocks.leaflet.marker).toHaveBeenCalledWith([47.37174, 8.54226], expect.objectContaining({ title: 'Züri' }));
        expect(mocks.leaflet.marker).toHaveBeenCalledWith([53.550556, 9.993333], expect.objectContaining({ title: 'Ambuur' }));
        expect(mocks.leaflet.marker).toHaveBeenCalledWith([47.217222, -1.553889], expect.objectContaining({ title: 'Noont' }));
        expect(mocks.MarkerClusterGroup.mock.calls[0][0].disableClusteringAtZoom).toBeNull();
        expect(mocks.MarkerClusterGroup.mock.calls[0][0].clusterLabel({ getChildCount: () => 3 })).toBe('3 Städte');
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(4);
        expect(mocks.map.addLayer).toHaveBeenCalledWith(mocks.cluster);
        mocks.map.getZoom.mockReturnValueOnce(3);
        mocks.map.on.mock.calls.find(([event]) => event === 'zoomend')[1]();
        expect(mocks.map.removeLayer).toHaveBeenCalledWith(mocks.cluster);
    });
    it('loads regional maps above the world map and skips gaps in the detail coverage', async () => {
        mount(); await tick();
        const [url, options] = mocks.leaflet.tileLayer.mock.calls[1];
        expect(url).toContain('/ittalya/');
        expect(options).toMatchObject({ minZoom: 7, maxZoom: 12, bounds: [[-85.051129, -210], [85.051129, 210]] });
        expect(mocks.leaflet.tileLayer.mock.calls[0][1].bounds).toEqual(options.bounds);
        expect(options.noWrap).toBeFalsy();
        const scale = mocks.leaflet.control.scale.mock.results[0].value;
        expect(scale.getContainer().hidden).toBe(true);
        mocks.map.getZoom.mockReturnValue(12);
        for (const [event, fn] of mocks.map.on.mock.calls) {
            if (event === 'zoomend') fn();
        }
        mocks.map.getZoom.mockReturnValue(5);
        expect(scale.getContainer().hidden).toBe(false);
        const details = mocks.leaflet.tileLayer.mock.results[1].value;
        for (const [column, row] of [
            [2212, 1538], [2145, 1435], [2116, 1454], [2152, 1429], [2130, 1381], [2161, 1323],
            [2200, 1343], [2080, 1367], [2094, 1380], [1993, 1409], [1996, 1417], [2074, 1409], [2151, 1518],
            [2046, 1361], [1995, 1328], [2049, 1336], [2019, 1398], [1974, 1390], [2029, 1295],
            // Vernon, Hykton, Kolay, Gomex-See, Neu-Drytor, Kingston, Gudhjem und offener Atlantik.
            [2068, 1320], [1196, 1571], [2290, 2479], [1032, 1694], [1527, 1753], [1174, 1840],
            [2218, 1291], [1763, 2048], [1996, 1409],
            // Norden Sveedis, Göteborg, Upsalaa, Kalskroona und die Südinsel.
            [2258, 983], [2184, 1239], [2248, 1192], [2225, 1272], [2225, 1276],
            // Thul’Izela, Hochland, Lager der Izekos und Eiskuppel.
            [1862, 1078], [1794, 1092], [1799, 1089],
            // Nigaara Falls, Hochland, Nuu’ork und Long Island.
            [1148, 1503], [1206, 1487], [1206, 1539], [1211, 1540],
            // New Jersey, Atlantic City, Avalon, Perth Amboy, Hochland und Waldpiste.
            [1201, 1559], [1198, 1563], [1203, 1543], [1201, 1534], [1198, 1557],
            // Sylvaania, einschließlich der Ruinenstädte, des Morrow-Sees und des früheren Hotels.
            [1192, 1551], [1137, 1544], [1156, 1542], [1153, 1550], [1157, 1550], [1156, 1553],
            // Waashton, Flugfeld und Anacostia.
            [1171, 1566], [1171, 1567], [1172, 1566],
            // Tromsoy, Byorn, Eilov Duum, Torkur und die offene Beringsee.
            [2263, 928], [2264, 747], [2391, 522], [51, 1144], [4061, 1138],
            // Pazifa-See, Bucht von Sub’Sisco, Marianengraben, Igin’dir und Ahipara.
            [10, 1900], [655, 1582], [3670, 1917], [3379, 2112], [4017, 2475],
            // Offene Midaa-See, Orbargol, Mombassa, Ashmore, Arkta, Schelfland und beide Seiten von 180°.
            [3003, 2048], [3434, 2214], [2500, 2094], [3447, 2188], [1044, 3124], [3952, 3524],
            [4091, 3003], [4, 3003], [10, 3900],
            // Irische See, St.-Georgs-Kanal, Bristolkanal, Rymaris, Südsumpf und Nordpolarmeer.
            [1993, 1314], [1987, 1355], [2005, 1365], [2241, 1518], [2653, 1597], [10, 40],
        ]) {
            for (let z = 7; z <= 12; z++) {
                const x = column >> (12 - z);
                const y = row >> (12 - z);
                expect(details.createTile({ z, x, y })).toBe(`/maddraxiversum/karte/ittalya/${z}/${x}/${y}`);
            }
        }
        const done = vi.fn();
        const gap = details.createTile({ z: 12, x: 2412, y: 1274 }, done);
        const outside = details.createTile({ z: 12, x: 2195, y: 1754 }, done);
        expect(done).not.toHaveBeenCalled();
        await tick();
        expect(done).toHaveBeenCalledWith(null, gap);
        expect(done).toHaveBeenCalledWith(null, outside);
    });
    it('does not request wiki markers without the admin control, even on zoom or with old preferences', async () => {
        wikiCities.remove();
        localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cities":true}');
        try {
            mount();
            for (const [event, listener] of mocks.map.on.mock.calls) {
                if (event === 'zoomend') listener();
            }
            await tick();
            expect(mocks.get.mock.calls.map(([url]) => url)).toEqual(['/mission/status']);
            expect(mocks.MarkerClusterGroup).not.toHaveBeenCalled();
            expect(mocks.leaflet.marker).not.toHaveBeenCalled();
        } finally {
            localStorage.removeItem('omxfc.maddraxiversum.journeys');
        }
    });
    it('uses the server-provided review URL when an admin enables the wiki layer', async () => {
        const url = '/maddraxikon-staedte?review=restricted';
        wikiCities.dataset.wikiCitiesUrl = url;
        mocks.get.mockResolvedValue({ data: { status: 'none', query: { results: {} } } });
        mount();
        wikiCities.click();
        await tick();
        expect(mocks.get.mock.calls.map(([path]) => path)).toEqual(['/mission/status', url]);
    });
    it('loads wiki markers only on demand and respects the switch while loading and zooming', async () => {
        mount();
        await tick();
        expect(mocks.get.mock.calls.map(([url]) => url)).toEqual(['/mission/status']);
        expect(mocks.MarkerClusterGroup).not.toHaveBeenCalled();

        wikiCities.click();
        wikiCities.click();
        await tick();
        expect(mocks.map.addLayer).not.toHaveBeenCalled();
        wikiCities.click();
        expect(mocks.map.addLayer).toHaveBeenCalledWith(mocks.cluster);

        mocks.map.closePopup.mockClear();
        wikiCities.click();
        expect(mocks.map.closePopup).toHaveBeenCalledOnce();
        expect(mocks.map.removeLayer).toHaveBeenCalledWith(mocks.cluster);
        const zoomEnd = mocks.map.on.mock.calls.find(([event]) => event === 'zoomend')[1];
        zoomEnd();
        expect(mocks.map.addLayer).toHaveBeenCalledTimes(1);

        wikiCities.click();
        expect(mocks.map.addLayer).toHaveBeenCalledTimes(2);
        expect(mocks.map.addLayer).toHaveBeenLastCalledWith(mocks.cluster);
        expect(mocks.get.mock.calls.filter(([url]) => url === '/maddraxikon-staedte')).toHaveLength(1);
    });
    it('replaces curated places before clustering and keeps the remaining wiki markers', async () => {
        document.getElementById('map').dataset.placesUrl = '/orte';
        mocks.get.mockImplementationOnce(() => Promise.resolve({ data: [] }));
        const toggle = mountAdmin();
        wikiCities.click();
        await tick();
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(2);
        toggle.click();
        expect(mocks.places.setFog).toHaveBeenLastCalledWith(false);
        expect(mocks.leaflet.marker).not.toHaveBeenCalledWith(expect.anything(), expect.objectContaining({ title: 'Rooma' }));
        expect(mocks.leaflet.marker).not.toHaveBeenCalledWith(expect.anything(), expect.objectContaining({ title: 'Züri' }));
        expect(mocks.leaflet.marker).toHaveBeenCalledWith(expect.anything(), expect.objectContaining({ title: 'Waashton' }));
        toggle.click();
        expect(mocks.places.setFog).toHaveBeenLastCalledWith(true);
    });
    it('starts admins with fog and switches tiles, labels, cities and missions together', async () => {
        const labels = document.createElement('input');
        labels.dataset.maddraxiversumLabels = '';
        document.body.appendChild(labels);
        const toggle = mountAdmin();
        wikiCities.click();
        await tick();
        expect(mocks.mountMapLabels).toHaveBeenCalledWith(document.getElementById('map'), mocks.map, labels, expect.any(AbortSignal), true);
        const [fog, world] = mocks.leaflet.layerGroup.mock.results.map(result => result.value).filter(group => group.layers);
        expect(fog.layers).toHaveLength(2);
        expect(world.layers[1].createTile({ z: 12, x: 2212, y: 1538 })).toBe('/maddraxiversum/karte/welt/12/2212/1538');
        for (const [, options] of mocks.leaflet.tileLayer.mock.calls.filter(([, layer]) => layer.minZoom === 0)) {
            expect(options.attribution).toContain('&copy; <a href="https://de.maddraxikon.com/">Maddraxikon</a> | OMXFC e. V.');
            expect(options.attribution).toContain('data-map-sources');
            expect(options.attribution).toContain('href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>');
            expect(options.attribution).toContain('href="https://openmaptiles.org/">OpenMapTiles</a>');
        }
        expect(mocks.leaflet.tileLayer).toHaveBeenCalledWith('/maddraxiversum/karte/welt/{z}/{x}/{y}', expect.objectContaining({
            minZoom: 0,
            maxNativeZoom: 6,
            maxZoom: 12,
        }));
        expect(toggle.checked).toBe(true);
        expect(world.addTo).not.toHaveBeenCalled();
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(4);
        toggle.click();
        expect(mocks.setLabelFog).toHaveBeenLastCalledWith(false);
        expect(mocks.map.removeLayer).toHaveBeenCalledWith(fog);
        expect(mocks.map.setMaxBounds).toHaveBeenCalledWith(null);
        expect(world.addTo).toHaveBeenCalledWith(mocks.map);
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(9);
        expect(mocks.gliders.addTo).toHaveBeenCalledWith(mocks.map);
        document.getElementById('map').innerHTML = '<button class="mission-link" data-city="Waashton" data-index="0">Mission</button>';
        document.querySelector('.mission-link').click();
        expect(document.getElementById('mission-title').textContent).toBe('Hexenjäger von Salem');
        expect(document.getElementById('mission-description').textContent).toContain('Nosfera');
        expect(document.getElementById('mission-duration').textContent).toContain('12');
        expect(document.querySelector('dialog').showModal).toHaveBeenCalledTimes(1);
        document.getElementById('map').click();
        expect(document.querySelector('dialog').showModal).toHaveBeenCalledTimes(1);
        mocks.map.getZoom.mockReturnValueOnce(2);
        toggle.click();
        expect(mocks.setLabelFog).toHaveBeenLastCalledWith(true);
        expect(mocks.map.setView).toHaveBeenCalledWith([4.5, -33.875], 2, { animate: false });
        expect(mocks.map.removeLayer).toHaveBeenCalledWith(world);
        expect(mocks.map.removeLayer).toHaveBeenCalledWith(mocks.gliders);
        expect(fog.addTo).toHaveBeenCalledTimes(2);
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(13);
        cleanup(); cleanup = undefined;
        toggle.click();
        expect(world.addTo).toHaveBeenCalledTimes(1);
    });
    it('sets the authorized world layer and bounds before navigating to the feedback position', async () => {
        const root = document.getElementById('map');
        root.dataset.feedbackPosition = JSON.stringify({ lat: -33.87, lng: 151.21, zoom: 6, fog: false });
        const toggle = mountAdmin();
        await tick();
        expect(toggle.checked).toBe(false);
        expect(mocks.leaflet.map).toHaveBeenCalledWith(root, expect.objectContaining({ maxBounds: null }));
        expect(mocks.map.setView).toHaveBeenCalledWith([-33.87, 151.21], 6, { animate: false });
        expect(mocks.map.fitBounds).not.toHaveBeenCalled();
        const [fog, world] = mocks.leaflet.layerGroup.mock.results.map(result => result.value);
        expect(fog.addTo).not.toHaveBeenCalled();
        expect(world.addTo).toHaveBeenCalledWith(mocks.map);
    });
    it('can center an out-of-region review pin with only fogged tiles available', () => {
        const root = document.getElementById('map');
        root.dataset.feedbackPosition = JSON.stringify({ lat: -33.87, lng: 151.21, zoom: 6, fog: true });
        mount();
        expect(mocks.leaflet.map).toHaveBeenCalledWith(root, expect.objectContaining({ maxBounds: null }));
        expect(mocks.map.setView).toHaveBeenCalledWith([-33.87, 151.21], 6, { animate: false });
        expect(mocks.leaflet.tileLayer).toHaveBeenCalledTimes(2);
        expect(mocks.leaflet.layerGroup.mock.results[0].value.addTo).toHaveBeenCalledWith(mocks.map);
    });
    it('starts once, flies both legs, completes, and removes transient styles', async () => {
        mountAdmin().click(); await tick();
        const button = start(); button.dispatchEvent(new Event('click'));
        await vi.runAllTimersAsync();
        expect(mocks.post.mock.calls.filter(([url]) => url === '/mission/starten')).toHaveLength(1);
        expect(mocks.map.fitBounds).toHaveBeenCalledTimes(3);
        expect(mocks.marker.setLatLng).toHaveBeenCalled();
        expect(mocks.map.panTo).toHaveBeenCalled();
        expect(mocks.gliders.removeLayer).toHaveBeenCalledTimes(2);
        expect(document.head.querySelector('style')).toBeNull();
        expect(window.alert).toHaveBeenCalledWith(expect.stringContaining('erfolgreich'));
        expect(button.disabled).toBe(false);
    });
    it.each([
        ['traveling', 0],
        ['in_mission', 1],
        ['traveling', 2],
    ])('resumes a %s mission after %i seconds and sends completion', async (status, elapsed) => {
        const original = mocks.get.getMockImplementation();
        mocks.get.mockImplementation(url => url === '/mission/status' ? Promise.resolve({ data: { status, mission: {
            origin: 'Waashton', destination: 'Salem', travel_duration: 1, mission_duration: 1, started_at: new Date(Date.now() - elapsed * 1000).toISOString(),
        } } }) : original(url));
        mount(); await vi.runAllTimersAsync();
        const waashton = [38.9072, -77.0369];
        const salem = [42.5195, -70.8967];
        expect(mocks.leaflet.latLngBounds).toHaveBeenLastCalledWith(elapsed === 0 ? [waashton, salem] : [salem, waashton]);
        expect(mocks.map.fitBounds).toHaveBeenCalledTimes(1);
        expect(mocks.map.panTo).not.toHaveBeenCalled();
        expect(mocks.gliders.addTo).not.toHaveBeenCalled();
        expect(mocks.post).toHaveBeenCalledWith('/mission/status-pruefen', {}, expect.objectContaining({ signal: expect.any(AbortSignal) }));
    });
    it('aborts requests, animation, timers and listeners before a map is removed', async () => {
        mount(); await tick(); start(); await tick();
        const signal = mocks.get.mock.calls[0][1].signal;
        cleanup(); cleanup = undefined;
        const frames = mocks.map.panTo.mock.calls.length;
        await vi.runAllTimersAsync();
        expect(signal.aborted).toBe(true);
        expect(mocks.map.remove).toHaveBeenCalledTimes(1);
        expect(mocks.map.panTo).toHaveBeenCalledTimes(frames);
        expect(mocks.post.mock.calls.map(([url]) => url)).toEqual(['/mission/starten']);
        expect(document.head.querySelector('style')).toBeNull();
        expect(window.alert).not.toHaveBeenCalled();
        document.getElementById('start-mission').click();
        expect(mocks.post).toHaveBeenCalledTimes(1);
    });
    it('cancels the mission waiting period and ignores a late cities response', async () => {
        let resolveCities;
        mocks.get.mockImplementation(url => url === '/maddraxikon-staedte'
            ? new Promise(resolve => { resolveCities = resolve; }) : Promise.resolve({ data: { status: 'none' } }));
        mount(); wikiCities.click(); start(); await vi.advanceTimersByTimeAsync(1200);
        cleanup(); cleanup = undefined;
        resolveCities({ data: { query: { results: {} } } });
        await vi.runAllTimersAsync();
        expect(mocks.map.addLayer).not.toHaveBeenCalled();
        expect(mocks.post).toHaveBeenCalledTimes(1);
    });
    it.each([{}, { response: { data: { error: 'Schon aktiv' } } }])('reports start failures and re-enables the button', async error => {
        mount(); await tick(); mocks.post.mockRejectedValue(error);
        const button = start(); await tick();
        expect(window.alert).toHaveBeenCalledWith(error.response?.data.error ?? 'Ein Fehler ist aufgetreten. Bitte versuche es später erneut.');
        expect(button.disabled).toBe(false);
    });
    it('reports unexpected completion statuses and request failures', async () => {
        mount(); await tick(); mocks.post.mockResolvedValue({ data: { status: 'traveling' } });
        start(); await vi.runAllTimersAsync();
        expect(window.alert).toHaveBeenCalledWith(expect.stringContaining('nicht als abgeschlossen'));
    });
    it('handles failed cities and status requests without unhandled rejections', async () => {
        mocks.get.mockRejectedValue(new Error('offline'));
        mount(); wikiCities.click(); await tick();
        expect(wikiCities.checked).toBe(false);
        expect(console.error).toHaveBeenCalledTimes(2);
    });
});

describe('places on demand', () => {
    const url = '/maddraxiversum/orte?review=token';
    const catalog = [{ name: 'Rooma' }];
    const placeRequests = () => mocks.get.mock.calls.filter(([path]) => path === url).length;
    let root, status, answers, defaultResponse;

    beforeEach(() => {
        root = document.getElementById('map');
        root.dataset.placesUrl = url;
        status = document.createElement('p');
        status.dataset.placesStatus = '';
        document.body.append(status);
        answers = [];
        defaultResponse = mocks.get.getMockImplementation();
        mocks.get.mockImplementation(path => path !== url ? defaultResponse(path)
            : new Promise((resolve, reject) => answers.push({ resolve, reject })));
    });

    it('mounts places and search after the catalog arrived', async () => {
        mount();
        expect(mocks.get.mock.calls[0]).toEqual([url, { signal: expect.any(AbortSignal) }]);
        expect(mocks.get.mock.invocationCallOrder[0]).toBeLessThan(mocks.leaflet.map.mock.invocationCallOrder[0]);
        await tick();
        expect(mocks.mountMapPlaces).not.toHaveBeenCalled();
        expect(mocks.mountMapSearch).not.toHaveBeenCalled();
        expect(root.hasAttribute('data-places-ready')).toBe(false);
        answers[0].resolve({ data: catalog });
        await tick();
        expect(mocks.mountMapPlaces).toHaveBeenCalledWith(root, catalog, mocks.map, null, expect.any(AbortSignal), true, null);
        expect(mocks.mountMapSearch).toHaveBeenCalledWith(root, mocks.map, expect.objectContaining({ places: mocks.places, fog: true }));
        expect(root.hasAttribute('data-places-ready')).toBe(true);
        cleanup();
        expect(root.hasAttribute('data-places-ready')).toBe(false);
    });

    it('opens the purchased region once the new places are ready and keeps the previous map position', async () => {
        const key = 'omxfc.maddraxiversum.afterPurchase';
        sessionStorage.setItem(key, JSON.stringify({ lat: 62.55, lng: 154, zoom: 5, regionPlan: 'magadan' }));
        mount();
        expect(sessionStorage.getItem(key)).toBeNull();
        expect(mocks.map.setView).toHaveBeenCalledWith([62.55, 154], 5, { animate: false });
        expect(mocks.places.openRegion).not.toHaveBeenCalled();
        answers[0].resolve({ data: [{ name: 'Magadan', planAtlas: 'magadan' }] });
        await tick();
        expect(mocks.places.openRegion).toHaveBeenCalledExactlyOnceWith('magadan');
    });

    it('respects fog changes while places load', async () => {
        const toggle = mountAdmin();
        toggle.click();
        answers[0].resolve({ data: catalog });
        await tick();
        expect(mocks.mountMapPlaces.mock.calls[0][5]).toBe(false);
        expect(mocks.mountMapSearch).toHaveBeenCalledWith(root, mocks.map, expect.objectContaining({ fog: false }));
    });

    it('lets wiki cities wait for places', async () => {
        mount();
        wikiCities.click();
        await tick();
        expect(mocks.MarkerClusterGroup).not.toHaveBeenCalled();
        answers[0].resolve({ data: catalog });
        await tick();
        // Rooma und Züri stehen schon als Orte auf der Karte.
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(2);
        expect(mocks.map.addLayer).toHaveBeenCalledWith(mocks.cluster);
    });

    it('lets failed places be retried', async () => {
        mount();
        wikiCities.click();
        answers[0].reject(new Error('HTTP 500'));
        await tick();
        expect(status.textContent).toBe('Die Orte konnten nicht geladen werden. Erneut versuchen');
        expect(mocks.mountMapPlaces).not.toHaveBeenCalled();
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(4);
        mocks.cluster.addLayer.mockClear();
        status.querySelector('button').click();
        expect(status.textContent).toBe('');
        expect(placeRequests()).toBe(2);
        answers[1].resolve({ data: catalog });
        await tick();
        expect(mocks.mountMapPlaces).toHaveBeenCalledOnce();
        expect(root.hasAttribute('data-places-ready')).toBe(true);
        expect(mocks.cluster.addLayer).toHaveBeenCalledTimes(2);
    });

    it('reports a login page instead of places as a failure', async () => {
        mount();
        answers[0].resolve({ data: '<!DOCTYPE html>' });
        await tick();
        expect(status.textContent).toContain('Die Orte konnten nicht geladen werden.');
        expect(mocks.mountMapPlaces).not.toHaveBeenCalled();
    });

    it('offers the search purchase without waiting for places', () => {
        root.dataset.searchOffer = '{}';
        mount();
        expect(mocks.mountMapSearch).toHaveBeenCalledOnce();
    });

    it('mounts the search offer only once', async () => {
        root.dataset.searchOffer = '{}';
        mount();
        answers[0].resolve({ data: catalog });
        await tick();
        expect(mocks.mountMapPlaces).toHaveBeenCalledOnce();
        expect(mocks.mountMapSearch).toHaveBeenCalledOnce();
    });

    it('ignores places that arrive after the page was left', async () => {
        mount();
        cleanup();
        answers[0].resolve({ data: catalog });
        await tick();
        expect(mocks.mountMapPlaces).not.toHaveBeenCalled();
        expect(status.textContent).toBe('');
    });
});
