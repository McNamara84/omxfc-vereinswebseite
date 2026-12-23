import L from 'leaflet';
import '../css/maddraxiversum-millan.css';
import { historicalWays, mountPlate, zueriRegion, zueriSections } from './maddraxiversum-zueri';
import { grids, pixels, positionZoom } from './maddraxiversum-millan-bounds';
import { coellenAction, coellenPaths, coellenRegion, coellenSections } from './maddraxiversum-coellen';
import { brysselsAtlas, brysselsPaths } from './maddraxiversum-bryssels';

const sections = {
    millan: ['Ruinenstadt', 'Die Verbotene Stadt', 'Zwischen der schwarzen Festung im Westen und dem hellen Domo liegt das verlassene Herz von Millan. Seit dem Brand hat sich der Wald die Gassen zurückerobert.', ['04', '01', '09']],
    umland: ['Ittalya', 'Ring der Dörfer', 'Sechzehn Gemeinden liegen in der fruchtbaren Ebene. Westlich des Olanya steht Sansiiro. Aus Montsaa im Nordosten brachten Händler Petroleum.', ['19', '21', '22']],
    sansiiro: ['Bauerndorf', 'Sansiiro', 'Neben dem zerfallenen Stadion liegen strohgedeckte Häuser hinter einem Erdwall. Über die Dächer ragt der alte Kran von Luigi Cravelli.', ['19a', '19f', '19c']],
};
const atlases = {
    bryssels: brysselsAtlas,
    millan: {
        name: 'Millan', sections,
        tabs: { umland: 'Umland', millan: 'Stadtkern', sansiiro: 'Sansiiro' },
        groups: [['Stadtkern und Olanya', 0, 12], ['Wald und Umland', 12, 24], ['Gebäude und Wege', 24, 36]],
        landmarks: ['01', '04', '19', '19f', '21'],
        priority: ['city', '01', '04', '19', '19a', '19f', '21', '07', '05', '03', '08', '19c', '15', '12'],
        center: [9.186389, 45.4625],
    },
    zueri: {
        name: 'Züri', sections: zueriSections, region: zueriRegion,
        tabs: { lake: 'Zürisee', zueri: 'Züri', temple: 'Tempel', village: 'Dorf' },
        groups: [['Stadt', 0, 13], ['See und Steppe', 13, 17], ['Tempel', 17, 24], ['Dorf', 24, 26]],
        landmarks: ['01', '14', '15', '17', '25'],
        priority: ['01', '14', '15', '25', '17', '16', '06', '02', '03'],
    },
    coellen: {
        name: 'Coellen', sections: coellenSections, region: coellenRegion,
        tabs: { rhein: 'Umland', coellen: 'Stadt', domviertel: 'Domviertel', westtor: 'Westtor', schaelsick: 'Schälsick' },
        groups: [['Stadt und Schälsick', 0, 16], ['Domviertel', 16, 26], ['Umland', 26, 30]],
        landmarks: ['01', '17', '18', '34'],
        priority: ['city', '12', '25', '31', '01', '17', '18', '06', '24', '03', '16', '05', '09', '34'],
        center: [6.956944, 50.938056],
    },
};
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

function pinsFor(places, atlas) {
    const targets = atlas.center ? [{ id: 'city', title: atlas.name, minZoom: 13, points: [atlas.center] }, ...places] : places;
    return targets.filter(place => place.points).flatMap(place => place.points.map((point, index) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'millan-pin';
        button.dataset.pin = place.id;
        const chip = document.createElement('span');
        const badge = document.createElement('b');
        const label = document.createElement('em');
        if (place.id === 'city') button.dataset.city = '';
        else badge.textContent = atlas === atlases.millan ? place.id.replace(/^0/, '') : place.id;
        if (place.underground) button.dataset.underground = '';
        if (atlas.landmarks.includes(place.id)) button.dataset.landmark = '';
        label.textContent = place.sites?.[index] ?? place.short ?? place.title;
        chip.append(badge, ' ', label);
        button.append(chip);
        const suffix = !place.sites && place.points.length > 1 ? `, Standort ${index + 1}` : '';
        const name = place.sites ? `${place.sites[index]}, ${place.title}`
            : place.short && !place.title.startsWith(place.short + ' ')
            ? `${place.short}, ${place.title}` : place.title;
        button.setAttribute('aria-label', place.id === 'city' ? atlas.name + ' erkunden' : `${badge.textContent} ${name}${suffix}`);
        const rank = atlas.priority.indexOf(place.id);
        return { button, label, place, index, point: toLatLng(point), order: rank < 0 ? 99 : rank };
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
    const plate = mountPlate(find('.atlas-plate'), signal);
    const feature = find('[data-feature]');
    const navigation = find('.millan-nav');
    const historyMenu = find('[data-routes]');
    const action = find('[data-coellen-action]');
    const chronology = find('.coellen-controls');
    const compass = find('.bryssels-compass');
    const preview = find('[data-distant] img');
    let catalog, pins, routes, selected, region, lastPin, grid, url, atlas, zueri, coellen, bryssels, year, manualSewer;

    function showPreview() {
        preview.hidden = false;
        preview.onerror = () => { preview.hidden = true; };
        preview.src = url.replace('__asset__', 'beljeq');
    }

    function configure() {
        const { name, tabs, groups } = atlas;
        navigation.querySelector('h2 span').textContent = name;
        navigation.setAttribute('aria-label', name + ' 2556');
        navigation.querySelectorAll('[data-region]').forEach(button => button.remove());
        for (const [key, title] of Object.entries(tabs)) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.region = key;
            button.textContent = title;
            if (key === 'kugeln') {
                button.setAttribute('aria-haspopup', 'dialog');
                button.setAttribute('aria-label', title);
            }
            find('[data-millan-back]').before(button);
        }
        mini.setAttribute('aria-label', zueri ? 'Übersicht · Ganzer Zürisee' : 'Übersicht · Zum Umland');
        const z11 = find('[data-level="11"]');
        if (z11) z11.hidden = atlas !== atlases.millan;
        compass.hidden = !bryssels;
        for (const button of ui.querySelectorAll('[data-distant]')) button.hidden = !bryssels;
        if (bryssels) showPreview();
        chronology.hidden = !coellen;
        year = '2556';
        manualSewer = false;
        navigation.querySelector('small').textContent = year;
        layers.history.closest('label').hidden = coellen || bryssels;
        find('[data-label-title]').textContent = coellen || bryssels ? 'Ortsnamen' : 'Beschriftungen';
        find('[data-sewer-key] span').textContent = coellen ? 'Kanäle · Verlauf frei ergänzt' : 'Kanäle und Snäkken · Verlauf ergänzt';
        const sewerLink = find('[data-sewer-key] button');
        sewerLink.textContent = coellen ? 'Zu den Kanaltreppen →' : 'Zur Einsturzgrube im Stadtkern →';
        sewerLink.dataset.locate = coellen ? '31' : '09';
        layers.sewer.closest('label').hidden = zueri || bryssels;
        find('[data-history-title]').textContent = zueri ? 'Historische Wege' : 'Historische Spuren';
        historyMenu.replaceChildren(...(catalog.routes ?? []).map(route => {
            const b = document.createElement('button');
            b.type = 'button';
            b.dataset.route = route.id;
            b.textContent = route.title;
            return b;
        }));
        index.querySelector('div').replaceChildren(...groups.map(([label, from, to]) => {
            const section = document.createElement('section');
            const title = document.createElement('h3');
            title.textContent = label;
            section.append(title, ...catalog.places.slice(from, to).map(place => placeLink(place, true)));
            return section;
        }));
        index.querySelector('small').textContent = catalog.places.length + ' Orte · 2556';
        directory.textContent = 'Alle ' + catalog.places.length + (coellen || bryssels ? ' Orte' : ' Schauplätze');
    }

    const byId = id => catalog.places.find(p => p.id === id);

    function showIndex(open) {
        index.hidden = !open;
        directory.setAttribute('aria-expanded', String(open));
        const button = find('[data-millan-back]');
        button.classList.toggle('is-index', open);
        button.textContent = open ? 'Zur Karte' : 'Zur Weltkarte';
        for (const element of [root, mini, compass, find('.millan-side'), find('.millan-zoom'), find('[data-map-feedback]')]) {
            if (element) element.inert = open;
        }
        if (open) {
            index.scrollTop = 0;
            index.querySelector('h2').focus({ preventScroll: true });
        }
    }

    function updateAction() {
        const next = coellen && coellenAction(region, selected, map.getZoom());
        action.hidden = !next;
        if (next) action.textContent = next.label;
        return next;
    }

    function story() {
        const [type, title, body, related] = atlas.sections[region];
        const route = zueri && selected && !selected.points;
        const category = selected?.year ? 'Chronik · ' + selected.year
            : coellen && selected === catalog.wall ? '35 · Historische Spur'
            : selected ? 'Ortsblatt / ' + selected.id : type;
        find('[data-millan-category]').textContent = route ? 'Historischer Weg · 2516' : category;
        close.hidden = !selected;
        find('[data-millan-level]').hidden = Boolean(selected);
        const site = selected?.sites?.[pins.find(pin => pin.button === lastPin)?.index];
        heading.textContent = site ?? selected?.title ?? title;
        find('[data-millan-body]').textContent = selected?.body ?? body;
        const note = find('[data-millan-note]');
        note.hidden = coellen || bryssels;
        note.textContent = selected ? (selected.note ?? '') + (selected.location === 'Vorschlag' ? ' Die Position ist angenähert.' : '')
            : 'Wähle eine Nummer auf der Karte, um den Ort zu erkunden.';
        const next = updateAction();
        find('[data-atlas-date]').hidden = !zueri || !selected || Boolean(route);
        const vault = selected ? selected.id === '01' : region === 'zueri';
        feature.hidden = !zueri || !(vault || (selected ? selected.id === '06' : region === 'lake'));
        feature.dataset.plate = vault ? 'vault' : 'lake';
        feature.textContent = vault ? 'Schnitt durch die Gruft' : 'Ganzen Zürisee anzeigen';
        if (bryssels) {
            feature.hidden = selected ? selected.id !== '01' : region !== 'bryssels';
            feature.dataset.plate = 'kugeln';
            feature.textContent = 'Kugeln ansehen';
        } else if (!feature.hidden && vault) {
            const thumbnail = document.createElement('img');
            thumbnail.alt = '';
            thumbnail.src = url.replace('__asset__', 'vorschau');
            thumbnail.onerror = () => { thumbnail.hidden = true; };
            feature.prepend(thumbnail);
        }
        const source = find('[data-millan-source]');
        source.hidden = !selected;
        source.textContent = selected ? [selected.source, selected.state].filter(Boolean).join(' · ') : '';
        const links = selected?.related ? selected.related.map(byId) : selected
            ? (selected.parent ? [byId(selected.parent)] : catalog.places.filter(p => p.parent === selected.id))
            : related.map(byId);
        const relatedLinks = coellen && !selected ? [] : links.filter(p => p.id !== next?.place);
        const sites = selected?.sites?.map((name, i) => {
            const button = placeLink({ id: selected.id, title: name });
            button.dataset.site = i;
            return button;
        }).filter(button => button.textContent !== site) ?? [];
        find('[data-millan-related]').replaceChildren(...sites, ...relatedLinks.map(p => placeLink(p)));
        find('[data-millan-sewer]').hidden = atlas !== atlases.millan || selected?.id !== '09' || layers.sewer.checked;
        find('[data-millan-dogs]').hidden = atlas !== atlases.millan || selected?.id !== '09' || !layers.sewer.checked;
        find(atlas === atlases.millan ? '.millan-side' : '.atlas-scroll').scrollTop = 0;
    }

    function drawPins() {
        const zoom = map.getZoom();
        const { x: width, y: height } = map.getSize();
        // The attribution wraps to two lines on phones. Leave room for it below the gate.
        const credits = bryssels ? root.querySelector('.leaflet-control-attribution')?.offsetHeight ?? 0 : 0;
        const occupied = [[0, 0, bryssels ? 107 : 52, 55], [width - 100, height - 79, width, height]];
        if (bryssels && window.matchMedia('(max-width: 900px)').matches) {
            occupied.push([width - 155, 0, width, 55]);
        }
        if (mini.offsetWidth) occupied.push([0, height - 165, 170, height]);
        const cities = find('[data-maddraxiversum-cities]')?.checked !== false;
        const ruins = cities && find('[data-place-filter=ruin]')?.checked !== false;
        const towns = cities && find('[data-place-filter=city]')?.checked !== false;
        const visible = [];
        for (const pin of pins) {
            const { place, point, button, label } = pin;
            const { x, y } = map.latLngToContainerPoint(point);
            const active = selected === place && lastPin === button;
            const show = coellen ? (place.id !== 'city' || zoom <= 14) && (!place.underground || layers.sewer.checked)
                : bryssels || zueri || (place.id === 'city' ? zoom <= 14 && ruins
                : !['15', '19', '20', '21'].includes(place.id) || towns);
            button.hidden = !(show && (active || zoom >= place.minZoom) && x >= 0 && y >= 0 && x <= width && y <= height);
            if (button.hidden) continue;
            label.hidden = !layers.labels.checked || (atlas === atlases.millan && place.id === '20');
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
            if (named.has(button.dataset.pin) && !bryssels) label.hidden = true;
            let placed = false;
            for (const w of label.hidden ? [44] : [Math.max(44, pin.width), 44]) {
                const cx = Math.max(w/2, Math.min(x, width - w/2));
                // Leave the illustrated door and the veranda visible as the drawing grows.
                const lift = zueri && ['01', '25'].includes(button.dataset.pin)
                    ? Math.min(height / 3, 92 * 2 ** (zoom - 15)) : 23;
                const cy = Math.max(22, Math.min(y - lift, height - 22 - credits));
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
        const current = atlas.region ? atlas.region(center, z)
            : z < 15 || positionZoom(center, 16, grid) < 16 ? 'umland'
            : center.lng < 9.147 ? 'sansiiro' : 'millan';
        if (region !== current) {
            region = current;
            if (!selected) story();
        }
        for (const button of ui.querySelectorAll('[data-region]')) button.setAttribute('aria-current', String((region === 'steppe' ? 'lake' : region) === button.dataset.region));
        for (const button of ui.querySelectorAll('[data-level]')) {
            const level = Number(button.dataset.level);
            button.setAttribute('aria-current', String(z === level));
            button.disabled = level > positionZoom(center, grid.max, grid);
        }
        find('[data-step="1"]').disabled = z >= positionZoom(center, grid.max, grid);
        find('[data-millan-level]').textContent = 'Z' + z + '   /   2556';
        find('[data-history-key]').hidden = atlas !== atlases.millan || !layers.history.checked;
        historyMenu.hidden = !zueri || !layers.history.checked;
        find('[data-sewer-key]').hidden = !layers.sewer.checked;
        routes?.remove();
        if (coellen) {
            updateAction();
            navigation.querySelector('small').textContent = year;
            find('[data-ring]').hidden = year !== '2549';
            for (const button of chronology.querySelectorAll('[data-year]')) {
                button.setAttribute('aria-pressed', String(button.dataset.year === year));
            }
        }
        routes = bryssels ? brysselsPaths(map, catalog, selected, choose)
            : coellen ? coellenPaths(map, catalog, year, layers.sewer.checked, choose) : zueri
            ? (layers.history.checked ? historicalWays(map, catalog, choose) : null)
            : paths(map, catalog.lines, layers.history.checked, layers.sewer.checked);
        drawPins();
        position();
    }

    function choose(place, pin, site = 0) {
        showIndex(false);
        if (bryssels && place.position) {
            directory.focus({ preventScroll: true });
            return plate.open('beljeq', catalog, url, null, place.id);
        }
        selected = place;
        if (place.underground) manualSewer = layers.sewer.checked = true;
        lastPin = pin ?? pins.find(p => p.place === place && p.index === site)?.button;
        if (place.points && (!pin || (atlas !== atlases.millan && map.getZoom() < 15 && place.zoom >= 15))) {
            const point = pins.find(p => p.button === lastPin)?.point ?? toLatLng(place.points[site]);
            move(point, place.zoom);
        }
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

    function openPlate(vault) {
        if (vault && !selected) {
            choose(byId('01'), pins.find(p => p.place.id === '01')?.button);
            feature.focus({ preventScroll: true });
        }
        plate.open(vault ? 'gruft' : 'see', catalog, url, id => choose(byId(id)));
    }

    function showYear(value) {
        const event = catalog.events.find(item => item.year === value);
        year = value;
        const underground = year === '2550' || year === '2551';
        layers.sewer.checked = manualSewer || underground;
        if (underground) move(toLatLng(byId(event.related[0]).points[0]), 16);
        else jump(event.target);
        choose(event);
        if (year === '2549') plate.open('ring', catalog, url, id => choose(byId(id)));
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
        if (button.dataset.pin === 'city') go(coellen ? 'coellen' : 'millan');
        else choose(byId(button.dataset.pin), button);
    }, { signal });
    ui.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || !catalog) return;
        const { region: destination, step, level, locate } = button.dataset;
        if (bryssels) {
            if (button.hasAttribute('data-distant')) return plate.open('beljeq', catalog, url);
            if (destination === 'kugeln' || button === feature) {
                showIndex(false);
                return plate.open('kugeln', catalog, url);
            }
        }
        if (coellen) {
            if (button.dataset.year) return showYear(button.dataset.year);
            if (button.matches('[data-hall],[data-mobile-hall]')) return plate.open('saal', catalog, url);
            if (button.hasAttribute('data-ring')) return plate.open('ring', catalog, url, id => choose(byId(id)));
            if (button === action) {
                const next = coellenAction(region, selected, map.getZoom());
                if (next.place) return choose(byId(next.place));
                if (next.center) return move(next.center, next.zoom);
                return go(next.region);
            }
            if (button === mini) return go('rhein');
        }
        if (button === mini && zueri) return openPlate(false);
        if (button === feature) return openPlate(feature.dataset.plate === 'vault');
        if (button.dataset.route) return choose(catalog.routes.find(r => r.id === button.dataset.route));
        if (destination || button === mini) go(destination ?? 'umland');
        if (destination === 'lake' && catalog) openPlate(false);
        if (step || level) move(map.getCenter(), level ? Number(level) : map.getZoom() + Number(step));
        if (locate) choose(byId(locate), null, Number(button.dataset.site ?? 0));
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
        if (coellen && event.target === layers.sewer) manualSewer = layers.sewer.checked;
        if (event.target === layers.fog) {
            worldFog.click();
            layers.fog.checked = worldFog.checked;
        } else if (event.target === layers.labels) {
            worldLabels.checked = layers.labels.checked;
            worldLabels.dispatchEvent(new Event('change'));
        }
        if (zueri && selected && !selected.points && !layers.history.checked) dismiss();
        else if (coellen && selected?.underground && !layers.sewer.checked) dismiss();
        else if (atlas === atlases.millan && selected?.id === '09') story();
        render();
    }, { signal });

    function hide() {
        if (!catalog) return;
        showIndex(false);
        plate.close();
        preview.removeAttribute('src');
        feature.replaceChildren();
        historyMenu.replaceChildren();
        index.querySelector('div').replaceChildren();
        find('[data-millan-related]').replaceChildren();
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
        show(data, image, city, assetUrl) {
            catalog = data;
            grid = grids[city];
            atlas = atlases[city];
            coellen = city === 'coellen';
            zueri = city === 'zueri';
            bryssels = city === 'bryssels';
            url = assetUrl;
            configure();
            layers.labels.checked = worldLabels.checked;
            layers.history.checked = layers.sewer.checked = false;
            if (layers.fog) layers.fog.checked = worldFog.checked;
            pins = pinsFor(data.places, atlas);
            markers.replaceChildren(...pins.map(p => p.button));
            root.append(markers);
            mini.style.backgroundImage = `url("${image}")`;
            const [, x, y, right, bottom] = grid.country;
            const [west, north, east, south] = pixels(grid.overview, grid.country[0]);
            mini.style.backgroundSize = `${100 * (east-west) / (256 * (right-x))}% ${100 * (south-north) / (256 * (bottom-y))}%`;
            // The country can sit off-centre in the larger drag buffer.
            const offset = (start, end, min, max) => 100 * (256 * start - min) / (max - min - 256 * (end - start));
            mini.style.backgroundPosition = `${offset(x, right, west, east)}% ${offset(y, bottom, north, south)}%`;
            shell.setAttribute('data-millan-active', city);
            ui.hidden = false;
            find('[data-millan-scale]').append(scaleNode);
            map.on('move', position);
            map.on('movestart', conceal);
            map.on('moveend', render);
        },
        fog(active, image, assetUrl) {
            if (assetUrl) {
                url = assetUrl;
                if (bryssels) showPreview();
                story();
            }
            if (layers.fog) layers.fog.checked = active;
            if (image) mini.style.backgroundImage = `url("${image}")`;
        },
        locate(id) { choose(byId(id)); },
        hide,
    };
}
