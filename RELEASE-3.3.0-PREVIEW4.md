# Creation Studio for AzerothCore — Community Edition 3.3.0 Preview 4

**Development test build — December 21, 2026**

Built from the tested Preview 3 source. This preview adds four linked world-building tools while retaining the Preview 3 full quest editor, scene sidebar, phase-seed repair, and maintenance fixes. Uses the original WotLK 3.3.5a (build 12340) client; no client download, custom MPQ, executable patch or modified client DBC is required.

## New tools

### Quest Scene Director
- Add dialogue (say, yell, emote text), one-shot gestures (bow, wave, cheer, exclamation, question, laugh, point, salute), waits, leader-facing changes, and short participant movement.
- Reorder the timeline and see estimated credit/replay timing. The leader stays at its home to maintain the proximity trigger; another actor can move to the saved home of a selected actor, including its own home. Movements use native SmartAI pathfinding; allow at least six seconds after each move, with a return-home sequence before credit.
- Retains native quest event credit and the prior phase, eligibility, completion radius and revision workflow. Dialogue-only scenes compile to the same version 1 rows. New action timelines compile to version 2.
- Credit is based on final proximity, not continuous attendance or verified movement arrival. Keep all actors close on open, dry ground. Timings and gesture appearance need in-game validation.

### Objective Planner
In Quest Studio → Create/Edit Quest → Objectives, choose a gameplay recipe. Apply fills unused standard quest fields or enables the scene requirement; review, save, and publish using the usual workflow.

| Recipe | Implemented behavior |
| --- | --- |
| Explore, witness | Proximity-triggered scene event; place a dedicated actor, use a wait or dialogue sequence |
| Delivery | Provided item and matching turn-in item requirement |
| Interact, investigate | Negative quest object objective ID; multiple distinct objects can serve as clues |
| Rescue | Native interaction credit, e.g. opening a cage-like object; no freed NPC behavior |
| Defense | Normal creature kill objective, not a guarded-target check |
| Short actor route | Scene movement and event credit, not an actual player escort |
| Wait at a location | Timed wait steps, with final proximity credit only; not continuous survival |

Real player escort, protected-NPC defense, uninterrupted survival, rescue follow behavior and a triggered combat summons system are **not implemented** in this preview. These require separate runtime and failure-state handling.

### Game Object Studio
New sidebar section with search for existing same-type client appearances, a managed-object library, outdoor placement, and relocation.

- Decoration (type 5)
- Quest interaction (type 10): requires a saved unpublished Studio quest; after object publishing, configure the quest with negative object entry and count 1, and publish the quest before restarting the worldserver.
- Readable object (type 9): single page with custom text.
- Treasure chest (type 3): one existing item, quantity 1–20, five-minute shared respawn.
- Create template and spawn in one transaction with a reserved custom entry (900000–999999 in the separate object namespace), terrain height and existing display ID. Preserves full ownership snapshots in Studio's audit table. Relocation verifies the live managed template and spawn first.
- Shared phase 1, not individual player phasing; object models must exist in the original client. Maps/Complete profile required for creation and relocation. Terrain is not a collision/water/building validator.
- Template edits, object deletion, multi-page books, personal loot, portals and game-object 3D preview are deferred. Do not delete live rows manually without checking dependencies. Keep Studio ownership, or restore both matching database backups before a clean purge.

### Visual Quest Chain Designer
Under Quest Studio → Quest Chains & Publishing, choose saved unpublished drafts, load an existing sequence, move cards up/down, and remove cards from the selection. Save linear links, then load/select the sequence again and publish. Existing links outside the selected drafts and reward-next links are protected; no branching. Published chains are not rewritten by this designer.

## Installation / upgrade
1. Stop the managed worldserver when doing live content changes; take a world backup and a separate Studio database backup before upgrade/testing. Keep them together.
2. Verify SHA-256 and extract into a new empty directory. Do not overwrite the installed application files.
3. Run `sudo ./install.sh` from the extracted `creation-studio-installer` directory; use the established SSH tunnel and private installer URL.
4. Use Maintenance Center → Upgrade for an existing Preview 3 installation. No database recreation is needed for an ordinary upgrade. Fresh installation is also supported on a verified compatible realm.
5. Preview 4 adds narrowly scoped transactional writes to the selected realm's gameobject_template, gameobject, page_text and gameobject_loot_template tables. No auth/characters database write grants or new Studio table are required. Upgrade validates InnoDB and retains old-version grant compatibility.
6. Keep the preserve/uninstall workflow when publishing experiments. Purge blocks while managed live object or scene content exists. Application-only rollback to Preview 3 or earlier is intentionally blocked; restore matching backups instead.

## Suggested test sequence
Use a disposable realm or restorable backup, not a production realm.

1. Upgrade from Preview 3. Log in, verify Preview 4, confirm old conversation quest opens and published reward/story editing, Scene & Placement sidebar, and existing scene replay remain working.
2. Make two or three fresh dedicated no-loot/no-script actors. Save an unpublished quest and set a scene requirement. Place actors within 12 yards of one another. Add a leader line, participant salute, 3-second wait, participant movement to the leader home, then delay at least 6 seconds before the next line. Set an activation range of 10–15 yards and completion range 20–25 yards. Save, publish and restart. Observe animation, walking, return, credit and turn-in. Move away and test final-range behavior. Revise the timeline, save and publish changes with worldserver stopped.
3. Save a second quest draft. In Game Object Studio search a type 10 appearance, create a new named quest interaction bound to that draft, choose a dry outdoor point. Confirm its entry and GUID. In the quest Objectives tab use the planner → Interact, enter the positive object ID and apply. Verify the underlying negative entry/count 1, publish quest, restart, accept and interact; confirm quest credit and turn-in. Try the same object without the quest; confirm no credit.
4. Create and test a decoration, readable page, and simple chest separately. Inspect placement and loot; relocate a managed object after stopping the server and backing up. Ensure a foreign or externally edited object is not overwritten.
5. Create three saved quests. In Quest Chains & Publishing add them, reorder them, and save links. Reload the chain and check previous/next IDs in the form. Publish the linked drafts after backups. Complete them in game and verify ordering. Test rejection of an external chain link.
6. Re-run installer upgrade/repair and preserve/remove/restore as appropriate. For a clean slate, restore the matching clean world backup and then safely remove/purge the Studio database if desired.

## Validation
179 prior regression tests plus 3 new focused tests were run using PHP 8.4 CLI and Node syntax checks: 182 tests, 178 passed, 4 skipped. Includes Preview 3 → Preview 4 grant differences, old conversation compile/revision behavior, new gesture/movement/wait compilation, native object data field generation, chain reordering and protection against external draft links. PHP and JavaScript syntax checks passed. No live AzerothCore / MySQL realm or 3.3.5a game client was available in this build environment; actual object interaction, animation/pathfinding, quest credit, installation and uninstall remain user acceptance tests.

Technical references: [AzerothCore SmartAI](https://www.azerothcore.org/wiki/smart_scripts), [gameobject_template](https://www.azerothcore.org/wiki/gameobject_template), [gameobject](https://www.azerothcore.org/wiki/gameobject), [page_text](https://www.azerothcore.org/wiki/page_text), [loot_template](https://www.azerothcore.org/wiki/loot_template).

Original Creation Studio contributions © Christopher R. Prowse; GPL-3.0-only with attribution. See LICENSE, NOTICE and THIRD-PARTY-NOTICES.txt.
