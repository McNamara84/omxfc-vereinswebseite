"""Build Coellen's Leaflet atlas from north-up artwork and the current Doyzland relief."""

import hashlib
import json
import math
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw

from atlas_grid import ROOT, blocks, lnglat, overview, render, save

OUT = ROOT / "coellen"
BOUNDS = json.loads((OUT / "bounds.json").read_text())
CENTER = (6.956944, 50.938056)
SIEGBURG = (7.204444, 50.801389)
RADIUS = 6371.0088


def project(lon, lat):
    return np.array([1 + lon / 180, 1 - math.asinh(math.tan(math.radians(lat))) / math.pi]) * (128 << 15)


ORIGIN = project(*CENTER)


def grid(xs, ys):
    # Normalized image control points -> pixels from the world anchor at Z15.
    return tuple((np.array(list(axis)) * extent, np.array(list(axis.values())))
                 for axis, extent in [(xs, 900), (ys, 600)])


REGION = {
    "land": grid({0: -3800, .35: -570, .42: 0, .59: 630, 1: 4800},
                 {0: -3400, .34: -355, .48: -90, .60: 370, 1: 3400}),
    "city": grid({0: -860, .056: -715, .186: -335, .41: 10, .49: 120, .624: 262, .87: 559, 1: 754},
                 {0: -465, .17: -256, .39: -108, .49: -43, .58: 26, .70: 116, .79: 192, 1: 379}),
}
DISTRICTS = {
    "west": grid({0: -905, .254: -715, .773: -335, 1: -171}, {0: -330, 1: 162}),
    # Both ends of the bridge meet at y = -100. Overlap the two river
    # margins so the older crossing in the city overview cannot show through.
    "east": grid({0: 157, .65: 563, 1: 838}, {0: -218, .23: -100, .70: 70, 1: 220}),
    "dom": grid({0: -179, 1: 267}, {0: -325, .15: -246, .435: -100, .726: 2, 1: 94}),
}
MARGINS = {"land": 140, "city": 52, "west": 76, "east": 59, "dom": 48}
# Native level and offsets in the same Z15 space. Crop around the painted detail.
DETAILS = [
    (15, -1140, -780, 1140, 780),
    (16, -920, -440, 960, 525),
    (17, -825, -327, -261, 165),
    (17, -250, -360, 850, 370),
    (18, -215, -276, 174, 136),
    (18, 455, -337, 818, 322),
    (18, -831, -302, -580, -63),
]


def sheet(level, left, top, right, bottom):
    x, y = ORIGIN
    unit = 256 / 2 ** (level - 15)
    return [level, math.floor((x+left)/unit), math.floor((y+top)/unit),
            math.ceil((x+right)/unit), math.ceil((y+bottom)/unit)]


def ring():
    # Match the existing 50 km world contour, including the inward bend at the fortress.
    lon, lat = map(math.radians, CENTER)
    target_lon, target_lat = map(math.radians, SIEGBURG)
    dx = target_lon - lon
    distance = 2 * RADIUS * math.asin(math.hypot(math.sin((target_lat-lat)/2),
        math.sqrt(math.cos(lat)*math.cos(target_lat))*math.sin(dx/2)))
    bearing = math.atan2(math.sin(dx)*math.cos(target_lat),
        math.cos(lat)*math.sin(target_lat) - math.sin(lat)*math.cos(target_lat)*math.cos(dx))
    points = []
    for i in range(720):
        angle = bearing + math.tau*i/720
        arc = (25 + (distance-25)*math.exp(-(1-math.cos(angle-bearing))/.039)) / RADIUS
        phi = math.asin(math.sin(lat)*math.cos(arc) + math.cos(lat)*math.sin(arc)*math.cos(angle))
        lam = lon + math.atan2(math.sin(angle)*math.sin(arc)*math.cos(lat),
                               math.cos(arc)-math.sin(lat)*math.sin(phi))
        points.append([round(math.degrees(lam), 7), round(math.degrees(phi), 7)])
    return points + [points[0]]


def catalog():
    data = json.loads(Path(__file__).with_name("coellen.json").read_text(encoding="utf-8"))
    for place in data["places"]:
        if "anchors" in place:
            place["points"] = [lnglat(ORIGIN, xy) for xy in place.pop("anchors")]
    anchor = {p["id"]: p["points"][0] for p in data["places"]}
    assert sorted(map(int, anchor)) == sorted(set(range(1, 40)) - {7, 8, 13, 14, 29, 35, 36, 37, 38})
    assert len(data["places"]) == len(anchor)
    for entry in [*data["places"], data["wall"], *data["events"]]:
        assert all(ref in anchor for ref in entry["related"])
    wall = ring()
    assert wall[0] == anchor["34"]
    for place in data["places"]:
        for point in place["points"]:
            assert inside(point, "country" if place["zoom"] <= 15 else "city")
    # All connecting runs are conjectural. Only the sites at their ends are attested.
    paths = [
        ["12", [-111, -234], [-105, -107], "24", "31", [5, 23], "25", [102, 110]],
        ["24", [-148, -86], [-142, -240]],
        ["31", [-78, 70], [-70, 173]],
    ]
    data["lines"] = {
        "wall": wall,
        "sewer": [[anchor[p] if isinstance(p, str) else lnglat(ORIGIN, p) for p in path] for path in paths],
    }
    return data


def inside(point, area):
    z, l, t, r, b = BOUNDS[area]
    x, y = project(*point) / (256 * 2 ** (15-z))
    return l <= x < r and t <= y < b


def regional_plate(terrain, data):
    # At true Z13 the ring spans more than four thousand pixels. This full view
    # retains the exact Leaflet anchors even on a phone.
    _, x, y, *_ = BOUNDS["overview"]
    center = ORIGIN / 8 - np.array([x, y])*256
    start = np.rint(center - 1230).astype(int)
    plate = terrain.crop((*start, *(start+2460))).resize((1100, 1100), Image.Resampling.LANCZOS)
    def xy(point):
        return tuple((project(*point)/8 - np.array([x, y])*256 - start)*1100/2460)
    contour = list(map(xy, data["lines"]["wall"]))
    draw = ImageDraw.Draw(plate)
    draw.line(contour, fill="#192f21", width=10, joint="curve")
    draw.line(contour, fill="#8b9b31", width=5, joint="curve")
    save(plate, OUT / "ring.webp")
    data["overview"] = []
    for place in data["places"]:
        if place["minZoom"] != 13:
            continue
        px, py = xy(place["points"][0])
        data["overview"].append({"id": place["id"], "x": round(px/11, 2), "y": round(py/11, 2)})


def main():
    data = catalog()
    terrain = overview(BOUNDS, "doyzland")
    art = {name: Image.open(OUT / f"art/{name}.webp").convert("RGB") for name in [*REGION, *DISTRICTS]}
    def draw(xyz):
        grids = {**REGION, **DISTRICTS} if xyz[0] >= 16 else REGION
        return render(xyz, terrain, art, BOUNDS, ORIGIN, grids, MARGINS)

    base = draw(BOUNDS["overview"])
    save(base, OUT / "overview.webp")
    regional_plate(base, data)
    coverage = {}
    for xyz in [BOUNDS["country"], *(sheet(*args) for args in DETAILS)]:
        coverage.setdefault(xyz[0], []).append(xyz[1:])
        blocks(OUT, xyz, draw, "panorama.webp" if xyz[0] == 15 else None)
    manifest = {"coverage": coverage, "overview": base.size,
                "mask": hashlib.sha256((ROOT / "doyzland.json").read_bytes()).hexdigest()}
    for name, result in [("catalog", data), ("manifest", manifest)]:
        (OUT / f"{name}.json").write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n",
                                         encoding="utf-8", newline="\n")


if __name__ == "__main__":
    main()
