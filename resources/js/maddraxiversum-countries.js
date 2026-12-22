import L from 'leaflet';
import http from './http/client';
import '../css/maddraxiversum-countries.css';

const viewportKey = 'omxfc.maddraxiversum.afterPurchase';

export function purchaseViewport() {
    try {
        const saved = sessionStorage.getItem(viewportKey);
        if (!saved) return null;
        sessionStorage.removeItem(viewportKey);
        const { lat, lng, zoom } = JSON.parse(saved);
        if (Number.isFinite(lat) && Math.abs(lat) <= 90 && Number.isFinite(lng) && Math.abs(lng) <= 180
            && Number.isInteger(zoom) && zoom >= 0 && zoom <= 12) return { lat, lng, zoom };
    } catch { /* Die Karte funktioniert auch ohne Sitzungsspeicher. */ }
    return null;
}

function refreshMap(map) {
    const { lat, lng } = map.getCenter();
    try {
        sessionStorage.setItem(viewportKey, JSON.stringify({ lat, lng, zoom: map.getZoom() }));
    } catch { /* Im privaten Modus ggf. mit dem Standardausschnitt starten. */ }
    // Auch eingebettete Ortsblätter und bereits geladene Kataloge erneuern.
    window.location.reload();
}

// Bei kleinen Maßstäben nur eine Schaltfläche für benachbarte Länder zeichnen.
export function groupCountries(offers, project) {
    const groups = [];
    for (const offer of offers) {
        const { x, y } = project(offer.point);
        const match = groups.find(group => Math.abs(x - group.x) < 126 && Math.abs(y - group.y) < 58);
        if (match) match.offers.push(offer);
        else groups.push({ x, y, offers: [offer] });
    }
    return groups;
}

export function mountCountryOffers(root, map, signal, fog, refresh = refreshMap) {
    if (!root.dataset.countryOffers) return;
    let offers = JSON.parse(root.dataset.countryOffers);
    let wallet = JSON.parse(root.dataset.countryWallet);
    const dialog = root.parentElement.querySelector('[data-country-dialog]');
    const title = dialog.querySelector('#country-title');
    const balance = dialog.querySelector('#country-balance');
    const error = dialog.querySelector('[data-country-error]');
    const list = dialog.querySelector('[data-country-list]');
    const confirm = dialog.querySelector('[data-country-confirm]');
    const dismiss = dialog.querySelector('[data-country-dismiss]');
    const layer = document.createElement('div');
    layer.className = 'country-offers';
    root.append(layer);
    L.DomEvent.disableClickPropagation(layer);
    layer.addEventListener('keydown', event => event.stopPropagation(), { signal });
    const buttons = new Map();
    let selected;
    let pending = false;
    let redrawPending = false;

    function choose(offer) {
        selected = offer;
        title.textContent = offer.title + ' freischalten';
        list.hidden = true;
        const available = wallet.availableBaxx;
        const affordable = Number.isInteger(available) && available >= offer.cost;
        balance.textContent = offer.cost + ' Baxx · ' + (wallet.warning || (affordable
            ? 'Guthaben vor dem Kauf: ' + available + ' Baxx. Danach bleiben ' + (available - offer.cost) + ' Baxx.'
            : 'Dir fehlen noch ' + (offer.cost - available) + ' Baxx.'));
        confirm.hidden = !affordable;
        confirm.disabled = !affordable;
        confirm.textContent = 'Für ' + offer.cost + ' Baxx freischalten';
        if (dialog.open) (affordable ? confirm : dismiss).focus();
    }

    function open(group) {
        error.textContent = '';
        if (group.length === 1) {
            choose(group[0]);
        } else {
            selected = null;
            title.textContent = 'Land auswählen';
            balance.textContent = '';
            list.hidden = false;
            confirm.hidden = true;
            list.replaceChildren(...group.map(offer => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-outline justify-between';
                button.textContent = offer.title + ' · ' + offer.cost + ' Baxx';
                button.onclick = () => choose(offer);
                return button;
            }));
        }
        dialog.showModal();
    }

    function draw() {
        if (dialog.open) {
            redrawPending = true;
            return;
        }
        redrawPending = false;
        if (!fog || root.hasAttribute('data-picking')) {
            layer.replaceChildren();
            buttons.clear();
            return;
        }

        // Asynchrone Kataloge und das Ein-/Ausklappen der Steuerung lösen weitere
        // Kartenereignisse aus. Unveränderte Buttons behalten ihren Tastaturfokus.
        const stale = new Set(buttons.keys());

        const { x: width, y: height } = map.getSize();
        const origin = root.getBoundingClientRect();
        const obstacles = [...root.parentElement.querySelectorAll('.journey-panel:not([hidden]), .leaflet-control, .map-feedback-trigger')]
            .map(el => el.getBoundingClientRect()).filter(box => box.width && box.height);
        const inView = offers.filter(offer => map.getBounds().contains(offer.point));
        const groups = groupCountries(inView, point => {
            const { x, y } = map.latLngToContainerPoint(point);
            return { x: Math.max(61, Math.min(width - 61, x)), y: Math.max(27, Math.min(height - 27, y)) };
        });
        for (const group of groups) {
            const { x, y } = group;
            if (obstacles.some(rect => x + origin.left + 58 > rect.left && x + origin.left - 58 < rect.right
                && y + origin.top + 25 > rect.top && y + origin.top - 25 < rect.bottom)) continue;

            const offer = group.offers[0];
            const multiple = group.offers.length > 1;
            const key = group.offers.map(item => item.country).join(',');
            const button = buttons.get(key) ?? document.createElement('button');
            stale.delete(key);
            button.type = 'button';
            button.className = 'country-unlock';
            button.style.left = x + 'px';
            button.style.top = y + 'px';
            button.setAttribute('aria-haspopup', 'dialog');
            const name = document.createElement('span');
            if (!multiple && offer.country === 'district-of-columbia') name.className = 'country-long-name';
            name.textContent = multiple ? group.offers.length + ' Länder'
                : offer.country === 'sveedi' ? 'Sveedi' : offer.title;
            const price = document.createElement('strong');
            price.textContent = multiple ? 'Auswählen' : offer.cost + ' Baxx';
            button.setAttribute('aria-label', multiple ? 'Länder auswählen: ' + group.offers.map(o => o.title).join(', ')
                : offer.title + ' für ' + offer.cost + ' Baxx freischalten');
            button.replaceChildren(name, price);
            button.onclick = () => open(group.offers);
            if (!buttons.has(key)) {
                buttons.set(key, button);
                layer.append(button);
            }
        }
        for (const key of stale) {
            buttons.get(key).remove();
            buttons.delete(key);
        }
    }

    async function buy() {
        if (pending || !dialog.open || !selected || confirm.disabled) return;
        pending = true;
        confirm.disabled = dismiss.disabled = true;
        error.textContent = '';
        try {
            const url = root.dataset.countryPurchase.replace('__country__', selected.country);
            const { status } = await http.post(url, { cost: selected.cost }, { signal, headers: { Accept: 'application/json' } });
            if (signal.aborted) return;
            if (status !== 201) throw new Error('Buchung nicht bestätigt.');
            refresh(map);
        } catch (failure) {
            if (signal.aborted) return;
            const data = failure.response?.data;
            if (failure.response?.status === 422 && Array.isArray(data?.offers) && data.wallet) {
                wallet = data.wallet;
                offers = data.offers;
                redrawPending = true;
                const current = offers.find(offer => offer.country === selected.country);
                dismiss.disabled = false;
                if (current) choose(current);
                else confirm.hidden = true;
                error.textContent = data.message;
                if (!current) refresh(map);
            } else {
                // Keine zweite Abbuchung versuchen, wenn die Antwort verloren ging.
                error.textContent = 'Kaufstatus unklar. Die Karte wird neu geladen.';
                refresh(map);
            }
        } finally {
            pending = false;
            dismiss.disabled = false;
        }
    }

    confirm.addEventListener('click', buy, { signal });
    dismiss.addEventListener('click', () => dialog.close(), { signal });
    dialog.addEventListener('cancel', event => { if (pending) event.preventDefault(); }, { signal });
    dialog.addEventListener('close', () => { if (redrawPending) draw(); }, { signal });
    const hide = () => { layer.hidden = true; };
    const show = () => { layer.hidden = false; draw(); };
    map.on('movestart zoomstart', hide);
    map.on('moveend zoomend resize', show);
    map.on('feedbackchange journeychange placepanelchange', draw);
    signal.addEventListener('abort', () => {
        map.off('movestart zoomstart', hide);
        map.off('moveend zoomend resize', show);
        map.off('feedbackchange journeychange placepanelchange', draw);
        L.DomEvent.off(layer);
        layer.remove();
        if (dialog.open) dialog.close();
    }, { once: true });
    draw();
    return active => {
        fog = active;
        draw();
    };
}
