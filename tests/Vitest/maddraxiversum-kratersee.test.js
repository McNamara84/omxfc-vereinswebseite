import { afterEach, expect, it, vi } from 'vitest';
import L from 'leaflet';
import { mountKratersee } from '../../resources/js/maddraxiversum-kratersee';
import guide from '../../resources/maps/maddraxiversum/kratersee-guide.json';
import catalog from '../../resources/maps/maddraxiversum/places.json';

const find = selector => document.querySelector(selector);
let controller;

function mount(data, offers, purchased) {
    document.body.innerHTML = `<section>
        <div id="map"></div>
        <nav data-kratersee hidden><div data-shores></div><div data-stages></div><button data-close-guide></button></nav>
        <button aria-controls="map-settings"></button>
        <div id="map-settings"><button data-open-guide hidden></button></div>
        <input data-maddraxiversum-fog type="checkbox" checked>
        <aside data-guide-card hidden><small></small><h2 tabindex="-1"></h2><p></p><a></a><button data-guide-next></button></aside>
    </section>`;
    const root = find('#map');
    if (offers) root.dataset.countryOffers = JSON.stringify(offers);
    find('nav').dataset.kratersee = JSON.stringify(data);
    controller = new AbortController();
    const map = Object.assign(new L.Evented(), {
        getCenter: () => [47, 2], getZoom: () => 5, setView: vi.fn(), invalidateSize: vi.fn(),
    });
    const places = {
        close: vi.fn(), searchable: () => catalog,
        show: vi.fn(place => map.fire('placepanelchange', { place })),
    };
    mountKratersee(root, map, places, controller.signal, purchased);
    return { root, places, map };
}

afterEach(() => {
    controller.abort();
    document.body.replaceChildren();
});

it('navigates the whole atlas in the existing map and returns to the previous viewport', () => {
    const { places, map } = mount(guide);
    map.fire('placepanelchange', { place: 'Berlin' });
    find('[data-open-guide]').click();
    expect(find('h2').textContent).toBe('Kratersee');
    expect(document.activeElement).toBe(find('h2'));
    expect(find('small').textContent).toContain('Kostenlos');
    for (const [index, region] of Object.values(guide).entries()) {
        const tab = find('[data-shores]').children[index];
        tab.click();
        expect(tab.getAttribute('aria-pressed')).toBe('true');
        for (const step of region.steps) {
            expect(find('p').textContent).toBe(step.text);
            expect(find('a').href).toBe(step.url);
            expect(map.setView).toHaveBeenLastCalledWith([step.lat, step.lon], step.zoom, { animate: false });
            find('[data-guide-next]').click();
        }
        expect(places.show).toHaveBeenLastCalledWith(region.sites[0]);
        for (const [i, name] of region.sites.entries()) {
            const item = find('[data-stages]').children[i + 8];
            item.click();
            expect(item.getAttribute('aria-pressed')).toBe('true');
            expect(places.show).toHaveBeenLastCalledWith(name);
            expect(map.setView.mock.lastCall[1]).toBe(12);
            expect(find('[data-guide-card]').hidden).toBe(true);
        }
    }
    map.fire('placepanelchange', { place: 'Berlin' });
    expect(find('[data-stages] [aria-pressed="true"]')).toBeNull();
    find('[data-close-guide]').click();
    expect(map.setView).toHaveBeenLastCalledWith([47, 2], 5, { animate: false });
    expect(document.activeElement).toBe(find('[data-open-guide]'));
    controller.abort();
    expect(find('[data-shores]').childElementCount).toBe(0);
});

it('uses only current offers, respects the fog switch and never opens hidden sites', () => {
    const offer = { title: 'Kore', country: 'kore', cost: 20 };
    const { root, places, map } = mount({ sea: guide.sea, kore: { label: 'Kore' } }, [offer], 'kore');
    const request = vi.fn();
    root.addEventListener('countryrequest', request);
    expect(find('nav').hidden).toBe(true);
    find('[data-open-guide]').click();
    const button = () => find('[data-shores] button:last-child');
    expect(button().title).toBe('20 Baxx');
    button().click();
    expect(request.mock.calls[0][0].detail).toBe('kore');
    expect(places.show).not.toHaveBeenCalled();
    const fog = find('input');
    fog.click();
    expect(button().hidden).toBe(true);
    fog.click();
    root.dataset.countryOffers = JSON.stringify([{ ...offer, title: 'Halbinsel im Osten', notice: 'Demnächst' }]);
    root.dispatchEvent(new Event('countryofferschange'));
    expect(button().title).toBe('Demnächst');
    expect(button().getAttribute('aria-label')).toBe('Kore · Halbinsel im Osten · Demnächst');
    root.dataset.countryOffers = '[]';
    root.dispatchEvent(new Event('countryofferschange'));
    expect(button().hidden).toBe(true);
    places.searchable = () => [];
    find('[data-stages]').children[8].click();
    expect(places.show).not.toHaveBeenCalled();
    map.fire('millanopen');
    expect(find('nav').hidden).toBe(true);
});

it('resumes an unlocked shore on Z5 after a purchase', () => {
    const { map } = mount(guide, undefined, 'jakutien');
    expect(map.setView).toHaveBeenCalledWith([66, 133], 5, { animate: false });
    expect(find('h2').textContent).toBe('Jakutien');
    find('#map-settings').hidden = true;
    find('[data-close-guide]').click();
    expect(document.activeElement).toBe(find('[aria-controls="map-settings"]'));
});
