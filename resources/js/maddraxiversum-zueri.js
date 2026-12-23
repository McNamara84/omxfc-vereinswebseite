import L from 'leaflet';

export const zueriSections = {
    zueri: ['Ruinenstadt', 'Züri am See', 'Zwischen den Bankentürmen und der Limmat erhebt sich ein bewaldeter Hügel. Am Fuß der Kuppe verrät ein Stahltor, was darunter liegt.', ['01', '02']],
    lake: ['Kantoyn Züri', 'Vom See zur Steppe', 'Vom Nordende bei Züri zieht sich der See rund 40 Kilometer bis zur Linth. Hinter dem Uferwald beginnt die trockene Steppe.', ['01', '14', '15', '16', '17']],
    temple: ['Westufer', 'Der schlafende König', 'Jenseits des Moors umschließt eine Mauer den Krater einer Villa. Hinter der Mauer fällt der Fels fast senkrecht zum Sihltal ab.', ['15', '18', '19', '23', '24']],
    village: ['Nordufer', 'Am Steg der Fadehäx', 'Eine einzige Straße führt zwischen den Hütten zum Gasthof. Unterhalb der Veranda ragt der Steg in den See.', ['14', '25', '26']],
    steppe: ['Linthebene', 'Am Rand der Steppe', 'Zwischen den Felsen der Steppe öffnet sich die Bleimine. Hier endet die Karte bei Z15. In Züri, am Tempel und im Dorf sind weitere Details sichtbar.', ['16', '17']],
};

export function zueriRegion({ lat, lng }, zoom) {
    if (lng > 8.91 && lat < 47.21) return 'steppe';
    if (zoom < 15 || lng > 8.61 || lat < 47.30) return 'lake';
    if (lat > 47.354) return 'zueri';
    return lng < 8.554 ? 'temple' : 'village';
}

export function historicalWays(map, catalog, select) {
    const group = L.layerGroup().addTo(map);
    const styles = {
        caravan: { color: '#ad6108', weight: 7 },
        boat: { color: '#1659a4', weight: 5, dashArray: '1 11' },
        foot: { color: '#ad3623', weight: 4, dashArray: '12 8' },
    };
    for (const route of catalog.routes) {
        const points = catalog.lines[route.id].map(([lng, lat]) => [lat, lng]);
        const draw = options => L.polyline(points, { interactive: false, ...options }).addTo(group);
        const style = styles[route.id];
        draw({ ...style, color: '#fff9eb', weight: style.weight + 3 });
        draw(style);
        if (route.id === 'caravan') draw({ color: '#fff9eb', weight: 2 });
        draw({ interactive: true, weight: 18, opacity: 0, bubblingMouseEvents: false })
            .on('click', () => select(route));
    }
    return group;
}

// The plate stays outside Leaflet. Closing it restores focus without moving the map.
export function mountPlate(dialog, signal) {
    const find = selector => dialog.querySelector(selector);
    const image = find('img');
    const choices = find('.atlas-choices');
    const spots = find('.atlas-drawing div');
    const description = find('.atlas-description');
    const back = find(':scope > [data-plate-close]');

    function clear() {
        image.removeAttribute('src');
        choices.replaceChildren();
        spots.replaceChildren();
    }
    function close() {
        if (dialog.open) dialog.close();
        clear();
    }
    dialog.addEventListener('cancel', clear, { signal });
    for (const button of dialog.querySelectorAll('[data-plate-close]')) button.addEventListener('click', close, { signal });
    signal.addEventListener('abort', close, { once: true });
    image.addEventListener('error', () => { image.hidden = true; spots.hidden = true; }, { signal });

    function open(vault, data, url, choose) {
        const targets = vault ? data.stations : data.overview;
        dialog.classList.toggle('is-lake', !vault);
        image.hidden = spots.hidden = false;
        image.src = url.replace('__asset__', vault ? 'gruft' : 'see');
        image.alt = vault ? 'Schnitt durch den Hügel vom Stahltor bis zum Goldsaal' : 'Der Zürisee von der Limmat im Nordwesten bis zur Steppe im Südosten';
        find('small').textContent = vault ? 'Rekonstruktion nach MX 8 · 2516' : 'Kantoyn Züri · 2556';
        find('h2').textContent = vault ? 'Goldene Gruft' : 'Der ganze Zürisee';
        back.textContent = vault ? 'Zurück zur Gruft' : 'Zurück zur Karte';
        description.hidden = !vault;
        const select = i => {
            const item = targets[i];
            if (!vault) {
                close();
                choose(item.id);
                return;
            }
            for (const list of [spots, choices]) {
                [...list.children].forEach((el, j) => el.setAttribute('aria-pressed', String(i === j)));
            }
            find('h3').textContent = (i + 1) + ' · ' + item.title;
            find('p').textContent = item.body;
        };
        targets.forEach((item, i) => {
            const title = vault ? item.title : data.places.find(p => p.id === item.id).short;
            for (const list of [spots, choices]) {
                const b = document.createElement('button');
                b.type = 'button';
                if (list === spots) {
                    b.textContent = vault ? String(i + 1) : item.id;
                    b.setAttribute('aria-label', b.textContent + ' ' + title);
                    // Keep the entire 44px hit area on the image even on narrow phones.
                    b.style.left = `clamp(22px, ${item.x}%, 100% - 22px)`;
                    b.style.top = (item.y ?? 78) + '%';
                } else b.textContent = title;
                b.addEventListener('click', () => select(i));
                list.append(b);
            }
        });
        if (vault) select(0);
        dialog.showModal();
        dialog.scrollTop = 0;
    }
    return { open, close };
}
