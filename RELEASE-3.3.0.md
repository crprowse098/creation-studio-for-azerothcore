# Creation Studio for AzerothCore — 3.3.0 Community Edition

**Release date: December 21, 2026**

Creation Studio 3.3.0 completes the 3.3.0 development series with a Quest Scene Director for original interactive storytelling, precise yard-scale placement, new world-building tools and more accurate humanoid creature previews. It remains a server-side toolkit for an existing AzerothCore WotLK 3.3.5a installation, with no game client modifications, custom MPQs or additional player downloads.

## New in 3.3.0

- **Quest Scene Director:** witness conversations, dedicated quest-phased actors, proximity activation, original NPC dialogue, native gestures and facing, and timed actions. A scene grants a native event objective without requiring a kill.
- **Advanced Scripted Scene:** native ground mount selection, initial mounted state, mount/dismount, terrain-checked path legs, paired movement and coordinated departure. Movement completion gates the subsequent dialogue and quest credit; a watchdog recovers a scene that does not complete. A stationary actor may remain as the quest turn-in NPC, using normal quest rewards and storyline dialogue.
- **Local scene maps:** 10-yard grids, 50-yard controller boundary, adjustable activation and completion circles, live horizontal distance measures, click-to-place and draggable route points. Explicit Split long leg creates valid intermediate horizontal legs when possible; actual Z and 3-D movement constraints are checked by the server. Original zone maps, GPS/coordinate inputs and numeric placement offsets remain available.
- **Published quest editing:** edit storyline, rewards, quest fields, scene dialogue, routes, timer and mount settings. Refine placements or relocate the entire scene inside its original zone without replacing creature GUIDs. Save revisions separately and publish with the existing backup and stopped-worldserver safeguards. Existing published scenes retain mode, actors and native turn-in role.
- **Objective Planner:** create supported native objectives and guided delivery, game-object interaction, investigation and proximity scenes. Experimental recipes do not implement arbitrary survival/failure logic.
- **Game Object Studio:** create and place eligible decorations, interactions, readable objects and chests, using supported native client appearances. Managed ownership and permission guards apply.
- **Visual Quest Chain Designer:** connect saved drafts into an ordered linear storyline with external-link safeguards.
- **Creature preview improvements:** native local humanoid NPC appearance records, baked skin sheets, hair and clothing geometry and supported template equipment. Read-only reference and appearance discovery; no distribution of game-client files is required.
- **Maintenance:** preserve installation identity, world and Studio content, generated map and viewer assets, and the existing backed-up upgrade/repair workflow. Automatic phase seed provisioning validates the installed server DBC and managed realm before creating a reserved spell. No new database schema or grant scope relative to Preview 4.3.

## Upgrade from 3.3.0 previews or 3.2.0

Download the archive and SHA-256 companion to the same directory. Make a verified backup of your installation and databases before upgrading. An existing supported installation can be upgraded in place through Maintenance Center; do not uninstall it or recreate the world database just for this release.

```bash
sha256sum -c creation-studio-for-azerothcore-3.3.0-community-edition.tar.gz.sha256
sudo mkdir -p /opt/creation-studio-3.3.0
sudo tar -xzf creation-studio-for-azerothcore-3.3.0-community-edition.tar.gz -C /opt/creation-studio-3.3.0
cd /opt/creation-studio-3.3.0/creation-studio-installer
php tests/fixtures/mounted_scene_smoke.php
sudo ./install.sh
```

Select your verified existing realm and **Maintenance Center → Upgrade installation**. Hard refresh the application after successful completion. Installer, sidebar, About and brand banners now identify Community Edition 3.3.0. Use the existing private SSH-tunnel installer workflow.

Your published scenes and existing creature, item, quest and game-object content remain in their own realm. The application-only upgrade does not republish them. All known 3.3.0 previews are recognized, including 4.3. Same-schema rollback to the corresponding 4.3 or 4.2 app backup is supported; older pre-mounted applications must not be restored alone over mounted-scene world data. Restore matching world/Studio/application backups together if downgrading across incompatible features.

For fresh installs see [INSTALLATION.md](INSTALLATION.md). For detailed examples see the archived [mounted scene walkthrough](RELEASE-3.3.0-PREVIEW4.2.md) and [local map walkthrough](RELEASE-3.3.0-PREVIEW4.3.md).

## Validation

The author successfully tested the mounted eavesdropping quest *Secrets at Sundown* on the Maelstrom test realm, including the mounted messenger arriving, dismounting, dialogue, both riders remounting and departing, hidden riders with GM mode off, quest event completion and the Listener as surviving turn-in NPC. Earlier author testing confirmed published edits, upgrade/uninstall and improved Garrick Padfoot appearance rendering. The scene compiler, database schema, viewer bundle and local map implementation are unchanged from Preview 4.3 apart from release labels/cache identifiers and compatibility registration.

Local regression suite: 191 tests collected, 162 passed, 23 skipped and 6 could not execute because PHP CLI is absent from the build environment. Node geometry and syntax checks and installer shell syntax passed. Full PHP execution, the actual browser interaction fixture, multiplayer edge cases and the final maintenance upgrade remain acceptance checks on the target server/CI; no claim of complete live validation is made. The installer still runs the mandatory synthetic mounted-scene smoke test and staged PHP lint.

## Scope and limitations

- Scenes are shared within the quest phase, not privately instanced per player; proximity and completion do not prove continuous attendance. For correct visibility testing, use a regular player rather than GM mode.
- Terrain checks calculate elevation and zone membership, not water, building collision, navmesh, continuous rider separation or actual route traversal. Test on safe outdoor terrain. Basic scenes and advanced mounts have documented range and timing limits.
- Published scene relocations remain within the originating zone. Advanced mount and object support is bounded by the installed realm's native data and tested schema.
- True escort/follow, rescue survival, scripted hostile ambushes, wave-defense tracking and branching stories are future work, not new functionality claimed by this release.

Independent Community Edition. Original Creation Studio contributions © Christopher R. Prowse; GPL-3.0-only with attribution. Third-party viewer code retains its MIT license. See LICENSE, NOTICE and THIRD-PARTY-NOTICES.txt.
