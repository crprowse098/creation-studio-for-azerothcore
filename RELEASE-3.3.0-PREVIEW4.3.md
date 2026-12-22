# Creation Studio for AzerothCore — Community Edition 3.3.0 Preview 4.3

**Local Scene Maps & Precise Choreography — December 21, 2026**

This development preview builds on the successfully realm-tested Preview 4.2 mounted scene engine. The focus is the authoring experience: eliminate guesswork when choosing a meeting point, rider staging location, and movement waypoints. The existing game scripts, database schema, installed assets, realm identification and publishing permission model are unchanged. This release does not require a game client modification or a fresh Studio install.

## What changed

- **Local actor placement map:** after placing the first actor using the zone map, select an existing actor as the reference under Precise actor placement. The local map has a 10-yard grid and a 50-yard reference boundary. Click to fill a position through the existing terrain lookup; review the X/Y/Z result before saving the placement. Existing numeric offsets and the zone map remain available. Saved scene placements remain locked; published relocation continues through the existing relocation workflow.
- **Controller-centered Scene Director map:** Advanced Scripted Scene displays actor homes and all entered route legs on an equal-scale world-coordinate grid, with optional orientation imagery from the locally installed zone map. It automatically centers on the selected stationary controller.
- **Live measurement:** the 15/25-yard default activation/completion circles track the entered radius values. A dashed 50-yard boundary represents the scene area; a selected movement step also shows a projected 40-yard reach around that rider's previous location. Moving the pointer reports both horizontal distances. The map displays the actor and route identity, not arbitrary world-map pixel counts.
- **Click or drag destinations:** select a timeline destination using the dropdown above the local map or the Pick on local map button beside a step. Click to fill world X/Y, or drag an existing marker. Paired rider endpoints can be chosen independently. All updates remain form edits until Save scene. Published edits still stage a revision and require Publish Changes.
- **Range checks:** missing points, overlong/too-short legs, actors in the wrong zone, invalid stationary/departed actor movements, and overlapping paired endpoints are called out. Locations outside the 50-yard boundary or zone map cannot be chosen from the local map. Exact 3-D range and terrain remain verified by the existing publishing path.
- **Split long leg:** an explicit button subdivides overlong horizontal movement legs into shorter segments, with a target maximum horizontal size of 35 yards. For a paired departure, inserted steps use Ride together; only the original final step departs. The final authored endpoints and sequence are retained. The button refuses unsafe or incomplete splits, including splits that would exceed the 24-step/240-second limits. Review each inserted point in-game; the tool does not guarantee clear paths or collision avoidance.
- **Safe upgrade:** Preview 4.2 remains supported; upgrades use the existing maintenance backup, application stage, PHP lint, health checks and mounted-scene compiler smoke test. There are no new SQL tables, grants or migrations. The old application-only rollback barrier for pre-mounted previews remains active; application-only rollback to a matching Preview 4.2 backup is compatible with unchanged scene storage.

## Upgrade existing Preview 4.2

Download the archive and checksum to the same directory. Keep a matching application and database backup before upgrading; do not uninstall or reset the world database.

```bash
sha256sum -c creation-studio-for-azerothcore-3.3.0-preview4.3-community-edition.tar.gz.sha256
sudo mkdir -p /opt/creation-studio-3.3.0-preview4.3
sudo tar -xzf creation-studio-for-azerothcore-3.3.0-preview4.3-community-edition.tar.gz -C /opt/creation-studio-3.3.0-preview4.3
cd /opt/creation-studio-3.3.0-preview4.3/creation-studio-installer
php tests/fixtures/mounted_scene_smoke.php
sudo ./install.sh
```

Select the existing managed realm and **Maintenance Center → Upgrade**. Reopen the application and hard refresh. The installer and application report Preview 4.3; artwork continues to show the 3.3.0 release family. Existing Secrets at Sundown and its published actors are preserved. The application upgrade does not republish content.

## Acceptance test

1. Open the existing Secrets at Sundown scene through Quest Dashboard → Scene & Placement. All existing timeline steps, mount choices, and turn-in role should load unchanged.
2. Scroll to Quest Scene Director. In Advanced mode, the local map should center on the Listener and plot the two riders. The Messenger's original home is approximately 48.5 yards from the controller in this particular test, near the boundary.
3. Select an existing route step in the Route destination dropdown. Move the pointer across three grid squares from the selected origin. The readout should show approximately 30 yards (based on horizontal world coordinates).
4. On a disposable draft or a safely backed-up revision, click a destination and confirm the coordinate fields update. Drag its waypoint and confirm the same fields change. Click outside the gold boundary; the previous point must remain unchanged. No world data changes until publishing.
5. In a disposable advanced scene with a rider more than 40 yards from the desired destination (but both points inside the 50-yard controller area), choose that destination. The local editor should flag the overlong leg. Click Split long leg and verify that an intermediate movement step is inserted. For paired departure, verify none of the inserted steps hide the riders; only the final Depart action does so. Confirm the timeline remains within limits.
6. In a new draft, place the first dedicated actor on a safe area using the zone map. Under Precise actor placement choose that actor as the reference. Use the local map to stage another actor 30 yards away; verify the normal terrain result and save the placement.
7. Save a valid scene revision and publish through the usual backup/stopped-worldserver workflow, then test with a normal non-GM player. If editing the already-published mounted scene, verify all original choreography and turn-in behavior still work.

## Validation and limitations

- Node geometry regression test passed for the user's route geometry, coordinate transforms, 2–40-yard checks, 50-yard boundary, valid splitting, paired endpoint checks and invalid split rejection.
- JavaScript syntax, installer shell syntax and regression checks passed. Python suite: 191 tests collected; 162 passed, 23 skipped and 6 could not execute because PHP CLI is absent from the build workspace. No other failures.
- The PHP scene compiler/publishing implementation (before the view function) and the complete database schema directory are byte-identical to Preview 4.2. Existing mounted scene compiler tests and staged PHP lint remain mandatory on the Debian installer.
- A browser interaction fixture is included at tests/fixtures/scene_local_map_browser.js; it requires Playwright and Chromium and could not run in the current workspace because the Chromium executable is missing. Actual rendered UI, mouse/drag interactions, installed terrain lookups and application upgrade still need confirmation on the target server.
- The zone map imagery is only a low-resolution reference. The scale/grid uses the exact world X/Y projection; horizontal geometry is only a preliminary test. Actual server-side terrain heights, zones and 3-D movement constraints remain authoritative. No water/building collision, navmesh or mid-route rider separation guarantee is implied. Test on dry, open ground.
- This is still a development preview. Keep a known-good backup and validate on the managed test realm.

Copyright © 2026 Christopher R. Prowse. Original Creation Studio contributions GPL-3.0-only with attribution; existing third-party viewer retains its license. See LICENSE, NOTICE and THIRD-PARTY-NOTICES.txt.
