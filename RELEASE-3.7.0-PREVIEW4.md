# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 4

Private testing build, December 28, 2026. Based on Preview 3; retains exact GPS placement, existing NPC roles and all previous functionality.

## Compact vendor inventory editor

- Search results and stocked items are now database-style tables with independently scrollable panels capped at ten visible records and sticky headers.
- Existing local item icons, rarity colors, item entry IDs, required levels and gold/silver/copper base buy prices.
- Sort by item name, entry ID, required level or base price. Filter inventory by item name or ID. Sorting/filtering does not change the native vendor slot order.
- Select individual rows, or use the header checkbox to select all available search results or filtered inventory items. Add selected items or all results; already-stocked items are identified and not added twice.
- Remove selected inventory items, or clear the entire draft with explicit confirmation. The 150-item cap remains in force.
- Search results and stocked items sit side by side when there is enough workspace width; otherwise they stack. Narrow screens can scroll the tables horizontally.
- All inventory changes remain in the existing creature draft/publish workflow. The complete unfiltered inventory is submitted on save. Database permissions, NPC ownership, stock recipes, export/import and worldserver behavior are unchanged.

## Install or upgrade

Keep the archive and checksum in the same directory. Back up your world and Studio databases. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview4.tar.gz.sha256
mkdir -p /tmp/cs370-preview4
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview4.tar.gz -C /tmp/cs370-preview4
cd /tmp/cs370-preview4/creation-studio-installer
./install.sh
```

Choose **Repair installation** if you already have 3.7.0, or **Upgrade installation** from a supported older version. No database reset or uninstall is needed. Reload the application after repair.

## Suggested tests

1. Open the existing Grand Quartermaster in Creature Studio, and confirm all existing vendor items appear.
2. Search for more than ten items and add several selected rows. Check both scrollbars and sticky column headers.
3. Sort and filter your stocked items. Select a few visible records, remove them, and confirm only those records were removed.
4. Save, reopen, publish the changes when ready, restart the managed worldserver and verify the vendor's inventory in game.
5. Test Clear Inventory on a disposable vendor; confirm the prompt before clearing. Test the wide and narrow window layouts.

## Verification

280 local tests completed: 234 passed and 46 environment-dependent skips. The mock DOM regression exercised initial stock, sort order, filter selection, add/remove, duplicate prevention, capacity, role switch, confirmed clear and complete form submission. Archive and checksum were verified. PHP CLI, a working local Chromium executable and a live realm were unavailable: the actual rendered layout and in-game publication need testing on the target installation. Installer PHP preflight remains enabled. GitHub is unchanged pending approval.
