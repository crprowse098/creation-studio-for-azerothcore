#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

import struct
import json
from pathlib import Path

BASE = Path("/opt/creationstudio/map-engine")
DBC = Path(
    "/opt/wotlk-assets/enUS/DBFilesClient/WorldMapArea.dbc"
)

data = DBC.read_bytes()

magic, records, fields, size, strings = struct.unpack_from(
    "<4s4I", data
)

if magic != b"WDBC" or fields != 11 or size != 44:
    raise RuntimeError("Unexpected WorldMapArea format")

string_offset = 20 + records * size

def read_string(offset):
    start = string_offset + offset
    end = data.index(b"\x00", start)
    return data[start:end].decode("utf-8", errors="replace")

zones = {}

for i in range(records):
    offset = 20 + i * size

    record_id, map_id, area_id, name_offset = \
        struct.unpack_from("<4I", data, offset)

    y1, y2, x1, x2 = struct.unpack_from(
        "<4f", data, offset + 16
    )

    virtual_map = struct.unpack_from(
        "<i", data, offset + 32
    )[0]

    if area_id == 0 or x1 == x2 or y1 == y2:
        continue

    if map_id not in (0, 1, 530, 571):
        continue

    zones[str(area_id)] = {
        "record_id": record_id,
        "map_id": map_id,
        "area_id": area_id,
        "texture": read_string(name_offset),
        "virtual_map": virtual_map,
        "x1": x1,
        "x2": x2,
        "y1": y1,
        "y2": y2
    }

def world_to_map(zone, x, y):
    horizontal = (y - zone["y1"]) / (
        zone["y2"] - zone["y1"]
    )

    vertical = (x - zone["x1"]) / (
        zone["x2"] - zone["x1"]
    )

    return horizontal, vertical

def map_to_world(zone, horizontal, vertical):
    x = zone["x1"] + vertical * (
        zone["x2"] - zone["x1"]
    )

    y = zone["y1"] + horizontal * (
        zone["y2"] - zone["y1"]
    )

    return x, y

output = BASE / "data" / "zones.json"

output.write_text(
    json.dumps(zones, indent=2, allow_nan=False)
)

print("Imported zones:", len(zones))
print("Metadata:", output)

zone = zones["12"]

x = -9528.98
y = 84.5518

horizontal, vertical = world_to_map(zone, x, y)

print("\n========== MARROWGAR CALIBRATION ==========")
print("Zone:", zone["texture"])
print("World X:", x)
print("World Y:", y)
print("Map horizontal:", round(horizontal * 100, 4), "%")
print("Map vertical:", round(vertical * 100, 4), "%")

rx, ry = map_to_world(zone, horizontal, vertical)

print("Reverse X:", rx)
print("Reverse Y:", ry)

assert abs(rx - x) < 0.001
assert abs(ry - y) < 0.001

print("Coordinate round-trip: PASSED")
