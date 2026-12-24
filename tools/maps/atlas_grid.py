"""Common grid, edge blending and XYZ block export for illustrated city maps."""

import math
from pathlib import Path

import numpy as np
from PIL import Image

ROOT = Path(__file__).resolve().parents[2] / "resources/maps/maddraxiversum"
WORLD = 256 << 15


def lnglat(origin, point):
    x, y = (origin + point) / WORLD
    return [round(360*x-180, 7), round(math.degrees(math.atan(math.sinh(math.pi*(1-2*y)))), 7)]


def save(image, path):
    path.parent.mkdir(parents=True, exist_ok=True)
    image.save(path, quality=91, method=5)


def overview(bounds, country):
    z, x0, y0, x1, y1 = bounds["overview"]
    image = Image.new("RGB", ((x1-x0)*256, (y1-y0)*256))
    for x in range(x0, x1):
        for y in range(y0, y1):
            block = ROOT / f"{country}/{z}/{x//4}/{y//4}.webp"
            left, top = x % 4 * 256, y % 4 * 256
            with Image.open(block) as source:
                tile = source.crop((left, top, left+256, top+256)).convert("RGBA")
            assert tile.getextrema()[3] == (255, 255)
            assert np.all(np.asarray(tile)[:, :, :3].any(axis=2))
            image.paste(tile, ((x-x0)*256, (y-y0)*256))
    return image


def render(xyz, terrain, art, bounds, origin, grids, margins=None, clip=None):
    z, x0, y0, x1, y1 = xyz
    width, height = (x1-x0)*256, (y1-y0)*256
    scale = 2 ** (15-z)
    # Use the same pixel centres for all zoom levels, including partial edge blocks.
    x = (x0*256 + np.arange(width) + .5)*scale - origin[0]
    y = (y0*256 + np.arange(height) + .5)*scale - origin[1]
    _, ox, oy, *_ = bounds["overview"]
    dx, dy = x0*256*scale/8-ox*256, y0*256*scale/8-oy*256
    result = terrain.transform((width, height), Image.Transform.EXTENT,
                               (dx, dy, dx+width*scale/8, dy+height*scale/8), Image.Resampling.BICUBIC)
    for name, (gx, gy) in grids.items():
        # Rectify each strip of the panorama before blending its forest margins.
        u = np.interp(x, *reversed(gx))
        v = np.interp(y, *reversed(gy))
        if not ((u > 0) & (u < 900)).any() or not ((v > 0) & (v < 600)).any():
            continue
        fade = np.minimum(np.minimum(u, 900-u), np.minimum(v, 600-v)[:, None])
        if margins and name in margins:
            # Wider, soft forest margins smooth the transition from the regional
            # drawing to a close-up. The same mask is used at every tile level.
            edge = margins[name]
            fx = np.clip(np.minimum(u, 900-u)/edge, 0, 1)
            fy = np.clip(np.minimum(v, 600-v)/edge, 0, 1)
            opacity = (fy*fy*(3-2*fy))[:, None] * (fx*fx*(3-2*fx))
        else:
            opacity = np.clip(fade/30, 0, 1)
        alpha = Image.fromarray((255*opacity).astype("uint8"))
        if clip:
            alpha = clip(name, alpha, xyz)
        mesh = []
        # Clip both sides of each transform. Pillow clips the destination rectangle
        # but otherwise restarts the full source quad at every 1024 px block edge.
        def strips(grid, offset, limit, ratio):
            source, target = grid
            edges = (np.array(target)+offset)/scale
            points = np.unique(np.clip(np.rint(edges).astype(int), 0, limit))
            samples = np.interp(points, edges, source)*ratio
            return zip(points, points[1:], samples, samples[1:])
        for a, b, l, r in strips(gx, origin[0]-x0*256*scale, width, art[name].width/900):
            for c, d, t, s in strips(gy, origin[1]-y0*256*scale, height, art[name].height/600):
                mesh.append(((a, c, b, d), (l, t, l, s, r, s, r, t)))
        layer = art[name].transform(result.size, Image.Transform.MESH, mesh, Image.Resampling.BICUBIC)
        result.paste(layer, mask=alpha)
    return result


def blocks(out, xyz, render_sheet, preview=None):
    z, x0, y0, x1, y1 = xyz
    # Render the whole sheet with bleed before cutting, so no projection is
    # ever rounded independently on opposite sides of a block boundary.
    left, top = x0//4, y0//4
    right, bottom = (x1+3)//4, (y1+3)//4
    sheet = render_sheet([z, left*4, top*4, right*4, bottom*4])
    if preview:
        crop = ((x0-4*left)*256, (y0-4*top)*256, (x1-4*left)*256, (y1-4*top)*256)
        sheet.crop(crop).save(out / preview, quality=86, method=5)
    for x in range(left, right):
        for y in range(top, bottom):
            dx, dy = (x-left)*1024, (y-top)*1024
            block = sheet.crop((dx, dy, dx+1024, dy+1024))
            save(block, out / f"{z}/{x}/{y}.webp")
