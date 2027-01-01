import L from 'leaflet';
import { mapLongitude } from './maddraxiversum-coordinates';
import { depthProfile } from './maddraxiversum-depth';
import { mountRegionPlans } from './maddraxiversum-region-plans';
import orbargol from '../images/maddraxiversum/places/orbargol.svg';
import rymaris from '../images/maddraxiversum/places/rymaris.svg';
import mombassa from '../images/maddraxiversum/places/mombassa.svg';
import samarco from '../images/maddraxiversum/places/samarco.svg';
import '../css/maddraxiversum-places.css';

const diagrams = {
    rymaris: [rymaris, 'Querschnitt durch Rymaris, schematisch. In der Mitte der Kuppel steht das Hydrosseum zwischen Gärten. Darunter führen Tunnel mit Schleusen durch den Meeresboden. Außerhalb der Kuppel wachsen Algen.'],
    orbargol: [orbargol, 'Stadtplan von Orbargol, schematisch. Vier Röhren führen vom Rand der kreisförmigen Stadt zur zentralen Kuppel mit dem Südtor.'],
    mombassa: [mombassa, 'Schema der Station. Zwei benachbarte Kuppeln beherbergen Hangar, Forschung und Gewächshaus.'],
    samarco: [samarco, 'Deckplan von Samarco, schematisch. Vom Anleger blickt man links auf die Halle und rechts auf die Hütten. Am gegenüberliegenden Deckrand stehen zwei Kransockel.'],
};

const preference = 'omxfc.maddraxiversum.places';
const hydritTypes = new Set(['hydrit', 'abandoned', 'station']);

// Weitere Treffer der Wiki-Abfrage sind Dörfer, Bauwerke,
// alte Ortsnamen oder ein anderer Zeitstand desselben Orts.
const replaced = new Set([
    'Dreizehn Inseln', 'Königinneninsel', 'Eluu-Insel', 'Lou’fer-Rin’go', "Lou'fer-Rin'go",
    'Borgo', 'Cassaréa', 'Sansiiro', 'Turin', 'Venedig (Stadt)', 'Rom (Cesaren-Welt)', 'Refugium Grotta Gigante',
    'Aire-la-Ville', 'Flühli', 'Meyrin', 'Poorta', 'Russin', 'Sankt Moritz', 'Versoix', 'Basel', 'Genf', 'Zürich',
    'Ruupod', 'Kassel', 'Marienthal (Ahr)', 'Ursprung', 'Mynster', 'Straalsund', 'Neenbeech', 'Cooplens',
    'Ostende', // Nur für 2009 belegt.
    'Amboise', 'Boulogne-sur-Mer', 'Ferney', 'Metz', 'Reims', 'Verdun', 'Versailles', 'Wimereux', 'Wimereux (Euree)',
]);

function markerButton(place, open, offset) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'place-pin';
    if (place.previewFor) {
        button.setAttribute('aria-label', place.name + ' · Ortsblatt freischalten');
        button.setAttribute('aria-haspopup', 'dialog');
    } else {
        button.setAttribute('aria-label', place.name + ' · ' + place.category);
        button.setAttribute('aria-controls', 'place-card');
        button.setAttribute('aria-expanded', 'false');
    }
    if (offset && place.symbol !== 'dome') {
        const [dx, dy] = offset;
        const leader = document.createElement('span');
        leader.className = 'place-leader';
        leader.style.width = Math.hypot(dx, dy) + 'px';
        leader.style.transform = `rotate(${Math.atan2(-dy, -dx)}rad)`;
        button.append(leader);
    }
    const symbol = document.createElement('span');
    symbol.className = 'place-symbol place-' + (place.symbol ?? place.type) + ' place-' + place.name.toLowerCase().replaceAll(' ', '-');
    if (['Dorf', 'Siedlung', 'Fischersiedlung', 'Fischerdorf'].includes(place.category)) symbol.classList.add('place-settlement');
    button.append(symbol);
    L.DomEvent.disableClickPropagation(button);
    button.addEventListener('keydown', event => event.stopPropagation());
    button.addEventListener('click', () => open(place));
    return button;
}

export function mountMapPlaces(root, catalog, map, cityToggle, signal, fog = true, atlas) {
    const places = [...JSON.parse(root.dataset.placePreviews ?? '[]'), ...catalog];
    const byName = new Map(places.map(place => [place.name, place]));
    const aliases = new Set(places.flatMap(place => place.aliases ?? []));
    const find = selector => root.parentElement.querySelector(selector);
    const labelsToggle = find('[data-maddraxiversum-labels]');
    const controls = find('[data-place-controls]');
    const panel = find('[data-map-controls]');
    const folds = controls.querySelectorAll('details');
    const hydrits = controls.querySelector('[data-hydritenorte]');
    const hydritPlaces = places.filter(place => hydritTypes.has(place.type));
    const card = find('[data-place-card]');
    const zoomButton = find('[data-place-zoom]');
    const detailButton = document.createElement('button');
    detailButton.type = 'button';
    detailButton.className = 'journey-link';
    detailButton.hidden = true;
    zoomButton.after(detailButton);
    detailButton.addEventListener('click', () => atlas.jump(selected.detailTarget), { signal });
    signal.addEventListener('abort', () => detailButton.remove(), { once: true });
    const planError = find('[data-place-plan-error]');
    const regionPlans = mountRegionPlans(root, labelsToggle, find('[data-maddraxiversum-fog]'), signal);
    const regions = new Map();
    const atlasOf = place => place.planAtlas ?? 'waashton';
    const hasCityPlan = place => Boolean(place.cityPlan) && regionPlans.has(atlasOf(place));
    const cityPlanDialog = () => selected && regionPlans.dialog(atlasOf(selected));
    const plans = new Map([...root.parentElement.querySelectorAll('[data-place-plan]')]
        .map(dialog => [dialog.dataset.placePlan, dialog]));
    const filters = Object.fromEntries([...controls.querySelectorAll('[data-place-filter]')]
        .map(input => [input.dataset.placeFilter, input]));
    const layer = L.layerGroup().addTo(map);
    map.createPane('places');
    const markers = new Map();
    const mobile = window.matchMedia('(max-width: 860px)');
    let selected;
    // Steht für den Klick auf „Zum vergrößerten Ortsplan“, solange der Plan noch unterwegs ist.
    let planRequest;
    let renderedBounds;

    function adjustFolds() {
        for (const fold of folds) fold.open = !mobile.matches;
    }
    adjustFolds();
    mobile.addEventListener('change', adjustFolds, { signal });
    try {
        const saved = JSON.parse(localStorage.getItem(preference));
        for (const [type, box] of Object.entries(filters)) box.checked = saved?.[type] !== false;
    } catch {
        // Ohne lokalen Speicher gelten die Vorgaben für die aktuelle Karte.
    }

    function visible(place) {
        if (place.previewFor) return fog && cityToggle.checked;
        if (fog && !place.visibleWithFog) return false;
        if (hydritTypes.has(place.type)) return filters.hydritenorte.checked && filters[place.type].checked;
        if (place.type === 'cave' || place.type === 'tech') return filters.bunker.checked || filters.tech.checked;
        if (place.type === 'bunker') return filters.bunker.checked;
        if (place.type === 'site') return cityToggle.checked;
        return cityToggle.checked && filters[place.type].checked;
    }

    function available(place) {
        return place.previewFor ? fog : !fog || place.visibleWithFog;
    }

    // Die Schalter, die visible() für diesen Ort mindestens braucht.
    function switches({ previewFor, type }) {
        if (previewFor || type === 'site') return [cityToggle];
        if (hydritTypes.has(type)) return [filters.hydritenorte, filters[type]];
        if (type === 'bunker') return [filters.bunker];
        if (type === 'cave' || type === 'tech') return [filters.tech];
        return [cityToggle, filters[type]];
    }

    function markerPosition(place, zoom) {
        const point = L.latLng(place.lat, mapLongitude(place.lon, map.getCenter().lng, fog));
        const offset = place.layouts[zoom]?.offset;
        return offset ? map.unproject(map.project(point, zoom).add(offset), zoom) : point;
    }

    function nearby() {
        return (selected.nearby ?? []).map(name => byName.get(name)).filter(place => place && visible(place));
    }

    function updateZoomButton() {
        const target = selected.detailTarget;
        detailButton.hidden = !target || !atlas?.canJump(target);
        detailButton.textContent = {
            coellen: 'Coellen erkunden',
            bryssels: 'Bryssels erkunden',
            inseln: 'Dreizehn Inseln erkunden', inselnBurg: 'Zur Königsfestung', inselnDorf: 'Zur Hauptsiedlung',
            inselnRaalf: 'Zu Raalfs Dorf', inselnSpitze: 'Zur Landzunge', inselnSpeer: 'Zur Speerspitzen-Insel',
            inselnErdhuette: 'Zur Erdhütte',
            parii: 'Parii erkunden',
            landan: 'Landán erkunden', landanBunker: 'Bunkertor erkunden',
            zueri: 'Züri erkunden', temple: 'Zur Tempelruine',
            millan: 'Millan erkunden', montsaa: 'Umland von Millan',
        }[target] ?? '';
        zoomButton.removeAttribute('aria-busy');
        if (planRequest) {
            zoomButton.setAttribute('aria-busy', 'true');
            zoomButton.textContent = 'Plan wird geladen …';
            return;
        }
        const showPlan = hasCityPlan(selected) || (map.getZoom() === 12 && plans.has(selected.name));
        if (showPlan) {
            zoomButton.hidden = false;
            zoomButton.setAttribute('aria-haspopup', 'dialog');
            zoomButton.textContent = selected.planTitle ?? (selected.cityPlan && !selected.planAtlas ? 'Zum vergrößerten Stadtplan' : 'Zum vergrößerten Ortsplan');
            return;
        }
        zoomButton.removeAttribute('aria-haspopup');
        const targets = nearby();
        zoomButton.hidden = (!targets.length && !selected.diagram) || map.getZoom() >= 12;
        if (selected.diagram) {
            zoomButton.textContent = 'Zur Detailansicht · Z12';
            return;
        }
        if (zoomButton.hidden) return;
        const title = targets.length === 1 ? targets[0].name : selected.name + ' und Umgebung';
        zoomButton.textContent = title + ' · Z12';
    }

    async function openCityPlan() {
        if (planRequest) return;
        const place = selected;
        const request = planRequest = {};
        planError.textContent = '';
        updateZoomButton();
        let failed = false;
        try {
            await regionPlans.load(atlasOf(place));
        } catch {
            failed = true;
        }
        // Inzwischen kann ein anderer Ort offen oder die Karte verlassen sein.
        if (planRequest !== request || signal.aborted) return;
        planRequest = undefined;
        updateZoomButton();
        if (failed) planError.textContent = 'Der Plan konnte nicht geladen werden.';
        else regionPlans.open(atlasOf(place), place, fog);
    }

    // Direkter Einstieg in einen Ortsatlas, auch ohne Ortssuche und Reisezyklus.
    for (const button of root.parentElement.querySelectorAll('[data-open-region]')) {
        const key = button.dataset.openRegion;
        const personal = catalog.some(place => place.planAtlas === key && place.visibleWithFog);
        regions.set(key, { button, title: button.textContent, personal });
        button.addEventListener('click', () => {
            if (regionAvailable(key)) openRegion(key);
            else root.dispatchEvent(new CustomEvent('countryrequest', { detail: key }));
        }, { signal });
        signal.addEventListener('abort', () => { button.hidden = true; }, { once: true });
    }

    function regionAvailable(key) {
        return regionPlans.has(key) && (!fog || regions.get(key).personal);
    }

    function updateRegions() {
        const offers = JSON.parse(root.dataset.countryOffers ?? '[]');
        for (const [key, { button, title }] of regions) {
            const offer = offers.find(item => item.country === key);
            const unlocked = regionAvailable(key);
            button.hidden = !unlocked && !(fog && offer);
            if (!button.hidden) button.textContent = unlocked
                ? title : offer.title + ' · ' + (offer.notice || offer.cost + ' Baxx');
        }
    }

    let regionRequest;
    async function openRegion(key) {
        if (!regions.has(key) || !regionAvailable(key) || regionRequest === key) return;
        const { button } = regions.get(key);
        close();
        regionRequest = key;
        button.disabled = true;
        const status = find('[data-places-status]');
        status.textContent = '';
        try {
            await regionPlans.load(key);
            if (!signal.aborted && regionRequest === key && regionAvailable(key) && !selected) {
                regionPlans.dialog(key).addEventListener('close', () => {
                    const trigger = button.closest('[hidden]') ? find('[aria-controls="map-settings"]') : button;
                    trigger.focus({ preventScroll: true });
                }, { once: true, signal });
                regionPlans.open(key, { cityPlan: button.dataset.start }, fog);
            }
        } catch {
            if (!signal.aborted && regionRequest === key) status.textContent = 'Der Plan konnte nicht geladen werden. Bitte erneut versuchen.';
        } finally {
            if (regionRequest === key) regionRequest = undefined;
            button.disabled = false;
        }
    }

    updateRegions();
    root.addEventListener('countryofferschange', updateRegions, { signal });

    function openPlan(dialog) {
        // Der Plan vergrößert die obersten 172 Pixel derselben geschützten Z12-Kachel.
        const project = place => map.project([place.lat, place.lon], 12);
        const tile = project(selected).divideBy(256).floor();
        const url = fog ? root.dataset.tileUrl : root.dataset.worldTileUrl;
        const area = dialog.querySelector('.place-plan-map');
        area.querySelector('img').src = L.Util.template(url, { z: 12, x: tile.x, y: tile.y });
        for (const old of area.querySelectorAll('button')) old.remove();
        for (const place of [selected, ...nearby()]) {
            const point = project(place).subtract(tile.multiplyBy(256));
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = place.name;
            button.className = 'place-' + (place.symbol ?? place.type);
            button.style.left = point.x / 256 * 100 + '%';
            button.style.top = point.y / 172 * 100 + '%';
            button.addEventListener('click', () => {
                dialog.close();
                if (!markers.has(place)) map.panTo([place.lat, place.lon], { animate: false });
                open(place);
            });
            area.append(button);
        }
        dialog.showModal();
    }

    function updateProfile() {
        card.querySelector('.place-depth-profile')?.remove();
        card.querySelector('.place-diagram')?.remove();
        if (selected.diagram && map.getZoom() === 12) {
            const image = document.createElement('img');
            image.className = 'place-diagram';
            [image.src, image.alt] = diagrams[selected.diagram];
            zoomButton.before(image);
        }
        const profile = selected.depthProfiles?.[map.getZoom()];
        if (profile) zoomButton.before(depthProfile(profile));
    }

    function showYear(year) {
        const entry = selected.history?.[year] ?? selected;
        const fields = { ...entry, ...(fog && entry.fogText), note: selected.history ? 'Die Grundkarte bleibt auf dem Stand 2556.' : entry.note };
        for (const field of card.querySelectorAll('[data-place-field]')) {
            field.textContent = fields[field.dataset.placeField] ?? '';
        }
        card.querySelector('.place-symbol').className = 'place-symbol place-' + (entry === selected ? selected.symbol ?? selected.type : 'city');
        card.classList.toggle('place-compact', !!selected.compact);
        card.querySelector('a').href = entry.url;
        card.querySelector('a').textContent = selected.compact ? 'Im Maddraxikon lesen' : 'Maddraxikon';
        find('[data-place-years]').hidden = !selected.history;
        for (const button of card.querySelectorAll('[data-place-year]')) {
            button.setAttribute('aria-pressed', String(button.dataset.placeYear === year));
        }
    }

    function close(restoreFocus = false) {
        if (!selected) return;
        const dialog = cityPlanDialog();
        if (dialog?.open) dialog.close();
        planRequest = undefined;
        zoomButton.removeAttribute('aria-busy');
        planError.textContent = '';
        const plan = plans.get(selected.name);
        if (plan?.open) plan.close();
        const button = markers.get(selected)?.button;
        selected = undefined;
        card.hidden = true;
        panel.scrollTop = 0;
        updateViewport();
        button?.setAttribute('aria-expanded', 'false');
        if (restoreFocus) (button ?? root).focus({ preventScroll: true });
        map.fire('placepanelchange', { place: null });
    }

    function open(place) {
        if (!markers.has(place)) return;
        close();
        if (place.previewFor) {
            root.dispatchEvent(new CustomEvent('countryrequest', { detail: place.previewFor }));
            return;
        }
        map.closePopup();
        map.fire('placeopen');
        selected = place;
        const { button, marker } = markers.get(place);
        button.setAttribute('aria-expanded', 'true');
        showYear('2556');
        updateZoomButton();
        updateProfile();
        // Ein Fehler beim Vorladen fällt erst auf, wenn jemand den Plan sehen will.
        if (hasCityPlan(place)) regionPlans.load(atlasOf(place)).catch(() => {});
        card.hidden = false;
        panel.scrollTop = card.offsetTop + card.offsetHeight > panel.clientHeight ? card.offsetTop : 0;
        find('#place-title').focus({ preventScroll: true });
        const compact = mobile.matches;
        // In der Kratersee-Führung liegt die Seitenleiste außerhalb der Karte.
        if (!root.parentElement.hasAttribute('data-kratersee-active')) {
            map.panInside(marker.getLatLng(), {
                paddingTopLeft: [40, compact ? panel.offsetHeight + 40 : 40],
                paddingBottomRight: [compact ? 44 : panel.offsetWidth + 44, 64], animate: false,
            });
        }
        map.fire('placepanelchange', { place: place.name });
    }

    function render() {
        const zoom = map.getZoom();
        // Nur den Ausschnitt samt Puffer bestücken.
        renderedBounds = map.getBounds().pad(0.5);
        if (selected && (!visible(selected) || zoom < selected.minZoom || zoom > 12)) {
            // Der Ortsmarker wird gleich entfernt und kann den Fokus nicht behalten.
            const hadFocus = card.contains(document.activeElement) || cityPlanDialog()?.contains(document.activeElement);
            close();
            if (hadFocus) root.focus({ preventScroll: true });
        }
        if (selected) {
            updateZoomButton();
            if (selected.depthProfiles || selected.diagram) updateProfile();
        }
        const entries = [];
        const reservedNames = new Set();
        for (const place of places) {
            const layout = place.layouts[zoom];
            const enabled = visible(place);
            // Nur unterhalb der Ortszoomstufe darf die Route den Namen übernehmen.
            // Ausgeschaltete Namen und Ortsarten bleiben auch am Roman ausgeblendet.
            if (zoom >= place.minZoom || !enabled || labelsToggle?.checked === false) {
                reservedNames.add(place.name);
                for (const alias of place.aliases ?? []) reservedNames.add(alias);
            }
            const position = markerPosition(place, zoom);
            let item = markers.get(place);
            if (!layout || !enabled || !renderedBounds.contains(position)) {
                if (item) layer.removeLayer(item.marker);
                markers.delete(place);
                continue;
            }

            const { diameter } = layout;
            if (!item || item.zoom !== zoom) {
                if (item) layer.removeLayer(item.marker);
                const button = markerButton(place, open, layout.offset);
                button.style.fontSize = diameter + 'px';
                if (!place.previewFor) button.setAttribute('aria-expanded', String(selected === place));
                const icon = L.divIcon({
                    className: 'place-marker place-z' + zoom + (place.compact ? ' place-compact' : ''), html: button,
                    iconSize: [diameter, diameter], iconAnchor: [diameter / 2, diameter / 2],
                });
                const marker = L.marker(position, { icon, pane: 'places', interactive: false, keyboard: false }).addTo(layer);
                item = { marker, button, zoom };
                markers.set(place, item);
            } else if (item.marker.getLatLng().lng !== position.lng) {
                item.marker.setLatLng(position);
            }
            const anchors = fog ? layout.fogAnchors : layout.anchors;
            entries.push({
                kind: 'place', name: place.mapName ?? place.name, type: place.symbol ?? place.type, lat: position.lat, lon: position.lng, ...layout,
                anchors, open: () => open(place),
            });
        }
        updateViewport();
        map.fire('placeschange', { entries, reservedNames });
    }

    function updateViewport() {
        const bounds = map.getBounds();
        // Auch abgeschaltete Kategorien müssen im Kartenausschnitt wieder einschaltbar sein.
        const zoom = map.getZoom();
        const inView = place => place.layouts[zoom] && (place.visibleWithFog || !fog)
            && bounds.contains(markerPosition(place, zoom));
        controls.hidden = !selected && !places.some(inView);
        hydrits.hidden = !hydritTypes.has(selected?.type) && !hydritPlaces.some(inView);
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
    for (const fold of folds) {
        fold.addEventListener('toggle', () => {
            if (mobile.matches && fold.open) {
                // Die neue Gruppe samt unterstem Schalter im scrollbaren Menü zeigen.
                const overflow = fold.getBoundingClientRect().bottom - panel.getBoundingClientRect().bottom;
                if (overflow > 0) panel.scrollTop += overflow;
            }
            map.fire('placepanelchange', { place: selected?.name });
        }, { signal });
    }
    cityToggle.addEventListener('change', render, { signal });
    labelsToggle?.addEventListener('change', render, { signal });
    for (const button of card.querySelectorAll('[data-place-year]')) {
        button.addEventListener('click', () => showYear(button.dataset.placeYear), { signal });
    }
    find('[data-place-close]').addEventListener('click', () => close(true), { signal });
    root.parentElement.addEventListener('keydown', event => {
        if (event.key === 'Escape' && selected && !cityPlanDialog()?.open && !plans.get(selected.name)?.open) close(true);
    }, { signal });
    zoomButton.addEventListener('click', () => {
        if (hasCityPlan(selected)) {
            openCityPlan();
            return;
        }
        const zoom = 12;
        const plan = plans.get(selected.name);
        if (map.getZoom() === zoom && plan) {
            openPlan(plan);
            return;
        }
        if (selected.diagram) {
            find('#place-title').focus({ preventScroll: true });
            map.setView(markerPosition(selected, zoom), zoom, { animate: false });
            return;
        }
        const project = place => map.project(markerPosition(place, zoom), zoom);
        const targets = nearby();
        const group = L.bounds([selected, ...targets].map(project));
        // Bei einem einzelnen Ziel führt der Link auch auf kleinen Bildschirmen dorthin.
        const target = project(targets.length === 1 ? targets[0] : selected);
        close();
        const size = map.getSize();
        const top = mobile.matches ? panel.offsetHeight : 0;
        const right = mobile.matches ? 0 : panel.offsetWidth;
        const bottom = mobile.matches ? root.querySelector('.leaflet-bottom.leaflet-left')?.offsetHeight ?? 0 : 0;
        const center = group.getCenter();
        const span = group.getSize();
        const available = size.x - right;
        if (span.x + 96 > available) {
            center.x = target.x;
        } else if (targets.length === 1) {
            // Am Rand muss der Zielname auch über oder unter dem Zeichen Platz haben.
            const inset = Math.ceil(targets[0].layouts[zoom].width / 2) + 6;
            const room = Math.max(0, available / 2 - inset);
            center.x = Math.max(target.x - room, Math.min(center.x, target.x + room));
        }
        if (span.y + 96 > size.y - top - bottom) center.y = target.y;
        map.setView(map.unproject(center.add([right / 2, (bottom - top) / 2]), zoom), zoom, { animate: false });
        root.focus({ preventScroll: true });
    }, { signal });
    const dismiss = () => close();
    map.on('journeyopen popupopen', dismiss);
    map.on('zoomend', render);
    map.on('moveend', moved);
    signal.addEventListener('abort', () => {
        for (const dialog of plans.values()) {
            if (dialog.open) dialog.close();
        }
        map.off('zoomend', render);
        map.off('moveend', moved);
        map.off('journeyopen popupopen', dismiss);
        layer.clearLayers();
        layer.remove();
        card.hidden = controls.hidden = true;
    }, { once: true });
    render();
    return {
        close,
        openRegion,
        replaces: name => byName.has(name) || aliases.has(name) || replaced.has(name),
        setFog(active) {
            fog = active;
            updateRegions();
            for (const key of regions.keys()) {
                if (!regionAvailable(key)) regionPlans.dialog(key)?.close();
            }
            render();
            regionPlans.setFog(active);
            if (selected?.fogText) showYear('2556');
        },
        searchable: () => [...byName.values()].filter(available).map(place => (
            fog && place.fogText?.category ? { ...place, category: place.fogText.category } : place
        )),
        show(name) {
            const place = byName.get(name);
            if (!place || !available(place)) return null;
            const missing = visible(place) ? [] : switches(place).filter(input => !input.checked);
            for (const input of missing) input.checked = true;
            for (const input of missing) input.dispatchEvent(new Event('change', { bubbles: true }));

            const zoom = Math.min(12, Math.max(map.getZoom(), place.minZoom));
            map.setView(markerPosition(place, zoom), zoom, { animate: false });
            // Das Zeichen eines gesperrten Orts öffnet den Kauf. Dorthin führt erst ein eigener Klick.
            if (place.previewFor) markers.get(place)?.button.focus({ preventScroll: true });
            else open(place);
            return { enabled: missing.length > 0 };
        },
    };
}
