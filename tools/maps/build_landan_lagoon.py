"""Rebuild only the Britana WebP blocks intersecting the Landán floodplain.

Run against the pre-Landán revision, never an already compressed correction.
Map coordinates are global Z12 pixels, with a local origin at XYZ 2044/1361.
"""
import argparse
import io
import subprocess
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter

from atlas_grid import ROOT

BASE = "b961d7b910192549a9332e014b41450173cc2f0d"
# Eight metres is an illustration brief, not a computed flood elevation.
# Draw the northern bank first, leaving the round lake and island intact.
BANK = [
    (520, 387), (541, 375), (555, 368), (570, 360), (583, 362), (601, 351),
    (611, 355), (619, 343), (631, 350), (645, 337), (651, 319), (643, 314),
    (651, 308), (659, 293), (660, 268), (673, 252), (689, 246), (704, 241),
    (722, 245), (730, 261), (741, 271), (756, 278), (760, 264), (770, 262),
    (776, 277), (791, 272), (800, 263), (809, 268), (830, 277), (851, 284),
    (865, 277), (850, 293), (834, 299), (820, 318), (812, 315), (793, 329),
    (784, 322), (774, 346), (761, 339), (750, 361), (742, 351), (732, 373),
    (723, 359), (713, 382), (703, 374), (690, 398), (678, 389), (660, 402),
    (649, 386), (627, 394), (613, 384), (603, 391), (592, 382), (573, 394),
    (558, 383), (542, 388), (519, 399)
]
ISLANDS = [
    [(675, 328), (680, 311), (692, 300), (699, 305), (694, 319)],
    [(702, 300), (710, 307), (722, 284), (717, 279)],
    [(735, 292), (748, 298), (734, 317), (720, 324)],
    [(752, 302), (762, 320), (750, 330), (744, 324)],
    [(775, 297), (792, 300), (780, 315), (770, 308)],
    [(799, 289), (817, 295), (799, 303)],
    [(692, 363), (701, 343), (719, 331), (714, 351)],
    [(665, 370), (674, 353), (687, 345), (676, 367)],
    [(647, 373), (658, 356), (665, 349), (662, 371)],
    [(624, 369), (634, 356), (641, 355), (638, 367)],
]


def floodplain():
    origin = np.min(BANK, axis=0) - 8
    extent = np.max(BANK, axis=0) + 8 - origin
    mask = Image.new("L", tuple(extent * 4))
    draw = ImageDraw.Draw(mask)
    for i, shape in enumerate([BANK, *ISLANDS]):
        draw.polygon([tuple(p) for p in (np.array(shape) - origin) * 4], fill=0 if i else 255)
    # Sample the same irregular shoreline at all levels. Preserve the existing
    # diagonal channels, then vary the alluvial banks on two smaller scales.
    rng = np.random.default_rng(2556)
    def field(step):
        samples = rng.normal(128, 40, (mask.height//step, mask.width//step)).clip(0, 255)
        return (np.asarray(Image.fromarray(samples.astype("uint8")).resize(mask.size), dtype=float)-128)/40

    y, x = np.indices((mask.height, mask.width))
    def displaced(axis, size):
        return np.clip(np.rint(axis + 6*field(31) + 2*field(7)), 0, size-1).astype(int)

    smooth = mask.filter(ImageFilter.GaussianBlur(13))
    coast = np.asarray(smooth)[displaced(y, mask.height), displaced(x, mask.width)]
    mask = Image.fromarray((coast > 105).astype("uint8")*255)
    shore = np.asarray(mask.filter(ImageFilter.GaussianBlur(18))) / 255
    water = np.stack([107 - 79*shore, 182 - 56*shore, 178 - 18*shore], axis=2)
    rgba = np.dstack([water + (field(11)*3 + field(42)*4)[:, :, None], mask.filter(ImageFilter.GaussianBlur(2))])
    return origin + np.array([2044, 1361])*256, Image.fromarray(rgba.astype("uint8"))


def rebuild(output):
    origin, mask = floodplain()
    for z in range(7, 13):
        scale = 2**(12-z)
        start = origin // scale
        end = (origin + np.array(mask.size)//4 + scale - 1) // scale
        canvas = Image.new("RGBA", tuple((end-start)*scale*4))
        canvas.paste(mask, tuple((origin-start*scale)*4))
        patch = canvas.resize(tuple(end-start), Image.Resampling.LANCZOS)
        for x in range(start[0]//1024, (end[0]-1)//1024+1):
            for y in range(start[1]//1024, (end[1]-1)//1024+1):
                offset = tuple(start - np.array([x, y])*1024)
                left, top = -offset[0], -offset[1]
                if not patch.getchannel("A").crop((left, top, left+1024, top+1024)).getbbox():
                    continue
                path = Path(f"britana/{z}/{x}/{y}.webp")
                original = subprocess.check_output(
                    ["git", "show", f"{BASE}:resources/maps/maddraxiversum/{path.as_posix()}"],
                    cwd=ROOT.parents[2])
                block = Image.open(io.BytesIO(original)).convert("RGBA")
                alpha = block.getchannel("A")
                block.paste(patch, offset, patch)
                block.putalpha(alpha)
                dest = output / path
                dest.parent.mkdir(parents=True, exist_ok=True)
                block.save(dest, quality=95, method=5)
                assert Image.open(dest).convert("RGBA").getchannel("A").tobytes() == alpha.tobytes()
                print(path)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=ROOT)
    rebuild(parser.parse_args().output)
