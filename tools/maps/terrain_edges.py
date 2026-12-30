"""Detect and repair persistent steps between native terrain blocks.

Use via build_terrain_transitions.py. No projection or raster resampling
is needed for detection. Neighbours share the same XYZ pixel scale.
"""

from collections import defaultdict
from concurrent.futures import ThreadPoolExecutor
from functools import lru_cache

import numpy as np
from PIL import Image
from scipy import ndimage as ndi

RADIUS = 64

# Keep the draw order of MaddraxiversumController::detailTile.
SEAS = "midaa pazifa nordmeer alanta".split()
FIRST = "new-york new-jersey sylvaania district-of-columbia thul-izela sveedi britana fraace beljeq doyzland suizza ittalya".split()
LAST = """maryland virginia tennessee north-carolina south-carolina georgia texx
arkansas new-mexico oklahoma nordwest-territorien tschukotka alaska yukon
britisch-kolumbien washington oregon calfoonien nevada arizona floydaa""".split()


def smoothstep(t):
    t = np.clip(t, 0, 1)
    return t * t * (3 - 2 * t)


def sources(root, z):
    if z < 7:
        return {(x, y): [""] for x in range(1 << z) for y in range(1 << z)}
    regions = SEAS + FIRST
    regions.insert(0 if z <= 9 else len(regions), "randmeere")
    files = defaultdict(list)
    for region in regions + LAST:
        for path in (root / region / str(z)).glob("*/*.webp"):
            files[int(path.parent.name), int(path.stem)].append(region)
    return files


def steps(a, b):
    # Compare 128-pixel sections against the gradient two pixels further
    # inland. Ignore sparse/transparent coasts and opposing natural gradients.
    a, b = a.astype(np.int16), b.astype(np.int16)
    valid = (a[:, :, 3].min(0) > 235) & (b[:, :, 3].min(0) > 235)
    delta = (b[0, :, :3] - a[0, :, :3]) * valid[:, None]
    nearby = np.abs(b[2, :, :3] - b[1, :, :3]) + np.abs(a[2, :, :3] - a[1, :, :3])
    signed = np.abs(delta.reshape(-1, 128, 3).mean(1)).mean(1)
    excess = (np.abs(delta) - 0.6 * nearby).reshape(-1, 128 * 3).mean(1)
    return np.minimum(signed, excess * 1.35)


def pairs(z, files, image):
    def strips(p):
        a = np.asarray(image(p))
        return p, [(v[:3].copy(), v[-1:-4:-1].copy()) for v in (a, a.transpose(1, 0, 2))]

    limit = 10 if z <= 6 else 15
    last = (1 << (z if z <= 6 else z - 2)) - 1
    columns = {}
    jobs = defaultdict(list)

    def compare(a, b, axis):
        left = columns.get(a[0], {}).get(a[1])
        right = columns.get(b[0], {}).get(b[1])
        if left is None or right is None:
            return
        scores = steps(left[axis][1], right[axis][0])
        values = [round(float(s), 1) for s in scores if s > 5]
        if max(values, default=0) >= limit or sum(v - 5 for v in values) >= 1.5 * limit:
            # Retain the geographic order even when x wraps to zero.
            jobs[a].append((a, b))
            jobs[b].append((a, b))

    def scan():
        # Bound peak memory also on Python versions without map(buffersize=...).
        keys = sorted(files)
        with ThreadPoolExecutor(5) as pool:
            for i in range(0, len(keys), 128):
                yield from pool.map(strips, keys[i : i + 128])

    for p, edges in scan():
        x, y = p
        if x > 2:
            columns.pop(x - 2, None)
        columns.setdefault(x, {})[y] = edges
        compare((x, y - 1), p, 0)
        compare((x - 1, y), p, 1)
        if x == last and last:
            compare(p, (0, y), 1)
    return jobs


def remedy(pair, guide, wrapped):
    # All pairs are rotated so the boundary runs down the centre.
    w = RADIUS
    data = np.asarray(pair, dtype="f")
    rgb = data[:, :, :3]
    valid = (data[:, w - 3 : w + 3, 3].min(1) > 235).astype("f")[:, None]
    step = (rgb[:, w] - rgb[:, w - 1]) * valid
    slope = (rgb[:, w + 2] - rgb[:, w + 1] + rgb[:, w - 2] - rgb[:, w - 3]) * 0.5

    def along(a, sigma):
        return ndi.gaussian_filter1d(a, sigma, axis=0)

    # A true step is sustained along the boundary and stronger than nearby
    # changes in the terrain. Preserve coastlines which just cross the grid.
    bias = along(step, 5)
    excess = along(abs(step) - abs(slope), 7).mean(1)
    contrast = abs(bias).mean(1)
    weight = smoothstep((along(contrast, 4) - 2) / 6) * smoothstep((excess - 1) / 5)
    weight = along(weight, 4)
    if not (weight > 0.16).any():
        return None
    gap = abs(np.arange(-w, w) + 0.5).astype("f")
    width = np.clip(14 + along(contrast, 8), 18, w)
    fade = smoothstep(1 - gap[None, :] / width[:, None]) * weight[:, None]
    fade *= smoothstep((data[:, :, 3] - 225) / 30) * valid
    # Correction on the two sides sums to the signed jump. The very short
    # kernel only affects the closest pixels. Keep the fine relief intact.
    sign = np.where(np.arange(2 * w) < w, 0.5, -0.5).astype("f")
    delta = bias[:, None, :] + (along(step, 0.8) - bias)[:, None, :] * np.exp(-gap / 5)[None, :, None]
    color = np.clip(rgb + sign[None, :, None] * delta, 0, 255)
    # Remove the narrow bright or dark line from compressed edge pixels
    # without softening the entire relief. When the land and water actually
    # disagree, use the next overview at the same XYZ position if available.
    if len(data) == 1024:
        core = np.exp(-((gap / 6) ** 2))
        blurred = ndi.gaussian_filter1d(color, 4, axis=1)
        color += (blurred - color) * core[None, :, None] * 0.86
    if np.max(contrast) > 22:
        mask = smoothstep((along(contrast, 21) - 10) / 22)
        other = guide()
        if other is not None:
            data2 = np.asarray(other, dtype="f")
            support = smoothstep((data2[:, :, 3] - 225) / 30)
            coarse_step = abs(data2[:, w + 2, :3] - data2[:, w - 3, :3]).mean(1)
            trust = smoothstep((16 - along(coarse_step, 16)) / 12)
            use = (trust * mask)[:, None] * support * smoothstep((w - gap) / 45)[None, :]
            color += (data2[:, :, :3] - color) * use[:, :, None]
    # At the date line the two rasters also contain a bright/dark margin
    # several pixels wide. Match the complete profile across the meridian.
    if wrapped:
        mean = along(rgb, 10)
        texture = rgb - mean
        detail = ndi.gaussian_filter1d(texture, 1.8, axis=1)
        color = ndi.gaussian_filter1d(mean, 20, axis=1) + texture
        color += (detail - texture) * np.exp(-((gap / 6) ** 2))[None, :, None]
        color = np.clip(color, 0, 255)
        fade = smoothstep((w - gap) / 50)[None, :] * smoothstep((data[:, :, 3] - 225) / 30) * valid
    # Avoid a secondary line where four blocks meet.
    end = np.minimum(np.arange(len(data)), np.arange(len(data))[::-1])
    fade *= smoothstep((end[:, None] + 2) / (gap[None, :] + 2))
    fade[fade < 0.04] = 0
    return Image.fromarray(np.uint8(np.dstack((color, fade * 255)) + 0.5))


def build_edges(root, target_root, z):
    files = sources(root, z)
    size = 1024 if z >= 7 else 256

    def image(p):
        x, y = p
        if z < 7:
            return Image.open(root / str(z) / str(x) / f"{y}.png").convert("RGBA")
        base = None
        for region in files[p]:
            source = Image.open(root / region / str(z) / str(x) / f"{y}.webp").convert("RGBA")
            if base is None:
                base = source
            else:
                base.alpha_composite(source)
        return base

    jobs = pairs(z, files, image)
    cached = lru_cache(maxsize=24)(image)

    @lru_cache(maxsize=20)
    def repair(a, b):
        vertical = a[0] != b[0]
        pair = Image.new("RGBA", (2 * RADIUS, size))
        for p, first in [(a, True), (b, False)]:
            start = size - RADIUS if first else 0
            bounds = (start, 0, start + RADIUS, size) if vertical else (0, start, size, start + RADIUS)
            side = cached(p).crop(bounds)
            pair.paste(
                side if vertical else side.transpose(Image.Transpose.TRANSPOSE),
                (0 if first else RADIUS, 0),
            )

        def guide():
            # Only use a single continuous parent block. Two neighbours
            # might contain the same seam at the lower resolution.
            if z <= 9 or (b[0] if vertical else b[1]) % 2 == 0:
                return None
            x, y = b
            i, j = x // 2, y // 2
            start = (y if vertical else x) % 2 * 512
            box = (512 - RADIUS // 2, start, 512 + RADIUS // 2, start + 512)
            if not vertical:
                box = (box[1], box[0], box[3], box[2])
            ref = Image.new("RGBA", (RADIUS, 512))
            for region in dict.fromkeys(files[a] + files[b]):
                f = root / region / str(z - 1) / str(i) / f"{j}.webp"
                if f.is_file():
                    part = Image.open(f).convert("RGBA").crop(box)
                    ref.alpha_composite(part if vertical else part.transpose(Image.Transpose.TRANSPOSE))
            return ref.resize(pair.size, Image.Resampling.BICUBIC)

        result = remedy(pair, guide, a[0] > b[0])
        return result if vertical or result is None else result.transpose(Image.Transpose.TRANSPOSE)

    def build(p):
        canvas = Image.new("RGBA", (size, size))
        for a, b in sorted(jobs[p]):
            patch = repair(a, b)
            if patch is None:
                continue
            offset = (size - RADIUS) if p == a else -RADIUS
            canvas.alpha_composite(patch, (offset, 0) if a[0] != b[0] else (0, offset))
        if not canvas.getbbox():
            return 0
        target = (target_root if z <= 6 else target_root / "uebergaenge") / str(z) / str(p[0])
        target.mkdir(parents=True, exist_ok=True)
        if z < 7:
            base = cached(p).copy()
            base.alpha_composite(canvas)
            base.convert("RGB").save(target / f"{p[1]}.png")
        else:
            dest = target / f"{p[1]}.webp"
            if dest.exists():
                canvas.alpha_composite(Image.open(dest).convert("RGBA"))
            canvas.save(dest, lossless=True, method=2 if dest.exists() else 1)
        return 1

    with ThreadPoolExecutor(4) as pool:
        count = sum(pool.map(build, sorted(jobs)))
    print(f"Z{z}: checked {len(files)} positions, corrected {count} blocks", flush=True)
