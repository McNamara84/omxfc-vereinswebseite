"""Build the narrow terrain transitions used by the private Maddraxiversum tiles.

Run with Python 3.10+, Pillow (WebP), numpy and scipy >= 1.11.
The inputs are the existing detail blocks. Coverage and fog remain independent.
"""

import argparse
import math
from concurrent.futures import ThreadPoolExecutor
from functools import lru_cache
from pathlib import Path

import numpy as np
from PIL import Image
from scipy import ndimage as ndi

from atlas_grid import ROOT
from terrain_edges import build_edges, smoothstep

OUT: Path
SIZE = 1024
PAD = 128
REDUCE = 4
# Back to front, just as in MaddraxiversumController::detailTile.
NORTH = ("nordwest-territorien", "alaska", "yukon", "britisch-kolumbien", "washington")


def path(region, z, x, y):
    return ROOT / region / str(z) / str(x) / f"{y}.webp"


@lru_cache(maxsize=36)
def block(source):
    return Image.open(source).convert("RGBA")


def padded(region, z, x, y):
    # The halo keeps the low frequencies continuous at block boundaries.
    result = Image.new("RGBA", (SIZE + 2 * PAD,) * 2)
    for dx in (-1, 0, 1):
        for dy in (-1, 0, 1):
            source = path(region, z, x + dx, y + dy)
            if source.is_file():
                result.paste(block(source), (PAD + dx * SIZE, PAD + dy * SIZE))
    return result


def save(image, z, x, y):
    dest = OUT / str(z) / str(x) / f"{y}.webp"
    dest.parent.mkdir(parents=True, exist_ok=True)
    image.save(dest, lossless=True, method=2)


def inland(job):
    z, x, y, sources = job
    # At high zoom Alaska and the Northwest Territories already underlay the
    # Yukon completely. The southern and Washington borders still need a ramp.
    if z >= 11 and "britisch-kolumbien" not in sources:
        return
    images = [padded(r, z, x, y) for r in sources]
    reduced = [np.asarray(im.reduce(REDUCE), dtype=np.float32) for im in images]
    masks = [a[:, :, 3] > 4 for a in reduced]
    if sum(m.any() for m in masks) < 2:
        return
    distances = [
        ndi.distance_transform_edt(~mask) if mask.any() else np.full(mask.shape, 200) for mask in masks
    ]
    boundary = np.zeros_like(masks[0])
    for i, mask in enumerate(masks):
        for j in range(i):
            # Two touching land plates. Do not extend either over a fjord.
            if z >= 11 and sources[i] != "britisch-kolumbien" and sources[j] != "britisch-kolumbien":
                continue
            if (sources[j], sources[i]) == ("alaska", "britisch-kolumbien"):
                continue
            edge = mask & ~ndi.binary_erosion(mask, border_value=1)
            boundary |= edge & (distances[j] < 2.5)
            edge = masks[j] & ~ndi.binary_erosion(masks[j], border_value=1)
            boundary |= edge & (distances[i] < 2.5)
    if not boundary.any():
        return
    reach = ndi.distance_transform_edt(~boundary) * REDUCE
    fade = smoothstep((80 - reach) / 55)
    border = PAD // REDUCE
    area = fade[border:-border, border:-border]
    rows, cols = np.nonzero(area)
    if not len(rows):
        return
    box = tuple(int(n) * REDUCE for n in (cols.min(), rows.min(), cols.max() + 1, rows.max() + 1))
    rect = tuple(a + PAD for a in box)

    # Match the broad colours across administrative borders, keeping each
    # source's fine relief, waterways and local details in their own position.
    def blur(a):
        return ndi.gaussian_filter(a, 9.0, truncate=3.0, axes=(0, 1))

    def crop(a):
        return np.asarray(
            Image.fromarray(a.astype("f")).resize(images[0].size, Image.Resampling.BILINEAR).crop(rect)
        )

    def rgb(a):
        return np.stack([crop(a[:, :, channel]) for channel in range(3)], axis=-1)

    base = np.zeros_like(reduced[0][:, :, :3])
    weight = np.zeros_like(fade)
    planes = []
    for image, sample in zip(images, reduced):
        opacity = sample[:, :, 3] / 255
        keep = smoothstep(opacity * 4)
        weight = weight * (1 - keep) + keep
        base = base * (1 - keep[:, :, None]) + sample[:, :, :3] * keep[:, :, None]
        average = blur(sample[:, :, :3] * keep[:, :, None]) / np.maximum(blur(keep)[:, :, None], 0.0001)
        plane = np.asarray(image.crop(rect), dtype=np.float32)
        depth = crop(np.minimum(12, ndi.distance_transform_edt(keep > 0)))
        planes.append((plane, rgb(average), depth))

    overall = rgb(blur(base) / np.maximum(blur(weight)[:, :, None], 0.0001))
    color = np.zeros_like(overall)
    total = np.zeros_like(overall[:, :, 0])
    for plane, average, depth in planes:
        a = plane[:, :, 3] / 255
        # Both masks can fade out at the same time. Renormalise the colours
        # before blending so the older ice cover cannot shine through.
        w = np.sqrt(a) * (depth + 0.1)
        color += (plane[:, :, :3] - average) * w[:, :, None]
        total += w
    valid = (total > 0).astype("f")
    residual = color / np.maximum(total[:, :, None], 0.0001)

    # Interpolate through the occasional single transparent row. Match
    # local relief contrast gradually in addition to the broader hue.
    def filtered(sigma):
        return ndi.gaussian_filter(residual, sigma, axes=(0, 1)) / np.maximum(
            ndi.gaussian_filter(valid, sigma)[:, :, None], 0.01
        )

    near = smoothstep((24 - crop(reach.astype("f"))) / 22)[:, :, None]
    mid = filtered(5.0)
    detail = filtered(1.35)
    color = overall + residual + near * ((detail - residual) * 0.9 - mid * 0.36)
    # Limit the repair to the joint footprint. Outside, leave the original
    # coast and its transparency untouched.
    support = ndi.grey_closing(weight, size=7)
    alpha = crop(fade) * smoothstep((crop(support) - 0.06) * 4)
    patch = Image.new("RGBA", (SIZE, SIZE))
    patch.paste(Image.fromarray(np.uint8(np.clip(np.dstack((color, alpha * 255)) + 0.5, 0, 255))), box)
    if patch.getbbox():
        save(patch, z, x, y)


def land(z):
    jobs = {}
    for region in NORTH:
        for f in (ROOT / region / str(z)).glob("*/*.webp"):
            jobs.setdefault((int(f.parent.name), int(f.stem)), []).append(region)
    selected = []
    for x, y in sorted(jobs):
        around = {r for dx in (-1, 0, 1) for dy in (-1, 0, 1) for r in jobs.get((x + dx, y + dy), [])}
        if len(around) > 1:
            selected.append((z, x, y, [r for r in NORTH if r in around]))
    with ThreadPoolExecutor(4) as pool:
        list(pool.map(inland, selected))
    print("Z", z, len(list((OUT / str(z)).glob("*/*.webp"))), flush=True)


def composite(z, x, y):
    result = Image.new("RGBA", (SIZE, SIZE))
    for region in NORTH:
        f = path(region, z, x, y)
        if f.is_file():
            result.alpha_composite(block(f))
    patch = OUT / str(z) / str(x) / f"{y}.webp"
    if patch.is_file():
        result.alpha_composite(Image.open(patch).convert("RGBA"))
    return result


def refine(patch):
    # The northwestern border has an older white margin baked into its
    # low resolution relief as well. Use registered, already joined relief
    # from the next finer level within the existing seam footprint.
    z, x, y = int(patch.parts[-3]), int(patch.parent.name), int(patch.stem)
    layer = Image.open(patch).convert("RGBA")
    mask = layer.getchannel("A")
    half = SIZE // 2
    for i in range(2):
        for j in range(2):
            box = (half * i, half * j, half * (i + 1), half * (j + 1))
            opacity = mask.crop(box)
            if not opacity.getbbox():
                continue
            sample = composite(z + 1, 2 * x + i, 2 * y + j).reduce(2)
            blend = smoothstep((np.asarray(sample.getchannel("A"), dtype="f") - 220) / 35)
            latline = (128 << z) * (1 - math.asinh(math.tan(math.radians(65))) / math.pi)
            blend *= smoothstep((latline - y * SIZE - j * half - np.arange(half)[:, None]) / 95) * 0.87
            layer.paste(sample, box, Image.fromarray(np.uint8(blend * 255 + 0.5)))
    # Retain relief from the finer level but match the broad tones at the
    # current display scale. Exclude open water from the colour averages.
    source = composite(z, x, y)
    source.alpha_composite(layer)
    sample = np.asarray(source.reduce(REDUCE), dtype="f")
    keep = (sample[:, :, 3] / 255) * smoothstep((sample[:, :, 0] - 48) / 65)

    def local(a):
        def filter_plane(c):
            return ndi.gaussian_filter(c, 9.0, truncate=3.0, axes=(0, 1))

        return filter_plane(a * keep[:, :, None]) / np.maximum(filter_plane(keep)[:, :, None], 0.01)

    colors = sample[:, :, :3]
    # Correct the residual colour step between separate ice models.
    longwave = local(colors)
    narrow = ndi.gaussian_filter(colors, 1.6, axes=(0, 1))
    diff = (longwave - narrow) * keep[:, :, None]
    diff[:10] *= np.linspace(0, 1, 10)[:, None, None]
    diff[-10:] *= np.linspace(1, 0, 10)[:, None, None]
    diff[:, :10] *= np.linspace(0, 1, 10)[None, :, None]
    diff[:, -10:] *= np.linspace(1, 0, 10)[None, :, None]
    change = np.stack(
        [
            np.asarray(Image.fromarray(c).resize(layer.size, Image.Resampling.BILINEAR))
            for c in diff.transpose(2, 0, 1)
        ],
        axis=-1,
    )
    rgb = np.asarray(layer.convert("RGB"), dtype="f") + change * 0.54
    layer = Image.fromarray(np.uint8(np.clip(rgb + 0.5, 0, 255)))
    # Protect the water and built-up shore of Wenkuuwa. Reduce the width
    # of this particular transition at overview scales.
    if z in (7, 8):
        line = (128 << z) * (1 - math.asinh(math.tan(math.radians(49))) / math.pi)
        dy = line - y * SIZE - np.arange(SIZE)[:, None]
        weight = np.where(
            np.abs(dy) < (175 << (z - 7)), smoothstep(((34 << (z - 7)) - np.abs(dy)) / (24 << (z - 7))), 1
        )
        mask = Image.fromarray(np.uint8(np.asarray(mask) * weight + 0.5))
    layer.putalpha(mask)
    if mask.getbbox():
        layer.save(patch, lossless=True, method=2)
    else:
        # A cropped transition may leave an empty intermediate in the new output directory.
        patch.unlink()


def overview(base_map, folder):
    # Rebuild the footprint of the transition from the same Z7 composite at
    # every native world zoom. Work in aligned source pixels before resampling.
    for patch in (OUT / "7").glob("*/*.webp"):
        x, y = int(patch.parent.name), int(patch.stem)
        terrain = Image.new("RGBA", (SIZE, SIZE))
        weight = np.asarray(Image.open(patch).convert("RGBA").getchannel("A"), dtype="f") / 255
        for region in NORTH:
            f = path(region, 7, x, y)
            if f.exists():
                layer = block(f)
                terrain.alpha_composite(layer)
                if region == "washington":
                    # Washington previously contributed only to the detail layer.
                    # Fade south from the ice edge into the existing base map.
                    depth = (
                        y * SIZE
                        + np.arange(SIZE)[:, None]
                        - (128 << 7) * (1 - math.asinh(math.tan(math.radians(49))) / math.pi)
                    )
                    fade = smoothstep((235 - depth) / 185)
                    fade = fade * smoothstep(
                        ((-117 + 180) * (256 << 7) / 360 - (x * SIZE + np.arange(SIZE))[None, :]) / 75
                    )
                    weight = np.maximum(weight, fade * np.asarray(layer.getchannel("A")) / 255)
        terrain.alpha_composite(Image.open(patch).convert("RGBA"))
        # Extend the inner mask past the transparent margins in the old base.
        alpha = np.asarray(terrain.getchannel("A")) * smoothstep(weight * 1.65)
        terrain.putalpha(Image.fromarray(np.uint8(alpha + 0.5)))
        for level in range(7):
            factor = 1 << (7 - level)
            side = SIZE // factor
            small = terrain.reduce(factor)
            if level == 0:
                # Subpixel corrections should be inconspicuous on the whole globe.
                small.putalpha(small.getchannel("A").point(lambda a: a * 0.55))
            for dx in range(0, side, 256):
                for dy in range(0, side, 256):
                    src = small.crop((dx, dy, min(side, dx + 256), min(side, dy + 256)))
                    if not src.getbbox():
                        continue
                    u, v = x * side + dx, y * side + dy
                    rel = Path(str(level)) / str(u // 256) / f"{v // 256}.png"
                    target = folder / rel
                    base = Image.open(target if target.exists() else base_map / rel)
                    output = base.convert("RGBA")
                    output.alpha_composite(src, (u % 256, v % 256))
                    output = output.convert(base.mode)
                    if base.tobytes() != output.tobytes():
                        target.parent.mkdir(parents=True, exist_ok=True)
                        output.save(target, compress_level=7)


def main():
    global OUT
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("output", type=Path, help="New staging directory, outside the terrain catalogue")
    parser.add_argument(
        "--overview",
        type=Path,
        required=True,
        help="Original world tiles before blending (0/ through 6/)",
    )
    args = parser.parse_args()
    if not (args.overview / "0/0/0.png").is_file():
        parser.error("Expected 0/0/0.png in the overview directory")
    args.output.mkdir(parents=True, exist_ok=False)
    OUT = args.output / "uebergaenge"
    for z in range(12, 6, -1):
        land(z)
        if z <= 9:
            with ThreadPoolExecutor(4) as pool:
                list(pool.map(refine, (OUT / str(z)).glob("*/*.webp")))
    overview(args.overview, args.output)
    for z in range(13):
        build_edges(args.overview if z < 7 else ROOT, args.output, z)


if __name__ == "__main__":
    main()
