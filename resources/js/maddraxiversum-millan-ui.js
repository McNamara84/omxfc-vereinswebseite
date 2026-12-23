import L from 'leaflet';
import '../css/maddraxiversum-millan.css';
import grid from '../maps/maddraxiversum/millan/bounds.json';
import { pixels, positionZoom } from './maddraxiversum-millan-bounds';

const sections = {
    millan: ['Ruinenstadt', 'Die Verbotene Stadt', 'Zwischen der schwarzen Festung im Westen und dem hellen Domo liegt das verlassene Herz von Millan. Seit dem Brand hat sich der Wald die Gassen zurückerobert.', ['04', '01', '09']],
    umland: ['Ittalya', 'Ring der Dörfer', 'Sechzehn Gemeinden liegen in der fruchtbaren Ebene. Westlich des Olanya steht Sansiiro. Aus Montsaa im Nordosten brachten Händler Petroleum.', ['19', '21', '22']],
    sansiiro: ['Bauerndorf', 'Sansiiro', 'Neben dem zerfallenen Stadion liegen strohgedeckte Häuser hinter einem Erdwall. Über die Dächer ragt der alte Kran von Luigi Cravelli.', ['19a', '19f', '19c']],
};
const priority = ['city', '01', '04', '19', '19a', '19f', '21', '07', '05', '03', '08', '19c', '15', '12'];
const toLatLng = ([lng, lat]) => L.latLng(lat, lng);

function placeLink(place, numbered = false) {
    const button = document.createElement('button');
    button.type = 'button';
    button.dataset.locate = place.id;
    if (numbered) {
        const badge = document.createElement('b');
        badge.textContent = place.id;
        button.append(badge);
    }
    button.append(place.title);
    return button;
}

function pinsFor(places) {
    const targets = [{ id: 'city', title: 'Millan', minZoom: 13, points: [[9.186389, 45.4625]] }, ...places];
    return targets.flatMap(place => place.points.map((point, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'millan-pin';
        button.dataset.pin = place.id;
        const chip = document.createElement('span');
        const badge = document.createElement('b');
        const label = document.createElement('em');
        if (place.id === 'city') button.dataset.city = '';
        else badge.textContent = place.id.replace(/^0/, '');
        if (['01', '04', '19', '19f', '21'].includes(place.id)) button.dataset.landmark = '';
        label.textContent = place.short ?? place.title;
        chip.append(badge, ' ', label);
        button.append(chip);
        const suffix = place.points.length > 1 ? `, Standort ${index + 1}` : '';
        const name = place.short && !place.title.startsWith(place.short + ' ')
            ? `${place.short}, ${place.title}` : place.title;
        button.setAttribute('aria-label', place.id === 'city' ? 'Millan erkunden' : `${badge.textContent} ${name}${suffix}`);
        const rank = priority.indexOf(place.id);
        return { button, label, place, point: toLatLng(point), order: rank < 0 ? 99 : rank };
    })).sort((a, b) => a.order - b.order);
}

function paths(map, lines, history, sewer) {
    const group = L.layerGroup().addTo(map);
    function line(name, color, dashArray, direction = false) {
        const points = lines[name].map(toLatLng);
        const options = { interactive: false, lineCap: 'round', lineJoin: 'round' };
        L.polyline(points, { ...options, color: '#112c38', weight: 6, opacity: .8 }).addTo(group);
        L.polyline(points, { ...options, color, weight: 3.5, dashArray }).addTo(group);
        if (!direction) return;
        const z = map.getZoom();
        const arrow = map.project(points.at(-2), z);
        const delta = map.project(points.at(-1), z).subtract(arrow);
        const angle = Math.atan2(delta.y, delta.x);
        const wing = a => map.unproject(arrow.subtract([10 * Math.cos(a), 10 * Math.sin(a)]), z);
        L.polyline([wing(angle - .6), points.at(-2), wing(angle + .6)], { ...options, color, weight: 4 }).addTo(group);
    }
    line('ford', '#efce87', '4 6');
    if (history) {
        line('motorbike', '#ff985a', '14 7', true);
        line('attack', '#ff8399', '10 5 2 5', true);
        line('trade', '#e5b3ff', '2 7', true);
    }
    if (sewer && map.getZoom() >= 15) {
        line('sewer', '#77f2ed', '2 8');
        line('outfall', '#77f2ed', '2 8');
    }
    return group;
}

export function mountMillanUI(root, map, scale, { move, back, jump }, signal) {
    const shell = root.parentElement;
    const find = selector => shell.querySelector(selector);
    const ui = find('[data-millan]');
    const index = find('#millan-index');
    const directory = find('[data-millan-directory]');
    const close = find('[data-millan-close]');
    const heading = find('.millan-story h3');
    const mini = find('.millan-mini');
    const worldLabels = find('[data-maddraxiversum-labels]');
    const worldFog = find('[data-maddraxiversum-fog]');
    const layers = Object.fromEntries([...ui.querySelectorAll('[data-layer]')].map(input => [input.dataset.layer, input]));
    const markers = document.createElement('div');
    markers.className = 'millan-markers';
    L.DomEvent.disableClickPropagation(markers);
    const scaleNode = scale.getContainer();
    const scaleHome = scaleNode.parentElement;
    const scaleWidth = scale.options.maxWidth;
    let catalog, pins, routes, selected, region, lastPin;
    const byId = id => catalog.places.find(p => p.id === id);

    function showIndex(open) {
        index.hidden = !open;
        directory.setAttribute('aria-expanded', String(open));
        const button = find('[data-millan-back]');
        button.classList.toggle('is-index', open);
        button.textContent = open ? 'Zur Karte' : 'Zur Weltkarte';
        for (const element of [root, mini, find('.millan-side'), find('.millan-zoom'), find('[data-map-feedback]')]) {
            if (element) element.inert = open;
        }
        if (open) {
            index.scrollTop = 0;
            index.querySelector('h2').focus({ preventScroll: true });
        }
    }

    function story() {
        const [type, title, body, related] = sections[region];
        find('[data-millan-category]').textContent = selected ? 'Ortsblatt / ' + selected.id : type;
        close.hidden = !selected;
        find('[data-millan-level]').hidden = Boolean(selected);
        heading.textContent = selected?.title ?? title;
        find('[data-millan-body]').textContent = selected?.body ?? body;
        find('[data-millan-note]').textContent = selected
            ? selected.note + (selected.location === 'Vorschlag' ? ' Die Position ist angenähert.' : '')
            : 'Wähle eine Nummer auf der Karte, um den Ort zu erkunden.';
        const source = find('[data-millan-source]');
        source.hidden = !selected;
        source.textContent = selected ? selected.source + ' · ' + selected.state : '';
        const links = selected
            ? (selected.parent ? [byId(selected.parent)] : catalog.places.filter(p => p.parent === selected.id))
            : related.map(byId);
        find('[data-millan-related]').replaceChildren(...links.map(p => placeLink(p)));
        find('[data-millan-sewer]').hidden = selected?.id !== '09' || layers.sewer.checked;
        find('[data-millan-dogs]').hidden = selected?.id !== '09' || !layers.sewer.checked;
        find('.millan-side').scrollTop = 0;
    }

    function drawPins() {
        const zoom = map.getZoom();
        const { x: width, y: height } = map.getSize();
        const occupied = [[0, 0, 52, 50], [width - 100, height - 79, width, height]];
        if (mini.offsetWidth) occupied.push([0, height - 165, 170, height]);
        const cities = find('[data-maddraxiversum-cities]')?.checked !== false;
        const ruins = cities && find('[data-place-filter=ruin]')?.checked !== false;
        const towns = cities && find('[data-place-filter=city]')?.checked !== false;
        const visible = [];
        for (const pin of pins) {
            const { place, point, button, label } = pin;
            const { x, y } = map.latLngToContainerPoint(point);
            const active = selected === place && lastPin === button;
            const show = place.id === 'city' ? zoom <= 14 && ruins
                : !['15', '19', '20', '21'].includes(place.id) || towns;
            button.hidden = !(show && (active || zoom >= place.minZoom) && x >= 0 && y >= 0 && x <= width && y <= height);
            if (button.hidden) continue;
            label.hidden = !layers.labels.checked || place.id === '20';
            button.setAttribute('aria-pressed', String(active));
            const candidate = { button, label, x, y, active };
            if (active) visible.unshift(candidate);
            else visible.push(candidate);
        }
        // Measure once, then reserve complete hit areas before placing a less important label.
        for (const p of visible) p.width = p.button.offsetWidth;
        const named = new Set();
        for (const pin of visible) {
            const { button, label, x, y, active } = pin;
            if (named.has(button.dataset.pin)) label.hidden = true;
            let placed = false;
            for (const w of label.hidden ? [44] : [Math.max(44, pin.width), 44]) {
                const cx = Math.max(w/2, Math.min(x, width - w/2));
                const cy = Math.max(22, Math.min(y - 23, height - 22));
                const box = [cx - w/2, cy - 22, cx + w/2, cy + 22];
                if (!active && occupied.some(([l,t,r,b]) => l < box[2] && t < box[3] && r > box[0] && b > box[1])) continue;
                if (w < pin.width) label.hidden = true;
                button.style.left = cx + 'px';
                button.style.top = cy + 'px';
                occupied.push(box);
                if (!label.hidden) named.add(button.dataset.pin);
                placed = true;
                break;
            }
            button.hidden = !placed;
        }
    }

    function position() {
        if (!catalog) return;
        const zoom = map.getZoom();
        const [x0, y0, x1, y1] = pixels(grid.country, zoom);
        const box = map.getPixelBounds();
        const pct = number => (number * 100) + '%';
        Object.assign(mini.firstElementChild.style, {
            left: pct((box.min.x - x0) / (x1 - x0)), top: pct((box.min.y - y0) / (y1 - y0)),
            width: pct(map.getSize().x / (x1 - x0)), height: pct(map.getSize().y / (y1 - y0)),
        });
    }

    function render() {
        if (!catalog || map.getZoom() <= 12) return;
        const z = map.getZoom();
        const center = map.getCenter();
        const current = z < 15 || positionZoom(center, 16) < 16 ? 'umland'
            : center.lng < 9.147 ? 'sansiiro' : 'millan';
        if (region !== current) {
            region = current;
            if (!selected) story();
        }
        for (const button of ui.querySelectorAll('[data-region]')) button.setAttribute('aria-current', String(region === button.dataset.region));
        for (const button of ui.querySelectorAll('[data-level]')) {
            const level = Number(button.dataset.level);
            button.setAttribute('aria-current', String(z === level));
            button.disabled = level > positionZoom(center, grid.max);
        }
        find('[data-step="1"]').disabled = z === grid.max;
        find('[data-millan-level]').textContent = 'Z' + z + '   /   2556';
        find('[data-history-key]').hidden = !layers.history.checked;
        find('[data-sewer-key]').hidden = !layers.sewer.checked;
        routes?.remove();
        routes = paths(map, catalog.lines, layers.history.checked, layers.sewer.checked);
        drawPins();
        position();
    }

    function choose(place, pin) {
        showIndex(false);
        selected = place;
        lastPin = pin ?? pins.find(p => p.place === place)?.button;
        if (!pin) move(toLatLng(place.points[0]), place.zoom);
        story();
        render();
        heading.focus({ preventScroll: true });
    }

    function dismiss() {
        if (!index.hidden) {
            showIndex(false);
            directory.focus({ preventScroll: true });
        } else if (selected) {
            selected = null;
            story();
            render();
            (lastPin && !lastPin.hidden ? lastPin : directory).focus({ preventScroll: true });
        }
    }

    function go(name) {
        selected = null;
        showIndex(false);
        jump(name);
        story();
        root.focus({ preventScroll: true });
    }

    markers.addEventListener('click', event => {
        const button = event.target.closest('[data-pin]');
        if (!button) return;
        if (button.dataset.pin === 'city') go('millan');
        else choose(byId(button.dataset.pin), button);
    }, { signal });
    ui.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || !catalog) return;
        const { region, step, level, locate } = button.dataset;
        if (region || button === mini) go(region ?? 'umland');
        if (step || level) move(map.getCenter(), level ? Number(level) : map.getZoom() + Number(step));
        if (locate) choose(byId(locate));
        if (button === directory) showIndex(true);
        if (button === close) dismiss();
        if (button.hasAttribute('data-millan-back')) index.hidden ? back() : dismiss();
        if (button.hasAttribute('data-millan-sewer')) {
            layers.sewer.checked = true;
            story();
            render();
            heading.focus({ preventScroll: true });
        }
    }, { signal });
    shell.addEventListener('keydown', event => {
        if (catalog && event.key === 'Escape' && !event.target.closest('dialog,[data-map-feedback]') && !root.hasAttribute('data-picking')) dismiss();
    }, { signal });
    ui.addEventListener('change', event => {
        if (event.target === layers.fog) {
            worldFog.click();
            layers.fog.checked = worldFog.checked;
        } else if (event.target === layers.labels) {
            worldLabels.checked = layers.labels.checked;
            worldLabels.dispatchEvent(new Event('change'));
        }
        if (selected?.id === '09') story();
        render();
    }, { signal });

    function hide() {
        if (!catalog) return;
        showIndex(false);
        catalog = selected = region = lastPin = pins = null;
        map.off('move', position);
        map.off('moveend', render);
        map.off('movestart', conceal);
        markers.remove();
        markers.replaceChildren();
        routes?.remove();
        mini.style.backgroundImage = '';
        scaleHome.append(scaleNode);
        scale.options.maxWidth = scaleWidth;
        shell.removeAttribute('data-millan-active');
        ui.hidden = true;
    }
    function conceal() {
        scale.options.maxWidth = root.clientWidth < 500 ? 56 : 95;
        markers.hidden = true;
    }
    function reveal() { markers.hidden = false; }
    map.on('moveend', reveal);
    signal.addEventListener('abort', () => {
        hide();
        map.off('moveend', reveal);
        L.DomEvent.off(markers);
    }, { once: true });
    return {
        show(data, image) {
            catalog = data;
            layers.labels.checked = worldLabels.checked;
            layers.history.checked = layers.sewer.checked = false;
            if (layers.fog) layers.fog.checked = worldFog.checked;
            pins = pinsFor(data.places);
            markers.replaceChildren(...pins.map(p => p.button));
            root.append(markers);
            for (const [i, section] of [...index.querySelectorAll('section')].entries()) {
                section.replaceChildren(section.firstElementChild, ...data.places.slice(i*12, i*12+12).map(p => placeLink(p, true)));
            }
            mini.style.backgroundImage = `url("${image}")`;
            const [, x, y, right, bottom] = grid.country;
            const [west, north, east, south] = pixels(grid.overview, grid.country[0]);
            mini.style.backgroundSize = `${100 * (east-west) / (256 * (right-x))}% ${100 * (south-north) / (256 * (bottom-y))}%`;
            shell.setAttribute('data-millan-active', '');
            ui.hidden = false;
            find('[data-millan-scale]').append(scaleNode);
            map.on('move', position);
            map.on('movestart', conceal);
            map.on('moveend', render);
        },
        fog(active, image) {
            if (layers.fog) layers.fog.checked = active;
            if (image) mini.style.backgroundImage = `url("${image}")`;
        },
        montsaa() { choose(byId('21')); },
        hide,
    };
}
