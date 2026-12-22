// Beringsee und Ross-Meer reichen über die Datumsgrenze. Im Süden
// reicht der Meeresring um die Antakis bis an den Web-Mercator-Rand.
export const fogBounds = [[-85.051129, -210], [84, 210]];

export function mapLongitude(lon, center, fog) {
    const nearest = lon + 360 * Math.round((center - lon) / 360);
    if (fog && (nearest < fogBounds[0][1] || nearest > fogBounds[1][1])) return lon;
    return nearest;
}
