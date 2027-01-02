"""Build the private land cutouts for the 2556 sea polygons.

Usage: python tools/maps/build_maddraxiversum_fog.py <directory of the 2556 map sources>
Dependencies: numpy, rasterio, shapely 2, scipy, pyproj. No network or original rasters at runtime.
"""
import json
import hashlib
import sys
import zlib
from pathlib import Path

import numpy as np
import rasterio
from pyproj import Transformer
from rasterio.enums import Resampling
from rasterio.features import shapes, rasterize
from rasterio.transform import from_origin
from scipy import ndimage
from shapely import get_parts, prepare, union_all
from shapely.affinity import scale
from shapely.geometry import LineString, Point, Polygon, box, shape
from shapely.ops import split, transform

from inseln_grid import rings as island_rings


ROOT = Path(__file__).resolve().parents[2] / "resources/maps/maddraxiversum"
SOURCES = Path(sys.argv[1])
RES = 240  # ETOPO, 15 arc seconds


def load(path):
    return json.loads(path.read_text(encoding="utf-8"))


def rings(geometry):
    if geometry.is_empty:
        return
    if isinstance(geometry, Polygon):
        yield [[round(x, 6), round(y, 6)] for x, y in list(geometry.exterior.coords)[:-1]]
    elif hasattr(geometry, "geoms"):
        for part in geometry.geoms:
            yield from rings(part)


def write(name, entries):
    with (ROOT / "fog" / name).open("w", encoding="utf-8", newline="\n") as out:
        out.write("{\n")
        out.write(",\n".join(f'"{key}":' + json.dumps(points, separators=(",", ":"))
                             for key, points in entries.items()))
        out.write("\n}\n")


def grid(data, origin_x, origin_y, x, y, width):
    u, v = (x - origin_x) * RES, (origin_y - y) * RES
    return data[v:v + width, u:u + width]


def write_coasts(land):
    chunks = {}
    for key, ring in land.items():
        group = ",".join(key.split(",")[:2]) if "," in key else "details"
        xs, ys = zip(*ring)
        chunks.setdefault(group, []).append([min(xs), min(ys), max(xs), max(ys), ring])
    index = []
    with (ROOT / "fog/coasts.bin").open("wb") as stream:
        for records in chunks.values():
            west, south, east, north, _ = zip(*records)
            data = zlib.compress(json.dumps(records, separators=(",", ":")).encode(), level=9)
            index.append([min(west), min(south), max(east), max(north),
                          stream.tell(), len(data), hashlib.sha256(data).hexdigest()])
            stream.write(data)
    with (ROOT / "fog/coasts.json").open("w", encoding="utf-8", newline="\n") as out:
        out.write("[\n" + ",\n".join(map(json.dumps, index)) + "\n]\n")


def write_thul_izela():
    # Use the same coastal strip as the detail blocks, in Iceland's metric grid.
    island = next(shape(f["geometry"]) for f in load(SOURCES / "suizza-admin.geojson")["features"]
                  if f["properties"]["ADM0_A3"] == "ISL")
    project = Transformer.from_crs(4326, 3057, always_xy=True).transform
    unproject = Transformer.from_crs(3057, 4326, always_xy=True).transform
    coast = transform(project, island).buffer(4700, quad_segs=5).simplify(160)
    write("thul-izela.json", {f"Thul’Izela {i}": ring
                              for i, ring in enumerate(rings(transform(unproject, coast)))})


def write_new_york(liberty):
    state = next(shape(f["geometry"]) for f in load(SOURCES / "new-york-tiger.geojson")["features"]
                 if f["properties"]["NAME"] == "New York")
    # Include the entire Horseshoe crest, keeping the towers on the Kanda bank covered.
    crest = scale(Point(-79.0738, 43.0774).buffer(1), .336 / 81.23, .238 / 111.2)
    # Liberty Island is a tiny enclave in the bay. Clear the same footprint the
    # sea mask reserves for the statue, or it is left surrounded by a black ring.
    border = union_all([state, crest, liberty]).simplify(.0001)
    write("new-york.json", {f"New York {i}": ring for i, ring in enumerate(rings(border))})
    return border


def write_new_jersey(new_york):
    state = next(shape(f["geometry"]) for f in load(SOURCES / "new-jersey-tiger.geojson")["features"]
                 if f["properties"]["NAME"] == "New Jersey")
    border = state.simplify(.0001).difference(new_york)
    # The fog format only stores exterior rings. Cut across Liberty and Ellis
    # Islands so neither New York enclave is filled in by the surrounding state.
    cut = LineString([(-73.97, 40.68), (-74.0445, 40.68925), (-74.0395, 40.6994), (-73.97, 40.71)])
    parts = split(border, cut)
    if any(part.interiors for part in parts.geoms):
        raise ValueError("Unresolved enclave in the New Jersey border")
    write("new-jersey.json", {f"New Jersey {i}": ring for i, ring in enumerate(rings(parts))})
    return border


def write_sylvaania(new_york, new_jersey):
    state = next(shape(f["geometry"]) for f in load(SOURCES / "pennsylvania-tiger.geojson")["features"]
                 if f["properties"]["NAME"] == "Pennsylvania")
    # Share the existing banks on the Delaware and the boundary in Lake Erie.
    border = state.simplify(.0001).difference(new_york.union(new_jersey))
    write("sylvaania.json", {f"Sylvaania {i}": ring for i, ring in enumerate(rings(border))})


def tromsoy_shores(bounds):
    # Resolve the narrow straits at the same resolution as the island detail.
    west, south, east, north = bounds.bounds
    parts = []
    for lon, left, right in [(18, west, 19), (19, 19, east)]:
        with rasterio.open(SOURCES / f"N69_00_E0{lon}_00.tif") as dem:
            window = dem.window(left, south, right, north)
            size = (round((north - south) * 3600), round((right - left) * 1800))
            parts.append(dem.read(1, window=window, out_shape=size))
    dry = ndimage.binary_fill_holes(np.hstack(parts) > 8)
    # Group fragments of Tromsoy's shore within three DEM cells of the island.
    # Preserve the original pixels everywhere else, including both straits.
    labels, _ = ndimage.label(ndimage.binary_dilation(dry, iterations=3))
    island = labels[round((north - 69.665) * 3600), round((18.935 - west) * 1800)]
    if not island:
        raise ValueError("Tromsoy missing from the elevation model")
    dry[labels == island] = False
    transform = from_origin(west, north, 1/1800, 1/3600)
    for geom, _ in shapes(dry.astype("uint8"), mask=dry, transform=transform):
        yield from rings(shape(geom).simplify(.00025))


def nordmeer_shores(land, previous):
    # Only add the new water. The existing channels, custom islands and Thul’Izela
    # keep their own coastlines in the overlapping parts of the Atlantic.
    sea = union_all([Polygon(p) for p in load(ROOT / "nordmeer.json").values()])
    archipelago = Polygon([(9.4, 79.7), (10.1, 78.18), (13.8, 76.1), (16.65, 76.2),
                           (20.95, 76.7), (25, 77.3), (31.7, 78.87), (31.9, 79.18),
                           (27.68, 79.57), (27.63, 80.33), (23, 80.53), (13.5, 80.07)])
    byorn = box(18.69, 74.315, 19.37, 74.54)
    tromsoy = box(18.8, 69.6, 19.1, 69.75)
    for i, ring in enumerate(tromsoy_shores(tromsoy)):
        land[f"tromsoy,shore,{i}"] = ring
    # The harbour points of Aalsuund and Berbow fall just offshore in ETOPO.
    # Reserve the short shoreline at each landing for its mainland release.
    for harbour, lon, lat in [("Aalsuund", 6.166667, 62.466667), ("Berbow", -168.090287, 65.636793)]:
        land[f"{harbour},shore,0"] = next(rings(scale(Point(lon, lat).buffer(1, quad_segs=5), .009, .004)))
    mask = sea.buffer(.015).difference(union_all([previous, archipelago, byorn]))
    # Keep the Bering Sea on the original global grid even when the Pacific
    # source set includes higher resolution files for its southern edge.
    global_only = {"etopo-N60E150.tif", "etopo-N60E165.tif", "etopo-N60W165.tif"}
    sample_shores(land, mask, range(55, 86, 5), [tromsoy], "north", global_only)


def pazifa_shores(land, previous):
    sea = union_all([Polygon(p) for p in load(ROOT / "pazifa.json").values()])
    northern = union_all([Polygon(p) for p in load(ROOT / "nordmeer.json").values()])
    # Include the offshore archipelagos, not the mainland or the large island states.
    islands = union_all([
        box(-180, -31, -123, 29), box(-123, -31, -98, 10),
        box(159, -31, 180, 46), box(-180, 29, -171, 46),
        box(-94, -3, -88.5, 2), box(129.8, 2, 139, 8), box(138, 2, 159, 29),
        box(153, -22, 159, 2), box(145, -4, 153, 2), box(-145, 48, -130.25, 53.5),
    ])
    mask = sea.buffer(.015).difference(union_all([previous, northern, islands]))
    # The detailed +8 m shorelines include the submerged bay, Sisco South and
    # Shipwreck Bay. Replace the coarse cells, including the narrow inlets.
    windows = detail_shores(land, "pazifa")
    # Keep the inland lake and Tschiang's landing with their respective countries.
    land["calfoonien,lake"] = next(rings(box(-122.45, 37.3, -122, 37.51735)))
    land["tschiang,shore"] = next(rings(Point(125.2721455, 9.7970725).buffer(.008, quad_segs=5)))
    # Keep the existing Pacific shore when adding the adjoining Midaa DEM.
    sample_shores(land, mask, range(-55, 66, 5), windows, "pacific", {"etopo-N15E105.tif"})


def detail_shores(land, name):
    windows = []
    for i, patch in enumerate(load(Path(__file__).with_name(f"{name}-kuesten.json"))):
        windows.append(box(*patch["bbox"]))
        for j, ring in enumerate(patch["land"]):
            land[f"{name},{i},{j}"] = ring
    return windows


def midaa_shores(land, previous):
    seas = load(ROOT / "midaa.json")
    ocean = Polygon(seas["Midaa-See"])
    windows = detail_shores(land, "midaa")
    # Identify the mainlands and large islands (Madga, Srila, Sumra, Java, etc.).
    # The buffer selects the shore to sample. The actual waterline is still +8 m.
    mainlands = [part for feature in load(SOURCES / "suizza-admin.geojson")["features"]
                 for part in get_parts(shape(feature["geometry"]))
                 if part.area > 3 and ocean.intersects(part)]
    coast = union_all(mainlands).simplify(.002).buffer(.025, quad_segs=3)
    pacific = union_all([Polygon(p) for p in load(ROOT / "pazifa.json").values()])
    mask = ocean.intersection(coast).difference(previous.union(pacific))
    sample_shores(land, mask, range(-40, 36, 5), windows, "midaa")

    # The 2556 coastline is the alpha channel of the approved Z3 Antakis relief.
    # ETOPO supplies the slope at the edge, as in the terrain tiles. Keep the
    # Schelfland islands and the harbour in the finer windows above.
    with rasterio.open(SOURCES / "Antakis07-Tundra.png") as relief:
        tundra = relief.read(4).astype("float32") / 255
    sample_shores(land, Polygon(seas["Südpolarmeer"]), range(-85, -59, 5),
                  windows, "antakis", tundra=tundra)


def antakis_land(tundra, x, y, height):
    size = height.shape[0]
    lon = x + (np.arange(size) + .5) / RES
    lat = y - (np.arange(size) + .5) / RES
    col = 2048 * (.5 + lon / 360) - .5
    row = 2048 * (.5 - np.arcsinh(np.tan(np.radians(lat))) / (2 * np.pi)) - 1440.5
    base = ndimage.map_coordinates(tundra, np.broadcast_arrays(row[:, None], col[None, :]),
                                   order=1, mode="nearest")
    return (base - .5) * 235 + np.clip(height * .1, -25, 19) + np.maximum(0, height) * .85 > 0


def replace_shores(land, patches, region, boundary=None):
    # A rectangle may cut a hole in a continent. The binary format only stores
    # exterior rings, so split any remaining holes before serialising the land.
    windows = [box(*patch["bbox"]) for patch in patches]
    replace = union_all(windows)
    if boundary is not None:
        replace = replace.intersection(boundary)
    prepare(replace)

    def pieces(geom):
        for part in get_parts(geom):
            if not isinstance(part, Polygon) or part.is_empty:
                continue
            if not part.interiors:
                yield from rings(part)
                continue
            lon = part.interiors[0].centroid.x
            yield from pieces(part.intersection(box(-180, -90, lon, 90)))
            yield from pieces(part.intersection(box(lon, -90, 180, 90)))

    for key in list(land):
        polygon = Polygon(land[key])
        if not replace.intersects(polygon):
            continue
        del land[key]
        for index, ring in enumerate(pieces(polygon.buffer(0).difference(replace))):
            land[f"{key},cut,{index}"] = ring
    for index, patch in enumerate(patches):
        for j, ring in enumerate(patch["land"]):
            land[f"{region},{index},{j}"] = ring
    return windows, replace


def marginal_shores(land, previous, sites):
    # Replace the earlier estimates at narrow straits and small archipelagos.
    patches = load(Path(__file__).with_name("randmeere-kuesten.json"))
    windows, replace = replace_shores(land, patches, "randmeere")
    sea = union_all([Polygon(p) for p in load(ROOT / "randmeere.json").values()])
    existing = union_all([previous, *(Polygon(p) for name in ("nordmeer", "pazifa", "midaa")
                                     for p in load(ROOT / f"{name}.json").values())])
    # Small islands travel with the sea. Use the same approximate area limit
    # (5,250 km²) as the atlas, retaining e.g. Kreeta, Zypern and Eirii.
    # Dissolve administrative borders first. The separate parts of Cyprus
    # fall below the limit, but the island as a whole is a land region.
    physical = union_all([shape(feature["geometry"]).buffer(0)
                          for feature in load(SOURCES / "suizza-admin.geojson")["features"]])
    mainlands = [part for part in get_parts(physical)
                 if part.area * np.cos(np.radians(part.centroid.y)) * 12364 > 5250]
    coast = union_all(mainlands).simplify(.0015).buffer(.015, quad_segs=2)
    mask = sea.intersection(coast).difference(existing)
    sample_shores(land, mask, range(-55, 91, 5), windows, "randmeere")
    # Keep the land access rules even for harbours below the model waterline.
    for name, pin in sites.items():
        if sea.intersects(pin) and (replace.intersects(pin) or not existing.covers(pin)):
            land[f"harbour,{name}"] = next(rings(pin))


def sample_shores(land, mask, rows, windows, region, global_only=(), tundra=None):
    prepare(mask)
    size = 5 * RES
    for y in rows:
        for x in range(-180, 180, 5):
            tile = box(x, y-5, x+5, y)
            if not mask.intersects(tile):
                continue
            west, north = x // 15 * 15, ((y-1) // 15 + 1) * 15
            name = f"etopo-{'N' if north >= 0 else 'S'}{abs(north):02}{'E' if west >= 0 else 'W'}{abs(west):03}.tif"
            source = SOURCES / name
            if region == "randmeere" and (SOURCES / "randmeere" / name).is_file():
                source = SOURCES / "randmeere" / name
            # The global DEM includes the ice sheet. Substituting it for the
            # Antarctic bed creates straight coastlines at 75° S and 120° W.
            if tundra is not None and north == -75:
                if (SOURCES / "antakis" / name).is_file():
                    source = SOURCES / "antakis" / name
                if not source.is_file():
                    raise FileNotFoundError(f"Missing ETOPO 2022 bed elevation: {name}")
            elif name in global_only or not source.is_file():
                source = SOURCES / "etopo-global.tif"
            with rasterio.open(source) as dem:
                height = dem.read(1, window=dem.window(*tile.bounds), out_shape=(size, size),
                                  resampling=Resampling.bilinear)
            if tundra is None and height.max() <= 8:
                continue
            transform = from_origin(x, y, 1/RES, 1/RES)
            dry = (ndimage.binary_fill_holes(height > 8) if tundra is None
                   else antakis_land(tundra, x, y, height))
            dry &= rasterize([mask.intersection(tile)], out_shape=dry.shape, transform=transform,
                             all_touched=True).astype(bool)
            for window in windows:
                if tile.intersects(window):
                    dry &= ~rasterize([window], out_shape=dry.shape, transform=transform).astype(bool)
            for i, (geom, _) in enumerate(shapes(dry.astype("uint8"), mask=dry, transform=transform)):
                for j, ring in enumerate(rings(shape(geom).simplify(.002))):
                    # Preserve the existing index offsets at the Atlantic/Pacific seam.
                    column = x if region == "north" else f"{region}:{x}"
                    land[f"{column},{y},{i},{j},{region}"] = ring


def main():
    (ROOT / "fog").mkdir(exist_ok=True)
    sea = union_all([Polygon(points) for name in ("atlantik", "aermelkanal", "nordsee", "ostsee")
                     for points in load(ROOT / f"{name}.json").values()]).buffer(.015)
    prepare(sea)
    # The adjusted Atlantic DEM already excludes depressions disconnected from the sea.
    atlantic = np.memmap(SOURCES / "atlantik-raster/adjusted.bin", "<i2", "r", shape=(32400, 32400))
    north = np.memmap(SOURCES / "nordsee-wet.raw", "u1", "r", shape=(4080, 5280))
    baltic = np.memmap(SOURCES / "ostsee-wet.raw", "u1", "r", shape=(4560, 7200))
    outlines = island_rings()
    islands = [Polygon(points) for points in outlines.values()]
    sweden = next(shape(f["geometry"]) for f in load(SOURCES / "suizza-admin.geojson")["features"]
                  if f["properties"]["ADM0_A3"] == "SWE")
    # All thirteen islands plus Lou’fer-Rin’go belong to the same entitlement.
    original = union_all([Polygon(p) for p in load(ROOT / "ostsee.json").values()])
    sveedi = sweden.buffer(.016, quad_segs=2).simplify(.004).intersection(original)
    entries = {f"Sveedi {i}": ring for i, ring in enumerate(rings(sveedi))}
    entries.update(outlines)
    write("sveedi.json", entries)
    write_thul_izela()

    # Keep narrow, locally restored stretches of coast covered even where the
    # position of a town differs slightly from the original elevation sample.
    sites = {p["name"]: Point(p["lon"], p["lat"]).buffer(.006, quad_segs=3)
             for p in load(ROOT / "places.json")
             if p["region"] not in ("sea", "district-of-columbia", "maryland", "floydaa", "virginia", "tennessee", "north-carolina", "south-carolina", "georgia", "texx", "arkansas", "new-mexico", "oklahoma", "arizona", "nevada", "calfoonien", "oregon", "washington", "britisch-kolumbien", "yukon", "alaska", "tschukotka", "nordwest-territorien", "poolen", "swerdlowsk")
             and p["type"] not in ("hydrit", "abandoned", "station", "water")}
    new_york = write_new_york(sites["La’berty"])
    new_jersey = write_new_jersey(new_york)
    write_sylvaania(new_york, new_jersey)
    # Follow the same Z12 shoreline on both sides of Arthur Kill, right up
    # to the existing Upper Bay window. This does not grant access to Staten Island.
    jersey_window = new_jersey.union(box(-74.30, 40.46, -74.035, 40.625))
    prepare(jersey_window)
    # The synthetic island outlines already include these settlements.
    pins = [pin for pin in sites.values() if not any(island.contains(pin.centroid) for island in islands)]
    # The 15 arc second grid misses narrow strips of land along the Hudson.
    # Replace the grid-aligned window with the Z12 shoreline from the same +8 m model.
    harbor = load(SOURCES / "new-york-harbor.geojson")
    bay_w, bay_s, bay_e, bay_n = harbor["bbox"]
    # Islands and frozen coastal landforms added after sampling the DEM.
    # Enclose their outlines, including the uneven shore around Doggarland.
    for lon, lat, dx, dy in [
        (2.65, 60.84, .25, .085), (7.884, 54.182, .028, .02), (1.47, 51.466, .022, .011),
        (-47.77, -.032, .01, .01),
        # Thul’Izela, MX 28. The delta and former glacier bed extend into the old sea polygon.
        (-22.194, 64.013, .031, .0096), (-22.143, 64.013, .021, .009),
    ]:
        pins.append(scale(Point(lon, lat).buffer(1), dx, dy))
    # Local dune relief includes small Dutch, German and Danish coastal islands.
    dunes = np.memmap(SOURCES / "nordsee-duenen.raw", "u1", "r", shape=(14400, 12000))
    dunes = dunes.reshape(960, 15, 1200, 10).max(axis=(1, 3)) > 8
    land = {}
    for y in range(-55, 71, 5):
        for x in range(-100, 31, 5):
            if not sea.intersects(box(x, y - 5, x + 5, y)):
                continue
            size = 5 * RES
            dry = grid(atlantic, -105, 75, x, y, size) > 8 if x < 30 else np.zeros((size, size), bool)
            for data, left, top, right, bottom in [(north, -7, 64, 15, 47), (baltic, 5, 71, 35, 52)]:
                w, n, e, s = max(x, left), min(y, top), min(x + 5, right), max(y - 5, bottom)
                if w < e and s < n:
                    dry[(y-n)*RES:(y-s)*RES, (w-x)*RES:(e-x)*RES] = (
                        data[(top-n)*RES:(top-s)*RES, (w-left)*RES:(e-left)*RES] == 0)
            if x in (0, 5) and y in (55, 60):
                w, n, e, s = max(x, 4), min(y, 56), min(x + 5, 9), max(y - 5, 52)
                dry[(y-n)*RES:(y-s)*RES, (w-x)*RES:(e-x)*RES] |= (
                    dunes[(56-n)*RES:(56-s)*RES, (w-4)*RES:(e-4)*RES])
            if not dry.any():
                continue
            transform = from_origin(x, y, 1 / RES, 1 / RES)
            # Ignore inland terrain far beyond the original four sea boundaries.
            mask = rasterize([sea.intersection(box(x, y-5, x+5, y))], out_shape=dry.shape,
                             transform=transform, all_touched=True)
            dry &= mask.astype(bool)
            if not dry.any():
                continue
            # Close small gaps conservatively. Do not lose one-cell islands on simplification.
            dry = ndimage.binary_fill_holes(dry)
            # Keloid Island and its bunkers belong to the free Alanta-See.
            if (x, y) == (-75, 40):
                dry[round((y-38.92)*RES):round((y-38.84)*RES),
                    round((-74.19-x)*RES):round((-74.09-x)*RES)] = False
            if x < bay_e and x + 5 > bay_w and y > bay_s and y - 5 < bay_n:
                left, right = max(0, round((bay_w - x) * RES)), min(size, round((bay_e - x) * RES))
                top, bottom = max(0, round((y - bay_n) * RES)), min(size, round((y - bay_s) * RES))
                dry[top:bottom, left:right] = False
            polygons = [shape(poly) for poly, value in shapes(dry.astype("uint8"), mask=dry, transform=transform)]
            for i, polygon in enumerate(polygons):
                simplified = polygon.simplify(.002)
                if jersey_window.intersects(simplified):
                    simplified = simplified.buffer(0).difference(jersey_window)
                for j, ring in enumerate(rings(simplified)):
                    land[f"{x},{y},{i},{j}"] = ring

    for i, ring in enumerate(rings(shape(harbor["geometry"]).difference(new_jersey))):
        land[f"harbor,ny,{i}"] = ring
    # Use the Z12 tidal mask, including the restored shore at Atlantic City
    # and Avalon, keeping the opposite bank of the Delaware intact.
    shore = shape(load(SOURCES / "new-jersey-coast.geojson")["geometry"])
    for i, ring in enumerate(rings(shore.intersection(jersey_window).intersection(sea))):
        land[f"coast,nj,{i}"] = ring
    # Keep the seven-decimal island outlines shared by the atlas, the
    # entitlement and the sea. The general rings() helper rounds to six.
    for i, outline in enumerate(outlines.values()):
        land[f"detail-{i}"] = outline
    for i, geom in enumerate((pin for pin in pins if sea.intersects(pin)), start=len(outlines)):
        land[f"detail-{i}"] = next(rings(geom))
    nordmeer_shores(land, sea)
    pazifa_shores(land, sea)
    midaa_shores(land, sea)
    marginal_shores(land, sea, sites)
    # Clip only the finished coast so the finer Potomac outline does not
    # affect raster sampling elsewhere in the Atlantic.
    replace_shores(land, [load(Path(__file__).with_name("waashton-ufer.json"))], "potomac")
    # The tidal mask already protects the quay and the swamp. A pin at the
    # centre of the island would hide public terrain behind the paid site.
    replace_shores(land, [load(Path(__file__).with_name("maryland-ufer.json"))], "chesapeake")
    # Keep neighbouring coasts and the Bahamas outside the Floydaa patch.
    florida = union_all([Polygon(r) for r in load(ROOT / "fog/floydaa.json").values()])
    replace_shores(land, load(Path(__file__).with_name("floydaa-ufer.json")), "floydaa", florida)
    # Virginia excludes the existing Maryland and Waashton footprints on the Potomac.
    virginia = union_all([Polygon(r) for r in load(ROOT / "fog/virginia.json").values()])
    replace_shores(land, load(Path(__file__).with_name("virginia-ufer.json")), "virginia", virginia)
    # Keep Atlantic water open and protect the remaining land on each side of the border.
    for region in ("north-carolina", "south-carolina", "georgia", "texx"):
        state = union_all([Polygon(r) for r in load(ROOT / f"fog/{region}.json").values()])
        replace_shores(land, load(Path(__file__).with_name(f"{region}-ufer.json")), region, state)
    # The tidal Potomac and the three marinas belong to the paid district.
    # Reserve its whole footprint instead of placing individual coastal pins.
    for i, ring in enumerate(load(ROOT / "fog/district-of-columbia.json").values()):
        land[f"coast,dc,{i}"] = ring
    # The small rock from MX 63 is absent from the coarse Pacific land mask.
    land["coast,bc,rock"] = load(ROOT / "fog/britisch-kolumbien.json")["Felseninsel"]
    # Keep the open harbour and protect the +8 m shore at the Alaska sites.
    alaska = union_all([Polygon(r) for r in load(ROOT / "fog/alaska.json").values()])
    replace_shores(land, load(Path(__file__).with_name("alaska-ufer.json")), "alaska", alaska)
    # Match the landing beach, the northern shore and the arena to the local terrain.
    replace_shores(land, load(Path(__file__).with_name("tschukotka-ufer.json")), "tschukotka")
    # The Baltic and marginal sea grids reach inland at Gdaans and the Oda.
    # Mask the exact land footprint, leaving the Kalter Sund open to everyone.
    for i, ring in enumerate(load(ROOT / "fog/poolen.json").values()):
        land[f"coast,poolen,{i}"] = ring
    write_coasts(land)


if __name__ == "__main__":
    main()
