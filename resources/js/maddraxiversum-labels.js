import L from 'leaflet';
import http from './http/client';
import '@fontsource/source-serif-4/latin-500-italic.css';
import '../css/maddraxiversum-labels.css';

const preference = 'omxfc.maddraxiversum.labels';
const labelPane = 'maddraxiversum-labels';

function obstacles(root, controls) {
    const origin = root.getBoundingClientRect();
    return [controls, ...root.querySelectorAll('.leaflet-control, .leaflet-marker-pane .leaflet-marker-icon, .journey-marker, .journey-name'),
        ...root.parentElement.querySelectorAll('.journey-overlay:not([hidden]), .journey-overview:not([hidden])')].map(element => {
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
    if (label.kind === 'peak') {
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
        if (routes && (label.kind === 'range' || label.kind === 'peak')) {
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

function labelMarker(label, position) {
    const { name, kind, width, height, size, spacing } = label;
    const text = document.createElement('span');
    text.textContent = name;
    text.style.fontSize = `${size}px`;
    text.style.letterSpacing = `${spacing}px`;
    if (label.elevation) {
        const elevation = document.createElement('small');
        elevation.textContent = label.elevation;
        text.append(elevation);
    }
    const html = document.createElement('div');
    html.append(text);
    if (kind === 'peak') {
        const dot = document.createElement('i');
        dot.className = label.volcano ? 'mountain-point volcano' : 'mountain-point';
        dot.style.left = `${label.anchorX}px`;
        dot.style.top = `${label.anchorY}px`;
        dot.style.width = dot.style.height = `${label.diameter}px`;
        html.append(dot);
    }
    return L.marker(position, {
        pane: labelPane,
        interactive: false,
        keyboard: false,
        icon: L.divIcon({
            className: `maddraxiversum-label maddraxiversum-label--${kind}`,
            html,
            iconSize: [width, height],
            iconAnchor: anchor(label),
        }),
    });
}

export function mountMapLabels(root, map, toggle, signal) {
    const controls = toggle.closest('[data-map-controls]');
    if (!map.getPane(labelPane)) map.createPane(labelPane);
    const names = L.layerGroup().addTo(map);
    const ranges = L.layerGroup().addTo(map);
    const peaks = L.layerGroup().addTo(map);
    const layerFor = label => label.kind === 'range' ? ranges : label.kind === 'peak' ? peaks : names;
    const catalogs = new Map();
    const loading = new Set();
    const markers = new Map();
    let url = root.dataset.labelsUrl;
    let frame;
    let routeGeometry;

    try {
        toggle.checked = localStorage.getItem(preference) !== 'off';
    } catch {
        toggle.checked = true;
    }

    function clear() {
        for (const layer of [names, ranges, peaks]) layer.clearLayers();
        markers.clear();
    }

    function render() {
        frame = undefined;
        const catalog = catalogs.get(url);
        const zoom = map.getZoom();
        const labels = catalog?.levels?.[zoom];
        if (!toggle.checked || !labels) return clear();

        const occupied = obstacles(root, controls);
        const places = new Set([...root.querySelectorAll('.journey-name')].map(node => node.textContent));
        const size = map.getSize();
        const center = map.getCenter().lng;
        const routes = routeGeometry && {
            paths: routeGeometry.paths,
            offset: map.layerPointToContainerPoint(routeGeometry.origin),
        };
        const visible = new Set();
        for (const entry of labels) {
            const label = entry.compact && size.x <= 640 ? entry.compact : entry;
            if ((label.kind === 'range' || label.kind === 'peak') && places.has(label.name)) continue;
            // Bei der umlaufenden Weltkarte nur die nächstgelegene Kopie beschriften.
            const lon = url === root.dataset.worldLabelsUrl
                ? label.lon + 360 * Math.round((center - label.lon) / 360)
                : label.lon;
            const position = [label.lat, lon];
            if (!reserve(map.latLngToContainerPoint(position), label, size, occupied, catalog.margin, routes)) continue;

            visible.add(label);
            const marker = markers.get(label);
            if (!marker) {
                markers.set(label, labelMarker(label, position).addTo(layerFor(label)));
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

    async function refresh() {
        clear();
        if (!toggle.checked || loading.has(url)) return;
        const requested = url;
        if (!catalogs.has(requested)) {
            loading.add(requested);
            try {
                const { data } = await http.get(requested, { signal });
                if (signal.aborted) return;
                if (!data?.levels) throw new Error('Ungültiger Beschriftungskatalog.');
                catalogs.set(requested, data);
            } catch (error) {
                if (!signal.aborted) console.error('Kartenbeschriftungen konnten nicht geladen werden.', error);
                return;
            } finally {
                loading.delete(requested);
            }
        }
        if (requested === url) schedule();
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
    map.on('move zoomend resize', schedule);
    map.on('journeychange', journeyChanged);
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
        map.off('layeradd layerremove', markerChanged);
        clear();
        for (const layer of [names, ranges, peaks]) layer.remove();
    }, { once: true });

    refresh();
    return fogActive => {
        url = fogActive ? root.dataset.labelsUrl : root.dataset.worldLabelsUrl;
        refresh();
    };
}
