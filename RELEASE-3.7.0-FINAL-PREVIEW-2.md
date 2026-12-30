# Creation Studio for AzerothCore — 3.7.0 Community Edition, Final Preview 2

Private review build. Version remains 3.7.0. It includes Fantasy Preview 4 and all preceding 3.7.0 improvements (NPC services, native portals, GPS placement and patrols, staged publishing, consistent dashboard layout, illustrations and prominent actions).

## Form usability
- Context-sensitive help buttons on application and installer inputs, with keyboard and mouse access. Existing curated quest tips remain intact; unfamiliar fields use their visible label and available limits.
- New quest, creature, item, world boss and portal entry IDs are suggested from their respective custom ranges. Suggestions consider live content, saved drafts and staged import reservations. A portal normally starts at 920000; a creature, boss, quest or item starts at 900000. The suggested value is editable and rechecked when saving. World bosses share the creature entry namespace. Existing saved IDs and native spawn GUIDs, internal trigger and route IDs remain managed, not renumbered.
- Supported editor saves return field-oriented validation errors without refreshing the form. Invalid controls and related tabs are highlighted and focused, while unrelated form state and dynamic controls remain in the page. Unclassified database or validation failures appear at form level rather than marking unrelated fields.
- A temporary browser-local recovery copy is available for supported editors in the same authenticated session, for up to 24 hours. Passwords, CSRF and other security tokens, and publication confirmations are excluded. Successful saves clear recovery. Changed saved revisions are not overwritten automatically. Completed collection fields, quest map markers, actor layouts and patrol routes have recovery hooks; unfinished map drawings, dynamic timeline/ability/loot rows and some dependent lookups may require manual reconstruction after a reload. The original browser page is the best place to correct errors without losing any data.
- Explicit dashboard publishing, live ownership checks, backups and stopped-worldserver confirmations are retained. No client modifications or database schema change are introduced by this preview.

## Install and test
For an existing 3.7.0 installation, use **Maintenance → Repair**. For an earlier supported release, use **Upgrade**. Keep your existing backups. Do not uninstall just to test this preview.

1. Create a quest, creature, item, boss and portal. Verify the suggested IDs, substitute a free manual ID and confirm an occupied entry is rejected without losing the form. Save, then check the dashboard.
2. Test help on numeric, text, selector and checkbox fields, including the installer. Verify the main banner, artwork and primary action buttons are unchanged.
3. Deliberately submit a missing required field or a duplicate ID. Correct the highlighted error, save and verify unrelated field content, scene steps, rewards, vendors and route data are intact.
4. Reopen a supported unsaved editor in the same session and test the recovery notice. Review complex entries before saving. Verify that a successful save clears the notice.
5. Publish from the respective dashboards after the usual backup and worldserver stop. Re-test linked portals, portal quest restrictions, vendors, exact GPS placement and patrols. Export and import a quest and creature package on a test realm.

The packaging environment lacked PHP CLI and a functioning Chromium binary. PHP syntax/fixture validation is run by the installer before maintenance activation; live MySQL, browser behavior and in-game verification must be completed on the test realm before public release. The Python/Node regression suite is included.
