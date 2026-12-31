# Creation Studio for AzerothCore — 3.8.0 Community Edition Preview 5

Private test installer containing Preview 4 and all earlier 3.8.0 work. The public GitHub release is unchanged.

## Changes

- **Vendor save:** permanently incorporates the confirmed hotfix for forms with a submit button named `action`. AJAX saves read the actual HTML action attribute rather than a named form control. Failed saves still retain form values.
- **Vendor search:** enter any positive whole-number limit (defaults to 150), or check **All**. The compact number box and All preference are remembered in the browser. Matching totals are shown separately from the number loaded. Results load in batches of up to 500 and display in pages of 150, with existing ten-row scrolling tables. Select across pages, sort, and add results without duplicate stock entries.
- **Vendor capacity:** AzerothCore has a native maximum of 150 distinct stock entries per vendor. Search results are not limited to 150. If a selection will not fit, Studio asks before adding the available number of entries, then reports the exact number skipped. Existing inventory order and publishing validation are preserved.
- **Local item tooltips:** hover over or focus an item icon in vendor search results or inventory, the reference browser, creature loot explorer, world boss loot editor, or item appearance search. The tooltip uses the actual item entry, not its shared display ID. It includes available quality, stats, damage, sockets, item and level requirements, effects and base prices. The local asset index resolves existing spell descriptions and gem/socket bonus names when supported DBC data is available. Unavailable effect names are shown by ID; complex spell calculations, set bonuses and realm-specific overrides are not simulated. No Wowhead requests or client patching.

## Installation

If you already have 3.8.0, select **Repair installation**. For 3.7.0, select Upgrade. Verify the SHA-256 checksum, extract the fresh archive, and start the installer as root. The existing Studio database and published content are preserved by the normal maintenance flow; no uninstall or realm reset is required. No new grants or world-data schema changes are introduced. The installer refreshes the optional local asset preview index.

## Test checklist

1. Open the published mount vendor, search for mounts, hover over an item icon and then its name. The tooltip should appear only on the icon (or keyboard focus), and close on leaving it. Check the stocked side too.
2. Enter 322 as the maximum, search for a sufficiently broad category, switch result pages, select items across pages, and test All. Reload the editor to check that the preference persists.
3. If more items are selected than the vendor can hold, confirm or cancel the capacity prompt. Verify no duplicate entries or existing stock removal.
4. Add a small number of items to the mount vendor, save the draft, and publish it from the dashboard. Restart the worldserver as appropriate and confirm the stock is available in game.
5. Hover over enchanted items, gems, mounts, weapons and armor. Verify the tooltip agrees with the underlying realm data and local DBC, including when optional DBCs or a particular icon are unavailable.

## Validation

351 automated tests ran: 298 passed, 53 skipped, zero failures. The vendor-state, icon-only tooltip, existing reference layout, synthetic DBC indexing and form-action checks passed. PHP CLI and the actual Chromium browser binary were not available in the build workspace; the new PHP smoke fixture and existing PHP lint/smoke checks execute on the target installer. Live realm and visual validation remain part of preview testing.
