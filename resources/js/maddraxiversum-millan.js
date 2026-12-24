import L from 'leaflet';
import { atlasAt, atlasUrl, grids, camera, cameraLimits, clipCenter, detailMax, positionZoom, worldMax } from './maddraxiversum-millan-bounds';
import { mountMillanUI } from './maddraxiversum-millan-ui';
import { coellenTargets } from './maddraxiversum-coellen';
import { brysselsTargets } from './maddraxiversum-bryssels';
import { lakeView, landanTargets } from './maddraxiversum-landan';
import { pariiAtlas, pariiTargets, seineView } from './maddraxiversum-parii';
import { inselnTargets, islandPlaces } from './maddraxiversum-inseln';

const names = { inseln: 'Dreizehn Inseln', parii: 'Parii', millan: 'Millan', zueri: 'Züri', coellen: 'Coellen', bryssels: 'Bryssels', landan: 'Landán' };
const limitsByCity = {
    inseln: 'Hier endet die Karte bei Z15. Für mehr Details einen Ort wie die Festung oder das Dorf wählen.',
    parii: 'Am Wall endet die Karte bei Z15. Für mehr Details Turm, Palast oder Stadt wählen.',
    millan: 'Hier endet der Detailplan. Für mehr Details „Stadtkern“ wählen.',
    zueri: 'Hier endet die Karte bei Z15. Für mehr Details Züri, Tempel oder Dorf wählen.',
    coellen: 'Hier endet die Karte bei Z15. Für mehr Details Stadt, Domviertel, Westtor oder Schälsick wählen.',
    bryssels: 'Hier endet die Karte bei Z15. Für mehr Details Dorf oder Südtor wählen.',
    landan: 'Hier endet die Karte bei Z15. Für mehr Details Kratersee oder Westminster wählen.',
};

const targets = {
    ...coellenTargets,
    ...brysselsTargets,
    ...landanTargets,
    ...pariiTargets,
    ...inselnTargets,
    zueri: [[47.3677, 8.5397], 15],
    lake: [[47.274, 8.758], 13],
    temple: [[47.3325, 8.533], 16],
    village: [[47.3435, 8.573], 16],
    steppe: [[47.17, 8.985], 15],
    millan: [[45.464, 9.176], 15],
    montsaa: [[45.583333, 9.266667], 15],
    sansiiro: [[45.477, 9.13], 16],
    umland: [[45.48, 9.17], 13],
};

function rect(map, level, x0, y0, x1, y1) {
    return L.latLngBounds(map.unproject([x0 * 256, y0 * 256], level), map.unproject([x1 * 256, y1 * 256], level));
}

// Decode a complete, authorized background before moving the camera. Native parent tiles
// remain in the lower panes when another level is loading, missing or outside its footprint.
async function loadAtlas(url, map, signal, city, point) {
    const grid = grids[city];
    const get = async name => {
        const response = await fetch(url.replace('__asset__', name), { signal, credentials: 'same-origin', priority: 'high' });
        if (!response.ok) throw new Error(city + ' · ' + response.status);
        return response;
    };
    const [data, blob, preview] = await Promise.all([
        get('katalog').then(r => r.json()),
        get('uebersicht').then(r => r.blob()),
        city === 'inseln' || (city !== 'millan' && city !== 'parii' && positionZoom(point, 16, grid) < 16) ? null : get('panorama').then(r => r.blob()).catch(() => null),
    ]);
    signal.throwIfAborted();
    const image = new Image();
    // The accessible locations and descriptions live in the markers and directory.
    // Leaflet leaves alt untouched when it receives predecoded image elements.
    image.alt = '';
    image.src = URL.createObjectURL(blob);
    const panorama = new Image();
    panorama.alt = '';
    if (preview) panorama.src = URL.createObjectURL(preview);
    const dispose = () => {
        URL.revokeObjectURL(image.src);
        if (preview) URL.revokeObjectURL(panorama.src);
    };
    try {
        await Promise.all([image.decode(), preview && panorama.decode().catch(() => null)]);
        signal.throwIfAborted();
        const [, x, y, right, bottom] = grid.overview;
        if (image.naturalWidth !== (right-x)*256 || image.naturalHeight !== (bottom-y)*256
            || !data.places?.length || !data.lines || !data.coverage) throw new Error('Ungültiger Detailplan');
        const base = L.imageOverlay(image, rect(map, ...grid.overview), { pane: 'tilePane', zIndex: 3 });
        const tiles = Object.entries(data.coverage).reverse().flatMap(([z, boxes]) => {
            const areas = Array.isArray(boxes[0]) ? boxes : [boxes];
            return areas.map((box, index) => {
                const native = Number(z);
                // A single strip covers both settlements while the finer tiles load.
                // If it is unavailable the regular Z15 tiles provide the same view.
                if (native === 15 && index === 0 && panorama.naturalWidth === (box[2] - box[0])*256
                    && panorama.naturalHeight === (box[3] - box[1])*256) {
                    const overlay = L.imageOverlay(panorama, rect(map, native, ...box), { pane: 'tilePane', zIndex: native });
                    if (city === 'parii') {
                        // On small displays the Seine entry also uses the river drawing at Z13–14.
                        // Elsewhere let the wider city drawing at those levels show through.
                        const fit = () => overlay.setOpacity(map.getZoom() >= native
                            || pariiAtlas.region(map.getCenter(), map.getZoom()) === 'parii' ? 1 : 0);
                        overlay.on('add', () => { fit(); map.on('moveend', fit); });
                        overlay.on('remove', () => map.off('moveend', fit));
                    }
                    return overlay;
                }
                const layer = L.tileLayer(url.replace('__asset__', '{z}/{x}/{y}'), {
                    minZoom: native, maxZoom: detailMax, maxNativeZoom: native < 16 || city !== 'millan' ? native : detailMax,
                    zIndex: native, noWrap: true, bounds: rect(map, native, ...box), keepBuffer: 1,
                    updateWhenIdle: true,
                });
                layer.on('tileerror', ({ tile }) => { tile.style.visibility = 'hidden'; });
                return layer;
            });
        });
        return { city, grid, data, image, base, tiles: L.layerGroup(tiles), dispose };
    } catch (error) {
        dispose();
        throw error;
    }
}

export function mountAtlas(root, map, scale, signal, initial, worldTiles) {
    const status = root.parentElement.querySelector('.millan-status');
    const retry = status.querySelector('button');
    const nativeView = map.setView;
    const nativeAround = map.setZoomAround;
    const touch = map.touchZoom.enabled();
    const saved = { inertia: map.options.inertia, maxBoundsViscosity: map.options.maxBoundsViscosity };
    let fog = initial?.fog ?? true;
    let atlas, pending, home, worldBounds, notice, pinch, leaving, changing = false;
    const permitted = point => {
        const city = atlasAt(point);
        return atlasUrl(root, city, fog) ? city : null;
    };
    const ui = mountMillanUI(root, map, scale, { move, back: () => leave(home.center, home.zoom), jump }, signal);

    function message(text, again) {
        clearTimeout(notice);
        status.hidden = !text;
        status.querySelector('span').textContent = text;
        retry.hidden = !again;
        retry.onclick = again ?? null;
        if (text && !again && !pending) notice = setTimeout(() => { status.hidden = true; }, 3200);
    }

    function cancel() {
        if (!pending) return;
        pending.abort();
        pending = null;
        message('');
        ui.fog(fog);
    }

    function limits() {
        if (changing) return;
        const z = map.getZoom();
        if (!atlas) {
            // At Z12 the native plus button is enabled only over an authorized detail area. setView
            // still holds every transition at Z12 until the atlas is decoded.
            const enter = z === worldMax && permitted(map.getCenter());
            map.setMaxZoom(enter ? 13 : worldMax);
        } else {
            if (atlas.grid.circle && z <= atlas.grid.countryMax && positionZoom(map.getCenter(), z, atlas.grid) < z) {
                const view = camera(map, map.getCenter(), z, 1, atlas.grid);
                if (view) place(view);
                return;
            }
            const c = cameraLimits(z, map.getSize(), atlas.grid, map.getCenter());
            const { x, y } = map.project(map.getCenter(), z);
            if (c && Math.min(x-c.west, c.east-x, y-c.north, c.south-y) < 2) {
                message('Hier endet der Detailplan. Zum Weiterreisen herauszoomen.');
            }
        }
        if (touch) {
            if (z >= worldMax) map.touchZoom.disable();
            else map.touchZoom.enable();
        }
    }

    function place(view) {
        changing = true;
        map.setMaxBounds(null);
        nativeView.call(map, view.center, view.zoom, { animate: false, reset: true });
        map.setMaxBounds(view.bounds);
        changing = false;
        limits();
    }

    function clearLeaving() {
        if (!leaving) return;
        leaving.world?.off('load', releaseOverview);
        map.off('zoomstart', clearLeaving);
        clearTimeout(leaving.timer);
        leaving.base.remove();
        leaving.dispose();
        leaving = null;
    }

    function releaseOverview() {
        // Leaflet fades fresh tiles in for 200 ms after 'load'.
        if (leaving) leaving.timer = setTimeout(clearLeaving, 220);
    }

    function leave(point, zoom) {
        cancel();
        changing = true;
        const old = atlas;
        atlas = null;
        old.tiles.remove();
        ui.hide();
        map.setMaxBounds(null);
        Object.assign(map.options, saved);
        map.invalidateSize({ pan: false });
        nativeView.call(map, point, Math.min(zoom, worldMax), { animate: false, reset: true });
        map.setMaxBounds(worldBounds);
        changing = false;
        limits();
        leaving = old;
        old.world = zoom === worldMax ? worldTiles?.() : null;
        if (old.world?.isLoading()) {
            old.world.once('load', releaseOverview);
            map.once('zoomstart', clearLeaving);
        } else clearLeaving();
        root.focus({ preventScroll: true });
    }

    async function enter(point, zoom, name, city = permitted(point)) {
        cancel();
        if (!city) return;
        const title = names[city];
        const url = atlasUrl(root, city, fog);
        const request = new AbortController();
        pending = request;
        message(title + ' wird geladen …');
        try {
            const result = await loadAtlas(url, map, request.signal, city, point);
            if (request.signal.aborted) { result.dispose(); return; }
            pending = null;
            clearLeaving();
            message('');
            home = { center: map.getCenter(), zoom: map.getZoom() };
            worldBounds = map.options.maxBounds;
            changing = true;
            map.stop();
            map.closePopup();
            map.fire('millanopen');
            atlas = result;
            ui.show(result.data, result.image.src, city, url);
            Object.assign(map.options, { inertia: false, maxBoundsViscosity: 1 });
            map.setMaxZoom(detailMax);
            map.invalidateSize({ pan: false });
            if (name === 'landan') [point, zoom] = lakeView(map);
            if (name === 'parii') [point, zoom] = seineView(map);
            const view = camera(map, point, zoom, 1, atlas.grid);
            if (!view) {
                leave(home.center, home.zoom);
                message('Der Detailplan passt nicht in diesen Kartenausschnitt.');
                return;
            }
            result.base.addTo(map);
            place(view);
            result.tiles.addTo(map);
            root.focus({ preventScroll: true });
            if (name === 'inseln') ui.overview();
            if (islandPlaces[name]) ui.locate(islandPlaces[name]);
            if (name === 'montsaa') ui.locate('21');
            if (name === 'temple') ui.locate('15');
            if (name === 'landanBunker') ui.locate('29');
        } catch (error) {
            if (request.signal.aborted) return;
            pending = null;
            request.abort();
            if (atlas) leave(home.center, home.zoom);
            changing = false;
            message(title + ' konnte nicht geladen werden.', () => enter(point, zoom, name));
        }
    }

    function move(point, zoom, focus = point, name) {
        const target = L.latLng(point);
        zoom = Math.min(detailMax, Math.round(zoom));
        if (zoom <= worldMax) {
            if (atlas) leave(target, zoom);
            else nativeView.call(map, target, zoom);
            return;
        }
        const city = atlas?.city ?? permitted(L.latLng(focus));
        const allowed = city ? positionZoom(L.latLng(focus), zoom, grids[city]) : worldMax;
        if (allowed < zoom && zoom > map.getZoom()) {
            if (atlas) message(limitsByCity[city]);
            if (allowed <= map.getZoom()) return;
            zoom = allowed;
        }
        if (!atlas) {
            if (zoom <= worldMax) nativeView.call(map, target, worldMax);
            else enter(target, zoom, name, city);
            return;
        }
        const direction = zoom < map.getZoom() ? -1 : 1;
        const view = camera(map, target, zoom, direction, atlas.grid, L.latLng(focus));
        if (view) place(view);
        else if (direction === -1) leave(target, worldMax);
        else message('Der Detailplan passt nicht in diesen Kartenausschnitt.');
    }

    function jump(name) {
        message('');
        if (atlas && name === 'parii') return move(...seineView(map));
        if (atlas && name === 'landan') return move(...lakeView(map));
        const [point, zoom] = targets[name];
        if (root.parentElement.clientWidth < 700) {
            if (name === 'millan') return move([45.464, 9.188], zoom);
            if (name === 'sansiiro') return move([45.476, 9.134], zoom);
        }
        move(point, zoom, point, name);
    }

    // Leaflet routes keyboard, box zoom, zoom buttons and programmatic setZoom
    // through setView. Keep this interception local to this one map instance.
    map.setView = function (point, zoom = map.getZoom(), options) {
        if (changing || (!atlas && zoom <= worldMax)) return nativeView.call(map, point, zoom, options);
        if (zoom !== map.getZoom() || !map.getCenter().equals(L.latLng(point))) move(point, zoom);
        return map;
    };
    map.setZoomAround = function (point, zoom, options) {
        if (!atlas && zoom <= worldMax) return nativeAround.call(map, point, zoom, options);
        const focus = point instanceof L.Point ? map.containerPointToLatLng(point) : L.latLng(point);
        const offset = map.latLngToContainerPoint(focus).subtract(map.getSize().divideBy(2));
        const center = map.unproject(map.project(focus, zoom).subtract(offset), zoom);
        move(center, zoom, focus);
        return map;
    };

    root.addEventListener('wheel', event => {
        if (map.getZoom() !== worldMax || event.deltaY >= 0 || !map.scrollWheelZoom.enabled()) return;
        const focus = map.mouseEventToContainerPoint(event);
        if (!permitted(map.containerPointToLatLng(focus))) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (!pending) map.setZoomAround(focus, 13);
    }, { signal, capture: true, passive: false });

    // A native pinch changes Leaflet's centre before moveend. From Z12 on, use
    // discrete steps at the midpoint and let the same camera check each step.
    function distance(touches) {
        return Math.hypot(touches[1].clientX - touches[0].clientX, touches[1].clientY - touches[0].clientY);
    }
    root.addEventListener('touchstart', event => {
        if (map.getZoom() < worldMax || event.touches.length !== 2) return;
        const [a, b] = event.touches;
        pinch = {
            distance: distance(event.touches),
            point: map.mouseEventToContainerPoint(a).add(map.mouseEventToContainerPoint(b)).divideBy(2),
        };
    }, { signal, passive: true });
    root.addEventListener('touchmove', event => {
        if (!pinch || event.touches.length !== 2) return;
        event.preventDefault();
        const next = distance(event.touches);
        const steps = Math.round(Math.log2(next / pinch.distance));
        if (!steps || !Number.isFinite(steps)) return;
        pinch.distance = next;
        map.setZoomAround(pinch.point, Math.min(detailMax, map.getZoom() + steps));
    }, { signal, passive: false });
    for (const type of ['touchend', 'touchcancel']) root.addEventListener(type, () => { pinch = null; }, { signal });

    // Leaflet applies maxBounds to rectangles. Its predrag event is the last
    // opportunity to constrain the pane before the next frame is painted.
    const draggable = map.dragging?._draggable;
    function constrainDrag() {
        if (!atlas?.grid.circle || changing) return;
        const z = map.getZoom();
        const origin = map.getPixelOrigin().add(map.getSize().divideBy(2));
        const point = map.unproject(origin.subtract(draggable._newPos), z);
        const clipped = clipCenter(map, point, z, atlas.grid);
        if (clipped !== point) draggable._newPos = origin.subtract(map.project(clipped, z));
    }
    draggable?.on('predrag', constrainDrag);

    function resize() {
        if (!atlas || changing) return;
        const view = camera(map, map.getCenter(), map.getZoom(), 1, atlas.grid);
        if (view) place(view);
        else leave(home.center, home.zoom);
    }
    const observer = new ResizeObserver(() => {
        if (atlas) map.invalidateSize({ animate: false });
    });
    observer.observe(root);
    function jumpFromLabel({ name, focus }) {
        if (targets[name] && permitted(L.latLng(targets[name][0]))) jump(name);
        else map.setView([focus.lat, focus.lon], worldMax);
    }
    map.on('atlasjump', jumpFromLabel);
    map.on('resize', resize);
    map.on('movestart', cancel);
    map.on('moveend', limits);
    limits();
    signal.addEventListener('abort', () => {
        cancel();
        clearTimeout(notice);
        clearLeaving();
        observer.disconnect();
        draggable?.off('predrag', constrainDrag);
        map.off('atlasjump', jumpFromLabel);
        map.off('resize', resize);
        map.off('movestart', cancel);
        map.off('moveend', limits);
        map.setView = nativeView;
        map.setZoomAround = nativeAround;
        atlas?.dispose();
        message('');
    }, { once: true });
    if (initial?.zoom > worldMax) enter(initial, initial.zoom);

    return {
        jump,
        canJump: name => Boolean(targets[name] && permitted(L.latLng(targets[name][0]))),
        get active() { return Boolean(atlas); },
        async changeFog(next, bounds) {
            cancel();
            if (!atlas) {
                clearLeaving();
                fog = next;
                limits();
                return true;
            }
            const url = atlasUrl(root, atlas.city, next);
            if (!url) {
                fog = next;
                // The old home can itself be in a now locked country.
                const locked = !permitted(home.center) && atlasAt(home.center);
                if (locked) leave(L.latLng(targets.millan[0]), 12);
                else leave(home.center, home.zoom);
                clearLeaving();
                return true;
            }
            const request = new AbortController();
            pending = request;
            try {
                const replacement = await loadAtlas(url, map, request.signal, atlas.city, map.getCenter());
                if (request.signal.aborted) { replacement.dispose(); return false; }
                pending = null;
                replacement.base.addTo(map);
                replacement.tiles.addTo(map);
                atlas.base.remove();
                atlas.tiles.remove();
                atlas.dispose();
                atlas = replacement;
                fog = next;
                worldBounds = bounds;
                ui.fog(fog, replacement.image.src, url, replacement.data);
                return true;
            } catch {
                if (!request.signal.aborted) {
                    pending = null;
                    request.abort();
                    ui.fog(fog);
                    message('Der Kartennebel konnte nicht gewechselt werden.');
                }
                return false;
            }
        },
    };
}
