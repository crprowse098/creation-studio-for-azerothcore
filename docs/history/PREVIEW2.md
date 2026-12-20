# RC11 R9 Preview 2 — engineering candidate
Run `sudo ./install.sh` from the extracted installer directory. Use the existing authenticated local wizard. Do not run two installers simultaneously.

- UNINSTALL retains the original reversible detach; REINSTALL reattaches.
- REMOVE archives the active Studio application and dedicated configuration under /root/creationstudio-preview2, removes its dedicated MySQL account, and preserves the database.
- PURGE additionally requires DELETE DATABASE <database>. The SQL backup remains.
- RESTORE returns archived application files and recreates the account, retaining database identity and UUID. This restores the archived application version, not a fresh rebuild.
- To switch realms, REMOVE the current installation, then restore a previously preserved target or install on another verified realm. No automatic migration of drafts between realms.
- RECOVER retries the recorded operation. Do not manually remove its journal.

Limitations: removal requires the application/configuration paths and backup directory to be on the same filesystem. SQL backup is checked for nonzero size and SHA-256 integrity, not test-restored. Archive files and credentials are retained in a root-only backup directory. Installer source, shared dependencies, logs and OS service account are retained. No live integration testing was performed; test on a disposable clone before production use. Recovery may require manual intervention if paths or grants are inconsistent.
