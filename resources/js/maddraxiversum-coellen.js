import L from 'leaflet';
import '../css/maddraxiversum-coellen.css';

export const coellenTargets = {
    rhein: [[50.938056, 6.956944], 13],
    coellen: [[50.9395434, 6.9629521], 15],
    domviertel: [[50.9401113, 6.9575877], 16],
    westtor: [[50.9402194, 6.9340272], 16],
    schaelsick: [[50.9385969, 6.9784017], 16],
};

export const coellenSections = {
    rhein: ['Umland', 'Das versetzte Land', '2549 wechselten Coellen und das umliegende Land die Welt. Die Siegburger Feste lag genau auf der Grenze. Wähle 2549, um die Dornenhecke zu sehen.', ['32', '33', '34', '39']],
    coellen: ['Coellen', 'Zwei Ufer, eine Stadt', 'Auf der linken Rheinseite ragt der zerbrochene Dom über die Dächer. Die Hozollerbrück führt zur Burg der Roten Funken auf der Schälsick.', ['01', '06', '17']],
    domviertel: ['Domviertel', 'Im Schatten des Doms', 'Zwischen Bahnhof und Rathaus liegt der belebteste Platz der Stadt. Im Westen der Domplatte legt ein Trichter mehrere Kanäle frei.', ['21', '24', '03']],
    westtor: ['Westtor', 'Vor der Stadtmauer', 'Die Aarachnestraße führt aus dem Gedränge vor dem Stadttor zu den verwitterten Gräbern von Melaten.', ['15', '16', '05']],
    schaelsick: ['Schälsick', 'Auf der Schälsick', 'Über den Bäumen ragt die Coellen-Burg auf. Weiter südlich liegt der Einbruchskessel der Hochschule. Das ruhende Portal ist unsichtbar.', ['17', '18']],
};

const actions = {
    rhein: { label: 'In die Stadt', region: 'coellen' },
    coellen: { label: 'Domviertel erkunden', region: 'domviertel' },
    domviertel: { label: 'Zur Domruine', place: '01' },
    westtor: { label: 'Zum Friedhof', place: '16' },
    schaelsick: { label: 'Zum Hochschulkrater', place: '18' },
};

export function coellenAction(region, selected, zoom) {
    if (!selected) return actions[region];
    if (selected.id === '17') return actions.schaelsick;
    if (selected.id !== '18') return null;
    // Keep the crater's single directory entry while zooming into the ruined buildings below its rim.
    return zoom < 18
        ? { label: 'Zum Kesselgrund', center: [50.9348648, 6.9841952], zoom: 18 }
        : { label: 'Zum Kraterrand', place: '18' };
}

export function coellenRegion({ lat, lng }, zoom) {
    if (zoom < 15 || lat > 50.97 || lat < 50.91 || lng < 6.91 || lng > 7.01) return 'rhein';
    if (zoom === 15) return 'coellen';
    if (lng < 6.946) return 'westtor';
    return lng > 6.969 ? 'schaelsick' : 'domviertel';
}

export function coellenPaths(map, catalog, year, sewer, choose) {
    const group = L.layerGroup().addTo(map);
    function draw(path, color, dashArray) {
        const points = path.map(([lng, lat]) => [lat, lng]);
        const line = options => L.polyline(points, { interactive: false, ...options }).addTo(group);
        line({ weight: 7, color: '#152c34', opacity: .8 });
        line({ weight: 3.5, color, dashArray });
        return line;
    }
    if (year === '2549') {
        const wall = draw(catalog.lines.wall, '#b7cc54');
        wall({ interactive: true, weight: 18, opacity: 0, bubblingMouseEvents: false })
            .on('click', () => choose(catalog.wall));
    }
    if (sewer && map.getZoom() >= 15) {
        for (const path of catalog.lines.sewer) draw(path, '#f7c1ff', '9 6');
    }
    return group;
}
