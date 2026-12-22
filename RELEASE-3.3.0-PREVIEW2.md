# Creation Studio for AzerothCore — 3.3.0 Preview 2
Community Edition · Witness Conversation testing update

## What's new

Preview 1's conversation scene ran successfully in Christopher's Maelstrom test realm: the three dedicated actors appeared, delivered dialogue and awarded the native event objective, enabling quest turn-in without a kill. Preview 2 incorporates the corrections discovered during that test and adds an editable published-scene workflow.

- Fix discovery helper load order (`cdInt`) for creature management.
- Explain the exact actor eligibility failure, including inherited gold or loot; retain entered dialogue when a save fails.
- Make pending creature revisions explicit when deletion is blocked.
- Automatically provision the previously tested server-side phase template when absent on a compatible realm. No manual phase seed SQL should be necessary on a fresh realm.
- Separate activation (start) and completion (credit) radii. New scenes default to 15 and 25 yards.
- Edit published storyline, quest title, objective summary, completion directions, NPC progress and reward dialogue.
- Edit published conversation text, leader, speaker, timing, channel, objective text and radii. Relocate the entire scene with existing relative spacing, or reposition and face individual participants.
- Save changes as a revision; publish or discard them independently of the live quest. Publishing verifies the original managed world rows and preserves the quest ID, creature entries, GUIDs and phase.
- Retain the previous release's installers, realm selection, maintenance safeguards, creator features and local asset support. Restore historical documentation and CI configuration.

## Installation / upgrade

This is a testing preview; use a backed-up test realm. Extract the archive in a new directory and run `sudo ./install.sh` from the extracted installer. The installer wizard will print its SSH-tunnel/local access URL. Choose Maps or Complete for scene placement. Select your intended realm; do not change another realm. The application and installer banners retain version 3.3.0 artwork; the interface identifies Preview 2.

For an existing correctly registered Preview 1, **Maintenance Center → Upgrade installation** is supported and preserves managed quest data and assets. Back up both the world and Studio databases and the installed application before upgrading. No schema migration or client changes are required. The older application-only downgrade is blocked; use coordinated pre-upgrade snapshots if a downgrade is necessary.

If deliberately starting over, stop the managed worldserver, take and verify backups (including characters if resetting your test character progress), and use the registered application's Maintenance Center to uninstall **before** replacing its world database. Verify the selected realm and uninstall result. Preserve your existing WotLK assets, client archives and matching extraction checkpoint. Then restore/recreate only the intended test world database with the correct core schema and updates. A reset is not required for upgrading. Do not reuse an old Studio placement/audit database against a newly reset world. Existing character quest status also needs care if you reuse numerical quest IDs on a reset world.

## Test a new Witness Conversation quest

1. Create three dedicated fresh copies: Commander, Messenger and Listener. Use the appearances you prefer, but set rank to non-boss, NPC services off, AI/scripts absent, loot IDs empty and minimum/maximum gold to zero. Ensure there are no other spawns, pending edits or quest-role references. The creatures are published as templates first; that does not spawn them.
2. Create a quest, choose Witness Conversation, and enter the title, summary, story, quest giver, turn-in NPC and rewards. Save the quest draft. Do not add the speakers as kill targets.
3. Open Encounters & Placement. Start in Elwynn Forest; place the leader in an unobstructed outdoor location and save it. Place the other actors using relative positions (for example, +3 X / 0 Y and 0 X / +3 Y). Keep every participant within 12 yards of the leader.
4. In Quest Scene Builder, set the scene name, objective, leader, activation radius (15 yards recommended) and completion radius (25 yards recommended). Add the spoken lines in order; choose actor and Say/Yell/Emote. The first delay can be 0 and later lines use delays relative to the previous line (1–30 seconds).
5. Confirm the dedicated actors and save the conversation. Stop the managed worldserver and back up both databases. Publish the quest, then restart the worldserver.
6. With a normal test character, accept the quest, approach the actors and listen. The event is credited three seconds after the final line if the character is eligible and within the completion radius. The scene is not a kill objective; all other quest requirements still apply.
7. Verify ordinary players remain visible, no scene actors are visible before acceptance, the actors do not attack, and the quest becomes ready for turn-in. For repeated development tests, abandon/reaccept using a disposable character rather than completing a one-time quest.

## Edit a published scene

From the Quest Dashboard, locate the published conversation quest and select Edit. The storyline editor allows changes to the text fields. Save storyline changes. Open Encounters & Placement to edit the dialogue and scene settings.

To move a scene, select the whole scene or an individual participant, click the new point on the original zone's map (or enter GPS X/Y), review the terrain height, and save relocation. The whole-scene option preserves horizontal offsets. For an individual participant, an optional facing in degrees can also be saved. Leave the original zone and map unchanged.

All edits remain staged together until **Publish Changes** on the Quest Dashboard. Stop the worldserver, verify backups of both databases, acknowledge that active player progress can be affected, and publish. Restart the worldserver to load changes. **Discard Changes** removes unpublished revisions only; the current live version remains. On ownership conflict (such as prior manual SQL edits to actor coordinates or scripts), the revision fails safely instead of replacing divergent data.

## Phase initialization

During an authorized offline encounter publication, Creation Studio reads its installed copy of the realm's unchanged DBC files, verifies reserved spell IDs and phase masks, and checks the expected instant/self-range/infinite-duration entries. If seed 110000 is absent and there is no collision or orphan binding, it inserts the validated server-side phase-aura row (`Effect_1=6`, `EffectAura_1=261`, `EffectMiscValue_1=65537`). It allocates a separate spell and unused phase for each quest. Existing incompatible seed rows are not overwritten; the entire publication transaction fails with a diagnostic. The installer itself does not add a seed or write to client DBCs.

## Current limits

- Native unmodified WotLK 3.3.5a clients only; no custom client patch, MPQ, DBC or executable.
- One shared outdoor scene per quest, not a private player instance. The activation requires eligible quest status and line of sight. The final credit checks eligible nearby players at that moment, not continuous listening. A late arrival could receive credit.
- Text bubbles depend on stock client and worldserver chat range. Activation and completion radii are not chat-distance overrides.
- Published actor membership, maps/zones, phase, NPC assignments, required objectives, reward values and quest chain mechanics remain fixed. The published-scene editor intentionally does not remove a scene or its actors. Published combat encounters retain their previous editing restrictions.
- Maps provide terrain-height and zone validation, not complete water/building/collision validation. Inspect the target location in game. Start with Elwynn; other outdoor zones are experimental.
- Existing players' quest progress is not reset by publishing a revision. Coordinate test character state and backups before editing active quests.

## Verification

Preview 1 was tested in game by Christopher on Maelstrom. Preview 2 was tested with PHP 8.4 syntax validation, JavaScript syntax checks and automated synthetic fixtures for phase seed provisioning and collision detection, scene compilation, revision staging/ownership, GUID preservation, dialogue edits, storyline edits, and relocation. The regression suite ran 175 tests: 171 passed and four root-only permission/backup tests were skipped. All 20 public PHP files passed PHP 8.4 syntax checks; bundled JavaScript and the embedded placement script passed Node syntax checks. The new preview was not run against a real MySQL/AzerothCore server in this build environment. Browser interaction and multi-player gameplay still require live testing on your test realm. See the prior [Preview 1 notes](RELEASE-3.3.0-PREVIEW1.md) for the original full runtime contract and in-game checklist; Preview 2 supersedes its manual-seed and no-published-edit limitations.
