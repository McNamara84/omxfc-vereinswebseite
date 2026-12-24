"""Generate the private island atlas from the unlabelled illustrations and sketch anchors."""
import argparse
import hashlib
import json
from pathlib import Path

import numpy as np
from PIL import Image, ImageChops, ImageDraw, ImageFilter

from atlas_grid import ROOT, render, save
from build_inseln_coast import ART, layer
from inseln_grid import DATA, BOUNDS, ORIGIN, PITCH, CENTRE, lonlat, project, rings, sheet

SOURCE = ROOT / "inseln"
# Bounds for the camera, distinct from the area of each illustration.
AREAS = {
    "inselnBurg": [401, 545, 423, 562],
    "inselnDorf": [344, 590, 374, 611],
    "inselnBerg": [285, 365, 378, 457],
    "inselnSpeer": [654, 555, 806, 720],
    "inselnKueste": [410, 110, 482, 174],
    "inselnFels": [78, 699, 118, 767],
}


def grid(xs, ys):
    # Piecewise-linear registration. Input knots are fractions of the Figma sheet.
    return tuple(([p*size for p in knots], (np.array(list(knots.values()))-c)*PITCH)
                 for knots, size, c in zip((xs, ys), (900, 600), CENTRE))


def rectangle(x, y, width, u=.5, v=.5):
    return grid({0: x-u*width, 1: x+(1-u)*width}, {0: y-v*width*2/3, 1: y+(1-v)*width*2/3})


REGIONAL = {
    "haupt": grid({0: 90, .24: 185, .3: 217, .47: 305, .60: 412, .75: 495, 1: 657},
                  {0: 310, .14: 402, .32: 446, .62: 553, .86: 635, 1: 666}),
    "west": grid({0: 323, .28: 362, .54: 412, .95: 465, 1: 488},
                 {0: 502, .24: 553, .41: 600, .87: 646, 1: 669}),
    "speer": grid({0: 635, .25: 682, .50: 738, 1: 837},
                  {0: 552, .07: 572, .24: 602, .43: 634, .83: 707, 1: 752}),
    "berg": grid({0: 270, .29: 305, .52: 330, .7: 355, 1: 397},
                 {0: 345, .26: 389, .78: 433, 1: 459}),
    "kueste": grid({0: 397, .48: 448, .74: 469, 1: 491},
                   {0: 113, .24: 137, .72: 154, 1: 178}),
    "fels": rectangle(96, 728, 74, .52, .3),
}
# The two close-ups replace the regional landmarks. The forest at their
# margins hides the much larger symbols used by the small-scale drawing.
DETAILS = {"burgwald": rectangle(412, 553, 72), "dorfwald": rectangle(363, 600, 60),
           "burg": rectangle(412, 553, 22, .50, .43), "dorf": rectangle(362, 600, 29, .66, .42)}


# Evidence for the location is separate from the condition assumed for late 2556.
REAL = {"28", "51", "51a", "51b", "51c", "52", "53", "54", "55"}
SKETCH = {"01", "02", "04", "10", "11", "12", "13", "16", "17", "18", "19", "21", "21b",
          "21d", "23a", "23b", "27", "32", "33", "34", "36", "39", "40", "41", "50"}
STATES = {
    "12": "Erneuerung der Brücke angenommen", "14": "Bewohnung offen", "21": "Wiederbesiedlung angenommen",
    "27": "Verlassenes Nest", "37": "Bewohnung offen", "47": "Nach dem Blackout",
    "53": "Erhalt seit 2545 angenommen",
}


# Artwork keys follow the rows of each unlabelled 2 × 2 texture sheet.
CLOSE_UPS = {
    "siedlungen": ["21a", "21b", "21c", "21d"],
    "gebirge-kueste": ["11", "12", "28", "27"],
}


def close_ups(art):
    anchors = {p["id"]: p["anchor"] for p in DATA["places"] if "anchor" in p}
    grids = {}
    for name, ids in CLOSE_UPS.items():
        with Image.open(ART / f"{name}.webp") as image:
            assert image.size == (1536, 1024)
            for i, key in enumerate(ids):
                left, top = (i % 2)*768, (i // 2)*512
                art[key] = image.crop((left+3, top+3, left+765, top+509)).convert("RGB")
                if key == "27":
                    # Cover the oversized overview symbol before placing the lone nest.
                    grids["meer"] = rectangle(*anchors[key], 54, v=.42)
                if key in {"11", "27"}:
                    grids[key] = rectangle(*anchors[key], 21, v=.42)
                else:
                    grids[key] = rectangle(*anchors[key], 17)
    return grids


def catalog():
    places = [dict(p) for p in DATA["places"]]
    assert [p["id"] for p in places if len(p["id"]) == 2] == [f"{i:02}" for i in range(1, 58)]
    ids = {p["id"] for p in places}
    assert len(places) == len(ids) == 76
    for p in places:
        assert set(p.get("related", [])) <= ids and p["id"] not in p.get("related", [])
        key = p["id"]
        p["location"] = ("Realer Bezug" if key in REAL else "Lage nach Skizze" if key in SKETCH
                         else "Ortsanker" if key == "30" else "Lage angenähert")
        p["state"] = STATES.get(key, STATES.get(p.get("parent"), ""))
        if p.get("parent"):
            assert p["parent"] == key[:2]
        if "section" in p:
            assert p["id"] in DATA["plates"][p["section"]]
        if "anchor" in p:
            x, y = p.pop("anchor")
            p["points"] = [lonlat([x, y])]
            if p["id"] == "30":
                p["points"] = [[15.6139163, 56.1873253]]
            if p["zoom"] > 15:
                assert any(a <= x <= c and b <= y <= d for a, b, c, d in AREAS.values()), p
    lines = {k: [lonlat(pt) for pt in path] for k, path in DATA["lines"].items()}
    # A two-kilometre spacing is approximate. Never label the individual exits as known sites.
    line = np.array(DATA["lines"]["nord"])
    lengths = np.r_[0, np.cumsum(np.linalg.norm(np.diff(line, axis=0), axis=1))]
    lines["exits"] = [lonlat([np.interp(d, lengths, a) for a in line.T])
                      for d in np.arange(25.3, lengths[-1]-5, 25.3)]
    plates = dict(DATA["plates"])
    plates["inselgruppe"] = {p["id"]: [round(100*(p["anchor"][0]+92)/1120, 2),
                                       round(100*(p["anchor"][1]-70)/750, 2)]
                             for p in DATA["places"]
                             if p["id"] in {"01", "02", "11", "13", "17", "18", "19", "20", "21", "22a", "22b",
                                            "23a", "23b", "24", "25", "26a", "26b", "27", "28"}}
    plates["inselgruppe"]["23a"] = [53.8, 29]
    return {"places": places, "lines": lines, "plates": plates}


def shoreline(name, alpha, xyz):
    # The sea on the main illustration must never erase the smaller islands.
    if name not in ("haupt", "west", "berg"):
        return alpha
    z, x, y, *_ = xyz
    scale = 2 ** (z-15)
    shape = next(i["outline"] for i in DATA["islands"] if i["id"] == "01")
    pts = (ORIGIN + (np.array(shape) - CENTRE) * PITCH) * scale - np.array([x, y])*256
    mask = Image.new("L", alpha.size)
    ImageDraw.Draw(mask).polygon([tuple(pt) for pt in pts], fill=255)
    return ImageChops.multiply(alpha, mask.filter(ImageFilter.GaussianBlur(2)))


def terrain(art):
    z, x, y, r, b = BOUNDS["overview"]
    origin = np.array([x, y])*256
    size = ((r-x)*256, (b-y)*256)
    sea = art["meer"].resize(size, Image.Resampling.BICUBIC)
    country = json.loads((ROOT / "fog/sveedi.json").read_text(encoding="utf-8"))
    coast = Image.new("L", size)
    for name, polygon in country.items():
        if name.startswith("Sveedi "):
            pts = [tuple(project(*p, z)-origin) for p in polygon]
            ImageDraw.Draw(coast).polygon(pts, fill=255)
    sea.paste(art["wald"].resize(size), mask=coast.filter(ImageFilter.GaussianBlur(1.2)))
    assert all(country[name] == ring for name, ring in rings().items())
    layer(sea, z, origin, rings().values(), art["gruppe"], True)
    main = sheet(z, [150, 275, 530, 685])
    image = render(main, sea, art, BOUNDS, ORIGIN, {"haupt": REGIONAL["haupt"]}, {"haupt": 98}, shoreline)
    sea.paste(image, ((main[1]-x)*256, (main[2]-y)*256))
    return sea


def main(out):
    data = catalog()
    areas = {key: sheet(15, rect) for key, rect in AREAS.items()}
    bounds = {**BOUNDS, "areas": areas, "city": areas["inselnBurg"]}
    drawings = {**REGIONAL, **DETAILS}
    art = {k: Image.open(ART / f"{k}.webp").convert("RGB")
           for k in [*REGIONAL, "burg", "dorf", "gruppe", "wald", "meer"]}
    art["burgwald"] = art["wald"]
    art["dorfwald"] = Image.composite(art["wald"], art["meer"].resize(art["wald"].size),
                                      Image.linear_gradient("L").rotate(90).point(
                                          lambda v: min(255, max(0, (v-104)*20))).resize(art["wald"].size))
    drawings.update(close_ups(art))
    base = terrain(art)
    save(base, out / "overview.webp")
    coverage = {}
    sheets = [bounds["country"], sheet(14, [281, 389, 487, 662]), sheet(15, [335, 505, 465, 650])]
    for z in [15, 16, 17, 18]:
        for name, (left, top, right, bottom) in AREAS.items():
            if z == 15 and name in ("inselnDorf", "inselnBurg"):
                continue
            if z <= 15:
                sheets.append(sheet(z, [left, top, right, bottom]))
            else:
                # Fine local windows, with the coarser sheet continuously visible underneath.
                anchors = {"inselnBurg": [(412, 553)], "inselnDorf": [(362, 600)],
                           "inselnBerg": [(305, 418), (355, 389), (330, 433)],
                           "inselnSpeer": [(738, 602), (740, 707), (682, 634), (730, 572)],
                           "inselnKueste": [(448, 154)], "inselnFels": [(96, 728)]}
                for x, y in anchors[name]:
                    d = {16: 16, 17: 9, 18: 5}[z]
                    sheets.append(sheet(z, [x-d, y-d*.8, x+d, y+d*.8]))

    def draw(xyz):
        grids = REGIONAL if xyz[0] < 15 else drawings
        result = render(xyz, base, art, bounds, ORIGIN, grids, {**dict.fromkeys(grids, 72), 'burgwald': 148, 'dorfwald': 128}, shoreline)
        if xyz[0] >= 16:
            result = result.filter(ImageFilter.UnsharpMask(radius=2, percent=90, threshold=2))
        return result

    seen = set()
    for box in sheets:
        z, x, y, r, b = box
        coverage.setdefault(z, []).append(box[1:])
        if box == sheets[2]:
            draw(box).save(out / "panorama.webp", quality=86, method=5)
        for col in range(x//4, (r+3)//4):
            for row in range(y//4, (b+3)//4):
                if (z, col, row) in seen:
                    continue
                seen.add((z, col, row))
                tile = draw([z, col*4, row*4, col*4+4, row*4+4])
                save(tile, out / f"{z}/{col}/{row}.webp")
    manifest = {"coverage": coverage, "overview": base.size,
                "mask": hashlib.sha256((ROOT / "fog/sveedi.json").read_bytes()).hexdigest(),
                "coasts": hashlib.sha256((ROOT / "fog/coasts.json").read_bytes()).hexdigest()}
    for name, result in [("catalog", data), ("manifest", manifest), ("bounds", bounds)]:
        (out / f"{name}.json").write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n",
                                         encoding="utf-8", newline="\n")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=SOURCE)
    main(parser.parse_args().output)
