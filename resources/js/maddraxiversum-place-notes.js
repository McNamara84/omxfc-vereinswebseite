// Die acht früheren Zoomtexte eines Uferabschnitts gehören zu denselben Orten.
// Für gesperrte Ufer liefert der Server weder Namen noch Texte der Schauplätze.
export function shoreNotes(root) {
    const notes = new Map();
    for (const { label, sites, steps } of Object.values(JSON.parse(root.dataset.shoreNotes ?? '{}'))) {
        if (!sites) continue;
        const topics = steps.map(({ title, text, url }) => ({ group: label, title, description: text, url }));
        for (const site of sites) notes.set(site, topics);
    }
    return notes;
}

function showTopics(details, topics, start, reveal) {
    const select = document.createElement('select');
    select.setAttribute('aria-label', 'Thema zum Ort oder zur Region');
    const groups = new Map();
    for (const [id, topic] of Object.entries(topics)) {
        if (!groups.has(topic.group)) {
            const group = document.createElement('optgroup');
            group.label = topic.group;
            groups.set(topic.group, group);
            select.append(group);
        }
        const label = Array.isArray(topics) ? (Number(id) + 1) + ' · ' + topic.title : topic.title;
        groups.get(topic.group).append(new Option(label, id));
    }
    const article = document.createElement('div');
    article.setAttribute('aria-live', 'polite');
    function read() {
        const topic = topics[select.value];
        article.replaceChildren();
        for (const text of [topic.description, topic.note]) {
            if (!text) continue;
            const p = document.createElement('p');
            p.textContent = text;
            article.append(p);
        }
        for (const { heading, text } of topic.more ?? []) {
            const title = document.createElement('h3');
            title.textContent = heading;
            const p = document.createElement('p');
            p.textContent = text;
            article.append(title, p);
        }
        const link = document.createElement('a');
        link.href = topic.url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = topic.sourceLabel ?? 'Im Maddraxikon lesen';
        article.append(link);
    }
    select.addEventListener('change', () => {
        read();
        reveal();
    });
    select.value = start;
    read();
    details.append(select, article);
}

// Pro Ortsblatt ein eigener Knoten. Eine späte Antwort darf kein inzwischen
// geöffnetes Blatt überschreiben und die Kamera bleibt beim Lesen unverändert.
export function placeNotes(place, shore, plans, reveal) {
    const details = document.createElement('details');
    details.className = 'place-notes';
    const summary = document.createElement('summary');
    summary.textContent = 'Hintergrund und Quellen';
    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    details.append(summary, status);
    details.addEventListener('toggle', async () => {
        if (!details.isConnected || details.hasAttribute('aria-busy')) return;
        if (!details.open || !status.isConnected) return reveal();
        status.textContent = 'Hintergrund wird geladen …';
        details.setAttribute('aria-busy', 'true');
        try {
            if (!shore) await plans.load(place.planAtlas);
            if (!details.isConnected) return;
            showTopics(details, shore ?? plans.topics(place.planAtlas), place.mapTopic ?? 0, reveal);
            status.remove();
        } catch {
            status.textContent = 'Laden fehlgeschlagen. Zum Wiederholen erneut aufklappen.';
        } finally {
            details.removeAttribute('aria-busy');
            if (details.isConnected) reveal();
        }
    });
    return details;
}
