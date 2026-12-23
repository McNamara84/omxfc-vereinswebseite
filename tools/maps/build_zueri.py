"""Project the Züri plates and their separate anchors onto Leaflet's XYZ grid."""
import hashlib
import json
from pathlib import Path

import numpy as np
from PIL import Image

from atlas_grid import ROOT, blocks, lnglat, overview, render, save

OUT = ROOT / "zueri"
BOUNDS = json.loads((OUT / "bounds.json").read_text())
ORIGIN = np.array([17160, 11476]) * 256
# Control points in the illustrated 835 x 557 sketches and Z15 pixels relative to ORIGIN.
# Rectify the long lake to meet the outlet, the two shores and the eastern mine.
GRIDS = {
    "lake": (
        ([0, 147, 225, 325, 665, 788, 835], [-2080, 294, 729, 2744, 10337, 11129, 12220]),
        ([0, 59, 140, 320, 409, 557], [-1050, 30, 1120, 4720, 6820, 8900]),
    ),
    "city": (([0, 835], [-288, 965]), ([0, 557], [-372, 463])),
    "temple": (([0, 835], [-95.30, 505.90]), ([0, 557], [1058.56, 1459.60])),
    "village": (([0, 835], [714, 1549]), ([0, 557], [566, 1123])),
}
# Native coverage can consist of multiple, non-adjacent sheets at the same zoom.
SHEETS = [
    BOUNDS["country"],
    [15, 17158, 11474, 17167, 11483],
    [15, 17198, 11498, 17206, 11505],
    [16, 34317, 22949, 34333, 22966],
    [17, 68641, 45922, 68646, 45927],  # crater
    [17, 68642, 45902, 68648, 45908],  # vault
    [17, 68654, 45914, 68660, 45920],  # inn
]


def project(region, point):
    return lnglat(ORIGIN, [np.interp(v, *grid) for v, grid in zip(point, GRIDS[region])])


def catalog():
    data = json.loads(Path(__file__).with_name("zueri.json").read_text(encoding="utf-8"))
    assert [p["id"] for p in data["places"]] == [f"{i:02}" for i in range(1, 27)]
    for place in data["places"]:
        place["points"] = [project(place["region"], point) for point in place.pop("anchors")]
    # Reuse 06 at both shores and in the city rather than creating duplicate entries.
    data["places"][5]["points"].extend([
        project("city", [548, 464]), project("village", [581, 501]), project("temple", [815, 328]),
    ])
    anchor = {p["id"]: p["points"][0] for p in data["places"]}
    assert all(key in anchor for p in data["places"] + data["routes"] for key in p["related"])
    # Separate overview hotspots on the unprojected lake plate (percent).
    data["overview"] = [
        {"id": key, "x": x, "y": y}
        for key, x, y in [("01", 15, 11), ("14", 32, 18), ("15", 12, 38),
                          ("06", 49, 64), ("16", 77, 78), ("17", 94, 68)]
    ]
    landing = project("temple", [799, 252])
    data["lines"] = {
        "caravan": [
            anchor["16"], *[project("lake", p) for p in [
                [722, 376], [742, 347], [705, 310], [530, 312], [400, 286], [337, 219], [285, 139],
            ]], anchor["14"], project("village", [532, 278]), project("village", [615, 120]),
            project("lake", [234, 21]),
        ],
        "boat": [anchor["26"], landing],
        "foot": [
            landing, project("temple", [724, 260]), anchor["23"], project("temple", [564, 239]),
            anchor["19"], project("temple", [365, 224]), project("temple", [379, 343]),
            anchor["22"], anchor["24"], project("temple", [126, 513]), lnglat(ORIGIN, [-139, 1130]),
            anchor["10"], anchor["07"], project("city", [300, 338]), anchor["01"],
        ],
    }
    return data


def main():
    terrain = overview(BOUNDS, "suizza")
    art = {name: Image.open(OUT / f"art/{name}.webp").convert("RGB") for name in GRIDS}
    grids = {name: tuple((np.array(source)*limit/size, target)
                         for (source, target), size, limit in zip(axes, (835, 557), (900, 600)))
             for name, axes in GRIDS.items()}

    def render_sheet(xyz):
        return render(xyz, terrain, art, BOUNDS, ORIGIN, grids, margins={"city": 83, "village": 90, "temple": 78})

    with Image.open(OUT / "art/vault.webp") as vault:
        save(vault.resize((384, 256), Image.Resampling.LANCZOS), OUT / "teaser.webp")
    base = render_sheet(BOUNDS["overview"])
    save(base, OUT / "overview.webp")
    coverage = {}
    for xyz in SHEETS:
        coverage.setdefault(xyz[0], []).append(xyz[1:])
        blocks(OUT, xyz, render_sheet, "panorama.webp" if xyz == SHEETS[1] else None)
    manifest = {"coverage": coverage, "overview": base.size,
                "mask": hashlib.sha256((ROOT / "suizza.json").read_bytes()).hexdigest()}
    for name, data in [("manifest", manifest), ("catalog", catalog())]:
        (OUT / f"{name}.json").write_text(json.dumps(data, ensure_ascii=False, indent=2)+"\n",
                                           encoding="utf-8", newline="\n")


if __name__ == "__main__":
    main()
