# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 7.2

Private test installer, based on Preview 7.1. The installed application version remains **3.7.0**. Existing managed realm, published quests, NPCs, vendor stock, and portal ownership are retained during repair. No new game database schema, grant, client patch, DBC modification, or phase slot is required.

## Portal Studio improvements

- Choose Eastern Kingdoms, Kalimdor, Outland, or Northrend by name. Zone choices are alphabetized and searchable by name or ID; the area selector includes the selected zone and its subareas.
- Each entrance and destination has independent map selection, zoom/pan/expanded view, cursor world X/Y, a draggable placement marker, and orientation in radians or degrees. Optional green dots reference quest-giver spawns; these are not placement or collision validation.
- Choose **Choose on zone map** to sample terrain height using the existing Placement engine. Coordinates from map clicks are rechecked during publication.
- Choose **Paste exact .gps** or **Manual coordinates** to preserve precise standing X/Y/Z and facing (including inside buildings or in basements). A map without imagery can still use exact coordinates. Edit a coordinate to switch to exact/manual placement.
- Default arrival remains the other endpoint. Optionally select a separate landing position within 50 yards in the same zone as that endpoint. A linked return may have its own landing position. The portal object remains at the original endpoint.
- Existing .csportal packages (format 1) remain supported. Portals with independent landing positions use format 2; Preview 7.2 or later is needed to import those. Import reviews display custom positions. Application-only rollback to older portal code is blocked to avoid losing control of extended recipes.
- No new 3D game-object preview is included; the existing appearance selector continues to show source name, entry and display ID. Map imagery is an orientation aid, not a model or collision preview.

Existing safeguards are unchanged: scout all endpoints in game, stop the worldserver and back up both databases before publishing, and restart the managed worldserver after publishing. GM Island remains an outbound-only location; instances and inbound GM Island travel are not enabled. Exact coordinates do not validate water, collision, pathfinding, or access.

## Install

Keep the archive and checksum together. As root on the server:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview7.2.tar.gz.sha256
mkdir -p /tmp/cs370-preview72
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview7.2.tar.gz -C /tmp/cs370-preview72
cd /tmp/cs370-preview72/creation-studio-installer
./install.sh
```

Choose **Repair installation** for an installed 3.7.0. Choose Upgrade for an older supported version. Do not uninstall or reset your realm merely to test this UI update.

## Suggested tests

1. Open Portal Studio and edit an existing portal; verify the saved coordinates and facing are unchanged before publishing.
2. Create a one-way portal by selecting an entrance continent, zone and map point. Select a destination on a different map and verify its selection does not alter the entrance.
3. Zoom, pan, expand, center and drag the marker; optionally enable quest-giver reference dots. Verify the readout and terrain height. Rotate the marker using the slider or degree field.
4. Scout a basement or indoor location in game. Run `.gps` and select **Paste exact .gps** on that endpoint; paste the text, or enter its numbers using **Manual coordinates**. Confirm standing Z is exactly as entered, not the map's terrain Z.
5. For a linked portal, enable optional separate landing locations and offset them from the corresponding portals. Confirm both travel directions in game.
6. Export and import a portal using the existing package workflow; compare actual endpoints, custom arrival Z/facing and restrictions. Test an older format-1 package as well.
7. Check any previously published NPCs and vendors after repair; the prior precision/recovery fixes are retained.

## Local verification

- Full regression suite: **297 tests, 250 passed, 47 environment-dependent skips**, subject to the local test summary below.
- Mock DOM exercised the production portal editor: independent map/area choices, alphabetical/filterable lists, exact GPS/manual coordinates, stale asynchronous terrain results, map click and drag, orientation, map expansion/zoom, quest-giver references, and optional arrival enable/disable.
- Added native PHP compiler tests for separate spawn versus arrival coordinates, terrain recheck, legacy and new package formats, and exact indoor Z. PHP CLI and the actual browser binary were not available in this build environment. The target installer runs PHP lint and native compiler preflights before applying changes.
- Existing simulated maintenance staging, repair/rollback and incomplete-file tests passed; real in-game testing on the managed realm remains required.

GitHub is unchanged pending successful testing.
