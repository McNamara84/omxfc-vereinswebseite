import L from 'leaflet';
import http from './http/client';
import { atlasAt, atlasUrl, positionZoom } from './maddraxiversum-millan-bounds';
import '../css/maddraxiversum-feedback.css';

function coordinates({ lat, lng }) {
    const degrees = value => Math.abs(value).toFixed(4).replace('.', ',') + '°';
    return `${degrees(lat)} ${lat < 0 ? 'S' : 'N'} · ${degrees(lng)} ${lng < 0 ? 'W' : 'O'}`;
}

export function feedbackPosition(root, maxZoom) {
    // Der Prüfzugang liefert die geprüfte Position. Ältere Links enthalten nur Koordinaten.
    const query = new URLSearchParams(location.search);
    const data = root.dataset.feedbackPosition
        ? JSON.parse(root.dataset.feedbackPosition)
        : Object.fromEntries(query);
    if (!['lat', 'lng', 'zoom'].every(key => String(data[key] ?? '').trim())) return null;
    const lat = Number(data.lat);
    const lng = Number(data.lng);
    const zoom = Number(data.zoom);
    const fog = !root.dataset.worldTileUrl || ![false, '0', 'false'].includes(data.fog);
    const limit = atlasUrl(root, atlasAt({ lat, lng }), fog) ? positionZoom({ lat, lng }, zoom) : maxZoom;
    if (!(Math.abs(lat) <= 90 && Math.abs(lng) <= 180 && Number.isInteger(zoom) && zoom >= 0 && zoom <= limit)) {
        return null;
    }
    return { lat, lng, zoom, fog };
}

export function mountMapFeedback(root, map, signal, initial) {
    const container = root.parentElement;
    const panel = container.querySelector('[data-map-feedback]');
    const template = container.querySelector('[data-feedback-pin]');
    if (!template) return;

    const on = (target, type, listener) => target.addEventListener(type, listener, { signal });
    const sources = container.querySelector('.map-sources');
    // Leaflet ersetzt beim Ebenenwechsel die Elemente im Kartennachweis.
    root.addEventListener('click', event => {
        if (event.target.closest('[data-map-sources]')) sources.showModal();
    }, { signal, capture: true });
    signal.addEventListener('abort', () => {
        if (sources.open) sources.close();
    }, { once: true });

    const icon = L.divIcon({
        className: 'map-feedback-pin',
        html: template.innerHTML,
        iconSize: [48, 48], iconAnchor: [24, 45],
    });
    let marker;
    function pin(point) {
        marker?.remove();
        marker = L.marker(point, { icon, interactive: false, keyboard: false, pane: 'tooltipPane' }).addTo(map);
    }

    if (initial) pin(initial);
    if (!panel) return;

    const trigger = panel.querySelector('.map-feedback-trigger');
    const hint = panel.querySelector('[data-pick-position]');
    const success = panel.querySelector('[data-feedback-success]');
    const form = panel.querySelector('form');
    const message = form.querySelector('textarea');
    const send = form.querySelector('[type=submit]');
    const error = form.querySelector('[role=alert]');
    const change = form.querySelector('[data-change-position]');
    let selection;
    let successTimer;
    let sending = false;

    function updateSend() {
        send.disabled = sending || Array.from(message.value.trim()).length < message.minLength;
    }

    function show(mode) {
        const picking = mode === 'pick';
        trigger.hidden = mode !== 'idle';
        hint.hidden = !picking;
        form.hidden = mode !== 'write';
        panel.toggleAttribute('data-active', trigger.hidden);
        root.toggleAttribute('data-picking', picking);
        if (picking) root.setAttribute('aria-describedby', 'map-position-help');
        else root.removeAttribute('aria-describedby');
        if (!signal.aborted) map.fire('feedbackchange');
    }

    function finish() {
        marker?.remove();
        marker = null;
        selection = null;
        form.reset();
        error.hidden = true;
        show('idle');
        trigger.focus({ preventScroll: true });
    }

    function pick() {
        map.closePopup();
        success.hidden = true;
        marker?.remove();
        show('pick');
        root.focus({ preventScroll: true });
    }

    function write() {
        const { mapPoint, position } = selection;
        show('write');
        pin(mapPoint);
        form.querySelector('[data-coordinates]').textContent = coordinates(position)
            + (map.getZoom() > 12 ? ' · Z' + position.zoom : '');
        updateSend();
        // Den gewählten Punkt neben oder oberhalb des Formulars sichtbar halten.
        const bounds = root.getBoundingClientRect();
        const card = form.getBoundingClientRect();
        const narrow = card.left - bounds.left < 100;
        map.panInside(mapPoint, {
            paddingTopLeft: [28, 54],
            paddingBottomRight: narrow ? [28, bounds.bottom - card.top + 16] : [bounds.right - card.left + 28, 60],
            animate: false,
        });
        message.focus({ preventScroll: true });
    }

    function select(mapPoint) {
        // Für den Pin die angeklickte Weltkopie behalten, nur Anzeige und Versand normalisieren.
        const { lat, lng } = mapPoint.wrap();
        const fog = container.querySelector('[data-maddraxiversum-fog]')?.checked ?? true;
        const zoom = positionZoom({ lat: +lat.toFixed(6), lng: +lng.toFixed(6) }, map.getZoom());
        if (['parii', 'inseln'].includes(container.dataset.millanActive) && zoom <= 12) return;
        selection = { mapPoint, position: { lat, lng, zoom, fog } };
        write();
    }

    function mapClick(event) {
        if (!hint.hidden) select(event.latlng);
    }
    function cancelPick() {
        if (selection) write();
        else finish();
    }

    show('idle');
    on(trigger, 'click', pick);
    on(change, 'click', pick);
    on(hint.querySelector('button'), 'click', cancelPick);
    function dismissSuccess() {
        if (success.contains(document.activeElement)) trigger.focus({ preventScroll: true });
        success.hidden = true;
        map.fire('feedbackchange');
    }
    on(success.querySelector('button'), 'click', dismissSuccess);
    for (const button of form.querySelectorAll('[data-cancel-feedback]')) on(button, 'click', finish);
    on(message, 'input', updateSend);
    map.on('click', mapClick);
    on(container, 'keydown', event => {
        if (event.target !== root && !panel.contains(event.target)) return;
        if (sources.open || sending || !trigger.hidden) return;
        if (event.key === 'Escape') {
            if (!hint.hidden) cancelPick();
            else finish();
        } else if (event.key === 'Enter' && event.target === root && !hint.hidden) {
            event.preventDefault();
            select(map.getCenter());
        }
    });

    on(form, 'submit', async event => {
        event.preventDefault();
        if (sending || !selection || send.disabled) return;
        sending = true;
        error.hidden = true;
        for (const control of form.elements) control.disabled = true;
        try {
            const { data } = await http.post(form.action, { ...selection.position, message: message.value.trim() }, {
                signal, headers: { Accept: 'application/json' },
            });
            if (signal.aborted) return;
            if (!data?.sent) throw new Error('Keine Versandbestätigung.');
            finish();
            success.hidden = false;
            clearTimeout(successTimer);
            successTimer = setTimeout(dismissSuccess, 5000);
        } catch (exception) {
            if (signal.aborted) return;
            const response = exception.response;
            error.textContent = response?.data?.errors?.message?.[0]
                ?? ([429, 503].includes(response?.status) ? response.data?.message : null)
                ?? 'Dein Vorschlag konnte nicht gesendet werden. Bitte versuche es erneut.';
            error.hidden = false;
        } finally {
            sending = false;
            for (const control of form.elements) control.disabled = false;
            updateSend();
            if (!signal.aborted && !error.hidden) message.focus({ preventScroll: true });
        }
    });
    signal.addEventListener('abort', () => {
        clearTimeout(successTimer);
        map.off('click', mapClick);
        show('idle');
        success.hidden = true;
    }, { once: true });
}
