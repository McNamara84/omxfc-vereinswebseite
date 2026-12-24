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

const plates = {
    inselgruppe: ['Dreizehn Inseln', 'Übersicht · Ende 2556', 'Die Königinneninsel und zwölf Nachbarinseln vor Sveedi, im Südwesten der einzelne Fels Lou’fer-Rin’go'],
    festungsschnitt: ['Festung im Schnitt', 'Königsfestung · Einstiege frei platziert', 'Drei Einstiege ins Labyrinth, der nördliche Gang und die südliche Abzweigung'],
    'kalter-sund': ['Kalter Sund', 'Umland · Ende 2556', 'Die Küste Sveedis und die Männerinsel im Kalten Sund'],
    maennerinsel: ['Männerinsel', 'Das frühere Bornholm · Ende 2556', 'Gudhjem im Osten, Hammarshuus im Norden und Rønne im Südwesten'],
    dornenwall: ['Dornenwall', 'Übersicht · Parii · Ende 2556', 'Das versetzte Gebiet mit vier Breschen im Wall und dem Eiffelturm in der Mitte'],
    turmschnitt: ['Turmschnitt', 'Eiffelturm · Schnitt · Ende 2556', 'Vom Gewölbe über die Kristallsplitter und die zweite Plattform bis zur Turmspitze'],
    palastschnitt: ['Palastschnitt', 'Königspalast · Schnitt · Ende 2556', 'Unter der Glaspyramide liegen Thronsaal, Schlafhöhlen und Auffahrt'],
    umland: ['Von Northolt zur Nordsee', 'Landán · 38–45 · Schematische Übersicht', 'Vom Wald bei Ealing über die Docks zur Mündung der Tamms und zum Medway'],
    bunker: ['Unter Westminster', 'Community London · Schematischer Schnitt', 'Vom aufgerissenen Bunkertor über die Vorhalle und den Geheimgang zum Brückensockel'],
    gruft: ['Goldene Gruft', 'Rekonstruktion nach MX 8 · 2516', 'Schnitt durch den Hügel vom Stahltor bis zum Goldsaal'],
    see: ['Der ganze Zürisee', 'Kantoyn Züri · 2556', 'Der Zürisee von der Limmat im Nordwesten bis zur Steppe im Südosten'],
    saal: ['Kronleuchtersaal', '12 · Schematischer Schnitt · MX 594', 'Leuchter unter einem Klinkergewölbe über drei Kanalöffnungen'],
    ring: ['Die Dornenhecke', '35 · Coellen-Welt · 2549', 'Die frühere Hecke rund um Coellen mit der Einbuchtung an der Siegburger Feste'],
    beljeq: ['Fernziele in Beljeq', 'Schematische Übersicht · 2556', 'Vom Wald um Moong im Süden über Bryssels bis zur Scheldebucht und den Inseln im Nordwesten'],
    kugeln: ['Himmelskugeln', '01 · Nach dem Brand · Ende 2556', 'Neun ausgebrannte Metallkugeln über dem Dorf. Zwischen den Stützen hängt ein Seilrest.'],
    'kugeln-2516': ['Himmelskugeln', '01 · Vor dem Brand · 2516', 'Das Atomium vor dem Brand mit dem Korbaufzug der Heiler unter der untersten Kugel'],
};

// The plate stays outside Leaflet. Closing it restores focus without moving the map.
export function mountPlate(dialog, signal) {
    const find = selector => dialog.querySelector(selector);
    const image = find('img');
    const choices = find('.atlas-choices');
    const spots = find('.atlas-drawing div');
    const description = find('.atlas-description');
    const back = find(':scope > [data-plate-close]');
    const compare = find('[data-compare]');
    const labels = find('[data-plate-labels]');

    function clear() {
        compare.onclick = null;
        compare.hidden = true;
        image.removeAttribute('src');
        choices.replaceChildren();
        spots.replaceChildren();
        find('h3').textContent = find('p').textContent = find('[data-plate-source]').textContent = '';
    }
    function close() {
        if (dialog.open) dialog.close();
        clear();
    }
    dialog.addEventListener('cancel', clear, { signal });
    labels.addEventListener('click', () => {
        labels.setAttribute('aria-pressed', String(labels.getAttribute('aria-pressed') !== 'true'));
    }, { signal });
    for (const button of dialog.querySelectorAll('[data-plate-close]')) button.addEventListener('click', close, { signal });
    signal.addEventListener('abort', close, { once: true });
    image.addEventListener('error', () => { image.hidden = true; spots.hidden = true; }, { signal });

    function open(kind, data, url, choose, initialId) {
        const distant = kind === 'beljeq' || kind === 'umland';
        const landan = kind === 'bunker' || kind === 'umland';
        const cut = kind === 'turmschnitt' || kind === 'palastschnitt';
        const positions = data.plates?.[kind];
        const islandSection = positions && kind !== 'inselgruppe';
        const captions = landan || cut || kind === 'maennerinsel' || kind === 'festungsschnitt';
        const numbered = positions || landan || cut || kind === 'dornenwall';
        labels.hidden = !captions;
        labels.setAttribute('aria-pressed', 'true');
        const spheres = kind === 'kugeln';
        const section = islandSection || cut || spheres || kind === 'gruft' || kind === 'saal' || kind === 'bunker';
        const targets = positions ? data.places.filter(p => positions[p.id]).map(p => ({ ...p, position: positions[p.id] }))
            : cut ? data.places.filter(p => p.section === kind) : distant ? data.places.filter(p => p.position) : section ? data.stations : data.overview;
        let current = Math.max(0, targets.findIndex(item => item.id === initialId));
        let before = false;
        dialog.classList.toggle('is-lake', kind === 'see');
        dialog.dataset.plate = kind;
        function draw() {
            const asset = before ? 'kugeln-2516' : kind;
            const [title, subtitle, alt] = plates[asset];
            image.hidden = spots.hidden = false;
            image.src = url.replace('__asset__', asset);
            image.alt = alt;
            find('small').textContent = subtitle;
            find('h2').textContent = title;
            compare.hidden = !spheres && !['kalter-sund', 'maennerinsel'].includes(kind);
            compare.textContent = kind === 'kalter-sund' ? 'Männerinsel erkunden'
                : kind === 'maennerinsel' ? 'Zum Kalten Sund' : before ? 'Ansicht 2556' : 'Vor dem Brand · 2516';
            targets.forEach((item, i) => {
                const place = before ? item.before : section || distant ? item : data.places.find(p => p.id === item.id);
                const label = place.short ?? place.title;
                choices.children[i].textContent = numbered
                    ? (place.number ?? place.id) + ' · ' + (islandSection || cut || kind === 'bunker' ? place.title : label) : label;
                if (kind === 'dornenwall') spots.children[i].textContent = place.number ?? place.id;
                spots.children[i].setAttribute('aria-label', spots.children[i].textContent + ' ' + (numbered ? place.title : label));
            });
        }
        back.textContent = kind === 'gruft' ? 'Zurück zur Gruft' : 'Zurück zur Karte';
        description.hidden = !section && !distant;
        const select = i => {
            current = i;
            const target = targets[i];
            if (!section && !distant) {
                close();
                choose(target.id);
                return;
            }
            for (const list of [spots, choices]) {
                [...list.children].forEach((el, j) => el.setAttribute('aria-pressed', String(i === j)));
            }
            const item = before ? target.before : target;
            find('h3').textContent = (target.number ?? target.id ?? i + 1) + ' · ' + item.title;
            find('p').textContent = item.body;
            const source = find('[data-plate-source]');
            source.hidden = !islandSection && !cut && !distant && !spheres && kind !== 'bunker';
            source.textContent = islandSection || cut || distant || kind === 'bunker' ? [item.source, islandSection && item.location, item.state].filter(Boolean).join(' · ')
                : before ? 'MX 15 · Historischer Vergleich' : 'MX 15 · Rekonstruktion 2556';
        };
        targets.forEach((item, i) => {
            for (const list of [spots, choices]) {
                const b = document.createElement('button');
                b.type = 'button';
                if (list === spots) {
                    b.textContent = item.number ?? item.id ?? String(i + 1);
                    if (positions || cut || kind === 'dornenwall') b.dataset.spot = item.id;
                    const [x, y] = item.position ?? [item.x, item.y ?? 78];
                    // Keep the entire 44px hit area on the image even on narrow phones.
                    b.style.left = `clamp(22px, ${x}%, 100% - 22px)`;
                    b.style.top = `clamp(22px, ${y}%, 100% - 22px)`;
                    if (captions) {
                        b.dataset.caption = item.short ?? item.title;
                        b.classList.toggle('is-right', x > 72);
                    }
                }
                b.addEventListener('click', () => select(i));
                list.append(b);
            }
        });
        draw();
        if (section || distant) select(current);
        if (spheres) compare.onclick = () => {
            before = !before;
            draw();
            select(current);
        };
        if (kind === 'kalter-sund' || kind === 'maennerinsel') compare.onclick = () => {
            clear();
            open(kind === 'kalter-sund' ? 'maennerinsel' : 'kalter-sund', data, url);
        };
        if (!dialog.open) dialog.showModal();
        dialog.scrollTop = 0;
    }
    return { open, close };
}
