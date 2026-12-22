# Creation Studio for AzerothCore — 3.3.0 Preview 3
Community Edition · Full published conversation quest editing

## What's new

Preview 3 incorporates the standalone Scene & Placement sidebar hotfix and restores the normal Quest Studio editor for published Witness Conversation quests. The separate restricted storyline form from Preview 2 is no longer the main editing path.

- Full existing editor tabs: General, Storyline, Personalization, Location, Objectives, Conditions, Rewards, NPCs and Advanced.
- Edit money, XP difficulty, guaranteed items and selectable item rewards, honor, arena points, existing title and reward spell fields, player levels, eligibility (including reputation requirements), schedule, category, progress/completion dialogue, ordinary kill/object/item objectives, supported quest-chain links, and quest giver/turn-in NPCs.
- Scene settings remain in Scene & Placement: dialogue, participants' roles, timing, channel, proximity, same-zone group or individual relocation.
- Full editor changes and Scene & Placement changes are staged in the same pending revision. Publishing applies both together; discarding removes pending changes only.
- Standalone placement views retain the Studio sidebar with Quest Studio expanded. The embedded map in the unpublished quest editor still hides its duplicate sidebar.
- Uninstall diagnostics now identify managed creature scripts/dialogue from either combat or conversation scenes. Purge still protects ownership metadata.
- All Preview 2 fixes, automatic server-side phase seed, existing installation and maintenance, creature/item/world-boss features and existing assets are retained.

## Upgrade from Preview 2 (recommended for the Maelstrom test realm)

No uninstall, database reset, character reset or game client changes are needed. Back up the existing Studio database, the managed world database and the application. Run the worldserver so Maintenance Center can verify the registered realm. 

Extract the release separately, then run:

```sh
sha256sum -c creation-studio-for-azerothcore-3.3.0-preview3-community-edition.tar.gz.sha256
tar -xzf creation-studio-for-azerothcore-3.3.0-preview3-community-edition.tar.gz
cd creation-studio-installer
sudo ./install.sh
```

Open the private installer wizard URL via your normal SSH tunnel and choose **Maintenance Center → Upgrade installation**, confirming the registered Studio database (Maelstrom). The Preview 2 sidebar hotfix is compatible with this upgrade. The existing application backup and health checks are retained. The artwork still identifies 3.3.0 Community Edition; the application and installer text identifies Preview 3.

For a fresh installation use the Maps or Complete profile for scenes; supply only your own existing original WotLK client assets. See INSTALLATION.md. No database schema migration is required. The installer does not publish any quest revisions. Existing drafts, published quests, creatures, spawns, pending revisions and extracted assets are retained on upgrade.

Application-only downgrade from Preview 3 to Preview 1 or 2 is blocked because earlier editors do not support full scene quest revisions. Use coordinated pre-upgrade snapshots if a downgrade is necessary; automatic rollback of an unsuccessful upgrade remains available.

## Test the restored editor

1. In Quest Dashboard, locate published quest **Secrets in the Shadows** (900000 in the original Maelstrom test).
2. Select **Edit**. Confirm the usual nine editor tabs appear, with the current conversation still attached under Objectives.
3. Open **Rewards**. For instance, change money from 500 copper (5 silver) to 1000 copper (10 silver). You may also adjust XP difficulty or assign a valid item reward.
4. Save changes. The live world remains unchanged; the dashboard should show a pending revision.
5. If desired, edit dialogue or relocate actors using **Scene & placement**. Verify the sidebar and then save the scene changes. Reopen Edit and confirm the reward edits are still present.
6. Stop the managed worldserver and verify backups of both databases. In Quest Dashboard, select **Publish Changes** and acknowledge the effects on active player progress.
7. Restart the worldserver. Test with a normal disposable character: accept the quest, listen, receive event completion and turn in to receive the new reward. Verify the actors remain in the correct phase and appear only to eligible quest players.
8. Repeat with a storyline edit and an ordinary non-scene objective if desired. Use Discard Changes to verify that an unpublished edit does not affect the live quest.

## Ownership and compatibility safeguards

The full editor uses the ordinary quest field and reference validators. Existing quest IDs, scene participants, phase spell and masks, spawn GUIDs and the native scripted event objective remain protected. The scene-owned AreaDescription and exploration/event flag are derived by the scene compiler, not removed by an ordinary quest edit. The editor rejects automatic completion/reward flags and use of a managed conversation actor as a quest giver or kill objective. New dedicated custom combat placements require a separate combat encounter; ordinary existing creature/objective and item requirements may be edited. Normal quest giver/turn-in NPC changes retain the existing explicit authorization requirement for enabling a missing quest giver flag.

Publishing locks and compares the original managed world quest, scene scripts, conditions, actor templates, spawn GUIDs and phase binding before changes. It updates only changed quest columns and NPC relations; non-scene edits do not recreate actors or rewrite unchanged conversations. If a scene is also revised, only its verified managed scripts and planned coordinates are changed in the same transaction. Externally changed managed rows fail safely. Active character quest states are not reset or migrated by publishing; test changes to requirements or turn-in with a fresh/abandoned test quest and coordinate production edits.

This restores the existing editor's capabilities; it does not add fields which normal Quest Studio did not expose (such as faction reputation reward amounts). Reputation eligibility fields remain editable. Actor membership changes, published-scene removal, cross-zone scene movement, new dedicated combat placement inside a conversation, and scene export remain unsupported. The phase and chat limitations described in Preview 2 still apply. No custom MPQ, modified client, DBC edit or player download is required.

## Build verification

- PHP 8.4.27 lint: all 20 public PHP files passed.
- Bundled JavaScript and embedded placement script syntax passed.
- Regression suite: 179 tests run; 175 passed, four root-only permission/backup tests skipped.
- Render fixture confirmed the real published quest form contains all nine tabs, existing reward values, read-only quest ID, scene attachment and Save Changes.
- Synthetic database tests covered full quest edits, NPC changes, flag authorization, ordinary objective and item validation, combined scene/reward revisions, forbidden actor references, protected metadata, external row conflicts and no scene rewrites for quest-only edits.
- Navigation fixture confirmed normal sidebar for standalone scene views, hidden duplicate sidebar for embedded placement. No test was run on a live MySQL/AzerothCore realm or in a full browser against one; follow the above gameplay checklist.

See RELEASE-3.3.0-PREVIEW2.md and RELEASE-3.3.0-PREVIEW1.md for historical preview notes. Preview 3 supersedes their published quest field restrictions.
