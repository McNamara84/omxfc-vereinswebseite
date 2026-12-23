import L from 'leaflet';
import grid from '../maps/maddraxiversum/millan/bounds.json';
import { camera, cameraLimits, detailMax, positionZoom, worldMax } from './maddraxiversum-millan-bounds';
import { mountMillanUI } from './maddraxiversum-millan-ui';

const targets = {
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
async function loadAtlas(url, map, signal) {
    const get = async name => {
        const response = await fetch(url.replace('__asset__', name), { signal, credentials: 'same-origin', priority: 'high' });
        if (!response.ok) throw new Error('Millan · ' + response.status);
        return response;
    };
    const [data, blob, preview] = await Promise.all([
        get('katalog').then(r => r.json()),
        get('uebersicht').then(r => r.blob()),
        get('panorama').then(r => r.blob()).catch(() => null),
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
        const tiles = Object.entries(data.coverage).reverse().map(([z, box]) => {
            const native = Number(z);
            // A single strip covers both settlements while the finer tiles load.
            // If it is unavailable the regular Z15 tiles provide the same view.
            if (native === 15 && panorama.naturalWidth === (box[2] - box[0])*256
                && panorama.naturalHeight === (box[3] - box[1])*256) {
                return L.imageOverlay(panorama, rect(map, native, ...box), { pane: 'tilePane', zIndex: native });
            }
            const layer = L.tileLayer(url.replace('__asset__', '{z}/{x}/{y}'), {
                minZoom: native, maxZoom: detailMax, maxNativeZoom: native < 16 ? native : detailMax,
                zIndex: native, noWrap: true, bounds: rect(map, native, ...box), keepBuffer: 1,
                updateWhenIdle: true,
            });
            layer.on('tileerror', ({ tile }) => { tile.style.visibility = 'hidden'; });
            return layer;
        });
        return { data, image, base, tiles: L.layerGroup(tiles), dispose };
    } catch (error) {
        dispose();
        throw error;
    }
}

export function mountMillan(root, map, scale, signal, initial, worldTiles) {
    const status = root.parentElement.querySelector('.millan-status');
    const retry = status.querySelector('button');
    const nativeView = map.setView;
    const nativeAround = map.setZoomAround;
    const touch = map.touchZoom.enabled();
    const saved = { inertia: map.options.inertia, maxBoundsViscosity: map.options.maxBoundsViscosity };
    let fog = initial?.fog ?? true;
    let atlas, pending, home, worldBounds, notice, pinch, leaving, changing = false;
    const url = active => active ? root.dataset.millanUrl : root.dataset.worldMillanUrl;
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
            // At Z12 the native plus button is enabled only over Millan. setView
            // still holds every transition at Z12 until the atlas is decoded.
            const enter = z === worldMax && positionZoom(map.getCenter(), 13) === 13;
            map.setMaxZoom(enter ? 13 : worldMax);
        } else {
            const c = cameraLimits(z, map.getSize());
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

    async function enter(point, zoom, name) {
        cancel();
        const request = new AbortController();
        pending = request;
        message('Millan wird geladen …');
        try {
            const result = await loadAtlas(url(fog), map, request.signal);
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
            ui.show(result.data, result.image.src);
            Object.assign(map.options, { inertia: false, maxBoundsViscosity: 1 });
            map.setMaxZoom(detailMax);
            map.invalidateSize({ pan: false });
            const view = camera(map, point, zoom);
            if (!view) {
                leave(home.center, home.zoom);
                message('Der Detailplan passt nicht in diesen Kartenausschnitt.');
                return;
            }
            result.base.addTo(map);
            place(view);
            result.tiles.addTo(map);
            root.focus({ preventScroll: true });
            if (name === 'montsaa') ui.montsaa();
        } catch (error) {
            if (request.signal.aborted) return;
            pending = null;
            request.abort();
            if (atlas) leave(home.center, home.zoom);
            changing = false;
            message('Millan konnte nicht geladen werden.', () => enter(point, zoom, name));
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
        const allowed = positionZoom(L.latLng(focus), zoom);
        if (allowed < zoom && zoom > map.getZoom()) {
            if (atlas) message('Hier endet der Detailplan. Für mehr Details „Stadtkern“ wählen.');
            if (allowed <= map.getZoom()) return;
            zoom = allowed;
        }
        if (!atlas) {
            if (zoom <= worldMax) nativeView.call(map, target, worldMax);
            else enter(target, zoom, name);
            return;
        }
        const direction = zoom < map.getZoom() ? -1 : 1;
        const view = camera(map, target, zoom, direction);
        if (view) place(view);
        else if (direction === -1) leave(target, worldMax);
        else message('Der Detailplan passt nicht in diesen Kartenausschnitt.');
    }

    function jump(name) {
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
        if (positionZoom(map.containerPointToLatLng(focus), 13) < 13) return;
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

    function resize() {
        if (!atlas || changing) return;
        const view = camera(map, map.getCenter(), map.getZoom());
        if (view) place(view);
        else leave(home.center, home.zoom);
    }
    const observer = new ResizeObserver(() => {
        if (atlas) map.invalidateSize({ animate: false });
    });
    observer.observe(root);
    map.on('resize', resize);
    map.on('movestart', cancel);
    map.on('moveend', limits);
    limits();
    signal.addEventListener('abort', () => {
        cancel();
        clearTimeout(notice);
        clearLeaving();
        observer.disconnect();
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
        get active() { return Boolean(atlas); },
        async changeFog(next, bounds) {
            cancel();
            if (!atlas) {
                clearLeaving();
                fog = next;
                return true;
            }
            const request = new AbortController();
            pending = request;
            try {
                const replacement = await loadAtlas(url(next), map, request.signal);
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
                ui.fog(fog, replacement.image.src);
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
