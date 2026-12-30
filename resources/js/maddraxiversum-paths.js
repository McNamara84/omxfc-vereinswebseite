import L from 'leaflet';

const colors = { both: '#ffd270', matt: '#58e4f6', aruula: '#ff88ab', other: '#e5e3d8' };
const dashes = { foot: [0.05, 6.6], ride: [4.2, 6.2], air: [14, 9], sub: [7, 6, 0.05, 6, 0.05, 6] };
const widths = { foot: 3.9, ride: 3.7, land: 3.8, rail: 2.3, sea: 3.25, mixed: 2.7 };
const ink = '#0d2939';
const ns = 'http://www.w3.org/2000/svg';
const hitWidth = 14;

export function journeyNumber(book) {
    const number = document.createElement('span');
    number.className = 'journey-number';
    number.style.borderColor = colors[book.who];
    number.textContent = book.number;
    return number;
}

// Abstände in Bildschirm-Pixeln halten Wellen und Schwellen beim Zoomen lesbar.
function measure(points) {
    const distances = [0];
    for (let i = 1; i < points.length; i++) {
        distances.push(distances[i - 1] + points[i].distanceTo(points[i - 1]));
    }
    const length = distances.at(-1);
    function at(distance) {
        if (distance <= 0) return points[0];
        if (distance >= length) return points.at(-1);
        const i = distances.findIndex(value => value >= distance);
        const t = (distance - distances[i - 1]) / (distances[i] - distances[i - 1]);
        return points[i - 1].add(points[i].subtract(points[i - 1]).multiplyBy(t));
    }
    function offset(distance, amount) {
        const direction = at(distance + 2).subtract(at(distance - 2));
        const normal = L.point(-direction.y, direction.x);
        return at(distance).add(normal.multiplyBy(amount / (Math.hypot(normal.x, normal.y) || 1)));
    }
    return { length, at, offset };
}

// Die Weltkarte wiederholt sich. An der Datumsgrenze muss jeder Wegpunkt
// in der zum vorherigen Punkt nächstgelegenen Weltkopie liegen.
export function unwrapPath(path, longitude = path[0]?.[1]) {
    return path.map(([lat, lon]) => {
        longitude = lon + 360 * Math.round((longitude - lon) / 360);
        return [lat, longitude];
    });
}

// Beim Einpassen und Zeichnen dieselbe freie Kartenfläche verwenden.
// Sonst springt das Ende der Weltreise in die Weltkopie hinter den Filtern.
export function journeyPadding({ x, y }) {
    const mobile = x < 780;
    return {
        paddingTopLeft: [40, Math.min(mobile ? 146 : 52, y / 4)],
        paddingBottomRight: [mobile ? 40 : Math.min(342, x / 3), Math.min(mobile ? 176 : 130, y / 3)],
    };
}

function projectJourneys(map, size, { legs, books }) {
    const { paddingTopLeft, paddingBottomRight } = journeyPadding(size);
    const centerX = (size.x + paddingTopLeft[0] - paddingBottomRight[0]) / 2;
    const center = map.containerPointToLatLng([centerX, size.y / 2]).lng;
    const project = path => unwrapPath(path, center).map(point => map.latLngToContainerPoint(point));
    const routes = legs.map(leg => ({ leg, points: project(leg.path) }));
    const locations = books.filter(book => book.point).map(book => ({ book, points: project([book.point]) }));

    // Solange alle Etappen in dieselbe Weltkopie passen, genügt eine Darstellung.
    // Endet ein Weg jenseits ihres Randes, beginnt der Anschluss auf der anderen Seite.
    const width = map.getPixelWorldBounds().getSize().x;
    if (!routes.some(({ points }) => points.some(p => Math.abs(p.x - centerX) >= width / 2))) {
        return { routes, locations };
    }

    // Am Übergang alle sichtbaren Kopien zeichnen, auch bei mehr als einer Welt im Bild.
    function copies(item) {
        const { min, max } = L.bounds(item.points);
        const first = Math.ceil(-max.x / width);
        const last = Math.floor((size.x - min.x) / width);
        const visible = [];
        for (let i = first; i <= last; i++) {
            visible.push(i === 0 ? item : { ...item, points: item.points.map(p => p.add([i * width, 0])) });
        }
        return visible;
    }
    return { routes: routes.flatMap(copies), locations: locations.flatMap(copies) };
}

export function journeyPosition(map, item, zoom) {
    const points = unwrapPath(item.point ? [item.point] : item.path, map.getCenter().lng);
    if (item.point) return map.project(points[0], zoom).add(item.offset ?? [0, 0]);
    const route = measure(points.map(point => map.project(point, zoom)));
    return route.at(route.length / 2);
}

// Gleiche Start- und Zielorte bleiben erhalten, auch wenn zwei Reisen
// zur Unterscheidung in der gemeinsamen Ansicht nebeneinander verlaufen.
function separate(points, offset) {
    if (!offset) return points;
    const start = points[0];
    const end = points.at(-1);
    const delta = end.subtract(start);
    const length = start.distanceTo(end);
    if (!length) return points;
    const shift = L.point(-delta.y, delta.x).multiplyBy(offset / length);
    const middle = points.length > 2 ? points.slice(1, -1)
        : [start.add(delta.multiplyBy(0.15)), start.add(delta.multiplyBy(0.85))];
    return [start, ...middle.map(point => point.add(shift)), end];
}

function line(points) {
    return 'M' + points.map(p => p.x.toFixed(1) + ' ' + p.y.toFixed(1)).join('L');
}

function shape({ length, offset }, base, mode, scale) {
    if (mode === 'sea' && length > 4) {
        const count = 10 * Math.max(1, Math.round(length / (16 * scale)));
        return line(Array.from({ length: count + 1 }, (_, i) =>
            offset(i * length / count, Math.sin(i * Math.PI / 5) * Math.min(1.86 * scale, length / 6))));
    }
    if (mode === 'rail') {
        const count = Math.max(1, Math.floor(length / (8 * scale)));
        for (let i = 0; i < count; i++) {
            const distance = (i + 0.5) * length / count;
            base += line([offset(distance, 3.8 * scale), offset(distance, -3.8 * scale)]);
        }
    }
    return base;
}

// Auf Z12 kann eine einzige Seereise mehrere hunderttausend Pixel lang sein.
// Wellen und Schwellen nur im Kartenausschnitt mit etwas Platz zum Verschieben zeichnen.
function detailShape(points, bounds, mode, scale) {
    const parts = [];
    for (let i = 1; i < points.length; i++) {
        const segment = L.LineUtil.clipSegment(points[i - 1], points[i], bounds);
        if (!segment) continue;
        const previous = parts.at(-1);
        if (previous?.at(-1).equals(segment[0])) previous.push(segment[1]);
        else parts.push(segment);
    }
    return parts.map(part => shape(measure(part), line(part), mode, scale)).join('');
}

function stroke(svg, path, color, width) {
    const element = document.createElementNS(ns, 'path');
    element.setAttribute('d', path);
    element.setAttribute('stroke', color);
    element.setAttribute('stroke-width', width);
    svg.append(element);
    return element;
}

function buttonAt(p, title, action) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'journey-marker';
    button.style.left = p.x + 'px';
    button.style.top = p.y + 'px';
    button.title = title;
    button.setAttribute('aria-label', title);
    button.addEventListener('click', action);
    return button;
}

// Die tatsächliche Position bleibt als Punkt mit Verbindungslinie sichtbar,
// wenn mehrere Romane am selben Ort spielen oder nur wenige Pixel trennen.
function placement(occupied) {
    return (p, width, height) => {
        const box = { x: p.x, y: p.y, w: width / 2 + 2, h: height / 2 + 2 };
        if (occupied.some(b => Math.abs(b.x - p.x) < b.w + box.w && Math.abs(b.y - p.y) < b.h + box.h)) return false;
        occupied.push(box);
        return true;
    };
}

function markerPosition(anchor, reserve, zoom, selected, book) {
    const max = zoom >= 5 ? 3 : zoom >= 3 ? 2 : 0;
    const size = selected ? 36 : 26;
    const offset = zoom === 3 ? book.atlas : zoom >= 5 ? book.offset : null;
    if (offset) {
        const preferred = anchor.add(offset);
        if (reserve(preferred, size, size)) return preferred;
    }
    if (reserve(anchor, size, size)) return anchor;
    for (let ring = 1; ring <= max; ring++) {
        for (let i = 0; i < 8 * ring; i++) {
            const angle = Math.PI * (i / (4 * ring) + 0.125);
            const p = anchor.add(L.point(Math.cos(angle), Math.sin(angle)).multiplyBy(ring * 39)).round();
            if (reserve(p, size, size)) return p;
        }
    }
    return null;
}

function addPlace(marker, p, name, reserve) {
    // Bei ausgewählten Romanen berühren sich die Prüfrechtecke genau.
    // Ganze Pixel verhindern, dass Rundungsfehler beide Seiten sperren.
    const width = Math.ceil(name.length * 7.6 + 6);
    for (const [x, y] of [[22 + width / 2, 0], [-22 - width / 2, 0], [0, 29], [0, -29], [-width / 2, 30], [width / 2, 30]]) {
        if (!reserve(p.add([x, y]), width, 18)) continue;
        const label = document.createElement('span');
        label.className = 'journey-name';
        label.style.left = 'calc(50% + ' + x + 'px)';
        label.style.top = 'calc(50% + ' + y + 'px)';
        label.textContent = name;
        marker.append(label);
        return true;
    }
    return false;
}

export function createJourneyLayer(map, icons, select, chooseStages, signal) {
    const pane = map.createPane('journeys');
    const overlay = document.createElement('div');
    pane.append(overlay);
    L.DomEvent.disableClickPropagation(overlay);
    let state;
    let cities = [];
    let cityNames = new Set();

    function draw() {
        overlay.replaceChildren();
        overlay.hidden = !state || map.getZoom() > 12;
        if (overlay.hidden) return;
        const { selected, transport, figure } = state;
        const zoom = map.getZoom();
        const scale = zoom >= 5 ? 1 : zoom >= 3 ? 0.8 : 0.6;
        const size = map.getSize();
        const { routes, locations } = projectJourneys(map, size, state);
        L.DomUtil.setPosition(overlay, map.containerPointToLayerPoint([0, 0]));
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('width', size.x);
        svg.setAttribute('height', size.y);
        svg.setAttribute('aria-hidden', 'true');
        overlay.append(svg);
        const badges = [];
        const hits = [];
        const paths = [];
        const detailBounds = zoom > 6 && L.bounds([-256, -256], size.add([256, 256]));
        const occupied = [];
        const reserve = placement(occupied);
        // Stadt und Roman dürfen am selben Anker liegen. Die Nummer weicht aus.
        for (const city of cities) {
            reserve(map.latLngToContainerPoint([city.lat, city.lon]), city.diameter, city.diameter);
        }
        for (const { leg, points: projected } of routes) {
            const points = separate(projected, figure === 'both' && leg.offset ? leg.offset * scale : 0);
            const route = measure(points);
            if (!route.length) continue;
            paths.push(points);
            const mode = transport && zoom >= 3 ? (leg.modes?.[figure] ?? leg.mode) : 'plain';
            const base = line(points);
            stroke(svg, base, ink, 6.9 * scale);
            const geometry = detailBounds && (mode === 'sea' || mode === 'rail')
                ? detailShape(points, detailBounds, mode, scale)
                : shape(route, base, mode, scale);
            const path = stroke(svg, geometry, colors[leg.who], (widths[mode] ?? 3.5) * scale ** 0.6);
            const pattern = leg.estimated ? [7, 5] : dashes[mode];
            if (pattern) path.setAttribute('stroke-dasharray', pattern.map(v => v * scale).join(' '));
            if (mode === 'mixed') path.setAttribute('opacity', leg.estimated ? 0.87 : 0.66);
            if (!leg.book) continue;
            const target = stroke(svg, base, 'transparent', hitWidth);
            target.classList.add('journey-hit');
            hits.push({ target, leg, points });
            const roomForBadge = route.length >= (zoom >= 6 ? 26 : 54);
            if (leg.estimated || (transport && zoom >= 5 && roomForBadge && mode !== 'mixed')) {
                badges.push({ route, leg, mode });
            }
        }

        // Hin- und Rückwege können deckungsgleich sein. Alle Treffer in Reiserichtung anbieten.
        svg.addEventListener('click', event => {
            if (!event.target.classList.contains('journey-hit')) return;
            const bounds = svg.getBoundingClientRect();
            const click = L.point(event.clientX - bounds.left, event.clientY - bounds.top);
            const matches = hits.filter(({ target, points }) => target === event.target || points.some((end, i) =>
                i > 0 && L.LineUtil.pointToSegmentDistance(click, points[i - 1], end) <= hitWidth / 2));
            if (matches.length === 1) select(matches[0].leg);
            else chooseStages(matches.map(hit => hit.leg));
        });

        const places = [];
        const priority = ({ book }) => book.number === selected ? 0 : book.who === 'other' ? 2 : 1;
        for (const { book, points: [anchor] } of locations.sort((a, b) => priority(a) - priority(b))) {
            const active = selected === book.number;
            if (zoom <= 3 && !active && !book.atlas) continue;
            const p = markerPosition(anchor, reserve, zoom, active, book);
            if (!p) continue;
            if (!p.equals(anchor)) {
                stroke(svg, line([anchor, p]), ink, 3);
                stroke(svg, line([anchor, p]), colors[book.who], 1.3);
                stroke(svg, line([anchor, anchor]), colors[book.who], 5);
            }
            const marker = buttonAt(p, 'MX ' + book.number + ' · ' + book.title + ' · ' + book.place, () => select(book));
            if (p.x < 0 || p.y < 0 || p.x > size.x || p.y > size.y) marker.tabIndex = -1;
            marker.dataset.novel = book.number;
            marker.setAttribute('aria-pressed', String(active));
            marker.append(journeyNumber(book));
            overlay.append(marker);
            if (active || zoom >= book.labelZoom) {
                places.push({ marker, p, book });
            }
        }
        const root = map.getContainer();
        const origin = root.getBoundingClientRect();
        for (const control of root.parentElement.querySelectorAll('.journey-panel:not([hidden]), .leaflet-control')) {
            const box = control.getBoundingClientRect();
            if (!box.width) continue;
            occupied.push({ x: box.left - origin.left + box.width / 2, y: box.top - origin.top + box.height / 2,
                w: box.width / 2, h: box.height / 2 });
        }
        const inView = (p, width, height) => p.x > width / 2 && p.y > height / 2
            && p.x < size.x - width / 2 && p.y < size.y - height / 2;
        const fits = (p, width, height) => inView(p, width, height) && reserve(p, width, height);
        // Lange Flussetappen haben tausende Stützpunkte. Nur nahe Wege segmentweise prüfen.
        const obstacles = paths.map(points => ({ points, bounds: L.bounds(points) }));
        const fitsBesideRoute = (point, width, height) => {
            if (!inView(point, width, height)) return false;
            const padding = [width / 2 + 5, height / 2 + 5];
            const area = L.bounds(point.subtract(padding), point.add(padding));
            return !obstacles.some(({ points, bounds }) => bounds.intersects(area)
                && points.some((end, i) => i && L.LineUtil.clipSegment(points[i - 1], end, area)))
                && reserve(point, width, height);
        };
        // Mehrere geschätzte Etappen desselben Romans teilen sich den Hinweis.
        // Die längste sichtbare Strecke bekommt Vorrang. Alle Wege bleiben anwählbar.
        const estimates = new Set();
        badges.sort((a, b) => (b.leg.estimated ? b.route.length : 0) - (a.leg.estimated ? a.route.length : 0));
        for (const { route, leg, mode } of badges) {
            if (leg.estimated) {
                if (estimates.has(leg.book)) continue;
                const p = [0.5, 0.35, 0.65, 0.2, 0.8].flatMap(t =>
                    [-32, 32, -52, 52].map(y => route.at(t * route.length).add([0, y])))
                    .find(point => fitsBesideRoute(point, 147, 34));
                if (p) {
                    estimates.add(leg.book);
                    const note = buttonAt(p, leg.tag + ' · ' + leg.title + ' · geschätzt', () => select(leg));
                    note.classList.add('journey-estimate');
                    const tag = document.createElement('span');
                    tag.textContent = leg.tag;
                    note.append(tag, 'geschätzt');
                    overlay.append(note);
                }
                continue;
            }
            const solo = leg.who !== 'both';
            const p = [0.5, 0.35, 0.65, 0.2, 0.8, 0.12, 0.88, 0.25, 0.75].map(t => route.at(t * route.length))
                .find(point => fits(point, solo ? 42 : 22, 22));
            if (!p) continue;
            const badge = buttonAt(p, leg.tag + ' · ' + leg.title + ' · ' + leg.place, () => select(leg));
            badge.classList.add('journey-badge');
            const icon = document.createElement('img');
            icon.src = icons + '/' + mode + '-map.svg';
            icon.width = icon.height = mode === 'sub' ? 16 : 17;
            icon.alt = '';
            badge.append(icon);
            if (solo) {
                const initial = document.createElement('span');
                initial.textContent = leg.who === 'matt' ? 'M' : 'A';
                initial.style.color = colors[leg.who];
                badge.append(initial);
            }
            overlay.append(badge);
        }
        const named = new Set(cityNames);
        for (const { marker, p, book } of places) {
            const name = book.label ?? book.place;
            if (named.has(book.place) || named.has(name)) continue;
            if (addPlace(marker, p, name, fitsBesideRoute)) named.add(name);
        }
        map.fire('journeychange', { paths });
    }

    const hide = () => { overlay.hidden = true; };
    function placesChanged({ entries, reservedNames }) {
        cities = entries;
        cityNames = reservedNames;
        draw();
    }
    map.on('placeschange', placesChanged);
    map.on('zoomstart', hide);
    map.on('moveend', draw);
    signal.addEventListener('abort', () => {
        map.off('zoomstart', hide);
        map.off('moveend', draw);
        map.off('placeschange', placesChanged);
        L.DomEvent.off(overlay);
        pane.remove();
    }, { once: true });
    return data => {
        state = data;
        draw();
        if (!state) map.fire('journeychange', { paths: [] });
    };
}
