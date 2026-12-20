#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

import json
import re
from pathlib import Path
from PIL import Image

BASE = Path("/opt/creationstudio/map-engine")

SOURCE = Path(
    "/opt/wotlk-assets/enUS/Interface/WORLDMAP"
)

OUTPUT = BASE / "maps"

zones = json.loads(
    (BASE / "data/zones.json").read_text()
)

directories = {
    p.name.casefold(): p
    for p in SOURCE.iterdir()
    if p.is_dir()
}

generated = 0
skipped = 0
manifest = {}

for area_id, zone in zones.items():

    name = zone["texture"]

    if not re.fullmatch(r"[A-Za-z0-9_ -]+", name):
        skipped += 1
        continue

    folder = directories.get(name.casefold())

    if not folder:
        print(f"SKIP {area_id}: {name} - no texture directory")
        skipped += 1
        continue

    files = {
        p.name.casefold(): p
        for p in folder.iterdir()
        if p.is_file()
    }

    canvas = Image.new("RGB", (1024, 768))

    try:
        for number in range(1, 13):

            filename = f"{name}{number}.blp"
            path = files.get(filename.casefold())

            if path is None:
                raise FileNotFoundError(filename)

            with Image.open(path) as tile:

                if tile.size != (256, 256):
                    raise ValueError("Unexpected tile dimensions")

                column = (number - 1) % 4
                row = (number - 1) // 4

                canvas.paste(
                    tile.convert("RGB"),
                    (column * 256, row * 256)
                )

        canvas = canvas.crop((0, 0, 1002, 668))

        filename = f"zone-{int(area_id)}.png"

        canvas.save(
            OUTPUT / filename,
            optimize=True
        )

        manifest[area_id] = {
            **zone,
            "image": filename,
            "width": 1002,
            "height": 668
        }

        generated += 1
        print(f"OK {area_id}: {name}")

    except Exception as error:
        skipped += 1
        print(f"SKIP {area_id}: {name} - {error}")

manifest_path = BASE / "data/map-manifest.json"

manifest_path.write_text(
    json.dumps(manifest, indent=2, allow_nan=False)
)

print()
print("========== MAP GENERATION SUMMARY ==========")
print("Generated:", generated)
print("Skipped:", skipped)
print("Manifest:", manifest_path)
