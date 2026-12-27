import { expect, it } from 'vitest';
import labels from '../../resources/maps/maddraxiversum/labels.json';
import places from '../../resources/maps/maddraxiversum/places.json';
import searchNames from '../../resources/maps/maddraxiversum/label-search-names.json';

const free = Object.values(labels).flat().filter(label => !label.place);
const place = name => places.find(item => item.name === name);

it('keeps present-day place names apart from the aliases that reveal wiki cities', () => {
    expect(place('Coellen')).toMatchObject({ aliases: ['Coellen (Coellen-Welt)'], searchNames: ['Köln'] });
    expect(place('Baarmen').searchNames).toEqual(['Barmen', 'Wuppertal']);
    expect(places.filter(item => item.searchNames)).toHaveLength(70);
    for (const { name, aliases = [], searchNames: today = [] } of places) {
        expect(today.filter(value => [name, ...aliases].includes(value))).toEqual([]);
    }
});

it('lists present-day names only for free-standing map names', () => {
    expect(Object.keys(searchNames).filter(name => !free.some(label => label.name === name))).toEqual([]);
    expect(Object.keys(searchNames)).toHaveLength(86);
    expect(searchNames).toMatchObject({ Eisgebirge: ['Alpen'], 'Midaa-See': ['Indischer Ozean'], Midmeer: ['Mittelmeer'] });
});

it('tells the Nebelinseln in the Midmeer from those in the Nordmeer', () => {
    expect(free.filter(label => label.name === 'Nebelinseln').map(label => [label.lat > 70, label.searchName])).toEqual([
        [true, undefined], [true, undefined], ...Array(4).fill([false, 'Nebelinseln (Midmeer)']),
    ]);
});
