# Creation Studio for AzerothCore — 3.7.0 Community Edition GPS Patrol Preview

Private test installer, based on the tested 3.7.0 Final Preview and its outside-map GPS hotfix. The installed version is still 3.7.0. Select **Repair** for an installed 3.7.0 preview, or **Upgrade** from an older supported release. No world reset or new grants are required.

## Creature movement

1. Publish the creature's combat-role template from Creature Dashboard.
2. Open **Location & Spawns**. For an outside-map location or interior, select **Exact GPS** and enter the actual in-game `.gps` result. Save the spawn.
3. Open **Movement & Patrol** on the saved placement. Choose Stationary, Random roaming, Circular loop, Back-and-forth or Custom waypoints.
4. Set the radius (1–500 yards). For a waypoint route, add scouted positions by pasting `.gps` or typing the map/zone/area, X/Y/Z, facing and wait. Generate circle/back-and-forth suggestions if useful, but enter the personally scouted Z and verify the area at each suggested point. Dragging a point clears its standing Z to require review. All points must be in the same map and zone as the spawn. Routes support up to 60 waypoints; the compiler creates native reverse destinations for back-and-forth movement. Choose walk or run for waypoints.
5. Confirm the route and select **Save movement draft**. Return to the locations page and publish the spawn or **Publish movement changes** for an already-published spawn, with worldserver stopped and backups taken. Restart worldserver to test.

Vendors, trainers, bankers, civilians and scene actors retain their existing stationary/public-placement restrictions. For an already-published GPS patrol, publish Stationary movement before relocating or repairing its exact GPS spawn. Public spawns do not consume custom quest phase bits. The GPS grid is an orientation and coordinate aid, not a collision, pathfinding, floor or water validator. Random roaming depends on native core behavior and the available navigation data.

GPS patrol recipes are included in creature and quest package format 8; import remaps local creature IDs, GUIDs and native waypoint IDs while keeping the scouted positions and movement settings. Older supported packages remain readable. Do not downgrade just the application to an older version after creating GPS patrols or format 8 packages; use coordinated backups if rollback is necessary.

## Portal and maintenance fixes

- The outside-map placement fallback preserves the selected creature and known GPS coordinates.
- Portal drafts can refer to existing quest drafts, including imported quests awaiting publication. Before publishing or exporting a live quest-gated portal, the required quest must exist in the world and have the expected title. The player must complete and turn in that quest to unlock travel.
- Retains previous compact automatic portal landing clearance, ownership/area refinement, hidden trigger, direction arrows, independent entrance/destination editing, dashboard publishing and deployment workflow.
- Retains installer smoke-test error diagnostics and journaled repair/rollback; new GPS movement and portal dependency checks are included in existing PHP preflight fixtures.

## Install

As root from the directory with the archive and checksum:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-gps-patrol-preview.tar.gz.sha256
mkdir -p /tmp/cs370-gps-patrol-preview
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-gps-patrol-preview.tar.gz -C /tmp/cs370-gps-patrol-preview
cd /tmp/cs370-gps-patrol-preview/creation-studio-installer
./install.sh
```

Keep the existing realm binding, take backups and use **Repair**. The installer runs PHP smoke tests and syntax checks before activation. If preflight fails, preserve the journal/backups and report the failing fixture; do not bypass it.

## Validation

Local Python/Node regression suite: 314 discovered, 266 passed, 48 skipped (unavailable PHP CLI or browser dependencies). PHP runtime fixtures, actual MySQL transactions and in-game behavior remain to be tested on Debian/the test realm. No GitHub release or source push is included. The unmodified WotLK 3.3.5a client remains the target.
