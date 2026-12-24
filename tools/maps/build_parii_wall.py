"""Rebuild just the Fraace and world tiles affected by moving the Parii wall."""

import argparse
import io
import json
import math
from pathlib import Path
import subprocess
import tarfile

import numpy as np
from PIL import Image

from atlas_grid import ROOT

# The only surviving relief includes the old line. Never sample a previous run.
BASE = "035fd59172302785f6675e6d6c565e0d3aa3bb38"
OLD = (48.856667, 2.351667)
BOUNDS = json.loads((ROOT / "parii/bounds.json").read_text(encoding="utf-8"))
LAT, LON, RADIUS = BOUNDS["circle"]
EARTH = 6371008.8


def project(lat, lon, z):
    return np.array([.5 + lon / 360, .5 - math.asinh(math.tan(math.radians(lat))) / math.tau]) * (256 << z)


def distance(x, y, z, center=(LAT, LON)):
    """Great-circle distance from the centre to Web Mercator pixel centres."""
    lat, lon = map(math.radians, center)
    north = np.arctan(np.sinh(math.pi * (1 - 2 * y / (256 << z))))
    east = math.tau * (x / (256 << z) - .5)
    a = np.sin((north - lat) / 2)**2 + np.cos(north) * math.cos(lat) * np.sin((east - lon) / 2)**2
    return 2 * EARTH * np.arcsin(np.sqrt(a))


def resolution(z):
    return math.tau * EARTH * math.cos(math.radians(LAT)) / (256 << z)


def path(z, col, row):
    return f"{z}/{col}/{row}.png" if z < 7 else f"fraace/{z}/{col}/{row}.webp"


def source(z, size, x0, y0, x1, y1):
    names = {path(z, i, j): ((i - x0)*size, (j - y0)*size)
             for i in range(x0, x1) for j in range(y0, y1)}
    cmd = ["git", "archive", "--format=tar", BASE + ":resources/maps/maddraxiversum", "--", *names]
    archive = subprocess.check_output(cmd, cwd=ROOT.parents[2])
    canvas = Image.new("RGBA", ((x1 - x0)*size, (y1 - y0)*size))
    with tarfile.open(fileobj=io.BytesIO(archive)) as files:
        for name, pos in names.items():
            canvas.paste(Image.open(files.extractfile(name)), pos)
    return canvas, names


def rebuild(out, z):
    size = 256 if z < 7 else 1024
    unit = resolution(z)
    old = project(*OLD, z)
    new = project(LAT, LON, z)
    # Include the interpolation samples on both sides of the old line.
    pad = RADIUS / unit * 1.01 + 20
    first = np.floor((np.minimum(old, new) - pad) / size).astype(int)
    end = np.ceil((np.maximum(old, new) + pad) / size).astype(int)
    canvas, names = source(z, size, *first, *end)
    x, y = [np.arange(n) + start + .5 for n, start in zip(canvas.size, first*size)]
    before = (distance(x, y[:, None], z, OLD) - RADIUS) / unit
    after = (distance(x, y[:, None], z) - RADIUS) / unit
    band = [1.65, 1.9, 2.4, 3.9, 4.2, 4.5, 6, 8, 11][z-4]
    width = [1.1, 1.35, 1.95, 3.2, 3.5, 4, 5, 6.5, 8][z-4]
    strip = np.abs(before) <= band
    line = np.abs(after) < width
    change = strip | line
    pixels = np.array(canvas)
    rgb = pixels[:, :, :3]

    if z >= 7:
        # The brown settlement tint extends all the way to the old wall.
        # Move it only in the two crescents, protecting the blue waterways.
        crescent = (before < 0) != (after < 0)
        change |= crescent
        values = rgb[crescent].astype(float)
        land = np.clip((values[:, 1] - values[:, 2]) / 28, 0, 1)
        shift = np.where(after[crescent] < 0, 1, -1) * land
        values += shift[:, None] * [11 + z - 10, -16, 3]
        rgb[crescent] = values.clip(0, 255)

    # Reconstruct the narrow missing band radially, before painting the new line.
    rows, cols = np.where(strip)
    delta = before[strip]
    dx, dy = x[cols] - old[0], y[rows] - old[1]
    length = np.hypot(dx, dy)

    def sample(offset):
        scale = (offset - delta) / length
        return rgb[np.rint(rows + dy*scale).astype(int), np.rint(cols + dx*scale).astype(int)]

    t = (.5 + delta / (2 * band + 2))[:, None]
    rgb[strip] = sample(-band - 1) * (1 - t) + sample(band + 1) * t
    row, col = np.where(line)
    angle = np.arctan2(x[col] - new[0], new[1] - y[row])
    offset = after[line] / width
    twig = np.sin(angle * 153) * np.cos(angle * 79) if z >= 9 else 0
    opacity = np.clip(.5 + width * (.5 - np.abs(offset + .065 * twig)), 0, 1)
    if z >= 9:
        gap = np.min([np.abs(np.sin((angle - math.radians(a)) / 2)) for a in (-5, 57, 118, 224)], axis=0)
        opacity *= np.clip(gap * 106, .12, 1)
    bark = np.clip(1 - 3.4 * np.abs(offset - .08 * twig), 0, 1) if z >= 7 else .35
    color = np.array([103, 55, 33]) + np.asarray(bark)[..., None] * [100, 92, 48]
    mix = (opacity * .91)[:, None]
    rgb[line] = np.clip(rgb[line] * (1 - mix) + color * mix, 0, 255)

    for name, (left, top) in names.items():
        area = np.s_[top:top+size, left:left+size]
        if not change[area].any():
            continue
        target = out / name
        target.parent.mkdir(parents=True, exist_ok=True)
        tile = Image.fromarray(pixels[area])
        if tile.getextrema()[3] == (255, 255):
            tile = tile.convert("RGB")
        tile.save(target, quality=95, method=5)
        print(name, flush=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=ROOT)
    output = parser.parse_args().output
    for level in range(4, 13):
        rebuild(output, level)
