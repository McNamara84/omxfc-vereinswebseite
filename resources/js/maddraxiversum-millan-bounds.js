import millan from '../maps/maddraxiversum/millan/bounds.json';
import zueri from '../maps/maddraxiversum/zueri/bounds.json';
import coellen from '../maps/maddraxiversum/coellen/bounds.json';
import bryssels from '../maps/maddraxiversum/bryssels/bounds.json';
import landan from '../maps/maddraxiversum/landan/bounds.json';
import parii from '../maps/maddraxiversum/parii/bounds.json';
import inseln from '../maps/maddraxiversum/inseln/bounds.json';

export const grids = { millan, zueri, coellen, bryssels, landan, parii, inseln };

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

// The rectangle covers complete edge tiles. Camera centres and feedback
// positions inside it must also pass the same spherical cap test as Laravel.
function inCircle({ lat, lng }, [north, east, radius]) {
    const rad = Math.PI / 180;
    const a = Math.sin((lat - north) * rad / 2) ** 2
        + Math.cos(lat * rad) * Math.cos(north * rad) * Math.sin((lng - east) * rad / 2) ** 2;
    return a <= Math.sin(radius / (2 * 6371008.8)) ** 2;
}

export function clipCenter(map, point, zoom, grid) {
    if (!grid.circle || inCircle(point, grid.circle)) return point;
    // Bisect in projected space so the centre stays within the rectangular
    // viewport limits as well. The tower lies inside both sets of limits.
    const start = map.project(grid.circle.slice(0, 2), zoom);
    const delta = map.project(point, zoom).subtract(start);
    let low = 0, high = 1;
    for (let i = 0; i < 22; i++) {
        const mid = (low + high) / 2;
        if (inCircle(map.unproject(start.add(delta.multiplyBy(mid)), zoom), grid.circle)) low = mid;
        else high = mid;
    }
    return map.unproject(start.add(delta.multiplyBy(low)), zoom);
}

function inside({ lat, lng }, [z, x, y, endX, endY]) {
    const column = (lng + 180) / 360 * 2 ** z;
    const row = (1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) * 2 ** (z - 1);
    return column >= x && column <= endX && row >= y && row <= endY;
}

export function detailArea(point, grid) {
    return Object.keys(grid.areas).find(key => inside(point, grid.areas[key]));
}

export function positionZoom(point, zoom, grid) {
    if (!grid) return Math.max(...Object.values(grids).map(g => positionZoom(point, zoom, g)));
    if (zoom <= worldMax) return zoom;
    if (Math.abs(point.lat) >= 85 || (grid.circle && !inCircle(point, grid.circle))) return worldMax;
    if (grid.areas ? detailArea(point, grid) : inside(point, grid.city)) return Math.min(grid.max, zoom);
    return inside(point, grid.country) ? Math.min(grid.countryMax, zoom) : worldMax;
}

export function cameraLimits(zoom, size, grid = millan, focus) {
    if (zoom <= worldMax || zoom > detailMax) return null;
    const [left, top, right, bottom] = pixels(grid.overview, zoom);
    const area = zoom <= grid.countryMax ? grid.country
        : grid.areas && focus ? grid.areas[detailArea(focus, grid)] : grid.city;
    if (!area) return null;
    const [x0, y0, x1, y1] = pixels(area, zoom);
    // Keep an extra pixel for Leaflet's integer pixel origin on odd viewports.
    const dx = Math.ceil(size.x / 2) + 17;
    const dy = Math.ceil(size.y / 2) + 17;
    const west = Math.max(x0, left + dx);
    const north = Math.max(y0, top + dy);
    const east = Math.min(x1, right - dx);
    const south = Math.min(y1, bottom - dy);
    return west <= east && north <= south ? { west, north, east, south } : null;
}

export function camera(map, point, requested, direction = 1, grid = millan, focus = point) {
    for (let zoom = requested; zoom > worldMax && zoom <= detailMax; zoom += direction) {
        const c = cameraLimits(zoom, map.getSize(), grid, focus);
        if (!c) continue;
        if (zoom > requested && positionZoom(point, zoom, grid) < zoom) return null;
        const { x, y } = map.project(point, zoom);
        const half = map.getSize().divideBy(2);
        const pointInBox = map.unproject([Math.max(c.west, Math.min(x, c.east)), Math.max(c.north, Math.min(y, c.south))], zoom);
        return {
            zoom,
            center: clipCenter(map, pointInBox, zoom, grid),
            bounds: [
                map.unproject([c.west - half.x, c.north - half.y], zoom),
                map.unproject([c.east + half.x, c.south + half.y], zoom),
            ],
        };
    }
    return null;
}
