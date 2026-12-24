"""Blatt 1 uses the 1,206 × 854 sketch, with 126.5 pixels per 10 km at Kalskroona."""
import json
import math
from pathlib import Path

import numpy as np

DATA = json.loads(Path(__file__).with_name("inseln.json").read_text(encoding="utf-8"))
LAT, LON = 56.161111, 15.5875
WORLD = 256 << 15
ORIGIN = np.array([(.5 + LON/360)*WORLD, (.5 - math.asinh(math.tan(math.radians(LAT)))/(2*math.pi))*WORLD])
PITCH = WORLD / (40030.23 * math.cos(math.radians(LAT)) * 12.65)
CENTRE = np.array([448, 154])
BOUNDS = {"overview": [12, 2213, 1267, 2239, 1285], "country": [13, 4438, 2540, 4466, 2564],
          "countryMax": 15, "max": 18}


def offset(point):
    return (np.asarray(point) - CENTRE) * PITCH


def lonlat(point):
    x, y = (ORIGIN + offset(point)) / WORLD
    return [round(360*x-180, 7), round(math.degrees(math.atan(math.sinh(math.pi*(1-2*y)))), 7)]


def project(lon, lat, zoom):
    return np.array([(.5 + lon/360), (.5 - math.asinh(math.tan(math.radians(lat)))/(2*math.pi))]) * (256 << zoom)


def rings():
    assert sum(i["group"] for i in DATA["islands"]) == 13
    assert [i["id"] for i in DATA["islands"] if not i["group"]] == ["27"]
    return {"Insel " + i["id"]: [lonlat(point) for point in i["outline"]] for i in DATA["islands"]}


def sheet(z, extent):
    left, top, right, bottom = extent
    a, b = (ORIGIN + offset([left, top])) / (256 * 2**(15-z))
    c, d = (ORIGIN + offset([right, bottom])) / (256 * 2**(15-z))
    return [z, math.floor(a), math.floor(b), math.ceil(c), math.ceil(d)]
