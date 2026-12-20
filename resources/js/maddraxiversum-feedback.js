import L from 'leaflet';
import http from './http/client';
import '../css/maddraxiversum-feedback.css';

function coordinates({ lat, lng }) {
    const degrees = value => Math.abs(value).toFixed(4).replace('.', ',') + '°';
    return `${degrees(lat)} ${lat < 0 ? 'S' : 'N'} · ${degrees(lng)} ${lng < 0 ? 'W' : 'O'}`;
}

export function mountMapFeedback(root, map, signal) {
    const container = root.parentElement;
    const panel = container.querySelector('[data-map-feedback]');
    if (!panel) return;

    const on = (target, type, listener) => target.addEventListener(type, listener, { signal });
    const sources = container.querySelector('.map-sources');
    const credit = container.querySelector('.map-data-credit');
    // Leaflet ersetzt beim Ebenenwechsel die Elemente im Kartennachweis.
    root.addEventListener('click', event => {
        if (event.target.closest('[data-map-sources]')) sources.showModal();
    }, { signal, capture: true });
    credit.hidden = false;
    const creditTimer = setTimeout(() => {
        const hide = () => { if (!credit.matches(':focus-within, :hover')) credit.hidden = true; };
        hide();
        if (!credit.hidden) {
            on(credit, 'mouseleave', hide);
            on(credit, 'focusout', () => queueMicrotask(hide));
        }
    }, 5000);

    const trigger = panel.querySelector('.map-feedback-trigger');
    const hint = panel.querySelector('[data-pick-position]');
    const success = panel.querySelector('[data-feedback-success]');
    const form = panel.querySelector('form');
    const message = form.querySelector('textarea');
    const send = form.querySelector('[type=submit]');
    const error = form.querySelector('[role=alert]');
    const change = form.querySelector('[data-change-position]');
    const icon = L.divIcon({
        className: 'map-feedback-pin',
        html: container.querySelector('[data-feedback-pin]').innerHTML,
        iconSize: [48, 48], iconAnchor: [24, 45],
    });
    let marker;
    let position;
    let successTimer;
    let sending = false;

    function pin(point) {
        marker?.remove();
        marker = L.marker(point, { icon, interactive: false, keyboard: false, pane: 'tooltipPane' }).addTo(map);
    }

    // Der Link in der Feedback-Mail führt zur markierten Stelle.
    const query = new URLSearchParams(location.search);
    if (['lat', 'lng', 'zoom'].every(key => query.get(key))) {
        const lat = Number(query.get('lat'));
        const lng = Number(query.get('lng'));
        const zoom = Number(query.get('zoom'));
        if (Math.abs(lat) <= 90 && Math.abs(lng) <= 180 && Number.isInteger(zoom) && zoom >= 0 && zoom <= map.getMaxZoom()) {
            map.setView([lat, lng], zoom, { animate: false });
            pin([lat, lng]);
        }
    }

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
        position = null;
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
        show('write');
        pin(position);
        form.querySelector('[data-coordinates]').textContent = coordinates(position);
        updateSend();
        // Den gewählten Punkt neben oder oberhalb des Formulars sichtbar halten.
        const bounds = root.getBoundingClientRect();
        const card = form.getBoundingClientRect();
        const narrow = card.left - bounds.left < 100;
        map.panInside(position, {
            paddingTopLeft: [28, 54],
            paddingBottomRight: narrow ? [28, bounds.bottom - card.top + 16] : [bounds.right - card.left + 28, 60],
            animate: false,
        });
        message.focus({ preventScroll: true });
    }

    function select(latlng) {
        const { lat, lng } = latlng.wrap();
        position = { lat, lng, zoom: map.getZoom() };
        write();
    }

    function mapClick(event) {
        if (!hint.hidden) select(event.latlng);
    }
    function cancelPick() {
        if (position) write();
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
        if (sending || !position || send.disabled) return;
        sending = true;
        error.hidden = true;
        for (const control of form.elements) control.disabled = true;
        try {
            const { data } = await http.post(form.action, { ...position, message: message.value.trim() }, {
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
        }
    });
    signal.addEventListener('abort', () => {
        clearTimeout(creditTimer);
        clearTimeout(successTimer);
        map.off('click', mapClick);
        if (sources.open) sources.close();
        show('idle');
        success.hidden = credit.hidden = true;
    }, { once: true });
}
