# Creation Studio for AzerothCore — 3.3.2 Community Edition

## Creature assignment visibility and guarded scene deletion

- Creature Dashboard shows the assigned quest title and ID, links to managed quests, and searches names, creature IDs and quest names. Unassigned actors are labeled explicitly.
- Published scene actors stay protected from independent edits and removal.
- Pending and saved quest references, live quest references and managed placements block independent creature removal.
- Deleting a saved, unpublished conversation scene releases its draft placements.
- Deleting a published conversation scene requires stopping worldserver, backing up the managed world and Studio databases, acknowledging possible player progress effects, and discarding or publishing pending changes first.
- The transaction verifies the original publication audit, generated SmartAI scripts, dialogue, conditions, quest records, actor templates, dedicated spawn GUIDs, and phase binding. It removes scene-owned rows and restores original actor AI, faction, flags and movement settings. Actor templates and appearances remain. Foreign or mismatched ownership blocks deletion.
- After the quest is deleted, unassigned actors may be independently deleted through the existing Creature Dashboard safeguards. No automatic creature deletion.
- The retired phase spell and bit remain reserved deliberately because offline characters may retain an aura. This uses a finite pool of dedicated phase bits; don't manually recycle them without administrator verification of character aura state. No character database writes or permissions are added.
- Ordinary published combat encounter cleanup remains blocked. This update does not alter the scene timeline, gameplay or client.

## Dashboard and item workspace refinements

- A single dashboard panel provides **System Status**, **Overall Dashboard**, and **Logs** tabs. System Status is the default, with 30-second monitoring; refresh and pagination retain the selected view.
- Quest-linked creature totals include scene actors. Logs show readable recovery snapshot summaries instead of encoded payloads; stored recovery data remains intact.
- Create Item mirrors the Create Creature workflow: search for a source, review an available 3D preview (or icon), and choose clone, appearance-only, or create from scratch. Existing item fields, publishing requirements, and edit safeguards remain unchanged.
- Browse Items now places the existing 3D item or mount preview directly above the information pane. Mount selection, item statistics, descriptions and Copy ID still work. Items with no standalone model retain an informative fallback.

## Installer welcome artwork

The original seven illustrated feature icons return to the welcome screen alongside the current 3.3.2 banner. Creature Discovery Explorer remains listed separately. No installation or maintenance workflow changes.

## Upgrade

This consolidated full installer supports existing 3.3.1 installations through **Maintenance Center → Upgrade installation**, and earlier 3.3.2 builds through **Maintenance Center → Repair installation**. Same-version repair refreshes the bundled application, creates a maintenance backup, and retains the managed realm and Studio data. The three cosmetic preview scripts are already included and do not need to be applied separately. No uninstall or world reset is required. Preserve your existing realm identity, databases, installed WotLK assets and configuration.

Verify the SHA256 file before extraction. Use a new directory, run `sudo ./install.sh`, and choose the upgrade or repair action for the existing managed installation as appropriate. The installer does not delete any quests.

## Acceptance test (on a backed-up test realm)

1. Verify that the app reports 3.3.2 and both existing quest names appear beside their respective actors.
2. Confirm the assigned creatures cannot be independently deleted/unpublished/unspawned.
3. Use an expendable published conversation quest. Stop worldserver, back up the world and Studio databases, and publish or discard any pending edits.
4. Delete only the expendable quest from Quest Dashboard, including the player-progress acknowledgement.
5. Confirm the original quest and its creatures are untouched, and the removed quest's actors remain in the Creature Dashboard as Unassigned.
6. Delete one now-unassigned actor using the normal confirmation. Verify the other actors and quest still exist.
7. Restart worldserver and test the remaining conversation quest.

## Interface acceptance test

1. Verify the three dashboard tabs, automatic System Status refresh, summary totals, and Logs pagination.
2. Open Create Item. Search for a known item, select its appearance, and verify the preview or icon. Check clone, appearance-only, and scratch modes without publishing unwanted test items.
3. In Browse Items, verify the 3D preview is above the facts for a mount and a model-bearing item. Check an item without a standalone model and the Copy ID button.
4. Confirm that existing quests, creatures and published scenes are unchanged after repair.

The cosmetic changes are consolidated into this 3.3.2 package. Repeat the live maintenance and gameplay checks on a backed-up test realm before deploying to production.
