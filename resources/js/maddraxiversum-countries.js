import L from 'leaflet';
import http from './http/client';
import { fogBounds, mapLongitude } from './maddraxiversum-coordinates';
import { positionZoom } from './maddraxiversum-millan-bounds';
import '../css/maddraxiversum-countries.css';

const viewportKey = 'omxfc.maddraxiversum.afterPurchase';

export function purchaseViewport() {
    try {
        const saved = sessionStorage.getItem(viewportKey);
        if (!saved) return null;
        sessionStorage.removeItem(viewportKey);
        const { lat, lng, zoom, cycle, search } = JSON.parse(saved);
        if (Number.isFinite(lat) && Number.isFinite(lng) && L.latLngBounds(fogBounds).contains([lat, lng])
            && Number.isInteger(zoom) && zoom >= 0 && positionZoom({ lat, lng }, zoom) === zoom) {
            return {
                lat, lng, zoom,
                ...(Number.isInteger(cycle) && { cycle }),
                ...(search === true && { search }),
            };
        }
    } catch { /* Die Karte funktioniert auch ohne Sitzungsspeicher. */ }
    return null;
}

function refreshMap(map, cycle, search) {
    const { lat, lng } = map.getCenter();
    try {
        sessionStorage.setItem(viewportKey, JSON.stringify({ lat, lng, zoom: map.getZoom(), cycle, search }));
    } catch { /* Im privaten Modus ggf. mit dem Standardausschnitt starten. */ }
    // Auch eingebettete Ortsblätter und bereits geladene Kataloge erneuern.
    window.location.reload();
}

// Bei kleinen Maßstäben nur eine Schaltfläche für benachbarte Länder zeichnen.
export function groupCountries(offers, project) {
    const groups = [];
    for (const offer of offers) {
        const { x, y } = project(offer.point);
        const match = groups.find(group => Math.abs(x - group.x) < 142
            && Math.abs(y - group.y) < (offer.notice || group.offers[0].notice ? 85 : 71));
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
        title.textContent = offer.notice ? offer.title : offer.title + ' freischalten';
        list.hidden = true;
        dismiss.textContent = offer.notice ? 'Schließen' : 'Abbrechen';
        const available = wallet.availableBaxx;
        const affordable = !offer.notice && Number.isInteger(available) && available >= offer.cost;
        balance.textContent = offer.notice || offer.cost + ' Baxx · ' + (wallet.warning || (affordable
            ? 'Guthaben vor dem Kauf: ' + available + ' Baxx. Danach bleiben ' + (available - offer.cost) + ' Baxx.'
            : 'Dir fehlen noch ' + (offer.cost - available) + ' Baxx.'));
        if (offer.country === 'tjumen' && !offer.notice) {
            balance.append(' Der Kauf umfasst auch Jugra und Jamal-Nenzen sowie den Stadtplan von Nydda.');
        }
        if (offer.country === 'komi' && !offer.notice) {
            balance.append(' Der Kauf umfasst die Republik Komi mit sechs Zoomfolgen bis Z12. Nachbargebiete bleiben separat erhältlich.');
        }
        if (offer.country === 'perm' && !offer.notice) {
            balance.append(' Du schaltest die gesamte Region Perm mit beiden Bunkern und allen Schauplätzen bis Z12 frei. Komi bleibt separat erhältlich.');
        }
        if (offer.country === 'poolen' && !offer.notice) {
            balance.append(' Du schaltest ganz Poolen mit allen 31 Schauplätzen bis Zoomstufe 12 frei.');
        }
        if (offer.country === 'swerdlowsk' && !offer.notice) {
            balance.append(' Du schaltest die vier Schauplätze der Oblast bis Zoomstufe 12 frei. Perm und Tjumen bleiben separat erhältlich.');
        }
        if (offer.cycle && !offer.notice) {
            balance.append(' Der Kauf gilt für Matt und Aruula. Abschnitte im Kartennebel bleiben verdeckt.');
        }
        if (offer.search && !offer.notice) {
            balance.append(' Die Suche findet Orte und Landschaften auf der Karte, auch unter ihrem heutigen Namen.');
        }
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
            dismiss.textContent = 'Abbrechen';
            title.textContent = 'Land auswählen';
            balance.textContent = '';
            list.hidden = false;
            confirm.hidden = true;
            list.replaceChildren(...group.map(offer => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-outline justify-between';
                button.textContent = offer.title + ' · ' + (offer.notice || offer.cost + ' Baxx');
                button.disabled = Boolean(offer.notice);
                if (offer.notice) button.classList.add('country-upcoming');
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
        if (!fog || root.hasAttribute('data-picking') || root.parentElement.hasAttribute('data-millan-active')) {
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
        const bounds = map.getBounds();
        const center = map.getCenter().lng;
        // Wie die Ortsmarker in die sichtbare Weltkopie projizieren. Pro Land
        // nur einen Punkt gruppieren, auch wenn beide Seiten im Bild sind.
        const inView = offers.flatMap(offer => {
            const point = [offer.point, offer.fallbackPoint].filter(Boolean)
                .map(([lat, lon]) => [lat, mapLongitude(lon, center, fog)])
                .find(position => bounds.contains(position));
            return point ? [{ ...offer, point }] : [];
        });
        const margin = inView.some(offer => offer.notice) ? 41 : 34;
        const groups = groupCountries(inView, point => {
            const { x, y } = map.latLngToContainerPoint(point);
            return { x: Math.max(69, Math.min(width - 69, x)), y: Math.max(margin, Math.min(height - margin, y)) };
        });
        for (const group of groups) {
            const { x, y } = group;
            if (obstacles.some(rect => x + origin.left + 66 > rect.left && x + origin.left - 66 < rect.right
                && y + origin.top + margin > rect.top && y + origin.top - margin < rect.bottom)) continue;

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
            name.textContent = multiple ? group.offers.length + ' Länder'
                : offer.country === 'sveedi' ? 'Sveedi' : offer.title;
            const price = document.createElement('strong');
            price.textContent = multiple ? 'Auswählen' : offer.notice || offer.cost + ' Baxx';
            if (!multiple && offer.notice) price.className = 'country-notice';
            button.setAttribute('aria-label', multiple ? 'Länder auswählen: ' + group.offers.map(o => o.title).join(', ')
                : offer.title + (offer.notice ? ' · ' + offer.notice : ' für ' + offer.cost + ' Baxx freischalten'));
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
        if (pending || !dialog.open || !selected || selected.notice || confirm.disabled) return;
        pending = true;
        confirm.disabled = dismiss.disabled = true;
        error.textContent = '';
        try {
            const url = selected.search ? root.dataset.searchPurchase : selected.cycle
                ? root.dataset.cyclePurchase.replace('__cycle__', selected.cycle)
                : root.dataset.countryPurchase.replace('__country__', selected.country);
            const { status } = await http.post(url, { cost: selected.cost }, { signal, headers: { Accept: 'application/json' } });
            if (signal.aborted) return;
            if (status !== 201) throw new Error('Buchung nicht bestätigt.');
            if (selected.search) refresh(map, undefined, true);
            else if (selected.cycle) refresh(map, selected.cycle);
            else refresh(map);
        } catch (failure) {
            if (signal.aborted) return;
            const data = failure.response?.data;
            if (failure.response?.status === 422 && Array.isArray(data?.offers) && data.wallet) {
                wallet = data.wallet;
                offers = data.offers;
                root.dataset.countryOffers = JSON.stringify(offers);
                root.dispatchEvent(new Event('countryofferschange'));
                redrawPending = true;
                if (data.cycleOffers) {
                    root.dataset.cycleOffers = JSON.stringify(data.cycleOffers);
                    root.dispatchEvent(new Event('cycleofferschange'));
                }
                if (selected.search && data.searchOffer) {
                    root.dataset.searchOffer = JSON.stringify(data.searchOffer);
                    root.dispatchEvent(new Event('searchofferchange'));
                }
                const current = selected.search ? data.searchOffer : selected.cycle ? data.cycleOffers?.[selected.cycle]
                    : offers.find(offer => offer.country === selected.country);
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

    root.addEventListener('countryrequest', event => {
        if (dialog.open || pending || !fog) return;
        const offer = offers.find(item => item.country === event.detail);
        if (offer) open([offer]);
    }, { signal });
    // Die Suche gilt für beide Ansichten und ist deshalb auch ohne Kartennebel käuflich.
    root.addEventListener('searchrequest', () => {
        if (!dialog.open && !pending) open([JSON.parse(root.dataset.searchOffer)]);
    }, { signal });
    root.parentElement.addEventListener('click', event => {
        const button = event.target.closest('[data-unlock-cycle]');
        if (!button || dialog.open || pending) return;
        const offer = JSON.parse(root.dataset.cycleOffers)[button.dataset.unlockCycle];
        if (offer && !offer.notice) open([offer]);
    }, { signal });
    confirm.addEventListener('click', buy, { signal });
    dismiss.addEventListener('click', () => dialog.close(), { signal });
    dialog.addEventListener('cancel', event => { if (pending) event.preventDefault(); }, { signal });
    dialog.addEventListener('close', () => { if (redrawPending) draw(); }, { signal });
    const hide = () => { layer.hidden = true; };
    const show = () => { layer.hidden = false; draw(); };
    map.on('movestart zoomstart', hide);
    map.on('moveend zoomend resize', show);
    map.on('feedbackchange journeychange placepanelchange searchchange', draw);
    signal.addEventListener('abort', () => {
        map.off('movestart zoomstart', hide);
        map.off('moveend zoomend resize', show);
        map.off('feedbackchange journeychange placepanelchange searchchange', draw);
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
