# RC11 R9 Preview 3 — Installer Lifecycle and Stability
Engineering preview; no live server testing performed.

- Fresh installs explicitly set Apache and systemd configuration modes to 0644 and viewer root to 0755. Existing installations with unsafe modes still require review/correction; safety checks are unchanged.
- Preview 2 identities remain recognized and eligible for upgrade/rollback validation.
- RESTORE is offered only after realm/database identity and SQL backup hash validation. Invalid records are shown separately and can be archived with explicit confirmation. A pending lifecycle journal takes precedence.
- Maintenance backup entries can be archived individually with ARCHIVE <backup-id>. No permanent backup deletion is provided. Archive operations retain files and require no pending maintenance.
- Detach/Reattach and uninstall buttons use clearer labels; original confirmation tokens remain UNINSTALL, REINSTALL, REMOVE, PURGE, RESTORE, RECOVER.
- Removal records a before/after inventory of non-Studio schemas and shared asset path device/inode identities. This is not a content checksum or game-server health test.
- Realm switching remains staged: REMOVE, then install or RESTORE the other realm. Restoration returns archived files, not a fresh rebuild.
- Lifecycle state remains under /root/creationstudio-preview2 for compatibility. SQL backup hash checks are not test restores. Same-filesystem archive requirement remains. Recovery is retry-based and may require manual intervention. Existing installer sources, logs, OS account and shared dependencies are retained.
- 35 automated tests passed; Python and installer JavaScript syntax checked. Test on a disposable clone before destructive operations.
