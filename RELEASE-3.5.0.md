# Creation Studio for AzerothCore — 3.5.0 Community Edition

Built on the 3.4.0 actor-additions hotfix. No AzerothCore executable or game client modifications. Includes the 3.4.0 development features: four-tab Scene & Placement, GPS and draggable actor layout, initially hidden actors, expanded scene range, actor additions, 48-step timelines and the audit capacity fix.

## Quest Package Manager

Under Quest Studio, choose **Quest Package Manager**. Export a saved quest or every connected Studio quest in its chain to a data-only `.csquest` file. The package retains quest text, objectives, NPC references, rewards, links, dedicated creature templates, creature combat abilities and loot, supported custom items, supported quest interaction objects, actor coordinates and facing, dialogue, routes, mounts, initial visibility and scene turn-in references. Existing game catalog entries are referenced, never redistributed.

Import preview validates catalog dependencies and displays source and local IDs. IDs are allocated independently by content type, including when the same number already belongs to another quest, creature, item or object. Every included quest link, item/object/creature reference and scene placement reference is remapped. Import creates draft quests, not live quest rows; dependency creature/item templates and quest interaction objects are installed transactionally, so stop the worldserver and back up both databases first. Use normal publishing to allocate fresh encounter GUIDs, phases and SmartAI scripts. Designed for the same compatible server schema, client build and terrain.

A package has a UUID and revision. Re-export the same root quest to keep its identity. Higher revisions update the existing imported IDs if the local content has not changed. Importing the same revision is a no-op. **Independent copy** instead allocates fresh IDs. If a local entity was changed or deleted, import refuses to overwrite it. Existing item revisions are staged, as are compatible quest revisions; unspawned creature changes can be applied while the server is stopped.

## Installation and package workflow

1. Stop the worldserver and back up the world and Studio databases. Extract this archive into a fresh directory and launch `./install.sh`. Select **Upgrade installation**, not uninstall, for your existing registered realm.
2. Open Quest Studio → Quest Package Manager → Export. Select your completed scene quest. Save a package with a name and author.
3. Open Import and select the file. Tick **Import as independent copy** when testing on the source realm. Preview the source IDs and new local IDs. Verify the quest, creatures and any items all map independently.
4. Confirm the offline/backups checks and import. Inspect the new quest draft, dialogue, initial actor locations, visibility, riding waypoints, and rewards. Publish with the existing workflow; use batch publishing for linked draft quests.
5. Restart the managed worldserver and test the copied quest. On another compatible realm, test normal import twice (second should be unchanged). Edit the source quest story or reward, export a new revision and import it to the destination. Review and publish pending changes. Test that unrelated occupied IDs and locally edited content are preserved.

## Compatibility and safety limits

- Export supported Studio content only. External scripts, non-Studio custom entities, unsupported creature template dependencies, unmanaged placements, world bosses, linked item page texts, custom-source item clones and game objects other than type 10 are rejected rather than incompletely transferred.
- Existing spawned/scene-owned creatures cannot be changed by a package update. Published scene revisions can retain and move existing actors but cannot change mode/turn-in role, remove actors, or directly add actors. Published combat encounter changes and removal of package entities are blocked. Changed existing quest interaction objects require manual review or an independent copy.
- Review the NPC authorization fields on the importing realm. Existing catalog NPC quest-giver flags are not implicitly authorized from the imported source. New custom NPCs are authorized in the draft, not enabled until normal publication.
- Terrain coordinates are verified against available local map data; they do not validate collision, water, or movement. Route or terrain dependencies require Maps or Complete profile.
- No package-wide deletion, online package repository, live publishing on import, player/character data sync, executable SQL import, client asset bundle, or automatic downgrade. Ownership records are kept in the Studio audit table. Rollback to an older editor after package use is blocked; restore coordinated database/application snapshots if needed.

The maintainer successfully tested independent-copy import on the source realm and fresh installation followed by package import on a reset world database. The broader revision and dependency scenarios above remain recommended acceptance tests.

The installer runs a new database-free PHP package mapping fixture and all existing scene smoke fixtures, then lints staged PHP before activation on Debian. Local build validation cannot substitute for testing on MySQL and the actual worldserver.
