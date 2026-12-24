import L from 'leaflet';
import { detailArea, grids } from './maddraxiversum-millan-bounds';
import '../css/maddraxiversum-inseln.css';

export const inselnTargets = {
    inseln: [[55.8764031, 15.5415399], 13],
    inselnHaupt: [[55.9622503, 15.4368531], 14],
    inselnWest: [[55.8599273, 15.5083465], 15],
    inselnBurg: [[55.8764031, 15.5415399], 16],
    inselnDorf: [[55.8427278, 15.4777065], 16],
    inselnBerg: [[55.9729678, 15.4049364], 16],
    inselnSpeer: [[55.8412941, 15.957734], 16],
    inselnKueste: [[56.161111, 15.5875], 16],
    inselnFels: [[55.7508682, 15.1381126], 16],
    inselnRaalf: [[55.9886815, 15.2925895], 15],
    inselnSpitze: [[55.7659538, 15.9602873], 16],
    inselnErdhuette: [[56.1873253, 15.6139163], 15],
};

export const islandPlaces = {
    inselnBurg: '01', inselnDorf: '02', inselnRaalf: '13', inselnSpitze: '21a',
    inselnSpeer: '21b', inselnErdhuette: '30', inselnFels: '27',
};

export const inselnAtlas = {
    name: 'Dreizehn Inseln',
    tabs: {
        inseln: 'Inseln',
        inselnHaupt: 'Hauptinsel',
        inselnWest: 'Westufer',
        inselnBurg: 'Festung',
        inselnDorf: 'Dorf',
        inselnBerg: 'Waateruu',
        inselnSpeer: 'Speerspitze',
        inselnKueste: 'Kalskroona',
        inselnFels: 'Lou’fer-Rin’go',
    },
    sections: {
        inseln: ['Dreizehn Inseln', 'Im Kalten Sund', 'Zwölf kleinere Inseln säumen die Königinneninsel. Weit draußen im Südwesten ragt ein einsamer Fels aus dem Nebel. Er zählt gesondert.', ['01', '27']],
        inselnHaupt: ['Königinneninsel', 'Vom Meer zum Eis', 'Über den Wäldern steht der weiße Waateruu. Im Süden führt der Weg vom Hafen durch die Dünen hinauf zur Festung.', ['02', '12']],
        inselnWest: ['Westufer', 'Eine knappe Wegstunde', 'Zwischen den Palisaden am Meer und dem Burgtor verläuft ein schmaler Waldweg. Im Süden stürzt ein Bach von den Klippen.', ['01', '02']],
        inselnBurg: ['Königsfestung', 'Der Hof der Königin', 'Der Bergfried wacht über zwei Mauerringe. Unter dem Hof liegen Gänge, die den Nordmännern sechs Winter lang verborgen blieben.', ['35', '02']],
        inselnDorf: ['Hauptsiedlung', 'Hinter der Palisade', 'Zwischen Weiher und Händlerhalle rauchen die Feuer. Vor dem Tor ziehen Reena-Gespanne durch die Dünen zum Hafen.', ['37', '40']],
        inselnBerg: ['Waateruu und Waarli', 'Jenseits des Gletschers', 'Vom Höhlenplateau aus erkennt man den weißen Gipfel. Der Weg nach Waarli führt am Eis vorbei über eine schmale Hängebrücke.', ['11', '12']],
        inselnSpeer: ['Speerspitzen-Insel', 'Vier Dörfer am Meer', 'Zwischen den Pfahlbauten und dem Dorf auf der Landzunge liegt die befestigte Siedlung im Inselinneren.', ['21a', '21d']],
        inselnKueste: ['Kalskroona', 'Fischer im Ruinenwald', 'Dornige Hecken überwuchern die Mauerreste des alten Karlskrona. Am Steg liegen Segelboote mit dem Zeichen der Fischer.', ['29', '30']],
        inselnFels: ['Lou’fer-Rin’go', 'Ein verlassenes Nest', 'Von Raalfs Dorf ist es eine Nacht unter Segeln. Zwischen Untiefen und Wracks erhebt sich der Fels, der früher Eluu-Insel hieß.', ['27', '13']],
    },
    region(point, zoom) {
        if (zoom === 13) return 'inseln';
        const area = detailArea(point, grids.inseln);
        if (area && (zoom >= 16 || !['inselnDorf', 'inselnBurg', 'inselnBerg'].includes(area))) return area;
        if (zoom >= 15 && point.lat < 55.91 && point.lat > 55.79 && point.lng > 15.42 && point.lng < 15.64) return 'inselnWest';
        if (point.lat > 55.79 && point.lat < 56.06 && point.lng > 15.24 && point.lng < 15.66) return 'inselnHaupt';
        return 'inseln';
    },
    groups: [
        ['Königinneninsel', 0, 16], ['Inseln und Sund', 16, 37], ['Küste Sveedis', 37, 41],
        ['Königsfestung', 41, 48], ['Dorf und Westufer', 48, 66], ['Kalter Sund', 66, 76],
    ],
    landmarks: ['01', '02', '11', '21', '27', '28'],
    priority: ['35', '03', '48', '01', '02', '04', '11', '12', '13', '21', '21b', '27', '28', '34', '36', '40'],
};

export function inselnPin(place, secret, zoom, active) {
    if (place.underground && !secret) return false;
    if (active) return true;
    // The main site and the detailed courtyard share a single geographic anchor.
    if (zoom >= 16 && ['01', '02', '21', '37'].includes(place.id)) return false;
    if (secret && ['01', '34'].includes(place.id)) return false;
    return true;
}

export function inselnPaths(map, lines, enabled) {
    if (!enabled) return null;
    const group = L.layerGroup().addTo(map);
    const point = ([lng, lat]) => [lat, lng];
    for (const [name, dashArray] of [['nord', '10 6'], ['sued', '2 7']]) {
        const path = lines[name].map(point);
        L.polyline(path, { interactive: false, color: '#102d38', weight: 6, opacity: .8 }).addTo(group);
        L.polyline(path, { interactive: false, color: '#7af3e3', weight: 3, dashArray }).addTo(group);
    }
    for (const exit of lines.exits) {
        L.circleMarker(point(exit), { interactive: false, radius: 4, color: '#13303a', weight: 2,
            fillColor: '#f4df9c', fillOpacity: 1 }).addTo(group);
    }
    return group;
}
