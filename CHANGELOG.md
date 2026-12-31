# Changelog

## 3.8.0 — Community Edition — December 31, 2026

- Release World Collections with geographic and project grouping, quest dependencies, compact hierarchy, adjustable sidebar, record counts and center-pane lists.
- Keep the original title artwork on the main dashboard and login/installer, with fantasy icons throughout the application.
- Include icon-hover local item tooltips, paged vendor searches with configurable limits, vendor capacity protections and the NPC save hotfix.
- Defer standalone Game Object Studio authoring and publishing while preserving experimental code, preview data, ID reservations and rollback safety. Quest collection fields, reference browsing and portals remain available.
- No new world schema, phase allocation, publishing grants, client modifications or package formats. See [release notes](RELEASE-3.8.0.md).

## 3.8.0 — Community Edition Preview 5

- Permanently fix AJAX saves on NPC forms whose submit button is named action; preserve the recovery and validation workflow.
- Add compact remembered vendor search size (default 150 or All), matching result totals, bounded server batches and paged result tables. Preserve the native 150 distinct-item inventory limit, confirm over-capacity additions and show exact skipped counts.
- Show local, entry-specific item tooltips when hovering or focusing item icons across vendor search/stock, reference browser, loot and item appearance lists. Extend the optional local DBC index for gems and socket bonuses.
- No changes to world tables, publishing grants, package formats or client files.

## 3.8.0 — Community Edition Preview 4

- Keep thin rounded borders around continent heading rows only, whether expanded or collapsed. Remove inherited framed-details styling and excess open-row spacing from the nested Collections tree.
- Preserve hierarchy guides, fantasy icons, gold selection, category counts and collapse/resize controls. No changes to realm data, object builders or publishing.

## 3.8.0 — Community Edition Preview 3

- Simplify the collections tree to geographic branches, project folders, named quests/chains, and category counts; keep individual records in the center workspace.
- Keep the original title image only on the compact main dashboard (and unchanged login and installer screens); retain the fantasy artwork and icons.
- Enable a native Game Object Studio foundation for decorations and ordinary treasure chests, with separate drafts/dashboard publication, exact or map placements, multiple spawns, existing item loot, and guarded removal.
- Reserve object IDs across workflows and protect legacy rollback and reset recovery. No new database tables or grants.

## 3.8.0 — Community Edition Preview 2

- Show occupied geographic branches and nonempty content types only; retain intentionally created empty folders.
- Group quest chains and display saved quest dependencies beneath each quest without duplicating records. Distinguish independently placed/shared creations and read-only existing references.
- Align the collection tree with the content pane, remove its independent fixed-height scrollbar and anchor New collection at the bottom.
- Extend World Collections installation smoke tests, and retain the 3.8.0 repair/upgrade version and existing publication safeguards.

## 3.8.0 — Community Edition Preview

- Add World Collections, an independent collapsible/resizable collection tree, automatic geographic grouping, named project folders, type counts, filtering, sorting, and pagination.
- Reuse the existing editor and publishing routes; successful creation in a named collection assigns it and returns to the collection. Organization is Studio-only.
- Preserve 3.7.0 content, artwork, existing privileges, and unmodified client support.

## 3.7.0 — Community Edition — December 30, 2026

- Final release combines Portal Studio, NPC services, exact GPS placement and public movement, staged dashboard publishing, artwork and responsive interface, input assistance, editable IDs, and supported form recovery.
- Add the approved full-screen fantasy login artwork, centered accessible sign-in form, gold heraldic divider and sign-in button; preserve the original banner and authentication.
- Include all preceding 3.7.0 and 3.6.1 preview fixes. See [release notes](RELEASE-3.7.0.md).

## 3.7.0 — Community Edition Final Preview 2

- Add contextual input help across Studio and installer forms.
- Suggest available, editable custom entry IDs while retaining saved IDs and checking live, draft and staged import conflicts.
- Keep supported editors open after failed saves; highlight affected fields and tabs, and offer session-scoped temporary recovery.
- Retain the existing approval, ownership, publishing and rollback safeguards.

## 3.7.0 — Community Edition Fantasy Preview 4

- Add illustrated Movement & Patrol cards for public creatures and world bosses, with a prominent gold edit button, readable saved movement details, and separate pending changes. Keep stationary service NPCs protected.
- Open Movement & Patrol directly from world boss cards. Preserve exact-GPS and map-based editing workflows.
- Standardize primary, secondary and destructive action buttons, focus states and status badges across major workspaces and installer maintenance. Keep normal navigation links and existing confirmation and publishing safeguards.

## 3.7.0 — Community Edition Fantasy Preview 3

- Give configuration fields and framed medieval illustrations separate 60/40 desktop columns; use six larger, original locally bundled scenes.
- Increase major heading and section icons slightly, and add selected quest-field icons. Keep the established banner, dashboard action buttons, and full-width functional viewers, maps, timelines, and tables.
- Stack decorative illustrations beneath forms on medium-width workspaces and hide them on narrow workspaces. Preserve rollback compatibility with earlier previews.

## 3.7.0 — Community Edition Fantasy Preview 2

- Enlarge themed page and section icons and selected editor illustrations by approximately 40%; retain the original art, main banner, and narrow-layout behavior.

## 3.7.0 — Community Edition Fantasy Preview

- Preserve the approved original banner and full-size main dashboard presentation; compact banner on secondary dashboards.
- Use shared gold Create buttons, consistent header alignment, and responsive layouts. Add original bundled medieval illustrations to major editor subjects without reducing 3D preview or map space.
- Ordinary exact-GPS public spawns accept verified same-zone parent-to-child area refinement after core startup, with strict ownership, coordinates and movement safeguards. Movement saves reconcile the saved area; exports use the verified live area without modifying the database.
- Keep the previous GPS patrol, portal and maintenance changes. See [Fantasy Preview test notes](RELEASE-3.7.0-FANTASY-PREVIEW.md).

## 3.7.0 — Community Edition GPS Patrol Preview

- Integrate outside-map GPS placement fallback and add exact GPS patrols for ordinary public combat creatures. Choose stationary, random roaming, circular loop, back-and-forth, or custom waypoints. Review actual standing elevations and area IDs before saving routes.
- Save movement drafts and publish from Creature Locations & Spawns; preserve stationarity of service and civilian roles. Native waypoint ownership and path ID collision checks remain.
- Quest and creature package format 8 preserves GPS movement and remaps local GUIDs and path IDs; earlier formats remain readable. An incompatible application-only rollback is blocked.
- Portals can reference a saved/imported quest draft; publish its quest before activating the portal. Missing or changed dependencies produce specific diagnostics.
- Preserve the final-preview dashboard, deployment, portal landing and installer preflight fixes. See [GPS Patrol Preview test notes](RELEASE-3.7.0-GPS-PATROL-PREVIEW.md).

## 3.7.0 Preview 7.5

- Portal Studio: automatic destination and return landing offsets, independent recalculation and manual overrides, live yard diagrams, and named conflicts with actual measured distances. Outdoor map offsets sample terrain; GPS/manual offsets retain standing height for scouting.
- Use native trigger combat reach for conservative landing clearance (typically 6–8 yards minimum with 8–10 yard automatic offsets), retaining a 12-yard minimum if model reach is unavailable. Recheck on staging, publishing and import; unrelated published conflicts no longer block a separate edit.
- Preserve all Preview 7.4 ownership, activation and maintenance protections. No new grants, phase bits, spell or client changes.
- See [Preview 7.5 test notes](RELEASE-3.7.0-PREVIEW7.5.md).

## 3.7.0 Preview 7.4

- Accept verified same-zone parent-to-child area metadata refinement while preserving ownership checks. Native player-only walk-through portals, linked arrival clearance, trigger lifecycle/package compatibility and rollback protections.

## 3.7.0 Preview 7.3

- Portal Studio: durable draft edits with explicit transactional republish, ownership diagnostics, stable endpoint IDs/GUIDs, add/remove linked return, decorative disabled state, independent duplicate, and published-only package export. Existing portal formats remain supported; disabled exports use format 3. Right-click travel instructions added.

## 3.7.0 — Community Edition private Preview 7.2

- Portal Studio: named continent and searchable zone/area selectors, independent interactive entrance and destination maps, live cursor coordinates, zoom/pan/expanded view, draggable placement marker, facing controls, and optional quest-giver reference dots.
- Exact GPS and manual standing coordinates remain available, including interiors and zones without imagery. Map-based clicks are rechecked against the existing terrain engine before publishing; exact positions are not snapped to terrain.
- Optional separate destination and return landings within 50 yards of their respective endpoints. Legacy portal packages remain supported; custom landings use portal package format 2.
- Preserve previous maintenance and rollback protections. Application-only rollback to an older portal implementation is blocked; use coordinated backups if needed.
- See [Preview 7.2 test notes](RELEASE-3.7.0-PREVIEW7.2.md).

## 3.7.0 — Community Edition private Preview 7.1

- Correct misplaced backup compatibility check in maintenance rendering; stage all bundled app files.
- Add maintenance staging, repair, retained audit expansion and rollback regression tests.

## 3.7.0 — Community Edition private combined Preview 5–7

- Correct native FLOAT coordinate reads; retain strict ownership and geometry checks for public creature and boss spawns and packages.
- Reviewed stationary exact GPS relocation, adoption of intentional drift, stale placement cleanup and overlap warnings.
- Portal Studio: native click-to-travel objects, linked return, faction/level/rewarded quest access, reviewed independent portal packages and owned group deletion. Inbound GM Island and instances are disabled.
- See [Preview 7 test notes](RELEASE-3.7.0-PREVIEW7.md).

## 3.7.0 — Community Edition private Preview 4

- Compact vendor catalog and inventory tables, each capped at ten visible rows, with independently scrollable results, sticky sortable headers, local icons, quality-colored names, required levels and coin prices.
- Select one or multiple items, select all filtered inventory, remove selected or explicitly confirm clearing the entire draft. Already-stocked search results are identified and disabled.
- Search and sorting do not alter the existing native vendor slot order; the full unfiltered inventory is still submitted when saving. Side-by-side on wide layouts; stacked on narrower screens.
- No database, grant, package-format or publishing changes; retains Preview 3 exact GPS placement.

## 3.7.0 — Community Edition private Preview 3

- Exact GPS placement accepts published Studio-managed creatures of any role, including ordinary combat creatures and native service NPCs whose role has not yet been adopted.
- Public-only ownership checks are shared by the picker and locked save/publish actions; explain exclusions rather than hiding unavailable creatures without a reason.
- Publish exact scouted map, zone, area, XYZ and facing with idle stationary movement and phase 1. No NPC service or template fields are rewritten by placement.
- Format 7 quest and creature packages now support role-independent exact GPS spawn recipes; imports allocate local spawn IDs and preserve coordinates.
- Regression fixture exercises GPS selection, publication and package spawn insertion, including rejection of private encounters and other ownership conflicts.

## 3.7.0 — Community Edition private Preview 2

- Alphabetical zone names grouped by continent, with search in the creature, encounter, boss, marker, collection and creature spawn explorer selectors.
- GM Island accessible from the public placement zone selector and dedicated exact GPS mode; paste or manually enter map, zone, area, XYZ and orientation.
- Explicit adoption of existing supported vendor, trainer and banker service records without rewriting the live database rows.
- Exact GPS placement requires a stationary non-combat NPC and preserves public phase 1.

### Previous NPC services preview

- Creature roles: combat, civilian, scene actor, vendor/quartermaster, trainer and banker.
- Vendor catalog filtering and multi-item stock selection, unlimited stock, native prices and optional repair service.
- Existing trainer curricula remain read-only; service records are owned and transactionally published.
- Exact GM Island coordinates preserve the scouted standing floor and orientation; public phase 1 does not consume an encounter phase.
- Portable package format 7 preserves role configuration, item references, trainer-curriculum fingerprint and GPS placements. Updated existing role-managed NPC templates require manual review or independent copy.
- Upgrade adds only realm-scoped vendor/default-trainer writes; no game client or core modification. Public access acknowledgement, service ownership, removal and rollback safeguards.

## 3.6.1 — Community Edition private preview

- Complete is the only fresh-install option; removed duplicate installation type step.
- Immediate non-root startup guidance and compact, scrollable dependency/install/recovery logs with Copy and Expand controls.
- Responsive application width, collapsible navigation, larger model and local map workspaces, and side-by-side reference details on wide screens.
- Existing 3.6.0 identity, grants, ownership, package format, data and recovery remain supported. No new gameplay functionality.

## 3.6.0 — Community Edition — December 24, 2026

- Native quest map POI editor: points, objective search polygons, and turn-in markers with zoom, pan, plotted quest NPCs, exact spawn selection, GPS input and editable handles.
- Realm-scoped quest POI privileges, transactional publication, ownership checks and portable marker-aware packages.
- Multi-field collection layouts, quest-owned respawning public collectibles, automatic native search polygons, and quest-package format 6. Item quantity is independent of spawn count.
- Verified collectible interaction Lock ID 43; narrowly scoped repair for earlier test installations.
- Reset-only uninstall recovery with exact ownership checks and protected backups.
- Dedicated creature editing workspace with General, Combat & movement, Abilities & Combat AI, and Loot & Rewards tabs. Conditional shared-template usage warning with save/publish confirmation for multiple uses.
- Compact icon-first item creation and browsing, lazy thumbnails, optional 3D where supported; case-insensitive multi-directory local icon resolution and private PNG cache.
- Local spell icons, descriptions, aura text and baseline stats in Reference Browser and shared combat ability editors. Installer builds the optional read-only index during install, repair and upgrade.
- Standalone Game Object Studio editing deferred; preserve existing object ownership records, read-only catalog browsing, and collection/map marker tools.
- Maintainer successfully tested collection, turn-in, marker and quest-chain import/publication, reset/uninstall, and approved Final Preview 2 for release. Existing creature, world boss, scene and patrol features are retained.

## 3.5.0 — Community Edition — December 23, 2026

- Quest Package Manager: export a connected quest chain and supported custom dependencies as a portable JSON package.
- Preview independent, type-specific ID allocation; keep package identity and remap actor placement and timeline references.
- Import quest drafts, stage compatible revisions, or import an independent copy. Refuse local edits, missing dependencies and unsafe published creature updates.
- Add a database-free package mapping preflight to the installer.
- Public Creature Locations: place independently spawned custom creatures in the normal world phase; reuse their template entries in native kill objectives.
- Improved scene route diagnostics: identify the failing timeline step, actor and actual 3-D leg length, including paired riders, with corrective guidance.
- Standalone creature and published permanent world boss export; include supported public spawns, combat abilities and loot references in quest packages. New exports reference rather than include item definitions; retain legacy package import compatibility.
- Visual per-spawn Movement & Patrol editor: stationary, random roaming, circular loop, back-and-forth and custom waypoints; radius, precise coordinates, dragging, ordering, waypoint waits and walk/run settings.
- Patrol-aware package format /3 preserves portable movement recipes and allocates local spawn GUIDs and waypoint path IDs at import. Refuse unsupported or externally changed ownership and unsafe spawned dependency updates.
- Correct patrol publication locking on the read-only creature template addon table; preserve realm-scoped least-privilege grants and validate InnoDB prerequisites.
- The maintainer confirmed standalone creature import, movement preservation, and successful patrol behavior in-game.

## 3.4.0 (development checkpoint, included in 3.5.0)

- Populate Actor placement with existing participants and eligible unused custom creatures. Add actors to saved drafts or published scene revisions without recreating quests; stage new GUID-less reservations, retain the original scene phase, and append ownership snapshots for later cleanup.
- Discarding a published quest revision releases its unpublished actor reservations without changing world rows. Older editors are incompatible with saved actor additions.

- Advanced Scene Director adds initially hidden actors and timed Reveal/Hide actions, while preserving the stationary controller, arrival barriers and automatic visibility reset.
- Expand advanced actor and waypoint range to 100 yards; retain 2–40-yard route legs, detection/completion radii and the watchdog. Add wide and close placement grids; reject rollback of feature-bearing drafts to an older editor.

- Scene & Placement organizes the zone map, visual actor layout, timeline editor and route planner into four tabs; retains in-memory changes when switching, warns before separate saves discard changes, and keeps route planning and scene editing in one form.

- Visual Actor Placement editor, GPS import, world cursor readout, orientation and draft revisions.
- 48-step Scene Director timeline for basic and advanced scenes; unchanged duration and route-leg safeguards.
- Expand Studio audit.message to MEDIUMTEXT on new installations and after a protected backup on upgrades or repairs; preserve existing and already-expanded data.
- Refuse rollback to an editor with insufficient timeline capacity when longer scenes exist.

## 3.3.2 — Community Edition — December 22, 2026

- Creature Dashboard lists assigned quest titles and IDs, with quest links and search.
- Dedicated actors remain protected while referenced by quests or placements.
- Verified scene deletion removes only owned scene data and releases actors, restoring original template settings. Retired phase reservations are retained for character safety.
- Main dashboard groups System Status, Overall Dashboard and Logs into a single tabbed workspace; preserves polling, pagination and recovery audit data.
- Overview counts all quest-linked custom creatures, including scene placements.
- Item Creator follows the Create Creature appearance-first workflow, with searchable sources, 3D previews or icon fallback, and retained clone, appearance-only and scratch creation.
- Reference Item Browser presents item and mount previews before the item information.
- Restore the original illustrated feature icons on the installer welcome screen while retaining the current branding and installer workflow.
- See [3.3.2 release notes](RELEASE-3.3.2.md).

## 3.3.1 — Community Edition — December 21, 2026

- Replace expanded scene step forms with a single action editor and compact ordered timeline.
- Add edit, update, move up/down, remove and cancel controls; preserve unsaved action changes until explicitly added or updated.
- Plot pending movement actions on the local scene map; retain waypoint geometry, timing and server-side validation.
- Upgrade directly from 3.3.0 with unchanged scene payloads, schemas, grants, and game-client requirements.
- See [3.3.1 release notes](RELEASE-3.3.1.md).

## 3.3.0 — Community Edition — December 21, 2026

- Finalize the 3.3.0 development series: proximity-triggered conversations, advanced mounted scene timelines, and the surviving scene actor as native turn-in NPC.
- Yard-scale local placement and choreography maps, route validation, paired departures, and explicit intermediate waypoint splitting.
- Full published quest/storyline/reward editing, scene revisions and same-zone relocation.
- Objective Planner, Game Object Studio, Visual Quest Chain Designer and improved humanoid NPC appearance/equipment previews.
- Preserve upgrades from 3.2.0 and all supported 3.3.0 previews, including 4.3. Standard unmodified WotLK clients; no new schema or grants compared with Preview 4.3.
- See [3.3.0 release notes](RELEASE-3.3.0.md).

## 3.3.0 Preview 4.3 — Community Edition

- Added yard-scale local maps for precise actor placement and advanced route choreography.
- Live controller and movement-leg distances, activation/completion rings, and color-coded route checks; click or drag destinations.
- Split long routes into intermediate legs on demand, with paired departure semantics and timeline limits preserved.
- Application-only upgrade from Preview 4.2; no database schema, mounted-scene compiler or client asset changes.
- See [Preview 4.3 release notes](RELEASE-3.3.0-PREVIEW4.3.md).

## 3.3.0 Preview 4.2 — Community Edition

- Advanced Scripted Scene mode: mount catalogue, initial mounted state, mount and dismount actions, terrain-checked route waypoints, paired rides and departures.
- SmartAI movement completion barriers, shared scene lock, watchdog and replay cooldown.
- Optional stationary actor as native turn-in NPC, preserving normal quest reward dialogue and items.
- Published route, mount and dialogue revisions; old basic scene compilation remains supported.
- Run the synthetic mounted scene compiler test before initial installation or upgrade. No extra database grants or client patches.
- See [Preview 4.2 release notes](RELEASE-3.3.0-PREVIEW4.2.md).

## 3.3.0 Preview 4.1 — Community Edition

- Resolve humanoid NPC appearances from the existing WotLK 3.3.5a client DBCs, baked NPC skin sheets, hair and clothing geometry.
- Read-only creature template equipment lookup by entry and display ID; show default template set on supported humanoids.
- Verified, precompiled browser viewer replacement during Complete-profile maintenance; rollback restores matching backed-up viewer bundles.
- Existing Preview 4 quest and object tools, release compatibility, and permissions unchanged.
- See [Preview 4.1 release notes](RELEASE-3.3.0-PREVIEW4.1.md).

## 3.3.0 Preview 4 — Community Edition

- Scene Director timeline: gesture, facing, wait and bounded actor movement.
- Objective Planner for native credit, delivery, and scene workflows.
- Game Object Studio: outdoor create/publish and relocate four native types, per-realm grants, ownership snapshots and purge guard.
- Visual draft-chain designer with external-link protection.
- See [Preview 4 notes](RELEASE-3.3.0-PREVIEW4.md) for experimental limits and test plan.

## 3.3.0 Preview 3 — Community Edition

- Restore the complete existing tabbed Quest Studio editor for published Witness Conversation quests: rewards, levels, storyline, conditions, ordinary objectives, schedules, category, supported chain links and quest giver/turn-in NPC assignments.
- Quest edits and pending scene dialogue/radius/relocation changes share one staged revision; publish or discard together. Preserve the native conversation objective, quest ID, phase and actor identity.
- Fix standalone Scene & Placement navigation; keep the sidebar hidden only in embedded placement frames.
- Clarify the uninstall purge guard when managed scene or combat scripts/dialogue still exist. Ownership safeguards remain enforced.
- Upgrade from Preview 2, including the sidebar hotfix, without resetting the world or Studio databases.

See [Preview 3 release notes](RELEASE-3.3.0-PREVIEW3.md) for details.

## 3.3.0 Preview 2 — Community Edition

- Published conversation quest revisions: edit storyline and NPC text, scene dialogue, speakers, delays and proximity through saved changes, then publish or discard.
- Relocate the whole scene or individual actors within the original zone; preserve quest ID, actor entries, spawn GUIDs and phase.
- Separate activation and completion radii with defaults of 15 and 25 yards for new scenes.
- Provision missing server-side phase seed 110000 only during authorized encounter publishing, with matching local DBC checks and collision protection; never overwrite incompatible seed data.
- Correct discovery helper load order, provide specific actor eligibility diagnostics, retain failed dialogue submissions and clarify pending creature-change deletion blockers.
- Upgrade safely from Preview 1; retain Maps/Complete assets and registered realm identity, no client or Studio database schema changes.

See [Preview 2 release notes](RELEASE-3.3.0-PREVIEW2.md) for the workflow, limitations and verification.

## 3.3.0 Preview 1 — Community Edition

- Quest Scene Builder: dedicated actors, leader, timed dialogue, radius preview and native scripted event completion.
- Precise relative outdoor placement, saved placement markers, and non-combat scene actor protection.
- Preview-only multi-zone scene phasing; existing combat encounter rules unchanged.
- Transactional scene publishing; new realm-scoped conditions grant, no Studio schema changes or client changes.
- See [preview notes](RELEASE-3.3.0-PREVIEW1.md) for setup, test plan and important limitations.

## 3.2.0 — Community Edition

- Creature Discovery Explorer: unspawned creature templates, local DBC display catalog, model variants, usage indicators and on-demand 3D previews.
- Hand off existing creature templates to Creature Creator or World Boss Manager; eligible display-only appearances can be used as a single-model override in Creature Creator.
- Read-only discovery across registered realms; no database schema migration, client changes or additional asset downloads.
- Upgrade from registered 3.1.0 or 3.2.0-preview1 with the existing Maintenance Center; preserve prior compatible backups and game data.

See [release notes](RELEASE-3.2.0.md) for verification and limitations.

## 3.1.0 — Community Edition

- Shared combat AI editor for custom creatures and world bosses: spell search, timers, aggro/health triggers, chance, summons and original combat dialogue.
- Read-only lookup of existing creature abilities, including direct SmartAI and best-effort local C++ spell references.
- Custom creature and boss loot and money, including quest-required drops.
- Creature Spawn Explorer with zone maps, spawn markers, clustering, filters, possible loot and 3D previews (Complete profile).
- Quest encounter planning with creature entry IDs and interactive placement.
- Improved World Boss preview layout, aligned spell search, and viewer-first creature reference details.
- Realm-scoped ownership, compatibility and maintenance safeguards for custom AI and loot. Upgrade from 3.0.0 and repair from 3.1.0.

See [release notes](RELEASE-3.1.0.md) for requirements, migration and verification details.

## 3.0.0 — Community Edition

Initial stable release prepared from the tested RC12 Preview 6.9.1 baseline.

- Browser-based creation studios, custom-content publishing and realm validation.
- Interactive maps and optional 3D viewer using user-provided client data.
- Automated dependency validation and correction, including a private Node runtime when needed.
- Maintenance, backup, repair, recovery and rollback safeguards.
- Unified branding, compact gold banner, author attribution and direct server-IP completion link.

See [release notes](RELEASE-3.0.0.md) for details. Historical engineering previews are retained in docs/history/ for reference; their installation instructions are superseded by the current [installation guide](INSTALLATION.md).


## 3.7.0 final preview (test)
- Portal dashboard/editor separation and staged portal creation/import.
- Studio-only creature and item drafts; published world boss revisions.
- Deployment Center for reviewed package staging and dashboard publishing.
- Corrected portal preflight expectation and precise PHP preflight diagnostics.
- Game-object 3D preview and cross-content bulk deployment remain future work.
