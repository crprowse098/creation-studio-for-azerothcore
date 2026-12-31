# Creation Studio for AzerothCore — 3.8.0 Community Edition Preview 3

Private test installer. Includes Preview 2 and the prior 3.7.0 release. GitHub's public release is unchanged.

## Collection tree and visual refinements

- Show only occupied continents/zones and intentionally created folders. Keep the collapsible, resizable, height-aligned Collections pane.
- Quests and quest chains retain their individual names. Expand a quest to see categories and counts, not long lists of individual creatures, items or objects.
- Select a category to see its actual contents and existing references in the central workspace; independently placed creations remain under their geographic location.
- Keep the original Creation Studio title image on the main landing dashboard at the compact dashboard size. Remove repeated title plaques from sub-dashboards and World Collections. Keep the approved icons, fantasy illustrations, login and installer design.

## Game Object Studio — initial native object builder

- Start from an existing native decoration (type 5) or treasure chest (type 3); search by name, template entry, display ID or model path. Validate the display against local WotLK GameObjectDisplayInfo.dbc. Source behavior is not copied.
- Set a custom name, scale (0.25–3), and editable proposed ID. Up to twelve independent placements per template, using the map terrain picker or scouted exact GPS/manual coordinates and facing; set respawn time per placement.
- Ordinary chests can hold up to sixteen existing item entries with independent chance and quantity ranges. These are shared native chests, not personal or quest-specific loot.
- Save to draft; publish, duplicate, edit, discard, unpublish and delete from the dashboard. Published revisions retain placement GUIDs where possible and check exact ownership, including worldserver's supported same-zone area refinements. Refuse external edits, ID conflicts and unsupported dependencies.
- Objects appear in World Collections under their actual locations. Quest-generated collectibles remain managed by Quest Studio.

No added world tables, account grants, phase bits, client patches or core modifications. Native game assets are not distributed with the installer. This preview does not include doors, destructible buildings, a construction grid, a new 3D object renderer, or standalone object export/import. Registered display IDs are not a guarantee of model rendering or reliable collision. Scout and test every placement in game.

## Install or repair

Back up the world and Studio databases, stop the managed worldserver before publication, and verify the supplied SHA-256 checksum. Extract into a new directory and run the installer as root. Use **Repair installation** from either 3.8.0 preview or **Upgrade installation** from 3.7.0. No reset or uninstall is needed. Older application-only rollback is blocked after enabling the object builder; retain coordinated backups of the application and databases.

## Test plan

1. Sign in; confirm the main dashboard displays the compact title and sub-dashboards no longer repeat it. Check existing artwork and icons.
2. Open World Collections, expand Kalimdor → Tanaris or another occupied zone. Check that standalone creature names appear only in the center table. Expand a quest and click Creatures, Items, or Objects; verify the related records and references.
3. In Game Object Studio, create a decoration using a validated stock template, add a scouted placement, save and verify its draft. Add a second placement if desired.
4. Create a treasure chest with an existing item, such as 13872, set chance to 100% and quantity to 1. Place it, save, select Publish from the dashboard, stop the worldserver and take backups before confirming. Restart; verify appearance, location, facing, right-click interaction, loot and respawn as an ordinary player.
5. Stage and publish a location/loot revision, then unpublish and republish, and finally remove the test object. Verify unrelated original objects stay untouched. Test an ID collision and recover the form without losing the entered fields.
6. Recheck existing quest and creature package, patrol and portal workflows.

## Validation

The local regression suite ran 344 tests: 293 passed, 51 skipped. The JavaScript syntax and available interaction harnesses passed. PHP CLI, a browser executable and a live AzerothCore realm are not available in this workspace. The installer runs PHP lint and the new object builder smoke fixture on the target before activation; live PHP/MySQL and in-game behavior must still be verified before a final release.
