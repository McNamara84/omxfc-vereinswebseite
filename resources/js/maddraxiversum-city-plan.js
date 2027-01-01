import '../css/maddraxiversum-city-plan.css';
import '../css/maddraxiversum-toris.css';
import '../css/maddraxiversum-armystan.css';
import '../css/maddraxiversum-tennessee.css';
import '../css/maddraxiversum-north-carolina.css';
import '../css/maddraxiversum-texx.css';
import '../css/maddraxiversum-new-mexico.css';
import '../css/maddraxiversum-oklahoma.css';
import '../css/maddraxiversum-calfoonien.css';
import '../css/maddraxiversum-ruland.css';

const kinds = {
    town: 'Stadtviertel', other: 'Schauplatz', ruin: 'Ruine', old: 'Früherer Ort',
    park: 'Landschaft', gate: 'Stadtmauer', port: 'Gewässer und Häfen', post: 'Hydritenstation',
    bunker: 'Bunker', facility: 'Anlage', damage: 'Brückenschaden',
};
const symbols = {
    town: 'city', other: 'workshop', old: 'history', ruin: 'ruin', damage: 'ruin',
    port: 'reservoir', post: 'station', bunker: 'bunker', facility: 'site',
};

function direction({ x, y }) {
    const horizontal = x < 384 ? 'Westen' : x > 768 ? 'Osten' : '';
    const vertical = y < 271 ? 'Nord' : y > 541 ? 'Süd' : '';
    if (!horizontal && !vertical) return 'in der Mitte';
    const suffix = horizontal ? horizontal.toLowerCase() : 'en';
    return 'im ' + (vertical ? vertical + suffix : horizontal);
}

// Punkte und Hinweislinien benutzen dasselbe 1152 × 812-Raster wie das Gelände.
function landmark(point, site, lines) {
    const { x, y, labelX, labelY, width } = point;
    const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
    line.setAttribute('x1', x);
    line.setAttribute('y1', y);
    // Ein versetzter Marker verweist auf seinen tatsächlichen Standort.
    line.setAttribute('x2', point.origin?.[0] ?? Math.max(labelX + 8, Math.min(x, labelX + width - 8)));
    line.setAttribute('y2', point.origin?.[1] ?? labelY);
    if (!point.marker || point.origin) lines.append(line);

    const button = document.createElement('button');
    button.type = 'button';
    if (point.target) button.dataset.section = point.target;
    else button.dataset.site = point.site;
    button.style.left = x / 1152 * 100 + '%';
    button.style.top = y / 812 * 100 + '%';
    const name = point.label ?? site.name;
    button.setAttribute('aria-label', point.pinNumber ? point.pinNumber + ' ' + name : name);
    if (point.marker) button.classList.add('plan-marker');
    button.setAttribute('aria-description', point.direction ?? (kinds[site.kind] + ' ' + direction(point) + ' des Ausschnitts'));
    const pin = document.createElement('span');
    pin.className = 'place-symbol place-' + (symbols[site.kind] ?? 'site') + ' plan-' + site.kind;
    if (point.estimated) pin.classList.add('plan-estimate');
    if (point.pinNumber) {
        pin.className = 'plan-pin-number';
        pin.textContent = point.pinNumber;
    }
    const label = document.createElement('span');
    label.className = 'city-plan-label';
    label.textContent = name;
    if (point.subtitle) {
        const subtitle = document.createElement('small');
        subtitle.textContent = point.subtitle;
        label.append(subtitle);
    }
    if (point.number) label.dataset.number = point.number;
    label.style.left = 'calc(50% + ' + (labelX - x) / 11.52 + 'cqw)';
    label.style.top = 'calc(50% + ' + (labelY - y) / 11.52 + 'cqw)';
    label.style.width = width / 11.52 + 'cqw';
    button.append(pin, label);
    // Absolut positionierte Nummer und Name brauchen auch im Text eine Wortgrenze.
    if (point.pinNumber) pin.after(' ');
    return button;
}

function geographicName({ name, x, y, kind, angle, target }) {
    const text = document.createElement(target ? 'button' : 'span');
    if (target) {
        text.type = 'button';
        text.dataset.section = target;
    }
    text.className = 'plan-name plan-name-' + kind;
    if (angle) text.style.rotate = angle + 'deg';
    text.textContent = name;
    text.style.left = x / 11.52 + '%';
    text.style.top = y / 8.12 + '%';
    return text;
}

function addMeasurement(lines, points, { start, end, label, offset = 0 }) {
    const line = document.createElementNS(lines.namespaceURI, 'line');
    line.setAttribute('x1', start[0]);
    line.setAttribute('y1', start[1]);
    line.setAttribute('x2', end[0]);
    line.setAttribute('y2', end[1]);
    line.classList.add('plan-measure');
    lines.append(line);
    points.append(geographicName({
        name: label, kind: 'measure',
        x: (start[0] + end[0]) / 2 + offset, y: (start[1] + end[1]) / 2,
    }));
}

function planNote({ heading, text, x, y, width }) {
    const note = document.createElement('p');
    note.className = 'plan-annotation';
    note.style.left = x / 11.52 + '%';
    note.style.top = y / 8.12 + '%';
    note.style.width = width / 11.52 + '%';
    const title = document.createElement('strong');
    title.textContent = heading;
    note.append(title, text);
    return note;
}

export function mountCityPlan(dialog, catalog, labelsToggle, fogToggle, signal) {
    const { sections, sites, name = 'Waashton' } = catalog;
    const find = selector => dialog.querySelector(selector);
    const groups = find('[data-plan-groups]');
    const views = find('[data-plan-sections]');
    const points = find('[data-plan-points]');
    const landmarks = find('[data-plan-landmarks]');
    const lines = find('[data-plan-lines]');
    const drawings = dialog.querySelectorAll('[data-plan-art]');
    const image = find('.city-plan-map img');
    const surface = find('[data-plan-surface]');
    const labels = find('[data-plan-labels]');
    const mist = find('[data-plan-fog]');
    const next = find('[data-plan-next]');
    const back = find('[data-plan-back]');
    const error = find('[data-plan-error]');
    const scroll = find('.city-plan-scroll');
    const profile = find('[data-plan-profile]');
    const year = find('[data-plan-year]');
    const details = find('aside > details');
    const summary = details.querySelector('summary');
    const defaultSummary = summary.textContent;
    const source = find('footer a');
    const defaultSource = source.textContent;
    const inserts = dialog.querySelectorAll('[data-plan-for]');
    const entries = Object.entries(sections);
    let current, selected, fog, selectedButton;

    function syncLabels() {
        labels.checked = labelsToggle.checked;
        dialog.classList.toggle('city-plan-unlabelled', !labels.checked);
    }

    function loadImage() {
        error.hidden = true;
        if (mist) mist.checked = fog;
        dialog.classList.toggle('city-plan-fog', fog);
        const url = fog ? dialog.dataset.imageUrl : dialog.dataset.worldImageUrl;
        if (sections[current].profile) {
            if (surface) surface.src = url.replace('__section__', surface.dataset.planSurface);
            return;
        }
        image.src = url.replace('__section__', current);
        // Beim Ortswechsel darf das bisherige Gelände nicht unter den neuen Markern stehen.
        image.style.visibility = image.complete ? '' : 'hidden';
    }

    function select(point, button) {
        selected = point;
        selectedButton = button;
        const section = sections[current];
        const item = point ? sites[point.site] : section;
        const caption = profile?.querySelector('[data-plan-diagram]:not([hidden]) [data-plan-caption]');
        if (caption) caption.textContent = point ? item.description : section.drawing.hint;
        for (const mark of dialog.querySelectorAll('[data-site]')) {
            mark.setAttribute('aria-pressed', String(mark.dataset.site === point?.site));
        }
        find('[data-plan-title]').textContent = item.title;
        const date = item.year ?? section.year ?? '2556';
        if (year) year.textContent = date;
        find('[data-plan-kind]').textContent = item.caption ?? (item.category ?? (point ? kinds[item.kind] : 'Stadtplan')) + '   /   ' + date;
        find('[data-plan-description]').textContent = item.description;
        find('[data-plan-note]').textContent = item.note;
        source.href = item.url;
        source.textContent = item.sourceLabel ?? defaultSource;
        const target = point ?? section;
        next.hidden = !sections[target.next];
        next.textContent = next.hidden ? '' : target.nextLabel ?? (target.nextSite
            ? 'Weiter · ' + sites[target.nextSite].name
            : 'Zum Ausschnitt · ' + sections[target.next].name);
        back.textContent = point ? 'Ortsblatt schließen' : 'Zur Karte';
        const story = point && section.story;
        details.classList.toggle('city-plan-story', Boolean(story));
        summary.textContent = story || defaultSummary;
        details.open = Boolean(story);
        if (!landmarks?.contains(button)) find('aside').scrollTop = 0;
    }

    function navButton(id, title, active) {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.section = id;
        button.textContent = title;
        if (active) button.setAttribute('aria-current', 'true');
        return button;
    }

    function show(id, siteId) {
        current = id;
        const section = sections[id];
        const seen = new Set();
        groups.replaceChildren();
        views.replaceChildren();
        for (const [key, { group, name, worldOnly }] of entries) {
            if (fog && worldOnly) continue;
            if (!seen.has(group)) groups.append(navButton(key, group, group === section.group));
            seen.add(group);
            if (group === section.group) views.append(navButton(key, name, key === id));
        }
        for (const insert of inserts) insert.hidden = ![id, section.view].includes(insert.dataset.planFor);
        if (profile) {
            profile.hidden = !section.profile;
            find('.city-plan-map').hidden = !!section.profile;
            for (const diagram of profile.querySelectorAll('[data-plan-diagram]')) {
                diagram.hidden = diagram.dataset.planDiagram !== id;
            }
            for (const chapter of profile.querySelectorAll('[data-plan-chapters] button')) {
                chapter.setAttribute('aria-current', String(chapter.dataset.section === id));
            }
        }
        const zoom = section.diagramImage ? 'Schema' : 'Z' + (section.zoom ?? 12) + (section.scale > 1 ? '   /   ×' + section.scale : '');
        const stamp = find('[data-plan-stamp]');
        if (stamp) stamp.textContent = (section.diagramImage ? 'Plan' : zoom) + '   /   '
            + (section.stamp ?? ((section.location ?? 'Oblast ' + name) + (section.diagramImage ? '' : '   ·   ' + section.year)));
        find('[data-plan-zoom]').textContent = name + '   /   ' + (section.profile ? section.name : zoom);
        const scale = find('[data-plan-scale]');
        scale.hidden = Boolean(section.diagramImage || section.schema);
        dialog.classList.toggle('city-plan-diagram', Boolean(section.diagramImage));
        dialog.dataset.view = section.view ?? id;
        scale.textContent = section.distance ?? (section.scale === 4 ? '500 m' : '250 m');
        scale.dataset.zoom = section.zoom ?? 12;
        if (section.scaleWidth) scale.style.setProperty('--scale-width', section.scaleWidth / 11.52 + 'cqw');
        else scale.style.removeProperty('--scale-width');
        for (const drawing of drawings) {
            const targets = drawing.dataset.planArt.split(' ');
            drawing.style.display = targets.includes(id) || targets.includes(section.view) ? '' : 'none';
        }
        lines.replaceChildren();
        points.replaceChildren();
        if (landmarks) {
            const buttons = section.points.filter(point => point.pinNumber).map(point => {
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.site = point.site;
                button.dataset.number = point.pinNumber;
                button.textContent = sites[point.site].name;
                button.setAttribute('aria-description', point.direction);
                return button;
            });
            landmarks.replaceChildren(...buttons);
            landmarks.hidden = !buttons.length;
        }
        if (section.exclusionRadius) {
            const circle = document.createElementNS(lines.namespaceURI, 'circle');
            circle.setAttribute('cx', 576);
            circle.setAttribute('cy', 406);
            circle.setAttribute('r', section.exclusionRadius);
            circle.classList.add('plan-exclusion');
            lines.append(circle);
        }
        if (section.crossing) {
            const route = document.createElementNS(lines.namespaceURI, 'line');
            section.points.forEach(({ x, y }, i) => {
                route.setAttribute('x' + (i + 1), x);
                route.setAttribute('y' + (i + 1), y);
            });
            route.classList.add('plan-tunnel');
            lines.append(route);
        }
        if (!section.profile) {
            if (section.measure) addMeasurement(lines, points, section.measure);
            if (section.annotation) points.append(planNote(section.annotation));
            for (const label of section.labels ?? []) points.append(geographicName(label));
            for (const label of section.worldLabels ?? []) {
                const mark = geographicName(label);
                mark.classList.add('plan-world');
                points.append(mark);
            }
            for (const point of section.points ?? []) {
                if (!point.listOnly) points.append(landmark(point, sites[point.site], lines));
            }
            for (const link of section.links ?? []) {
                points.append(landmark({ ...link, marker: true }, link, lines));
            }
            for (const action of section.actions ?? []) {
                if (!sections[action.target]) continue;
                points.append(geographicName({ ...action, kind: 'action' }));
            }
            for (const link of scroll.querySelectorAll('button[data-section]')) {
                link.setAttribute('aria-pressed', String(link.dataset.section === (section.activePoint ?? id)));
            }
        }
        details.hidden = !section.more?.length;
        find('dl').replaceChildren(...(section.more ?? []).flatMap(({ heading, text }) => {
            const term = document.createElement('dt');
            const definition = document.createElement('dd');
            term.textContent = heading;
            definition.textContent = text;
            return [term, definition];
        }));
        const point = section.points?.find(p => p.site === siteId);
        select(point);
        loadImage();
        const focus = point ?? section.links?.find(link => link.target === (section.activePoint ?? id));
        scroll.scrollLeft = section.schema ? 0 : (focus?.x ?? 576) / 1152 * scroll.scrollWidth - scroll.clientWidth / 2;
        scroll.scrollTop = section.profile || section.schema ? 0 : (focus?.y ?? 406) / 812 * scroll.scrollHeight - scroll.clientHeight / 2;
        if (stamp) {
            // Auch nach einem Sprung über „Weiter“ den gewählten Reiter und das Stockwerk zeigen.
            dialog.scrollTop = 0;
            for (const bar of [groups, views]) {
                const active = bar.querySelector('[aria-current]').getBoundingClientRect();
                bar.scrollLeft += active.left - bar.getBoundingClientRect().left + (active.width - bar.clientWidth) / 2;
            }
            const floor = scroll.querySelector('.magadan-house:not([hidden]) [aria-pressed="true"]');
            if (floor && !focus) {
                scroll.scrollLeft = scroll.scrollWidth - scroll.clientWidth;
                scroll.scrollTop = scroll.scrollHeight - scroll.clientHeight;
            }
        }
    }

    function navigate(id, siteId) {
        show(id, siteId);
        views.querySelector('[aria-current]').focus({ preventScroll: true });
        dialog.scrollTop = 0;
    }

    for (const bar of [groups, views]) {
        bar.addEventListener('click', event => {
            const id = event.target.closest('button')?.dataset.section;
            if (id) navigate(id);
        }, { signal });
    }
    scroll.addEventListener('click', event => {
        const target = event.target.closest('button[data-section]');
        if (target) return navigate(target.dataset.section);
        if (event.target.closest('[data-plan-reset]')) return select();
        const button = event.target.closest('button[data-site]');
        if (button) select(sections[current].points.find(p => p.site === button.dataset.site), button);
    }, { signal });
    landmarks?.addEventListener('click', event => {
        const button = event.target.closest('[data-site]');
        if (!button) return;
        const point = sections[current].points.find(p => p.site === button.dataset.site);
        select(point, button);
        scroll.scrollLeft = point.x / 1152 * scroll.scrollWidth - scroll.clientWidth / 2;
        scroll.scrollTop = point.y / 812 * scroll.scrollHeight - scroll.clientHeight / 2;
    }, { signal });
    back.addEventListener('click', () => {
        if (!selected) return dialog.close();
        (selectedButton ?? dialog.querySelector('[data-site][aria-pressed="true"]')).focus();
        select();
    }, { signal });
    next.addEventListener('click', () => {
        const target = selected ?? sections[current];
        navigate(target.next, target.nextSite);
    }, { signal });
    find('[data-plan-map]').addEventListener('click', () => dialog.close(), { signal });
    labels.addEventListener('change', () => labelsToggle.click(), { signal });
    labelsToggle.addEventListener('change', syncLabels, { signal });
    mist?.addEventListener('change', () => fogToggle.click(), { signal });
    image.addEventListener('load', () => { image.style.visibility = ''; }, { signal });
    image.addEventListener('error', () => { error.hidden = !!sections[current]?.profile; }, { signal });
    surface?.addEventListener('error', () => { error.hidden = !sections[current]?.profile; }, { signal });
    error.querySelector('button').addEventListener('click', loadImage, { signal });
    signal.addEventListener('abort', () => { if (dialog.open) dialog.close(); }, { once: true });

    return {
        dialog,
        open(place, active) {
            fog = active;
            syncLabels();
            dialog.showModal();
            show(place.cityPlan, place.cityPlanSite);
        },
        setFog(active) {
            fog = active;
            if (!dialog.open) return;
            if (entries.some(([, section]) => section.worldOnly)) {
                // Im Nachbargebiet gibt es mit Nebel keinen sichtbaren Ausschnitt.
                if (fog && sections[current].worldOnly) show(entries[0][0]);
                else show(current, selected?.site);
            } else loadImage();
        },
    };
}
