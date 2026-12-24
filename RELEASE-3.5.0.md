# Creation Studio for AzerothCore — 3.5.0 Community Edition

Updated final build, December 23, 2026. Application version remains 3.5.0. Includes the tested 3.4.0 scene improvements, quest package manager, standalone creature and permanent world boss packages, public creature placement, visual patrols and patrol publishing permission fix. No AzerothCore executable or game client modifications.

## Quest and creature packages

Open **Quest Studio → Quest Package Manager**. Export a saved quest or every connected Studio quest in its chain, or choose **Export creature or permanent world boss** for a standalone package. Both use the data-only `.csquest` extension. The Creature Dashboard and World Boss Manager link to creature export.

Quest packages retain quest text, objectives, NPC references, rewards, links, supported custom creature templates, combat abilities and loot references, supported quest interaction objects, actor coordinates and facing, dialogue, routes, mounts, initial visibility and scene turn-in references. Standalone creature packages contain no quests or quest objects. New exports do not embed item definitions: referenced items must already exist with the expected IDs and names. Legacy /1 quest packages remain supported, including their supported item dependencies. Existing game catalog assets are referenced, not redistributed.

Import preview validates catalog dependencies and displays source and local IDs. IDs are allocated independently by content type; supported quest links, creature entries, item/object references, and scene placement references are remapped. Native kill objectives reference creature template entries, not spawn GUIDs. Import creates draft quests, not live quest rows. Supported dependency templates and public spawns are installed transactionally. Stop the managed worldserver and back up both databases before import. The normal publishing workflow creates fresh encounter GUIDs, phases and SmartAI scripts for private quest encounters.

A package has a UUID and revision. Re-export the same root to retain identity. Higher revisions update compatible package entities if local content has not changed; importing the same revision is a no-op. Independent copy allocates fresh IDs. If a local entity has changed or been deleted, import refuses to overwrite it. Changed already-spawned creatures require independent copy or manual review, rather than blind overwrite.

## Public Creature Locations

Create and publish an ordinary custom creature, then open **Creature Dashboard → Location & spawns** or **Creature Locations**. Select a zone and map point or enter in-game GPS coordinates, set facing and respawn time, and save a public placement draft. Publish with the worldserver stopped; restart and test.

Public spawns are persistent and shared, use phase mask 1, and need no dedicated quest phase spell. Create an ordinary kill quest referring to that creature entry, without adding a quest-private placement. Credit is entry-wide, not GUID-specific. Public spawns are not removed automatically when a character completes a quest.

Remove public spawn deletes only the verified Studio-owned spawn and its owned movement, not the creature template. Active quest references and external dependencies protect the spawn from deletion. Remove or revise those dependencies first.

## Visual Movement & Patrol

From Location & spawns select **Movement & Patrol** for the individual spawn. Choose stationary, random roaming, circular loop, back-and-forth or custom waypoints. The yard-scale grid displays the movement radius and permits drag, click and precise coordinates. Choose radius (1–500 yards), route heading, waits, walk/run, and waypoint order; generated circle and back-and-forth patterns are editable. Maximum 60 entered waypoints, waits 0–3,600 seconds. Terrain is a reference, not collision, water, building or pathfinding validation.

Save the movement draft, then publish the new public spawn or publish movement changes for an existing spawn with the worldserver stopped. Restart the realm and test. World Boss Manager uses the same patrol editor and compiler; existing legacy boss movement recipes retain their original semantics.

Patrol-aware packages use format /3 (same extension); both quest and standalone creature packages preserve supported public placements, patrol radius/mode, coordinates, facing, speed and wait recipes, permanent boss movement, and allocate collision-free local spawn GUIDs and waypoint path IDs. Packages without the newer patrol fields may use earlier formats. Use the updated installer on both sides; older builds reject /3 rather than silently dropping patrols. Resolve pending public placement or movement drafts before export.

## Scene Director and Route Planner

Four tabs: Location & Actors, Visual Actor Placement, Scene Director and Route Planner. GPS entry, draggable actors, precise facing, live coordinates, initially hidden actors and Reveal/Hide actions, and additions to saved/published scenes are retained. Up to 48 timeline steps, 100-yard advanced scene area, 2–40-yard movement legs and 240-second watchdog. Invalid legs report the timeline step, actor, distance and corrective hint, including paired riders. The route limit has not been relaxed.

## Installation and upgrade

1. Back up both the managed world and Studio databases and stop the worldserver. Extract the archive into a fresh directory and run `sudo ./install.sh`.
2. Select Upgrade installation in Maintenance Center from an older compatible version, or Repair installation if already running 3.5.0. Do not reset a production realm just to upgrade.
3. For users who manually added the temporary patrol-test UPDATE permission to the world database's creature_template_addon table, revoke only that extra grant before Repair. On Maelstrom the example is:

   ```sql
   REVOKE UPDATE ON `maelstrom_acore_world`.`creature_template_addon`
   FROM 'creationstudio'@'127.0.0.1';
   ```

   Use the actual verified realm database and Studio account on other servers. The final build uses shared read locking for template-addon checks, retains exclusive write locks on owned write tables, validates InnoDB and requires no additional write permission. Installer grant validation intentionally rejects unexpected privileges.
4. To import, review source IDs, local IDs, dependencies, independent-copy or revision choice, and offline/backup confirmations. Inspect imported quest drafts and publish through the regular workflow. Restart the worldserver and verify in-game.

## Compatibility and safeguards

- Debian 13, MySQL 8.4 as described in INSTALLATION.md, and AzerothCore WotLK 3.3.5a build 12340. Maps or Complete profile for location/terrain features.
- Export only supported Studio-managed content. External scripts, unmanaged placements, formations, externally modified path/addon ownership, scheduled world bosses and unsupported dependencies are rejected. Only published permanent world bosses and supported type-10 quest interaction objects are portable.
- Published scene revisions may retain and move existing actors; package updates do not support all scene mode/turn-in/actor additions or removals. Published combat encounter updates, removals of package entities, and changed already-spawned dependencies are blocked. Review imported NPC authorizations.
- Terrain must match destination. No live quest publishing on import, player data sync, executable SQL import, package-wide deletion, client asset bundle or automatic downgrade. Ownership and phase reservations remain protected. Rollback to editors that cannot interpret newer package or patrol data is blocked.
- The existing sample quest is available from the [original 3.5.0 release](https://github.com/crprowse098/creation-studio-for-azerothcore/releases/tag/v3.5.0); older supported packages can be imported into the updated build.

## Verification

The permission-fix test build passed 236 automated tests in its PHP-enabled build environment. The maintainer subsequently confirmed standalone creature import including movement, and observed the imported creature patrolling correctly in-game. The updated final archive retains that tested executable source; documentation has been consolidated for release. Full GitHub CI and additional realm-specific quest, revision, boss transfer and conflict cases remain useful validation. Local tests do not substitute for supported live MySQL and worldserver testing.
