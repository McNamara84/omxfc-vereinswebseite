const kinds = {
    continent: 'Kontinent', sea: 'Gewässer', island: 'Insel', range: 'Gebirge', peak: 'Berg',
    landscape: 'Landschaft', country: 'Gebiet', region: 'Gebiet',
};
const transcribed = { ä: 'ae', ö: 'oe', ø: 'oe', ü: 'ue' };

function normalize(text) {
    return text.toLowerCase()
        .replace(/[’'´`]/g, '')
        .normalize('NFD').replace(/\p{M}/gu, '')
        .replaceAll('ß', 'ss').replaceAll('ø', 'o')
        .replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
}

const compact = text => text.replaceAll(' ', '');

// „Köln“ ist als „koln“ und als „koeln“ auffindbar.
function keys(name) {
    const long = name.toLowerCase().normalize('NFC').replace(/[äöøü]/g, letter => transcribed[letter]);
    return [...new Set([normalize(name), normalize(long)])].map(words => ({ words: ' ' + words, joined: compact(words) }));
}

export const isSearchable = query => compact(normalize(query)).length > 1;

function createEntry(data) {
    const terms = (names, via) => names.map(name => ({ keys: keys(name), via: via ? name : null }));
    return { ...data, terms: [...terms(data.own, false), ...terms(data.other, true)] };
}

export function placeEntries(places) {
    return places.map(({ name, mapName, aliases, searchNames, category }) => createEntry({
        kind: 'place',
        name,
        own: mapName ? [name, mapName] : [name],
        // Wiki-Titel tragen teils einen Klammerzusatz wie „(Coellen-Welt)“.
        other: [...(aliases ?? []).map(alias => alias.replace(/\s*\([^)]*\)$/, '')), ...(searchNames ?? [])],
        category: category ?? 'Ortsblatt noch gesperrt',
    }));
}

export function labelEntries({ levels, searchNames = {} }) {
    const groups = new Map();
    for (const [level, labels] of Object.entries(levels)) {
        for (const { name, searchName = name, kind, place, lat, lon } of labels) {
            // Einzelheiten eines geöffneten Ortsblatts sind keine eigenen Ziele.
            if (place) continue;
            if (!groups.has(searchName)) {
                groups.set(searchName, {
                    kind: 'label', name: searchName, own: [searchName], other: searchNames[name] ?? [],
                    category: kinds[kind] ?? 'Landschaft', anchors: [],
                });
            }
            groups.get(searchName).anchors.push({ zoom: Number(level), lat, lon });
        }
    }
    return [...groups.values()].map(createEntry);
}

function rank({ words, joined }, query, joinedQuery) {
    if (joined === joinedQuery) return 0;
    if (joined.startsWith(joinedQuery)) return 1;
    if (words.includes(' ' + query)) return 2;
    return joined.includes(joinedQuery) ? 3 : Infinity;
}

export function searchEntries(entries, query, limit = 8) {
    if (!isSearchable(query)) return { total: 0, results: [] };
    const words = normalize(query);
    const joined = compact(words);
    const hits = [];
    for (const entry of entries) {
        let best = null;
        for (const { keys: variants, via } of entry.terms) {
            const value = Math.min(...variants.map(key => rank(key, words, joined)));
            // Bei gleichem Rang gilt der zuerst geprüfte Kartenname.
            if (value < (best?.rank ?? Infinity)) best = { entry, via, rank: value };
        }
        if (best) hits.push(best);
    }
    hits.sort((a, b) => a.rank - b.rank || Boolean(a.via) - Boolean(b.via) || a.entry.name.localeCompare(b.entry.name, 'de'));
    return { total: hits.length, results: hits.slice(0, limit).map(({ entry, via }) => ({ entry, via })) };
}

export function labelTarget({ anchors }, { zoom, lat, lon }) {
    const levels = [...new Set(anchors.map(anchor => anchor.zoom))].sort((a, b) => a - b);
    // Große Namen verschwinden beim Heranzoomen, kleine erscheinen erst dort.
    const wanted = Math.max(levels[0], Math.min(zoom, levels[0] + 2));
    const level = levels.reduce((best, value) => Math.abs(value - wanted) < Math.abs(best - wanted) ? value : best);
    const distance = anchor => {
        const turn = Math.abs(anchor.lon - lon) % 360;
        return Math.hypot(anchor.lat - lat, Math.min(turn, 360 - turn) * Math.cos(lat * Math.PI / 180));
    };
    return anchors.filter(anchor => anchor.zoom === level)
        .reduce((best, anchor) => distance(anchor) < distance(best) ? anchor : best);
}
