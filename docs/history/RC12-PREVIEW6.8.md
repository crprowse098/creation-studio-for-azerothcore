# RC12 Preview 6.8 — fresh-install dependency correction

- The System Check reports Pillow (python3-pil) using the installer’s active Python.
- Read-only configuration validation checks that the bundled banners exist and validates their image contents when Pillow is available. Missing Pillow no longer prevents proceeding to installation.
- After explicit installation confirmation, apt installs python3-pil with the existing Debian dependencies. The installer verifies the import and validates the banner contents before creating viewer files, the Studio database or publishing grants.
- If the Python dependency remains unusable, installation stops with a clear message. Use Debian's system Python, not a virtual environment.
- Unexpected preflight exceptions return a JSON error instead of closing the connection. The wizard displays validation errors in red and explains the client LAN subnet.
- Storage errors report required and available GiB; the existing 60 GiB new/partial extraction, 4 GiB complete reuse, and 2 GiB Standard thresholds are unchanged.
- Existing Preview 6.7 registered installations can use the normal journaled upgrade. No change to publishing grants, application artwork, game data or client files.

Run the new installer as root using ./install.sh and open its newly printed private URL through the SSH tunnel. Packages require working Debian apt repositories. No automatic third-party repository changes.
