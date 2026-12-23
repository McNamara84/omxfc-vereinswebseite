"""Export Millan on Leaflet's XYZ grid. Run with Pillow 13 and NumPy 2.5."""
import hashlib
import json
import math
from pathlib import Path

import numpy as np
from PIL import Image

ROOT = Path(__file__).resolve().parents[2] / "resources/maps/maddraxiversum"
OUT = ROOT / "millan"
BOUNDS = json.loads((OUT / "bounds.json").read_text())
WORLD = 256 << 15
# Coordinates in Z15 pixels relative to the world marker for Millan.
ORIGIN = np.array([4408362.378490311, 3002289.284755936])
# Ground control points for the three panoramas, measured on a 900 x 600 grid.
# The nonlinear projection of the distant hills pins both Montsaa and San Siro.
GRIDS = {
    "umland": (
        ([0, 95, 245, 355, 552, 750, 900], [-5350, -2975, -1456, -770, 117, 1871, 5350]),
        ([0, 90, 112, 232, 280, 333, 492, 600], [-6250, -4019, -3650, -517, -55, 187, 1310, 4330]),
    ),
    "millan": (([0, 900], [-891, 405]), ([0, 600], [-438, 426])),
    "sansiiro": (([0, 900], [-1595.5, -1037.5]), ([0, 600], [-664.56, -292.56])),
}


def lnglat(point):
    x, y = (ORIGIN + point) / WORLD
    return [round(360*x-180, 7), round(math.degrees(math.atan(math.sinh(math.pi*(1-2*y)))), 7)]


def project(region, point):
    return lnglat([np.interp(value, *grid) for value, grid in zip(point, GRIDS[region])])


def save(image, path):
    path.parent.mkdir(parents=True, exist_ok=True)
    image.save(path, quality=91, method=5)


def overview():
    z, x0, y0, x1, y1 = BOUNDS["overview"]
    image = Image.new("RGB", ((x1-x0)*256, (y1-y0)*256))
    for x in range(x0, x1):
        for y in range(y0, y1):
            block = ROOT / f"ittalya/{z}/{x//4}/{y//4}.webp"
            left, top = x % 4 * 256, y % 4 * 256
            with Image.open(block) as source:
                tile = source.crop((left, top, left+256, top+256)).convert("RGBA")
            assert tile.getextrema()[3] == (255, 255)
            assert np.all(np.asarray(tile)[:, :, :3].any(axis=2))
            image.paste(tile, ((x-x0)*256, (y-y0)*256))
    return image


def render(xyz, terrain, art):
    z, x0, y0, x1, y1 = xyz
    width, height = (x1-x0)*256, (y1-y0)*256
    scale = 2 ** (15-z)
    # Use the same pixel centres for all zoom levels, including partial edge blocks.
    x = (x0*256 + np.arange(width) + .5)*scale - ORIGIN[0]
    y = (y0*256 + np.arange(height) + .5)*scale - ORIGIN[1]
    _, ox, oy, *_ = BOUNDS["overview"]
    dx, dy = x0*256*scale/8-ox*256, y0*256*scale/8-oy*256
    result = terrain.transform((width, height), Image.Transform.EXTENT,
                               (dx, dy, dx+width*scale/8, dy+height*scale/8), Image.Resampling.BICUBIC)
    for name, (gx, gy) in GRIDS.items():
        # Rectify each strip of the panorama before blending its forest margins.
        u = np.interp(x, *reversed(gx))
        v = np.interp(y, *reversed(gy))
        if not ((u > 0) & (u < 900)).any() or not ((v > 0) & (v < 600)).any():
            continue
        fade = np.minimum(np.minimum(u, 900-u), np.minimum(v, 600-v)[:, None])
        alpha = Image.fromarray((255*np.clip(fade/30, 0, 1)).astype("uint8"))
        mesh = []
        # Clip both sides of each transform. Pillow clips the destination rectangle
        # but otherwise restarts the full source quad at every 1024 px block edge.
        def strips(grid, offset, limit):
            source, target = grid
            edges = (np.array(target)+offset)/scale
            points = np.unique(np.clip(np.rint(edges).astype(int), 0, limit))
            samples = np.interp(points, edges, source)*1536/900
            return zip(points, points[1:], samples, samples[1:])
        for a, b, l, r in strips(gx, ORIGIN[0]-x0*256*scale, width):
            for c, d, t, s in strips(gy, ORIGIN[1]-y0*256*scale, height):
                mesh.append(((a, c, b, d), (l, t, l, s, r, s, r, t)))
        layer = art[name].transform(result.size, Image.Transform.MESH, mesh, Image.Resampling.BICUBIC)
        result.paste(layer, mask=alpha)
    return result


def main():
    terrain = overview()
    art = {name: Image.open(OUT / f"art/{name}.webp").convert("RGB") for name in GRIDS}
    # The whole Z12 base is always available, even if a finer request fails.
    save(render(BOUNDS["overview"], terrain, art), OUT / "overview.webp")
    coverage = {}
    for z, x0, y0, x1, y1 in (BOUNDS["country"], [15, 17213, 11725, 17222, 11730],
                              [16, 34427, 23450, 34444, 23459]):
        coverage[z] = [x0, y0, x1, y1]
        # Render the whole sheet with bleed before cutting, so no projection is
        # ever rounded independently on opposite sides of a block boundary.
        left, top = x0//4, y0//4
        right, bottom = (x1+3)//4, (y1+3)//4
        sheet = render([z, left*4, top*4, right*4, bottom*4], terrain, art)
        if z == 15:
            crop = ((x0-4*left)*256, (y0-4*top)*256, (x1-4*left)*256, (y1-4*top)*256)
            sheet.crop(crop).save(OUT / "panorama.webp", quality=86, method=5)
        for x in range(left, right):
            for y in range(top, bottom):
                dx, dy = (x-left)*1024, (y-top)*1024
                block = sheet.crop((dx, dy, dx+1024, dy+1024))
                save(block, OUT / f"{z}/{x}/{y}.webp")
    places = json.loads(Path(__file__).with_name("millan.json").read_text(encoding="utf-8"))
    for place in places:
        place["points"] = [project(place["region"], point) for point in place.pop("anchors")]
        if place["id"] == "21":
            place["points"] = [[9.266667, 45.583333]]
    lines = {
        "motorbike": [project("millan", p) for p in [[153,263],[233,245],[333,224],[466,254],[579,277],[670,258]]],
        "attack": [lnglat(p) for p in [[-2100,-5800],[-1000,-4500],[-761,-3650],[-360,-2400],
                                          [-110,-1260],[-37,-750],[-37,-370],[-318,-291]]],
        "trade": [lnglat(p) for p in [[1871,-4019],[1300,-2880],[590,-2090],[640,-1300],
                                        [388,-390],[333,-251]]],
        "sewer": [project("millan", p) for p in [[261,209],[311,237],[343,235],[466,254],[586,312],[700,266]]],
        "outfall": [project("millan", p) for p in [[343,235],[306,247],[278,342],[264,395]]],
        "ford": [lnglat(p) for p in [[-1110,-480],[-1020,-493],[-905,-362],[-810,-181],[-771,-58],[-671,-59]]],
    }
    manifest = {"coverage": coverage, "mask": hashlib.sha256((ROOT / "ittalya.json").read_bytes()).hexdigest()}
    for name, data in [("manifest", manifest), ("catalog", {"places": places, "lines": lines})]:
        (OUT / f"{name}.json").write_text(json.dumps(data, ensure_ascii=False, indent=2)+"\n",
                                           encoding="utf-8", newline="\n")


if __name__ == "__main__":
    main()
