import L from 'leaflet';
import '../css/maddraxiversum-places.css';

const preference = 'omxfc.maddraxiversum.places';
// Weitere Treffer der Wiki-Abfrage für Ittalya sind Dörfer, Bauwerke,
// alte Ortsnamen oder ein anderer Zeitstand desselben Orts.
const replaced = ['Borgo', 'Cassaréa', 'Sansiiro', 'Turin', 'Venedig (Stadt)', 'Rom (Cesaren-Welt)', 'Refugium Grotta Gigante'];

function markerButton(place, open) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'place-pin';
    button.setAttribute('aria-label', place.name + ' · ' + place.category);
    button.setAttribute('aria-controls', 'place-card');
    button.setAttribute('aria-expanded', 'false');
    const symbol = document.createElement('span');
    symbol.className = 'place-symbol place-' + place.type + ' place-' + place.name.toLowerCase().replaceAll(' ', '-');
    button.append(symbol);
    L.DomEvent.disableClickPropagation(button);
    button.addEventListener('keydown', event => event.stopPropagation());
    button.addEventListener('click', () => open(place));
    return button;
}

export function mountMapPlaces(root, map, cityToggle, signal) {
    const places = JSON.parse(root.dataset.places);
    const names = new Set(places.map(place => place.name));
    const find = selector => root.parentElement.querySelector(selector);
    const labelsToggle = find('[data-maddraxiversum-labels]');
    const controls = find('[data-place-controls]');
    const panel = find('[data-map-controls]');
    const fold = controls.querySelector('details');
    const card = find('[data-place-card]');
    const zoomButton = find('[data-place-zoom]');
    const filters = Object.fromEntries([...controls.querySelectorAll('[data-place-filter]')]
        .map(input => [input.dataset.placeFilter, input]));
    const layer = L.layerGroup().addTo(map);
    map.createPane('places');
    const markers = new Map();
    const mobile = window.matchMedia('(max-width: 860px)');
    let selected;
    let fog = true;
    let renderedBounds;

    fold.open = !mobile.matches;
    mobile.addEventListener('change', () => { fold.open = !mobile.matches; }, { signal });
    try {
        const saved = JSON.parse(localStorage.getItem(preference));
        for (const [type, box] of Object.entries(filters)) box.checked = saved?.[type] !== false;
    } catch {
        // Ohne lokalen Speicher gelten die Vorgaben für die aktuelle Karte.
    }

    function visible(place) {
        if (fog && !place.visibleWithFog) return false;
        if (place.type === 'cave') return filters.bunker.checked || filters.tech.checked;
        return cityToggle.checked && filters[place.type].checked;
    }

    function longitude(lon) {
        return fog ? lon : lon + 360 * Math.round((map.getCenter().lng - lon) / 360);
    }

    function showYear(year) {
        const entry = selected.history?.[year] ?? selected;
        const fields = { ...entry, note: selected.history ? 'Die Grundkarte bleibt auf dem Stand 2556.' : entry.note };
        for (const field of card.querySelectorAll('[data-place-field]')) {
            field.textContent = fields[field.dataset.placeField] ?? '';
        }
        card.querySelector('.place-symbol').className = 'place-symbol place-' + (entry === selected ? selected.type : 'city');
        card.querySelector('a').href = entry.url;
        find('[data-place-years]').hidden = !selected.history;
        for (const button of card.querySelectorAll('[data-place-year]')) {
            button.setAttribute('aria-pressed', String(button.dataset.placeYear === year));
        }
    }

    function close(restoreFocus = false) {
        if (!selected) return;
        const button = markers.get(selected)?.button;
        selected = undefined;
        card.hidden = true;
        panel.scrollTop = 0;
        updateViewport();
        button?.setAttribute('aria-expanded', 'false');
        if (restoreFocus) (button ?? root).focus({ preventScroll: true });
        map.fire('placepanelchange');
    }

    function open(place) {
        if (!markers.has(place)) return;
        close();
        map.closePopup();
        map.fire('placeopen');
        selected = place;
        const { button, marker } = markers.get(place);
        button.setAttribute('aria-expanded', 'true');
        showYear('2556');
        zoomButton.hidden = place.name !== 'Triest' || map.getZoom() >= 12;
        card.hidden = false;
        panel.scrollTop = card.offsetTop + card.offsetHeight > panel.clientHeight ? card.offsetTop : 0;
        find('#place-title').focus({ preventScroll: true });
        const compact = mobile.matches;
        map.panInside(marker.getLatLng(), {
            paddingTopLeft: [40, compact ? panel.offsetHeight + 40 : 40],
            paddingBottomRight: [compact ? 44 : panel.offsetWidth + 44, 64], animate: false,
        });
        map.fire('placepanelchange');
    }

    function render() {
        const zoom = map.getZoom();
        // Nur den Ausschnitt samt Puffer bestücken. So lädt z. B. Suizza keine Zeichen für Ittalya.
        renderedBounds = map.getBounds().pad(0.5);
        if (selected && (!visible(selected) || zoom < selected.minZoom)) {
            // Der Ortsmarker wird gleich entfernt und kann den Fokus nicht behalten.
            const hadFocus = card.contains(document.activeElement);
            close();
            if (hadFocus) root.focus({ preventScroll: true });
        }
        if (selected) zoomButton.hidden = selected.name !== 'Triest' || zoom >= 12;
        const entries = [];
        const reservedNames = new Set();
        for (const place of places) {
            const layout = place.layouts[zoom];
            const enabled = visible(place);
            // Nur unterhalb der Ortszoomstufe darf die Route den Namen übernehmen.
            // Ausgeschaltete Namen und Ortsarten bleiben auch am Roman ausgeblendet.
            if (zoom >= place.minZoom || !enabled || labelsToggle?.checked === false) reservedNames.add(place.name);
            const lon = longitude(place.lon);
            const position = [place.lat, lon];
            let item = markers.get(place);
            if (!layout || !enabled || !renderedBounds.contains(position)) {
                if (item) layer.removeLayer(item.marker);
                markers.delete(place);
                continue;
            }

            const { diameter } = layout;
            if (!item || item.zoom !== zoom) {
                if (item) layer.removeLayer(item.marker);
                const button = markerButton(place, open);
                button.style.fontSize = diameter + 'px';
                button.setAttribute('aria-expanded', String(selected === place));
                const icon = L.divIcon({
                    className: 'place-marker place-z' + zoom, html: button,
                    iconSize: [diameter, diameter], iconAnchor: [diameter / 2, diameter / 2],
                });
                const marker = L.marker(position, { icon, pane: 'places', interactive: false, keyboard: false }).addTo(layer);
                item = { marker, button, zoom };
                markers.set(place, item);
            } else if (item.marker.getLatLng().lng !== lon) {
                item.marker.setLatLng(position);
            }
            const anchors = fog ? layout.fogAnchors : layout.anchors;
            entries.push({
                kind: 'place', name: place.name, type: place.type, lat: place.lat, lon, ...layout,
                anchors, open: () => open(place),
            });
        }
        updateViewport();
        map.fire('placeschange', { entries, reservedNames });
    }

    function updateViewport() {
        const bounds = map.getBounds();
        // Auch abgeschaltete Kategorien müssen im Kartenausschnitt wieder einschaltbar sein.
        controls.hidden = !selected && !places.some(place => place.layouts[map.getZoom()]
            && (place.visibleWithFog || !fog) && bounds.contains([place.lat, longitude(place.lon)]));
        for (const { marker, button } of markers.values()) {
            button.tabIndex = bounds.contains(marker.getLatLng()) ? 0 : -1;
        }
    }

    function moved() {
        if (!renderedBounds.contains(map.getBounds())) render();
        else updateViewport();
    }

    function filter() {
        try {
            localStorage.setItem(preference, JSON.stringify(Object.fromEntries(
                Object.entries(filters).map(([type, box]) => [type, box.checked]),
            )));
        } catch { /* Die Filter funktionieren auch ohne lokalen Speicher. */ }
        render();
    }

    controls.addEventListener('change', filter, { signal });
    fold.addEventListener('toggle', () => map.fire('placepanelchange'), { signal });
    cityToggle.addEventListener('change', render, { signal });
    labelsToggle?.addEventListener('change', render, { signal });
    for (const button of card.querySelectorAll('[data-place-year]')) {
        button.addEventListener('click', () => showYear(button.dataset.placeYear), { signal });
    }
    find('[data-place-close]').addEventListener('click', () => close(true), { signal });
    root.parentElement.addEventListener('keydown', event => {
        if (event.key === 'Escape' && selected) close(true);
    }, { signal });
    zoomButton.addEventListener('click', () => {
        const harbor = [selected.lat, longitude(selected.lon)];
        close();
        const zoom = 12;
        const size = map.getSize();
        // Auf schmalen Karten bleibt der Hafen im Bild, selbst wenn der Golf breiter ist.
        const offset = mobile.matches
            ? [-size.x / 5, -Math.min(110, size.y / 5)]
            : [panel.offsetWidth / 2 - Math.min(280, (size.x - panel.offsetWidth) / 3), -62];
        map.setView(map.unproject(map.project(harbor, zoom).add(offset), zoom), zoom, { animate: false });
        root.focus({ preventScroll: true });
    }, { signal });
    const dismiss = () => close();
    map.on('journeyopen popupopen', dismiss);
    map.on('zoomend', render);
    map.on('moveend', moved);
    signal.addEventListener('abort', () => {
        map.off('zoomend', render);
        map.off('moveend', moved);
        map.off('journeyopen popupopen', dismiss);
        layer.clearLayers();
        layer.remove();
        card.hidden = controls.hidden = true;
    }, { once: true });
    render();
    return {
        replaces: name => names.has(name) || replaced.includes(name),
        setFog(active) { fog = active; render(); },
    };
}
