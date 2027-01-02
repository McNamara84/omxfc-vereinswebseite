"""Private WebP-Blöcke für den Kratersee, Regionen Rulands und Poolen.

Python mit Pillow, NumPy, SciPy, Shapely 2 und pyshp. Eingabe: Verzeichnis
mit Mapzen Terrarium als {z}-{x}-{y}.png und Natural Earth 10m Rivers (ZIP).
Z9 ist durchgängig. Feinere Flächen blenden um die Ortsblätter in die
jeweils übergeordnete Stufe über. Nebel und Namen werden nie eingebrannt.
"""

import argparse
import json
from collections import defaultdict
from concurrent.futures import ProcessPoolExecutor
from pathlib import Path

import numpy as np
import shapefile
import shapely
from PIL import Image, ImageDraw
from scipy import ndimage
from scipy.interpolate import CubicSpline
from shapely.geometry import Polygon, box, shape

from atlas_grid import ROOT
from terrain_edges import smoothstep

OUT = ROOT / "kratersee"
SOURCE = Path(__file__).with_name("kratersee.json")
SIZE = 1024
PAD = 24
FULL = SIZE + PAD * 2
PALETTE = np.array([
    [101, 128, 86], [89, 125, 83], [99, 128, 80], [138, 143, 90], [169, 147, 101],
    [151, 119, 82], [135, 108, 81], [180, 164, 136], [243, 239, 220], [248, 250, 242],
], dtype="f")


def pixels(lon, lat, z):
    world = 256 << z
    return (lon + 180) * world / 360, (1 - np.arcsinh(np.tan(np.radians(lat))) / np.pi) * world / 2


def coordinates(x, y, z):
    world = 256 << z
    return x * 360 / world - 180, np.degrees(np.arctan(np.sinh((1 - 2 * y / world) * np.pi)))


def polygons(path):
    return [shapely.make_valid(Polygon(ring)) for ring in json.loads(path.read_text()).values()]


def raster(geometry, x, y, z, size=(FULL, FULL)):
    image = Image.new("L", size)
    draw = ImageDraw.Draw(image)
    for part in shapely.get_parts(geometry):
        if part.geom_type != "Polygon" or part.is_empty:
            continue
        for i, ring in enumerate([part.exterior, *part.interiors]):
            u, v = pixels(*np.asarray(ring.coords).T, z)
            draw.polygon(list(zip(u - x, v - y)), fill=0 if i else 255)
    return np.asarray(image).astype("f") / 255


def prepare(dem, rivers, region="kratersee"):
    global DEM, AREA, LAKE, DISTANCE, LINES, SITES, OUT, VIEWS, BLEND_INTO
    DEM = dem
    OUT = ROOT / region
    # Am Ural treffen unterschiedlich schattierte Ortsblätter aufeinander.
    BLEND_INTO = shapely.union_all(polygons(ROOT / "fog/perm.json")) if region == "swerdlowsk" else None
    VIEWS = []
    model = json.loads(SOURCE.read_text())
    LAKE, = polygons(ROOT / "kratersee.json")
    if region != "kratersee":
        model = {"land": [region], "lakeSites": [], "rivers": []}
        AREA = shapely.union_all(polygons(ROOT / "fog" / f"{region}.json"))
        for view in json.loads((ROOT / f"{region}.json").read_text())["views"].values():
            if "mapImage" in view and view.get("zoom", 0) >= 9:
                source = ROOT / "tschukotka" if view["mapImage"].startswith("karte-") else OUT
                VIEWS.append((view["zoom"], *view["origin"], source / (view["mapImage"] + ".webp")))
    else:
        land = [p for key in model["land"] for p in polygons(ROOT / "fog" / (key + ".json"))]
        # Im Delta und vor Rula reicht die Detailkarte über die Landmaske hinaus.
        water = [shapely.Point(*center).buffer(.32) for center in model["offshore"]]
        AREA = shapely.union_all([LAKE, *land, *water])
    shapely.prepare(AREA)
    # Eine einzige Distanzkarte für die Tiefenfarben und das Ringgebirge,
    # auch dort, wo innerhalb eines ganzen Blocks kein Ufer zu sehen ist.
    mask = raster(LAKE, 12032, 3328, 6, (3072, 3584)) > 0
    DISTANCE = Image.fromarray((ndimage.distance_transform_edt(~mask)
                                - ndimage.distance_transform_edt(mask)).astype("f"))
    LINES = [(shape({"type": "LineString", "coordinates": line}), width)
             for width, line in model["rivers"]]
    for record in shapefile.Reader(str(rivers)).iterShapeRecords(bbox=AREA.bounds):
        for line in shapely.get_parts(shape(record.shape.__geo_interface__)):
            if line.length > .05 and not ("Lena" in (record.record["name"] or "") and line.bounds[1] < 70):
                LINES.append((line, .19 if record.record["name"] else .09))
    SITES = [p for p in json.loads((ROOT / "places.json").read_text())
             if p["region"] in model["land"] or p["name"] in model["lakeSites"]]


def clamp(v):
    return np.clip(v, 0, 1)


def mix(a, b, weight):
    return a + (b - a) * clamp(weight)[:, :, None]


def sample(image, bounds):
    return np.asarray(image.transform((FULL, FULL), Image.Transform.EXTENT, bounds,
                                      Image.Resampling.BICUBIC), dtype="f")


def noise(x, y, scale):
    # An das Weltraster gebunden, damit sich die Textur über Blockgrenzen fortsetzt.
    a = np.arange(y // scale - 2, (y + FULL) // scale + 4, dtype=np.int64)[:, None]
    b = np.arange(x // scale - 2, (x + FULL) // scale + 4, dtype=np.int64)[None, :]
    h = (a * 9371991 + b * 6921563 + scale * 74387) & 0xffffffff
    h = ((h ^ (h >> 15)) * 2246822519) & 0xffffffff
    h = (((h ^ (h >> 16)) & 65535).astype("f") - 32768) / 18000
    left, top = x % scale / scale + 2.5, y % scale / scale + 2.5
    return sample(Image.fromarray(h), (left, top, left + FULL / scale, top + FULL / scale))


def terrain(z, x, y):
    # Eine Terrarium-Kachel entspricht einem 4×4-Block. Überlappende
    # Randpixel halten die Schummerung an den Übergängen stetig.
    pad = PAD // 4
    path = DEM / f"{z-2}-{x}-{y}.png"
    with Image.open(path) as image:
        r, g, b = np.asarray(image).astype("f").transpose(2, 0, 1)[:3]
    height = np.pad(r * 256 + g + b / 256 - 32768, pad, mode="edge")
    for dx, dy in [(1, 0), (-1, 0), (0, 1), (0, -1)]:
        path = DEM / f"{z-2}-{x+dx}-{y+dy}.png"
        if path.exists():
            with Image.open(path) as image:
                r, g, b = np.asarray(image).astype("f").transpose(2, 0, 1)[:3]
            other = r * 256 + g + b / 256 - 32768
            if dx > 0:
                height[pad:-pad, -pad:] = other[:, :pad]
            elif dx < 0:
                height[pad:-pad, :pad] = other[:, -pad:]
            elif dy > 0:
                height[-pad:, pad:-pad] = other[:pad]
            else:
                height[:pad, pad:-pad] = other[-pad:]
    return sample(Image.fromarray(height), (0, 0, len(height), len(height)))


def paint(job):
    z, col, row, centers = job
    x, y = col * SIZE - PAD, row * SIZE - PAD
    west, north = coordinates(x, y, z)
    east, south = coordinates(x + FULL, y + FULL, z)
    bounds = box(west, south, east, north)
    halo = 96
    near = box(*coordinates(x - halo, y + FULL + halo, z),
               *coordinates(x + FULL + halo, y - halo, z))
    if not centers and not AREA.intersects(near if BLEND_INTO is not None else bounds):
        return
    lat = np.linspace(north, south, FULL, dtype="f")[:, None]
    lon = np.linspace(west, east, FULL, dtype="f")[None, :]
    rate = 40075.017 * np.cos(np.radians(lat)) / (256 << z)
    factor = 1 << (z - 6)
    u, v = x / factor - 12032, y / factor - 3328
    distance = sample(DISTANCE, (u, v, u + FULL / factor, v + FULL / factor)) * rate * factor
    distance = np.where(distance == 0, 600, distance)
    # Am Ufer fein messen. Der zusätzliche Rand hält die Messung über die
    # Blockgrenze hinweg gleich. Außerhalb weich ins globale Relief blenden.
    mask = raster(LAKE.intersection(near), x - halo, y - halo, z, (FULL + 2 * halo,) * 2)
    lake = mask[halo:-halo, halo:-halo]
    if mask.any() and not mask.all():
        local = ndimage.distance_transform_edt(mask == 0) - ndimage.distance_transform_edt(mask)
        local = local[halo:-halo, halo:-halo].astype("f")
        distance += (local * rate - distance) * clamp((halo - abs(local)) / 54)
    height = terrain(z, col, row)
    n1, n2, n3, n4 = (noise(x, y, d) for d in (91, 24, 7, 2))
    texture = n1 * .46 + n2 * .33 + n3 * .15 + n4 * .06
    ring = np.exp(-((distance - 66) / 47) ** 2) * clamp((lat - 39) / 3) * clamp((lon - 85) / 4)
    ring *= 1 - .86 * clamp((lon - 126) / 4) * clamp((58 - lat) / 3)
    ramp = clamp((distance - .5) / 18)
    hills = np.maximum(height - 8, 20) * (ramp * .89 + .11)
    hills += ring * (1600 + texture * 370) * ramp + texture * np.minimum(rate * 780, 110)
    # Die Schlucht mit dem Tempel der Winterseelen am Nordufer.
    if bounds.intersects(box(129.46, 62.14, 129.7, 62.25)):
        radius = np.hypot((lon - 129.58) * 52, (lat - 62.193) * 111)
        hills += 420 * np.exp(-((radius - 1.42 + .14 * n2) / .54) ** 2) - np.exp(-(radius / 1.02) ** 2) * 280
    dy, dx = np.gradient(hills)
    shade = (dx * .67 + dy * .74) / np.sqrt(dx ** 2 + dy ** 2 + (rate * 395 + 1.23) ** 2)
    index = np.clip(hills * .002 + 1, 0, 8.9)
    lo = index.astype("uint8")
    land = mix(PALETTE[lo], PALETTE[lo + 1], index - lo)
    dry = clamp((52 - lat) / 3) * clamp((lat - 35) / 4) * clamp((113 - lon) / 5)
    forest = clamp((texture + .46) * 1.4) * clamp((2200 - hills) / 1650) * clamp((71 - lat) / 5)
    land = mix(land, np.array([54, 96, 63], dtype="f"), forest * .88)
    land = mix(land, np.array([199, 164, 107], dtype="f"), dry * (.75 + texture * .14))
    land = mix(land, np.array([241, 245, 240], dtype="f"), clamp((lat - 69) / 7 + texture * .16))
    beach = np.where((lon < 113) & (lat > 44), .49, .065).astype("f")
    land = mix(land, np.array([225, 199, 147], dtype="f"), (beach - distance) / np.maximum(rate, .056))
    land *= np.clip(1 + .52 * shade + .045 * n2 + .06 * n3 + .064 * n4, .36, 1.75)[:, :, None]
    water = mix(np.array([37, 133, 156], dtype="f"), np.array([17, 68, 106], dtype="f"),
                np.sqrt(clamp(-distance / 185)))
    water = mix(water, np.array([96, 187, 190], dtype="f"), .81 * clamp(1 + distance / 4) ** 2)
    water *= (1 + texture * .11 + .019 * n3 + .01 * n4)[:, :, None]
    sea = (height < 8) & (distance > 50) & ((lat > 68) | ((lon > 115) & (lat < 60)))
    water = mix(water, np.array([42, 118, 146], dtype="f"), sea.astype("f"))
    # Die alten Höhen der Pazifikküste gelten nicht für die beiden Lavaverbindungen.
    for lon1, lat1, lon2, lat2 in [(135.46, 55.02, 135.63, 54.57), (123.25, 39.68, 124.42, 39.756)]:
        if not bounds.intersects(box(lon1, min(lat1, lat2) - .01, lon2, max(lat1, lat2) + .01)):
            continue
        t = clamp(((lon - lon1) * (lon2 - lon1) + (lat - lat1) * (lat2 - lat1))
                  / ((lon2 - lon1) ** 2 + (lat2 - lat1) ** 2))
        d = np.hypot((lon - lon1 - t * (lon2 - lon1)) * 70, (lat - lat1 - t * (lat2 - lat1)) * 111)
        lava = d < .14 + n2 * .026
        lake[lava] = 0
        sea[lava] = False
        land[lava] = np.array([105, 94, 83]) * (1 + texture[lava, None] * .32)
    if bounds.intersects(box(131.42, 43.54, 131.53, 43.60)):
        for cx, cy, radius in [(131.45, 43.56, .75), (131.472, 43.568, .57), (131.50, 43.559, .45)]:
            d = np.hypot((lon - cx) * 81, (lat - cy) * 111) + .038 * n3
            sea[d < radius + .12] = True
            sea[abs(d - radius) < .062] = False
    image = mix(land, water, ndimage.gaussian_filter(np.maximum(lake, sea), .75))
    river = Image.new("L", (FULL, FULL))
    draw = ImageDraw.Draw(river)
    for line, width in LINES:
        if line.intersects(bounds):
            a, b = pixels(*np.array(line.coords).T, z)
            if width in (.82, .068, .13):
                length = np.r_[0, np.cumsum(np.hypot(np.diff(a), np.diff(b)))]
                t = np.linspace(0, length[-1], int(length[-1] / 2) + 2)
                a, b = CubicSpline(length, a)(t), CubicSpline(length, b)(t)
            draw.line(list(zip(a - x, b - y)), fill=215, width=max(1, round(width / rate.mean())), joint="curve")
    rivers = ndimage.gaussian_filter(np.asarray(river).astype("f") / 255, .62)
    image = mix(image, np.array([46, 131, 157], dtype="f"), rivers * (1 - lake))
    # Dieselben unbeschrifteten Ufer und Flussschleifen wie im Ortsatlas.
    # Der weiche Rand liegt in Weltkoordinaten, auch über Blockgrenzen hinweg.
    for level, left, top, path in VIEWS:
        if level != z:
            continue
        x1, y1 = max(left, x), max(top, y)
        x2, y2 = min(left + 1152, x + FULL), min(top + 812, y + FULL)
        if x1 >= x2 or y1 >= y2:
            continue
        with Image.open(path) as source:
            patch = source.crop((x1 - left, y1 - top, x2 - left, y2 - top))
        u, v = np.arange(x1, x2) - left, np.arange(y1, y2)[:, None] - top
        fade = np.minimum(np.minimum(u, 1151 - u), np.minimum(v, 811 - v)) / 96
        target = image[y1 - y:y2 - y, x1 - x:x2 - x]
        target[:] = mix(target, np.asarray(patch.convert("RGB"), dtype="f"), fade)
    alpha = raster(AREA.intersection(bounds), x, y, z)
    if BLEND_INTO is not None and BLEND_INTO.intersects(bounds):
        # Nur das Relief über die gemeinsame Grenze auslaufen lassen. Der
        # Server schneidet die Freigabe danach an der Originalgrenze zu.
        region = raster(AREA.intersection(near), x - halo, y - halo, z, (FULL + 2 * halo,) * 2)
        if region.any():
            distance = ndimage.distance_transform_edt(region == 0)[halo:-halo, halo:-halo]
            neighbour = raster(BLEND_INTO.intersection(bounds), x, y, z)
            alpha = np.maximum(alpha, neighbour * smoothstep(1 - distance / halo))
    if centers:
        fade = np.zeros_like(alpha)
        xx = x + np.arange(FULL)
        yy = y + np.arange(FULL)[:, None]
        for cx, cy in centers:
            weight = np.minimum((680 - abs(xx - cx)) / 115, (540 - abs(yy - cy)) / 131)
            fade = np.maximum(fade, clamp(weight))
        alpha = alpha * fade
    save(Image.fromarray(np.dstack((image, alpha * 255)).clip(0, 255).astype("uint8"))
         .crop((PAD, PAD, PAD + SIZE, PAD + SIZE)), z, col, row)


def save(image, z, x, y):
    if image.getbbox() is None:
        return
    path = OUT / str(z) / str(x) / f"{y}.webp"
    path.parent.mkdir(parents=True, exist_ok=True)
    image.save(path, quality=76, method=2)


def reduce_block(job):
    z, x, y = job
    block = Image.new("RGBA", (SIZE * 2, SIZE * 2))
    for i in range(2):
        for j in range(2):
            path = OUT / str(z + 1) / str(x * 2 + i) / f"{y * 2 + j}.webp"
            if path.exists():
                block.paste(Image.open(path), (i * SIZE, j * SIZE))
    save(block.resize((SIZE, SIZE), Image.Resampling.LANCZOS), z, x, y)


def blocks(z):
    return [(int(p.parent.name), int(p.stem)) for p in (OUT / str(z)).glob("*/*.webp")]


def coverage():
    levels = {}
    for z in range(7, 13):
        rows = defaultdict(list)
        for x, y in sorted(blocks(z)):
            with Image.open(OUT / str(z) / str(x) / f"{y}.webp") as block:
                alpha = block.convert("RGBA").getchannel("A")
            for j in range(4):
                for i in range(4):
                    if alpha.crop((256 * i, 256 * j, 256 * i + 256, 256 * j + 256)).getbbox():
                        intervals = rows[4 * y + j]
                        col = 4 * x + i
                        if intervals and intervals[-1] == col - 1:
                            intervals[-1] = col
                        else:
                            intervals.extend([col, col])
        levels[z] = "{\n" + ",\n".join(f'        "{y}": {rows[y]}' for y in sorted(rows)) + "\n    }"
    (OUT / "coverage.json").write_text("{\n" + ",\n".join(
        f'    "{z}": {data}' for z, data in levels.items()) + "\n}\n")


def jobs():
    # Auch westlich von Ruland alle Z9-Blöcke einschließlich Überlappungsrand erfassen.
    west, south, east, north = AREA.bounds
    left, top = pixels(west, north, 9)
    right, bottom = pixels(east, south, 9)
    for x in range(int((left - PAD) // SIZE), int((right + PAD) // SIZE) + 1):
        for y in range(int((top - PAD) // SIZE), int((bottom + PAD) // SIZE) + 1):
            yield 9, x, y, []
    for z in range(10, 13):
        sites = defaultdict(list)
        for place in SITES:
            x, y = pixels(place["lon"], place["lat"], z)
            for i in range(int((x - 680) // SIZE), int((x + 680) // SIZE) + 1):
                for j in range(int((y - 540) // SIZE), int((y + 540) // SIZE) + 1):
                    sites[i, j].append((x, y))
        for (i, j), centers in sites.items():
            yield z, i, j, centers


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dem", type=Path)
    parser.add_argument("rivers", type=Path)
    parser.add_argument("--region", choices=("kratersee", "magadan", "tjumen", "komi", "perm", "poolen", "swerdlowsk"), default="kratersee")
    parser.add_argument("--workers", type=int, default=5)
    args = parser.parse_args()
    inputs = (args.dem, args.rivers, args.region)
    prepare(*inputs)
    with ProcessPoolExecutor(args.workers, initializer=prepare, initargs=inputs) as pool:
        list(pool.map(paint, jobs()))
        for level in (8, 7):
            parents = {(level, x // 2, y // 2) for x, y in blocks(level + 1)}
            list(pool.map(reduce_block, parents))
    coverage()
