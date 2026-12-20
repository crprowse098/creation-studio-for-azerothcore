#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

import subprocess
from height import terrain_height

sql = """
SELECT
    c.guid,
    t.name,
    c.map,
    c.position_x,
    c.position_y,
    c.position_z
FROM creature c
JOIN creature_template t ON t.entry = c.id
WHERE c.map = 0
AND c.areaId = 87
AND c.phaseMask = 1
AND c.MovementType = 0
ORDER BY c.guid
LIMIT 15
"""

output = subprocess.check_output(
    [
        "mysql", "-u", "root",
        "--batch", "--skip-column-names",
        "acore_world", "-e", sql
    ],
    text=True
)

print(
    f"{'GUID':>8} "
    f"{'Creature':<25} "
    f"{'Actual Z':>12} "
    f"{'Terrain Z':>12} "
    f"{'Difference':>12} "
    f"{'Result':<12}"
)

print("-" * 90)

passed = 0
review = 0

for line in output.splitlines():

    guid, name, map_id, x, y, z = line.split("\t")

    try:
        actual = float(z)

        result = terrain_height(
            int(map_id), float(x), float(y)
        )

        calculated = result["height"]
        difference = abs(actual - calculated)

        if difference <= 0.25:
            status = "PASS"
            passed += 1
        else:
            status = "REVIEW"
            review += 1

        print(
            f"{guid:>8} "
            f"{name[:25]:<25} "
            f"{actual:>12.6f} "
            f"{calculated:>12.6f} "
            f"{difference:>12.6f} "
            f"{status:<12}"
        )

    except Exception as error:
        review += 1
        print(f"{guid}: ERROR: {error}")

print()
print("Passed:", passed)
print("Needs review:", review)
