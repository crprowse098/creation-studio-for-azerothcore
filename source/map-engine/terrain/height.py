#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

import struct
import math
import json
import sys
from pathlib import Path

MAPS = Path(
    "/opt/creationstudio/map-engine/terrain/maps"
)

GRID_SIZE = 533.33333
RESOLUTION = 128

NO_HEIGHT = 0x0001
AS_INT16 = 0x0002
AS_INT8 = 0x0004

def terrain_height(map_id, world_x, world_y):

    if not all(math.isfinite(v) for v in (world_x, world_y)):
        raise ValueError("Invalid coordinates")

    gx = 32 - world_x / GRID_SIZE
    gy = 32 - world_y / GRID_SIZE

    if not (0 <= gx < 64 and 0 <= gy < 64):
        raise ValueError("Coordinates outside map")

    grid_x = int(gx)
    grid_y = int(gy)

    path = MAPS / (
        f"{map_id:03d}{grid_x:02d}{grid_y:02d}.map"
    )

    if not path.is_file():
        raise FileNotFoundError(path)

    data = path.read_bytes()

    if len(data) < 44 or data[:4] != b"MAPS":
        raise ValueError("Invalid terrain file")

    header = struct.unpack_from("<11I", data)

    if header[1] != 9:
        raise ValueError("Unsupported terrain version")

    xi = int(RESOLUTION * gx) & 127
    yi = int(RESOLUTION * gy) & 127

    holes_offset = header[9]
    holes_size = header[10]

    if holes_size:
        if holes_offset < 44 or holes_size != 512:
            raise ValueError("Invalid terrain hole section")

        if holes_offset + holes_size > len(data):
            raise ValueError("Truncated terrain hole data")

        cell_row = xi // 8
        cell_col = yi // 8

        hole_row = (xi % 8) // 2
        hole_col = (yi % 8) // 2

        mask = struct.unpack_from(
            "<H", data,
            holes_offset + 2 * (cell_row * 16 + cell_col)
        )[0]

        holetab_h = (0x1111, 0x2222, 0x4444, 0x8888)
        holetab_v = (0x000F, 0x00F0, 0x0F00, 0xF000)

        if mask & holetab_h[hole_col] & holetab_v[hole_row]:
            raise ValueError(
                "Terrain hole detected. Manual placement required."
            )

    area_id = None
    area_offset = header[3]
    area_size = header[4]

    if area_offset:
        if area_size < 8 or area_offset + area_size > len(data):
            raise ValueError("Invalid terrain area section")

        area_magic, area_flags, grid_area = struct.unpack_from(
            "<4sHH", data, area_offset
        )

        if area_magic != b"AREA":
            raise ValueError("Invalid area section magic")

        area_id = grid_area

        if not area_flags & 1:
            if area_size < 520:
                raise ValueError("Incomplete area array")

            lx = int(16 * gx) & 15
            ly = int(16 * gy) & 15

            area_id = struct.unpack_from(
                "<H", data,
                area_offset + 8 + 2 * (lx * 16 + ly)
            )[0]

    height_offset = header[5]
    height_size = header[6]

    if not height_offset or height_size < 16:
        raise ValueError("No terrain height data")

    if height_offset + height_size > len(data):
        raise ValueError("Truncated terrain data")

    magic, flags, base, maximum = struct.unpack_from(
        "<4sIff", data, height_offset
    )

    if magic != b"MHGT":
        raise ValueError("Invalid height section")

    result = {
        "map": map_id,
        "world_x": world_x,
        "world_y": world_y,
        "grid_x": grid_x,
        "grid_y": grid_y,
        "file": path.name,
        "flags": flags,
        "base_height": base,
        "maximum_height": maximum,
        "terrain_only": True,
        "collision_validated": False,
        "holes_validated": True,
        "terrain_area": area_id,
        "liquid_validated": False
    }

    if flags & NO_HEIGHT:
        result["format"] = "Flat"
        result["height"] = base
        return result

    if flags & AS_INT16:
        fmt = "H"
        multiplier = (maximum - base) / 65535
        storage = "Uint16"

    elif flags & AS_INT8:
        fmt = "B"
        multiplier = (maximum - base) / 255
        storage = "Uint8"

    else:
        fmt = "f"
        multiplier = 1
        storage = "Float"

    start = height_offset + 16

    count9 = 129 * 129
    count8 = 128 * 128

    item_size = struct.calcsize("<" + fmt)

    if start + (count9 + count8) * item_size > (
        height_offset + height_size
    ):
        raise ValueError("Incomplete height arrays")

    v9 = struct.unpack_from(
        f"<{count9}{fmt}", data, start
    )

    v8 = struct.unpack_from(
        f"<{count8}{fmt}",
        data,
        start + count9 * item_size
    )

    tx = RESOLUTION * gx
    ty = RESOLUTION * gy

    xi = int(tx)
    yi = int(ty)

    x = tx - xi
    y = ty - yi

    xi &= 127
    yi &= 127

    h1 = v9[xi * 129 + yi]
    h2 = v9[(xi + 1) * 129 + yi]
    h3 = v9[xi * 129 + yi + 1]
    h4 = v9[(xi + 1) * 129 + yi + 1]
    h5 = 2 * v8[xi * 128 + yi]

    if x + y < 1:
        if x > y:
            a = h2 - h1
            b = h5 - h1 - h2
            c = h1
        else:
            a = h5 - h1 - h3
            b = h3 - h1
            c = h1
    else:
        if x > y:
            a = h2 + h4 - h5
            b = h4 - h2
            c = h5 - h4
        else:
            a = h4 - h3
            b = h3 + h4 - h5
            c = h5 - h4

    height = a * x + b * y + c

    if storage != "Float":
        height = height * multiplier + base

    if not math.isfinite(height):
        raise ValueError("Invalid calculated height")

    result["format"] = storage
    result["height"] = round(height, 6)

    return result


if __name__ == "__main__":

    if len(sys.argv) != 4:
        print("Usage: height.py MAP X Y")
        sys.exit(1)

    result = terrain_height(
        int(sys.argv[1]),
        float(sys.argv[2]),
        float(sys.argv[3])
    )

    print(json.dumps(result, indent=2))
