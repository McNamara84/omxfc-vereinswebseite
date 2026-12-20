import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import http from '../../resources/js/http/client';
import { mountMapFeedback } from '../../resources/js/maddraxiversum-feedback';

vi.mock('../../resources/js/http/client', () => ({ default: { post: vi.fn() } }));

const find = selector => document.querySelector(selector);
const key = (target, key) => target.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true }));
const select = (lat, lng) => map.fire('click', { latlng: L.latLng(lat, lng) });
const pin = () => find('.map-feedback-pin');
const draft = 'Bitte den Namen des Sees verschieben.';
let controller, map, root, trigger, form, message, send, success;

function mount(query = '') {
    history.replaceState(null, '', '/maddraxiversum' + query);
    mountMapFeedback(root, map, controller.signal);
}

function type(text) {
    message.value = text;
    message.dispatchEvent(new Event('input'));
}

beforeEach(() => {
    vi.useFakeTimers();
    controller = new AbortController();
    document.body.innerHTML = `
        <div id="map" tabindex="0"></div>
        <div data-map-feedback>
            <button class="map-feedback-trigger" hidden></button>
            <div data-pick-position hidden><button></button></div>
            <form action="/maddraxiversum/feedback" hidden>
                <output data-coordinates></output><button type="button" data-change-position></button>
                <textarea required minlength="10"></textarea><p role="alert" hidden></p>
                <button type="button" data-cancel-feedback></button><button type="submit" disabled></button>
            </form>
            <div data-feedback-success hidden><button></button></div>
        </div>
        <template data-feedback-pin><svg></svg></template>
        <div class="map-data-credit" hidden><a href="/copyright">OpenStreetMap</a></div>
        <dialog class="map-sources"></dialog>`;
    root = find('#map');
    trigger = find('.map-feedback-trigger');
    form = find('form');
    message = find('textarea');
    send = find('[type=submit]');
    success = find('[data-feedback-success]');
    Object.defineProperties(root, { clientWidth: { value: 1200 }, clientHeight: { value: 800 } });
    root.getBoundingClientRect = () => new DOMRect(0, 0, 1200, 800);
    form.getBoundingClientRect = () => new DOMRect(820, 380, 360, 400);
    map = L.map(root, { maxZoom: 12, zoomAnimation: false, zoomControl: false, attributionControl: false })
        .setView([45.5, 10.5], 8);
});

afterEach(() => {
    controller.abort();
    map.remove();
    history.replaceState(null, '', '/');
    vi.useRealTimers();
    vi.resetAllMocks();
});

it('sends the last selected point and zoom once, keeps the draft when moving the pin and clears it on success', async () => {
    const request = Promise.withResolvers();
    http.post.mockReturnValue(request.promise);
    mount();
    select(45, 10);
    expect(pin()).toBeNull();
    trigger.click();
    expect(root.hasAttribute('data-picking')).toBe(true);
    expect(document.activeElement).toBe(root);
    select(45.5, 10.5);
    expect(find('[data-coordinates]').textContent).toBe('45,5000° N · 10,5000° O');
    expect(document.activeElement).toBe(message);
    type('   zu kurz   ');
    expect(send.disabled).toBe(true);
    type('  ' + draft + '  ');
    find('[data-change-position]').click();
    expect(pin()).toBeNull();
    map.setZoom(9);
    select(45.25, 370.75);
    expect(find('[data-coordinates]').textContent).toBe('45,2500° N · 10,7500° O');
    expect(message.value.trim()).toBe(draft);
    expect(pin()).not.toBeNull();
    send.click();
    expect(message.disabled).toBe(true);
    form.dispatchEvent(new Event('submit', { cancelable: true }));
    key(message, 'Escape');
    expect(form.hidden).toBe(false);
    expect(http.post).toHaveBeenCalledOnce();
    expect(http.post).toHaveBeenCalledWith(form.action, { lat: 45.25, lng: 10.75, zoom: 9, message: draft },
        expect.objectContaining({ signal: controller.signal }));
    request.resolve({ data: { sent: true } });
    await vi.advanceTimersByTimeAsync(0);
    expect(success.hidden).toBe(false);
    expect(message.value).toBe('');
    expect(pin()).toBeNull();
    expect(document.activeElement).toBe(trigger);
    await vi.advanceTimersByTimeAsync(5000);
    expect(success.hidden).toBe(true);
});

it('uses the map center with Enter and restores the previous pin when a move is cancelled', () => {
    mount();
    trigger.click();
    key(root, 'Escape');
    expect(document.activeElement).toBe(trigger);
    map.setView([-22.75, -43.25], 7);
    trigger.click();
    key(root, 'Enter');
    type(draft);
    find('[data-change-position]').click();
    find('[data-pick-position] button').click();
    expect(find('[data-coordinates]').textContent).toBe('22,7500° S · 43,2500° W');
    expect(message.value).toBe(draft);
    expect(pin()).not.toBeNull();
    key(message, 'Escape');
    expect(pin()).toBeNull();
    expect(message.value).toBe('');
    expect(http.post).not.toHaveBeenCalled();
});

it.each([
    [422, { errors: { message: ['Bitte beschreibe deinen Vorschlag.'] } }, 'Bitte beschreibe deinen Vorschlag.'],
    [429, { message: 'Bitte warte einen Moment.' }, 'Bitte warte einen Moment.'],
    [503, { message: 'Der Versand ist derzeit nicht möglich.' }, 'Der Versand ist derzeit nicht möglich.'],
    [500, {}, 'Dein Vorschlag konnte nicht gesendet werden. Bitte versuche es erneut.'],
])('keeps the pin and text for a retry after HTTP %i', async (status, data, expected) => {
    http.post.mockRejectedValueOnce({ response: { status, data } }).mockResolvedValueOnce({ data: { sent: true } });
    mount();
    trigger.click();
    select(45, 10);
    type(draft);
    send.click();
    await vi.advanceTimersByTimeAsync(0);
    const error = find('[role=alert]');
    expect(error.hidden).toBe(false);
    expect(error.textContent).toBe(expected);
    expect(message.value).toBe(draft);
    expect(pin()).not.toBeNull();
    expect(send.disabled).toBe(false);
    send.click();
    await vi.advanceTimersByTimeAsync(0);
    expect(error.hidden).toBe(true);
    expect(success.hidden).toBe(false);
    const close = success.querySelector('button');
    close.focus();
    close.click();
    expect(document.activeElement).toBe(trigger);
    expect(success.hidden).toBe(true);
});

it('ignores a late response and detaches the map controls after navigation', async () => {
    const request = Promise.withResolvers();
    http.post.mockReturnValue(request.promise);
    mount();
    trigger.click();
    select(45, 10);
    type(draft);
    send.click();
    controller.abort();
    request.resolve({ data: { sent: true } });
    await vi.advanceTimersByTimeAsync(0);
    expect(success.hidden).toBe(true);
    expect(form.hidden).toBe(true);
    trigger.click();
    expect(root.hasAttribute('data-picking')).toBe(false);
    expect(map.listens('click')).toBe(false);
});

it('opens a feedback link at the submitted coordinates and zoom without entering edit mode', () => {
    mount('?lat=47.25&lng=11.125&zoom=10');
    expect(map.getCenter()).toMatchObject({ lat: 47.25, lng: 11.125 });
    expect(map.getZoom()).toBe(10);
    expect(pin()).not.toBeNull();
    expect(trigger.hidden).toBe(false);
    expect(form.hidden).toBe(true);
});

it.each(['lat=40&lng=2', 'lat=91&lng=2&zoom=8', 'lat=40&lng=181&zoom=8', 'lat=40&lng=2&zoom=13'])(
    'ignores an invalid feedback link (%s)', query => {
        mount('?' + query);
        expect(map.getCenter()).toMatchObject({ lat: 45.5, lng: 10.5 });
        expect(map.getZoom()).toBe(8);
        expect(pin()).toBeNull();
    },
);

it('keeps focused credits visible and opens sources even after Leaflet replaces the attribution', async () => {
    const credit = find('.map-data-credit');
    const dialog = find('.map-sources');
    dialog.showModal = vi.fn(() => { dialog.open = true; });
    dialog.close = vi.fn(() => { dialog.open = false; });
    mount();
    const link = credit.querySelector('a');
    link.focus();
    await vi.advanceTimersByTimeAsync(5000);
    expect(credit.hidden).toBe(false);
    link.blur();
    await vi.advanceTimersByTimeAsync(0);
    expect(credit.hidden).toBe(true);
    root.insertAdjacentHTML('beforeend', '<button data-map-sources></button>');
    find('[data-map-sources]').click();
    expect(dialog.open).toBe(true);
    controller.abort();
    expect(dialog.open).toBe(false);
});
