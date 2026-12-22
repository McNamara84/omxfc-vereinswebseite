// Beide Polarmeere reichen bis zum Web-Mercator-Rand. Beringsee und
// Ross-Meer bleiben auch jenseits der Datumsgrenze erreichbar.
export const fogBounds = [[-85.051129, -210], [85.051129, 210]];

export function mapLongitude(lon, center, fog) {
    const nearest = lon + 360 * Math.round((center - lon) / 360);
    if (fog && (nearest < fogBounds[0][1] || nearest > fogBounds[1][1])) return lon;
    return nearest;
}
