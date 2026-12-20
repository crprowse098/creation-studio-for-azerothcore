# RC12 Preview 4
World boss library: responsive cards, search, status filtering, readable UTC windows, collapsed technical details and deletion. Existing actions and shared confirmation dialog retained. No publishing handler or schema changes. No portrait, sorting, separate edit screens or other module redesign in this release.

Apply-patch.py invokes the same protected maintenance upgrade as the installer, requires registered Preview 3 and running realm discovery, and retains the installation UUID. It takes a Studio database and application backup, not a world database backup. Run as root from extracted package. Do not run simultaneously with the graphical installer.
