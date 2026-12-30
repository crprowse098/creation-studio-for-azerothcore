# Creation Studio for AzerothCore — 3.7.0 Community Edition Fantasy Preview 4

Private test installer based on the 3.7.0 GPS Patrol Preview. The application version remains 3.7.0. Use **Repair** for an existing 3.7.0 installation, or **Upgrade** from an older supported release. No new grants, world reset, or client changes are needed.

## Action buttons and Movement & Patrol

Preview 4 makes common actions easier to find. Public creature and world boss cards display a watchtower illustration, readable saved movement settings, and a prominent gold **Edit Movement & Patrol** button. Draft changes are shown separately from published settings. Stationary service roles remain protected, and unavailable map tools do not expose an unusable editor. World boss shortcuts open the Movement & Patrol tab directly.

Across major workspaces, gold identifies create, edit, save and publish actions; secondary buttons identify supporting operations such as export, duplicate, preview and cancel; red identifies destructive actions. Published, draft, pending and disabled statuses use distinct badges. Ordinary record links and navigation retain their original purpose. Confirmation, ownership, draft and publication safeguards are unchanged.

## Workspace design

Preview 3 follows the approved two-column editor design. On wide desktops, configuration fields occupy about 60% and large gold-framed medieval artwork occupies about 40%. The reusable illustrations are bundled locally, with six distinct images for quests, conversations, creatures, items, world bosses, and portals. Heading icons are increased from 52 × 46 to 58 × 52 CSS pixels and section icons from 44 × 39 to 50 × 44. Medium-width layouts stack the artwork below the fields; narrow layouts hide decorative scenes. The original heading artwork and branded banners are unchanged.

- Preserve the original Creation Studio banner byte for byte, including its 3.7.0 version presentation. The main dashboard retains its existing full-size banner. Secondary dashboards and management libraries use a centered, proportional compact banner (up to 900 CSS pixels wide).
- Quest, Creature & Item, World Boss and Portal dashboards use a shared gold Create-button style, consistent alignment and responsive wrapping. The shared Creature & Item library retains both create actions.
- Portal Dashboard now features the same established brand banner. Existing directional arrows and dashboard publishing are unchanged.
- Original medieval fantasy artwork is bundled locally as a compact WebP sheet. Small subject icons decorate major page and section headings. Quest, creature, item, world boss, portal and game object creation/editing screens use the larger illustrated form layout where practical. Quest schedule, gameplay, quest ID, title and other major subject headings receive selected icons. These are decorative, not previews of actual game assets; they do not replace model previews, maps or reference data.
- The deployment center, package manager, quest chain workspace, creature locations, and reference browser receive compact branding or subject graphics where appropriate. Narrow layouts suppress the larger decorative illustrations.

## Exact GPS child-area reconciliation

AzerothCore can refine an initially zone-level spawn AreaId after worldserver startup. For example, Tanaris map 1, zone 440, saved area 440 may become live area 2317, a locally verified child of 440. This now passes the area check as long as ownership, map, zone, spawn geometry, movement and dependency verification remain valid. The next successful movement save/publish reconciles the Studio placement record. Export includes the verified live AreaId without modifying the saved record.

Unknown areas, unrelated or ancestor areas, changed zones/maps, external dependencies and unexpected coordinate/movement changes remain blocked. Do not manually edit world or Studio rows to bypass ownership checks.

The prior GPS patrol, quest-package, portal, automatic landing, and maintenance protections remain in place. No new database tables, phase reservations, item definitions or client files introduced by this preview.

## Install

Place the archive and checksum together. As root, from that directory:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-fantasy-preview4.tar.gz.sha256
mkdir -p /tmp/cs370-fantasy-preview4
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-fantasy-preview4.tar.gz -C /tmp/cs370-fantasy-preview4
cd /tmp/cs370-fantasy-preview4/creation-studio-installer
./install.sh
```

Use the existing realm binding, take backups, and select **Repair**. Do not skip any failing preflight fixture. The previous application's files and Studio database are backed up by maintenance.

## Validation

Local regression suite: 323 discovered, 275 passed, 48 skipped (unavailable runtime/browser dependencies). Verified the movement-card and action hierarchy contracts, direct world-boss tab navigation, identical original banner files, valid local WebP assets, the responsive layout and independent full-width tools, shared header contract, previous rollback compatibility, and area-refinement safety ordering. Existing mandatory PHP smoke fixtures remain included; PHP CLI and a live AzerothCore/MySQL realm were unavailable here. Visual review on the installed application and live patrol tests remain to be completed.

Suggested test: open all dashboards at desktop and narrow widths, confirm the main banner remains unchanged, check create/edit layouts for quests, creatures, items, world bosses, portals and game objects, and save/publish random movement for an exact GPS public combat spawn whose area was refined by AzerothCore. Then export and import the creature on a test realm. Check the watchtower movement card for public creatures and world bosses, edit a movement draft, confirm published and pending settings are distinct, and verify a stationary service NPC has no movement edit action. Review the gold/secondary/red action hierarchy and existing confirmation prompts.

No GitHub release or repository push is included.
