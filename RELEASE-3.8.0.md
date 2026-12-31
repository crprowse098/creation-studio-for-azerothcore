# Creation Studio for AzerothCore v3.8.0 — Community Edition

**World Collections & Vendor Improvements**

Creation Studio 3.8.0 makes it easier to manage a growing custom world. Organize your creations by geography and project, quickly inspect quest dependencies, and manage NPC vendor inventories with richer local item information.

## What's new

### World Collections
- Browse creations by continent, occupied zone, and named project or campaign.
- Expand quests and connected quest chains to see associated creatures, items, objects, and other supported dependencies.
- Category counts, fantasy icons, and a compact tree with framing only at the continent level.
- Collapsible, resizable collections pane aligned with the content workspace.
- Search, filter, sort, and paginate individual records in the center workspace. Existing editors and dashboard publication workflows remain available.
- Organization is Studio-only; it does not change creature spawns, quest relationships, or player progress.

### Vendor Studio and item details
- Configurable search limit, default 150, or select **All**. Search results are fetched in bounded batches and displayed in pages.
- Remembered search preferences, multi-page selection, duplicate protection, and a warning before exceeding AzerothCore's native 150 distinct-item vendor capacity.
- Hover over or focus item icons for local item details, including available stats, requirements, sockets, effects, and prices. Tooltips are available across vendors and supported reference/loot editors.
- Permanent fix for NPC service form saves, including mount vendors. Existing form recovery and validation are retained.

### Interface refinements
- Original Creation Studio title artwork on the main dashboard, with the approved fantasy login/installer design retained.
- Less visual repetition on secondary dashboards, compact collection hierarchy, and consistent fantasy icons.

### Preserved functionality
Portal Studio, native quest map markers, collection fields, creatures and public patrols, world bosses, NPC services, quest and creature package sharing, and guarded dashboard publication remain available.

### Deferred feature
Standalone Game Object Studio (decorations and treasure chests) is not enabled in this public release. Its experimental code, preview drafts, published world rows, ownership records and ID reservations are preserved for future development. The Reference Browser, quest-owned collection objects and portals are unaffected.

## Installation and compatibility

- Debian 13, AzerothCore WotLK 3.3.5a (build 12340).
- Server-side only; no client patches, modified MPQs, custom DBCs, or player downloads.
- No new world database schema changes, publishing privileges, or package format changes from 3.7.0.
- Back up your world and Studio databases. For existing 3.7.0 installs, select **Upgrade installation**. If testing a 3.8.0 preview, select **Repair installation**. No uninstall or world reset is required.
- For fresh installations, verify the checksum, extract the installer and run `install.sh` as root. See [INSTALLATION.md](INSTALLATION.md).
- Stop the managed worldserver and back up the databases before publishing live changes.

## Release files

- `creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz`
- `creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz.sha256`

Verify on Linux with `sha256sum -c creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz.sha256`.

Created and maintained by Christopher R. Prowse.
