# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 3

Private testing build, December 28, 2026. Based on Preview 2. No public release or GitHub update.

## Exact GPS placement fix

- The GPS placement picker now lists eligible published Studio-managed custom creatures regardless of creature role. Combat, civilian, vendor, trainer and banker roles use the same public placement rules.
- A manually configured NPC service no longer needs to be adopted just to create its public spawn. Adoption remains necessary to manage externally configured service records within Studio or include them in supported portable packages.
- Creatures owned by World Boss Manager, assigned to private encounters or scenes, or not registered as Studio-managed remain excluded. The picker explains why, including for a selected creature that cannot be placed.
- Exact placement preserves the scouted map, zone, area, X/Y/Z and facing. Spawns use normal public phase 1 and stationary idle movement (combat behavior itself is unchanged). No template or service rows are rewritten by placement.
- Both the locked save/publish path and import enforce the relevant public placement rules. Package format 7 supports exact GPS recipes independently of NPC role. Earlier previews cannot import all newly supported GPS recipes; use Preview 3 or later. Existing supported package formats remain readable.

## Upgrade

Back up the world and Studio databases. Keep the tarball and checksum together. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview3.tar.gz.sha256
mkdir -p /tmp/cs370-preview3
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview3.tar.gz -C /tmp/cs370-preview3
cd /tmp/cs370-preview3/creation-studio-installer
./install.sh
```

Choose **Repair installation** for an existing 3.7.0 installation, or **Upgrade installation** from a supported older release. Keep the verified managed realm selected. No database reset, uninstall, grant changes or client modifications are required for this fix.

## Test

1. Open Creature Dashboard and select the Grand Quartermaster (910000), then Location & spawns.
2. Choose Exact GPS placement (or GM Island from the zone list). The quartermaster should be available when the creature is Studio-managed and not reserved.
3. Select GM Island and enter or paste your actual in-game GPS values. The earlier scouting coordinates were map 1, zone 876, area 876, X 16231.103, Y 16290.374, Z 31.42793, orientation 3.1556756 radians. Verify they still match your intended location.
4. Save exact GPS placement draft; take a backup and stop the managed worldserver before publishing. Restart after publication.
5. Verify location, orientation, existing NPC flags and service behavior. Test an ordinary custom combat creature at a safe scouted location; it should retain its combat attributes and have no idle patrol.
6. Try selecting a private scene actor; the picker must show the reason it cannot be placed. Export/import a supported standalone creature with GPS to verify its new local creature and spawn IDs, XYZ and orientation.

GPS placement does not validate collision, water or pathfinding. For patrols, use zone map placement. GM Island is not itself an account-level access restriction: native services are available to eligible players who can reach them.

## Verification

The local Python/JavaScript test suite completed 277 tests: 232 passed and 45 environment-dependent skips. PHP CLI and a live AzerothCore realm were unavailable on the build host. Install/repair runs the PHP lint and new mock GPS fixture before deployment on Debian. Live publication and service interactions still need realm testing.
