import L from 'leaflet';
import { mapLongitude } from './maddraxiversum-coordinates';
import { isSearchable, labelEntries, labelTarget, placeEntries, searchEntries } from './maddraxiversum-search-index';
import '../css/maddraxiversum-search.css';

const ringPane = 'map-search';

function searchButton(map, label) {
    const control = L.control({ position: 'topleft' });
    const button = document.createElement('button');
    button.type = 'button';
    button.title = label;
    button.setAttribute('aria-label', label);
    control.onAdd = () => {
        const container = document.createElement('div');
        container.className = 'leaflet-bar map-search-toggle';
        container.append(button);
        L.DomEvent.disableClickPropagation(container);
        return container;
    };
    control.addTo(map);
    return { control, button };
}

// Vor dem Kauf führt dieselbe Lupe mit einem Schloss zum Kaufdialog.
function mountSearchOffer(root, map, signal) {
    const label = () => {
        const { title, notice } = JSON.parse(root.dataset.searchOffer);
        return notice ? `${title} · ${notice}` : `${title} freischalten`;
    };
    const { control, button } = searchButton(map, label());
    button.className = 'map-search-locked';
    button.setAttribute('aria-haspopup', 'dialog');
    button.addEventListener('click', () => root.dispatchEvent(new Event('searchrequest')), { signal });
    root.addEventListener('searchofferchange', () => {
        button.title = label();
        button.setAttribute('aria-label', label());
    }, { signal });
    signal.addEventListener('abort', () => control.remove(), { once: true });
}

export function mountMapSearch(root, map, { places, labels, signal, fog, open: openNow = false }) {
    const form = root.parentElement.querySelector('#map-search');
    if (!form) {
        if (root.dataset.searchOffer) mountSearchOffer(root, map, signal);
        return;
    }
    const input = form.querySelector('[role="combobox"]');
    const list = form.querySelector('[role="listbox"]');
    const status = form.querySelector('[role="status"]');
    const note = root.parentElement.querySelector('[data-map-search-note]');
    const { control, button } = searchButton(map, 'Orte suchen');
    button.setAttribute('aria-controls', form.id);
    button.setAttribute('aria-expanded', 'false');
    map.createPane(ringPane);

    let entries;
    let landscapes; // undefined: lädt noch, null: nicht geladen
    let request = 0;
    let results = [];
    let total = 0;
    let active = -1;
    let ring;

    function message() {
        if (!isSearchable(input.value)) return 'Mindestens zwei Buchstaben eingeben.';
        const missing = landscapes === null ? ' Landschaften konnten nicht geladen werden.' : '';
        if (total > results.length) return `${results.length} von ${total} Treffern. Gib mehr Buchstaben ein.${missing}`;
        if (total) return `${total} Treffer${missing && '.' + missing}`;
        if (landscapes === undefined) return 'Kartennamen werden geladen …';
        return 'Nichts gefunden.' + (fog ? ' Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung.' : '') + missing;
    }

    function activate(index) {
        active = index;
        [...list.children].forEach((option, i) => option.setAttribute('aria-selected', String(i === active)));
        const option = list.children[active];
        if (option) input.setAttribute('aria-activedescendant', option.id);
        else input.removeAttribute('aria-activedescendant');
        option?.scrollIntoView?.({ block: 'nearest' });
    }

    function render() {
        const chosen = results[active]?.entry;
        ({ total, results } = searchEntries([...entries, ...(landscapes ?? [])], input.value));
        list.replaceChildren(...results.map(({ entry, via }, i) => {
            const option = document.createElement('li');
            option.id = 'map-search-option-' + i;
            option.setAttribute('role', 'option');
            const name = document.createElement('span');
            name.textContent = entry.name;
            const detail = document.createElement('small');
            detail.textContent = (via ? `auch ${via} · ` : '') + entry.category;
            option.append(name, ' ', detail);
            return option;
        }));
        list.hidden = !results.length;
        input.setAttribute('aria-expanded', String(results.length > 0));
        activate(results.findIndex(({ entry }) => entry === chosen));
        const text = message();
        // Unveränderte Meldungen nicht erneut vorlesen lassen.
        if (status.textContent !== text) status.textContent = text;
        map.fire('searchchange');
    }

    async function load() {
        const current = ++request;
        entries = placeEntries(places.searchable());
        landscapes = undefined;
        const catalog = labels ? await labels.catalog() : { levels: {} };
        // Nach einem Nebelwechsel gehört die Antwort zur vorherigen Ansicht.
        if (signal.aborted || current !== request) return;
        landscapes = catalog && labelEntries(catalog);
        if (!form.hidden) render();
    }

    function open() {
        form.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        note.textContent = '';
        map.fire('searchopen');
        if (!entries || landscapes === null) load();
        render();
        input.focus({ preventScroll: true });
        input.select();
    }

    function close() {
        if (form.hidden) return;
        form.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        activate(-1);
        map.fire('searchchange');
    }

    function dismiss() {
        close();
        button.focus({ preventScroll: true });
    }

    function clearRing() {
        ring?.remove();
        ring = undefined;
    }

    function showLandscape(entry) {
        const center = map.getCenter();
        const { zoom, lat, lon } = labelTarget(entry, { zoom: map.getZoom(), lat: center.lat, lon: center.lng });
        const position = [lat, mapLongitude(lon, center.lng, fog)];
        map.setView(position, zoom, { animate: false });
        ring = L.marker(position, {
            pane: ringPane, interactive: false, keyboard: false,
            icon: L.divIcon({ className: 'map-search-ring', iconSize: [64, 64] }),
        }).addTo(map);
        root.focus({ preventScroll: true });
        note.textContent = `${entry.name} ist auf der Karte mit einem Ring markiert.`;
    }

    function choose(index) {
        const entry = results[index]?.entry;
        if (!entry) return;
        close();
        clearRing();
        if (entry.kind === 'label') return showLandscape(entry);
        if (places.show(entry.name)?.enabled) {
            note.textContent = `Die Ortsart von ${entry.name} war ausgeblendet und ist wieder eingeschaltet.`;
        }
    }

    function leave() {
        close();
        clearRing();
    }

    // Die Ortswahl für das Kartenfeedback braucht die Karte. Auf dem Handy läge das Feld auf dem Formular.
    function makeRoom() {
        if (root.hasAttribute('data-picking')) close();
    }

    button.addEventListener('click', () => { if (form.hidden) open(); else close(); }, { signal });
    form.querySelector('[data-map-search-close]').addEventListener('click', dismiss, { signal });
    form.addEventListener('submit', event => {
        event.preventDefault();
        choose(Math.max(active, 0));
    }, { signal });
    form.addEventListener('keydown', event => {
        // Escape gilt nur der Suche. Ein geöffnetes Ortsblatt bleibt stehen.
        event.stopPropagation();
        if (event.isComposing) return;
        if (event.key === 'Escape') dismiss();
        else if (event.target !== input) return;
        else if (event.key === 'ArrowDown') activate(results.length ? (active + 1) % results.length : -1);
        else if (event.key === 'ArrowUp') activate((active < 1 ? results.length : active) - 1);
        else if (event.key === 'Enter') choose(Math.max(active, 0));
        else return;
        event.preventDefault();
    }, { signal });
    input.addEventListener('input', () => {
        active = -1;
        render();
    }, { signal });
    // Beim Antippen eines Treffers behält das Feld den Fokus, die Bildschirmtastatur springt nicht.
    list.addEventListener('mousedown', event => {
        if (event.target.closest('[role="option"]')) event.preventDefault();
    }, { signal });
    list.addEventListener('click', event => {
        choose([...list.children].indexOf(event.target.closest('[role="option"]')));
    }, { signal });
    map.on('placeopen journeyopen millanopen', leave);
    map.on('zoomstart', clearRing);
    map.on('feedbackchange', makeRoom);
    signal.addEventListener('abort', () => {
        map.off('placeopen journeyopen millanopen', leave);
        map.off('zoomstart', clearRing);
        map.off('feedbackchange', makeRoom);
        close();
        clearRing();
        control.remove();
    }, { once: true });
    if (openNow) open();

    return {
        setFog(active) {
            fog = active;
            clearRing();
            request++;
            entries = undefined;
            if (form.hidden) return;
            load();
            render();
        },
    };
}
