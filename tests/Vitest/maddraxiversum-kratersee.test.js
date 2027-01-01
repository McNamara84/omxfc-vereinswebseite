import { expect, it, vi } from 'vitest';
import { placeNotes, shoreNotes } from '../../resources/js/maddraxiversum-place-notes';
import guide from '../../resources/maps/maddraxiversum/kratersee-guide.json';

it('makes the regional background available at every matching map marker', () => {
    const notes = shoreNotes({ dataset: { shoreNotes: JSON.stringify(guide) } });
    expect(notes.size).toBe(75);
    for (const { sites, steps } of Object.values(guide)) {
        for (const site of sites) {
            expect(notes.get(site).map(item => item.description)).toEqual(steps.map(step => step.text));
        }
    }
});

it('keeps the free shore text and its sources on the card without exposing locked shores', () => {
    const data = { sea: guide.sea, jakutien: { label: 'Jakutien' } };
    const notes = shoreNotes({ dataset: { shoreNotes: JSON.stringify(data) } });
    expect(notes.size).toBe(12);
    expect(notes.has('Kristallfestung')).toBe(false);
    const name = 'Standort des Wandlers';
    const details = placeNotes({ name }, notes.get(name), null, vi.fn());
    document.body.append(details);
    details.open = true;
    details.dispatchEvent(new Event('toggle'));
    const select = details.querySelector('select');
    expect(select.options).toHaveLength(8);
    select.value = '5';
    select.dispatchEvent(new Event('change'));
    expect(details.textContent).toContain(guide.sea.steps[5].text);
    expect(details.querySelector('a').href).toBe(guide.sea.steps[5].url);
    expect(details.textContent).not.toContain('Kristallfestung');
    expect(document.querySelector('dialog')).toBeNull();
    details.remove();
});
