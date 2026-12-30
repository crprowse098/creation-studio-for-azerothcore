# Creation Studio for AzerothCore — 3.6.1 Community Edition preview

Private maintainer test build, based on the stable 3.6.0 release. No GitHub publication is implied.

## Installer
- Immediately reject non-root launches with a clear terminal message.
- Complete is the default and only fresh-installation profile. Seven steps: Welcome, System Check, Data Locations, Configuration, Summary, Installation, Complete. Existing registered installations retain their profile.
- Logs use a bounded scroll pane, keyboard access, copy and expand/collapse controls for dependency, install and recovery output. Live updates follow the bottom only when already near it.
- Existing verified assets can be reused. Legacy recovery, realm binding, maintenance, backup and purge confirmations remain available.

## Application
- Use available browser width with responsive gutters and collapsible navigation. Navigation preference is stored in the browser; on small screens it defaults closed.
- Expand model viewports and local actor/route maps. Wide reference views can show a model alongside its details; narrow views retain the preview-first order. Items without supported 3D models retain local icons.
- Unchanged quest, scene, movement, collection, import/export, and world-boss logic. No new world DB grants, client modifications or new gameplay scope.

## Test the upgrade
1. Back up the existing Studio and managed world databases. Extract the preview to a new directory, not over the installed files.
2. From the extracted creation-studio-installer directory, run ./install.sh as root. Use the private URL and SSH tunnel normally.
3. Select **Upgrade installation** on your verified 3.6.0 realm. For an already upgraded 3.6.1 installation, use Repair. Keep your world database and existing assets.
4. Verify the 3.6.1 title, maximize/restore the browser and toggle navigation. Check creature/boss preview, item icons and optional mount preview, reference details, actor placement, patrols and collection/marker maps.
5. Test the seven-step fresh wizard and dependency log scrolling on a separate test installation when ready. Do not reset your existing realm solely to test layout.

See RELEASE-3.6.0.md for existing gameplay and installation requirements. The 3.6.0 backup remains compatible for application rollback subject to existing safeguards. Rollback does not restore SQL.

## Build validation
Python compilation and shell/JavaScript syntax checks succeeded. The new database-free smoke tests passed for root gating, profile/navigation state, log scroll/copy/expand, sidebar preference, and unchanged realm grant sets. The full regression suite reported no assertion failures; six checks could not run because PHP CLI is missing in the build environment and 37 test groups/checks were skipped for unavailable runtime prerequisites (including Chromium). A live Debian/MySQL upgrade and in-browser visual inspection remain to be performed by the maintainer.
