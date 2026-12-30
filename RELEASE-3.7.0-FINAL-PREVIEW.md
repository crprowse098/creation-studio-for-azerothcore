# Creation Studio for AzerothCore — 3.7.0 Community Edition Final Preview

Private test package based on the working Preview 7.5. The installed version remains 3.7.0; use **Repair** for an installed 3.7.0 preview, or **Upgrade** from an older supported release. Do not reset the world database to apply this update.

## What's changed

- Portal Dashboard and Create Portal are separate pages; one-way and linked return arrows remain visible, and the entrance and destination maps stay side by side. Return landing is on the entrance side; destination landing is on the destination side.
- Search for portal appearances by name, entry or display ID without losing unsaved location fields. The appearance panel identifies the existing display and scale. Actual 3D game-object rendering is **not implemented**: the existing 3D viewer supports creatures and items, not portal models.
- Create, edit, and import portal drafts without world writes. Publish new portals and existing portal revisions from the dashboard; original ownership, loop avoidance, automatic landing and walk-through guards are retained.
- New creature and item templates save as editable Studio-only drafts. Publish or discard them from Creature Dashboard. Creature roles, NPC vendor stock, abilities and loot remain part of the draft; publishing revalidates the source and dependencies. Existing published item/creature edits retain the existing revision workflow. Quest Save returns to Quest Dashboard. New world bosses already support drafts; edits of published bosses now stage revisions and publish from their dashboard.
- Deployment Center shows reviewed package imports, draft counts and links to the workspaces. Reviewed creature/quest packages may now be staged without writing world rows. During scheduled downtime, choose **Install reviewed dependencies**; if the mapping changed, use **Recheck mapping**, review the updated mapping, and then install. Quest drafts must still be published afterward.
- The deployment center is a maintenance checklist and package queue, not a cross-content atomic bulk publisher or removal queue. Existing guarded delete controls remain on the individual dashboards. Published item deletion remains blocked because player inventory safety cannot be verified. Publish new creature/item templates before using features that require a live template, including placement and lookup pickers.
- Fixed the installer portal preflight fixture's outdated expected message for the missing entrance zone. PHP fixture or lint failures now report the test filename and exit status rather than only a generic CalledProcessError. Maintenance backups and rollback safeguards remain. A new draft-storage regression fixture runs in both install and maintenance.

## Installation / testing

As root, from the directory containing the package and checksum:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-final-preview.tar.gz.sha256
mkdir -p /tmp/cs370-final-preview
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-final-preview.tar.gz -C /tmp/cs370-final-preview
cd /tmp/cs370-final-preview/creation-studio-installer
./install.sh
```

Use Repair for the existing 3.7.0 installation. Take backups and preserve the existing realm binding. The installer runs its PHP fixtures and syntax checks before activating the application.

1. Check Portal Dashboard, create a draft with entrance/destination and linked return; verify no portal appears in game before publication. Reopen, adjust, save, then publish while offline and restart. Test walk-through and right-click modes and both directions.
2. Save a creature with vendor stock, an item, and a boss as drafts. Reopen each, inspect all settings, publish from dashboards while offline. Test edit/publish/discard of an existing boss and verify unchanged spawns and loot when only saving.
3. Stage a creature or quest package. Check that dependencies do not appear in the world until installation during the maintenance window; inspect ID mapping and publish the quest chain afterward.
4. Check that published deletion still rejects dependencies and that existing quests, portals, patrols, vendors, and items remain intact.
5. Check error reporting on the installer if a fixture fails; do not remove the recovery journal or bypass a failed test.

## Validation

Local Python/Node regression suite: 311 tests discovered, 263 passed, 48 skipped. PHP CLI is unavailable in the build environment, so PHP runtime fixtures and live MySQL/AzerothCore testing remain to be verified by the installer and on the test realm. Existing Preview 7.5 portal behavior was already tested successfully by the operator; do not treat that as validation of this new workflow. No GitHub release or source update is included.

This preview continues to require only server-side changes and uses existing client assets.

### Outside-map GPS hotfix (for next rebuild)

Public creature placement offers a direct transition to Exact GPS when a scouted location is beyond the generated zone image. It carries the creature selection and known GPS values; the creator must review the actual map, zone, area, standing elevation and facing. Existing public placement ownership, confirmation and package checks are unchanged. Private scenes retain their previous map restrictions. This historical hotfix initially supported stationary GPS spawns; the subsequent GPS Patrol Preview adds movement for public combat creatures.
