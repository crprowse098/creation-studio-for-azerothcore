# Creation Studio for AzerothCore — 3.7.0 Community Edition
## Private NPC Services preview · December 28, 2026

Built from the existing 3.6.1 private preview. This is a testing archive, not a published GitHub release. The prior public releases remain unchanged.

### Create and manage NPCs

- **Creature role & NPC services** in Create Creature and Edit Creature. Choose Combat creature, Civilian, Quest/scene actor, Vendor/quartermaster, Trainer, or Banker.
- Non-combat roles use normal rank, friendly faction 35, non-attackable, stationary templates and no combat loot, money or abilities. Quest/scene actors do not automatically receive quest-giver flags; Quest Studio authorizes that flag when required.
- Vendor editor searches existing item templates by name or exact entry, with armor categories (cloth, leather, mail, plate, shields), weapons, consumables and minimum required level. Add selected entries or all displayed results. Remove entries individually. Up to 150 unique items per vendor, with unlimited stock and existing item template BuyPrice. Optional equipment repair service.
- Trainer role connects the creature to an existing trainer curriculum; no original spell or trainer rows are edited.
- Banker role uses the native bank interface. Creature Library identifies configured roles.

### First GM Island test

1. Upgrade the existing installation through the installer Maintenance Center. Back up both the managed world and Studio databases first. No database reset or uninstall is required.
2. Create or edit the **Grand Quartermaster**, set a subtitle such as Armor & Supplies, then select Vendor / quartermaster. Clear existing combat abilities, loot, and money if converting an old combat template. Select items and acknowledge the native service access notice. Save/publish with the worldserver stopped.
3. Open Creature Library → Location & spawns. Select the **GM Island · exact GPS placement** form. This exact-coordinate form is independent of the zone map selection. Use a personally scouted Map 1 / Zone 876 standing position.
4. For the previously scouted location: X 16231.103, Y 16290.374, Z 31.42793, facing 3.1556756 radians. Verify in game before saving. Unlike terrain-sampled positions, the standing Z is retained. The form does not validate collision, buildings or paths.
5. Save the draft, then Publish public spawn after confirmation. Restart the managed worldserver and test a purchase, repair if enabled, and another NPC role. These are permanent phase-1 spawns and do not use a private quest phase.
6. Test export, then independently import the package to make a copy. The new package format 7 carries NPC role, vendor stock item references, native trainer association and a curriculum fingerprint, and exact GPS coordinates. Item definitions are not exported. Destination items and trainer curricula must match. Existing role-managed NPC changes are not overwritten automatically; import a copy or review changes manually.

### Ownership and installer

The installer grants only realm-scoped INSERT, UPDATE, DELETE on npc_vendor and creature_default_trainer in addition to existing publishing permissions. Trainer and trainer_spell are read-only. Existing live vendor and trainer rows must match Studio's saved ownership before changes are made. Publication remains transactional. Deletion removes owned service rows only after existing spawn and quest safeguards are met; restore retains role metadata. Clean-world reset recovery checks for orphaned native service records. A rollback from this preview to an older application requires matching pre-upgrade application and database backups.

### Boundaries

- Native vendor/bank/trainer functionality is available to eligible players who reach the NPC. GM Island location does not restrict accounts to GM security levels. True GM-only account authorization, one-click equipment sets, free-price overrides, custom gossip menus, and teleport services are deferred. Item prices are not rewritten. Native client purchase and equipment requirements still apply.
- No new game client files or AzerothCore source changes.
- This is a preview. The local build environment has no PHP CLI or live MySQL/AzerothCore realm. The installer retains PHP lint and database-free fixture checks before deploying, including a new role/GPS recipe fixture. The Python and JavaScript test discovery completed 273 tests with 44 environment-dependent skips (229 passed). Live service interaction, PHP lint and database-backed verification remain to be tested on Debian.

### Install

Place the archive and SHA-256 companion in the same directory. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-npc-services-preview.tar.gz.sha256
mkdir -p /tmp/cs370-npc
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-npc-services-preview.tar.gz -C /tmp/cs370-npc
cd /tmp/cs370-npc/creation-studio-installer
./install.sh
```

Select the verified existing realm and **Upgrade installation**. If already running 3.7.0, select **Repair installation**. Keep the existing database content. Do not manually broaden database permissions.
