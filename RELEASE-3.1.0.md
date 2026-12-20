# Creation Studio 3.1.0 — Community Edition

Version 3.1.0 introduces the shared **Abilities & Combat AI** editor in Creature Studio and World Boss Manager (World Boss Manager requires Maps or Complete). It creates original database-driven combat rules, not copies of existing raid scripts. No client or C++ core modifications.

This release also aligns the spell search field and button in both studios and uses the existing Creature Studio side-by-side 480 px 3D preview layout in World Boss Manager, with visual-only display selection, fullscreen and an empty state. The layout changes do not alter publishing.

## Find Existing Creature Abilities

Under Reference Browser > Browse Creatures, select any creature and use **Find Existing Creature Abilities**, or use the new sidebar shortcut directly below Browse Creatures. It automatically loads linked spells when a creature is selected. Filter by spell name or ID and copy the desired ID into either combat editor.

The read-only lookup uses the managed realm’s creature template spell slots and direct template/spawn SmartAI spell actions, and resolves names against the server Spell.dbc and world spell_dbc overrides. During fresh install or maintenance repair, a best-effort local C++ source index is generated from named spell references within script classes. It exports only IDs and script names, not source code, and requires no changes to the game client, core, database schema, or privileges. C++ references may not be actual casts; indirect dynamic calls, linked action lists and source outside the ordinary core script directory are not resolved. Missing source does not prevent installation. For the upstream Lich King script, 72762 is identified as the Defile cast; a small upstream reference list is available if local source cannot be resolved.

Test: select the actual ICC Lich King creature that has the boss_the_lich_king script and filter for Defile or 72762. Also try a creature known to have SmartAI. Compare sources and spell names, and confirm the app's existing preview and combat editor still work. A lookup alone never copies or publishes AI.

## Creature reference layout

The shared creature reference panel now places the existing interactive 3D preview immediately below the creature name, ahead of the six compact creature facts and linked-spell results. The facts use three columns on wider screens and two on narrow screens, with the entry ID copy button alongside the entry. The model selector, viewer controls, linked spells, filtering and spell ID copying are preserved. Creatures without a display model show an unobtrusive notice. Item and game-object layouts are unchanged. No database or publishing changes.

## Creature Spawn Explorer

Open Reference Browser > Creature Spawn Explorer. Requires the Maps or Complete profile; Complete provides the interactive 3D preview. Existing client-extracted zone maps are reused. No new artwork or client data is shipped.

- Select continent, named zone, area, level range, a name or entry ID, and reaction marker filters. The map shows database spawn positions, with zoom, drag-to-pan, and numbered clusters. At maximum zoom, select individual spawn GUIDs from the cluster list. Hover on an individual marker for name, entry and estimated faction reaction; click for the detail panel and large 480px model viewer.
- Existing spawn coordinates are converted using the current map manifest. Known zone and child-area IDs are used within map bounds; unclassified spawns are included when both IDs are zero. Map boundaries are rectangular and do not establish exact geographic borders. Dynamic spawns, movement and phase visibility are not simulated. Purple marks the reserved custom ID range, not verified ownership. Reaction estimates come from DBC template faction masks and are not player-specific.
- Creature details show spawn GUID, level, rank, zone-bounds spawn count, filtered count, area, respawn, masks, money and possible direct/referenced loot. Reference traversal is bounded (25 tables, 5 levels, 300 displayed rows), and repeated references are collapsed. Raw loot row chances and quantities are shown, not effective drop probabilities; groups, references, loot conditions/rates, scripts and quest eligibility affect actual loot. Ability lookup is on demand.
- From Quest Studio > Objectives > Browse creature spawns, the explorer opens inside an in-page dialog. Use as quest objective fills the first unused creature objective slot with the entry and default quantity 1. No existing objective is overwritten, no automatic draft save occurs, and quest credit is template-wide, not restricted to the clicked spawn. In the standalone explorer, Use as objective in new quest opens a new editor with the selected entry prefilled. Existing Encounters & Placement remains the supported tool for placing custom creatures.
- The explorer uses authenticated, read-only queries, the existing realm-aware database connection, and does not require any additional database grants or schema changes. Marker results are capped at 20,000 per zone and the status reports truncation. All existing publication safeguards remain unchanged.

### Test the explorer

1. Open a known outdoor zone such as Elwynn Forest or Stranglethorn Vale. Check markers against known in-game spawn locations, zoom/pan, select individual markers and test cluster expansion.
2. Filter by area, level, name/entry and factions. Check that the same creature's spawns highlight when selected and that the filtered and zone counts are clearly differentiated. Try a non-default phase and a custom spawn.
3. Click individual spawns and a creature with referenced loot. Check the displayed ID, level, respawn, money, item names, quest-required flag and raw row chances against your realm database; test the ability lookup. Choose a different display model if available and try animation/fullscreen. Maps-only should show an unavailable-viewer message without breaking discovery.
4. In a new or existing quest, open Objectives > Browse creature spawns and select a creature. Verify that the chosen entry and quantity 1 are inserted in the first unused slot without losing unsaved fields. Try a duplicate and all four slots occupied; no existing values should change. Save only when ready and use the existing publishing workflow.
5. Test the standalone new-quest button and Standard profile's unavailable message. Verify correct realm selection and no unintended world writes.

Reference: https://www.azerothcore.org/wiki/loot_template.

## Shared Loot & Rewards

Creature Studio (create and edit) and World Boss Manager now share the same loot editor. Search the managed world's item catalog by name or entry ID, see its quality and item level, and add an item with optional icon preview (client assets required). Set a copper range and up to 100 independent item drops with chance, minimum and maximum quantity, and the **Quest required** checkbox. Normal loot remains available subject to normal game loot rules; quest-required loot is filtered by AzerothCore for players who need the item. The creature itself remains visible to everyone. Existing creature appearance does not copy original loot.

For a collection quest, add the selected item's exact ID and required quantity to the quest's collection objectives. The loot checkbox sets the world database's QuestRequired flag; a kill-only objective does not make a collection item eligible. No client modifications or extra database schema are needed. External, shared or independently modified loot tables are protected rather than overwritten. Loot changes on an existing custom creature are saved as a pending revision and activated with Publish Changes. Studio-owned loot is included in duplicate, export and deletion/restore workflows.

### Test loot

1. Create a new creature and add one ordinary item at 100% chance, quantity 1, and a different quest collection item at 100% chance, quantity 1, with Quest required checked. Optionally set money to 10000 copper.
2. Create a quest with the second item's exact ID as a required collection objective. Place the new creature via Encounters & Placement and publish the quest and placement following the offline/backup instructions.
3. Restart worldserver. Test separately on a character without the quest and an eligible character who needs the item; confirm ordinary loot and money are available under normal loot rules, and the quest item is only available to the eligible character. Verify again after the character has collected enough items. Actual chances depend on server rates and game loot rules.
4. Edit the creature, change the quantities or flag, save and publish; revisit the editor to verify persisted values. Repeat with a test world boss. Test duplicate, export and deletion/restore on an unused test creature. Do not use a production database for initial tests.

## Installation and updating
1. Take a VM snapshot or independent backups of the Studio and managed world databases before testing. Keep the existing installation and extracted assets.
2. Extract the archive into a separate directory, then run `bash install.sh` as root and open the private installer URL through the SSH tunnel.
3. For an existing registered 3.1.0 deployment use **Repair** in the Maintenance Center. For registered 3.0.0 use **Upgrade**, or run `/usr/bin/python3 apply-patch.py` as root from this directory. Follow the confirmation prompt. Do not uninstall or manually change grants.
4. Maintenance creates a protected application and Studio SQL backup, lints PHP on the target and grants scoped writes on the managed world's `smart_scripts` and `creature_text` tables. The metadata records compatibility revision 2 separately from version 3.1.0. The loot compatibility marker also prevents rollback to older builds that cannot safely manage quest-required and creature loot. Intentional downgrade requires a coordinated application and database snapshot restore.
5. Refresh the browser after installation. The banner identifies Community Edition v3.1.0.

## Test combat
- Creature Studio > Create Creature: select an appearance and configure the new creature's abilities before creating the template.
- Creature Studio > Creature Dashboard: Edit a custom creature, save changes as a pending revision, then Publish Changes to activate. Duplicate copies Studio-owned AI; export includes its owned script/dialogue rows. Removal and restore preserve Studio's ownership safeguards. Shared template changes affect every spawn of that template.
- World Boss Manager > Create World Boss or edit a Studio-owned boss: choose the Abilities & Combat AI tab. Draft and publishing workflows are unchanged.
- Add up to 20 actions: spells (search local server Spell.dbc or world spell_dbc overrides, or enter ID), direct summons (existing normal non-scripted creature entry below 900000, enemy target, 5–120 second despawn), or original combat dialogue (say/yell). Set chance 1–100%, an on-aggro or health-threshold trigger, or repeating combat timer when supported. Summons are limited to one-time triggers to avoid uncontrolled spawning. Dialogue repeat interval has a 10-second minimum.
- Test with a compatible damage spell at 5 seconds, repeating every 15 seconds; a summon at 50% health; and an original yell when combat begins. Set each chance to 100% for initial tests. Normal casts obey spell requirements; triggered casts bypass normal cast time and resource costs. These are independent events, not chained or scripted raid phases.
- Stop the managed worldserver and back up its world database before publishing. Restart it and test in a controlled area. Examine server logs for SmartAI issues; verify combat reset and deletion/restore behavior. Some spells depend on their original instance or a C++ script and may not work outdoors.
- Existing combat scripts, spawn-specific AI, and dialogue not owned by Studio are protected. If they are detected, changes are refused. Purging Studio is blocked while registered creatures/bosses have live managed AI. Uninstall with database preservation remains supported.

## Verification
Final-package local suite: 164 tests; 145 passed, 13 skipped, and 6 errors caused by the environment lacking PHP CLI. New reference layout checks passed for ordering, responsive styles, model selection, missing models, copy and spell filtering. Explorer checks passed for map coordinate conversion, clustering, filters, quest slot protection, authenticated read-only wiring, and JavaScript syntax. New PHP syntax and scope/faction check skipped because PHP is unavailable. A live MySQL/Apache installation, browser rendering and in-game behavior are not verified in this environment. Validate on a Debian test VM before public release.

References: https://www.azerothcore.org/wiki/smart_scripts and https://www.azerothcore.org/wiki/creature_text.

Creature reference documentation: https://www.azerothcore.org/wiki/creature_template_spell and https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/scripts/Northrend/IcecrownCitadel/boss_the_lich_king.cpp.
