"""Generate the continuous Landán atlas. All offsets are Z15 pixels from the Bank of England."""
import argparse
import hashlib
import json
import math
from pathlib import Path

import numpy as np
from PIL import Image

from atlas_grid import ROOT, WORLD, blocks, lnglat, overview, render, save

SOURCE = ROOT / "landan"
BOUNDS = json.loads((SOURCE / "bounds.json").read_text())
ORIGIN = np.array([1 - .08843/180, 1 - math.asinh(math.tan(math.radians(51.5142)))/math.pi]) * WORLD/2


def grid(xs, ys):
    # atlas_grid projects these reference points from the 900 x 600 drawing.
    return tuple((list(axis), list(axis.values())) for axis in (xs, ys))


# The city panorama connects the neighbourhoods. Overstated buildings are tied
# to their foundations. Wider forest and water margins meet the Britana relief.
CITY = {
    "ufer": grid({0: -3920, 900: 1830}, {0: -1550, 284: 362, 600: 2250}),
    "stadt": grid({0: -2920, 435: -850, 681: 0, 802: 271, 872: 358, 900: 950},
                  {0: -305, 100: 0, 230: 330, 600: 1550}),
    "wald": grid({0: -2770, 355: -2064, 478: -1750, 681: -1390, 780: -1248, 900: -980},
                 {0: 7, 138: 494, 213: 648, 350: 1070, 488: 1306, 600: 1580}),
    "nord": grid({0: -1460, 159: -1142, 418: -982, 536: -899, 900: -470},
                 {0: -574, 149: -398, 353: -195, 600: 104}),
    "sued": grid({0: -1220, 290: -790, 560: -605, 780: -467, 900: -170},
                 {0: 26, 155: 246, 297: 443, 476: 747, 600: 945}),
    "see": grid({0: -580, 164: -336, 300: -111, 390: 0, 660: 216, 740: 280, 853: 377, 900: 459},
                {0: -229, 177: 0, 371: 268, 600: 560}),
    "west": grid({0: -1050, 137: -984, 277: -918, 403: -861, 510: -816, 614: -781, 830: -699, 900: -652},
                 {0: 369, 115: 457, 199: 538, 345: 604, 467: 666, 600: 764}),
}
DETAILS = {
    "insel": grid({0: -104, 900: 104}, {0: -80, 600: 59}),
    "bruecke": grid({0: 196, 900: 452}, {0: 189, 600: 389}),
    "tor": grid({0: -901, 900: -821}, {0: 510, 600: 566}),
}
MARGINS = {"ufer": 124, "stadt": 91, "see": 57, "nord": 88, "wald": 90, "west": 58, "sued": 90,
           "insel": 58, "bruecke": 91, "tor": 105}


def align_bridge(image):
    # The drawing foreshortens the distance from the temple to the towers.
    # Shift the river bank south in the east only, retaining the square temple.
    def point(u, v):
        weight = np.clip((u-462)/287, 0, 1)
        source = np.interp(v, [0, 175, 425, 600], [0, 98, 338, 600])
        return u*image.width/900, (v + weight*(source-v))*image.height/600

    mesh = []
    for u in range(0, 900, 12):
        for v in range(0, 600, 12):
            quad = (*point(u, v), *point(u, v+12), *point(u+12, v+12), *point(u+12, v))
            mesh.append(((2*u, 2*v, 2*u+24, 2*v+24), quad))
    return image.transform((1800, 1200), Image.Transform.MESH, mesh, Image.Resampling.BICUBIC)


def sheet(z, left, top, right, bottom):
    x, y = ORIGIN
    unit = 256 / 2**(z-15)
    return [z, math.floor((x+left)/unit), math.floor((y+top)/unit),
            math.ceil((x+right)/unit), math.ceil((y+bottom)/unit)]


def catalog():
    data = json.loads(Path(__file__).with_name("landan.json").read_text(encoding="utf-8"))
    assert [p["id"] for p in data["places"]] == [f"{i:02}" for i in range(1, 46)]
    assert [p["id"] for p in data["stations"]] == list("ABCD")
    locations = [p for main in data["places"] for p in [main, *main.get("alternatives", [])]]
    ids = {p["id"] for p in locations if "anchor" in p}
    assert len(locations) == 59 and len(ids) == 50
    for place in locations + data["stations"]:
        if "position" in place:
            assert len(place["position"]) == 2 and all(0 < n < 100 for n in place["position"])
            assert "anchor" not in place and place["id"] >= "38"
            continue
        anchor = place.pop("anchor")
        assert place["id"] < "38" and set(place["related"]) <= ids
        level, west, north, east, south = BOUNDS["city" if place["zoom"] > 15 else "country"]
        x, y = (ORIGIN + anchor) / (256 * 2**(15-level))
        assert west <= x < east and north <= y < south
        place["points"] = [lnglat(ORIGIN, anchor)]
    return data


def main(out):
    data = catalog()
    terrain = overview(BOUNDS, "britana")
    grids = {**CITY, **DETAILS}
    art = {name: Image.open(SOURCE / f"art/{name}.webp").convert("RGB") for name in grids}

    art["see"] = align_bridge(art["see"])

    def draw(xyz):
        return render(xyz, terrain, art, BOUNDS, ORIGIN, grids if xyz[0] >= 17 else CITY, MARGINS)

    base = draw(BOUNDS["overview"])
    save(base, out / "overview.webp")
    coverage = {}
    for xyz in [
        BOUNDS["country"],
        sheet(14, -2740, -1075, 725, 1700),
        BOUNDS["city"],
        sheet(16, -1140, -540, 480, 822),
        sheet(16, -2190, 210, -1190, 1380),
        sheet(17, -298, -230, 435, 531),
        sheet(17, -1052, 347, -650, 761),
        sheet(18, -147, -99, 138, 98),
        sheet(18, 188, 199, 433, 426),
        sheet(18, -961, 441, -727, 631),
    ]:
        coverage.setdefault(xyz[0], []).append(xyz[1:])
        blocks(out, xyz, draw, "panorama.webp" if xyz[0] == 15 else None)
    manifest = {"coverage": coverage, "overview": base.size,
                "mask": hashlib.sha256((ROOT / "britana.json").read_bytes()).hexdigest()}
    for name, result in [("catalog", data), ("manifest", manifest)]:
        (out / f"{name}.json").write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n",
                                         encoding="utf-8", newline="\n")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=SOURCE)
    main(parser.parse_args().output)
