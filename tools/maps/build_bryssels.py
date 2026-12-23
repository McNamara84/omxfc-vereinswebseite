"""Build the illustrated Bryssels atlas on the Beljeq relief. Coordinates are north-up."""

import hashlib
import json
import math
from pathlib import Path

import numpy as np
from PIL import Image

from atlas_grid import ROOT, WORLD, blocks, lnglat, overview, render, save

OUT = ROOT / "bryssels"
BOUNDS = json.loads((OUT / "bounds.json").read_text())
# The base of the Atomium is shared with the journey in MX 15.
LON, LAT = 4.341, 50.895
ORIGIN = np.array([1 + LON/180, 1 - math.asinh(math.tan(math.radians(LAT)))/math.pi]) * WORLD/2


def grid(xs, ys):
    # Source points in the 900 x 600 drawing -> offsets from MX 15, in Z15 pixels.
    return tuple((list(axis), list(axis.values())) for axis in (xs, ys))


REGION = {
    "region": grid({0: -1716, 264: 0, 773: 3355, 900: 4198},
                   {0: -1235, 190: 0, 600: 2665}),
    "south": grid({0: -1120, 168: -205, 292: 125, 457: 514, 601: 988, 798: 1440, 900: 2050},
                  {0: 810, 105: 1234, 240: 1842, 337: 2130, 492: 2510, 600: 3030}),
    "village": grid({0: -152, 900: 238}, {0: -144, 600: 116}),
}
DETAILS = {
    "market": grid({0: 56, 900: 238}, {0: -116, 600: 4}),
    "gate": grid({0: -53, 900: 137}, {0: 13, 600: 139}),
    "mini": grid({0: -176, 900: -26}, {0: 21, 600: 121}),
}
MARGINS = {"region": 83, "south": 98, "village": 48, "market": 77, "gate": 77, "mini": 60}


def fit_valley(image):
    # The village in the wide illustration is much larger than the detailed plan.
    # Compress only the valley in both directions. Stretching entire rows or
    # columns would distort the canal and leave a second Atomium at the seam.
    scale = 4
    def source(x, y):
        dx, dy = x-264, y-190
        r = math.hypot(dx, dy)
        factor = 1 + 1.85*min(1, max(0, (180-r)/70))/(1 + r*r/2200)
        return (264 + factor*dx)*image.width/900, (190 + factor*dy)*image.height/600

    mesh = []
    for x in range(0, 900, 6):
        for y in range(0, 600, 6):
            box = (x*scale, y*scale, (x+6)*scale, (y+6)*scale)
            mesh.append((box, (*source(x, y), *source(x, y+6), *source(x+6, y+6), *source(x+6, y))))
    return image.transform((900*scale, 600*scale), Image.Transform.MESH, mesh, Image.Resampling.BICUBIC)


def sheet(z, left, top, right, bottom):
    x, y = ORIGIN
    unit = 256 / 2**(z-15)
    return [z, math.floor((x+left)/unit), math.floor((y+top)/unit),
            math.ceil((x+right)/unit), math.ceil((y+bottom)/unit)]


def catalog():
    data = json.loads(Path(__file__).with_name("bryssels.json").read_text(encoding="utf-8"))
    ids = [f"{i:02}" for i in range(1, 38)]
    assert [p["id"] for p in data["places"]] == ids
    for place in data["places"]:
        if place["id"] >= "32":
            # Diagram coordinates are percentages. Never pass them to Leaflet.
            assert all(0 < value < 100 for value in place["position"])
            continue
        anchors = place.pop("anchors")
        level, west, north, east, south = BOUNDS["city" if place["zoom"] > 15 else "country"]
        for offset in anchors:
            x, y = (ORIGIN + offset) / (256 * 2**(15-level))
            assert west <= x < east and north <= y < south
        assert all(ref in ids[:31] for ref in place["related"])
        assert len(place.get("sites", [""])) == len(anchors)
        place["points"] = [lnglat(ORIGIN, xy) for xy in anchors]
    for key, path in data["lines"].items():
        data["lines"][key] = [lnglat(ORIGIN, xy) for xy in path]
    return data


def main():
    data = catalog()
    terrain = overview(BOUNDS, "beljeq")
    grids = {**REGION, **DETAILS}
    art = {name: Image.open(OUT / f"art/{name}.webp").convert("RGB") for name in grids}
    art["region"] = fit_valley(art["region"])

    def draw(xyz):
        return render(xyz, terrain, art, BOUNDS, ORIGIN, grids if xyz[0] >= 17 else REGION, MARGINS)

    base = draw(BOUNDS["overview"])
    save(base, OUT / "overview.webp")
    coverage = {}
    for xyz in [
        BOUNDS["country"],
        sheet(14, -1770, -1290, 4100, 3190),
        sheet(15, -1130, -720, 1550, 960),
        sheet(15, -1010, 1060, 1820, 2920),
        sheet(15, 1610, -870, 4080, 1090),
        sheet(16, -350, -258, 390, 268),
        sheet(17, -200, -160, 254, 172),
        sheet(18, -177, -137, 239, 140),
    ]:
        coverage.setdefault(xyz[0], []).append(xyz[1:])
        blocks(OUT, xyz, draw, "panorama.webp" if xyz[0] == 15 and len(coverage[15]) == 1 else None)

    manifest = {"coverage": coverage, "overview": base.size,
                "mask": hashlib.sha256((ROOT / "beljeq.json").read_bytes()).hexdigest()}
    for name, result in [("catalog", data), ("manifest", manifest)]:
        (OUT / f"{name}.json").write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n",
                                         encoding="utf-8", newline="\n")


if __name__ == "__main__":
    main()
