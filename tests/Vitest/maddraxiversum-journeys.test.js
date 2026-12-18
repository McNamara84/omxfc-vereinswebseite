import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import http from '../../resources/js/http/client';
import { filterJourneys, mountMapJourneys } from '../../resources/js/maddraxiversum-journeys';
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
            <input type="checkbox" data-maddraxiversum-journeys><input type="checkbox" data-maddraxiversum-cities>
            <button aria-controls="journey-filters"></button>
            <div id="journey-filters">
                <input type="radio" name="journey-figure" value="both">
                <input type="radio" name="journey-figure" value="matt">
                <input type="radio" name="journey-figure" value="aruula">
                <input type="checkbox" data-journey-transport>
                <button aria-controls="journey-legend"></button><ul id="journey-legend"></ul>
                <button data-journey-choose></button><div data-journey-cycles></div>
                <p data-journey-status></p><button data-journey-list></button>
            </div>
        </div>
        <button data-journey-view><img alt=""><span></span></button>
        <aside data-journey-card><span data-field="title"></span><button data-journey-close></button></aside>
        <aside id="journey-list"><button data-journey-close></button><div data-journey-books></div></aside>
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
    expect(plymeth.getAttribute('aria-pressed')).toBe('true');
    find('.journey-badge').click();
    expect(find('[data-field="title"]').textContent).toBeTruthy();
    find('[data-journey-transport]').click();
    expect(find('#journey-legend').hidden).toBe(true);
    expect(find('.journey-badge')).toBeNull();
    expect(find('path[stroke-dasharray]')).toBeNull();
    find('[value="matt"]').click();
    expect(markers()).toContain(23);
    expect(markers()).not.toContain(22);
    find('[value="aruula"]').click();
    expect(markers()).toContain(22);
    expect(markers()).not.toContain(23);
    find('[data-journey-view]').click();
    expect(map.getZoom()).toBe(3);
    find('[data-journey-list]').click();
    expect(document.querySelectorAll('[data-journey-books] button')).toHaveLength(23);
    find('[data-journey-books] button').click();
    expect(map.getZoom()).toBe(5);
    expect(find('[data-field="title"]').textContent).toBe(world.books[0].title);
});

it('keeps filters in sync and hides the entire layer even after moving the map', async () => {
    mount();
    await tick();
    find('[data-journey-all]').click();
    expect(document.querySelectorAll('[data-journey-cycles] :checked')).toHaveLength(4);
    expect(markers()).toContain(28);
    find('[data-journey-none]').click();
    expect(markers()).toHaveLength(0);
    expect(find('[data-journey-list]').disabled).toBe(true);
    find('#journey-chooser input[value="2"]').click();
    expect(find('#journey-filters input[value="2"]').checked).toBe(true);
    find('[data-maddraxiversum-journeys]').click();
    map.setZoom(6);
    expect(find('.journey-marker, .journey-hit')).toBeNull();
    expect(find('[data-journey-view]').hidden).toBe(true);
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.journeys'))).toMatchObject({ enabled: false, cycles: [2] });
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

it('keeps the mobile filters open when the initial response arrives late', async () => {
    vi.spyOn(map, 'getSize').mockReturnValue(L.point(360, 720));
    mount();
    const filters = find('[aria-controls="journey-filters"]');
    expect(filters.getAttribute('aria-expanded')).toBe('false');
    filters.click();
    await tick();
    expect(filters.getAttribute('aria-expanded')).toBe('true');
    expect(find('[data-journey-card]').hidden).toBe(true);
    expect(find('[data-journey-list]').disabled).toBe(false);
});
