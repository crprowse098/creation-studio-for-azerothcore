# Creation Studio for AzerothCore — 3.7.0 Community Edition Preview 7.5

Private test installer; retains the 3.7.0 application version and includes all previous previews.

## Automatic portal arrivals

- Linked walk-through portals now have an automatic landing option. Studio derives the destination landing from the return portal and the return landing from the entrance, using each portal's facing. It searches forward first, then alternate directions/offsets if needed to avoid known managed automatic entrances.
- **Recalculate both landing points** replaces both offsets. The two individual calculation buttons replace just one. Existing saved arrival locations are retained by default; manually editing an arrival turns automatic updating off. Automatic mode is an editor convenience, not an instruction persisted in the package: exported portal recipes retain the exact reviewed landing coordinates.
- Live local yard diagrams, zone map overlays and measured clearance distinguish the physical portals from their corresponding landings. The editor and server identify the specific conflicting entrance and landing, including its group and measured distance. Only conflicts involving the edited/imported portal group block that operation. Other published groups are not modified.
- Map-based automatic landings query the existing terrain service and revalidate the returned point on submission. Exact GPS/manual endpoints produce an offset retaining standing Z. Scout and adjust before saving, especially in buildings or near obstacles. Unknown, incomplete or rejected terrain points are not safe automatic landings.
- No new spells, phase bits, database grants, custom client data or core changes. Existing portal package formats 1–4 and prior ownership checks remain supported.

## Landing distance

The 12-yard universal exclusion is replaced with a reach-aware conservative rule. Native AzerothCore distance checks include object combat reach as well as nominal distance; just moving 3 yards from a 1-yard trigger is not reliably safe.

| Nominal trigger radius | Typical minimum clearance | Initial automatic offset |
| --- | --- | --- |
| 1 yd | 6 yd | 8 yd |
| 2 yd | 7 yd | 9 yd |
| 3 yd | 8 yd | 10 yd |

These figures assume native trigger combat reach at most 1.5 yards, an allowance of 3 yards for player reach and a 0.5-yard margin. When the local model reports greater reach, the minimum grows. If reach metadata is missing, the minimum remains 12 yards and the initial offset is 14 yards. Actual current-realm clearance is checked again on staging, publication and import, not trusted from browser data. The selected arrival must be in the endpoint zone, no more than 50 yards from the endpoint, and at least five yards from its departure portal if on the same map. The actual game may use different effective distances for enlarged players, custom core behavior or other teleports. A native per-player cooldown was not implemented: shared SmartAI event cooldown does not provide that guarantee. Test both directions and other nearby entrances in game.

This preview preserves the earlier parent-to-child area metadata ownership fix (e.g. Elwynn Forest 12 to Goldshire 87), stable portal IDs, explicit draft republish, linked return, native walk-through/right-click/both options, disable/re-enable and package support. GM Island inbound remains blocked. All prior vendor, quest, creature and collectible features are retained. Older application-only rollback is blocked; restore coordinated application and database backups if necessary.

## Upgrade and test

Run as root with archive and checksum in the same directory:

```sh
sha256sum -c creation-studio-for-azerothcore-3.7.0-community-edition-preview7.5.tar.gz.sha256
mkdir -p /tmp/cs370-preview75
tar -xzf creation-studio-for-azerothcore-3.7.0-community-edition-preview7.5.tar.gz -C /tmp/cs370-preview75
cd /tmp/cs370-preview75/creation-studio-installer
./install.sh
```

Use **Repair installation** for an existing 3.7.0 (Upgrade for an older supported release). Keep existing Studio and world databases; no uninstall or reset needed.

1. Edit portal #920000 in Portal Studio, keep both existing physical endpoint locations, select **Walk through**, radius 1 yard, and linked return.
2. Expand **Separate landing locations** and choose **Recalculate both landing points**. Inspect each clearance and any named conflict. If a landing is in an obstacle, enter exact GPS from a safe standing point or use the map to select a different landing. Confirm you have scouted both.
3. Save draft. Stop the managed worldserver, back up the world and Studio databases, publish changes and restart. Walk into each portal without clicking. Verify you arrive clear of the other portal and can walk back through it deliberately.
4. Test manual override, recalculation, radius changes, and another portal near the destination. The error must identify the specific conflicting point. Test that disabling travel removes triggers and re-enabling works. Export/import on a clean realm or after safely removing the original; test that the positions and access rules match.
5. Verify ordinary click-only portals, vendors, quests and creatures remain unaffected.

## Verification

Local Python/Node regression suite: 308 tests, 261 passed, 47 environment-dependent skips. The Node editor fixture exercises automatic offsets, both directions, manual overrides, distances, conflicts, outdoor terrain lookup and stale asynchronous results, alongside previous map controls. Added native PHP fixture cases for compact clearance, larger/unknown reach, named conflicts and isolation. PHP CLI and live AzerothCore/MySQL are unavailable in this build environment; PHP lint and native fixtures run during installer preflight. Actual walk-through behavior requires the above in-game test.

Native implementation references: [Object.cpp](https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/game/Entities/Object/Object.cpp), [SmartScript.cpp](https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/game/AI/SmartScripts/SmartScript.cpp), [ConditionMgr.cpp](https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/game/Conditions/ConditionMgr.cpp). GitHub project unchanged pending your testing.
