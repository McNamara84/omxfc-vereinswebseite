import L from 'leaflet';
import { mapLongitude } from './maddraxiversum-coordinates';
import { depthProfile } from './maddraxiversum-depth';
import http from './http/client';
import '@fontsource/source-serif-4/latin-500-italic.css';
import '../css/maddraxiversum-labels.css';

const preference = 'omxfc.maddraxiversum.labels';
const labelPane = 'maddraxiversum-labels';

function obstacles(root, controls) {
    const origin = root.getBoundingClientRect();
    return [controls, ...root.querySelectorAll('.leaflet-control, .leaflet-marker-pane .leaflet-marker-icon, .place-marker, .journey-marker, .journey-name, .map-feedback-pin, .country-unlock'),
        ...root.parentElement.querySelectorAll('.journey-panel:not([hidden], [data-map-controls], dialog), .map-feedback-trigger:not([hidden])')].map(element => {
        const rect = element.getBoundingClientRect();
        return {
            left: rect.left - origin.left - root.clientLeft,
            top: rect.top - origin.top - root.clientTop,
            right: rect.right - origin.left - root.clientLeft,
            bottom: rect.bottom - origin.top - root.clientTop,
        };
    });
}

function anchor(label) {
    return [label.anchorX ?? Math.floor(label.width / 2), label.anchorY ?? Math.floor(label.height / 2)];
}

function footprint(point, label) {
    const [x, y] = anchor(label);
    const left = point.x - x;
    const top = point.y - y;
    const boxes = [{ left, top, right: left + label.width, bottom: top + label.height }];
    if (label.kind === 'peak' && label.diameter) {
        const r = label.diameter / 2;
        boxes.push({ left: point.x - r, top: point.y - r, right: point.x + r, bottom: point.y + r });
    }
    if (!label.angle) return boxes;

    // Kurze Abschnitte halten die unbeschriebenen Ecken langer, schräger Namen frei.
    const radians = label.angle * Math.PI / 180;
    const cos = Math.cos(radians);
    const sin = Math.sin(radians);
    const count = Math.ceil(label.textWidth / label.size);
    const width = label.textWidth / count;
    const height = Math.ceil(label.size * 1.25);
    const dx = (width * Math.abs(cos) + height * Math.abs(sin)) / 2;
    const dy = (width * Math.abs(sin) + height * Math.abs(cos)) / 2;
    return Array.from({ length: count }, (_, i) => {
        const distance = (i + 0.5) * width - label.textWidth / 2;
        const cx = left + label.width / 2 + distance * cos;
        const cy = top + label.height / 2 + distance * sin;
        return { left: cx - dx, right: cx + dx, top: cy - dy, bottom: cy + dy };
    });
}

function reserve(point, label, size, occupied, margin, routes) {
    const boxes = footprint(point, label);
    for (const { left, top, right, bottom } of boxes) {
        if (left < margin || top < margin || right + margin > size.x || bottom + margin > size.y) return false;
        if (occupied.some(box => right + margin > box.left && left - margin < box.right
            && bottom + margin > box.top && top - margin < box.bottom)) return false;
        if (routes && (label.avoidRoutes || label.kind === 'range' || label.kind === 'peak' || label.kind === 'place')) {
            const pad = margin + 4; // Halbe Breite der Routenkontur.
            // Das Prüfrechteck ins Koordinatensystem des mitbewegten Routen-SVG verschieben.
            const { x, y } = routes.offset;
            const area = L.bounds([left - x - pad, top - y - pad], [right - x + pad, bottom - y + pad]);
            if (routes.paths.some(path => path.some((p, i) => i && L.LineUtil.clipSegment(path[i - 1], p, area)))) return false;
        }
    }
    occupied.push(...boxes);
    return true;
}

// Landschaften ohne Ortszeichen sind über ihren Namen erreichbar. Der Sprung
// verwendet wie die Marker die gerade sichtbare Kopie der Weltkarte.
function bindScene(marker, button, { name, focus, scene, detailTarget }, map, fog) {
    const zoomToScene = () => {
        map.getContainer().focus({ preventScroll: true });
        if (detailTarget && map.listens('atlasjump')) return map.fire('atlasjump', { name: detailTarget, focus });
        map.setView([focus.lat, mapLongitude(focus.lon, map.getCenter().lng, fog)], focus.zoom);
    };
    L.DomEvent.disableClickPropagation(button);
    if (!scene) {
        button.setAttribute('aria-label', `${name} · Zoomstufe ${focus.zoom}`);
        button.addEventListener('click', zoomToScene);
        return;
    }

    button.setAttribute('aria-label', `${name} · Schauplatz öffnen`);
    button.setAttribute('aria-expanded', 'false');
    const body = document.createElement('article');
    body.className = 'map-scene';
    const title = document.createElement('h3');
    title.tabIndex = -1;
    title.textContent = scene.title;
    const description = document.createElement('p');
    description.textContent = scene.body;
    body.append(title, description);
    if (scene.polar) {
        const dialog = map.getContainer().parentElement.querySelector('[data-polar-overview]');
        const overview = document.createElement('button');
        overview.type = 'button';
        overview.textContent = 'Zur Polansicht';
        overview.setAttribute('aria-haspopup', 'dialog');
        overview.addEventListener('click', () => {
            const image = dialog.querySelector('img');
            if (!image.hasAttribute('src')) image.src = image.dataset.src;
            dialog.showModal();
        });
        body.append(overview);
    }
    if (scene.profile) body.append(depthProfile(scene.profile));
    if (focus) {
        const zoom = document.createElement('button');
        zoom.type = 'button';
        zoom.textContent = `Zur Detailansicht · Z${focus.zoom}`;
        zoom.addEventListener('click', zoomToScene);
        body.append(zoom);
    }
    const source = document.createElement('a');
    source.textContent = `Maddraxikon · ${scene.source}`;
    source.href = scene.url;
    source.target = '_blank';
    source.rel = 'noopener noreferrer';
    body.append(source);
    marker.bindPopup(body, { maxWidth: 280, maxHeight: Math.max(140, map.getSize().y - 115) });
    button.addEventListener('click', () => marker.togglePopup());
    marker.on('popupopen', () => {
        button.setAttribute('aria-expanded', 'true');
        title.focus({ preventScroll: true });
    });
    marker.on('popupclose', () => {
        button.setAttribute('aria-expanded', 'false');
        if (body.contains(document.activeElement)) button.focus({ preventScroll: true });
    });
}

function labelMarker(label, position, map, fog) {
    const { name, kind, width, height, size, spacing } = label;
    const text = document.createElement('span');
    if (label.wrapAfter) {
        const words = name.split(' ');
        text.append(words.slice(0, label.wrapAfter).join(' ') + ' ', document.createElement('br'), words.slice(label.wrapAfter).join(' '));
    } else {
        text.textContent = name;
    }
    text.style.fontSize = `${size}px`;
    text.style.letterSpacing = `${spacing ?? 0}px`;
    if (label.uppercase) text.style.textTransform = 'uppercase';
    if (label.elevation) {
        const elevation = document.createElement('small');
        elevation.textContent = label.elevation;
        text.append(elevation);
    }
    const action = label.focus || label.scene;
    const html = document.createElement(action ? 'button' : 'div');
    html.append(text);
    // Bei kleinen freigeschalteten Flächen wie Konrburg passt der Name erst
    // jenseits des Nebels. Die Linie endet am nächsten Rand der Beschriftung.
    if (kind === 'place') {
        const [x, y] = anchor(label);
        const dx = Math.max(0, Math.min(x, width)) - x;
        const dy = Math.max(0, Math.min(y, height)) - y;
        const distance = Math.hypot(dx, dy);
        if (distance > label.diameter + 5) {
            const leader = document.createElement('i');
            leader.className = 'place-leader';
            leader.style.left = x + 'px';
            leader.style.top = y + 'px';
            leader.style.width = distance + 'px';
            leader.style.transform = `rotate(${Math.atan2(dy, dx)}rad)`;
            html.append(leader);
        }
    }
    if (kind === 'peak' && label.diameter) {
        const dot = document.createElement('i');
        dot.className = label.volcano ? 'mountain-point volcano' : 'mountain-point';
        dot.style.left = `${label.anchorX}px`;
        dot.style.top = `${label.anchorY}px`;
        dot.style.width = dot.style.height = `${label.diameter}px`;
        html.append(dot);
    }
    const marker = L.marker(position, {
        pane: kind === 'place' ? 'place-names' : labelPane,
        interactive: kind === 'place',
        keyboard: false,
        icon: L.divIcon({
            className: `maddraxiversum-label maddraxiversum-label--${kind}` + (kind === 'place' ? ' place-' + label.type : ''),
            html,
            iconSize: [width, height],
            iconAnchor: anchor(label),
        }),
    });
    if (kind === 'place') marker.on('click', label.open);
    if (action) {
        html.type = 'button';
        bindScene(marker, html, label, map, fog);
    }
    return marker;
}

export function mountMapLabels(root, map, toggle, signal, fog = true) {
    const controls = toggle.closest('[data-map-controls]');
    if (!map.getPane(labelPane)) map.createPane(labelPane);
    if (!map.getPane('place-names')) map.createPane('place-names');
    const names = L.layerGroup().addTo(map);
    const ranges = L.layerGroup().addTo(map);
    const peaks = L.layerGroup().addTo(map);
    const cityNames = L.layerGroup().addTo(map);
    const layers = { range: ranges, peak: peaks, place: cityNames };
    const layerFor = label => layers[label.kind] ?? names;
    let cities = [];
    const catalogs = new Map();
    const requests = new Map();
    const markers = new Map();
    let url = fog ? root.dataset.labelsUrl : root.dataset.worldLabelsUrl;
    let frame;
    let routeGeometry;
    let openPlace;

    try {
        toggle.checked = localStorage.getItem(preference) !== 'off';
    } catch {
        toggle.checked = true;
    }

    function clear() {
        for (const layer of [names, ranges, peaks, cityNames]) layer.clearLayers();
        markers.clear();
    }

    function render() {
        frame = undefined;
        const catalog = catalogs.get(url);
        const zoom = map.getZoom();
        const labels = catalog?.levels?.[zoom] ?? [];
        if (!toggle.checked) return clear();

        const occupied = obstacles(root, controls);
        const shownNames = new Set([...root.querySelectorAll('.journey-name')].map(node => node.textContent));
        const size = map.getSize();
        const center = map.getCenter().lng;
        const routes = routeGeometry && {
            paths: routeGeometry.paths,
            offset: map.layerPointToContainerPoint(routeGeometry.origin),
        };
        const visible = new Set();
        for (const variants of cities) {
            if (!variants.length) continue;
            const position = [variants[0].lat, variants[0].lon];
            const point = map.latLngToContainerPoint(position);
            // Wenn alle freien Seiten eine Linie schneiden, liegt der Name vor der Linie.
            const fits = geometry => variants.find(label => reserve(point, label, size, occupied, 5, geometry));
            const label = fits(routes) ?? (routes && fits(null));
            if (!label) continue;
            visible.add(label);
            if (!markers.has(label)) markers.set(label, labelMarker(label, position).addTo(cityNames));
        }
        for (const entry of labels) {
            const label = entry.compact && size.x <= 640 ? entry.compact : entry;
            if (shownNames.has(label.name) || (label.place && label.place !== openPlace)) continue;
            // Auch mit Nebel liegt die Beringsee auf beiden Seiten des 180. Meridians.
            const fogged = url === root.dataset.labelsUrl;
            const lon = mapLongitude(label.lon, center, fogged);
            const position = [label.lat, lon];
            if (!reserve(map.latLngToContainerPoint(position), label, size, occupied, catalog.margin, routes)) continue;

            shownNames.add(label.name);
            visible.add(label);
            const marker = markers.get(label);
            if (!marker) {
                markers.set(label, labelMarker(label, position, map, fogged).addTo(layerFor(label)));
            } else if (marker.getLatLng().lng !== lon) {
                marker.setLatLng(position);
            }
        }
        for (const [label, marker] of markers) {
            if (!visible.has(label)) {
                layerFor(label).removeLayer(marker);
                markers.delete(label);
            }
        }

        // Auch Ersatzschriften müssen in das vom Server geprüfte Rechteck passen.
        for (const [label, marker] of markers) {
            const text = marker.getElement().querySelector('span');
            if (text.style.transform) continue;
            const scale = Math.min(1, (label.textWidth ?? label.width) / text.offsetWidth);
            const rotation = label.angle ? `rotate(${label.angle}deg) ` : '';
            text.style.transform = `${rotation}scaleX(${scale})`;
        }
    }

    function schedule() {
        if (toggle.checked && frame === undefined) frame = requestAnimationFrame(render);
    }

    function journeyChanged({ paths }) {
        // Nur beim Neuzeichnen der Routen hat das SVG einen neuen Ursprung.
        if (paths) {
            routeGeometry = paths.length ? { paths, origin: map.containerPointToLayerPoint([0, 0]) } : null;
        }
        schedule();
    }

    function markerChanged({ layer }) {
        if (layer instanceof L.Marker && layer.options.pane === 'markerPane') schedule();
    }

    function placesChanged({ entries }) {
        cities = entries.map(entry => entry.anchors.map(([anchorX, anchorY]) => ({ ...entry, anchorX, anchorY })));
        schedule();
    }

    async function request(requested) {
        try {
            const { data } = await http.get(requested, { signal });
            if (signal.aborted) return null;
            if (!data?.levels) throw new Error('Ungültiger Beschriftungskatalog.');
            // Pro Name gewinnt beim Zeichnen der erste vollständig sichtbare, freie Anker.
            const levels = Object.fromEntries(Object.entries(data.levels).map(([zoom, labels]) => [
                zoom, labels.flatMap(label => [label, ...(label.alternatives ?? [])]),
            ]));
            catalogs.set(requested, { ...data, levels });
            return catalogs.get(requested);
        } catch (error) {
            requests.delete(requested);
            if (!signal.aborted) console.error('Kartenbeschriftungen konnten nicht geladen werden.', error);
            return null;
        }
    }

    // Karte und Suche teilen sich je Ansicht eine Anfrage. Nach einem Fehler ist ein neuer Versuch möglich.
    function load() {
        if (!requests.has(url)) requests.set(url, request(url));
        return requests.get(url);
    }

    async function refresh() {
        clear();
        if (cities.length) schedule();
        if (!toggle.checked) return;
        const requested = url;
        if (await load() && requested === url) schedule();
    }

    toggle.addEventListener('change', () => {
        try {
            localStorage.setItem(preference, toggle.checked ? 'on' : 'off');
        } catch {
            // Bei gesperrtem Speicher gilt die Auswahl nur für die aktuelle Karte.
        }
        refresh();
    }, { signal });
    map.on('zoomstart', clear);
    function placePanelChanged({ place }) {
        openPlace = place;
        schedule();
    }

    map.on('move zoomend resize', schedule);
    map.on('journeychange', journeyChanged);
    map.on('placeschange', placesChanged);
    map.on('placepanelchange', placePanelChanged);
    map.on('feedbackchange searchchange', schedule);
    map.on('layeradd layerremove', markerChanged);
    document.fonts?.addEventListener('loadingdone', () => {
        clear();
        schedule();
    }, { signal });
    signal.addEventListener('abort', () => {
        cancelAnimationFrame(frame);
        map.off('zoomstart', clear);
        map.off('move zoomend resize', schedule);
        map.off('journeychange', journeyChanged);
        map.off('placeschange', placesChanged);
        map.off('placepanelchange', placePanelChanged);
        map.off('feedbackchange searchchange', schedule);
        map.off('layeradd layerremove', markerChanged);
        clear();
        root.parentElement?.querySelector('[data-polar-overview][open]')?.close();
        for (const layer of [names, ranges, peaks, cityNames]) layer.remove();
    }, { once: true });

    refresh();
    return {
        setFog(active) {
            url = active ? root.dataset.labelsUrl : root.dataset.worldLabelsUrl;
            refresh();
        },
        catalog: load,
    };
}
