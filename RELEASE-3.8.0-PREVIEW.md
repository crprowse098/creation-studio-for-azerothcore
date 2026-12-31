# Creation Studio for AzerothCore — 3.8.0 Community Edition Preview

Private test build based on the released 3.7.0 Community Edition. The public GitHub release has not been modified.

## What's new

- **World Collections** is its own workspace in the main navigation. Expand continents, occupied zones, named collection folders, and content types; the tree displays unique creation counts.
- Collapse the collection tree independently of the main navigation or drag its divider to adjust the width. Expansion, collapse and width preferences persist in the current browser.
- The right-hand table supports search, draft/published filters, sorting, and 10, 25, 50 or 100 records per page. Entry IDs remain distinct by content type.
- Create a named project folder by choosing any available zone. Example: Kalimdor → Tanaris → Hidden Stronghold.
- Select one or more rows and assign them to a named collection. A creation can have one custom collection assignment in this preview; actual geographic membership is independent and may include several zones.
- Creatures use saved placement and known live spawn zones; quests use saved quest log zone, location choices, collection fields and custom creature references; bosses use saved and live placement; portals appear in entrance and destination zones; items can be organized manually. Quest log and NPC search zones are organizational hints, not terrain verification. Unplaced or unspecified records appear under Unassigned when they have no folder.
- Open the existing editor or Manage dashboard from the table. Creating inside a named collection assigns the saved draft to that folder and returns to the selected collection. Editing from Collections returns there after saving. The original draft/publish/deletion protections remain in place.
- Rename or delete folders without deleting any creations or modifying their in-game positions. Existing artwork, fantasy icons, and the established title image are retained.

## Install / upgrade

1. Back up the current Studio database, managed world database, and existing installation.
2. Verify the accompanying SHA-256 file.
3. Extract the archive into a new directory. Run `./install.sh` as root from the extracted `creation-studio-installer` directory.
4. In Maintenance Center, select **Upgrade installation** from 3.7.0. If already running this 3.8.0 preview, select **Repair installation**.

No new world tables, client changes, phase allocations, or MySQL grants are needed for Collections. Folder and membership metadata use the existing Studio audit ledger and are included in normal Studio database backups. A rollback to 3.7.0 hides this feature but does not remove its metadata. Full Studio database purge removes it.

## Suggested test

1. Open World Collections; expand Kalimdor and Tanaris (existing creations should populate the relevant zones).
2. Create the Hidden Stronghold folder, click Creatures, then select **Create Creature**. Save a creature draft and verify that it appears in your collection.
3. Edit that draft, save again, and verify that the folder membership is unchanged.
4. Assign an existing creature and a custom item using the checkboxes and collection selector. Test removal, rename, and folder-only deletion.
5. Collapse and expand the collection tree; resize it and refresh. Confirm that the original navigation retains its independent behavior.
6. Search, filter, change the row count, and confirm that Manage takes you to the original dashboard where publishing and removal remain protected.
7. Test a multi-zone creature or linked portal. It should appear in each applicable zone but count only once per continent and in All creations.

## Preview boundaries

Standalone game object authoring remains deferred; quest-owned collectibles and objects are managed through their quest. Full portable collection or campaign export/import will be a separate feature. Existing quest, creature and portal export/import functionality remains unchanged; collection folders are not embedded in those packages. Test installation and behavior on a non-production realm first.

The installer runs the added World Collections PHP smoke fixture and PHP lint before activation, along with the existing installation checks.

## Preview build validation

The build workspace ran the regression suite: 337 tests, 287 passed and 50 skipped. The new JavaScript interaction harness verified independent collapse, resize, selection, folder dialog, and local preference storage. Python compilation and JavaScript syntax checks passed. The PHP CLI, real browser runtime, root-only permission checks, and live AzerothCore database are not available in the build workspace; PHP fixtures and syntax lint run on the target before activation. This is a preview for testing, not a verified production deployment.
