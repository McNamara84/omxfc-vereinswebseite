import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import markup from '../../resources/views/maddraxiversum/search.blade.php?raw';
import { mountMapSearch } from '../../resources/js/maddraxiversum-search';

const find = selector => document.querySelector(selector);
const toggle = () => find('.map-search-toggle button');
const panel = () => find('#map-search');
const input = () => find('#map-search-input');
const options = () => [...document.querySelectorAll('#map-search-results [role="option"]')];
const status = () => find('#map-search-status').textContent;
const note = () => find('[data-map-search-note]').textContent;
const tick = () => new Promise(resolve => setTimeout(resolve));
const press = key => input().dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
const range = (lat, lon) => ({ name: 'Eisgebirge', kind: 'range', lat, lon });
const catalog = {
    levels: { 4: [range(46.4, 9.8)], 5: [range(46.5, 9.9)], 6: [range(46.6, 10)] },
    searchNames: { Eisgebirge: ['Alpen'] },
};
let map, root, controller, entries, places, labels;

async function type(value) {
    input().value = value;
    input().dispatchEvent(new Event('input', { bubbles: true }));
    await tick();
}

const mount = options => mountMapSearch(root, map, { places, labels, signal: controller.signal, fog: true, ...options });

beforeEach(() => {
    controller = new AbortController();
    document.body.innerHTML = '<main><div id="map" tabindex="0"></div>' + markup + '</main>';
    root = find('#map');
    Object.defineProperties(root, { clientWidth: { value: 1000 }, clientHeight: { value: 700 } });
    map = L.map(root, { zoomAnimation: false, attributionControl: false }).setView([45, 10], 6);
    entries = [
        { name: 'Skölnirziti', category: 'Stadt' },
        { name: 'Coellen', category: 'Stadt', searchNames: ['Köln'] },
    ];
    places = { searchable: () => entries, show: vi.fn(() => ({ enabled: false })) };
    labels = { catalog: vi.fn(async () => catalog) };
});

afterEach(() => {
    controller.abort();
    map.remove();
});

it('opens from the button below the zoom controls and returns the focus on Escape', async () => {
    mount();
    expect(toggle().closest('.leaflet-top.leaflet-left')).toBeTruthy();
    expect(toggle().getAttribute('aria-label')).toBe('Orte suchen');
    toggle().click();
    expect(panel().hidden).toBe(false);
    expect(toggle().getAttribute('aria-expanded')).toBe('true');
    expect(document.activeElement).toBe(input());
    const outside = vi.fn();
    root.parentElement.addEventListener('keydown', outside);
    press('Escape');
    expect(panel().hidden).toBe(true);
    expect(document.activeElement).toBe(toggle());
    expect(outside).not.toHaveBeenCalled(); // Ein offenes Ortsblatt bleibt stehen.
});

it('walks through the results with the arrow keys and opens the first one without a selection', async () => {
    mount();
    toggle().click();
    await type('köln');
    expect(options().map(node => node.textContent)).toEqual(['Coellen auch Köln · Stadt', 'Skölnirziti Stadt']);
    expect(status()).toBe('2 Treffer');
    press('ArrowDown');
    expect(input().getAttribute('aria-activedescendant')).toBe(options()[0].id);
    press('ArrowUp');
    expect(options()[1].getAttribute('aria-selected')).toBe('true');
    press('Enter');
    expect(places.show).toHaveBeenLastCalledWith('Skölnirziti');
    expect(panel().hidden).toBe(true);
    toggle().click();
    await type('köln');
    press('Enter');
    expect(places.show).toHaveBeenLastCalledWith('Coellen');
});

it('marks a landscape with a ring until the zoom changes', async () => {
    mount();
    toggle().click();
    await type('alpen');
    options()[0].click();
    expect(map.getZoom()).toBe(6);
    expect(map.getCenter().lat).toBeCloseTo(46.6, 1);
    expect(root.querySelectorAll('.map-search-ring')).toHaveLength(1);
    expect(note()).toBe('Eisgebirge ist auf der Karte mit einem Ring markiert.');
    expect(document.activeElement).toBe(root);
    map.setZoom(7);
    expect(root.querySelector('.map-search-ring')).toBeNull();
});

it('keeps places searchable while map names are loading or missing', async () => {
    let finish;
    labels.catalog.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
    mount();
    toggle().click();
    await type('köln');
    expect(status()).toBe('2 Treffer');
    await type('alpen');
    expect(status()).toBe('Kartennamen werden geladen …');
    finish(null);
    await tick();
    expect(status()).toBe('Nichts gefunden. Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung. Landschaften konnten nicht geladen werden.');
});

it('repeats the query after a fog change and ignores the outdated catalogue', async () => {
    let late;
    labels.catalog.mockReturnValueOnce(new Promise(resolve => { late = resolve; }))
        .mockResolvedValueOnce({ levels: {}, searchNames: {} });
    const search = mount();
    toggle().click();
    await type('alpen');
    entries = [{ name: 'Berbow', category: 'Fischerdorf' }];
    search.setFog(false);
    late(catalog);
    await tick();
    expect(status()).toBe('Nichts gefunden.');
    await type('berbow');
    expect(options()).toHaveLength(1);
});

it('drops the results of the previous view at once, before the new map names arrive', async () => {
    const search = mount();
    toggle().click();
    await type('köln');
    expect(options()).toHaveLength(2);
    entries = [{ name: 'Berbow', category: 'Fischerdorf' }];
    labels.catalog.mockReturnValueOnce(new Promise(() => {}));
    search.setFog(true);
    expect(options()).toHaveLength(0);
    expect(status()).toBe('Kartennamen werden geladen …');
});

it('takes the short way across the date line to a landscape', async () => {
    labels.catalog.mockResolvedValue({ levels: { 5: [{ name: 'Beringsee', kind: 'sea', lat: 58, lon: 178 }] } });
    map.setView([58, -175], 5);
    mount({ fog: false });
    toggle().click();
    await type('beringsee');
    options()[0].click();
    expect(map.getCenter().lng).toBeCloseTo(-182, 1);
});

it.each([
    ['a place opens', () => map.fire('placeopen')],
    ['the fog changes', search => search.setFog(false)],
])('removes the ring when %s', async (_, act) => {
    const search = mount();
    toggle().click();
    await type('alpen');
    press('Enter');
    expect(find('.map-search-ring')).toBeTruthy();
    act(search);
    expect(find('.map-search-ring')).toBeNull();
});

it('makes room when a position is picked for the feedback', () => {
    mount();
    toggle().click();
    map.fire('feedbackchange');
    expect(panel().hidden).toBe(false);
    root.setAttribute('data-picking', '');
    map.fire('feedbackchange');
    expect(panel().hidden).toBe(true);
});

it.each(['journeyopen', 'placeopen', 'millanopen'])('closes when %s fires', event => {
    mount();
    toggle().click();
    map.fire(event);
    expect(panel().hidden).toBe(true);
});

it('announces a category it switched back on', async () => {
    places.show.mockReturnValueOnce({ enabled: true });
    mount();
    toggle().click();
    await type('coellen');
    press('Enter');
    expect(note()).toBe('Die Ortsart von Coellen war ausgeblendet und ist wieder eingeschaltet.');
});

it('loads nothing before the first opening and tries failed map names again', async () => {
    labels.catalog.mockResolvedValueOnce(null);
    mount();
    expect(labels.catalog).not.toHaveBeenCalled();
    toggle().click();
    await type('köln');
    expect(status()).toBe('2 Treffer. Landschaften konnten nicht geladen werden.');
    toggle().click();
    expect(panel().hidden).toBe(true);
    toggle().click();
    await tick();
    expect(input().value).toBe('köln');
    expect([input().selectionStart, input().selectionEnd]).toEqual([0, 4]);
    expect(status()).toBe('2 Treffer');
    toggle().click();
    toggle().click();
    expect(labels.catalog).toHaveBeenCalledTimes(2);
});

it('explains short queries and long result lists', async () => {
    entries = Array.from({ length: 25 }, (_, i) => ({ name: 'Ort ' + i, category: 'Dorf' }));
    mount();
    toggle().click();
    expect(status()).toBe('Mindestens zwei Buchstaben eingeben.');
    await type(' ?o');
    expect(status()).toBe('Mindestens zwei Buchstaben eingeben.');
    expect(input().getAttribute('aria-expanded')).toBe('false');
    await type('ort');
    expect(status()).toBe('8 von 25 Treffern. Gib mehr Buchstaben ein.');
    expect(input().getAttribute('aria-expanded')).toBe('true');
    await type('ort 24');
    expect(status()).toBe('1 Treffer');
});

it('keeps the chosen option while late map names extend the list', async () => {
    let finish;
    labels.catalog.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
    entries.push({ name: 'Alpenau', category: 'Dorf' });
    mount();
    toggle().click();
    await type('alpen');
    press('ArrowDown');
    finish(catalog);
    await tick();
    expect(options()).toHaveLength(2);
    expect(find('[aria-selected="true"] span').textContent).toBe('Alpenau');
    expect(input().getAttribute('aria-activedescendant')).toBe(find('[aria-selected="true"]').id);
});

it('renders names as text and works without the label switch', async () => {
    entries = [{ name: '<b>Ort</b>', category: 'Dorf' }];
    labels = undefined;
    mount();
    toggle().click();
    await type('ort');
    expect(options()[0].querySelector('b')).toBeNull();
    expect(status()).toBe('1 Treffer');
    await type('alpen');
    expect(status()).toBe('Nichts gefunden. Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung.');
});

it('submits like Enter for keyboards that send no key event', async () => {
    mount();
    toggle().click();
    await type('coellen');
    const submit = new Event('submit', { bubbles: true, cancelable: true });
    panel().dispatchEvent(submit);
    expect(submit.defaultPrevented).toBe(true);
    expect(places.show).toHaveBeenCalledWith('Coellen');
});

it('tells the other map layers when its size changes and cleans up', async () => {
    const opened = vi.fn();
    const changed = vi.fn();
    map.on('searchopen', opened);
    map.on('searchchange', changed);
    mount();
    toggle().click();
    expect(opened).toHaveBeenCalledOnce();
    expect(changed).toHaveBeenCalled();
    await type('alpen');
    press('Enter');
    expect(find('.map-search-ring')).toBeTruthy();
    toggle().click();
    controller.abort();
    expect(toggle()).toBeNull();
    expect(panel().hidden).toBe(true);
    expect(find('.map-search-ring')).toBeNull();
});

it('stays away without an unlocked search', () => {
    panel().remove();
    expect(mount()).toBeUndefined();
    expect(toggle()).toBeNull();
});

it('offers the locked search on the same button and asks for the purchase dialog', () => {
    panel().remove();
    root.dataset.searchOffer = JSON.stringify({ search: true, title: 'Ortssuche', cost: 50, notice: null });
    const request = vi.fn();
    root.addEventListener('searchrequest', request);
    mount();
    expect(toggle().getAttribute('aria-label')).toBe('Ortssuche freischalten');
    expect(toggle().getAttribute('aria-haspopup')).toBe('dialog');
    toggle().click();
    expect(request).toHaveBeenCalledOnce();
    expect(labels.catalog).not.toHaveBeenCalled();
});

it('names a stopped sale on the button, also when the sale stops after loading', () => {
    panel().remove();
    const offer = { search: true, title: 'Ortssuche', cost: 50, notice: null };
    root.dataset.searchOffer = JSON.stringify(offer);
    mount();
    root.dataset.searchOffer = JSON.stringify({ ...offer, notice: 'Erscheint mit dem nächsten Update' });
    root.dispatchEvent(new Event('searchofferchange'));
    expect(toggle().getAttribute('aria-label')).toBe('Ortssuche · Erscheint mit dem nächsten Update');
    expect(toggle().title).toBe('Ortssuche · Erscheint mit dem nächsten Update');
    controller.abort();
    expect(toggle()).toBeNull();
});

it('opens right away after the purchase', async () => {
    mount({ open: true });
    expect(panel().hidden).toBe(false);
    expect(document.activeElement).toBe(input());
    await type('alpen');
    expect(options()).toHaveLength(1);
});
