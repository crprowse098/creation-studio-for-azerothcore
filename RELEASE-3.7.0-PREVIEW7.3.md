# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 7.3

Private test build; application version remains 3.7.0. Includes all changes through Preview 7.2, including NPC services, vendor inventory, precise GPS placement, portal maps and optional independent landing positions.

## Portal revisions

- Published portals now support saved drafts, review, discard, and explicit **Publish changes**. Saving a draft does not modify the world database. Drafts persist in the Studio audit trail. Stale editor submissions are rejected.
- The primary entry and spawn GUID remain the same on edit. Existing return endpoint ownership also remains unchanged. Adding a return allocates a new custom entry and GUID; removing a return retires its entry. A group is republished in one transaction after validating all its members.
- **Check ownership** compares stored native rows with their live equivalents. Full-field snapshots use exact decimal coordinate aliases and normalize PDO scalar representations. Legacy ownership with a mismatching raw fingerprint is checked against the prior saved recipe, including the known native defaults. Actual changes, unexpected columns or missing/extra rows block edits, export and deletion; the error identifies the differing field or row count. No automatic adoption of external changes.
- Edit, Locations, Duplicate, Export published, Check ownership and Delete are available from the published list. Duplicate copies the published recipe into a new creation form; scout new endpoints to prevent overlap.
- Disable travel as a draft edit. On publication, both linked objects become decorative (type 5) and their Studio-managed teleport scripts and conditions are removed. Re-enable by editing and publishing again. Entry IDs and GUIDs remain unchanged. Disabled packages use format 3 (older previews cannot import it). Existing format 1 and 2 packages remain supported. Export always takes the published state, not the draft.
- Right-click an enabled portal within 5 yards to travel. Walking through it does not initiate travel. The tested click-to-travel compiler is unchanged.
- Inbound GM Island travel remains blocked. No GM-account restriction was verified for the native portal conditions. No new phases, client modifications or server-core changes.

## Upgrade the existing installation

Keep both archives together. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview7.3.tar.gz.sha256
mkdir -p /tmp/cs370-preview73
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview7.3.tar.gz -C /tmp/cs370-preview73
cd /tmp/cs370-preview73/creation-studio-installer
./install.sh
```

Choose **Repair installation** for an installed 3.7.0 or Upgrade for an older supported installation. Keep the current databases and content. Do not uninstall or reset the realm just to test this preview. Application-only rollback to an earlier portal preview is blocked; restore coordinated application and database backups if rollback is necessary.

## Suggested tests

1. On existing portal #920000, select **Check ownership**. If a difference is reported, capture the full message; do not edit ownership records or world rows manually.
2. Edit a destination or name, save the draft, leave and reopen it. Confirm the live portal is unchanged. Discard the draft and verify the original settings.
3. Save again. Stop the managed worldserver and back up both databases. Publish changes, restart worldserver, and right-click the portal in-game. Verify the existing portal ID and spawn GUID remain the same.
4. Add a linked return and publish. Confirm both directions. Remove the return and publish, verify the primary remains and the return is removed.
5. Disable and publish. Verify the portal is visible but no longer transports players. Re-enable and publish; confirm travel resumes.
6. Export published, including when a different draft is pending. Import an independent copy and verify locations and enabled state. Test both prior package formats and a new disabled package.
7. Confirm existing creatures, quests, vendors and other content still work.

## Verification

Full local regression suite: 301 tests, 254 passed, 47 environment-dependent skips. Node mock-DOM map editor tests passed. Added PHP fixture checks for legacy ownership reconstruction, precise fingerprints, external changes, disabled compilation, package compatibility, linked ID planning and draft staleness. PHP CLI and a real AzerothCore/MySQL test realm were not available in this build environment. The installer runs native PHP lint and the expanded portal fixture before applying changes. The specific legacy failure still requires verification against the user's realm; genuine differences remain blocked.

GitHub unchanged pending successful testing.
