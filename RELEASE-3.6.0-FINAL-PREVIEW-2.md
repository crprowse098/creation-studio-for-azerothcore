# Creation Studio for AzerothCore — Community Edition 3.6.0 Final Preview 2

December 24, 2026 · Private maintainer test build, not yet a GitHub release.

## Changes since Final Preview

- Creature editing now shows no shared-template warning for an unused creature, an informational usage count for a single use, and a warning with explicit confirmation when multiple uses are detected. Published live spawn GUIDs, staged placements and quest assignments are counted without double-counting a Studio/world reference to the same quest or a quest-owned placement that already represents that quest. Save and Publish both recheck usage. Existing ownership, dependency and published scene actor safeguards remain.
- Item icons use a new local index of ItemDisplayInfo.dbc and existing BLP assets. The resolver checks all matching case-insensitive Interface/Icons directories (including differently capitalized names), supports missing or corrupt candidate textures, and caches converted PNGs outside the webroot. The supplied display-ID 929 example is covered by a synthetic regression fixture. Both the item creator and reference browser use the existing authenticated icon endpoint.
- Find Existing Creature Abilities and the shared creature/world boss combat ability editor display local spell names, icons, descriptions and aura text where available. Cast time, cooldown, duration, range and resource cost are read from supported WotLK DBC records. Fixed tooltip variables are expanded only when the indexed information permits a conservative substitution; unsupported or scaling variables remain visible. The UI marks database overrides and labels these details as baseline data, not a prediction of live combat behavior. Ability ID validation and publication mechanics are unchanged.
- Fresh installs and maintenance Repair/Upgrade build the optional index from installed files. Missing assets or unsupported metadata yield a graceful fallback. Standard installations can use the existing server DBC copy for text when available.

The application version remains **3.6.0**. No new game database privileges, schema, package format, downloaded game assets, or client file changes are introduced. The previous preview's collection fields, markers, exports/imports, patrols, quest scenes and UI changes are retained.

## Install / repair

Export important custom content and take coordinated world and Studio database backups first. Extract in a fresh directory:

```bash
sha256sum -c creation-studio-for-azerothcore-3.6.0-community-edition-final-preview-2.tar.gz.sha256
tar -xzf creation-studio-for-azerothcore-3.6.0-community-edition-final-preview-2.tar.gz
cd creation-studio-installer
./install.sh
```

Run as root on Debian. Select **Repair installation** if already on 3.6.0; otherwise use Upgrade for a registered supported older installation. No need to reset the world database or uninstall. After maintenance, hard-refresh the browser.

## Maintainer acceptance checklist

1. Creature Dashboard: open an unused creature and confirm there is no shared-template warning or required confirmation. Try one spawn/quest association (informational) and a template with two actual uses (warning and required checkbox on both Save and Publish).
2. Create Item and Reference Browser: search Bundle of Wood (13872, display 929) and verify the icon from the installed Interface/Icons directory. Search a few other items; missing icons must not break the page. Stock-client limitations for custom item IDs remain.
3. Reference Browser → Creatures → Find Existing Creature Abilities: select a known creature and verify icon, description, aura and stats where present. Test a DB override if available; the preview must explicitly indicate it.
4. Create/Edit Creature and World Boss: search for a spell, select it, add it, then change an existing spell ID. Ensure the preview follows the selection, and usual ability/loot save and publishing work.
5. Verify an existing collection quest and package import using the disposable test realm. No new game-client changes are needed.

Source schema reference: [AzerothCore Spell.dbc documentation](https://www.azerothcore.org/wiki/spell). Actual spell behavior can differ due to level, scripts, overrides and core logic.

## Verification

Built from the previous private Final Preview (SHA-256 45ea8f7908fe84f8c70305ca0c351f35717156ecd79717121b05375d14c9419e). Synthetic DBC/BLP regression tests check duplicate case directories, corrupt-candidate fallback, actual BLP-to-PNG conversion, cache reuse, read-only source files, valid spell fields, unresolved tooltips and server-only fallback. Node checks cover the shared preview, stale input handling in the existing reference editor, and previously tested UI. Full local suite: 266 tests, 224 passed, 36 skipped, 6 could not execute because PHP CLI is missing; no assertion failures. PHP CLI and a live realm are not available in the build environment; installer-side PHP lint and smoke checks, including the new shared-template confirmation fixture, run before activation on Debian. Live browser, real asset and in-game verification are pending.

No changes pushed to GitHub; release only after maintainer approval.
