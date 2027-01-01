import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import http from '../../resources/js/http/client';
import { groupCountries, mountCountryOffers, purchaseViewport } from '../../resources/js/maddraxiversum-countries';

vi.mock('../../resources/js/http/client', () => ({ default: { post: vi.fn() } }));

const suizza = { title: 'Suizza', point: [200, 150], country: 'suizza', cost: 20 };
const beljeq = { title: 'Beljeq', point: [210, 160], country: 'beljeq', cost: 10 };
const sveedi = { title: 'Sveedi und die Dreizehn Inseln', point: [450, 90], country: 'sveedi', cost: 25 };
const tschukotka = {
    title: 'Tschukotka', country: 'tschukotka', cost: 20,
    point: [66.66667, 171], fallbackPoint: [66.7, -175.2],
};
const find = selector => document.querySelector(selector);
const offer = () => find('.country-unlock');
const confirm = () => find('[data-country-confirm]');
let map, root, controller, refresh, dialog;

function mount(offers = [suizza], wallet = { availableBaxx: 45 }) {
    root.dataset.countryOffers = JSON.stringify(offers);
    root.dataset.countryWallet = JSON.stringify(wallet);
    return mountCountryOffers(root, map, controller.signal, true, refresh);
}

beforeEach(() => {
    document.body.innerHTML = `
        <section>
            <div id="map" data-country-purchase="/laender/__country__/freischalten"></div>
            <dialog data-country-dialog>
                <h2 id="country-title"></h2><p id="country-balance"></p><div data-country-list></div>
                <p data-country-error></p><button data-country-dismiss></button><button data-country-confirm></button>
            </dialog>
        </section>`;
    controller = new AbortController();
    root = find('#map');
    map = Object.assign(new L.Evented(), {
        getCenter: () => L.latLng(0, 0),
        getSize: () => L.point(640, 480),
        getBounds: () => ({ contains: point => point[0] < 640 }),
        latLngToContainerPoint: point => L.point(...point),
    });
    refresh = vi.fn();
    dialog = find('dialog');
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => { dialog.open = false; dialog.dispatchEvent(new Event('close')); };
});

afterEach(() => {
    controller.abort();
    document.body.replaceChildren();
    vi.resetAllMocks();
    sessionStorage.clear();
});

function view(lat, lng, zoom) {
    const center = L.latLng(lat, lng);
    const size = L.point(1152, 812);
    const crs = L.CRS.EPSG3857;
    const origin = crs.latLngToPoint(center, zoom).subtract(size.divideBy(2)).round();
    const bounds = L.latLngBounds(crs.pointToLatLng(origin, zoom), crs.pointToLatLng(origin.add(size), zoom));
    Object.assign(map, {
        getCenter: () => center,
        getZoom: () => zoom,
        getSize: () => size,
        getBounds: () => bounds,
        latLngToContainerPoint: point => crs.latLngToPoint(L.latLng(point), zoom).round().subtract(origin),
    });
    map.fire('moveend');
}

it('keeps one focusable offer across the date line and falls back to the visible peninsula', () => {
    view(62.76, -158.22, 4);
    mount([tschukotka]);
    const button = offer();
    expect(button.style.left).toBe('226px');
    expect(button.style.top).toBe('302px');
    button.focus();
    view(63.69, -153.78, 5);
    expect(document.activeElement).toBe(button);
    expect(button.style.left).toBe('88px');
    expect(button.style.top).toBe('242px');
    view(66.4, 174, 5);
    expect(document.querySelectorAll('.country-unlock')).toHaveLength(1);
    expect(button.style.left).toBe('508px');
    expect(button.style.top).toBe('391px');
    expect(button.getAttribute('aria-label')).toBe('Tschukotka für 20 Baxx freischalten');
    view(66.7, 184.8, 7);
    expect(button.style.left).toBe('576px');
    view(50, 10, 5);
    expect(offer()).toBeNull();
});

it('resumes the Kratersee guide only after confirming the individual purchase', async () => {
    view(55, 117, 4);
    root.parentElement.setAttribute('data-kratersee-active', '');
    refresh = undefined;
    const reload = vi.fn();
    mount([{ country: 'jakutien', point: [66, 133], title: 'Jakutien', cost: 20 }]);
    root.dispatchEvent(new CustomEvent('countryrequest', { detail: 'jakutien' }));
    expect(http.post).not.toHaveBeenCalled();
    vi.stubGlobal('window', { location: { reload } });
    try {
        http.post.mockResolvedValueOnce({ status: 201 });
        confirm().click();
        await Promise.resolve();
        expect(reload).toHaveBeenCalledOnce();
        expect(purchaseViewport()).toEqual({ lat: 55, lng: 117, zoom: 4, kratersee: 'jakutien' });
    } finally {
        vi.unstubAllGlobals();
    }
});

it('saves the Magadan atlas only after the actual offer price is confirmed', async () => {
    root.insertAdjacentHTML('afterend', '<button data-open-region="magadan">Magadan</button>');
    view(62.55, 154, 5);
    refresh = undefined;
    const reload = vi.fn();
    mount([{ country: 'magadan', point: [62.55, 154], title: 'Oblast Magadan', cost: 15 }]);
    root.dispatchEvent(new CustomEvent('countryrequest', { detail: 'magadan' }));
    expect(purchaseViewport()).toBeNull();
    vi.stubGlobal('window', { location: { reload } });
    try {
        http.post.mockResolvedValueOnce({ status: 201 });
        confirm().click();
        await Promise.resolve();
        expect(http.post).toHaveBeenCalledExactlyOnceWith('/laender/magadan/freischalten', { cost: 15 }, expect.anything());
        expect(reload).toHaveBeenCalledOnce();
        expect(purchaseViewport()).toEqual({ lat: 62.55, lng: 154, zoom: 5, regionPlan: 'magadan' });
        expect(purchaseViewport()).toBeNull();
    } finally {
        vi.unstubAllGlobals();
    }
});

it('buys the same country from the peninsula and keeps the Alaska viewport', async () => {
    view(63.69, -153.78, 5);
    const reload = vi.fn();
    refresh = undefined;
    http.post.mockResolvedValueOnce({ status: 201 });
    mount([tschukotka]);
    offer().click();
    find('[data-country-dismiss]').click();
    expect(http.post).not.toHaveBeenCalled();
    offer().click();
    vi.stubGlobal('window', { location: { reload } });
    try {
        confirm().click();
        await Promise.resolve();
        expect(http.post).toHaveBeenCalledExactlyOnceWith('/laender/tschukotka/freischalten', { cost: 20 }, expect.anything());
        expect(reload).toHaveBeenCalledOnce();
        expect(purchaseViewport()).toEqual({ lat: 63.69, lng: -153.78, zoom: 5 });
    } finally {
        vi.unstubAllGlobals();
    }
});

it('shows a disabled offer in the western copy without enabling a purchase', () => {
    const notice = 'Erscheint mit dem nächsten Update';
    view(66.66667, -189, 10);
    mount([{ ...tschukotka, notice }]);
    expect(offer().textContent).toContain(notice);
    offer().click();
    expect(confirm().hidden).toBe(true);
    expect(http.post).not.toHaveBeenCalled();
});

it('opens the current Maryland offer from the free island only when the offer is available', () => {
    const setFog = mount([{ country: 'maryland', point: [900, 200], title: 'Maryland', cost: 30 }]);
    const request = detail => root.dispatchEvent(new CustomEvent('countryrequest', { detail }));
    request('suizza');
    expect(dialog.open).toBe(false);
    request('maryland');
    expect(dialog.open).toBe(true);
    expect(find('#country-title').textContent).toBe('Maryland freischalten');
    expect(confirm().textContent).toBe('Für 30 Baxx freischalten');
    dialog.close();
    setFog(false);
    request('maryland');
    expect(dialog.open).toBe(false);
});

it('only mounts for active offers and groups overlapping buttons in the visible area', () => {
    expect(mountCountryOffers(root, map, controller.signal, true)).toBeUndefined();
    expect(groupCountries([suizza, beljeq, sveedi], p => L.point(...p)).map(group => group.offers.length)).toEqual([2, 1]);
    mount([suizza, beljeq, sveedi, { ...beljeq, point: [900, 200] }]);
    expect(document.querySelectorAll('.country-unlock')).toHaveLength(2);
    expect(offer().getAttribute('aria-label')).toContain('Suizza, Beljeq');
    offer().click();
    expect(confirm().hidden).toBe(true);
    find('[data-country-list] button:last-child').click();
    expect(find('#country-title').textContent).toBe('Beljeq freischalten');
    expect(find('#country-balance').textContent).toContain('Danach bleiben 35 Baxx');
    find('[data-country-dismiss]').click();
    expect(dialog.open).toBe(false);
    expect(http.post).not.toHaveBeenCalled();
});

it('hides offers in the world view, while navigating and during feedback, then cleans up', () => {
    const setFog = mount();
    expect(offer().textContent).toContain('20 Baxx');
    offer().focus();
    map.fire('journeychange');
    expect(document.activeElement).toBe(offer());
    setFog(false);
    expect(offer()).toBeNull();
    setFog(true);
    map.fire('zoomstart');
    expect(offer().parentElement.hidden).toBe(true);
    map.fire('moveend');
    expect(offer().parentElement.hidden).toBe(false);
    root.dataset.picking = '';
    map.fire('feedbackchange');
    expect(offer()).toBeNull();
    delete root.dataset.picking;
    map.fire('feedbackchange');
    offer().click();
    controller.abort();
    expect(dialog.open).toBe(false);
    expect(find('.country-offers')).toBeNull();
    expect(map.listens('zoomstart')).toBe(false);
});

it.each([
    [{ availableBaxx: 15 }, 'Dir fehlen noch 5 Baxx'],
    [{ availableBaxx: null, warning: 'Guthaben wird geprüft' }, 'Guthaben wird geprüft'],
])('prevents purchases with insufficient or unavailable credit', (wallet, message) => {
    mount([suizza], wallet);
    offer().click();
    expect(find('#country-balance').textContent).toContain(message);
    expect(confirm().hidden).toBe(true);
    confirm().click();
    expect(http.post).not.toHaveBeenCalled();
});

it('sends one confirmed price and waits for the booking before refreshing', async () => {
    const { promise, resolve } = Promise.withResolvers();
    http.post.mockReturnValue(promise);
    mount([sveedi]);
    expect(offer().getAttribute('aria-label')).toContain(sveedi.title);
    offer().click();
    confirm().click();
    confirm().click();
    expect(http.post).toHaveBeenCalledTimes(1);
    expect(http.post).toHaveBeenCalledWith('/laender/sveedi/freischalten', { cost: 25 }, expect.objectContaining({ signal: controller.signal }));
    expect(dialog.dispatchEvent(new Event('cancel', { cancelable: true }))).toBe(false);
    expect(refresh).not.toHaveBeenCalled();
    resolve({ status: 201 });
    await promise;
    expect(refresh).toHaveBeenCalledWith(map);
});

it('shows the update notice on single and grouped countries without a purchase action', () => {
    const notice = 'Erscheint mit dem nächsten Update';
    const disabled = { ...beljeq, notice };
    mount([disabled, suizza, { ...sveedi, notice }]);
    const [group, single] = document.querySelectorAll('.country-unlock');
    expect(single.textContent).toContain(notice);
    expect(single.getAttribute('aria-label')).toContain(notice);
    single.click();
    expect(find('#country-balance').textContent).toBe(notice);
    expect(confirm().hidden).toBe(true);
    confirm().click();
    find('[data-country-dismiss]').click();
    group.click();
    const [locked, open] = find('[data-country-list]').children;
    expect(locked.textContent).toContain(notice);
    expect(locked.disabled).toBe(true);
    open.click();
    expect(confirm().disabled).toBe(false);
    expect(http.post).not.toHaveBeenCalled();
});

it('buys a cycle from the filter even after every country was purchased', async () => {
    root.dataset.cyclePurchase = '/reiserouten/__cycle__/freischalten';
    const cycle = { title: 'Reiserouten · Meeraka', cost: 10, cycle: 2 };
    root.dataset.cycleOffers = JSON.stringify({ 2: cycle });
    const button = document.createElement('button');
    button.dataset.unlockCycle = '2';
    root.after(button);
    const wallet = { availableBaxx: 15 };
    const cycleOffers = { 2: { ...cycle, cost: 12 } };
    http.post.mockRejectedValueOnce({ response: { status: 422, data: { offers: [], cycleOffers, wallet, message: 'Preis geändert' } } })
        .mockResolvedValueOnce({ status: 201 });
    mount([], wallet);
    button.click();
    expect(find('#country-title').textContent).toBe('Reiserouten · Meeraka freischalten');
    expect(find('#country-balance').textContent).toContain('Abschnitte im Kartennebel bleiben verdeckt.');
    expect(find('#country-balance').textContent).toContain('Danach bleiben 5 Baxx');
    confirm().click();
    await Promise.resolve();
    expect(refresh).not.toHaveBeenCalled();
    expect(find('#country-balance').textContent).toContain('Danach bleiben 3 Baxx');
    confirm().click();
    await Promise.resolve();
    expect(http.post).toHaveBeenLastCalledWith('/reiserouten/2/freischalten', { cost: 12 }, expect.anything());
    expect(refresh).toHaveBeenCalledWith(map, 2);
});

it('requires a new confirmation after an admin price change and uses the updated wallet', async () => {
    const data = { message: 'Preis geändert', offers: [{ ...beljeq, cost: 15 }], wallet: { availableBaxx: 18 } };
    http.post.mockRejectedValueOnce({ response: { status: 422, data } }).mockResolvedValueOnce({ status: 201 });
    mount([beljeq]);
    offer().click();
    confirm().click();
    await Promise.resolve();
    expect(find('[data-country-error]').textContent).toBe('Preis geändert');
    expect(find('#country-balance').textContent).toContain('Danach bleiben 3 Baxx');
    expect(confirm().textContent).toContain('15 Baxx');
    expect(refresh).not.toHaveBeenCalled();
    find('[data-country-dismiss]').click();
    expect(offer().textContent).toContain('15 Baxx');
    offer().click();
    confirm().click();
    await Promise.resolve();
    expect(http.post.mock.calls.map(call => call[1].cost)).toEqual([10, 15]);
    expect(refresh).toHaveBeenCalledTimes(1);
});

it.each([new Error('offline'), { response: { status: 422, data: { offers: [], wallet: { availableBaxx: 0 } } } }])(
    'reloads instead of repeating an uncertain or already completed purchase', async error => {
        http.post.mockRejectedValue(error);
        mount();
        offer().click();
        confirm().click();
        await Promise.resolve();
        expect(refresh).toHaveBeenCalledTimes(1);
        expect(http.post).toHaveBeenCalledTimes(1);
    },
);

it('does not refresh another page when navigating away during a purchase', async () => {
    http.post.mockResolvedValue({ status: 201 });
    mount();
    offer().click();
    confirm().click();
    controller.abort();
    await Promise.resolve();
    expect(refresh).not.toHaveBeenCalled();
});

it('restores a valid purchase viewport once', () => {
    const position = { lat: 51.1, lng: 8.5, zoom: 6 };
    const key = 'omxfc.maddraxiversum.afterPurchase';
    sessionStorage.setItem(key, JSON.stringify(position));
    expect(purchaseViewport()).toEqual(position);
    expect(purchaseViewport()).toBeNull();
    const beringSea = { lat: 61.93, lng: 184.527, zoom: 7, cycle: 3 };
    sessionStorage.setItem(key, JSON.stringify(beringSea));
    expect(purchaseViewport()).toEqual(beringSea);
    for (const invalid of [{ ...position, lat: -900 }, { ...position, lng: 211 }, { ...position, zoom: 13 }, {}]) {
        sessionStorage.setItem(key, JSON.stringify(invalid));
        expect(purchaseViewport()).toBeNull();
    }
});

it.each([
    [undefined, [141, 0], 1],
    [undefined, [142, 0], 2],
    [undefined, [0, 70], 1],
    [undefined, [0, 71], 2],
    ['Erscheint mit dem nächsten Update', [0, 84], 1],
    ['Erscheint mit dem nächsten Update', [0, 85], 2],
])('groups offers whose signs would overlap (notice: %s, distance: %j)', (notice, [x, y], groups) => {
    const offers = [{ ...suizza, point: [200, 150] }, { ...beljeq, point: [200 + x, 150 + y], notice }];
    expect(groupCountries(offers, p => L.point(...p))).toHaveLength(groups);
});

it('keeps signs completely inside the map', () => {
    map.getSize = () => L.point(640, 160);
    mount([{ ...suizza, point: [0, 0] }, { ...beljeq, point: [639, 159] }]);
    expect([...document.querySelectorAll('.country-unlock')].map(({ style }) => [style.left, style.top]))
        .toEqual([['69px', '34px'], ['571px', '126px']]);
});

it('repositions edge groups and frees space for the controls after closing the dialog', () => {
    mount([{ ...suizza, point: [0, 0] }, { ...beljeq, point: [150, 40] }]);
    expect(offer().textContent).toContain('2 Länder');
    expect(offer().style.left).toBe('69px');
    offer().click();
    const controls = document.createElement('div');
    controls.className = 'leaflet-control';
    controls.getBoundingClientRect = () => ({ top: 0, bottom: 60, left: 0, right: 120, width: 120, height: 60 });
    root.append(controls);
    map.fire('journeychange');
    expect(offer()).not.toBeNull();
    find('[data-country-dismiss]').click();
    expect(offer()).toBeNull();
    controls.remove();
    map.fire('resize');
    expect(offer()).not.toBeNull();
});

it('reloads and stores the viewport when the server responds without a confirmed purchase', async () => {
    const reload = vi.fn();
    const center = { lat: 46.8, lng: 8.2 };
    map.getCenter = () => center;
    map.getZoom = () => 8;
    refresh = undefined;
    http.post.mockResolvedValue({ status: 200 });
    mount();
    offer().click();
    vi.stubGlobal('window', { location: { reload } });
    try {
        confirm().click();
        await Promise.resolve();
        expect(reload).toHaveBeenCalledOnce();
        expect(purchaseViewport()).toEqual({ ...center, zoom: 8 });
    } finally {
        vi.unstubAllGlobals();
    }
});

it('ignores a rejected request after navigation and does not retry', async () => {
    http.post.mockRejectedValue(new Error('aborted'));
    mount();
    offer().click();
    confirm().click();
    controller.abort();
    await Promise.resolve();
    expect(refresh).not.toHaveBeenCalled();
    expect(http.post).toHaveBeenCalledOnce();
});

it('ignores invalid storage and drops unrelated state from a saved location', () => {
    const key = 'omxfc.maddraxiversum.afterPurchase';
    sessionStorage.setItem(key, '{');
    expect(purchaseViewport()).toBeNull();
    expect(sessionStorage.getItem(key)).toBeNull();
    sessionStorage.setItem(key, JSON.stringify({ lat: 50, lng: 2, zoom: 5, fog: false }));
    expect(purchaseViewport()).toEqual({ lat: 50, lng: 2, zoom: 5 });
});

it('moves focus to cancel when a changed price exceeds the balance', async () => {
    const data = { message: 'Preis geändert', offers: [{ ...beljeq, cost: 25 }], wallet: { availableBaxx: 10 } };
    http.post.mockRejectedValue({ response: { status: 422, data } });
    mount([beljeq]);
    offer().dispatchEvent(new KeyboardEvent('keydown', { bubbles: true, key: 'Enter' }));
    offer().click();
    confirm().click();
    confirm().dispatchEvent(new Event('click'));
    await Promise.resolve();
    expect(confirm().hidden).toBe(true);
    expect(document.activeElement).toBe(find('[data-country-dismiss]'));
    expect(find('#country-balance').textContent).toContain('Dir fehlen noch 15 Baxx');
    expect(dialog.dispatchEvent(new Event('cancel', { cancelable: true }))).toBe(true);
    expect(http.post).toHaveBeenCalledOnce();
});

it('buys the search from its button in either view and reopens it after the reload', async () => {
    root.dataset.searchPurchase = '/ortssuche/freischalten';
    root.dataset.searchOffer = JSON.stringify({ search: true, title: 'Ortssuche', cost: 50, notice: null });
    http.post.mockRejectedValueOnce({ response: { status: 422, data: {
        offers: [], cycleOffers: {}, searchOffer: { search: true, title: 'Ortssuche', cost: 60, notice: null },
        wallet: { availableBaxx: 70 }, message: 'Preis geändert',
    } } }).mockResolvedValueOnce({ status: 201 });
    const changed = vi.fn();
    root.addEventListener('searchofferchange', changed);
    mount([], { availableBaxx: 70 })(false); // auch ohne Kartennebel
    root.dispatchEvent(new Event('searchrequest'));
    expect(find('#country-title').textContent).toBe('Ortssuche freischalten');
    expect(find('#country-balance').textContent).toContain('auch unter ihrem heutigen Namen.');
    confirm().click();
    await Promise.resolve();
    expect(confirm().textContent).toBe('Für 60 Baxx freischalten');
    expect(JSON.parse(root.dataset.searchOffer).cost).toBe(60);
    expect(changed).toHaveBeenCalledOnce();
    confirm().click();
    await Promise.resolve();
    expect(http.post).toHaveBeenLastCalledWith('/ortssuche/freischalten', { cost: 60 }, expect.anything());
    expect(refresh).toHaveBeenCalledWith(map, undefined, true);
});

it('explains a missing balance and a stopped sale of the search without a purchase button', () => {
    const offer = { search: true, title: 'Ortssuche', cost: 50, notice: null };
    root.dataset.searchOffer = JSON.stringify(offer);
    mount([], { availableBaxx: 45 });
    const request = () => root.dispatchEvent(new Event('searchrequest'));
    request();
    expect(find('#country-balance').textContent).toContain('Dir fehlen noch 5 Baxx.');
    expect(confirm().hidden).toBe(true);
    dialog.close();
    root.dataset.searchOffer = JSON.stringify({ ...offer, notice: 'Erscheint mit dem nächsten Update' });
    request();
    expect(find('#country-title').textContent).toBe('Ortssuche');
    expect(find('#country-balance').textContent).toBe('Erscheint mit dem nächsten Update');
    expect(confirm().hidden).toBe(true);
});

it('reloads without a second booking when the search was bought in another window', async () => {
    root.dataset.searchPurchase = '/ortssuche/freischalten';
    root.dataset.searchOffer = JSON.stringify({ search: true, title: 'Ortssuche', cost: 50, notice: null });
    http.post.mockRejectedValueOnce({ response: { status: 422, data: {
        offers: [], cycleOffers: {}, searchOffer: null, wallet: { availableBaxx: 20 }, message: 'Bereits freigeschaltet',
    } } });
    mount([], { availableBaxx: 70 });
    root.dispatchEvent(new Event('searchrequest'));
    confirm().click();
    await Promise.resolve();
    expect(http.post).toHaveBeenCalledOnce();
    expect(refresh).toHaveBeenCalledOnce();
    expect(confirm().hidden).toBe(true);
});

it('remembers to reopen the search only for exactly that value', () => {
    const key = 'omxfc.maddraxiversum.afterPurchase';
    const position = { lat: 50, lng: 2, zoom: 5 };
    sessionStorage.setItem(key, JSON.stringify({ ...position, search: true }));
    expect(purchaseViewport()).toEqual({ ...position, search: true });
    sessionStorage.setItem(key, JSON.stringify({ ...position, search: 'ja' }));
    expect(purchaseViewport()).toEqual(position);
});
