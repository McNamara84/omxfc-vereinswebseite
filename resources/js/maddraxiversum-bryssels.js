import L from 'leaflet';
import '../css/maddraxiversum-bryssels.css';

export const brysselsTargets = {
    beljeq: [[50.8821407, 4.3727574], 13],
    bryssels: [[50.8953519, 4.3430599], 16],
    suedtor: [[50.8937278, 4.3428024], 17],
    bruessel: [[50.843333, 4.363056], 14],
};

export function brysselsRegion({ lat, lng }, zoom) {
    if (zoom < 14) return 'beljeq';
    if (lng > 4.412) return 'haren';
    if (lat < 50.87) return 'bruessel';
    if (zoom < 16) return 'beljeq';
    if (zoom >= 17) {
        if (lng < 4.339 && lat < 50.8945) return 'mini';
        if (lng > 4.345 && lat > 50.895) return 'markt';
        if (lat < 50.8945) return 'suedtor';
    }
    return 'bryssels';
}

export const brysselsAtlas = {
    name: 'Bryssels',
    region: brysselsRegion,
    tabs: { beljeq: 'Umland', bryssels: 'Dorf', kugeln: 'Himmelskugeln', suedtor: 'Südtor', bruessel: 'Alte Stadt' },
    groups: [['Im Dorf', 0, 10], ['Palisade und Tal', 10, 18], ['Wald und alte Stadt', 18, 28],
        ['Am Seekanal', 28, 31], ['Fernziele in Beljeq', 31, 37]],
    landmarks: ['01', '04', '12', '17', '25', '30'],
    priority: ['01', '04', '12', '17', '25', '30', '31', '02', '03', '05', '13', '23', '28', '10'],
    sections: {
        bryssels: ['Bryssels · Beljeq', 'Im Tal der Himmelskugeln', 'Hinter der Palisade duckt sich ein Dorf unter neun schwarzen Kugeln. Vom Markt führt der breite Weg zum Haus des Majistee.', ['04']],
        beljeq: ['Umland', 'Zwischen Wald und Wasser', 'Im Süden liegt Brüssel unter den Bäumen. Jenseits des Waldrands öffnet sich die Ebene bis zum breiten Seekanal.', ['01', '19', '25', '31']],
        suedtor: ['Südtor', 'Vor der Palisade', 'Die alten Altäre am Weg erinnern an die Pilger. Heute stehen Händlerzelte am Tor, gegenüber den Ställen der Frekkeuscher.', ['12', '13', '15', '17']],
        markt: ['Dorfplatz', 'Am Haus des Majistee', 'Eine Androne trägt Felle über die Dächer. An den Kochstellen brennen die Feuer. Wer heute über Bryssels herrscht, ist unbekannt.', ['04', '05', '08']],
        mini: ['Mini-Europa', 'Stadt der Zwerge', 'Neben dem Dorf wachsen Bäume zwischen Tempeln und Türmchen. Ein rostiges Gestänge verrät den kleinen Eiffelturm.', ['17', '12']],
        bruessel: ['Alte Stadt', 'Brüssel unter Bäumen', 'Der Wald verbirgt die alte Stadt. Folge dem Bach vorbei an Mauerresten bis zu den überwachsenen Kuppeln und Bögen.', ['25', '22', '28', '26']],
        haren: ['Am Seekanal', 'Ein Arm des Meeres', 'Das Meer ist acht Meter gestiegen. Östlich der sandigen Ufer erkennt man noch die Startbahnen von Zaventem.', ['30', '29', '31']],
    },
};

// The two paths are visible features of the landscape in 2556.
export function brysselsPaths(map, catalog, selected, choose) {
    const group = L.layerGroup().addTo(map);
    for (const [id, line] of Object.entries(catalog.lines)) {
        const place = catalog.places.find(p => p.id === id);
        if (map.getZoom() < place.minZoom) continue;
        const points = line.map(([lng, lat]) => [lat, lng]);
        if (selected === place) {
            L.polyline(points, { weight: 5, opacity: .8, color: id === '03' ? '#ffd280' : '#9df5f4',
                interactive: false }).addTo(group);
        }
        L.polyline(points, { weight: 18, opacity: 0, bubblingMouseEvents: false })
            .on('click', () => choose(place)).addTo(group);
    }
    return group;
}
