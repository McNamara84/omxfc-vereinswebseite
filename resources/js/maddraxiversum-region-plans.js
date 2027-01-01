import http from './http/client';
import { mountCityPlan } from './maddraxiversum-city-plan';

/** Holt die Ortsatlanten der Regionen erst, wenn ein Ort daraus geöffnet wird. */
export function mountRegionPlans(root, labelsToggle, fogToggle, signal) {
    const available = new Set(JSON.parse(root.dataset.regionPlans ?? '[]'));
    const plans = new Map();
    const pending = new Map();

    async function request(atlas) {
        const { data } = await http.get(root.dataset.regionPlanUrl.replace('__atlas__', atlas), { signal });
        signal.throwIfAborted();
        const template = document.createElement('template');
        template.innerHTML = data;
        // Nach einer abgelaufenen Sitzung kommt hier die Anmeldeseite an.
        const dialog = template.content.querySelector('[data-city-plan]');
        if (!dialog) throw new Error('Ungültiger Regionsplan.');
        root.parentElement.append(dialog);
        const filters = dialog.querySelector('[data-plan-filters]');
        if (filters) filters.open = !matchMedia('(max-width: 1150px), (max-height: 615px)').matches;
        // Erst beim Schließen übernehmen. Ein ausgeblendeter Kartenmarker würde
        // sonst auch das gerade geöffnete Ortsblatt samt Dialog schließen.
        for (const input of dialog.querySelectorAll('[data-plan-filter]')) {
            const type = input.dataset.planFilter;
            const selector = type === 'cities' ? '[data-maddraxiversum-cities]' : `[data-place-filter="${type}"]`;
            const source = root.parentElement.querySelector(selector);
            if (!source) continue;
            input.checked = source.checked;
            source.addEventListener('change', () => { input.checked = source.checked; }, { signal });
            dialog.addEventListener('close', () => {
                if (source.checked !== input.checked) source.click();
            }, { signal });
        }
        plans.set(atlas, mountCityPlan(dialog, labelsToggle, fogToggle, signal));
        signal.addEventListener('abort', () => dialog.remove(), { once: true });
    }

    return {
        has: atlas => available.has(atlas),
        dialog: atlas => plans.get(atlas)?.dialog,
        load(atlas) {
            if (plans.has(atlas)) return Promise.resolve();
            if (!pending.has(atlas)) {
                pending.set(atlas, request(atlas).finally(() => pending.delete(atlas)));
            }
            return pending.get(atlas);
        },
        open: (atlas, place, fog) => plans.get(atlas).open(place, fog),
        setFog(active) {
            for (const plan of plans.values()) plan.setFog(active);
        },
    };
}
