import millan from '../maps/maddraxiversum/millan/bounds.json';
import zueri from '../maps/maddraxiversum/zueri/bounds.json';
import coellen from '../maps/maddraxiversum/coellen/bounds.json';
import bryssels from '../maps/maddraxiversum/bryssels/bounds.json';
import landan from '../maps/maddraxiversum/landan/bounds.json';

export const grids = { millan, zueri, coellen, bryssels, landan };

export function atlasUrl(root, city, fog) {
    if (!city) return null;
    return root.dataset[fog ? city + 'Url' : 'world' + city[0].toUpperCase() + city.slice(1) + 'Url'];
}

export function atlasAt(point) {
    return Object.keys(grids).find(key => positionZoom(point, 13, grids[key]) === 13);
}

export const worldMax = millan.overview[0];
export const detailMax = millan.max;

// Half-open XYZ rectangles, with the south-east corner on the outer tile edge.
export function pixels([level, x, y, endX, endY], zoom) {
    const factor = 256 * 2 ** (zoom - level);
    return [x * factor, y * factor, endX * factor, endY * factor];
}

export function positionZoom({ lat, lng }, zoom, grid) {
    if (!grid) return Math.max(...Object.values(grids).map(g => positionZoom({ lat, lng }, zoom, g)));
    if (zoom <= worldMax) return zoom;
    if (Math.abs(lat) < 85) {
        for (const [bounds, max] of [[grid.city, grid.max], [grid.country, grid.countryMax]]) {
            const [z, x, y, endX, endY] = bounds;
            const column = (lng + 180) / 360 * 2 ** z;
            const row = (1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) * 2 ** (z - 1);
            if (column >= x && column <= endX && row >= y && row <= endY) return Math.min(max, zoom);
        }
    }
    return worldMax;
}

export function cameraLimits(zoom, size, grid = millan) {
    if (zoom <= worldMax || zoom > detailMax) return null;
    const [left, top, right, bottom] = pixels(grid.overview, zoom);
    const [x0, y0, x1, y1] = pixels(zoom <= grid.countryMax ? grid.country : grid.city, zoom);
    // Keep an extra pixel for Leaflet's integer pixel origin on odd viewports.
    const dx = Math.ceil(size.x / 2) + 17;
    const dy = Math.ceil(size.y / 2) + 17;
    const west = Math.max(x0, left + dx);
    const north = Math.max(y0, top + dy);
    const east = Math.min(x1, right - dx);
    const south = Math.min(y1, bottom - dy);
    return west <= east && north <= south ? { west, north, east, south } : null;
}

export function camera(map, point, requested, direction = 1, grid = millan) {
    for (let zoom = requested; zoom > worldMax && zoom <= detailMax; zoom += direction) {
        const c = cameraLimits(zoom, map.getSize(), grid);
        if (!c) continue;
        if (zoom > requested && positionZoom(point, zoom, grid) < zoom) return null;
        const { x, y } = map.project(point, zoom);
        const half = map.getSize().divideBy(2);
        return {
            zoom,
            center: map.unproject([Math.max(c.west, Math.min(x, c.east)), Math.max(c.north, Math.min(y, c.south))], zoom),
            bounds: [
                map.unproject([c.west - half.x, c.north - half.y], zoom),
                map.unproject([c.east + half.x, c.south + half.y], zoom),
            ],
        };
    }
    return null;
}
