# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 7

Private combined Preview 5–7 test installer. Based on Preview 4, with existing vendor inventory tools, NPC services and exact GPS placement retained.

## Spawn precision and recovery

- Read native floating-point spawn coordinates at sufficient precision, including the large coordinate values on GM Island. Compare against the single-precision value actually stored by the world database.
- Keep ownership, movement, map, phase, respawn and dependency checks. Genuine location drift still blocks ordinary publishing, export and removal and identifies the differing field.
- On a published stationary exact-GPS placement, open **Review or relocate exact GPS spawn**. MOVE updates the same GUID at a new scouted position. ADOPT records reviewed live coordinates only after ownership, map/zone/area and stationary dependency checks pass. FORGET removes the stale Studio placement record only when its world GUID is missing and dependencies have been checked.
- Warn about nearby public creature spawns within one yard; close placement is not forbidden. No automatic deletion, weakening of ownership checks or template changes.

## Vendor packages

Existing creature format 7 packages retain the vendor role, supported unlimited stock item references, optional repair service, exact public spawn coordinates, facing and respawn settings. Item definitions are not copied. The precision fix is shared with the creature and boss export checks. Import allocates/remaps IDs where necessary. Existing referenced items must be present locally.

## Portal Studio

- Search existing local game object appearances; create one-way portals or a linked pair.
- Scout entrance and destination in game with .gps; paste or enter map, zone, area, XYZ and orientation. Uses native clickable game objects, SmartGameObjectAI and the action invoker as the teleport target.
- Outbound access: faction, minimum level and optional rewarded quest. Return portal has no outbound faction/level/quest prerequisites. Portals themselves remain visible to reachable players.
- Edit within the same group size; preserve GUIDs. Delete a complete group with ownership verification. Quest deletion is blocked while a portal requires it.
- Review/export/import data-only .csportal packages, independent copies with ID collision checking and optional explicit local quest dependency remap. No arbitrary SQL or imported scripts. Portal packages are separate from quest and creature packages.
- Public continent maps only. GM Island outbound is allowed, but inbound (including return trips) is deliberately disabled until an account-security-level guard can be validated. No instance/dungeon entrances. Combat-specific restrictions and terrain/collision/pathfinding are not validated by Studio. Scout the actual standing positions; test access rules and repeated use before public use.
- No client patch, new quest phase bit, custom spell or core source modification.

## Install

Keep the archive and checksum in the same directory. Stop your managed worldserver and back up both world and Studio databases. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview7.tar.gz.sha256
mkdir -p /tmp/cs370-preview7
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview7.tar.gz -C /tmp/cs370-preview7
cd /tmp/cs370-preview7/creation-studio-installer
./install.sh
```

Choose **Repair installation** if you already have 3.7.0, or Upgrade from an older supported release. Do not reset the database merely to upgrade. Older preview application-only rollback is blocked after installing Portal Studio; use matched application/database backups.

## Test sequence

1. Open the existing Grand Quartermaster vendor at GM Island. Verify coordinates, facing and inventory. Try export without editing anything.
2. Relocate one existing GPS spawn using MOVE, restart and confirm exactly one original GUID remains. If a known manually deleted GUID still has a Studio record, use FORGET. Do not use ADOPT unless the precise live position is intentional and reviewed.
3. Export a vendor and import an independent copy into a disposable realm or restored test database. Verify the inventory, repair service (if selected), location and facing. Confirm an intentional overlap is reported at placement.
4. Create a portal between two scouted public locations, with a linked return. Stop server before publishing; restart and click through both directions. Try repeated use after cooldown. Test level, faction and quest restrictions with ordinary characters, not GM mode.
5. Export the portal group; import it as an independent copy in a test database, verify remapping and travel. Delete the imported group and confirm both objects and their scripts/conditions are gone. Verify existing quest and vendor content still work.

## Verification and limits

The local Python regression and Node syntax tests cover compatibility, precision comparisons, ownership guards, native row construction source checks and reset protections. The added PHP compiler fixture is included in installer preflight. Local PHP CLI and a live AzerothCore realm are not available; PHP execution and actual teleport behavior are not verified in this workspace. This is a test installer, not a GitHub release.

**Local regression result:** 287 tests: 240 passed, 47 environment-dependent skips. JavaScript syntax and PHP delimiter balance checks passed.
