"""Repaint only the old and new islands over the unmodified pre-atlas shoreline."""
import argparse
import hashlib
import io
import json
import subprocess
import tarfile
import zlib
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter

from atlas_grid import ROOT
from inseln_grid import DATA, CENTRE, ORIGIN, PITCH, project, rings

BASE = "9a910edd50d695d494d7c4ca8bcc4ee415f36b00:resources/maps/maddraxiversum"
ART = ROOT / "inseln/art"


def original(name):
    return subprocess.check_output(["git", "show", BASE + "/" + name], cwd=ROOT.parents[2])


def write_fog(out):
    dest = out / "fog"
    dest.mkdir(parents=True, exist_ok=True)
    country = {k: v for k, v in json.loads(original("fog/sveedi.json")).items() if not k.startswith("Schaere ")}
    new = rings()
    country.update(new)
    with (dest / "sveedi.json").open("w", encoding="utf-8", newline="\n") as f:
        f.write("{\n" + ",\n".join(f'"{k}":' + json.dumps(v, separators=(",", ":"))
                                   for k, v in country.items()) + "\n}\n")

    # Preserve the unrelated compressed chunks verbatim. Only the detail group
    # contains the synthetic islands and the old four pin-sized land cutouts.
    index = json.loads(original("fog/coasts.json"))
    raw = original("fog/coasts.bin")
    old = []
    with (dest / "coasts.bin").open("wb") as stream:
        for record in index:
            start, length = record[4:6]
            data = raw[start:start+length]
            if record[0] <= 15.58 <= record[2] and record[1] <= 56.05 <= record[3]:
                entries = json.loads(zlib.decompress(data))
                if entries[0][0] == 15.517947:
                    assert entries[13][0] == 15.813326
                    old = [entry[4] for entry in entries[:14]]
                    entries = [e for e in entries[14:] if e[0] not in {15.569, 15.524, 15.6115, 15.637}]
                    for polygon in reversed(list(new.values())):
                        xs, ys = zip(*polygon)
                        entries.insert(0, [min(xs), min(ys), max(xs), max(ys), polygon])
                    data = zlib.compress(json.dumps(entries, separators=(",", ":")).encode(), level=9)
                    record[5:] = [len(data), hashlib.sha256(data).hexdigest()]
                    assert all(record[0] <= e[0] and record[1] <= e[1] and record[2] >= e[2]
                               and record[3] >= e[3] for e in entries)
            record[4] = stream.tell()
            stream.write(data)
    assert len(old) == 14
    (dest / "coasts.json").write_text("[\n" + ",\n".join(map(json.dumps, index)) + "\n]\n",
                                      encoding="utf-8", newline="\n")
    return old


def layer(image, z, origin, polygons, source, detailed=False):
    """Use the same coastlines for fog, the regional raster and the Leaflet overview."""
    scale = PITCH * 2**(z-15)
    zero = ORIGIN * 2**(z-15) - origin - CENTRE * scale
    mask = Image.new("L", image.size)
    land = Image.new("RGB", image.size)
    for island, polygon in zip(DATA["islands"], polygons, strict=True):
        points = np.array([project(*pt, z)-origin for pt in polygon])
        x, y = np.floor(points.min(axis=0)).astype(int)
        r, b = np.ceil(points.max(axis=0)).astype(int) + 1
        if r <= 0 or b <= 0 or x >= image.width or y >= image.height:
            continue
        ImageDraw.Draw(mask).polygon([tuple(pt) for pt in points], fill=255)
        # Match the artwork in Blatt 1. Island 23a is slightly west of its sketched position.
        delta = np.array([28, -8]) if island["id"] == "23a" else 0
        box = ((np.array([[x, y], [r, b]])-zero)/scale + delta + [92, -70]) * (np.array(source.size)/[1120, 750])
        motif = source.transform((r-x, b-y), Image.Transform.EXTENT, tuple(box.flatten()),
                                 Image.Resampling.BICUBIC)
        land.paste(motif, (x, y))
    if not mask.getbbox():
        return False
    if not detailed:
        # Keep small-scale forest greens legible beside the Sveedi relief.
        land = Image.blend(land, Image.new("RGB", land.size, (85, 133, 71)), .35)
    radius = max(.45, min(5, scale * 1.5))
    halo = mask.filter(ImageFilter.GaussianBlur(radius*1.7))
    image.paste((72, 173, 174), mask=halo)
    edge = mask.filter(ImageFilter.MaxFilter(3 if z < 12 else 5))
    image.paste((240, 218, 164), mask=edge.filter(ImageFilter.GaussianBlur(.68)))
    image.paste(land, mask=mask.filter(ImageFilter.GaussianBlur(.55)))
    return True


def rebuild(out, z, old, coverage, chart):
    size = 256 if z <= 6 else 1024
    rings_new = list(rings().values())
    path = lambda x, y: f"{z}/{x}/{y}.png" if z <= 6 else f"sveedi/{z}/{x}/{y}.webp"
    tiles = set()
    for ring in old + rings_new:
        pts = np.array([project(*p, z) for p in ring])
        x, y = np.floor((pts.min(axis=0)-18)/size).astype(int)
        r, b = np.floor((pts.max(axis=0)+18)/size).astype(int)
        tiles.update((u, v) for u in range(x, r+1) for v in range(y, b+1))
    listed = set(subprocess.check_output(["git", "ls-tree", "-r", "--name-only", BASE,
                                           "--", f"{z}" if z <= 6 else f"sveedi/{z}"], cwd=ROOT.parents[2], text=True).splitlines())
    wanted = {path(x, y) for x, y in tiles} & listed
    assert wanted, f"Missing baseline for Z{z}"
    raw = subprocess.check_output(["git", "archive", "--format=tar", BASE, "--", *sorted(wanted)], cwd=ROOT.parents[2])
    with tarfile.open(fileobj=io.BytesIO(raw)) as archive:
        for x, y in sorted(tiles):
            name = path(x, y)
            origin = np.array([x, y])*size
            image = (Image.open(archive.extractfile(name)).convert("RGBA") if name in wanted
                     else Image.new("RGBA", (size, size)))
            erase = Image.new("L", image.size)
            for polygon in old:
                ImageDraw.Draw(erase).polygon([tuple(project(*pt, z)-origin) for pt in polygon], fill=255)
            changed = erase.getbbox()
            if changed:
                width = min(9, max(1, 2**(z-10)))
                erase = erase.filter(ImageFilter.MaxFilter(2*width+1)).filter(ImageFilter.GaussianBlur(width))
                erase = erase.point(lambda a: min(255, a*3))
                image.paste((34, 114, 147, 255), mask=erase)
            if not layer(image, z, origin, rings_new, chart) and not changed:
                continue
            target = out / name
            target.parent.mkdir(exist_ok=True, parents=True)
            if z <= 6:
                image.convert("RGB").save(target)
                continue
            image.save(target, quality=94, method=4)
            rows = coverage[str(z)]
            for j in range(4):
                row = str(4*y+j)
                ranges = rows.get(row, [])
                columns = {n for a, b in zip(ranges[::2], ranges[1::2]) for n in range(a, b+1)}
                for i in range(4):
                    if image.getchannel("A").crop((256*i, 256*j, 256*i+256, 256*j+256)).getbbox():
                        columns.add(4*x+i)
                if columns:
                    rows[row] = [v for n in sorted(columns) for v in ([n] if n-1 not in columns else [])
                                 + ([n] if n+1 not in columns else [])]


def main(out):
    old = write_fog(out)
    coverage = json.loads(original("sveedi/coverage.json"))
    chart = Image.open(ART / "gruppe.webp").convert("RGB")
    for z in range(4, 13):
        rebuild(out, z, old, coverage, chart)
    rows = {z: dict(sorted(v.items(), key=lambda item: int(item[0]))) for z, v in coverage.items()}
    text = ",\n".join(f'    "{z}": {{\n' + ",\n".join(f'        "{k}": {v}' for k, v in levels.items())
                      + "\n    }" for z, levels in rows.items())
    (out / "sveedi/coverage.json").write_text("{\n" + text + "\n}\n", encoding="utf-8", newline="\n")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=ROOT)
    main(parser.parse_args().output)
