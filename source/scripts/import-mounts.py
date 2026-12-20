# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import struct
import json
from pathlib import Path

source = Path(
    "/opt/wotlk-assets/enUS/DBFilesClient/Spell.dbc"
)

target = Path("/opt/creationstudio/mount-spells.json")

data = source.read_bytes()

magic, count, fields, size, strings = struct.unpack_from(
    "<4s4I", data
)

assert magic == b"WDBC"
assert fields == 234
assert size == 936
assert len(data) >= 20 + count * size + strings

mounts = {}

for i in range(count):
    row = struct.unpack_from(
        "<234I", data, 20 + i * size
    )

    creatures = []

    for slot in range(3):
        effect = row[71 + slot]
        aura = row[95 + slot]
        creature = row[110 + slot]

        if effect == 6 and aura == 78 and creature:
            if creature not in creatures:
                creatures.append(creature)

    if creatures:
        mounts[str(row[0])] = creatures

target.write_text(json.dumps(mounts, indent=2))

print("Spell records:", count)
print("Mount spells found:", len(mounts))
print("Unique mount creatures:",
      len({c for v in mounts.values() for c in v}))
print("Saved:", target)
