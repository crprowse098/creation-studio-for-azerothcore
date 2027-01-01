# Creation Studio for AzerothCore

<p align="center">
  <img src="docs/creation-studio-banner-3.8.0.webp" alt="Creation Studio for AzerothCore — Community Edition v3.8.0" width="100%">
</p>

**Community Edition · v3.8.0**

Version 3.8.0 introduces [World Collections, improved vendor search and local item tooltips](RELEASE-3.8.0.md), plus the NPC service save fix and a streamlined dashboard layout.

See [3.7.0 release notes](RELEASE-3.7.0.md) for Portal Studio, NPC services, exact GPS placement and patrols, dashboard publishing, a fantasy interface, contextual help, editable ID suggestions and form recovery.

[![Build Status](https://github.com/crprowse098/creation-studio-for-azerothcore/actions/workflows/creation-studio-ci.yml/badge.svg?branch=main)](https://github.com/crprowse098/creation-studio-for-azerothcore/actions)
[![License: GPLv3](https://img.shields.io/badge/License-GPLv3-blue.svg)](LICENSE)
![Platform](https://img.shields.io/badge/Platform-Debian%2013-red)
[![Release](https://img.shields.io/badge/Release-v3.8.0-gold)](https://github.com/crprowse098/creation-studio-for-azerothcore/releases/latest)

[![Download Latest Release](https://img.shields.io/badge/Download-Latest%20Release-success?style=for-the-badge&logo=github)](https://github.com/crprowse098/creation-studio-for-azerothcore/releases/latest)

## Login Screen

<p align="center">
  <img alt="QuestLogin" src="https://github.com/user-attachments/assets/c40370f6-859d-4825-ac5a-0bdb3b2295c7" width="100%">
</p>

Login screen to keep your designs safe.

https://github.com/user-attachments/assets/79078ec3-3def-4329-b018-7df71c60a533

[Download the sample quest (.csquest)](https://github.com/crprowse098/creation-studio-for-azerothcore/releases/download/v3.5.0/quest-900000-a32f0f33-f3f2-45c4-8ccc-72761a9a0897-r1.csquest) to explore how a scene is constructed.

## Features

A web-based toolkit for creating and managing custom content on an existing AzerothCore WotLK 3.3.5a server. Designed for Debian 13 and build 12340, with optional client-derived 3D previews and terrain tools.

- **World Collections** — organize creations by continent, occupied zone and named project; browse quests and quest chains with linked creature, item and object categories, counts, and a collapsible/resizable tree. Search, sort, filter and page through records in the center workspace.

<p align="center">
  <img alt="worldbrowser" src="https://github.com/user-attachments/assets/d562d470-9fd3-48a3-9262-4e6f05513337" width="100%">
</p>

- **Vendor search and local item tooltips** — choose a compact result limit or All, select items across pages, and inspect item details by hovering or focusing item icons. Native vendor capacity remains 150 distinct stock entries.

- **Portal Studio** — create one-way and linked travel portals, choose click or walk-through activation, set destination and return landings, restrict by level, faction or rewarded quest, and share supported portal packages.

<p align="center">
  <img alt="PortalCreation" src="https://github.com/user-attachments/assets/5f3234fa-82bc-4f50-a60c-4f684aa8e4af" width="100%">
</p>

- **NPC services and public placement** — manage vendors, trainers, bankers and civilian roles, exact GPS placement, reviewed relocation and visual patrols.
- **Create, save, publish** — separate dashboard publication, readable validation and editable available-ID suggestions; supported editor forms retain input after validation failures.

- **Quest Studio** — create, edit, manage and publish quests, including native quest-map markers and multi-field collection objectives.

<p align="center">
  <img alt="QuestCreation" src="https://github.com/user-attachments/assets/9ac62d02-a48d-4ddf-b57f-dd2113439d29" width="100%">
</p>

- **Quest Package Manager** — export quests, connected chains, standalone creatures and permanent world bosses with supported dependencies; review ID remapping, import drafts and stage revisions, or make independent copies.

<p align="center">
  <img alt="QuestExport" src="https://github.com/user-attachments/assets/4e1520cf-a3de-46b5-8a4b-7dab70fbfa2c" width="100%">
</p>

- **Creature & Item Studio** — create and manage custom creatures and items, with custom combat AI and loot, permanent public creature spawns, and visual per-spawn patrols.
- **World Boss Studio** — configure appearances, combat attributes, SmartAI abilities, original dialogue, summons, loot, placement and schedules.
- **Reference Browser** — inspect game data, discover linked creature abilities with locally available spell descriptions and icons, and explore spawn locations.
- **Creature Discovery Explorer** — find unspawned creature templates and unassigned client display IDs, inspect usage indicators and variants, and open eligible appearances in the creators.
- **Quest Scene Director** — place dedicated actors, assign a conversation leader, author timed dialogue, and award a scripted quest-event objective on completion. Revise published quest fields using the full Quest Studio editor (including rewards, ordinary objectives and NPC assignments), and edit dialogue, proximity and same-zone actor placement through the shared draft/publish workflow. Map/viewer-enabled installation required.
- **Creature Spawn Explorer** — discover creatures by zone, examine spawn density, possible loot and entry IDs, and plan quest encounters.
- **3D previews and terrain** — use the Complete profile with your own unmodified client archives.
- **Realm-aware publishing and maintenance** — select a verified realm, preserve installation identity, and use the existing backup, recovery and publishing safeguards.

### Native quest-map markers & Collection Fields (3.6.0)

Add native in-game quest-map points, search polygons and turn-in markers without modifying the client. The map editor supports zoom, pan, plotted quest NPCs and objective spawns, exact GPS coordinates and editable point/polygon handles.

In **Quest Dashboard → Collection fields**, choose an item collection objective and a stock object appearance, draw one or more search fields and place collectible objects within them. The required item count is independent of the number of objects; for example, a quest asking for six can have 25 placements. Choose a default or per-object respawn time. Field polygons automatically appear as native quest-map search areas. Publication creates managed public/shared collectible spawns and quest-required loot, rather than allocating new phases. The unmodified client controls the visual markers and eligible loot highlighting.

<p align="center">
  <img alt="MapMarker" src="https://github.com/user-attachments/assets/650535d9-56c7-497c-bb94-e019e492ee4e" width="100%">
</p>

<p align="center">
  <img alt="MapMarker1" src="https://github.com/user-attachments/assets/da806f86-ac4e-45ef-b4a8-33dbee31248e" width="100%">
</p>

Quest package format 6 preserves collection fields, placements, orientation, respawn settings, appearance references and item references; the importer allocates local IDs and links the loot to the destination quest. Existing marker-aware packages remain supported. Custom inventory item definitions are not exported; use an existing stock item for its native icon, or ensure custom item dependencies exist on the destination.

### Creature editor & local asset previews (3.6.0)

Creature editing opens a dedicated tabbed workspace, with shared-template warnings only when multiple uses exist. Item searches prioritize locally extracted icons, with optional 3D previews where supported. Find Existing Creature Abilities and the shared creature/world boss combat editor display available local spell icons, descriptions, aura text, cast times, cooldowns, ranges and costs as baseline information (not live combat simulation). The installer builds the optional local asset index and preserves existing client extraction on repair or upgrade.

Standalone Game Object Studio (decorations and treasure chests) is deferred in the public 3.8.0 release. The experimental code and existing preview records are preserved, but standalone authoring and publishing are disabled. The reference catalog, quest collection fields, map markers and Portal Studio remain available.

### Quest Package Manager (3.5.0)

Share your own quests and connected quest chains as portable, data-only `.csquest` files. Packages include quest text, objectives, rewards, supported custom creatures and interaction objects, actor positions and facing, dialogue, timelines, mounts and routes. New exports include item references only; required items must already exist on the destination realm. Legacy quest packages remain supported.

- Export a saved quest or connected chain from **Quest Studio → Quest Package Manager**. Export a standalone creature or published permanent world boss from the same page or the Creature Dashboard.
- Supported public spawn placement and movement recipes are portable: local creature entries, spawn GUIDs and waypoint path IDs are allocated/remapped at import. Quests use the remapped creature template entry for kill credit.
- Preview a package on the destination realm, review its dependencies and remapped IDs, then install reviewed dependencies and stage quest drafts/revisions.
- Import as an independent copy to create new IDs, or retain the package identity to support compatible subsequent revisions. Re-importing an unchanged revision is a no-op.
- Stop the managed worldserver and back up both databases before importing. Review imported drafts and publish through the existing publishing workflow; import does not publish quests automatically.
- Existing game assets are referenced rather than redistributed. Unsupported or conflicting dependencies are blocked.

[3.5.0 release notes, import workflow and compatibility limits](RELEASE-3.5.0.md).

### Public Creature Placement & Movement (3.5.0)

Place custom creatures independently of quests. Public spawns use the normal phase and can be referenced by ordinary kill objectives without allocating a quest phase. In Creature Dashboard → Location & spawns, choose a zone, select a point or import in-game GPS, set facing and respawn time, then save and publish the placement.

Open **Movement & Patrol** for a spawn to choose stationary, random roaming, circular loop, back-and-forth or custom waypoints. The local yard grid supports radius, dragging, precise coordinates, reordering, waypoint waits and walk/run settings. World Boss Manager shares the patrol editor. Publish movement with the worldserver stopped and restart to test. Terrain checks are not collision, water or pathfinding validation.

Patrol-aware packages preserve supported spawn and movement settings; import allocates fresh local GUIDs and waypoint IDs. Publish or discard pending placement and movement changes before export.

### Scene & Placement workspace

Scene & Placement is organized into four tabs: Location & Actors (zone map and initial placement), Visual Actor Placement (precision positioning and facing), Scene Director (dialogue and actions), and Route Planner (movement waypoints). The Actor placement dropdown lists existing actors and eligible unassigned creatures, including on published scenes. Added actors are reserved in the revision until Publish Changes. Discarding the revision releases the reservation. Tabs keep in-memory editor state; save actor positions before planning routes. Scene Director and Route Planner share one timeline save, while separate placement saves reload the page and warn about other unsaved editors.

### Visual Actor Placement

Version 3.5.0 includes the tested 48-step timeline and automatically expands the Studio audit message column to MEDIUMTEXT on upgrade or repair. Advanced scenes support hidden staging and Reveal/Hide actions, with a 100-yard controller boundary; the 2–40-yard movement-leg limits and 240-second watchdog remain unchanged. Route diagnostics now identify the failing timeline step, actor, actual 3-D distance and corrective guidance. See the release notes before installation.

Drag actors, orient each participant, import .gps coordinates, and view live cursor coordinates. Saved conversation timelines are retained; published scene edits remain pending until published. [3.4.0 development notes](RELEASE-3.4.0.md).

### Dashboard and item workspace refinements (3.3.2)

The dashboard organizes system monitoring, overall Studio counts and activity logs into three tabs. Create Item now follows the appearance-first design of Create Creature, with searchable appearance sources and 3D or icon previews. Browse Items displays item and mount previews above their details. These interface refinements preserve the existing publishing rules and realm data.

### Creature assignments and safe scene removal (3.3.2)

The Creature Dashboard displays assigned quest names and IDs, including draft placements and live quest references. Delete a quest scene to release its dedicated actors without deleting their creature templates. Published scene removal requires a stopped worldserver, backups and acknowledgement of player progress; only verified Studio-owned scene data is removed. Retired phase reservations are preserved to avoid reuse while characters might still have old auras.

[3.3.2 release notes and test plan](RELEASE-3.3.2.md).

### Compact scene timeline (3.3.1)

The Scene Director now has one action editor and a compact ordered timeline. Choose an actor, action and delay, fill in the action details, and add the step. Edit, move up/down, or remove any step. The local map can plot an action while it is being edited; choose Update step to commit the editor changes to the timeline, then save the conversation. Published scenes continue to use the existing revision and publishing workflow.

[3.3.1 release notes and test plan](RELEASE-3.3.1.md).

### Local Scene Maps

Choose a precise location after placing your first actor using the 10-yard local actor map. In Advanced Scene Director, a controller-centered map plots each rider’s route, highlights overlong legs and the activation/completion areas, and lets you click or drag individual destinations. Split long legs into intermediate steps explicitly before saving. The authoritative server still checks terrain height and 3-D distances, and the existing publish/revision safeguards remain in place.

[3.3.0 release notes, upgrade and acceptance test](RELEASE-3.3.0.md).

### Mounted Actors & Advanced Scripted Scenes

Quest Scene Director now supports a separate Advanced Scripted Scene mode: native mount/dismount, world-coordinate route legs with terrain validation and map overlays, arrival-event synchronization, paired mounted departures, and an optional stationary scene turn-in actor. These remain server-side, using existing mount displays and the standard 3.3.5a client. Existing Witness Conversation scenes are unchanged. See [Preview 4.2 release notes and test walkthrough](RELEASE-3.3.0-PREVIEW4.2.md).

### Enhanced Humanoid Rendering

The Creature Preview now reads native WotLK NPC appearance records and existing local baked skin sheets, selects character geometry and attaches supported equipment. An authenticated, read-only template equipment lookup is used when an actual creature entry is selected. The new browser bundle is restored in a staged maintenance upgrade; no client data, world schema or additional publishing grants are required. See [Preview 4.1 release notes](RELEASE-3.3.0-PREVIEW4.1.md).

### World-building tools
- **Quest Scene Director:** native gestures, facing, timed waits and short actor movement in the existing scene editor.
- **Objective Planner:** delivery, interaction, investigation, proximity scenes, and explicitly limited rescue/defense/route/wait recipes.
- **Game objects:** browse existing world objects in Reference Browser; create quest-owned collectibles using Quest Studio Collection Fields. Standalone decorations, treasure chests and construction tools remain deferred.
- **Visual Quest Chain Designer:** build ordered linear chains from saved drafts with protection for external links.

See [Preview 4 release notes and testing guide](RELEASE-3.3.0-PREVIEW4.md) for limits, upgrade instructions and in-game test steps. True escort/survival/failure tracking, triggered combat summoning, portals and branching remain planned.

### Future development

True escort quests, rescue/defense survival tracking, scripted ambushes and branching stories are planned for a later release. They are not implemented in 3.8.0.

## Application Overview

### Creation Studio Dashboard

Monitor your managed AzerothCore realm from a centralized
dashboard, including Worldserver, Authserver, MySQL and
3D Viewer availability, process uptime, CPU utilization
and memory usage. Switch between System Status, Overall Dashboard and Logs in the same tabbed workspace.

<p align="center">
  <img alt="3 8Dashboard" src="https://github.com/user-attachments/assets/e10657c4-7edc-4ccd-87d1-1d56a7a73c45" width="100%">
</p>

<br>

### Quest Studio

Create, customize and manage quests through a comprehensive
visual editor without manually writing SQL.

Features include:

- Custom quest titles, levels and gameplay types
- One-time, daily and weekly quests
- Storyline and quest dialogue editing
- Player personalization and eligibility conditions
- Quest locations and objectives
- Item, experience, money and reputation rewards
- NPC quest givers and completion targets
- Quest chains and progression
- Encounter creation and placement
- Proximity-triggered conversations and scripted encounters
- Multi-actor dialogue and animations
- Mounted arrivals, departures and coordinated movement
- Interactive scene maps and waypoint editing
- Visual movement boundaries and route validation
- Compact timeline with edit, move up, move down and remove controls
- Arrival-based action sequencing
- Draft management, editing and publishing
- Published quest and scene editing
- No game client modifications required

<p align="center">
  <img alt="QuestExport" src="https://github.com/user-attachments/assets/d183e768-2ecc-4a8f-a7d6-0e1496695ddc" width="100%">
</p>

<p align="center">
  <img src="docs/screenshots/application/questroutes.webp" alt="Interactive Scene Routes" width="100%">
</p>

<p align="center">
  <img src="docs/screenshots/application/questscene.webp" alt="Quest Scene Director" width="100%">
</p>

<br>

### Creature Studio

Design custom creatures using existing creature appearances
without modifying original encounters. Preview models in
real time before creating and publishing new content.

Features include:

- Search existing creatures by name or entry ID
- Interactive 3D creature rendering
- Multiple display model previews
- Animation selection, rotation, zoom and fullscreen viewing
- Custom creature attributes and combat configuration
- Spell search, timed casts, health and aggro triggers, summons and dialogue
- Ordinary and quest-required loot and money
- Quest associations and creature placement
- Custom creature editing and management
- Publishing to the selected AzerothCore realm
- No game client modifications required

<p align="center">
  <img src="docs/screenshots/application/creature-studio.webp" alt="Creature Studio" width="100%">
</p>

<br>

### World Boss Manager

Create and customize world bosses through an integrated
visual editor featuring:

- Real-time 3D creature previews
- Custom appearance, level and faction
- Combat attributes and configurable SmartAI abilities, summons and dialogue
- Loot and rewards configuration
- Interactive map-based placement
- Movement and waypoint configuration
- Automated event scheduling
- Draft management and publishing

<p align="center">
  <img alt="WorldBoss" src="https://github.com/user-attachments/assets/b9c6eade-9b36-499a-ab2e-2197682baebd" width="100%">
</p>

<br>

#### Interactive World Boss Placement

Select a world zone and visually position custom world
bosses using the integrated interactive map engine.

- Zone selection
- Interactive geographical maps
- Click-to-place spawn locations
- Visual spawn position markers
- World coordinate calculation
- Server terrain integration
- No manual coordinate entry required for supported locations

Map functionality uses data extracted from the user's
own WotLK client archives.

<p align="center">
  <img src="docs/screenshots/application/world-boss-location.webp" alt="Interactive World Boss Placement" width="100%">
</p>

<br>

### Reference Browser and Creature Spawn Explorer

Find linked spells by creature entry, copy spell IDs into the combat editor, and preview supported creature models. With Maps or Complete, discover creature spawns by zone, filter and inspect individual markers, spawn density and possible loot. Complete adds interactive 3D previews. Existing raid scripts are not copied; some spell references require encounter-specific behavior.

### Creature Spawn Explorer

Explore existing creature spawns throughout your managed realm using interactive world maps and detailed creature information.

- Filter by continent, zone, area, and creature level.
- Search creatures by name or entry ID.
- Color-coded faction and hostility filters.
- Interactive map zoom and clustered spawn markers.
- Creature entry IDs and individual spawn GUIDs.
- Creature levels, classifications, and respawn timers.
- Zone-specific and filtered creature spawn counts.
- Phase masks, spawn masks, and monetary rewards.
- Possible loot, database drop chances, and quantities.
- Interactive 3D creature previews with display selection, animation, rotation, zoom, and fullscreen controls.
- Find existing creature abilities directly from the selected creature.
- Use selected creatures as objectives when creating new quests.

<p align="center">
  <img src="docs/screenshots/application/creature-spawn-explorer.webp?v=2" alt="Creature Spawn Explorer - Interactive Map and Filters" width="100%">
</p>

<p align="center">
  <img src="docs/screenshots/application/creature-spawn-explorer-details.webp" alt="Creature Spawn Explorer - Creature Details, Loot and 3D Preview" width="100%">
</p>

<br>

### Creature Discovery Explorer

Explore creature templates without recorded persistent spawns and client display IDs
that are not assigned to a creature template in the managed realm.

- Search by creature name or entry, classification, and display availability.
- Inspect quest, AI, script, difficulty and summon usage indicators.
- Browse local display IDs, model paths, textures and appearance variants.
- Preview supported appearances interactively with the Complete profile.
- Open existing templates in Creature Creator or World Boss Manager (Maps or Complete).
- Use eligible unassigned display IDs as a validated single-model override in Creature Creator.

Discovery is read-only. Unspawned and unassigned are database observations, not
proof of unused or unreleased content. Some models, runtime summons, scripts and
special appearances require in-game verification. No client modifications are required.

## Installation Video

See Creation Studio for AzerothCore v3.3.2 Community Edition
in action. This demonstration walks through the graphical
installation wizard, system requirements, automatic realm
discovery, database configuration, and installation process.

https://github.com/user-attachments/assets/c076826d-8970-48ee-bb68-8e7a8c82bf34

## Installation Wizard

Creation Studio includes a guided installation wizard
designed to simplify deployment on Debian 13.

- Automatic system and dependency detection
- Three installation profiles
- Automatic AzerothCore realm detection
- Interactive configuration
- Installation progress monitoring
- Maintenance, backup and recovery tools

For complete server preparation and installation instructions,
see the [Installation Guide](INSTALLATION.md).

## Get started

Read the [installation guide](INSTALLATION.md) for a fresh Debian and AzerothCore server or an existing compatible realm. Playerbots is optional. The installer supports three profiles: Standard, Standard + Maps, and Complete.

For maintainers: see [development and contribution guidance](CONTRIBUTING.md), [release history](CHANGELOG.md), and [security reporting](SECURITY.md).

The project is independent and is not affiliated with, sponsored by, or endorsed by AzerothCore or Blizzard Entertainment. The installer does not modify the game client.

## Creator and license

Created and maintained by Christopher R. Prowse. Original copyrightable project contributions are licensed under GPLv3 with the attribution term in NOTICE. See LICENSE, AUTHORS.md and THIRD-PARTY-NOTICES.txt. Third-party viewer code, dependencies, game assets and artwork/data are excluded from that grant. The current banner uses AI-assisted lettering on user-supplied artwork depicting game-associated faction insignia. Verify rights to the banner and any remaining game-derived materials before publishing the archive publicly.

## Fresh installation

### Verify the downloaded installer

Download the installer archive and its .sha256 companion (or SHA256SUMS.txt) from the [latest release](https://github.com/crprowse098/creation-studio-for-azerothcore/releases/latest). On Debian or Linux, place both in the same directory and run:

```sh
sha256sum -c creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz.sha256
```

On macOS use `shasum -a 256 -c creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz.sha256`. On Windows PowerShell use `Get-FileHash -Algorithm SHA256 creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz` and compare with the published checksum. Do not install if the checksum differs.

On a compatible Debian 13 x86-64 AzerothCore host, extract the archive into its own directory and run as root:

```sh
cd creation-studio-installer
./install.sh
```

The wizard listens on server loopback only. From your workstation, open an SSH tunnel (replace the login and server address):

```sh
ssh -N -L 8080:127.0.0.1:8080 -L 8088:127.0.0.1:80 USER@SERVER
```

Open the private URL printed by the installer in your workstation browser. Choose a profile, complete System Check, and select **Install / Correct Dependencies** if needed. The installer rechecks dependencies, and can provision a verified private Node runtime for Maps/Complete. Package/download network access is required. Supply your own WotLK 3.3.5a assets for Maps/Complete using the exact locale spelling. No game client patch is required.

Storage checked on /opt: 2 GiB for Standard, 60 GiB for fresh or partial asset extraction, or 4 GiB for matching complete extraction reuse. Select a verified AzerothCore realm with local MySQL root socket authentication. The Studio password is separate (12 characters minimum, 72 UTF-8 bytes maximum). Enter the private CIDR of authorized clients if using LAN access; use the local-only mode otherwise. For LAN mode, the completion screen detects the server IP and displays the direct website URL. On a multi-interface host without a clear address, use the server LAN IP manually. For local mode via SSH, use http://localhost:8088/creationstudio/ after installation. HTTPS and custom-domain configuration are outside this installer.

## Upgrading an existing installation

Back up the Studio installation and both the managed world and Studio databases before upgrading. Extract this release separately; do not overwrite the installed application manually. Run `./install.sh`, then select **Repair installation** if already on 3.8.0, or **Upgrade installation** from an older supported release, for the verified registered realm in Maintenance Center. From an older version, alternatively, run `/usr/bin/python3 apply-patch.py` as root from the extracted installer directory, and confirm the displayed Studio database. The existing journaled maintenance routine preserves realm identity and grants, retains generated assets and viewer bundles, creates a protected backup, expands the Studio audit column if necessary, and checks Apache/application health. Once upgraded, Maintenance Center offers **Repair installation** instead.

The explicit supported-version rules include 3.5.0, 3.4.0, 3.3.2, 3.3.1, 3.3.0 and all 3.3.0 previews through Preview 4.3, 3.2.0, 3.2.0-preview1, 3.1.0, 3.0.0, RC12 Preview 6.9.1 and the earlier supported releases. Unknown or conflicting identities remain blocked. Never manually change database grants or identity metadata just to bypass these checks.

## Recovery and operation

Retain extracted assets with their matching checkpoint; do not remove game client data or server databases. Restart the installer to inspect recovery or maintenance status after failure. The root-only install log is `/var/log/creationstudio-install.log`. Follow the on-screen recovery guidance; recovery of some partially completed stages still requires manual diagnosis. Publishing is scoped to the verified realm and retains existing publishing safeguards, including world database backups and worldserver safety checks where required.

See [RELEASE-3.8.0.md](RELEASE-3.8.0.md) for current instructions and limits, [RELEASE-3.7.0.md](RELEASE-3.7.0.md) for portals and NPC services, [RELEASE-3.6.0.md](RELEASE-3.6.0.md) for collection fields and quest markers, [RELEASE-3.5.0.md](RELEASE-3.5.0.md) for package and patrol details, [RELEASE-3.3.0-PREVIEW3.md](RELEASE-3.3.0-PREVIEW3.md) for historical revision instructions, [RELEASE-3.3.0-PREVIEW2.md](RELEASE-3.3.0-PREVIEW2.md) for historical revision and phase provisioning details, [RELEASE-3.3.0-PREVIEW1.md](RELEASE-3.3.0-PREVIEW1.md) for historical preview changes, [RELEASE-3.2.0.md](RELEASE-3.2.0.md) for the previous release, [RELEASE-3.1.0.md](RELEASE-3.1.0.md) for the previous release and [RELEASE-3.0.0.md](RELEASE-3.0.0.md) for release changes, [RC12-PREVIEW6.9.md](docs/history/RC12-PREVIEW6.9.md) for dependency provisioning details, and [README-HISTORY.md](docs/history/README-HISTORY.md) for historical development notes. Historical release instructions may no longer apply.
