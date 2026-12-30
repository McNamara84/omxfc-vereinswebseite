import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import http from '../../resources/js/http/client';
import { filterJourneys, mountMapJourneys } from '../../resources/js/maddraxiversum-journeys';
import { createJourneyLayer, journeyPosition, unwrapPath } from '../../resources/js/maddraxiversum-paths';
import world from '../../resources/maps/maddraxiversum/journeys.json';

vi.mock('../../resources/js/http/client', () => ({ default: { get: vi.fn() } }));

const find = selector => document.querySelector(selector);
const markers = () => [...document.querySelectorAll('[data-novel]')].map(node => Number(node.dataset.novel));
const tick = () => Promise.resolve();
let map, controller;

beforeEach(() => {
    document.body.innerHTML = `
        <div id="map" data-journeys-url="/limited" data-world-journeys-url="/world"></div>
        <div data-map-controls data-icons="/images">
            <button aria-controls="map-settings"></button>
            <div id="map-settings">
                <input type="checkbox" data-maddraxiversum-journeys><input type="checkbox" data-maddraxiversum-cities>
                <button aria-controls="journey-filters"></button>
                <p data-journey-status role="status"></p>
                <div id="journey-filters">
                    <input type="radio" name="journey-figure" value="both">
                    <input type="radio" name="journey-figure" value="matt">
                    <input type="radio" name="journey-figure" value="aruula">
                    <input type="checkbox" data-journey-transport>
                    <button aria-controls="journey-legend"></button><ul id="journey-legend"></ul>
                    <button data-journey-choose></button><div data-journey-cycles></div>
                    <button data-journey-list></button><button data-journey-stages></button>
                </div>
            </div>
        </div>
        <aside data-journey-card><h2 data-field="title" tabindex="-1"></h2><button data-journey-close></button></aside>
        <aside id="journey-list"><h2 id="journey-list-title"></h2><button data-journey-close></button><div data-journey-books></div></aside>
        <dialog id="journey-chooser"><button data-journey-all></button><button data-journey-none></button>
            <div data-journey-cycles></div><div data-journey-pending></div></dialog>`;
    const root = find('#map');
    Object.defineProperties(root, { clientWidth: { value: 1440 }, clientHeight: { value: 720 } });
    map = L.map(root, { zoomAnimation: false, zoomControl: false, attributionControl: false }).setView([0, 0], 2);
    controller = new AbortController();
    http.get.mockResolvedValue({ data: world });
});

const mount = () => mountMapJourneys(find('#map'), map, find('[data-maddraxiversum-cities]'), controller.signal);

afterEach(() => {
    controller.abort();
    map.remove();
    localStorage.clear();
    vi.resetAllMocks();
    vi.restoreAllMocks();
});

it('keeps locked and upcoming cycles out of both checkbox groups and the select-all action', async () => {
    const notice = 'Erscheint mit dem nächsten Update';
    const offers = {
        2: { cycle: 2, cost: 10, title: 'Reiserouten · Meeraka' },
        3: { cycle: 3, cost: 10, title: 'Reiserouten · Expedition', notice },
    };
    find('#map').dataset.cycleOffers = JSON.stringify(offers);
    const cycles = world.cycles.map((cycle, i) => ({ ...cycle, available: i === 0 || i === 3 }));
    http.get.mockResolvedValue({ data: { ...world, cycles } });
    const key = 'omxfc.maddraxiversum.journeys';
    localStorage.setItem(key, JSON.stringify({ cycles: [2, 3] }));
    mount();
    await tick();
    for (const group of document.querySelectorAll('[data-journey-cycles]')) {
        expect(group.querySelector('[data-unlock-cycle="2"]').getAttribute('aria-label')).toContain('Meeraka für 10 Baxx');
        expect(group.querySelector('[data-unlock-cycle="3"]')).toBeNull();
        expect(group.textContent).toContain(notice);
        expect([...group.querySelectorAll('input:checked')].map(input => input.value)).toEqual(['1']);
    }
    expect(find('[data-journey-pending]').textContent).not.toContain('Expedition');
    find('[data-journey-all]').click();
    expect(JSON.parse(localStorage.getItem(key)).cycles).toEqual([1, 4]);
    offers[2].notice = notice;
    find('#map').dataset.cycleOffers = JSON.stringify(offers);
    find('#map').dispatchEvent(new Event('cycleofferschange'));
    expect(find('[data-unlock-cycle]')).toBeNull();
});

it('activates the newly purchased route without losing the previous selection', async () => {
    mountMapJourneys(find('#map'), map, find('[data-maddraxiversum-cities]'), controller.signal, { cycle: 2 });
    await tick();
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.journeys')).cycles).toEqual([1, 2]);
});

it('keeps shared paths in both individual views and excludes side stories from them', () => {
    for (const who of ['aruula', 'matt']) {
        const { books, legs } = filterJourneys(world, [1, 2], who);
        expect(books.every(book => [who, 'both'].includes(book.who))).toBe(true);
        expect(legs.every(leg => [who, 'both'].includes(leg.who))).toBe(true);
        expect(books.map(book => book.number)).toEqual(expect.arrayContaining([1, 21, 38, 49]));
    }
    expect(filterJourneys(world, [2], 'both').books).toHaveLength(25);
    expect(filterJourneys(world, [], 'both')).toEqual({ books: [], legs: [] });
});

it('renders individual novel markers, the transport key and clickable stages at detail zoom', async () => {
    mount();
    await tick();
    expect(markers()).toHaveLength(24);
    const plymeth = find('[data-novel="21"]');
    expect(plymeth.style.left).not.toBe(find('[data-novel="22"]').style.left);
    expect(find('[data-novel][aria-pressed="true"]')).toBeNull();
    expect(find('[data-journey-card]').hidden).toBe(true);
    plymeth.click();
    expect(find('[data-novel="21"]').getAttribute('aria-pressed')).toBe('true');
    expect(find('[data-journey-card]').hidden).toBe(false);
    expect(find('[data-field="title"]').textContent).toBe(world.books[20].title);
    find('.journey-badge').click();
    expect(find('[data-field="title"]').textContent).toBeTruthy();
    find('[data-journey-transport]').click();
    expect(find('#journey-legend').hidden).toBe(true);
    expect(find('.journey-badge')).toBeNull();
    // Die gestrichelte Kennzeichnung der Schätzungen bleibt unabhängig von der Legende.
    const patterns = [...document.querySelectorAll('path[stroke-dasharray]')].map(path => path.getAttribute('stroke-dasharray'));
    expect(new Set(patterns)).toEqual(new Set(['7 5']));
    find('[value="matt"]').click();
    expect(markers()).toContain(23);
    expect(markers()).not.toContain(22);
    find('[value="aruula"]').click();
    expect(markers()).toContain(22);
    expect(markers()).not.toContain(23);
    map.setZoom(3);
    find('[data-journey-list]').click();
    expect(document.querySelectorAll('[data-journey-books] button')).toHaveLength(23);
    find('[data-journey-books] button').click();
    expect(map.getZoom()).toBe(5);
    expect(find('[data-field="title"]').textContent).toBe(world.books[0].title);
});

it('keeps the map visible on mobile and responds to a changing drawer width', async () => {
    const size = vi.spyOn(map, 'getSize').mockReturnValue(L.point(390, 780));
    mount();
    await tick();
    const settings = find('#map-settings');
    const fold = find('[aria-controls="map-settings"]');
    expect(settings.hidden).toBe(true);
    find('[data-maddraxiversum-cities]').click();
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.journeys')).collapsed).toBe(false);
    fold.click();
    expect(settings.hidden).toBe(false);
    size.mockReturnValue(L.point(1150, 800));
    map.fire('resize');
    expect(settings.hidden).toBe(false);
    size.mockReturnValue(L.point(390, 780));
    map.fire('resize');
    expect(fold.getAttribute('aria-expanded')).toBe('false');
});

it('restores the folded controls without hiding the route or changing the selected filters', async () => {
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"collapsed":true,"figure":"matt","cities":true}');
    mount();
    await tick();
    const fold = find('[aria-controls="map-settings"]');
    expect(fold.getAttribute('aria-expanded')).toBe('false');
    expect(find('#map-settings').hidden).toBe(true);
    expect(markers()).toContain(23);
    expect(markers()).not.toContain(22);
    find('[data-novel="21"]').click();
    expect(find('[data-journey-card]').hidden).toBe(false);
    fold.click();
    expect(fold.getAttribute('aria-expanded')).toBe('true');
    expect(find('#map-settings').hidden).toBe(false);
    expect(find('[value="matt"]').checked).toBe(true);
    expect(find('[data-maddraxiversum-cities]').checked).toBe(true);
    expect(find('[data-novel="21"]').getAttribute('aria-pressed')).toBe('true');
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.journeys')).collapsed).toBe(false);
    find('[data-journey-list]').click();
    fold.click();
    find('#journey-list [data-journey-close]').click();
    expect(document.activeElement).toBe(fold);
});

it('keeps filters in sync and hides the entire layer even after moving the map', async () => {
    mount();
    await tick();
    find('[data-journey-all]').click();
    for (const group of document.querySelectorAll('[data-journey-cycles]')) {
        expect([...group.querySelectorAll(':checked')].map(box => box.value)).toEqual(['1', '2', '3', '4']);
    }
    expect(markers()).toContain(28);
    find('[data-journey-none]').click();
    expect(markers()).toHaveLength(0);
    expect(find('[data-journey-list]').disabled).toBe(true);
    expect(find('[data-journey-stages]').disabled).toBe(true);
    find('#journey-chooser input[value="2"]').click();
    expect(find('#journey-filters input[value="2"]').checked).toBe(true);
    find('[data-maddraxiversum-journeys]').click();
    map.setZoom(6);
    expect(find('.journey-marker, .journey-hit')).toBeNull();
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.journeys'))).toMatchObject({ enabled: false, cycles: [2] });
});

it('shows only the selected cycles and keeps novels without a map point in the list', async () => {
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3]}');
    const fog = mount();
    fog(false);
    await tick();
    const list = () => [...document.querySelectorAll('[data-journey-books] button')];
    find('[data-journey-list]').click();
    expect(list()).toHaveLength(25);
    expect(markers()).not.toContain(51);
    const center = map.getCenter();
    const orbit = list().find(button => button.textContent.includes('Im Orbit'));
    expect(orbit.textContent).toContain('ohne Kartenpunkt');
    orbit.click();
    expect(map.getCenter()).toEqual(center);
    expect(find('[data-field="title"]').textContent).toBe('Im Orbit');
    find('#journey-filters input[value="4"]').click();
    expect(map.getZoom()).toBeLessThanOrEqual(3);
    expect(find('[data-journey-view], .journey-views, .journey-inset')).toBeNull();
    find('[data-journey-list]').click();
    expect(list()).toHaveLength(50);
    find('#journey-chooser input[value="3"]').click();
    find('[data-journey-list]').click();
    expect(list()).toHaveLength(25);
    expect(list()[0].textContent).toContain('Im Bergwerk der Mutanten');
    find('[value="aruula"]').click();
    map.setZoom(5);
    expect(markers()).not.toContain(82);
    expect(markers()).toContain(79);
    find('[value="matt"]').click();
    expect(markers()).toContain(82);
    expect(markers()).not.toContain(84);
});

it('uses the short crossing for MX 73 in the world view and when locating the stage', async () => {
    const leg = world.legs.find(item => item.book === 73);
    const west = unwrapPath(leg.path);
    const east = unwrapPath(leg.path, 170);
    expect(west[0]).toEqual([66.0224, -173.95488]);
    expect(west.at(-1)).toEqual([64.5, -213.5]);
    expect(east.at(-1)).toEqual([64.5, 146.5]);
    expect(east).toContainEqual([65.009, 151.995]);
    for (let i = 1; i < west.length; i++) {
        expect(east[i][1] - west[i][1]).toBeCloseTo(360);
        expect(Math.abs(west[i][1] - west[i - 1][1])).toBeLessThan(2);
    }
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3,4]}');
    const fog = mount();
    fog(false);
    await tick();
    const midpoint = map.unproject(journeyPosition(map, leg, 5), 5).wrap();
    expect(Math.abs(midpoint.lng)).toBeGreaterThan(160);
    let paths;
    map.on('journeychange', e => { if (e.paths) paths = e.paths; });
    map.setView([65, 179], 4);
    const path = paths[world.legs.filter(item => item.cycle >= 3).indexOf(leg)];
    expect(Math.abs(path[1].x - path[0].x)).toBeLessThan(400);
});

it('keeps MX 73, its marker and MX 75 connected after panning the 1440px map to 20°E', async () => {
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3,4]}');
    let paths;
    map.on('journeychange', e => { if (e.paths) paths = e.paths; });
    const fog = mount();
    fog(false);
    await tick();
    map.setView([55, 0], 2);
    map.panTo([55, 20], { animate: false });

    const anchors = [...document.querySelectorAll('[data-novel="73"]')].map(marker =>
        L.point(parseFloat(marker.style.left), parseFloat(marker.style.top)));
    expect(anchors).toHaveLength(2);
    for (const longitude of [-213.5, 146.5]) {
        const junction = map.latLngToContainerPoint([64.5, longitude]);
        expect(paths.some(path => path.at(-1).equals(junction))).toBe(true);
        expect(paths.some(path => path[0].equals(junction))).toBe(true);
        expect(anchors).toContainEqual(junction);
    }

    map.panTo([55, -145], { animate: false });
    expect(document.querySelectorAll('[data-novel="73"]')).toHaveLength(1);
});

it.each([936, 1440])('keeps the return to Britana beside Eurasia in the %ipx world overview', async width => {
    vi.spyOn(map, 'getSize').mockImplementation(() => L.point(width, 630));
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3,4]}');
    let paths;
    map.on('journeychange', e => { if (e.paths) paths = e.paths; });
    const fog = mount();
    fog(false);
    await tick();
    // Sehr kurze Etappen können bei kleinem Zoom auf einen Pixel zusammenfallen.
    const xs = paths.flat().map(point => point.x);
    expect(Math.max(...xs)).toBeLessThan(width - 290);
    expect(Math.min(...xs)).toBeGreaterThan(0);
    expect(paths.at(-1).at(-1).x).toBeCloseTo(Math.min(...xs), -1);
});

it('keeps the separate walks at Fort Yukon and the shared crossing in the selected Expedition', () => {
    const travels = (cycles, figure) => filterJourneys(world, cycles, figure).legs
        .filter(leg => [69, 70].includes(leg.book)).map(leg => leg.title);
    const common = ['Quer durch Alaska', 'Von der Schmiede zu den Stegen', 'Über die Beringstraße', 'Im Beiboot zum Strand'];
    expect(travels([1, 2, 4], 'both')).toEqual([]);
    expect(travels([3], 'both')).toEqual(['Nach Fort Yukon', 'Ersatzteile in den Ruinen', 'Hinter dem Hügel', ...common]);
    expect(travels([3], 'matt')).toEqual(['Nach Fort Yukon', 'Ersatzteile in den Ruinen', ...common]);
    expect(travels([3], 'aruula')).toEqual(['Nach Fort Yukon', 'Hinter dem Hügel', ...common]);
});

it('keeps the distinct flights to the bear lake in the combined and individual views', async () => {
    const legs = world.legs.filter(leg => leg.book === 66 && leg.mode === 'air');
    http.get.mockResolvedValue({ data: { ...world, legs } });
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3]}');
    const fog = mount();
    fog(false);
    await tick();
    const hits = () => [...document.querySelectorAll('.journey-hit')].map(n => n.getAttribute('d'));
    expect(hits()).toHaveLength(2);
    const [matt, aruula] = hits();
    expect(matt).not.toEqual(aruula);
    find('[value="matt"]').click();
    expect(hits()).toEqual([matt]);
    find('[value="aruula"]').click();
    expect(hits()).toEqual([aruula]);
});

it('moves estimates clear of crossing paths without checking distant river segments', () => {
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    const clip = vi.spyOn(L.LineUtil, 'clipSegment');
    const leg = { who: 'both', book: 1, estimated: true, path: [[0, -40], [0, 40]] };
    const crossing = { who: 'both', path: [[11, -40], [11, 40]] };
    const river = { who: 'both', path: Array.from({ length: 200 }, (_, i) => [63, -140 + i / 20]) };
    const render = legs => draw({ books: [], legs, figure: 'both', transport: false });
    render([leg]);
    const middle = map.latLngToContainerPoint([0, 0]).y;
    expect(parseFloat(find('.journey-estimate').style.top)).toBeLessThan(middle);
    clip.mockClear();
    render([leg, crossing]);
    const below = find('.journey-estimate').style.top;
    expect(parseFloat(below)).toBeGreaterThan(middle);
    const checks = clip.mock.calls.length;
    expect(checks).toBeGreaterThan(0);
    clip.mockClear();
    render([river, leg, crossing]);
    expect(clip).toHaveBeenCalledTimes(checks);
    expect(find('.journey-estimate').style.top).toBe(below);
});

it('shows a single estimate per novel without dropping the separate click targets', () => {
    const legs = world.legs.filter(leg => leg.book === 39);
    map.setView([37.5, -79.5], 8);
    const draw = createJourneyLayer(map, '', vi.fn(), vi.fn(), controller.signal);
    draw({ books: [], legs, figure: 'both', transport: true });
    expect(document.querySelectorAll('.journey-hit')).toHaveLength(3);
    expect(document.querySelectorAll('.journey-estimate')).toHaveLength(1);
    expect(find('.journey-estimate').textContent).toContain('MX 39');
});

it('keeps MX 84 visibly estimated even with the transport legend disabled', async () => {
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[4],"transport":false}');
    const fog = mount();
    fog(false);
    await tick();
    const note = find('.journey-estimate[aria-label^="MX 84 "]');
    expect(note.textContent).toContain('geschätzt');
    note.click();
    expect(find('[data-field="title"]').textContent).toBe('Flucht durch die Taiga');
    expect(find('[data-novel="84"]')).toBeNull();
    fog(true);
    expect(find('.journey-estimate')).toBeNull();
});

it('keeps the estimated Taiga route above its mobile report without zooming in', async () => {
    vi.spyOn(map, 'getSize').mockImplementation(() => L.point(360, 630));
    find('[data-map-controls]').getBoundingClientRect = () => ({ bottom: 150 });
    find('[data-journey-card]').getBoundingClientRect = () => ({ top: 260 });
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[4]}');
    const fog = mount();
    fog(false);
    await tick();
    const zoom = map.getZoom();
    find('.journey-estimate[aria-label^="MX 84 "]').click();
    const leg = world.legs.find(item => item.book === 84);
    const middle = map.unproject(journeyPosition(map, leg, zoom), zoom);
    expect(map.getZoom()).toBe(zoom);
    expect(Math.abs(map.latLngToContainerPoint(middle).y - 205)).toBeLessThanOrEqual(1);
});

it('centres the selected marker between the measured card and filters, including the novel offset', async () => {
    vi.spyOn(map, 'getSize').mockImplementation(() => L.point(936, 500));
    find('#map').getBoundingClientRect = () => ({ left: 20 });
    find('[data-journey-card]').getBoundingClientRect = () => ({ right: 442 });
    find('[data-map-controls]').getBoundingClientRect = () => ({ left: 650 });
    mount();
    await tick();
    find('[data-journey-list]').click();
    document.querySelectorAll('[data-journey-books] button')[1].click();
    const marker = find('[data-novel="2"]');
    expect(Math.abs(parseFloat(marker.style.left) - 526)).toBeLessThanOrEqual(1);
    expect(document.activeElement).toBe(find('[data-field="title"]'));
});

it('positions the marker in the gap above the mobile detail card after the filters collapse', async () => {
    vi.spyOn(map, 'getSize').mockImplementation(() => L.point(360, 720));
    find('#map').getBoundingClientRect = () => ({ top: 100 });
    find('[data-journey-card]').getBoundingClientRect = () => ({ top: 480 });
    find('[data-map-controls]').getBoundingClientRect = () => ({ bottom: find('#journey-filters').hidden ? 260 : 790 });
    mount();
    await tick();
    find('[aria-controls="journey-filters"]').click();
    find('[data-journey-list]').click();
    find('[data-journey-books] button').click();
    expect(Math.abs(parseFloat(find('[data-novel="1"]').style.top) - 270)).toBeLessThanOrEqual(1);
});

it('opens an unambiguous stage immediately without a chooser', async () => {
    const leg = world.legs.find(leg => leg.title === 'Zu Fuß zum Bunker');
    http.get.mockResolvedValue({ data: { ...world, legs: [leg] } });
    mount();
    await tick();
    find('.journey-hit').dispatchEvent(new MouseEvent('click', { bubbles: true }));
    expect(find('#journey-list').hidden).toBe(true);
    expect(find('[data-field="title"]').textContent).toBe(leg.title);
});

it('offers both directions of the short MX 2 path even under another hit target', async () => {
    mount();
    await tick();
    map.setZoom(6);
    const shared = map.latLngToContainerPoint(world.books[1].point);
    for (const title of ['In die Altstadt', 'Zurück zum Flughafen']) {
        document.querySelectorAll('.journey-hit')[3].dispatchEvent(new MouseEvent('click', {
            bubbles: true, clientX: shared.x, clientY: shared.y,
        }));
        expect(find('#journey-list-title').textContent).toBe('Etappe auswählen');
        const options = [...document.querySelectorAll('[data-journey-books] button')];
        expect(options.map(option => option.textContent)).toEqual(expect.arrayContaining([
            expect.stringContaining('In die Altstadt'), expect.stringContaining('Zurück zum Flughafen'),
        ]));
        expect(find('[data-journey-books]').textContent).not.toContain('Getrennte Wege in Millan');
        options.find(option => option.textContent.includes(title)).click();
        expect(find('[data-field="title"]').textContent).toBe(title);
    }
});

it('keeps every complete filtered stage accessible even without transport icons or visible markers', async () => {
    const clipped = { cycle: 1, who: 'both', path: [[45, 10], [44, 11]] };
    http.get.mockResolvedValue({ data: { ...world, legs: [...world.legs, clipped] } });
    mount();
    await tick();
    find('[data-journey-transport]').click();
    find('[data-journey-all]').click();
    map.setZoom(2);
    const stages = find('[data-journey-stages]');
    find('[data-journey-list]').click();
    stages.click();
    expect(stages.getAttribute('aria-expanded')).toBe('true');
    expect(find('[data-journey-list]').getAttribute('aria-expanded')).toBe('false');
    const options = [...find('[data-journey-books]').querySelectorAll('button')];
    expect(options).toHaveLength(world.legs.length);
    for (const [index, leg] of world.legs.entries()) {
        expect(options[index].getAttribute('aria-label')).toContain(leg.title);
    }
    options.find(button => button.textContent.includes('Unter Wasser zur KIEW')).click();
    expect(document.activeElement.textContent).toBe('Unter Wasser zur KIEW');
    expect(map.getZoom()).toBe(5);
    find('[value="aruula"]').click();
    stages.click();
    expect(find('[data-journey-books]').textContent).not.toContain('Unter Wasser zur KIEW');
    expect(find('[data-journey-books]').textContent).toContain('Getrennte Wege in Millan');
    find('#journey-list [data-journey-close]').click();
    expect(document.activeElement).toBe(stages);
});

it('distinguishes walking and riding on the same stage and simplifies the lowest zoom levels', async () => {
    const leg = world.legs.find(item => item.book === 15);
    http.get.mockResolvedValue({ data: { ...world, legs: [leg] } });
    mount();
    await tick();
    const dash = () => find('path[stroke-dasharray]').getAttribute('stroke-dasharray');
    expect(dash()).toBe('4.2 6.2');
    find('[value="matt"]').click();
    expect(dash()).toBe('0.05 6.6');
    find('[value="aruula"]').click();
    expect(dash()).toBe('4.2 6.2');
    map.setZoom(2);
    expect(find('path[stroke-dasharray]')).toBeNull();
});

it.each(['sea', 'rail'])('limits %s details to the visible area at zoom 12 and preserves the stage', async mode => {
    const leg = { ...world.legs[0], mode, path: [[40.821, -50], [40.821, 14.426], [40.821, 40]] };
    http.get.mockResolvedValue({ data: { ...world, legs: [leg] } });
    mount();
    await tick();
    map.setView([40.821, 14.426], 12);
    const hit = find('.journey-hit');
    const detail = hit.previousElementSibling.getAttribute('d');
    expect(detail.length).toBeGreaterThan(100);
    expect(detail.length).toBeLessThan(40000);
    hit.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    expect(find('[data-field="title"]').textContent).toBe(leg.title);
});

it('discards late world responses and clears hidden list and detail content on every fog switch', async () => {
    const limited = { data: { cycles: world.cycles, books: [world.books[20]], legs: [] } };
    let resolveWorld;
    http.get.mockResolvedValueOnce(limited).mockReturnValueOnce(new Promise(resolve => { resolveWorld = resolve; }));
    const fog = mount();
    await tick();
    fog(false);
    fog(true);
    resolveWorld({ data: world });
    await tick();
    expect(markers()).toEqual([21]);
    expect(http.get.mock.calls[1][1].signal.aborted).toBe(true);
    fog(false);
    await tick();
    find('[data-journey-all]').click();
    find('[data-journey-list]').click();
    expect(find('[data-journey-books]').textContent).toContain('Las Vegas');
    fog(true);
    expect(find('[data-journey-books]').textContent).toBe('');
    expect(find('[data-field="title"]').textContent).toBe('');
    expect(markers()).toEqual([21]);
});

it('does not request routes when disabled and aborts a pending request on disposal', async () => {
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"enabled":false}');
    mount();
    expect(http.get).not.toHaveBeenCalled();
    find('[data-maddraxiversum-journeys]').click();
    controller.abort();
    await tick();
    expect(http.get.mock.calls[0][1].signal.aborted).toBe(true);
    expect(find('.leaflet-journeys-pane')).toBeNull();
});

it.each([true, false])('keeps a feedback location when saved routes arrive late (fog %s)', async fog => {
    localStorage.setItem('omxfc.maddraxiversum.journeys', '{"cycles":[3,4]}');
    const request = Promise.withResolvers();
    http.get.mockReturnValueOnce(request.promise);
    const initial = { lat: 45.5, lng: 10.5, zoom: 8, fog };
    map.setView([initial.lat, initial.lng], initial.zoom);
    mountMapJourneys(find('#map'), map, find('[data-maddraxiversum-cities]'), controller.signal, initial);
    expect(http.get.mock.calls[0][0]).toBe(fog ? '/limited' : '/world');
    request.resolve({ data: world });
    await tick();
    expect(map.getCenter()).toMatchObject({ lat: initial.lat, lng: initial.lng });
    expect(map.getZoom()).toBe(initial.zoom);
});

it('keeps the mobile filters open when the initial response arrives late', async () => {
    vi.spyOn(map, 'getSize').mockImplementation(() => L.point(360, 720));
    mount();
    const filters = find('[aria-controls="journey-filters"]');
    expect(filters.getAttribute('aria-expanded')).toBe('false');
    filters.click();
    await tick();
    expect(filters.getAttribute('aria-expanded')).toBe('true');
    expect(find('[data-journey-card]').hidden).toBe(true);
    expect(find('[data-journey-list]').disabled).toBe(false);
});

it('announces mobile load failures with collapsed filters and allows retrying directly', async () => {
    vi.spyOn(map, 'getSize').mockImplementation(() => L.point(360, 720));
    vi.spyOn(console, 'error').mockImplementation(() => {});
    http.get.mockRejectedValueOnce(new Error('offline'));
    mount();
    await tick();
    const status = find('[data-journey-status]');
    expect(find('#journey-filters').hidden).toBe(true);
    expect(status.closest('[hidden]')).toBeNull();
    expect(status.textContent).toContain('Erneut versuchen');
    status.querySelector('button').click();
    await tick();
    expect(http.get).toHaveBeenCalledTimes(2);
    expect(status.textContent).toBe('');
    expect(find('[data-journey-stages]').disabled).toBe(false);
    expect(document.activeElement).toBe(find('[aria-controls="journey-filters"]'));
});

it('makes room for the search and keeps the novel selection closed', async () => {
    mount();
    await tick();
    find('[data-novel="21"]').click();
    expect(find('[data-journey-card]').hidden).toBe(false);
    map.fire('searchopen');
    expect(find('[data-journey-card]').hidden).toBe(true);
    find('[data-journey-list]').click();
    expect(find('#journey-list').hidden).toBe(false);
    map.fire('searchopen');
    expect(find('#journey-list').hidden).toBe(true);
});
