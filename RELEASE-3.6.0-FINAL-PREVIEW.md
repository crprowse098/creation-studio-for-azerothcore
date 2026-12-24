# Creation Studio for AzerothCore — Community Edition 3.6.0 Final Preview

December 24, 2026 · Private maintainer preview. **Not a published GitHub release.**

## What's changed since Test 5

- **Creature Studio:** Edit opens a dedicated full-width workspace instead of expanding an editor inside the Creature & Item Library. General, Combat & movement, Abilities & Combat AI, and Loot & Rewards have separate tabs. Save changes stages the existing revision; Cancel returns to the library without saving. Publish Changes and Discard Changes remain in the library. Existing published scene actor locks, template ownership, dependencies, and deletion checks are unchanged. Location and patrol editing remain in the existing Location & spawns workspace. This does not introduce a new creature appearance-editing operation.
- **Item Studio and Reference Browser:** item icons from already-extracted local client assets are prioritized, with compact previews and lazy-loaded result thumbnails. Missing icons have a fallback. Where metadata and the installed viewers support a model, 3D is now opt-in rather than an automatically loaded empty pane. Mount previews retain the mount display selector; applying appearance still uses the inventory item's display ID, not its mount model ID. Item edits stay in their separate workspace. Custom inventory IDs can still show a red question mark in the stock client.
- **Game objects:** standalone Game Object Studio creation/relocation is deferred. The sidebar entry and direct mutation actions are disabled. Existing world objects and their ownership records are preserved; the read-only Game Objects browser, quest object credit validation, Collection Fields and Map Markers remain available.
- **Version:** 3.6.0, Final Preview. The application and installation wizard show the current version, with a UI version label placed over the retained 3.5.0 banner artwork. The raw banner images are unchanged. No new database privileges, schema changes, game assets, or package format changes in this preview.

## Retained and tested by the maintainer

Test 5's safe recovery after an intentional reset, normal installation, quest-chain import, collection field creation/import, publication, pickup, and turn-in. Test 4's standard collectible interaction Lock ID 43, collection-only revision handling, and portable format-6 packages are retained, as are the native map marker editor, creature/public spawn/patrol export and import, 48-step scene timeline, and managed quest publishing. See RELEASE-3.6.0-TEST.md for details and limitations of each feature.

## Upgrade from Test 5

1. Export custom content you want to retain. Take coordinated backups of your managed world and Studio databases. Keep the tested Test 5 installer.
2. Put the archive and its matching .sha256 file in the same directory on Debian. Run:

   ```bash
   sha256sum -c creation-studio-for-azerothcore-3.6.0-community-edition-final-preview.tar.gz.sha256
   tar -xzf creation-studio-for-azerothcore-3.6.0-community-edition-final-preview.tar.gz
   cd creation-studio-installer
   sudo ./install.sh
   ```

   Use a fresh extraction directory, not the directory from a previous test.
3. In Maintenance Center choose **Repair installation** if already using 3.6.0, or Upgrade installation for a registered older version. Do not reset the world database or uninstall for this routine preview.
4. Refresh the application in your browser after the installer completes.

## Final-preview checklist

- From Creature Dashboard → Edit on a regular managed creature, switch tabs, change name/combat or loot, save, and check that Publish Changes appears. Publish after stopping the worldserver and taking a backup; restart and verify in-game. Verify Cancel and Discard Changes. Confirm a published scene actor still links to its scene rather than opening an editor.
- Create Item: search Bundle of Wood (13872) or another item with a local icon. Select a result, check icon and appearance-only action; make sure item fields stay unchanged until explicitly edited. Try a mount and optionally show its 3D preview. Check existing item-edit mode and Reference Browser → Items.
- Confirm standalone Game Object Studio is absent from the sidebar; the Game Objects reference catalog remains available. Open a collection quest, check its fields, marker polygons, and published status.
- Export one collection quest or chain; optionally import as an independent copy on a disposable realm and publish. If verifying uninstall after a deliberately clean world reset, use the Test 5 reset-specific recovery workflow and preserve backups; do not manually clear ownership records.

## Verification

The source was built from the Test 5 archive whose SHA256 is e9b66559978ca93da7f659c4497e4ec367bcb0f83337f20856dce3726aa11881. Full local Python test suite: 260 tests, 219 passed, 35 skipped, 6 could not execute because PHP CLI is unavailable, and no assertion failures. Node syntax and simulated DOM interaction checks passed for the dedicated editor tabs, item icon-first state, mount toggle, stale requests, and retained creature/object reference browsing. Actual PHP render/lint, full graphical browser verification (Chromium binary unavailable here), MySQL and in-game verification of this UI preview are pending; the installer retains Debian PHP lint and smoke tests.

No changes have been pushed to GitHub. Publish only after maintainer approval.
