# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 7.1

Private maintenance hotfix for the combined Preview 5–7 installer. The installed application version remains 3.7.0; no new application features or database changes are introduced in this rebuild.

## Fixed

- Preview 7 repair/upgrade stopped with `Maintenance failed: name 'public' is not defined`. The feature-dependent backup file compatibility checks were inadvertently placed in the active renderer rather than the backup validator.
- Restore unconditional staging of all bundled application files. The backup-only compatibility logic now runs in the correct scope and distinguishes old previews from incomplete current backups.
- Preserve the database, vendor inventory, locations, quests, portal functionality, and application rollback safeguards. Existing MEDIUMTEXT/LONGTEXT audit capacity is recognized without repeating an ALTER.
- Add regression tests exercising actual staging, backup compatibility, simulated repair and rollback before and after activation.

## Install

Retain the backup from the failed maintenance attempt. No uninstall or world reset is required. Stop the managed worldserver and back up the world and Studio databases before testing.

Keep the archive and checksum in the same folder. As root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview7.1.tar.gz.sha256
mkdir -p /tmp/cs370-preview71
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview7.1.tar.gz -C /tmp/cs370-preview71
cd /tmp/cs370-preview71/creation-studio-installer
./install.sh
```

Choose **Repair installation** when the installed version is already 3.7.0. For an older supported release, choose Upgrade. After repair, reload Creation Studio and resume the Preview 7 in-game tests. See RELEASE-3.7.0-PREVIEW7.md for the combined feature details and test sequence; use the Preview 7.1 archive above instead of the original archive.

## Local verification

- 292 tests: 245 passed, 47 environment-dependent skips.
- Five new maintenance tests passed; actual local Preview 4 source snapshot staged successfully with all Preview 7.1 files.
- Simulated successful repair with already-widened audit capacity; simulated pre- and post-activation failures restore the previous files, identity and backup.
- External commands, permissions, live database/service interactions were mocked for these new checks. PHP CLI and a live realm were unavailable here. Actual PHP preflight and live repair/in-game testing still run on the target installation.

GitHub is unchanged pending successful testing.
