# Creation Studio for AzerothCore — v3.7.0 Community Edition

**Release date: December 30, 2026**

Creation Studio 3.7.0 expands world-building and improves the creation-to-publication workflow. Build services, patrols and travel networks on an existing AzerothCore WotLK 3.3.5a realm while continuing to use the original, unmodified client.

## What's new

### Portal Studio
- Dedicated portal dashboard and separate creator, with clear one-way and linked two-way arrows.
- Choose supported portal appearances, preview models where available, and place entrances and destinations independently using searchable maps, exact GPS or manual coordinates, including interiors.
- Native right-click or walk-through travel, optional linked return, level/faction/rewarded-quest restrictions, independent automatic landing offsets, and manually adjustable destination and return landings.
- Edit, save drafts, publish, disable, duplicate, remove and share supported portal packages. Walk-through landing clearance is checked before publication to prevent immediate return loops.
- Inbound travel to GM Island and instance destinations remains disabled. GM Island continues to support eligible public NPC placement. Some game-object appearances have no compatible 3D model.

### NPC services and movement
- Combat, civilian, scene-actor, vendor/quartermaster, trainer and banker roles; native NPC services, read-only existing trainer curricula, and optional vendor repair service.
- Searchable, sortable, scrollable vendor inventory with icons, selection and bulk removal.
- Exact GPS public spawn placement, including outside mapped imagery and indoor standing positions; searchable alphabetical zone selectors.
- Stationary, random roaming, circular, back-and-forth and custom waypoint patrols; illustrated Movement & Patrol actions and separate movement drafts.
- Verified native spawn precision, same-zone child-area reconciliation, reviewed relocation and stale-placement recovery. Owned NPC services, spawn locations and supported patrol recipes are retained by compatible quest/creature packages; remap local IDs during reviewed import.

### A consistent creation workflow
- Create and edit content, save drafts, and publish from its dashboard under the existing backup and stopped-worldserver safeguards. Deployment tools support reviewing staged changes before applying them.
- Consistent gold action buttons, responsive workspace, compact secondary dashboard branding, larger medieval illustrations, and the original main banner.
- Fantasy login screen with the approved castle landscape, original title banner, heraldic divider and gold sign-in button. The existing authentication and help behavior are retained.
- Contextual help for inputs, editable next-available custom IDs for supported creators, live/draft/import collision checks, validation highlights, and form-state retention on supported failed saves. Same-session browser recovery is available for supported editors; unfinished drawings and some dynamic rows cannot be automatically reconstructed after reload.

### Installer and compatibility
- Complete installation by default for new installs; existing installation profiles are retained. A bounded, scrollable dependency log and wider responsive workspace improve the installer and application.
- Maintenance preserves realm identity, existing data and generated viewer assets, creates protected backups, validates ownership and privileges, and checks staged application health. Includes the portal maintenance preflight and rollback fixes.
- Existing 3.6.0 quests, markers, collection fields, scenes, packages and creature patrols remain supported. New package formats support NPC services, GPS placements and movement; older supported packages can still be imported.
- No game client modification, custom MPQ, client patch, or AzerothCore source change required. Use your own original client assets. Public ordinary NPCs and portals use native phase behavior without allocating a new encounter phase.

## Install or upgrade

Download the installer and companion SHA-256 file:
- `creation-studio-for-azerothcore-3.7.0-community-edition.tar.gz`
- `creation-studio-for-azerothcore-3.7.0-community-edition.tar.gz.sha256`

On Debian 13, keep both files together, verify the checksum, extract and run:
```bash
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition.tar.gz.sha256
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition.tar.gz
cd creation-studio-installer
sudo ./install.sh
```
Do not proceed if the checksum fails. For an existing realm, back up the managed world and Studio databases first. Choose **Upgrade installation** for an earlier supported version (including 3.6.0/3.6.1), or **Repair installation** if testing a 3.7.0 preview. Follow the installer and publishing confirmations; do not reset or uninstall to upgrade.

See [INSTALLATION.md](INSTALLATION.md), [CHANGELOG.md](CHANGELOG.md), and [README.md](README.md). True escort quests and custom dungeon instances are not part of this release. Terrain/map preview is not a collision or pathfinding guarantee; scout exact locations in game.

## Verification
The included automated regression suite covers ownership, packages, portal compilation, movement, installer maintenance and editor behavior. The release packaging environment does not provide PHP CLI or a functioning Chromium binary; the installer and Debian CI run PHP checks, and PHP/browser and in-game behavior should be verified on a test realm before production use.

Creation Studio is an independent project created and maintained by Christopher R. Prowse. Original authorized software contributions are licensed GPL-3.0-only; separate game assets and artwork retain their respective rights. See LICENSE and THIRD-PARTY-NOTICES.txt.
