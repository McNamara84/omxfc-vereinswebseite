"""Generate the Parii atlas from the eleven unlabelled Figma illustrations."""

import argparse
import hashlib
import json
import math
from pathlib import Path

import numpy as np
from PIL import Image, ImageFilter

from atlas_grid import ROOT, blocks, lnglat, overview, render, save
from build_parii_wall import BOUNDS, EARTH, LAT, LON, RADIUS, distance, project, resolution

SOURCE = ROOT / "parii"
ORIGIN = project(LAT, LON, 15)
PAPER = (15, 47, 50)


def grid(x, y):
    return ((list(x), list(x.values())), (list(y), list(y.values())))


# Source points in 900 x 600 drawing units. Destinations are Z15 pixels
# relative to the foot of the Eiffel Tower. The wall is projected separately.
CITY = {
    "stadt": grid({0: -1180, 187: 0, 457: 1006, 540: 1291, 900: 2980},
                  {0: -1540, 226: -480, 370: 0, 418: 190, 506: 884, 600: 1530}),
    "eccon": grid({0: -1200, 234: -940, 495: -653, 900: -180},
                  {0: -7970, 228: -7464, 330: -7350, 600: -6970}),
}
RIVER = {
    "fluss": grid({0: -445, 222: 0, 702: 1006, 900: 1410},
                  {0: -820, 155: -334, 282: -148, 383: 0, 600: 660}),
}
DETAILS = {
    "turm": grid({0: -279, 468: 0, 900: 257}, {0: -304, 456: 0, 600: 96}),
    "palast": grid({0: 786, 450: 1006, 900: 1226}, {0: -222, 286: -79, 600: 65}),
    "insel": grid({0: 1056, 423: 1291, 900: 1556}, {0: 46, 288: 190, 600: 340}),
    "sante": grid({0: 742, 450: 1107, 900: 1472}, {0: 310, 114: 442, 277: 884, 600: 1110}),
    "nest": grid({0: 251, 459: 506, 900: 751}, {0: 287, 204: 400, 600: 620}),
}
MARGINS = {"stadt": 72, "eccon": 67, "fluss": 78, **dict.fromkeys(DETAILS, 65)}


def breach(bearing):
    lat, lon, angle = map(math.radians, [LAT, LON, bearing])
    delta = (RADIUS - 370) / EARTH
    north = math.asin(math.sin(lat)*math.cos(delta) + math.cos(lat)*math.sin(delta)*math.cos(angle))
    east = lon + math.atan2(math.sin(angle)*math.sin(delta)*math.cos(lat),
                            math.cos(delta) - math.sin(lat)*math.sin(north))
    return project(math.degrees(north), math.degrees(east), 15) - ORIGIN


def catalog():
    data = json.loads(Path(__file__).with_name("parii.json").read_text(encoding="utf-8"))
    assert [p["id"] for p in data["places"]] == [f"{i:02}" for i in [*range(1, 15), *range(23, 42), 47]]
    locations = [p for main in data["places"] for p in [main, *main.get("alternatives", [])]]
    ids = {p["id"] for p in locations}
    assert ids - {p["id"] for p in data["places"]} == {"47a", "47b", "47c", "47d"}
    for place in locations:
        if "alternatives" in place:
            continue
        anchor = breach(place.pop("bearing")) if "bearing" in place else place.pop("anchor")
        assert set(place["related"]) <= ids
        z, west, north, east, south = BOUNDS["city" if place["zoom"] > 15 else "country"]
        x, y = (ORIGIN + anchor) / 2**(15-z)
        assert west <= x / 256 < east and north <= y / 256 < south and distance(x, y, z) < RADIUS
        place["points"] = [lnglat(ORIGIN, anchor)]
    for key, line in data["lines"].items():
        data["lines"][key] = [lnglat(ORIGIN, anchor) for anchor in line]
    return data


def sheet(z, left, top, right, bottom):
    x, y = ORIGIN
    unit = 256 / 2**(z-15)
    return [z, math.floor((x+left)/unit), math.floor((y+top)/unit),
            math.ceil((x+right)/unit), math.ceil((y+bottom)/unit)]


def region(wall):
    # Check the country coverage, but keep the main world out of the atlas,
    # even in the preview, the drag buffer and partially covered edge tiles.
    size = overview(BOUNDS, "fraace").size
    z, left, top, *_ = BOUNDS["overview"]
    x, y = project(LAT, LON, z) - np.array([left, top])*256
    radius = RADIUS / resolution(z)
    # The drawing uses unequal horizontal and vertical radii.
    scale = np.array([521, 488]) / radius
    corner = np.array([768, 508]) - np.array([x, y])*scale
    box = (*corner, *(corner + np.array(size)*scale))
    return wall.transform(size, Image.Transform.EXTENT, box, Image.Resampling.BICUBIC,
                          fillcolor=PAPER)


def clip(image, xyz):
    z, left, top, *_ = xyz
    x = left*256 + np.arange(image.width) + .5
    for start in range(0, image.height, 256):
        y = top*256 + np.arange(start, min(start + 256, image.height)) + .5
        d = distance(x, y[:, None], z)
        alpha = np.clip((d - RADIUS) / 125 + 1, 0, 1)
        image.paste(PAPER, (0, start, image.width, start+len(y)), Image.fromarray((255*alpha).astype("uint8")))
    return image


def main(out):
    data = catalog()
    grids = {**CITY, **RIVER, **DETAILS}
    art = {key: Image.open(SOURCE / f"art/{key}.webp").convert("RGB") for key in [*grids, "wall"]}
    terrain = region(art["wall"])

    def draw(xyz):
        z = xyz[0]
        layers = CITY if z <= 14 else {**CITY, **RIVER} if z == 15 else grids
        result = render(xyz, terrain, art, BOUNDS, ORIGIN, layers, MARGINS)
        if z >= 17:
            return result.filter(ImageFilter.UnsharpMask(radius=2, percent=83, threshold=3))
        return clip(result, xyz)

    base = draw(BOUNDS["overview"])
    save(base, out / "overview.webp")
    coverage = {}
    sheets = [BOUNDS["country"], sheet(14, -1160, -1530, 2920, 1500),
              BOUNDS["city"], sheet(15, -1190, -7970, -190, -6970)]
    for z in range(16, 19):
        for gx, gy in DETAILS.values():
            sheets.append(sheet(z, gx[1][0], gy[1][0], gx[1][-1], gy[1][-1]))
    for xyz in sheets:
        coverage.setdefault(xyz[0], []).append(xyz[1:])
        blocks(out, xyz, draw, "panorama.webp" if xyz == BOUNDS["city"] else None)
    manifest = {"coverage": coverage, "overview": base.size,
                "mask": hashlib.sha256((ROOT / "fraace.json").read_bytes()).hexdigest()}
    if out.resolve() != SOURCE.resolve():
        (out / "bounds.json").write_bytes((SOURCE / "bounds.json").read_bytes())
    for name, result in [("catalog", data), ("manifest", manifest)]:
        (out / f"{name}.json").write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n",
                                         encoding="utf-8", newline="\n")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=SOURCE)
    main(parser.parse_args().output)
