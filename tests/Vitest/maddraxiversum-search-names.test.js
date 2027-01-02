import { expect, it } from 'vitest';
import labels from '../../resources/maps/maddraxiversum/labels.json';
import places from '../../resources/maps/maddraxiversum/places.json';
import searchNames from '../../resources/maps/maddraxiversum/label-search-names.json';

const free = Object.values(labels).flat().filter(label => !label.place);
const place = name => places.find(item => item.name === name);

it('keeps present-day place names apart from the aliases that reveal wiki cities', () => {
    expect(place('Coellen')).toMatchObject({ aliases: ['Coellen (Coellen-Welt)'], searchNames: ['Köln'] });
    expect(place('Baarmen').searchNames).toEqual(['Barmen', 'Wuppertal']);
    expect(place('Saan’tono')).toMatchObject({ aliases: ['Santoonio', "Saan'tono"], searchNames: ['San Antonio'] });
    expect(place('Steinviadukt').aliases).toEqual(['Viadukt über dem Arkansas River']);
    expect(place('Westufer').aliases).toEqual(['Westufer des Miispii']);
    expect(place('Tal der Nebel').searchNames).toEqual(['Canton Lake']);
    expect(place('Bahnhof').searchNames).toEqual(['Santa Fe Depot', 'Bahnhof Oklahoma City']);
    expect(place('Dam').searchNames).toEqual(['Hoover-Damm', 'Hoover Dam']);
    expect(place('Reeno').searchNames).toEqual(['Reno']);
    expect(place('MA’DALAY’AY').searchNames).toEqual(['Mandalay Bay']);
    expect(place('SEESAWS PALLAS').searchNames).toEqual(['Caesars Palace']);
    expect(place('El’ay').searchNames).toEqual(['Los Angeles']);
    expect(place('Moontey').searchNames).toEqual(['Monterey']);
    expect(place('Pootland').searchNames).toEqual(['Portland']);
    expect(place('Sjettle').searchNames).toEqual(['Seattle']);
    expect(place('Spees’Nhidl').searchNames).toEqual(['Space Needle']);
    expect(place('Wenkuuwa').searchNames).toEqual(['Vancouver']);
    expect(place('Merril Building').searchNames).toEqual(['Stadthaus', 'Reich der Tausend']);
    expect(place('Citysphere 01').searchNames).toEqual(['Mayo', 'Central Tower', 'Citysphere']);
    expect(place('Dawson').searchNames).toEqual(['Dawson City', 'De Broglie Enterprises']);
    expect(place('Berbow').searchNames).toEqual(['Blauer Fishmanta’kan', 'Horn von Kanda']);
    expect(place('GRÜNs Wald').searchNames).toEqual(['Wald bei Fort Yukon']);
    expect(place('Fort McPherson').searchNames).toEqual(['Teet’lit Zhen', 'NWTPC', 'Kryo 3']);
    expect(place('Dorf der Inuit').searchNames).toContain('Qasgig');
    expect(place('Namenlose Stadt').searchNames).toContain('Stapletons Haus');
    expect(place('Quelle des Ko’yma').searchNames).toContain('Quelle der Kolyma');
    expect(place('Nydda').searchNames).toContain('Bahnhof von Nydda');
    expect(place('Myschkin-Ruine').searchNames).toContain('Labyrinth unter der Ruine');
    expect(place('Chanty-Mansijsk').searchNames).toContain('Jugra');
    expect(place('Syktywkar').searchNames).toContain('Syktyvkar');
    expect(place('Manaraga').searchNames).toContain('Bärentatze');
    expect(place('Perm I').searchNames).toContain('Großer Peter');
    expect(place('Kams’koe-See').searchNames).toContain('Kama-Stausee');
    expect(place('Waarza').searchNames).toContain('Warschau');
    expect(place('Gdaans').searchNames).toContain('Danzig');
    expect(place('Gdaans').aliases).toEqual(['Dansk']);
    expect(place('Konrburg').aliases).toEqual(['Kungsberch']);
    expect(place('Oda').searchNames).toContain('Oder');
    expect(place('Ural').searchNames).toContain('Uraal');
    expect(place('Tura-Pass').searchNames).toContain('Tura Pass');
    expect(places.filter(item => item.searchNames)).toHaveLength(174);
    for (const { name, aliases = [], searchNames: today = [] } of places) {
        expect(today.filter(value => [name, ...aliases].includes(value))).toEqual([]);
    }
});

it('lists present-day names only for free-standing map names', () => {
    expect(Object.keys(searchNames).filter(name => !free.some(label => label.name === name))).toEqual([]);
    expect(searchNames.Graancan).toEqual(['Grand Canyon']);
    expect(searchNames['Sonoora-Wüste']).toEqual(['Sonora-Wüste']);
    expect(searchNames['Glücksmeile']).toEqual(['Las Vegas Strip']);
    expect(searchNames['Nordwest-Territorium']).toEqual(['Nordwest-Territorien', 'Northwest Territories']);
    expect(searchNames['Großer Bärensee']).toEqual(['Great Bear Lake']);
    expect(searchNames.Ural).toEqual(['Uraal']);
    expect(searchNames['Region Perm']).toContain('Oblast Perm');
    expect(searchNames.Poolen).toEqual(['Polen', 'Polskaa', 'Pollska']);
    expect(searchNames.Swerdlowsk).toContain('Sverdlovsk');
    expect(Object.keys(searchNames)).toHaveLength(102);
    expect(searchNames['Greet Playns']).toEqual(['Great Plains']);
    expect(searchNames).toMatchObject({ Eisgebirge: ['Alpen'], 'Midaa-See': ['Indischer Ozean'], Midmeer: ['Mittelmeer'] });
});

it('tells the Nebelinseln in the Midmeer from those in the Nordmeer', () => {
    expect(free.filter(label => label.name === 'Nebelinseln').map(label => [label.lat > 70, label.searchName])).toEqual([
        [true, undefined], [true, undefined], ...Array(4).fill([false, 'Nebelinseln (Midmeer)']),
    ]);
});
