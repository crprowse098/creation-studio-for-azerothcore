# Creation Studio for AzerothCore — 3.8.0 Community Edition Preview 4

Private test installer. Includes all Preview 3 functionality and previous fixes. The current public GitHub release is unchanged.

## World Collections — compact tree

- Keep the thin rounded outline around each continent header, whether collapsed or expanded. The border does not wrap its descendants.
- Remove inherited panel borders and padding from nested zones, project folders, quest chains and quest categories.
- Reduce excess row spacing and indentation while preserving the original fantasy icons, hierarchy guide lines, expandable arrows, category counts and gold selected-row highlight.
- The tree's collapse, resize, expansion persistence, navigation and central content table are unchanged.
- This is a presentation-only refinement. Existing creations, published world data, draft logic, databases, grants and Game Object Studio are unchanged.

## Installation and verification

If running 3.8.0 Preview 3, select **Repair installation**. From 3.7.0, use the normal upgrade process. No reset or uninstall is necessary. Take the usual installation backups, verify the supplied SHA-256 file, and extract into a new directory. Run the installer as root.

1. Open World Collections, expand Eastern Kingdoms, Elwynn Forest, Quests and Whispers of Treason.
2. Verify that only the continent heading has an ordinary thin frame, nested branches are compact, and the selected row keeps its gold frame.
3. Collapse and reopen the continent, then resize or collapse the Collections panel and navigate between categories. Check counts and the central list.
4. Verify other Studio screens and their expandable panels look unchanged.

## Validation

346 tests ran: 294 passed, 52 skipped, zero failures. The collection navigation JavaScript interaction harness and scoped CSS checks passed. The application artwork files are byte-for-byte unchanged. PHP CLI and a working Chromium browser executable were not available to run PHP and visual browser checks in the build workspace; the normal installer runs PHP checks on the target. The visual result should be confirmed in the live Studio installation.
