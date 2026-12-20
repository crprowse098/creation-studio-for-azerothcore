#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

from pathlib import Path
from PIL import Image

source = Path(
    "/opt/wotlk-assets/enUS/Interface/WORLDMAP/Elwynn"
)

destination = Path(
    "/opt/creationstudio/map-engine/maps/elwynn.png"
)

canvas = Image.new("RGB", (1024, 768))

for number in range(1, 13):
    path = source / f"Elwynn{number}.blp"

    with Image.open(path) as tile:
        tile = tile.convert("RGB")

        if tile.size != (256, 256):
            raise ValueError(
                f"Unexpected tile dimensions: {path}: {tile.size}"
            )

        column = (number - 1) % 4
        row = (number - 1) // 4

        canvas.paste(tile, (column * 256, row * 256))

        print(f"Loaded tile {number}: {path.name}")

canvas = canvas.crop((0, 0, 1002, 668))
canvas.save(destination)

print()
print("Map generated successfully")
print("Output:", destination)
print("Dimensions:", canvas.size)
