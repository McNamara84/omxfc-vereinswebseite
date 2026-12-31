import '../css/maddraxiversum-kratersee.css';

function button(title, action) {
    const element = document.createElement('button');
    element.type = 'button';
    element.textContent = title;
    element.onclick = action;
    return element;
}

function highlight(group, index) {
    const active = group.children[index];
    for (const item of group.children) item.setAttribute('aria-pressed', String(item === active));
    if (active) group.scrollLeft = active.offsetLeft - (group.clientWidth - active.offsetWidth) / 2;
}

// Die Führung verwendet die echte Karte, deren Kaufdialog und die freigegebenen
// Ortsblätter. Für gesperrte Gebiete liefert der Server nur den Reiternamen.
export function mountKratersee(root, map, places, signal, purchased) {
    const container = root.parentElement;
    const find = selector => container.querySelector(selector);
    const nav = find('[data-kratersee]');
    if (!nav) return;
    const guide = JSON.parse(nav.dataset.kratersee);
    const shores = find('[data-shores]');
    const stages = find('[data-stages]');
    const card = find('[data-guide-card]');
    const start = find('[data-open-guide]');
    const toggle = find('[data-maddraxiversum-fog]');
    const next = find('[data-guide-next]');
    const heading = card.querySelector('h2');
    let current;
    let previous;

    function drawOffers() {
        const offers = JSON.parse(root.dataset.countryOffers ?? '[]');
        shores.replaceChildren(...Object.entries(guide).map(([key, region]) => {
            const item = button(region.label, () => {
                if (region.steps) select(key);
                else root.dispatchEvent(new CustomEvent('countryrequest', { detail: key }));
            });
            if (!region.steps) {
                const offer = offers.find(entry => entry.country === key);
                item.hidden = toggle?.checked === false || !offer;
                item.setAttribute('aria-haspopup', 'dialog');
                if (offer) {
                    const price = offer.notice || offer.cost + ' Baxx';
                    const name = offer.title.includes(region.label) ? offer.title : region.label + ' · ' + offer.title;
                    item.setAttribute('aria-label', name + ' · ' + price);
                    item.title = price;
                    item.dataset.locked = '';
                }
            }
            return item;
        }));
        highlight(shores, Object.keys(guide).indexOf(current));
    }

    function showStep(index) {
        const { steps, sites, label } = guide[current];
        places.close();
        const step = steps[index];
        if (!step) {
            const site = sites[index - steps.length];
            const target = places.searchable().find(place => place.name === site);
            if (target) {
                map.setView([target.lat, target.lon], 12, { animate: false });
                places.show(site);
            }
            return;
        }

        map.fire('placeopen');
        highlight(stages, index);
        map.setView([step.lat, step.lon], step.zoom, { animate: false });
        card.hidden = false;
        card.querySelector('small').textContent = 'Z' + step.zoom + ' · ' + (current === 'sea' ? 'Grundzugang · Kostenlos' : label);
        heading.textContent = step.title;
        card.querySelector('p').textContent = step.text;
        card.querySelector('a').href = step.url;
        next.textContent = 'Weiter zu Z' + (step.zoom + 1);
        next.onclick = () => showStep(index + 1);
        heading.focus({ preventScroll: true });
        card.parentElement.scrollTop = card.offsetTop + card.offsetHeight - card.parentElement.clientHeight;
    }

    function select(key, index = 0) {
        if (nav.hidden) {
            previous = { center: map.getCenter(), zoom: map.getZoom() };
            nav.hidden = false;
            start.hidden = true;
            container.setAttribute('data-kratersee-active', '');
            map.invalidateSize({ animate: false, pan: false });
        }
        current = key;
        highlight(shores, Object.keys(guide).indexOf(key));
        const { steps, sites } = guide[key];
        const titles = [...steps.map(step => 'Z' + step.zoom), 'Z12', ...sites.slice(1)];
        stages.replaceChildren(...titles.map((title, i) => button(title, () => showStep(i))));
        showStep(index);
    }

    function onPlace({ place }) {
        if (nav.hidden || !place) return;
        card.hidden = true;
        const { steps, sites } = guide[current];
        const index = sites.indexOf(place);
        highlight(stages, index < 0 ? -1 : steps.length + index);
    }

    function leave() {
        nav.hidden = card.hidden = true;
        start.hidden = false;
        container.removeAttribute('data-kratersee-active');
    }

    start.hidden = false;
    start.addEventListener('click', () => select('sea'), { signal });
    find('[data-close-guide]').addEventListener('click', () => {
        leave();
        places.close();
        map.invalidateSize({ animate: false, pan: false });
        map.setView(previous.center, previous.zoom, { animate: false });
        const trigger = start.closest('[hidden]') ? find('[aria-controls="map-settings"]') : start;
        trigger.focus({ preventScroll: true });
    }, { signal });
    root.addEventListener('countryofferschange', drawOffers, { signal });
    toggle?.addEventListener('change', drawOffers, { signal });
    map.on('placepanelchange', onPlace);
    map.on('millanopen', leave);
    signal.addEventListener('abort', () => {
        leave();
        map.off('placepanelchange', onPlace);
        map.off('millanopen', leave);
        shores.replaceChildren();
        stages.replaceChildren();
        next.onclick = null;
        start.hidden = true;
    }, { once: true });
    drawOffers();
    if (Object.hasOwn(guide, purchased) && guide[purchased].steps) select(purchased, 1);
}
