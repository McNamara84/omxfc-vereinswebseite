import L from 'leaflet';
import '../css/maddraxiversum-millan.css';
import { historicalWays, mountPlate, zueriRegion, zueriSections } from './maddraxiversum-zueri';
import { grids, pixels, positionZoom } from './maddraxiversum-millan-bounds';
import { coellenAction, coellenPaths, coellenRegion, coellenSections } from './maddraxiversum-coellen';
import { brysselsAtlas, brysselsPaths } from './maddraxiversum-bryssels';
import { landanAtlas, landanLocations, landanPinY } from './maddraxiversum-landan';
import { pariiAtlas, pariiBadge, pariiLocations, pariiPaths, pariiPin } from './maddraxiversum-parii';
import { inselnAtlas, inselnPaths, inselnPin } from './maddraxiversum-inseln';

const sections = {
    millan: ['Ruinenstadt', 'Die Verbotene Stadt', 'Zwischen der schwarzen Festung im Westen und dem hellen Domo liegt das verlassene Herz von Millan. Seit dem Brand hat sich der Wald die Gassen zurückerobert.', ['04', '01', '09']],
    umland: ['Ittalya', 'Ring der Dörfer', 'Sechzehn Gemeinden liegen in der fruchtbaren Ebene. Westlich des Olanya steht Sansiiro. Aus Montsaa im Nordosten brachten Händler Petroleum.', ['19', '21', '22']],
    sansiiro: ['Bauerndorf', 'Sansiiro', 'Neben dem zerfallenen Stadion liegen strohgedeckte Häuser hinter einem Erdwall. Über die Dächer ragt der alte Kran von Luigi Cravelli.', ['19a', '19f', '19c']],
};
const atlases = {
    inseln: inselnAtlas,
    parii: pariiAtlas,
    landan: landanAtlas,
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
        badge.textContent = place.number ?? place.id;
        button.append(badge);
    }
    button.append(numbered && !place.number && place.group ? place.group : place.title);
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
        else badge.textContent = atlas === atlases.millan ? place.id.replace(/^0/, '') : place.number ?? place.id;
        if (place.underground) button.dataset.underground = '';
        if (atlas.landmarks.includes(place.id)) button.dataset.landmark = '';
        label.textContent = place.sites?.[index] ?? place.short ?? place.title;
        chip.append(badge, ' ', label);
        button.append(chip);
        const suffix = !place.sites && place.points.length > 1 ? `, Standort ${index + 1}` : '';
        const name = place.number && place.short === place.title ? place.title
            : place.sites ? `${place.sites[index]}, ${place.title}`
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
    let catalog, locations, pins, routes, selected, region, lastPin, grid, url, atlas, zueri, coellen, bryssels, landan, parii, inseln, year, manualSewer;

    const cuts = find('.parii-cuts');

    const search = index.querySelector('[data-inseln-search]');
    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase('de');
        for (const section of index.querySelectorAll('section')) {
            for (const button of section.querySelectorAll('button')) {
                const place = byId(button.dataset.locate);
                const names = [place.id, place.title, ...(place.aliases ?? [])];
                button.hidden = !names.some(name => name.toLocaleLowerCase('de').includes(query));
            }
            section.hidden = !section.querySelector('button:not([hidden])');
        }
    }, { signal });

    function cutPreviews() {
        const labels = inseln ? [['festungsschnitt', 'Festungsschnitt'], ['kalter-sund', 'Kalter Sund']]
            : [['turmschnitt', 'Turmschnitt'], ['palastschnitt', 'Palastschnitt']];
        for (const [i, button] of cuts.querySelectorAll('button').entries()) {
            const [key, title] = labels[i];
            button.dataset.cut = key;
            button.lastChild.textContent = title;

            const image = button.querySelector('img');
            image.hidden = false;
            image.onerror = () => { image.hidden = true; };
            image.src = url.replace('__asset__', button.dataset.cut);
        }
    }

    function showPreview() {
        preview.hidden = false;
        preview.onerror = () => { preview.hidden = true; };
        preview.src = url.replace('__asset__', landan ? 'umland' : 'beljeq');
    }

    function configure() {
        const { name, tabs, groups } = atlas;
        navigation.querySelector('h2 span').textContent = name;
        navigation.setAttribute('aria-label', name + ' 2557');
        navigation.querySelectorAll('[data-region]').forEach(button => button.remove());
        for (const [key, title] of Object.entries(tabs)) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.region = key;
            button.textContent = title;
            if (atlas.compact?.[key]) {
                button.dataset.compact = atlas.compact[key];
                button.setAttribute('aria-label', title + ' · ' + atlas.compact[key]);
            }
            if (key === 'kugeln' || key === 'pariiWall' || key === 'inseln') {
                button.setAttribute('aria-haspopup', 'dialog');
                button.setAttribute('aria-label', title);
            }
            find('[data-millan-back]').before(button);
        }
        mini.setAttribute('aria-label', zueri ? 'Übersicht · Ganzer Zürisee' : 'Übersicht · Zum Umland');
        const z11 = find('[data-level="11"]');
        if (z11) z11.hidden = atlas !== atlases.millan;
        compass.hidden = !bryssels && !landan && !parii && !inseln;
        if (cuts) cuts.hidden = !parii && !inseln;
        if (parii || inseln) cutPreviews();
        if (search) {
            search.hidden = !inseln;
            search.value = '';
        }
        for (const button of ui.querySelectorAll('[data-distant]')) button.hidden = !bryssels && !landan;
        if (bryssels || landan) {
            find('[data-distant-name]').textContent = landan ? 'Umland erkunden' : 'Fernziele in Beljeq';
            find('[data-distant-range]').textContent = landan ? '38 – 45' : '32 – 37';
            find('footer [data-distant]').textContent = landan ? 'Umland' : 'Fernziele';
            showPreview();
        }
        chronology.hidden = !coellen;
        year = '2557';
        manualSewer = false;
        navigation.querySelector('small').textContent = year;
        layers.history.closest('label').hidden = coellen || bryssels || landan || parii || inseln;
        find('[data-label-title]').textContent = coellen || bryssels || landan || parii || inseln ? 'Ortsnamen' : 'Beschriftungen';
        const sewerTitle = find('[data-sewer-title]');
        if (sewerTitle) sewerTitle.textContent = inseln ? 'Geheime Wege' : 'Kanalisation';
        find('[data-sewer-key] span').textContent = inseln ? 'Nordgang · Südweg angenommen' : parii ? '30–31 · Verlauf rekonstruiert' : coellen ? 'Kanäle · Verlauf frei ergänzt' : 'Kanäle und Snäkken · Verlauf ergänzt';
        const sewerLink = find('[data-sewer-key] button');
        sewerLink.textContent = inseln ? 'Zum geheimen Gang →' : parii ? 'Zum Kanaleinstieg →' : coellen ? 'Zu den Kanaltreppen →' : 'Zur Einsturzgrube im Stadtkern →';
        sewerLink.dataset.locate = inseln ? '03' : parii ? '30' : coellen ? '31' : '09';
        layers.sewer.closest('label').hidden = zueri || bryssels || landan;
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
            section.append(title, ...catalog.places.slice(from, to).map(place => {
                if (!inseln) return placeLink(place, true);
                const suffix = { '02': ' · Königinneninsel', '21b': ' · Speerspitzen-Insel' }[place.id] ?? '';
                const button = placeLink({ ...place, title: place.title + suffix }, true);
                if (place.id.length > 2) button.dataset.subplace = '';
                return button;
            }));
            if (parii && to === catalog.places.length) {
                section.append(...locations.filter(p => p.number === '47').map(p => placeLink(p, true)));
            }
            return section;
        }));
        if (landan) {
            const details = document.createElement('details');
            const summary = document.createElement('summary');
            summary.textContent = 'Mehrere Standorte';
            details.append(summary, ...locations.filter(p => byId(p.number).group).map(p => placeLink(p, true)));
            index.querySelector('div').prepend(details);
        }
        const count = inseln ? catalog.places.filter(p => p.id.length === 2).length : catalog.places.length;
        index.querySelector('small').textContent = count + ' Orte · 2557';
        directory.textContent = 'Alle ' + count + (coellen || bryssels || landan || parii || inseln ? ' Orte' : ' Schauplätze');
    }

    const byId = id => locations.find(p => p.id === id);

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
            : selected ? 'Ortsblatt / ' + (selected.number ?? selected.id) : landan ? 'Landán · ' + type : type;
        find('[data-millan-category]').textContent = route ? 'Historischer Weg · 2516' : category;
        close.hidden = !selected;
        find('[data-millan-level]').hidden = Boolean(selected);
        const site = selected?.sites?.[pins.find(pin => pin.button === lastPin)?.index];
        heading.textContent = site ?? selected?.title ?? title;
        find('[data-millan-body]').textContent = selected?.body ?? body;
        const note = find('[data-millan-note]');
        note.hidden = coellen || bryssels || landan || parii || inseln;
        note.textContent = selected ? (selected.note ?? '') + (selected.location === 'Vorschlag' ? ' Die Position ist angenähert.' : '')
            : 'Wähle eine Nummer auf der Karte, um den Ort zu erkunden.';
        const next = updateAction();
        find('[data-atlas-date]').hidden = !zueri || !selected || Boolean(route);
        const vault = selected ? selected.id === '01' : region === 'zueri';
        feature.hidden = !zueri || !(vault || (selected ? selected.id === '06' : region === 'lake'));
        feature.dataset.plate = vault ? 'vault' : 'lake';
        feature.textContent = vault ? 'Schnitt durch die Gruft' : 'Ganzen Zürisee anzeigen';
        if (landan) {
            feature.hidden = selected ? !['29', '31'].includes(selected.id) : region !== 'westminster';
            feature.dataset.plate = 'bunker';
            feature.textContent = 'Bunkerschnitt öffnen';
        } else if (bryssels) {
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
        source.textContent = selected ? [selected.source, (landan || parii || inseln) && selected.location, selected.state].filter(Boolean).join(' · ') : '';
        const links = selected?.related ? selected.related.map(byId) : selected
            ? (selected.parent ? [byId(selected.parent)] : catalog.places.filter(p => p.parent === selected.id))
            : related.map(byId);
        const relatedLinks = coellen && !selected ? [] : links.filter(p => p && p.id !== next?.place);
        const sites = selected?.sites?.map((name, i) => {
            const button = placeLink({ id: selected.id, title: name });
            button.dataset.site = i;
            return button;
        }).filter(button => button.textContent !== site) ?? [];
        if (parii && (selected?.number ?? selected?.id) === '47') {
            for (const place of locations.filter(p => p.number === '47')) {
                const button = placeLink({ ...place, title: place.short });
                button.setAttribute('aria-current', String(place === selected));
                sites.push(button);
            }
        }
        if (landan && selected && byId(selected.number).group) {
            for (const place of locations.filter(p => p.number === selected.number)) {
                const button = placeLink(place);
                button.setAttribute('aria-current', String(place === selected));
                sites.push(button);
            }
        }
        const shortcuts = relatedLinks.map(p => placeLink(p));
        if (parii && !selected && region === 'parii') {
            shortcuts[0].textContent = 'Zum Eiffelturm';
            shortcuts[1].textContent = 'Königspalast erkunden';
        }
        if (landan && !selected && region === 'landan') {
            shortcuts[0].textContent = 'Zur Tempelinsel';
            shortcuts[1].textContent = 'Zur Tower Bridge';
        }
        find('[data-millan-related]').replaceChildren(...sites, ...shortcuts);
        find('[data-millan-sewer]').hidden = atlas !== atlases.millan || selected?.id !== '09' || layers.sewer.checked;
        find('[data-millan-dogs]').hidden = atlas !== atlases.millan || selected?.id !== '09' || !layers.sewer.checked;
        find(atlas === atlases.millan ? '.millan-side' : '.atlas-scroll').scrollTop = 0;
    }

    function drawPins() {
        const zoom = map.getZoom();
        const { x: width, y: height } = map.getSize();
        // The attribution wraps to two lines on phones. Leave room for it below the gate.
        const credits = bryssels || landan || parii || inseln ? root.querySelector('.leaflet-control-attribution')?.offsetHeight ?? 0 : 0;
        const occupied = [[0, 0, compass.hidden ? 52 : 107, 55]];
        if (landan || parii || inseln) {
            const frame = root.getBoundingClientRect();
            for (const element of [layers.labels.closest('label'), find('.map-feedback-trigger')]) {
                if (!element?.offsetWidth) continue;
                const box = element.getBoundingClientRect();
                occupied.push([box.left-frame.left-3, box.top-frame.top-3, box.right-frame.left+3, box.bottom-frame.top+3]);
            }
        } else occupied.push([width - 100, height - 79, width, height]);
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
            const projected = map.latLngToContainerPoint(point);
            const { x, y } = parii ? pariiBadge(projected, place.id, region, zoom) : projected;
            const active = selected === place && lastPin === button;
            const show = inseln ? inselnPin(place, layers.sewer.checked, zoom, active)
                : parii ? pariiPin(place, layers.sewer.checked)
                : coellen ? (place.id !== 'city' || zoom <= 14) && (!place.underground || layers.sewer.checked)
                : bryssels || landan || zueri || (place.id === 'city' ? zoom <= 14 && ruins
                : !['15', '19', '20', '21'].includes(place.id) || towns);
            button.hidden = !(show && (active || zoom >= place.minZoom) && x >= 0 && y >= 0 && x <= width && y <= height);
            if (button.hidden) continue;
            label.hidden = !layers.labels.checked || (atlas === atlases.millan && place.id === '20')
                || ((landan || parii || inseln) && width < 350 && height < 220 && !active);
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
                const anchorY = landan ? landanPinY(button.dataset.pin, y, zoom, height) : y - lift;
                const cy = Math.max(22, Math.min(anchorY, height - 22 - credits));
                const options = [cx];
                if (landan && w === 44 && (active || ['05', '08'].includes(button.dataset.pin))) {
                    options.push(Math.max(22, cx-36), Math.min(width-22, cx+36));
                }
                const centerX = options.find(center => (active && !landan && !parii && !inseln) || !occupied.some(([l,t,r,b]) =>
                    l < center+w/2 && t < cy+22 && r > center-w/2 && b > cy-22));
                if (centerX === undefined) continue;
                if (w < pin.width) label.hidden = true;
                button.style.left = centerX + 'px';
                button.style.top = cy + 'px';
                occupied.push([centerX-w/2, cy-22, centerX+w/2, cy+22]);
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
        find('[data-millan-level]').textContent = 'Z' + z + '   /   2557';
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
        routes = inseln ? inselnPaths(map, catalog.lines, layers.sewer.checked)
            : parii ? pariiPaths(map, catalog.lines, layers.sewer.checked, selected?.id)
            : landan ? null : bryssels ? brysselsPaths(map, catalog, selected, choose)
            : coellen ? coellenPaths(map, catalog, year, layers.sewer.checked, choose) : zueri
            ? (layers.history.checked ? historicalWays(map, catalog, choose) : null)
            : paths(map, catalog.lines, layers.history.checked, layers.sewer.checked);
        drawPins();
        position();
    }

    function choose(place, pin, site = 0) {
        const fromIndex = !index.hidden;
        showIndex(false);
        if (inseln && place.underground && place.section) {
            layers.sewer.checked = true;
            render();
        }
        if ((parii || inseln) && place.section) {
            if (fromIndex) directory.focus({ preventScroll: true });
            return plate.open(place.section, catalog, url, null, place.id);
        }
        if (inseln && !place.points) {
            const first = byId(place.related[0]);
            move(toLatLng(first.points[0]), first.zoom);
        }
        if (parii && place.id === '47') {
            const first = place.alternatives[0];
            move(toLatLng(first.points[0]), first.zoom);
        }
        if ((bryssels || landan) && place.position) {
            directory.focus({ preventScroll: true });
            return plate.open(landan ? 'umland' : 'beljeq', { places: locations }, url, null, place.id);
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

    function overview() {
        showIndex(false);
        plate.open('inselgruppe', catalog, url, id => choose(byId(id)));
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
        if (!event) {
            // 2557 ist der Stand der Grundkarte und kein Ereignis der Chronik.
            selected = null;
            jump('coellen');
            story();
            return render();
        }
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
        if (inseln && (destination === 'inseln' || button === mini)) return overview();
        if (inseln && button.dataset.cut) {
            return plate.open(button.dataset.cut, catalog, url, null, button.dataset.cut === 'festungsschnitt' ? '35' : '51');
        }
        if (parii && destination === 'pariiWall') {
            showIndex(false);
            return plate.open('dornenwall', { ...catalog, places: locations }, url, id => choose(byId(id)));
        }
        if (parii && button.dataset.cut) {
            return plate.open(button.dataset.cut, catalog, url, null, button.dataset.cut === 'turmschnitt' ? '32' : '24');
        }
        if (button.hasAttribute('data-distant')) {
            return plate.open(landan ? 'umland' : 'beljeq', { places: locations }, url);
        }
        if (landan && button === feature) {
            return plate.open('bunker', catalog, url, null, selected?.id === '31' ? 'D' : 'A');
        }
        if (bryssels) {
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
        if (inseln && event.target === layers.sewer && layers.sewer.checked) {
            selected = null;
            move(toLatLng(byId('03').points[0]), 13);
            story();
        }
        if (parii && event.target === layers.sewer && layers.sewer.checked) {
            const ends = [byId('30'), byId('31')].map(p => toLatLng(p.points[0]));
            if (map.getZoom() < 15 || !ends.every(point => map.getBounds().pad(-.08).contains(point))) {
                selected = null;
                move(L.latLngBounds(ends).getCenter(), map.getSize().x < 440 ? 15 : 16);
                story();
            }
        }
        if (coellen && event.target === layers.sewer) manualSewer = layers.sewer.checked;
        if (event.target === layers.fog) {
            worldFog.click();
            layers.fog.checked = worldFog.checked;
        } else if (event.target === layers.labels && !parii && !inseln) {
            worldLabels.checked = layers.labels.checked;
            worldLabels.dispatchEvent(new Event('change'));
        }
        if (zueri && selected && !selected.points && !layers.history.checked) dismiss();
        else if ((coellen || inseln) && selected?.underground && !layers.sewer.checked) dismiss();
        else if (atlas === atlases.millan && selected?.id === '09') story();
        render();
    }, { signal });

    function hide() {
        if (!catalog) return;
        showIndex(false);
        plate.close();
        preview.removeAttribute('src');
        if (parii || inseln) for (const image of cuts.querySelectorAll('img')) image.removeAttribute('src');
        feature.replaceChildren();
        historyMenu.replaceChildren();
        index.querySelector('div').replaceChildren();
        find('[data-millan-related]').replaceChildren();
        catalog = locations = selected = region = lastPin = pins = null;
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
    function installCatalog(data) {
        catalog = data;
        locations = parii ? pariiLocations(data.places) : landan ? landanLocations(data.places) : data.places;
        configure();
        pins = pinsFor(locations, atlas);
        if (inseln) {
            const labyrinth = { ...byId('35'), points: byId('01').points, minZoom: 13, underground: true };
            pins.unshift(...pinsFor([labyrinth], atlas));
        }
        markers.replaceChildren(...pins.map(p => p.button));
    }

    return {
        overview,
        show(data, image, city, assetUrl) {
            grid = grids[city];
            atlas = atlases[city];
            coellen = city === 'coellen';
            zueri = city === 'zueri';
            bryssels = city === 'bryssels';
            landan = city === 'landan';
            parii = city === 'parii';
            inseln = city === 'inseln';
            url = assetUrl;
            installCatalog(data);
            layers.labels.checked = inseln || worldLabels.checked;
            layers.history.checked = layers.sewer.checked = false;
            if (layers.fog) layers.fog.checked = worldFog.checked;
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
        fog(active, image, assetUrl, data) {
            if (assetUrl) {
                url = assetUrl;
                plate.close();
                if (inseln) {
                    const id = selected?.id;
                    installCatalog(data);
                    selected = byId(id);
                    lastPin = pins.find(p => p.place === selected)?.button;
                    render();
                }
                if (parii) cutPreviews();
                if (bryssels || landan) showPreview();
                story();
            }
            if (layers.fog) layers.fog.checked = active;
            if (image) mini.style.backgroundImage = `url("${image}")`;
        },
        locate(id) { choose(byId(id)); },
        hide,
    };
}
