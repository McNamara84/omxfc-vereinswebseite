import L from 'leaflet';
import '../css/maddraxiversum-parii.css';

const tower = [48.85837, 2.29448];
const palace = [48.8625768, 2.337052];

export const pariiTargets = {
    parii: [[48.86046, 2.315766], 15],
    pariiStadt: [[48.8556, 2.3249], 13],
    turm: [[48.860516, 2.29448], 16],
    palast: [[48.8606, 2.337653], 16],
    pariiInsel: [[48.853005, 2.349884], 16],
    sante: [[48.835777, 2.341987], 16],
    gassen: [[48.847075, 2.316195], 16],
    eccon: [[49.06603, 2.25929], 15],
};

// Compute the view after Leaflet has measured the remaining space beside
// the story. Reserve two touch targets and room above the palace for its label.
export function seineView(map) {
    const { x, y } = map.getSize();
    for (let zoom = 15; zoom >= 13; zoom--) {
        const area = L.bounds([tower, palace].map(p => map.project(p, zoom)));
        const span = area.getSize();
        if (zoom === 13 || (span.x + 70 <= x && span.y + 170 <= y)) {
            return [map.unproject(area.getCenter().subtract([0, 20]), zoom), zoom];
        }
    }
}

function region(point, zoom) {
    if (point.lat > 49.046 && Math.abs(point.lng - 2.25929) < .04) return 'eccon';
    if (L.latLng(point).distanceTo(tower) > 9500) return 'pariiWall';
    if (zoom >= 16) {
        const areas = ['turm', 'palast', 'pariiInsel', 'sante', 'gassen'];
        const distance = key => L.latLng(point).distanceTo(pariiTargets[key][0]);
        return areas.reduce((a, b) => distance(a) < distance(b) ? a : b);
    }
    const distance = L.latLng(pariiTargets.parii[0]).distanceTo(point);
    return distance < (zoom === 15 ? 3400 : 500) ? 'parii' : 'pariiStadt';
}

export const pariiAtlas = {
    name: 'Parii',
    region,
    tabs: { pariiWall: 'Wall', pariiStadt: 'Stadt', parii: 'Seine', turm: 'Turm', palast: 'Palast', pariiInsel: 'Insel', sante: 'La Sante', gassen: 'Gassen' },
    groups: [['Stadt und Seine', 0, 14], ['Palast und Anleger', 14, 20], ['Am Eiffelturm', 20, 28], ['Am Dornenwall', 28, 34]],
    landmarks: ['01', '02', '03', '07', '10', '38'],
    priority: ['31', '01', '02', '03', '07', '10', '38', '39', '30', '29', '23', '28', '05', '06', '12'],
    sections: {
        parii: ['An der Seine', 'Zwischen Turm und Palast', 'Über dem Fluss glänzt die Glaspyramide. Am anderen Ufer ragt der unversehrte Eiffelturm aus einem Geflecht toter Dornen.', ['01', '02']],
        pariiWall: ['Dornenwall', 'Ein Kreis von 50 km', 'Der Eiffelturm steht im Zentrum. Bis zur verdorrten Hecke sind es 25 Kilometer. Vier Knochenhügel markieren die Durchbrüche.', ['38', '08']],
        pariiStadt: ['Stadtkern', 'Innerhalb des Rings', 'Die alte Stadtautobahn umschließt die Nesthäuser. Südlich der Seine leuchtet die rote Kuppel von La Sante.', ['07', '03']],
        eccon: ['Eccon', 'Am nördlichen Wall', 'Am Rand der Lichtung liegt die Festung des Gesandten Xikarrh. Eine Bresche im Holz zeigt, wo die ersten Angreifer eindrangen.', ['39', '47a']],
        turm: ['Eiffelturm', 'Die letzte Zuflucht', 'Unter dem Turm treffen die Kanäle zusammen. Hoch über den Dächern ist die Station erhalten, in der Matt und seine Gefährten überlebten.', ['32', '29']],
        palast: ['Königspalast', 'Unter der Pyramide', 'Vom leeren Steg führen die Stufen zum Palast. Durch das Glas fällt Licht auf den Thron von König Raouur.', ['24', '28']],
        pariiInsel: ['Notre-Dame', 'Die Insel im Strom', 'Zwei mächtige Türme überragen den Fluss. Eine Brücke aus Stein verbindet die bewachsene Insel mit den Gassen am Ufer.', ['05', '10']],
        sante: ['La Sante', 'Unter der roten Kuppel', 'Jenseits des verwilderten Parks liegt das Gefängnis. Vier Ziegelflügel strahlen von der Mitte aus, umgeben von einer hohen Mauer.', ['07', '06']],
        gassen: ['Nesthäuser', 'Gassen aus Lehm', 'Über den alten Steinfassaden stapeln sich Nester aus Holz und Lehm. In der Gasse rostet der Kessel eines verlassenen Lasters.', ['12', '01']],
    },
};

export function pariiLocations(places) {
    return places.flatMap(place => place.alternatives
        ? [place, ...place.alternatives.map(site => ({ ...site, number: place.id }))] : [place]);
}

export function pariiPin(place, sewer) {
    if (place.id === '01') return !sewer;
    if (place.id === '31') return sewer;
    return !place.section || place.id === '23';
}

// On the perspective city sheet the raised roofs and the island are offset
// from their ground points. Only shift the visible badge, never the location
// used to move the camera, report an issue or open the section.
const cityOffsets = {
    '02': [10, -290], '03': [0, -235], '06': [-185, 140], '07': [690, 0],
};

export function pariiBadge(point, id, region, zoom) {
    if (zoom >= 15 || region !== 'pariiStadt' || !cityOffsets[id]) return point;
    return point.add(L.point(cityOffsets[id]).multiplyBy(2 ** (zoom - 15)));
}

export function pariiPaths(map, lines, sewer, id) {
    const group = L.layerGroup().addTo(map);
    function trace(points, color, dashArray) {
        const path = points.map(([lng, lat]) => [lat, lng]);
        const options = { interactive: false, lineCap: 'round', lineJoin: 'round' };
        L.polyline(path, { ...options, weight: 6, color: '#0c2b33', opacity: .8 }).addTo(group);
        L.polyline(path, { ...options, weight: 3, color, dashArray }).addTo(group);
    }
    if (sewer) trace(lines.sewer, '#77f2ed', '3 8');
    if (id === '04') trace(lines.seine, '#87dce9', '7 6');
    if (id === '08') trace(lines.ring, '#ffc35c', '8 6');
    return group;
}
