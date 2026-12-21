// Beide Ufer der Beringsee können in der Bildmitte liegen, der Nordrand
// bleibt unter der Mercator-Grenze. Der Nebel erlaubt keine ganze zweite Welt.
export const fogBounds = [[-73, -210], [84, 210]];

export function mapLongitude(lon, center, fog) {
    const nearest = lon + 360 * Math.round((center - lon) / 360);
    if (fog && (nearest < fogBounds[0][1] || nearest > fogBounds[1][1])) return lon;
    return nearest;
}
