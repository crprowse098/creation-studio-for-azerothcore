# Creation Studio for AzerothCore — Community Edition 3.3.0 Preview 4.2

**Mounted Actors & Scene Choreography — development preview — December 21, 2026**

This preview extends the already-tested Preview 4.1 humanoid rendering release with an optional Advanced Scripted Scene mode in Quest Scene Director. It keeps the original Witness Conversation compiler, viewer bundle, quest and creature editors, map placement, rewards, database schema, realm identity, and publishing grant scope. No game assets, client patch, custom MPQ, DBC modification, executable modification or new player downloads are included.

## New features

- **Advanced Scripted Scene:** choose the stationary scene controller (for example, the Listener). All actors are dedicated Studio creatures in the same outdoor zone, within 50 yards of the controller, phased to the quest as before.
- **Mount configuration:** choose a local native mount display per scene rider and whether the rider starts mounted. The catalogue is derived from the installed server Spell.dbc, display/model DBCs and existing world creature models; an appearance link opens the read-only discovery browser. This is scene-specific, not a global Creature Studio mount editor, and the link previews the mount alone rather than rider and mount together. Choose a ground mount such as a horse; flying mounts do not grant flight in this mode.
- **Timeline actions:** Speak, gesture, wait, controller faces actor, mount, dismount, walk, run, ride to waypoint, ride together, ride away and disappear, ride away together and disappear. Route points can use the selected placement map point or precise world X/Y; the server calculates Z using the installed maps. A route may have multiple 2–40-yard legs. Dashed gold lines show route legs on the placement map as they are entered.
- **Arrival barriers:** movement steps split the controller's timed action lists. Native SmartAI movement-inform events for unique point IDs notify the controller; paired routes require both arrival signals. Later dialogue and quest credit wait for the correct continuation list. The core's completion signal is not a separate collision/path endpoint test; verify actual position and travel in game. Paired movement is dispatched in adjacent server updates, not guaranteed frame-perfect synchronization.
- **Bounded failure recovery:** one active shared scene per controller; a 240-second active-update watchdog resets actors without awarding credit if a continuation never arrives. The cooldown is 25 seconds. Departure hides the riders, rather than deleting the spawn; they are restored at their original home locations when the next eligible player starts the scene, or after a realm/grid reload. On timeout, riders are restored before the next attempt.
- **Native surviving turn-in actor:** select “Use the controller as this quest’s turn-in NPC.” On publishing, the controller receives only the native quest-giver flag, and this quest's creature_questender row points to it. Native per-player quest status governs eligibility. The NPC can display an incomplete (gray) question mark before the objective; completed players can turn in and receive normal configured rewards. The flag is not toggled globally during other players' playbacks. The quest phase persists through objective completion until reward/abandonment, as in earlier scenes.
- **Editing:** use the existing published revision workflow for dialogue, delays, routes, mount selections, ordinary quest/reward fields, radii, and supported same-zone relocations. Published mode and turn-in role are fixed; use a new quest for a different role or mode. Whole-scene/controller relocations translate route points and recheck terrain, while moving other actors revalidates travel distances. Published actor counts, actor replacement and deletion remain unsupported.
- **Safety:** no additional world table write privileges or character/auth writes. Dedicated actor checks, transaction, managed realm, source row ownership, explicit stopped-worldserver and backup confirmations remain in place. Publishing does not modify original creature/model/quest data except existing explicitly authorized quest-giver flags, as with other Studio quests. Preview 4.1 is upgrade-compatible; older application-only rollback is blocked after 4.2 because the old compiler cannot safely manage the new payload and native turn-in role. Restore matching application, Studio and world snapshots together if a downgrade is necessary.

## Upgrade existing Preview 4.1 (recommended)

Keep a known-good database and application backup; no fresh realm, database reset, uninstall or asset extraction is necessary. Stop the managed worldserver and take matching world and Studio backups before any scene publication. Upgrade the app through the usual private installer and Maintenance Center.

From the directory containing the downloaded archive and checksum:

```bash
sha256sum -c creation-studio-for-azerothcore-3.3.0-preview4.2-community-edition.tar.gz.sha256
sudo mkdir -p /opt/creation-studio-3.3.0-preview4.2
sudo tar -xzf creation-studio-for-azerothcore-3.3.0-preview4.2-community-edition.tar.gz -C /opt/creation-studio-3.3.0-preview4.2
cd /opt/creation-studio-3.3.0-preview4.2/creation-studio-installer
php tests/fixtures/mounted_scene_smoke.php
sudo ./install.sh
```

The smoke test must report “Mounted scene compiler smoke test passed.” It uses synthetic fixture data with no DB or licensed game assets, and is also mandatory in the fresh install and upgrade/repair paths. If it fails, do not proceed; preserve the exact error for diagnosis. Select your existing managed Maelstrom realm → Maintenance Center → Upgrade. Reopen the application and hard reload the browser. Sidebar and installer should report 3.3.0-preview4.2; existing release artwork continues to say v3.3.0.

## Acceptance test: Secrets at Sundown

Create a **new draft quest** rather than converting your published Witness Conversation:

1. In Creature Studio create three fresh, dedicated non-boss creatures (Commander, Messenger, Listener), without loot IDs, gold, combat scripts, NPC services, or existing spawns. Don't reuse the actors already published to another quest. In Quest Studio create Secrets at Sundown with ordinary quest giver (e.g. Marshal Dughan, entry 240 if your realm uses that entry); leave the initial turn-in there as a placeholder. Save the quest.
2. In Scene & Placement place the Listener at a safe, flat meeting site; Commander 3 yards away; Messenger about 25 yards away on clear dry ground. Use in-game .gps to verify if necessary. These are **relative distances**, not specific world coordinates. Choose a **Maps or Complete** install.
3. At Scene Director choose **Advanced Scripted Scene**. Select Listener as stationary controller; set activation 15, completion 25; select **Use the controller as this quest's turn-in NPC**. Assign a native horse mount to Commander and Messenger; check Starts mounted only for Messenger. Select Scene name and objective text. The listener must be unmounted.
4. Build this timeline. Choose the arrival point near the meeting (2–5 yards clear of both actors) and two distinct departure destinations on an unobstructed route, each within 50 yards of the Listener and 2–40 yards from that rider's last position. If needed insert intermediate Ride steps before the paired departure. Use the map's selected-point button in a step, or enter world X/Y manually.

| Step | Actor | Delay seconds | Action / text |
|---|---|---:|---|
| 1 | Commander | 0 | Speak: Our messenger is late. We need that information. |
| 2 | Listener | 3 | Speak: I think I hear him now. |
| 3 | Messenger | 2 | Ride to waypoint near the meeting. |
| 4 | Messenger | 1 | Dismount. |
| 5 | Messenger | 2 | Speak: I have all the information we need to break in. |
| 6 | Commander | 3 | Speak: Perfect. We meet at the east church at sundown. |
| 7 | Commander | 2 | Mount. |
| 8 | Messenger | 1 | Mount. |
| 9 | Commander + Messenger | 2 | Ride away together and disappear. Set two separate endpoints. |

5. Confirm dedicated actors and save the scene. Edit the quest again and verify the Turn-in NPC is the Listener. In Storyline, enter generic progress dialogue and the double-agent reveal in **Reward dialogue**, e.g. “Easy, friend. I know you were listening. Marshal Dughan sent me undercover. Take this sealed note to him in Goldshire before sundown.” In Item Studio create a sealed note using a suitable existing appearance and no inherited links or abilities; add the custom item as guaranteed reward quantity 1 on the first quest. Save.
6. Publish the quest using the existing backup/stop confirmation. Restart worldserver. Accept the quest with a normal player. Observe the messenger approach, stop, dismount, exchange words, then both riders mount and leave; check both departures finish before completion credit. Turn in at the Listener, read the reveal, and receive the note. No artificial kills are needed.
7. Optional follow-up: create a separate report/delivery quest **Before the Bells Toll**, set Marshal Dughan as the destination and require the sealed note, link via Previous quest ID. For an item-starting continuation, test the existing Item Studio “Starts quest” field against that published follow-up; the first quest does not automatically configure or accept the next quest. A regular quest offered by Marshal is also supported. Do not use the disappearing phased Listener as the next quest's permanent starter.
8. Repeat with two players sharing the quest: confirm there is only one playback, no credit before last arrival, and incomplete or unrelated players cannot turn in. The shared phase is **not a private per-player instance**. Later arrivals within the completion radius may receive credit without witnessing every line. Keep the controller within speech bubble range. Abandon/reaccept before handing in to test the draft again. Stop/restart server after published revision and verify edited dialogue, rewards and route.
9. Try an obstructed route, on a disposable test quest: if the core fails to report arrival, the watchdog should recover without credit after four minutes of active updates; some partial-path completions can still signal arrival, so inspect in-game coordinates. Test rider departure and replay after cooldown. The precise native action support and pathfinding depend on the local AzerothCore revision. Don't publish as production content until the acceptance tests pass.

## Validation and limitations

- Local validation: Python regression suite collected 188 tests; 159 passed, 23 skipped, and 6 could not execute because PHP CLI is absent from the current build workspace. There were no other test failures. Node syntax checks for scene editor, placement and installer JavaScript passed; installer shell syntax and PHP structural punctuation checks passed. Structural punctuation is **not** a PHP syntax/runtime check.
- The existing verified Preview 4.1 viewer bundle is carried over unchanged; no new renderer build or game artwork is included.
- Actual PHP syntax/compile tests, live MySQL transaction, AzerothCore SmartAI execution, actual mount appearance, quest turn-in, multiplayer behavior and installed upgrade are **not yet verified in this build environment**. The installer tests the compiler on the target Debian server and lints staged PHP, but those tests do not substitute for your live realm acceptance test.
- Terrain height is not a building, liquid, collision or navmesh validation. This is a short outdoor choreography preview, not a fully private instanced cutscene, escort system, general mount editor or limitless waypoint system.

Native references: [AzerothCore SmartAI documentation](https://www.azerothcore.org/wiki/smart_scripts), [SmartScript implementation](https://www.azerothcore.org/doxygen/d0/d1f/classSmartScript.html), [Creature addon](https://www.azerothcore.org/wiki/creature_addon).

Original Creation Studio contributions © Christopher R. Prowse; GPL-3.0-only with attribution. Bundled third-party viewer retains its MIT licensing. See LICENSE, NOTICE, and THIRD-PARTY-NOTICES.txt.
