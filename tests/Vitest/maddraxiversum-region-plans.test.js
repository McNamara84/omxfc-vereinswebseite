import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import http from '../../resources/js/http/client';
import arizona from '../../resources/maps/maddraxiversum/arizona.json';
import cityPlanTemplate from '../../resources/views/maddraxiversum/city-plan.blade.php?raw';
import { mountRegionPlans } from '../../resources/js/maddraxiversum-region-plans';

vi.mock('../../resources/js/http/client', () => ({ default: { get: vi.fn() } }));

let controller, root, html;
const dialogs = () => document.querySelectorAll('[data-city-plan]');
const mount = () => mountRegionPlans(root, document.querySelector('#labels'), document.querySelector('#fog'), controller.signal);

beforeEach(() => {
    controller = new AbortController();
    document.body.innerHTML = `<main>
        <div id="map" data-region-plans='["arizona"]' data-region-plan-url="/plan/__atlas__?review=token"></div>
        <input id="labels" type="checkbox" checked><input id="fog" type="checkbox" checked></main>`;
    root = document.querySelector('#map');
    const template = document.createElement('template');
    template.innerHTML = cityPlanTemplate.replace(/{{.*?}}/g, '');
    const dialog = template.content.querySelector('[data-city-plan]');
    dialog.dataset.atlas = 'arizona';
    dialog.dataset.cityPlan = JSON.stringify(arizona);
    html = dialog.outerHTML;
    http.get.mockImplementation(async () => ({ data: html }));
    HTMLDialogElement.prototype.close = vi.fn(function () { this.open = false; });
});

afterEach(() => controller.abort());

it('loads a plan once and reuses it', async () => {
    const plans = mount();
    expect(plans.dialog('arizona')).toBeUndefined();
    await Promise.all([plans.load('arizona'), plans.load('arizona')]);
    await plans.load('arizona');
    expect(http.get).toHaveBeenCalledOnce();
    expect(http.get).toHaveBeenCalledWith('/plan/arizona?review=token', { signal: controller.signal });
    expect(dialogs()).toHaveLength(1);
    expect(plans.dialog('arizona')).toBe(dialogs()[0]);
    expect(dialogs()[0].parentElement).toBe(root.parentElement);
});

it('knows which plans the server offers', () => {
    const plans = mount();
    expect(plans.has('arizona')).toBe(true);
    expect(plans.has('nevada')).toBe(false);
    delete root.dataset.regionPlans;
    expect(mount().has('arizona')).toBe(false);
});

it('asks again after a failed request', async () => {
    http.get.mockRejectedValueOnce(new Error('HTTP 503'));
    const plans = mount();
    await expect(plans.load('arizona')).rejects.toThrow('HTTP 503');
    await plans.load('arizona');
    expect(dialogs()).toHaveLength(1);
});

it('removes loaded dialogs when the page is left', async () => {
    const plans = mount();
    await plans.load('arizona');
    controller.abort();
    expect(dialogs()).toHaveLength(0);
});

it('ignores an answer that arrives after the page was left', async () => {
    let answer;
    http.get.mockReturnValue(new Promise(resolve => { answer = resolve; }));
    const pending = mount().load('arizona');
    controller.abort();
    answer({ data: html });
    await expect(pending).rejects.toThrow();
    expect(dialogs()).toHaveLength(0);
});
