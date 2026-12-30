# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 7.4

Private test build, retaining the 3.7.0 version number. Includes all previous Preview 7.3 features and fixes.

## Portal ownership and activation

- The portal ownership check accepts a verified parent-to-child AreaID refinement within the same map and zone (for example, Elwynn Forest 12 to Goldshire 87). It still requires all actual spawn coordinates, orientation, GUID, template, script and condition data to match. A republish at the same location retains the authoritative child area ID. Unrelated areas, changed zones and genuinely modified rows still block publication.
- Activation options: **Walk through**, **Right-click**, and **Walk through or right-click**. New portals default to walk-through with a 1-yard nominal radius; existing portals retain click activation until edited and republished.
- Walk-through uses a dedicated invisible, stationary native SmartAI creature trigger, with a player-only line-of-sight event and teleport of the actual invoker. Radius is selectable from 1 to 3 yards; AzerothCore object-size/distance behavior makes effective range approximate. No core patch, custom client content, spell or additional phase bit is needed.
- Linked walk-through portals require both custom landing points. Each must be in the endpoint zone, within 50 yards of the corresponding endpoint, and at least 12 yards from automatic entrances on the same map. Nearby overlapping managed entrances or known landings are blocked. This is a conservative loop-prevention design, not a substitute for scouting and testing third-party teleports and collision.
- Forward faction, level and rewarded-quest restrictions are retained. Both directions require a living player who is not on a taxi. Return keeps the existing unrestricted faction/level/quest policy. GM Island inbound remains blocked.
- Triggers are owned by their portal group, stored separately from ordinary creations, and included in portal ownership checks. Disable, re-enable, revise, delete, and import/export compile/remove the trigger as appropriate. New walk-through packages use format 4; formats 1–3 remain supported. Import regenerates the trigger with remapped IDs if needed. Importing an overlapping automatic portal in the same realm is blocked rather than creating a loop.
- The verified-world-reset and ordinary purge checks now protect reserved trigger rows and recorded trigger GUIDs. Older application-only rollback is blocked because earlier previews cannot safely manage the trigger ownership data.
- No new database grants should be needed: uses existing Creature Studio, Game Object Studio, SmartAI and conditions tables.

## Upgrade and test

Keep both archive and checksum together. Run as root:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview7.4.tar.gz.sha256
mkdir -p /tmp/cs370-preview74
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview7.4.tar.gz -C /tmp/cs370-preview74
cd /tmp/cs370-preview74/creation-studio-installer
./install.sh
```

Select **Repair installation** for an existing 3.7.0 (or Upgrade for a supported older version). Keep your existing Studio and world databases. There is no need to uninstall or reset them.

1. Choose Portal Studio → existing portal #920000 → **Check ownership**. The zone 12 / area 87 mismatch should no longer block the portal. Any other reported differences should be reviewed rather than manually overriding ownership.
2. Choose **Edit**, select **Walk through**, and leave the radius at 1 yard for the initial test. For linked portals, scout and enter two separate custom landing points 12–50 yards outside the corresponding entrances. Use exact in-game GPS where possible; do not rely on terrain-only height for indoor floors.
3. Save draft; stop the managed worldserver, back up the world and Studio databases, and choose **Publish changes**. Restart the managed worldserver.
4. Walk into the entrance without clicking. Verify the destination, and (if linked) the return. Landings must not instantly trigger another portal. Test unauthorized faction/level/quest characters and the nearby area; the trigger must be invisible and unselectable.
5. Test **both** and **right-click** modes, disable travel, re-enable it, and export the published portal. Test import on a clean realm or after safely removing the original portal. Retest ownership and deletion.
6. Confirm existing quests, creatures, vendors and placement functionality is unaffected.

## Verification and limitations

The local Python/Node regression suite ran 306 tests: 259 passed and 47 environment-dependent tests skipped. Added native PHP fixture coverage for area metadata refinement, native event/action compilation, player restrictions, package round trips and landing clearance. The build environment does not have PHP CLI or a live AzerothCore/MySQL test realm, so PHP lint and the native fixtures are delegated to installer preflight, and actual movement/teleport behavior requires in-game verification. Native implementation references: [SmartScript.cpp](https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/game/AI/SmartScripts/SmartScript.cpp) and [SmartAI.cpp](https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/game/AI/SmartScripts/SmartAI.cpp). No changes published to GitHub pending testing.
