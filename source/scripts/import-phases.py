#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

import struct
from pathlib import Path

dbc = Path(
    "/root/azerothcore-wotlk/env/dist/bin/dbc/Spell.dbc"
)

data = dbc.read_bytes()

magic, records, fields, size, strings = \
    struct.unpack_from("<4s4I", data, 0)

if magic != b"WDBC":
    raise RuntimeError("Invalid DBC signature")

if fields != 234 or size != fields * 4:
    raise RuntimeError("Unexpected Spell.dbc structure")

string_start = 20 + records * size

if len(data) != string_start + strings:
    raise RuntimeError("Unexpected DBC file size")

used = 0
spell_ids = set()

def get_string(offset):
    if offset >= strings:
        return ""
    start = string_start + offset
    end = data.find(b"\x00", start)
    return data[start:end].decode(
        "utf-8", errors="replace"
    )

print("===== SPELL DBC INVENTORY =====")
print("Records:", records)
print("Fields:", fields)
print()

print("===== EXISTING PHASE SPELLS =====")

for i in range(records):
    offset = 20 + i * size

    row = struct.unpack_from(
        f"<{fields}I", data, offset
    )

    spell_id = row[0]
    spell_ids.add(spell_id)

    for slot in range(3):
        if row[95 + slot] == 261:
            mask = row[110 + slot]
            used |= mask

            print(
                f"Spell {spell_id:6} | "
                f"Mask {mask:10} | "
                f"{get_string(row[136])}"
            )

print()
print("===== PHASE BIT INVENTORY =====")

for bit in range(32):
    mask = 1 << bit
    status = "USED" if used & mask else "UNUSED"

    print(
        f"Bit {bit:2} | "
        f"Mask {mask:10} | {status}"
    )

print()
print("===== CUSTOM SPELL RANGE =====")
print("Highest DBC spell ID:", max(spell_ids))

collisions = sorted(
    i for i in spell_ids
    if 110000 <= i <= 110999
)

print("Reserved range collisions:", collisions)

print()
print("===== PROPOSED TEST =====")
print("Spell 110000 available:", 110000 not in spell_ids)
print("Phase 65536 unused:", not bool(used & 65536))
