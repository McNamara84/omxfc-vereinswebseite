import { expect, it } from 'vitest';
import { labelEntries, labelTarget, placeEntries, searchEntries } from '../../resources/js/maddraxiversum-search-index';

const place = (name, extra = {}) => ({ name, category: 'Stadt', ...extra });
const label = (name, lat, lon, extra = {}) => ({ name, kind: 'sea', lat, lon, ...extra });
const hits = (entries, query) => searchEntries(entries, query).results.map(({ entry, via }) => via ? `${entry.name} ← ${via}` : entry.name);

const cities = placeEntries([
    place('Skölnirziti', { searchNames: ['Tromsø'] }),
    place('Coellen', { aliases: ['Coellen (Coellen-Welt)'], searchNames: ['Köln'] }),
    place('Pottsdam', { aliases: ['Pottsdam (Stadt)'], searchNames: ['Potsdam'] }),
    place('Nuu’ork', { aliases: ["Nuu'ork", 'New York'] }),
    place('Peersburg', { searchNames: ['St. Petersburg'] }),
]);

it.each([
    ['Köln', ['Coellen ← Köln', 'Skölnirziti']], ['KOELN', ['Coellen ← Köln', 'Skölnirziti']],
    ['tromsö', ['Skölnirziti ← Tromsø']], ["nuu'ork", ['Nuu’ork']], ['new york', ['Nuu’ork ← New York']],
    ['St Petersburg', ['Peersburg ← St. Petersburg']], ['welt', []], ['stadt', []],
])('finds places for %s', (query, expected) => expect(hits(cities, query)).toEqual(expected));

it('accepts places whose optional names are missing or null', () => {
    expect(hits(placeEntries([place('Samarco', { aliases: null }), place('Sambia')]), 'sam')).toEqual(['Samarco', 'Sambia']);
});

it('ranks exact names, beginnings, words and fragments in that order', () => {
    expect(hits(placeEntries(['Newport', 'Dorf Portus', 'Portsmouth', 'Port'].map(name => place(name))), 'port'))
        .toEqual(['Port', 'Portsmouth', 'Dorf Portus', 'Newport']);
});

it('prefers a map name over an equal present-day name and keeps both Portsmouths apart', () => {
    expect(hits(placeEntries([place('Waashton', { aliases: ['Washington'] }), place('Washington')]), 'washington'))
        .toEqual(['Washington', 'Waashton ← Washington']);
    expect(hits(placeEntries([place('Portsmouth (Virginia)', { mapName: 'Portsmouth' }), place('Portsmouth')]), 'portsmouth'))
        .toEqual(['Portsmouth', 'Portsmouth (Virginia)']);
});

it('waits for two characters and caps the list at eight', () => {
    const many = placeEntries(Array.from({ length: 12 }, (_, i) => place('Ort ' + i)));
    expect(searchEntries(many, ' o')).toEqual({ total: 0, results: [] });
    const { total, results } = searchEntries(many, 'ort');
    expect([total, results.length]).toEqual([12, 8]);
});

const catalog = {
    levels: {
        5: [label('Nebelinseln', 78.4, 19.7, { kind: 'island' })],
        6: [label('Beringsee', 58, 170), label('Beringsee', 58, -177)],
        7: [label('Hormus', 26.8, 56.5, { kind: 'island' }), label('Kosikaa', 42.4, 9, { kind: 'island' })],
        9: [label('Nebelinseln', 38.8, 14.9, { kind: 'island', searchName: 'Nebelinseln (Midmeer)' }), label('Kosikaa', 42.5, 9.1, { kind: 'island' })],
        12: [label('Hormus', 26.9, 56.4, { kind: 'island' }), label('Palast', 69.6, 18.9, { place: 'Skölnirziti' })],
    },
    searchNames: { Kosikaa: ['Korsika'] },
};

it('groups map names, skips details of open place cards and names their kind', () => {
    const entries = labelEntries(catalog);
    expect(entries.map(entry => [entry.name, entry.category])).toEqual([
        ['Nebelinseln', 'Insel'], ['Beringsee', 'Gewässer'], ['Hormus', 'Insel'], ['Kosikaa', 'Insel'], ['Nebelinseln (Midmeer)', 'Insel'],
    ]);
    expect(hits(entries, 'korsika')).toEqual(['Kosikaa ← Korsika']);
});

it.each([
    ['Hormus', { zoom: 8, lat: 0, lon: 0 }, { zoom: 7, lat: 26.8, lon: 56.5 }],
    ['Kosikaa', { zoom: 8, lat: 0, lon: 0 }, { zoom: 7, lat: 42.4, lon: 9 }],
    ['Kosikaa', { zoom: 12, lat: 0, lon: 0 }, { zoom: 9, lat: 42.5, lon: 9.1 }],
    ['Beringsee', { zoom: 3, lat: 58, lon: 179 }, { zoom: 6, lat: 58, lon: -177 }],
])('targets a level where %s is written', (name, view, target) => {
    expect(labelTarget(labelEntries(catalog).find(entry => entry.name === name), view)).toEqual(target);
});
