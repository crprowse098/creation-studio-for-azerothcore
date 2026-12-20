# Creation Studio for AzerothCore 3.2.0 — Community Edition

This release builds on Community Edition 3.1.0 and the 3.2.0-preview1 feature preview and adds Creature Discovery Explorer under Reference Browser. No new world or Studio tables are introduced.

## Discovery

- **Unspawned creatures:** find templates without permanent spawn rows in the managed world schema. Search by creature name or entry, filter by rank and display availability, and inspect level, AI, script, quest, difficulty and known summon references. Recognized alternate spawn columns, multispawn rows and weighted spawn/group entries are checked. Unknown schemas fail closed, rather than claiming that creatures are unused.
- **Client display catalog:** inspect local 3.3.5a DBC display records, model paths, texture names, model-family variants and current template assignment. The files are read from the installed server DBC directory; no game assets are distributed.
- **3D preview:** requires the Complete profile. Some models and extra-display NPC appearances cannot be rendered by the existing viewer.
- **Create:** select an unspawned template to open Creature Creator or World Boss Manager (Maps or Complete). Eligible display-only records open Creature Creator with a validated single display override; choose an existing template for creature type, then publish a new custom template and use it in World Boss Manager if desired. Server model metadata and a recognized local model path are required. Unsupported extra-display appearances remain preview-only. Always verify appearances in game.

Unspawned and unassigned are database observations, not proof of never-used or unreleased content. SQL and C++ scripts, runtime summons, transformations, spawn-level overrides, spell effects and other references may exist outside the checked sources.

## Upgrade / installation

1. Test on a disposable realm or take a coordinated snapshot and database backup. Stop the managed worldserver before publishing any custom creature.
2. Verify the SHA-256 checksum; extract the archive into a **new** directory.
3. Run `sudo ./install.sh`, or `sudo python3 apply-patch.py` for a registered deployment. In Maintenance Center choose **Upgrade** for 3.1.0 or 3.2.0-preview1 and confirm the exact Studio database. An already registered 3.2.0 installation uses Repair.
4. The existing journaled frame refresh makes a protected Studio database and application backup. It preserves configured realm, datasets, game DBs and existing viewer bundles. The target installer lints PHP before activation during maintenance.
5. Log in and open Reference Browser → Creature Discovery Explorer. Test both tabs; choose a known unspawned template and a display ID. Confirm that the selected template is carried to the creator. Test publishing a **new** custom entry only after stopping worldserver and backing up the world DB.
6. If the upgrade fails, use its Maintenance Center rollback to the previous compatible backup. The existing rollback process restores application files/identity, not arbitrary world data changes; use your coordinated snapshot for a full game-data rollback.

## Validation limits

Run the included test suite on Debian with PHP CLI and perform live AzerothCore / Sargon validation before production use. Catalog results depend on your core schema and local files. The project retains the approved banner design with consistent release branding.

No client patches, modified MPQs or DBCs, modified executables, or player downloads are required.
