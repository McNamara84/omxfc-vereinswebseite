import L from 'leaflet';
import http from './http/client';
import '@fontsource/source-serif-4/latin-500-italic.css';
import '../css/maddraxiversum-labels.css';

const preference = 'omxfc.maddraxiversum.labels';
const labelPane = 'maddraxiversum-labels';

function obstacles(root, controls) {
    const origin = root.getBoundingClientRect();
    return [controls, ...root.querySelectorAll('.leaflet-control, .journey-marker, .journey-name'),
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

function reserve(point, label, size, occupied, margin) {
    const left = point.x - Math.floor(label.width / 2);
    const top = point.y - Math.floor(label.height / 2);
    const right = left + label.width;
    const bottom = top + label.height;
    if (left < margin || top < margin || right + margin > size.x || bottom + margin > size.y) return false;
    if (occupied.some(box => right + margin > box.left && left - margin < box.right
        && bottom + margin > box.top && top - margin < box.bottom)) return false;

    occupied.push({ left, top, right, bottom });
    return true;
}

function labelMarker(label, position) {
    const { name, kind, width, height, size, spacing } = label;
    const text = document.createElement('span');
    text.textContent = name;
    text.style.fontSize = `${size}px`;
    text.style.letterSpacing = `${spacing}px`;
    return L.marker(position, {
        pane: labelPane,
        interactive: false,
        keyboard: false,
        icon: L.divIcon({
            className: `maddraxiversum-label maddraxiversum-label--${kind}`,
            html: text,
            iconSize: [width, height],
            iconAnchor: [Math.floor(width / 2), Math.floor(height / 2)],
        }),
    });
}

export function mountMapLabels(root, map, toggle, signal) {
    const controls = toggle.closest('[data-map-controls]');
    if (!map.getPane(labelPane)) map.createPane(labelPane);
    const layer = L.layerGroup().addTo(map);
    const catalogs = new Map();
    const loading = new Set();
    const markers = new Map();
    let url = root.dataset.labelsUrl;
    let frame;

    try {
        toggle.checked = localStorage.getItem(preference) !== 'off';
    } catch {
        toggle.checked = true;
    }

    function clear() {
        layer.clearLayers();
        markers.clear();
    }

    function render() {
        frame = undefined;
        const catalog = catalogs.get(url);
        const zoom = map.getZoom();
        const labels = catalog?.levels?.[zoom];
        if (!toggle.checked || !labels) return clear();

        const occupied = obstacles(root, controls);
        const size = map.getSize();
        const center = map.getCenter().lng;
        const visible = new Set();
        for (const label of labels) {
            // Bei der umlaufenden Weltkarte nur die nächstgelegene Kopie beschriften.
            const lon = url === root.dataset.worldLabelsUrl
                ? label.lon + 360 * Math.round((center - label.lon) / 360)
                : label.lon;
            const position = [label.lat, lon];
            if (!reserve(map.latLngToContainerPoint(position), label, size, occupied, catalog.margin)) continue;

            visible.add(label);
            const marker = markers.get(label);
            if (!marker) {
                markers.set(label, labelMarker(label, position).addTo(layer));
            } else if (marker.getLatLng().lng !== lon) {
                marker.setLatLng(position);
            }
        }
        for (const [label, marker] of markers) {
            if (!visible.has(label)) {
                layer.removeLayer(marker);
                markers.delete(label);
            }
        }

        // Auch Ersatzschriften müssen in das vom Server geprüfte Rechteck passen.
        for (const [label, marker] of markers) {
            const text = marker.getElement().firstElementChild;
            if (text.style.transform) continue;
            const scale = Math.min(1, label.width / text.offsetWidth);
            text.style.transform = `scaleX(${scale})`;
        }
    }

    function schedule() {
        if (toggle.checked && frame === undefined) frame = requestAnimationFrame(render);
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
    map.on('move zoomend resize journeychange', schedule);
    document.fonts?.addEventListener('loadingdone', () => {
        clear();
        schedule();
    }, { signal });
    signal.addEventListener('abort', () => {
        cancelAnimationFrame(frame);
        map.off('zoomstart', clear);
        map.off('move zoomend resize journeychange', schedule);
        clear();
        layer.remove();
    }, { once: true });

    refresh();
    return fogActive => {
        url = fogActive ? root.dataset.labelsUrl : root.dataset.worldLabelsUrl;
        refresh();
    };
}
