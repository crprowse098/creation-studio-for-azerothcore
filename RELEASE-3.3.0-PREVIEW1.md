# Creation Studio for AzerothCore — 3.3.0 Preview 1

## Quest Scene Builder: Witness Conversation

A conversation is a quest-controlled outdoor scene, not a combat objective. This preview uses native AzerothCore SmartAI, creature text, a server-side phase aura and quest event completion. The stock 3.3.5a client is unchanged.

### Upgrade from 3.2.0

Use the extracted installer and the existing **Maintenance Center → Upgrade installation** on the verified realm. Choose the Maps or Complete profile on fresh installations. Back up the world **and** Creation Studio databases and application before upgrading. No schema migration is performed; existing quests, creatures, items, world bosses and placement records are preserved. The upgrade adds a world-database INSERT/UPDATE/DELETE grant limited to `conditions` for the existing Studio account. Unsupported realm identities remain blocked.

Preview 1 includes new executable files, scene metadata and world rows. The application's older-version rollback is deliberately refused after moving to this preview; restore coordinated pre-upgrade snapshots if a downgrade is necessary. Automatic rollback on an unsuccessful upgrade still restores the previous application and grants.

### Create your first scene

1. In Creature Studio create one to eight **dedicated**, distinct custom creature entries. Fresh copies must have no existing spawns, AI, combat abilities, loot, cash, quest roles, NPC services or pending updates. They may not be world bosses. You can use the appearance of any compatible existing model.
2. In Quest Studio create the quest and select **Witness Conversation → Require a conversation scene for this quest** in Objectives. Do not add the actors as kill targets. Keep optional unrelated objectives if needed; standard custom creature combat objectives cannot share this preview's scene placements.
3. Enter a quest giver, turn-in NPC, story, objective summary and reward. Save the unpublished quest.
4. Open **Encounters & Placement**. Select a zone with a generated map and click the leader's location. Save the placement. Keep the scene well inside the zone and use an outdoor location with unobstructed terrain.
5. Place the remaining actor entries close together. Choose **Precise actor placement**, select the saved leader placement, enter offsets in X and Y yards (e.g. 3, 0 then 0, 3), and click **Use relative position**. Review terrain height, orientation and save each placement. The map shows saved actor markers and previews the leader's radius. Terrain coordinates do not validate building or water collision.
6. Scroll to **Quest Scene Builder**, choose the leader, enter a scene name and the objective text, configure the radius (5–30 yards). Add dialogue lines, choose a speaker and Say/Yell/Emote text, and enter a delay relative to the previous line. The first delay can be 0; later delays are 1–30 seconds. Maximum 24 lines, 180 seconds of dialogue timing, and 240 UTF-8 bytes per line.
7. Confirm these are dedicated non-combat actors and **Save conversation scene**. Saved placements are now locked until you remove the scene draft. Removing a draft scene retains placements and keeps the witness requirement selected; reconfigure the conversation or explicitly clear the witness requirement on the quest editor before publishing a different kind of encounter.
8. Stop the managed worldserver, back up the world database, and publish the quest using Quest Dashboard or Quest Chains & Publishing. Restart the managed worldserver. The transaction creates the quest, all actor spawns, shared phase/aura, dialogue lines, the leader action list, and eligible-player trigger conditions.
9. Enter the game, accept the quest and approach the leader. The conversation plays; a native quest event is awarded three seconds after the final line. Turn in the quest once all other objectives are met.

## Runtime contract and limitations

- Requires the previously validated server-side `spell_dbc` seed ID **110000** with `EffectAura_1=261`, `EffectMiscValue_1=65537`. Publishing fails safely when it is absent or changed. No template is fabricated or installed by this preview. The Studio scans for free phase bits and spell IDs before publishing. Older combat encounters remain Elwynn-only; conversation scenes permit other outdoor zones as **experimental** deployments. Start in Elwynn Forest and test all other zones individually; this package has not been validated in a live worldserver.
- Scene-specific templates are converted to friendly faction 35, passive stationary SmartAI actors with non-attackable and PC/NPC immune unit flags. They remain managed by the scene and cannot be edited, exported independently, removed or reused as other quest objectives after publishing. Originals used as appearance sources are untouched.
- One scene per quest, with a single shared leader and no concurrent playback; players on the same quest share the encounter. Scene credit uses quest_template.AreaDescription, quest_template_addon.SpecialFlags bit 2, and SmartAI action 15. No hidden kill objective or automatic turn-in.
- Initial proximity is **out-of-combat line of sight** and the leader's distance, gated to living players with an accepted incomplete quest. Through-wall eavesdropping is not supported in Preview 1. The speaker uses exact spawned actor GUIDs. The cooldown is the sequence duration plus five seconds; allowOverride is disabled.
- At the final event, living nearby players with an eligible quest receive individual event credit within the configured radius. No automatic group-wide grant; a late arrival may receive credit, while a player outside the radius at the final event will not. This is **not** a continuous attendance check or private per-player instance. Dialogue chat visibility/range follows the core configuration and phase behavior.
- Only Say, Yell and Emote text are supported in this preview. Whispers, custom animation, per-player tracking and scene deletion/editing after publication are deferred. No SQL export of scenes. Quest-bound scene placements remain visible until quest turn-in/abandon according to the server's phase handling.
- There is no deployed AzerothCore/MySQL worldserver available in the build environment. Test on a non-production realm with backups before sharing this preview.

## In-game verification checklist

- Before accepting the quest: a normal player cannot see or interact with scene actors. Verify ordinary creatures/players remain visible.
- After acceptance: scene actors are visible; enter radius and confirm each actor speaks in sequence. Verify the actors do not attack or take damage.
- Leave the radius before the final line: no credit when outside the final radius; return to hear the next replay.
- Two quest-holders: ensure no overlapping lines, both nearby players are credited at the final event, and a player without the quest does not receive credit. Check the first player turning in does not interrupt the second. A late joiner can receive credit in this preview.
- Confirm the event objective completes without killing and other quest objectives still require completion.
- Verify quest abandonment/turn-in removes scene visibility for that player, and a repeatable quest can replay. Confirm the worldserver log has no rejected SmartAI rows, conditions, text groups or phase-aura errors.
- Test different outdoor zones only after Elwynn succeeds. Verify turn-in, zone transitions, and simultaneous phased quests.
- Test existing ordinary quests, creature creation, world bosses, and upgrade from your registered 3.2.0 realm.

## Technical references

- https://www.azerothcore.org/wiki/smart_scripts (events 10/11, actions 1/8/15/80, targets 10/17, timed action lists)
- https://www.azerothcore.org/wiki/conditions (source type 22)
- https://www.azerothcore.org/wiki/creature_text
- https://www.azerothcore.org/wiki/quest_template and https://www.azerothcore.org/wiki/quest_template_addon (AreaDescription and scripted event flag)

### Build verification

- PHP 8.4 CLI: all bundled public PHP files linted successfully.
- Node: Scene Builder JavaScript and the embedded placement JavaScript passed syntax checks.
- Regression suite: 172 tests run, 168 passed and four root-only permission/backup tests skipped.
- Synthetic three-actor scene compiler verified exact speaker GUIDs, event credit, delays, invalid-input rejection, and realm-scoped upgrade grants.
- Browser interaction and real worldserver/MySQL scene playback were not verified in the build environment; perform the in-game checklist before production use.
