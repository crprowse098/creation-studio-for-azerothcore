# Creation Studio for AzerothCore — 3.3.1 Community Edition

**December 21, 2026 — Scene Director usability update**

This patch release builds on 3.3.0. The new Scene Director uses one action editor and an ordered list instead of displaying every step as a large form.

## Changes

- Add a step using one editor with actor, delay, action and relevant details.
- Edit any existing step, then choose **Update step** or **Cancel**.
- Move steps up/down or remove them without manually recreating the timeline.
- Use the local scene map to plot a movement step before adding or updating it. Map waypoint selections and paired riders remain independently editable.
- Each compact step displays its actor, action, delay, timing and relevant dialogue or destination. Incomplete steps are flagged before saving.
- The 24-step limit, existing route constraints and all server-side publishing checks remain in place.

No change to the game database schema, scene compiler, SmartAI scripts, client data, publisher grants or quest completion mechanics. Existing basic and advanced scenes use their original data format. Scripted combat and branching scenes are not part of this release.

## Upgrade

Verify the SHA-256 checksum, extract the new installer into a separate directory, run `sudo ./install.sh` from the extracted `creation-studio-installer` directory and use the Maintenance Center **Upgrade installation** action. Do not uninstall, purge, reset your world database or re-extract your WotLK client assets. Follow existing realm backup and publishing precautions. See [3.3.0 release notes](RELEASE-3.3.0.md) for the underlying feature and safety details.

## Acceptance checklist

1. Open an existing basic or mounted scene. Confirm the compact list preserves every actor, action, delay, text and waypoint in order.
2. Add a dialogue step. Edit it, update it, move it down/up, then remove it. Confirm the original steps remain unchanged.
3. Edit a route or paired departure. Pick a destination on the local map, return to the action editor, and update the step. Confirm the other waypoint is unchanged.
4. Try canceling an edit and leaving an unfinished action in the editor. Cancel should discard only the editor changes; saving must not silently omit an unfinished action.
5. Save the conversation. Reopen it and verify the sequence. For a published scene, save a revision and publish using the established backup/worldserver-stop procedure, then retest in game.

## Compatibility

3.3.0 and all previously supported releases remain recognized by the installer. A standard unmodified WotLK 3.3.5a client is required; no player downloads or client patches.
