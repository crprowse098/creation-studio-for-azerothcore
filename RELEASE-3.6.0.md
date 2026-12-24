# Creation Studio for AzerothCore — 3.6.0 Community Edition

Released December 24, 2026. This release promotes the maintainer-tested 3.6.0 Final Preview 2, bringing native quest navigation and collectible fields to the existing scene, creature, patrol and package tools. The original WotLK 3.3.5a (build 12340) client remains unmodified.

## What’s new

### Native quest map markers

- Place objective or turn-in points and custom search polygons on the native client world map.
- Zoom (up to 32×), pan, expand the map, see relevant quest NPC and objective spawn dots, search and select exact spawn GUIDs, paste in-game GPS coordinates, and drag marker handles.
- Save markers as drafts or revisions and publish through the existing ownership-checked workflow. Up to 16 native markers per quest, including collection polygons. Outdoor zones only; native POIs are not minimap pins, persistent player waypoints or dynamic tracking.

### Collection Fields

- Create a Collect Item quest and choose an existing item plus a collectible object appearance. Draw multiple polygons, place as many objects as desired within the supported limit (500 per quest), and set orientation, default or individual respawn time.
- Required count and placed-object count are independent; e.g. collect six items from 25 placements across three fields.
- Creation Studio creates its own public/shared collectible templates and spawns, quest-required loot and quest-specific eligibility conditions. Stock client loot highlighting, pickup and turn-in use the native mechanics. No new phase bit is allocated. Shared spawns may be temporarily depleted for other players.
- Each field generates a native objective search polygon automatically. Standard open interaction uses the verified Lock ID 43; an ownership-checked repair is available for earlier Test 3 layouts.
- Coordinates are validated against supported zones/terrain, not water, collisions, line of sight or pathfinding.

### Portable quests and creatures

- New collection-aware quest package format 6 preserves fields, appearances, positions, orientation, respawn rules and item references. Existing marker/quest package formats remain readable.
- Imported quests and creatures receive locally allocated IDs as needed; the quest, marker and collection references follow the destination IDs. Review dependencies, stage drafts/revisions and publish normally.
- Retains standalone custom creature/permanent world boss packages, permanent public spawns, patrols and chain export/import. New exports reference item definitions rather than including them; missing custom item definitions need to exist on the destination. Existing stock item IDs can display their original inventory icons. Custom item IDs may display a red question mark in the unmodified client.

### Refined Creature & Item Studio

- Dedicated creature-edit workspace with General, Combat & movement, Abilities & Combat AI, and Loot & Rewards tabs. Shared-template notices appear only for actual use; multiple uses require explicit confirmation on save and publication.
- Item Creator and Reference Browser prioritize compact, locally extracted icons, and offer optional 3D previews where supported.
- Find Existing Creature Abilities and shared creature/world boss combat editors show available spell icons, description, aura, cast time, cooldown, duration, range and resource cost from supported local DBC data. Complex tooltip tokens are left unresolved. These are baseline references, not a simulation of live spells; database overrides are identified and actual behavior may vary.
- Installer builds a read-only local asset index from existing extracted client assets and server DBC as available, with a private converted-icon cache. The case-insensitive resolver searches all matching icon directories, including when several capitalizations coexist. No game assets are downloaded or bundled for this feature.

### Maintenance and compatibility

- A separate reset-only uninstall recovery path supports deliberate clean world resets with stale Studio ownership records. Exact confirmation, clean-world checks and verified SQL backups are required. Ordinary uninstall protections remain. This does not delete the world, auth, character databases or shared client archives/assets. Never use it as a routine upgrade procedure.
- The two native quest POI tables receive only the scoped INSERT/UPDATE/DELETE privileges needed for this release. Existing backups, realm binding, least-privilege grants, dependency/ownership checks, and publishing protections remain.
- Standalone Game Object Studio creation and relocation are deferred. Existing objects and ownership records are preserved; the read-only Game Object reference catalog, quest object validation, Collection Fields and Map Markers remain available.
- Escort/defend quests and branching scenes remain future work.

## Installation and upgrade

Requires Debian 13 (x86-64), a compatible existing AzerothCore realm and MySQL 8.4. Maps/Complete profiles are needed for scene placement, collection and marker editors; supply your own original client archives. See [INSTALLATION.md](INSTALLATION.md) for the full prerequisites and wizard.

1. Export important custom content and take coordinated backups of both managed world and Studio databases. Keep the previous verified installer.
2. Download the installer archive and matching SHA-256 file from GitHub Releases. Place both in the same directory and verify/extract into a new directory:

   ```bash
   sha256sum -c creation-studio-for-azerothcore-3.6.0-community-edition.tar.gz.sha256
   tar -xzf creation-studio-for-azerothcore-3.6.0-community-edition.tar.gz
   cd creation-studio-installer
   ./install.sh
   ```

   Run as root on the server. Do not proceed if the checksum differs.
3. On an existing registered installation, choose **Upgrade installation** for a supported older version (e.g. 3.5.0), or **Repair installation** when already running 3.6.0. No uninstall or world reset is needed. Existing verified extraction is reused; the asset index is rebuilt. A fresh installation can extract your supplied client files into /opt/wotlk-assets.
4. Refresh the browser after maintenance. Stop worldserver and take backups before world publishing/import operations as instructed by Studio. Restart it after publication to test.

Do not roll back to marker-unaware or collection-unaware versions when those layouts/packages remain. The maintenance checks refuse unsupported rollback. Refer to the [historical 3.6.0 test notes](RELEASE-3.6.0-TEST.md) for recovery and repair details.

## Verification

The maintainer confirmed native marker placement and import, collection and turn-in, quest-chain and creature import, reset/uninstall and reinstallation; the final preview was approved for release. The final installer uses the tested Final Preview 2 code, with final-edition text, documentation and one legacy regression fixture dependency correction only (no gameplay changes). Local regression run: 266 tests, 224 passed, 36 skipped, six could not execute because PHP CLI is unavailable; no assertion failures. Public JavaScript, installer inline JavaScript and launcher shell syntax checks passed; the installer performs PHP lint and DB-free smoke checks on Debian before activation.

Creation Studio is an independent community project, not affiliated with Blizzard Entertainment or AzerothCore. Original Studio contributions are licensed under GPLv3; third-party assets and code retain their respective rights. The bundled banner artwork is the retained approved artwork with an updated version overlay in the application and installer; no new game material is bundled.
