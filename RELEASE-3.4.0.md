# Creation Studio 3.4.0 Community Edition — Actor placement additions checkpoint

This checkpoint also allows adding eligible unassigned creatures to existing scenes. It retains hidden actor staging, Reveal/Hide actions, and a 100-yard advanced scene boundary to the tabbed Scene & Placement workspace and integrates the live-tested 48-step timeline and audit capacity fix into the 3.4.0 visual placement test build. The only database schema change is a one-way expansion of the Studio audit.message column; no game database schema, core, client, grant or asset extraction changes are intended. Existing installation identities, quest drafts, placement IDs and published actor GUIDs are retained.

## Scene & Placement workspace

- **Location & Actors:** zone map, marker filters, GPS scouting, initial placement, relative placement and published scene relocation.
- **Visual Actor Placement:** precise arrangement and facing after at least one actor has been placed.
- **Scene Director:** scene settings, mounts, dialogue and compact timeline.
- **Route Planner:** advanced-scene waypoints, distances and route splitting. Pick on local map opens this tab; Return to step editor opens the timeline. Both tabs share the same form and Save conversation action.
- Switching tabs does not reload, reset fields or save anything automatically. Save actor changes first so route geometry uses the saved positions. A separate placement or scene save reloads the page; confirm before discarding another editor’s unsaved changes.
- Existing scene mode, phase, ownership and terrain validation remain enforced. New actor reservations extend the publication and rollback safeguards. The scene-builder deep link and actor-layout save return to their respective tabs.

## New placement workflow

- Open an existing quest's **Scene & Placement**. Select Location & Actors first, then open the Visual Actor Placement tab once one or more actors have been placed (1–8).
- For a new quest, select a zone and creature; paste .gps output or enter world X/Y, elevation and raw orientation in radians. Use scouted location, review the terrain result, then save placement draft.
- The anchor defaults to the saved controller, or the first placed actor. Select any actor by name, use the local yard-scale grid or zone overview, and drag the dot. Unlock the selected reference if you need to move it.
- Select the actor and drag its arrow, use the facing slider, enter raw radians/degrees and apply, or select a target actor and click Face selected target. Degrees increase counterclockwise from north.
- Center on selected actor, switch zone/local views, or turn zone imagery off. Hover on the zone or local map for world X/Y. Elevation is looked up after a location is selected rather than on every mouse movement.
- Overlapping actors and horizontal scene radius violations are flagged. Server validation is authoritative; use in-game scouting for water, buildings, trees, pathfinding and visibility.
- The editor stores all adjusted actors atomically. On saved scenes, moving the controller translates existing absolute route waypoints (same relocation semantics as 3.3.2); other actors' moves retain existing waypoints, and the server rejects invalid routes/scene radii. A draft can use manual Z; published coordinate moves require terrain-derived Z. Rotation-only changes retain the original elevation.
- Save actor layout does not alter live spawns. Published scenes stage an ordinary quest revision. Publish Changes separately after stopping worldserver and backing up both Studio and managed world databases. Active quests may be affected.

## Add actors to an existing scene

1. In Creature Studio, create and publish a dedicated custom creature. Its template must be scene-ready: no other placements, quest dependencies, live spawns, loot, combat AI, pending creature revisions, world boss ownership or NPC services. Reload Scene & Placement after creating it.
2. Under Location & Actors, the **Actor placement** dropdown now groups Existing actors and Available custom creatures. Pick the new entry (prefixed with +). Click the zone map, enter precise X/Y, or use the relative placement grid and offsets. Stay within the original scene zone and range (12 yards for Witness Conversation, 100 for Advanced Scripted Scene).
3. Click **Save new actor draft**. For a published scene this reserves a placement without a GUID or changes to the world. The new actor appears in Visual Actor Placement, Scene Director and Route Planner. Existing dialogue, positions, mount settings and role assignments remain intact. Configure the new actor's dialogue, routing, facing and optional hidden start as usual.
4. **Publish Changes** after backing up the Studio and managed world databases and stopping the managed worldserver. The publisher validates the original scene, eligibility and terrain again, creates a new spawn within the existing quest phase, and updates only the owned scripts. Existing GUIDs, quest IDs and phase spell are retained. The worldserver must be restarted before testing.
5. Discarding the pending revision releases any added actor reservations and discards other unpublished edits. Deleting a published scene after publication checks the original and appended actor snapshots and restores each dedicated creature template. Removing an individual already-published actor remains unsupported.
6. Eight total scene actors remain the maximum. Older installers lack the new reservation and cleanup contract; do not repair/roll back with them once an actor addition is saved. Keep this installer and coordinated database backups.

## Advanced scenes: hidden arrivals and extended range

- In **Scene Director**, select **Advanced Scripted Scene**. Under Actor setup & quest turn-in, select a rider's mount, enable Starts mounted, and check **Starts hidden until revealed**. The stationary controller is always visible.
- Add **Reveal actor** at the moment the rider should become visible, followed by Ride to waypoint, Dismount and dialogue. **Hide actor** hides a non-controller at its current position; Reveal can show that actor again. A departed actor cannot return during the same playback.
- Validation prevents movement, visible gestures, or dialogue while an actor is hidden; reveal before these steps. Initially hidden actors are hidden on spawn and restored to hidden at scene start, completion and timeout. Mount settings remain independent.
- All advanced actors and route destinations must be within **100 yards** of the controller in 3-D and within the same zone. Each move remains 2–40 yards. For a rider staged 90 yards away, plan intermediate stops near 60 and 30 yards, then the meeting point. Movement still waits for actual arrival; the 240-second watchdog remains.
- Visual Actor Placement has a wide (240-yard) and close (120-yard) grid. Route Planner shows the full 100-yard boundary and allows split route legs. Terrain checks do not establish collision, water or pathfinding safety.
- Existing valid scenes without new actions or extended geometry retain their existing payload and compiled behavior. Initially hidden staging affects only the actor and its mount, not the player.
- Test first using a disposable quest within the previous 50-yard range, then extend the route. On an existing saved scene, a placement change can fail if it would make an existing route leg too long; adjust routes and positions incrementally or create a new draft with the desired staging position. Save and Publish Changes with the standard backup and worldserver safety procedure. Confirm the rider is not visible before the cue, appears and moves on cue, then confirm credit, turn-in and another eligible playback. Verify a timeout or reset also restores hidden staging.
- Once a new scene feature has been saved, keep this installer for repair and recovery. Do not apply an older 3.4.0 checkpoint over an expanded or visibility-controlled draft/scene: earlier installers do not know this feature. This build's rollback guard checks current and pending scene metadata.

## Timeline and audit storage

- The maximum timeline length is 48 steps in both Witness Conversation and Advanced Scripted Scene, including route splitting and recovery after validation errors.
- Basic scene duration remains 180 seconds; advanced scene watchdog remains 240 seconds. Actor count, detection/completion radii, and route leg safeguards are unchanged; only the advanced scene boundary expands to 100 yards.
- Long revisions include historical audit snapshots. Fresh installs use MEDIUMTEXT, and maintenance widens an existing TEXT column after its complete Studio backup. An existing MEDIUMTEXT or LONGTEXT column is left unchanged. No records are deleted.
- The expansion is intentionally not reversed by application rollback. A backup with only the compatible audit width difference may be restored, provided its editor can manage every saved and pending scene timeline. The coordinated Studio/world backups remain required for database recovery.

## Upgrade/test checklist

1. Back up the managed Studio and world databases. Extract into a new directory and run sudo ./install.sh. Open the private installer through the usual SSH tunnel; choose Maintenance Center → Repair installation if already running 3.4.0, or Upgrade installation from older supported versions. Do not uninstall the existing application.
2. Open the existing Secrets at Sundown or a disposable new quest; verify actor names, dots and old positions. Check that selecting and dragging two overlapping actors works, with the original controller locked by default.
3. Use rotation handle and Face selected target. Verify GPS import and live coordinates for both map scales; save, reload, check coordinates and facing. Confirm unsaved reset and rejection outside the valid route range.
4. For a published scene, verify the Quest Dashboard marks unpublished changes. Confirm the world spawn rows do not change before Publish Changes, then publish with stopped worldserver/backups and restart. Test the full dialogue, mounted route, turn-in, and replay.
5. Switch between all four tabs with an unsaved dialogue step; confirm it remains intact. Use Pick on local map and Return to step editor, update a waypoint and save; confirm validation errors reveal the appropriate tab. Confirm saving actor layout warns if there are unsaved scene changes, then test saving both separately.
6. Test a 25–48-step timeline, publish a revision and verify the audit column is mediumtext (or larger). Check a newly placed actor using exact GPS orientation, and confirm in-game facing after publication. Keep this installer and coordinated database backups; do not use an earlier package over scenes using the new features.

The persistent location scout library and expansion of runtime Face Actor beyond the existing controller action are separate future work. This test is focused on authoring initial position/facing and coordinate readout; it does not provide collision visualization or new quest types.

## Verification scope

JavaScript syntax, tab navigation/state, GPS/geometry tests, compatibility and non-PHP regression tests run in the build environment. PHP CLI and a working headless browser were not available here, so PHP lint and the synthetic placement smoke test are required in installer preflight on the target server. The user has live-tested the timeline hotfix and the manual MEDIUMTEXT fix. The integrated migration and installer still need a target-host test. This is a private checkpoint, not a finalized GitHub release.
