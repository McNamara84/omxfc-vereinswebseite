"""Export Millan on Leaflet's XYZ grid. Run with Pillow 13 and NumPy 2.5."""
import hashlib
import json
from pathlib import Path

import numpy as np
from PIL import Image

from atlas_grid import ROOT, blocks, lnglat as coordinates, overview, render, save

OUT = ROOT / "millan"
BOUNDS = json.loads((OUT / "bounds.json").read_text())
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
    return coordinates(ORIGIN, point)


def project(region, point):
    return lnglat([np.interp(value, *grid) for value, grid in zip(point, GRIDS[region])])


def main():
    terrain = overview(BOUNDS, "ittalya")

    def render_sheet(xyz):
        return render(xyz, terrain, art, BOUNDS, ORIGIN, GRIDS)

    art = {name: Image.open(OUT / f"art/{name}.webp").convert("RGB") for name in GRIDS}
    # The whole Z12 base is always available, even if a finer request fails.
    save(render_sheet(BOUNDS["overview"]), OUT / "overview.webp")
    coverage = {}
    for z, x0, y0, x1, y1 in (BOUNDS["country"], [15, 17213, 11725, 17222, 11730],
                              [16, 34427, 23450, 34444, 23459]):
        coverage[z] = [x0, y0, x1, y1]
        blocks(OUT, [z, x0, y0, x1, y1], render_sheet, "panorama.webp" if z == 15 else None)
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
