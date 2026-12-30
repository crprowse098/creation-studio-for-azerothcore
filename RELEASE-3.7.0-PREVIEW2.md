# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 2

Private testing build, December 28, 2026. Builds on the NPC services preview. No public release or GitHub push.

## What's new

- **Zone navigation:** readable zone names, alphabetical within Eastern Kingdoms, Kalimdor, Outland and Northrend. Find zones by name or ID in the map selectors for creature/quest placement, World Boss Manager, quest markers, collection fields and the spawn explorer (which retains its separate continent selector).
- **Exact GPS placement:** Creature Locations & Spawns exposes a dedicated exact GPS workflow even without a generated zone image. GM Island has an explicit entry in the public placement zone dropdown and a preset in the GPS editor.
- Enter or paste the in-game `.gps` output. Map, zone, area, world X/Y, standing Z and orientation are preserved. Suitable for scouted standing positions inside buildings on supported normal world maps. Exact GPS is limited to stationary public non-combat NPCs. It does not verify water, building collision or pathfinding, or support dungeon instances. Public spawns use phase 1, not a quest-specific phase.
- **Existing service adoption:** for independent Studio-managed creatures with externally set native Vendor, Trainer or Banker flags, open Edit Creature and review the detected service. Adoption writes Studio ownership metadata only, not live service rows. A backup and explicit ID confirmation are required. Empty vendors are allowed, and may receive inventory later. Adoption refuses unsupported mixed flags, scripts, external conditions, limited-stock, extended-cost or nonstandard-slot inventory rather than changing it.
- Existing NPC packages remain format 7. The previous preview supports only GM Island GPS recipes; Preview 2 is required for general GPS recipes. Exact GPS placement is validated again at publish/import. Supported native service options and dependencies remain portable.

## Install or upgrade

Keep the archive and checksum in the same directory. Back up the world and Studio databases. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview2.tar.gz.sha256
mkdir -p /tmp/cs370-preview2
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview2.tar.gz -C /tmp/cs370-preview2
cd /tmp/cs370-preview2/creation-studio-installer
./install.sh
```

Select the verified existing realm. If already on 3.7.0, choose **Repair installation**. For an older supported release, choose **Upgrade installation**. Existing content, realm identity and assets should be retained through the normal maintenance process. Do not uninstall or reset the database just to test this preview.

## Test the Grand Quartermaster (910000)

1. Open Creature Dashboard > edit Grand Quartermaster. If the record still has externally set NPC flag 128, review **Existing NPC service detected** and use **Adopt existing NPC service**. If flags have been reset, select Vendor / quartermaster normally, save and publish the role.
2. Add the desired vendor inventory and publish changes. If an adopted NPC was rank 1, the next normal publish will normalize it to rank 0 for portable packages.
3. Open Creature Locations & Spawns for the creature. Choose **Exact GPS placement (GM Island / buildings)** or choose **GM Island — exact GPS** in the zone selector.
4. Select Grand Quartermaster and the GM Island preset. Use the locally scouted coordinates: Map 1, Zone 876, Area 876, X 16231.103, Y 16290.374, Z 31.42793, orientation 3.1556756 radians. Verify against the in-game position before publishing.
5. Save exact GPS placement draft, then publish the public spawn with backup/offline confirmation. Restart the managed worldserver. Verify location, facing, vendor inventory and normal buyer eligibility in game.
6. Test zone sorting and search in existing editors, then export/import a standalone stationary NPC package to verify the role and GPS spawn are restored.

**Security:** GM Island is not an account-security restriction. Native NPC services can be used by eligible players who reach them. No client patches, modified executables or core changes; no manual database grant expansion.

## Verification

The local Python/JavaScript suite completed 275 tests, 231 passed and 44 environment-dependent skips. GPS parsing, alphabetical grouped zone population and the existing multi-field collection editor were exercised. PHP CLI and a live realm are not available in the build environment; the installer runs its PHP lint and recipe fixtures on the Debian server before deployment. The adoption transaction and in-game interaction are not yet live-tested.
