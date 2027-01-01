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
        const catalog = JSON.parse(dialog.dataset.cityPlan);
        // Unbeschriftete Kartenausschnitte liefern die Texte fürs Ortsblatt.
        // Historische Pläne besitzen eigene Zeichnungen oder zusätzliche Ortsmarken.
        const topics = {};
        for (const [id, section] of Object.entries(catalog.sections)) {
            if (section.diagramImage || section.profile || section.schema || section.points?.length || section.scale > 1) continue;
            if (id !== 'owned' && !section.worldOnly) topics[id] = section;
            // Die älteren Ortspläne verweisen intern auch auf ihre Umgebungsbilder.
            if (catalog.worldMap) delete catalog.sections[id];
        }
        if (!Object.keys(catalog.sections).length) {
            plans.set(atlas, { topics });
            return;
        }
        root.parentElement.append(dialog);
        plans.set(atlas, { topics, ...mountCityPlan(dialog, catalog, labelsToggle, fogToggle, signal) });
        signal.addEventListener('abort', () => dialog.remove(), { once: true });
    }

    return {
        has: atlas => available.has(atlas),
        topics: atlas => plans.get(atlas)?.topics,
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
            for (const plan of plans.values()) plan.setFog?.(active);
        },
    };
}
