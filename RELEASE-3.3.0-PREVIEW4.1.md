# Creation Studio for AzerothCore — Community Edition 3.3.0 Preview 4.1

**Enhanced Humanoid Rendering — development preview — December 21, 2026**

This release builds on Preview 4 and addresses the white humanoid model reported in the Creature Reference Browser for Garrick Padfoot (creature entry 103, display ID 2073). It does not update or distribute any WotLK game assets. All appearance data is read from your existing, unmodified local 3.3.5a client files.

## What's changed

- Read the build-12340 `CreatureDisplayInfoExtra.dbc` 21-field layout and resolve character race, sex, skin, facial details, hair and armor display IDs.
- For NPCs using character-model paths, apply the existing named baked NPC texture directly from `Textures/BakedNpcTextures`, and use the character renderer's geoset selection, hair textures, capes, helms and shoulders. This avoids the former all-geosets, untextured appearance.
- If a baked sheet is missing or fails to decode, attempt the existing character texture compositor using local client textures and show a fallback notice. Missing required files or unsupported races can still produce a clear error. Ordinary monster skin variation and scale handling is unchanged.
- When a creature entry is known, the viewer asks the authenticated reference API for one deterministic equipment set from `creature_equip_template`; the selected display must belong to the same creature template. The server resolves item display IDs and inventory types using read-only queries. The renderer can attach supported held items using the existing model attachment system. Reference Browser, Creature Creator, World Boss Manager, Spawn Explorer and template discovery pass entry context. A display-only discovery preview does not guess equipment.
- This is a template preview: the lowest available equipment-set ID is selected, not every random set or an individual spawn's overridden set. Transient combat states, aura effects and special model variations may differ. The new humanoid path is restricted to character-model paths with extended appearance records.
- Complete-profile maintenance now replaces the compiled creature viewer with the verified prebuilt bundle in the journaled staging directory. The existing local asset service, extraction cache, client archives and item preview remain intact. Application rollback restores the matching viewer bundle from the selected backup rather than mixing old API and new browser code.
- The world schema, publishing grants and Preview 4 game object/quest ownership contracts are unchanged. Standard and Maps profiles remain supported; enhanced 3D preview requires Complete.

## Upgrade

1. Keep matching world and Studio database backups as usual. No database reset, client reinstall or asset re-extraction is required for this viewer-only fix.
2. Verify the accompanying SHA-256 checksum, extract the archive to a new directory and run the included installer:
   ```bash
   sudo mkdir -p /opt/creation-studio-3.3.0-preview4.1
   sudo tar -xzf ~/creation-studio-for-azerothcore-3.3.0-preview4.1-community-edition.tar.gz -C /opt/creation-studio-3.3.0-preview4.1
   cd /opt/creation-studio-3.3.0-preview4.1/creation-studio-installer
   sudo ./install.sh
   ```
3. Open the private installer URL using your established SSH tunnel, select the verified managed realm, and choose Maintenance Center → Upgrade. The new bundle is verified before the staged public directory replaces the previous one.
4. Reopen Creation Studio or perform a hard reload (Mac browser: Command+Shift+R where supported). Confirm the displayed version is 3.3.0-preview4.1.

## Suggested acceptance tests

1. Reference Browser → Creatures → search **103**, select Garrick Padfoot, Display **2073**. Check that skin, clothing, hair, face mask and geometry appear. Inspect available held equipment in the preview; the template set may differ from the in-game spawn.
2. Rotate, zoom, use Stand/Walk animations, fullscreen, and Reset. Confirm the preview still responds.
3. Try other human male and female NPCs, another race and a different outfit. Compare the selected display IDs to the game. If full appearance is not available, note the displayed fallback/error text and check the browser console/network for missing BLP or DBC files.
4. Test a regular monster, previously created boss, creature discovery display, and a weapon or mount item. Ensure the old preview paths still behave normally.
5. Confirm Preview 4 Scene Director, quest objective planner, chain designer and Game Object Studio still open. No world-content publish is needed for viewer testing.

## Validation

- Application/installer: 185 Python regression tests run, 181 passed, 4 skipped.
- Viewer: 34 tests collected, 11 passed, 23 skipped (client-dependent suites). Six new synthetic NPC tests exercise the DBC layout, item-slot mapping, path validation, new vs legacy renderer routing, scaling, baked pixel assignment and geometry-selection call.
- TypeScript checks across all workspaces passed; Vite produced the compiled creature preview. The bundle has a SHA-256 manifest and was tested through staged deployment and backup restoration.
- No live Maelstrom realm or licensed WotLK client files were available in the build environment. Actual Garrick display 2073, exact appearance, held equipment and live installer upgrade remain acceptance tests; this development preview is not a claim of pixel-identical rendering.

Technical reference: [WoWDBDefs CreatureDisplayInfoExtra](https://github.com/wowdev/WoWDBDefs/blob/master/definitions/CreatureDisplayInfoExtra.dbd), [AzerothCore creature_equip_template](https://www.azerothcore.org/wiki/creature_equip_template).

Original Creation Studio contributions © Christopher R. Prowse; GPL-3.0-only with attribution. The bundled third-party viewer retains its original MIT licensing. See LICENSE, NOTICE and THIRD-PARTY-NOTICES.txt.
