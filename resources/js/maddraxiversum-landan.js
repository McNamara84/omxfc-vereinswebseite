import L from 'leaflet';
import '../css/maddraxiversum-landan.css';

const island = [51.5142, -0.08843];
const towers = [[51.5064, -0.0769], [51.5046, -0.0731]];

export const landanTargets = {
    stadt: [[51.5073, -0.126], 13],
    landan: [island, 16],
    westminster: [[51.4998, -0.1245], 16],
    landanBunker: [[51.49975, -0.12538], 17],
    westen: [[51.494, -0.165], 14],
    museum: [[51.5194, -0.127], 16],
    themse: [[51.502, -0.107], 15],
};

// Measure after the side panel takes its grid cell. Reserve the top switches,
// attribution and feedback control before choosing the largest whole zoom.
export function lakeView(map) {
    const { x, y } = map.getSize();
    for (let zoom = 16; zoom >= 13; zoom--) {
        const area = L.bounds([island, ...towers].map(p => map.project(p, zoom)));
        const span = area.getSize();
        if (zoom === 13 || (span.x + 98 <= x && span.y + 112 <= y)) {
            return [map.unproject(area.getCenter().subtract([0, 9]), zoom), zoom];
        }
    }
}

// Keep the island's steps and the gate visible. On small screens the same
// two targets must also clear the compass above and the credits below.
export function landanPinY(id, y, zoom, height) {
    if (zoom < 15 && id === '05') return Math.max(79, y + 26);
    if (zoom < 15 && id === '08') return y + 14;
    if (id === '05' || id === '29') return y + Math.min(height / 4, 33 * 2 ** (zoom - (id === '05' ? 14 : 16)));
    if (id === '08' && zoom >= 15) return y + Math.min(height / 5, 47 * 2 ** (zoom - 15));
    return y - 23;
}

export function landanRegion({ lat, lng }, zoom) {
    if (lng > -0.102 && lat > 51.498) return 'landan';
    if (zoom < 14) return 'stadt';
    if (lng < -0.14 && lat < 51.515) return 'westen';
    if (lat > 51.513) return 'museum';
    if (lng < -0.117 && lat < 51.506 && lat > 51.493) return 'westminster';
    return 'themse';
}

export const landanAtlas = {
    name: 'Landán',
    region: landanRegion,
    tabs: { stadt: 'Stadt', landan: 'Kratersee', westminster: 'Westminster', westen: 'Westen', museum: 'Museum', themse: 'Themse' },
    compact: { landan: 'See', museum: 'Nord', themse: 'Süd' },
    groups: [['Kratersee und Tamms', 0, 13], ['Museen, Wald und Tschelsi', 13, 25],
        ['Unter Westminster', 25, 37], ['Umland von Landán', 37, 45]],
    landmarks: ['04', '05', '08', '14', '23', '26', '28', '29'],
    priority: ['05', '08', '29', '14', '23', '04', '26', '31', '19', '01', '07', '28', '13', '18', '24'],
    sections: {
        landan: ['Kratersee', 'Im Krater der City', 'Die Tempelinsel liegt still im See. Am Südrand öffnet sich der Wall zur Tamms. Weiter östlich stehen die beiden Türme der zerbrochenen Tower Bridge.', ['05', '08']],
        stadt: ['Stadt', 'Die Lagune von Landán', 'Zwischen Tschelsi und der Tower Bridge hat die Tamms ganze Viertel verschluckt. Im Norden steigen die bewaldeten Ufer aus dem Wasser.', ['04', '29', '23']],
        westminster: ['Westminster', 'Vor dem Bunkertor', 'Hinter dem schiefen Uhrturm liegt der Zugang der Community London. Vom Bunker führt ein Geheimgang zum Sockel der Westminster Bridge.', ['29', '28', '31']],
        westen: ['Westen', 'Vom Wald bis Tschelsi', 'Vom Hyde Park reicht der Urwald bis an die Ruinen des Palasts. Am Ufer liegt der unfertige Schiffsrumpf der Lords.', ['19', '23', '25d']],
        museum: ['Bloomsbury', 'Das Haus des Todes', 'Vor der Säulenfront steht schlammiges Wasser. Durch die Ruinen führt der Weg zur Halle des Rattenkönigs.', ['14', '17', '18']],
        themse: ['Themse', 'Über den Dächern von Southwark', 'Ein Eluu kreist über den letzten Brückenpfeilern. Zwischen den versunkenen Häusern verzweigen sich die Kanäle.', ['13', '03', '02']],
    },
};

// A stable key identifies a single description. The visible number belongs to
// the entire group, including the two hill settlements on the regional plate.
export function landanLocations(places) {
    return places.flatMap(place => [place, ...(place.alternatives ?? [])]
        .map(site => ({ ...site, number: place.id })));
}
