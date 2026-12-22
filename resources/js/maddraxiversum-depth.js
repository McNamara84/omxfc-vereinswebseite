// Im Ortsblatt von Torkur verläuft der Schnitt durch den Stadtpunkt.
// Die übrigen Profile sind auf den jeweiligen Kartenausschnitt zentriert.
export function depthProfile({ km, depths, caption, centerDepth = depths[Math.floor(depths.length / 2)] }) {
    const figure = document.createElement('figure');
    figure.className = 'place-depth-profile';
    const heading = document.createElement('figcaption');
    heading.textContent = `Meeresboden · ${km} km von West nach Ost`;
    const bars = document.createElement('div');
    const center = Math.floor(depths.length / 2);
    const point = caption ? 'Schnittmitte' : 'Stadtpunkt';
    bars.setAttribute('role', 'img');
    bars.setAttribute('aria-label', `Westen ${depths[0]} m, ${caption ? 'Mitte' : 'Stadt'} ${centerDepth} m, Osten ${depths.at(-1)} m Tiefe`);
    const top = Math.min(...depths) - 5;
    const bottom = Math.max(...depths) + 5;
    for (const [index, depth] of depths.entries()) {
        const bar = document.createElement('span');
        bar.style.height = (bottom - depth) / (bottom - top) * 100 + '%';
        if (index === center) bar.className = 'at-city';
        bars.append(bar);
    }
    const source = document.createElement('small');
    source.textContent = `${point} ca. ${centerDepth} m · Modell aus NOAA ETOPO mit +8 m Meeresspiegel, vertikal überhöht.`;
    if (caption) source.prepend(caption + ' ');
    figure.append(heading, bars, source);
    return figure;
}
