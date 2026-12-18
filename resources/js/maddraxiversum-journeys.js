import http from './http/client';
import { createJourneyLayer, journeyNumber, journeyPadding, journeyPosition, unwrapPath } from './maddraxiversum-paths';
import '@fontsource/source-serif-4/latin-600.css';
import '../css/maddraxiversum-journeys.css';

const preference = 'omxfc.maddraxiversum.journeys';
const figures = { both: 'Matt und Aruula', matt: 'Matt', aruula: 'Aruula', other: 'Nebenhandlung' };

function preferences() {
    try {
        return JSON.parse(localStorage.getItem(preference)) ?? {};
    } catch {
        return {};
    }
}

export function filterJourneys(catalog, cycles, figure) {
    const matches = item => cycles.includes(item.cycle)
        && (figure === 'both' || item.who === figure || item.who === 'both');
    return { books: catalog.books.filter(matches), legs: catalog.legs.filter(matches) };
}

function element(tag, text) {
    const node = document.createElement(tag);
    node.textContent = text;
    return node;
}

function cycleRow(cycle, number, checked) {
    const row = document.createElement(cycle.available ? 'label' : 'div');
    if (cycle.available) {
        const input = document.createElement('input');
        input.type = 'checkbox';
        input.value = number;
        input.checked = checked;
        input.autocomplete = 'off';
        row.append(input);
    } else {
        row.append(element('span', String(number).padStart(2, '0')));
    }
    const range = cycle.end ? 'MX ' + cycle.start + '–' + cycle.end : 'ab MX ' + cycle.start;
    row.append(cycle.name, element('small', range));
    return row;
}

export function mountMapJourneys(root, map, cityToggle, signal) {
    const container = root.parentElement;
    const find = selector => container.querySelector(selector);
    const on = (target, type, listener) => target.addEventListener(type, listener, { signal });
    const controls = find('[data-map-controls]');
    const icons = controls.dataset.icons;
    const toggle = find('[data-maddraxiversum-journeys]');
    const transport = find('[data-journey-transport]');
    const filters = find('#journey-filters');
    const legend = find('#journey-legend');
    const fold = find('[aria-controls="journey-filters"]');
    const foldLegend = find('[aria-controls="journey-legend"]');
    const chooser = find('#journey-chooser');
    const status = find('[data-journey-status]');
    const card = find('[data-journey-card]');
    const list = find('#journey-list');
    const listButton = find('[data-journey-list]');
    const stagesButton = find('[data-journey-stages]');
    const view = find('[data-journey-view]');
    const views = element('nav', '');
    views.className = 'journey-panel journey-views';
    views.setAttribute('aria-label', 'Kartenausschnitte');
    const inset = element('button', '');
    inset.className = 'journey-panel journey-inset';
    inset.type = 'button';
    view.after(views, inset);
    const radio = [...controls.querySelectorAll('[name="journey-figure"]')];
    const cycleGroups = [...container.querySelectorAll('[data-journey-cycles]')];
    const saved = preferences();
    const mobile = () => map.getSize().x < 780;
    const layer = createJourneyLayer(map, icons, select, matches => openList('overlap', matches), signal);
    const catalogs = new Map();
    let fog = true;
    let catalog;
    let request;
    let selected;
    let listMode;
    let cycles = Array.isArray(saved.cycles) ? saved.cycles.filter(Number.isInteger) : [1];
    let figure = radio.find(input => input.value === saved.figure)?.value ?? 'both';
    let expanded = !mobile();
    let showKey = saved.showKey === true;
    let interacted = false;

    toggle.checked = saved.enabled !== false;
    transport.checked = saved.transport !== false;
    cityToggle.checked = saved.cities ?? !toggle.checked;
    for (const input of radio) input.checked = input.value === figure;

    function persist() {
        try {
            localStorage.setItem(preference, JSON.stringify({
                enabled: toggle.checked, cities: cityToggle.checked, transport: transport.checked,
                cycles, figure, showKey,
            }));
        } catch {
            // Die Karte bleibt auch ohne lokalen Speicher bedienbar.
        }
    }

    function layout() {
        filters.hidden = !toggle.checked || !expanded;
        fold.hidden = !toggle.checked;
        fold.setAttribute('aria-expanded', String(!filters.hidden));
        legend.hidden = !transport.checked || !showKey;
        foldLegend.hidden = !transport.checked;
        foldLegend.setAttribute('aria-expanded', String(!legend.hidden));
        const blocked = !toggle.checked || (mobile() && (!filters.hidden || !card.hidden || !list.hidden));
        view.hidden = blocked || views.childElementCount > 0;
        views.hidden = blocked || !views.childElementCount;
        inset.hidden = views.hidden || !card.hidden || !list.hidden || mobile()
            || !views.querySelector('[aria-current][data-inset]');
        listButton.setAttribute('aria-expanded', String(!list.hidden && listMode === 'books'));
        stagesButton.setAttribute('aria-expanded', String(!list.hidden && listMode === 'stages'));
        map.fire('journeychange');
    }

    function setViewButton() {
        const overview = map.getZoom() < 5;
        view.querySelector('span').textContent = overview ? 'Euree im Detail' : 'Atlantikübersicht';
        view.querySelector('img').src = icons + (overview ? '/map.svg' : '/globe.svg');
        layout();
    }

    function focusView(overview) {
        const width = map.getSize().x;
        if (overview) {
            // Platz für die Filter auf der rechten Seite lassen.
            const zoom = width >= 1120 ? 3 : width >= 510 ? 2 : 1;
            map.setView([42, mobile() ? -51 : -51 + 145 * 360 / (256 << zoom)], zoom, { animate: false });
        } else {
            const longitude = Math.max(1, Math.min(7, (740 - width / 2) * 360 / (256 << 5)));
            map.setView(mobile() ? [47.9, -1.5] : [width < 1350 ? 50.35 : 49.3, longitude], 5, { animate: false });
        }
    }

    function focusRoute(area) {
        const { books, legs } = filterJourneys(catalog, cycles, figure);
        const points = area
            ? unwrapPath(legs.filter(leg => leg.book >= area.start && leg.book <= area.end).flatMap(leg => leg.path))
            : [...books.filter(book => book.point).map(book => book.point), ...legs.flatMap(leg => leg.path)];
        if (!points.length) return;
        map.fitBounds(points, {
            animate: false, maxZoom: area?.zoom ?? 5,
            ...journeyPadding(map.getSize()),
        });
    }

    function clearView() {
        views.querySelector('[aria-current]')?.removeAttribute('aria-current');
        inset.hidden = true;
    }

    function updateViews(recenter) {
        views.replaceChildren();
        inset.replaceChildren();
        inset.onclick = null;
        const areas = fog ? [] : catalog.views?.filter(area => area.cycles.every(c => cycles.includes(c))) ?? [];
        const extra = !fog && filterJourneys(catalog, cycles, figure).books.find(book => book.inset);
        for (const area of areas) {
            const button = element('button', area.name);
            button.type = 'button';
            if (extra && area.start <= extra.number && area.end >= extra.number) button.dataset.inset = '';
            button.addEventListener('click', () => {
                closeDetails();
                focusRoute(area);
                clearView();
                button.setAttribute('aria-current', 'location');
                render();
            });
            views.append(button);
        }
        if (extra) {
            const arrow = element('img', '');
            arrow.alt = '';
            arrow.src = icons + '/orbit-next.svg';
            const title = element('span', 'MX ' + extra.number + '   /   ' + extra.title);
            title.append(arrow);
            inset.append(title, element('strong', extra.inset), element('span', 'Im Orbit ohne Bodenroute'));
            inset.onclick = () => select(extra);
        }
        if (recenter) {
            focusRoute(areas[0]);
            views.firstElementChild?.setAttribute('aria-current', 'location');
        }
    }

    function render() {
        layout();
        if (!catalog || !toggle.checked) return layer(null);
        const { books, legs } = filterJourneys(catalog, cycles, figure);
        status.textContent = !cycles.length ? 'Wähle mindestens einen Zyklus aus.'
            : !books.length && !legs.length ? 'In dieser Auswahl ist keine Route sichtbar.' : '';
        listButton.disabled = books.length === 0;
        stagesButton.disabled = !legs.some(leg => leg.book);
        layer({ books, legs, selected, transport: transport.checked, figure, fog });
    }

    function closeDetails() {
        card.hidden = true;
        list.hidden = true;
        selected = undefined;
    }

    function locateItem(item, zoom = Math.max(5, map.getZoom())) {
        const position = journeyPosition(map, item, zoom);
        const origin = root.getBoundingClientRect();
        const detail = card.getBoundingClientRect();
        const panel = controls.getBoundingClientRect();
        // Die Kartenmitte entgegengesetzt zum gewünschten Versatz des Ziels verschieben.
        const center = map.getSize().divideBy(2);
        if (detail.right < panel.left) {
            position.x += center.x - ((detail.right + panel.left) / 2 - origin.left - root.clientLeft);
        } else if (panel.bottom < detail.top) {
            position.y += center.y - ((panel.bottom + detail.top) / 2 - origin.top - root.clientTop);
        }
        map.setView(map.unproject(position, zoom), zoom, { animate: false });
    }

    function select(item, locate = false, focus = true) {
        list.hidden = true;
        if (mobile()) expanded = false;
        selected = item.number ?? item.book;
        const cycle = catalog.cycles[item.cycle - 1];
        const mode = item.modes?.[figure] ?? item.mode;
        const category = legend.querySelector('[data-mode="' + mode + '"]')?.textContent.trim();
        const fields = {
            tag: (item.tag ?? 'MX ' + item.number) + '   /   ' + cycle.name,
            title: item.title, place: item.place, sub: item.sub, body: item.body, who: figures[item.who],
            via: item.via ?? category ?? '',
        };
        for (const field of card.querySelectorAll('[data-field]')) {
            field.textContent = fields[field.dataset.field] ?? '';
        }
        card.hidden = false;
        card.scrollTop = 0;
        render();
        if (locate && (item.point || item.path)) locateItem(item);
        else if (item.estimated && mobile()) locateItem(item, map.getZoom());
        if (focus) card.querySelector('[data-field="title"]').focus({ preventScroll: true });
    }

    function openList(mode, matches) {
        closeDetails();
        listMode = mode;
        list.hidden = false;
        if (mobile()) expanded = false;
        const headings = { books: 'Romanliste', stages: 'Etappen', overlap: 'Etappe auswählen' };
        find('#journey-list-title').textContent = headings[mode];
        const content = find('[data-journey-books]');
        content.replaceChildren();
        const { books, legs } = filterJourneys(catalog, cycles, figure);
        const items = matches ?? (mode === 'books' ? books : legs.filter(leg => leg.book));
        for (const [index, cycle] of catalog.cycles.entries()) {
            const entries = items.filter(item => item.cycle === index + 1);
            if (!entries.length) continue;
            const heading = element('h3', cycle.name);
            heading.append(element('small', 'MX ' + cycle.start + '–' + cycle.end));
            content.append(heading);
            for (const item of entries) {
                const button = element('button', '');
                button.type = 'button';
                const number = item.number ?? item.book;
                const title = element('span', item.title);
                const description = mode === 'books' && !item.point ? item.place + ' · ohne Kartenpunkt'
                    : mode !== 'books' && item.via ? item.via : item.place;
                title.append(element('small', description));
                button.setAttribute('aria-label', [item.tag ?? 'MX ' + number, item.title, description, figures[item.who]].join(' · '));
                const arrow = document.createElement('img');
                arrow.alt = '';
                arrow.src = icons + '/right.svg';
                button.append(journeyNumber({ number, who: item.who }), title, arrow);
                button.addEventListener('click', () => select(item, mode !== 'overlap'));
                content.append(button);
            }
        }
        render();
        list.scrollTop = 0;
        list.querySelector('button').focus({ preventScroll: true });
    }

    function changeSelection(next) {
        const showAtlantic = next.includes(2) && !cycles.includes(2);
        const regionChanged = [3, 4].some(cycle => cycles.includes(cycle) !== next.includes(cycle));
        cycles = next;
        closeDetails();
        for (const group of cycleGroups) {
            for (const box of group.querySelectorAll('input')) box.checked = cycles.includes(Number(box.value));
        }
        if (catalog) {
            const newArea = cycles.includes(3) || cycles.includes(4);
            if (regionChanged) updateViews(newArea);
            if (!newArea && cycles.length && (regionChanged || showAtlantic)) focusView(cycles.includes(2));
        }
        persist();
        render();
    }

    async function refresh(initial = false) {
        request?.abort();
        closeDetails();
        // Beim Nebelwechsel auch zuvor geladene, eingeklappte Inhalte entfernen.
        find('[data-journey-books]').replaceChildren();
        views.replaceChildren();
        inset.replaceChildren();
        inset.onclick = null;
        for (const field of card.querySelectorAll('[data-field]')) field.textContent = '';
        status.textContent = '';
        catalog = undefined;
        render();
        if (!toggle.checked) return;
        const url = fog ? root.dataset.journeysUrl : root.dataset.worldJourneysUrl;
        status.textContent = 'Reiserouten werden geladen …';
        listButton.disabled = true;
        stagesButton.disabled = true;
        find('[data-journey-choose]').disabled = true;
        const pending = new AbortController();
        request = pending;
        if (!catalogs.has(url)) {
            try {
                const { data } = await http.get(url, { signal: pending.signal });
                if (pending.signal.aborted) return;
                if (![data?.cycles, data?.books, data?.legs].every(Array.isArray)) throw new Error('Ungültige Reiserouten.');
                catalogs.set(url, data);
            } catch (error) {
                if (pending.signal.aborted) return;
                status.textContent = 'Reiserouten konnten nicht geladen werden. ';
                const retry = element('button', 'Erneut versuchen');
                retry.type = 'button';
                retry.addEventListener('click', () => {
                    fold.focus({ preventScroll: true });
                    refresh();
                }, { once: true, signal });
                status.append(retry);
                console.error(error);
                return;
            }
        }
        catalog = catalogs.get(url);
        find('[data-journey-choose]').disabled = false;
        const pendingCycles = find('[data-journey-pending]');
        pendingCycles.replaceChildren();
        for (const group of cycleGroups) group.replaceChildren();
        catalog.cycles.forEach((cycle, i) => {
            const parents = cycle.available ? cycleGroups : [pendingCycles];
            for (const parent of parents) parent.append(cycleRow(cycle, i + 1, cycles.includes(i + 1)));
        });
        updateViews((!initial || !interacted) && (cycles.includes(3) || cycles.includes(4)));
        const start = initial && !interacted && cycles.length === 1 && cycles[0] === 1 && figure === 'both'
            && catalog.books.find(book => book.number === 21);
        if (start && map.getZoom() === 5 && map.getSize().y >= 580 && map.getBounds().contains(start.point)) {
            select(start, false, false);
        } else render();
    }

    // Eine späte Antwort darf geöffnete Filter und die aktuelle Kartensicht nicht verdrängen.
    for (const event of ['pointerdown', 'keydown', 'wheel', 'click']) {
        container.addEventListener(event, () => { interacted = true; }, { signal, capture: true, once: true });
    }
    on(toggle, 'change', () => {
        expanded = toggle.checked && !mobile();
        persist();
        refresh();
    });
    on(cityToggle, 'change', persist);
    on(fold, 'click', () => {
        expanded = !expanded;
        if (mobile() && expanded) closeDetails();
        render();
    });
    on(transport, 'change', () => { persist(); render(); });
    on(foldLegend, 'click', () => { showKey = !showKey; persist(); layout(); });
    for (const input of radio) on(input, 'change', () => {
        figure = input.value;
        changeSelection(cycles);
    });
    for (const group of cycleGroups) on(group, 'change', () => {
        changeSelection([...group.querySelectorAll('input:checked')].map(box => Number(box.value)));
    });
    on(find('[data-journey-choose]'), 'click', () => chooser.showModal());
    on(find('[data-journey-all]'), 'click', () => changeSelection(catalog.cycles.flatMap((cycle, i) => cycle.available ? [i + 1] : [])));
    on(find('[data-journey-none]'), 'click', () => changeSelection([]));
    for (const [button, mode] of [[listButton, 'books'], [stagesButton, 'stages']]) {
        on(button, 'click', () => {
            if (list.hidden || listMode !== mode) openList(mode);
            else { closeDetails(); render(); }
        });
    }
    function dismiss() {
        const previous = selected;
        const fromList = !list.hidden;
        closeDetails();
        render();
        const marker = previous && root.querySelector('[data-novel="' + previous + '"]');
        const trigger = listMode === 'books' ? listButton : stagesButton;
        (marker || (fromList && !filters.hidden ? trigger : fold)).focus({ preventScroll: true });
    }
    for (const button of container.querySelectorAll('[data-journey-close]')) {
        on(button, 'click', () => button.closest('dialog') ? chooser.close() : dismiss());
    }
    on(container, 'keydown', event => {
        if (event.key === 'Escape' && !chooser.open && (!card.hidden || !list.hidden)) dismiss();
    });
    on(view, 'click', () => {
        closeDetails();
        focusView(map.getZoom() >= 5);
        render();
    });
    function resize() {
        expanded = !mobile();
        layout();
    }
    map.on('movestart', clearView);
    map.on('zoomend', setViewButton);
    map.on('resize', resize);
    signal.addEventListener('abort', () => {
        request?.abort();
        if (chooser.open) chooser.close();
        views.remove();
        inset.remove();
        map.off('movestart', clearView);
        map.off('zoomend', setViewButton);
        map.off('resize', resize);
    }, { once: true });
    if (toggle.checked && cycles.length) focusView(cycles.includes(2));
    setViewButton();
    refresh(true);
    return active => {
        fog = active;
        refresh();
    };
}
