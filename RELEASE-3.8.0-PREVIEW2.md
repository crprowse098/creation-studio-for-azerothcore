# Creation Studio for AzerothCore — 3.8.0 Community Edition Preview 2

Private test build. Includes all 3.8.0 Preview features and all prior 3.7.0 release fixes. The public GitHub release remains unchanged.

## World Collections refinements

- **Occupied locations only.** Hide empty continents, zones, instances and content-type branches. Keep All creations and Unassigned available. Intentionally created empty named folders remain visible, and all supported zones are still available in the New collection picker.
- **Quest hierarchy.** Expand Quests, then individual named quests to inspect related actors, quest givers, turn-in NPCs, kill objectives, items, collectible game objects, world bosses and quest-gated portals. Quest chains are grouped using saved quest links, in story order where the links define it.
- **Independent and shared creations.** Quest-only creations are nested beneath their quest; public creatures, portals and independently placed world bosses retain their own branches in their actual locations. Shared dependencies can appear under multiple quests without duplicating database records or global counts. Quest-associated items inherit organizational scope, not a physical spawn location. Explicit folder assignment remains independent.
- **Named leaves.** Select a creation to inspect it in the existing collection workspace. Select a quest name in the table to open its dependencies. Each type branch previews up to 50 names (plus a selected name if needed); Browse all opens the paginated full list.
- **References versus ownership.** Existing game items, NPCs and game-object references are shown read-only, with names and IDs when available. A missing reference is clearly labeled. Generated collection objects use their assigned template ID when published and show a draft layout and placement count before publication. These are not promoted to standalone editable creations. A gated portal remains a separate managed portal. The quest's dependency panel identifies the relationship and routes managed objects to existing workspaces; collection recipes still use Collection Fields.
- **Aligned workspace.** The left tree and right content panel stretch to a shared height, growing or shrinking with the content rather than using a separate fixed-height scrollbar. The Collections heading remains sticky on desktop; New collection is at the bottom of the tree. Independent collapse, resize and remembered expansion are retained. Narrow screens stack the panels.

## Install / upgrade

1. Back up the Studio database, managed world database and current installation.
2. Verify the accompanying SHA-256 checksum.
3. Extract the archive into a new directory. Run `./install.sh` as root from the extracted `creation-studio-installer` directory.
4. Select **Repair installation** if already running 3.8.0 Preview; both previews deliberately use internal version 3.8.0. Select **Upgrade installation** if running 3.7.0.

No new database tables or grants, phase allocations, client files or AzerothCore modifications. Collection navigation derives relationships through existing Studio records and read-only world lookups. Folder and membership metadata are unchanged. Existing world ownership, publishing and rollback protections remain in effect.

## Suggested test

1. Open World Collections. Verify only occupied continents and zones (and intentionally created folders) are shown.
2. Expand a quest such as Whispers of Treason; verify its actors and linked items are listed beneath it. Open a quest chain and check the individual quests. Check a collection quest with existing bundle-of-wood item 13872 and published generated objects, and a quest with a gate portal.
3. In Kalimdor → Tanaris, expand the standalone Creatures branch and verify public guards and independently placed creatures. Check a public creature used by a quest can still be found in its real zone.
4. Select 10, 25 or 50 records and expand the tree. Verify both panel bottoms stay aligned on desktop. Collapse/expand, resize, refresh and verify persisted layout. Verify New collection at the bottom and create an empty project folder in a previously empty zone.
5. Open an existing leaf and use Edit/Manage. Confirm publishing and deleting remain in their original protected workflows. Check changing a quest's dependencies and refreshing changes its tree without modifying the world.
6. Check existing folders, exports and imports from Preview 1 still work as before.

Collection folders are not embedded in quest or creature export packages; portable campaign collections remain a future feature. Standalone game-object authoring remains deferred.

## Build validation

The local regression suite ran 338 tests: 288 passed and 50 skipped (PHP CLI, real browser executable, root-only checks, or unavailable dependencies). JavaScript syntax and the collection UI interaction harness passed. PHP CLI and a live AzerothCore realm are unavailable in the build workspace: the installer runs the expanded World Collections PHP fixture and PHP lint on the target before activation. Desktop visual behavior and live realm tests still require user verification. This is a private preview, not a production-certified deployment.
