# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Conservative read-only checks for an administrator-confirmed world reset.

Absence of one quest is not evidence of a reset. Refuse any surviving or
ambiguous allocation in Studio's reserved ranges, recorded paths, GUIDs,
events, or known stock NPC changes. Never change world or character data.
"""
import json
import re
import subprocess
import publishing
import realm_discovery as rd

RANGE = "BETWEEN 900000 AND 999999"
SPELL_RANGE = "BETWEEN 110000 AND 110999"
SCRIPT_RANGE = "BETWEEN 90000000 AND 99999999"
TRIGGER_RANGE = "BETWEEN 1200000 AND 1299999"


def audit_references(studio, sql):
    """Read durable audit references which aren't in the placement tables."""
    rows = sql(f"SELECT HEX(message) FROM {studio}.audit WHERE message LIKE 'GO STUDIO %' OR message LIKE 'NPC % quest giver flag enabled;%' ORDER BY id")
    npcs, objects, triggers = set(), set(), set()
    for raw in rows.splitlines():
        try:
            message = bytes.fromhex(raw).decode("utf-8")
            if message.startswith("GO STUDIO "):
                match = re.fullmatch(r"GO STUDIO ([0-9]+) (.+)", message, re.DOTALL)
                if not match or not 900000 <= int(match[1]) <= 999999:
                    raise ValueError()
                record = json.loads(match[2])
                guid = record["guid"]
                if type(guid) is not int or not 1 <= guid <= 4294967295:
                    raise ValueError()
                objects.add(guid)
                guids = record.get("guids", [guid])
                if (not isinstance(guids, list) or not 1 <= len(guids) <= 12
                        or any(type(x) is not int or not 1 <= x <= 4294967295 for x in guids)
                        or guids[0] != guid or len(set(guids)) != len(guids)):
                    raise ValueError()
                objects.update(guids)
                trigger = record.get("trigger")
                if trigger is not None:
                    if not isinstance(trigger, dict) or type(trigger.get("entry")) is not int or trigger["entry"] != int(match[1])+300000:
                        raise ValueError()
                    trigger_guid = trigger.get("guid")
                    if type(trigger_guid) is not int or not 1 <= trigger_guid <= 4294967295:
                        raise ValueError()
                    triggers.add(trigger_guid)
                if "retired_trigger_guid" in record:
                    retired = record["retired_trigger_guid"]
                    if type(retired) is not int or not 1 <= retired <= 4294967295:
                        raise ValueError()
                    triggers.add(retired)
            else:
                match = re.fullmatch(r"NPC ([0-9]+) quest giver flag enabled; original npcflag=([0-9]+)(?:; new npcflag=[0-9]+; quests=[0-9,]+)?", message)
                if not match or not 1 <= int(match[1]) <= 4294967295 or int(match[2]) & 2:
                    raise ValueError()
                npcs.add(int(match[1]))
        except (ValueError, TypeError, KeyError, OverflowError):
            raise ValueError("World reset cannot be verified: an NPC or Game Object Studio audit record is ambiguous. Keep Studio data.") from None
    return npcs, objects, triggers


def verify(meta, sql=None):
    """Check supported allocations in the bound world. Fail closed on a query error."""
    sql = sql or rd.sql
    world, studio = publishing.scopes(meta)
    checks = {}
    def probe(label, table, where):
        checks[label] = f"EXISTS(SELECT 1 FROM {world}.{rd.ident(table)} w WHERE {where})"
    def in_range(col):
        return f"w.{rd.ident(col)} {RANGE}"

    # The world must be populated, not simply an empty freshly created schema.
    for table, column in (("quest_template","ID"), ("creature_template","entry"),
                          ("gameobject_template","entry"), ("item_template","entry")):
        checks["empty "+table] = f"NOT EXISTS(SELECT 1 FROM {world}.{rd.ident(table)} WHERE {rd.ident(column)} BETWEEN 1 AND 899999)"
    # Every Studio-created template or dependent row, even if the primary
    # quest/template has already disappeared. Treat unrelated reserved IDs
    # as ambiguous too: a clean reset is not the place to infer ownership.
    for table, columns in (
        ("quest_template", ("ID",)),
        ("quest_template_addon", ("ID", "NextQuestID", "BreadcrumbForQuestId")),
        ("quest_offer_reward", ("ID",)), ("quest_request_items", ("ID",)),
        ("creature_queststarter", ("id","quest")), ("creature_questender", ("id","quest")),
        ("quest_poi", ("QuestID",)), ("quest_poi_points", ("QuestID",)),
        ("creature_template", ("entry","lootid")), ("creature_template_model", ("CreatureID",)),
        ("creature_template_addon", ("entry",)), ("creature", ("id",)),
        ("creature_loot_template", ("Entry","Item")), ("creature_text", ("CreatureID",)),
        ("item_template", ("entry",)), ("gameobject_template", ("entry",)),
        ("gameobject", ("id",)), ("page_text", ("ID",)), ("gameobject_loot_template", ("Entry","Item")),
    ):
        predicate = " OR ".join(in_range(col) for col in columns)
        if table == "quest_template_addon":
            predicate += f" OR ABS(w.PrevQuestID) {RANGE}"
        if table == "quest_template":
            predicate += " OR " + " OR ".join(f"ABS(w.RequiredNpcOrGo{n}) {RANGE}" for n in range(1,5))
            predicate += " OR " + " OR ".join(in_range(f"RequiredItemId{n}") for n in range(1,7))
        if table == "gameobject_template":
            predicate += f" OR (w.type IN (3,10) AND w.Data1 {RANGE}) OR (w.type=9 AND w.Data0 {RANGE})"
        probe(table, table, predicate)

    if meta.get("version") in publishing.NPC_SERVICE_VERSIONS:
        probe("npc_vendor", "npc_vendor", in_range("entry"))
        probe("creature_default_trainer", "creature_default_trainer", in_range("CreatureId"))
        for table,col in (("creature_template","entry"),("creature","id"),("creature_template_model","CreatureID"),("creature_template_addon","entry"),("creature_loot_template","Entry"),("creature_text","CreatureID"),("npc_vendor","entry"),("creature_default_trainer","CreatureId"),("creature_queststarter","id"),("creature_questender","id")):
            probe("portal trigger "+table,table,f"w.{rd.ident(col)} {TRIGGER_RANGE}")
        probe("portal trigger scripts","smart_scripts",f"w.source_type=0 AND w.entryorguid {TRIGGER_RANGE}")
        probe("portal trigger conditions","conditions",f"((w.SourceTypeOrReferenceId=22 AND w.SourceId=0) OR (w.SourceTypeOrReferenceId=30 AND w.SourceGroup=0)) AND w.SourceEntry {TRIGGER_RANGE}")

    # Phase templates and spell-area relations are checked independently.
    # An exact, unused seed is harmless (it may have been provisioned before
    # the reset); a generated/altered spell or any reserved spell_area blocks.
    seed = ("w.ID=110000 AND w.Name_Lang_enUS='Creation Studio - Phase Template' "
            "AND w.Attributes=448 AND w.CastingTimeIndex=1 AND w.DurationIndex=21 "
            "AND w.RangeIndex=1 AND w.EquippedItemClass=-1 AND w.Effect_1=6 "
            "AND w.EffectAura_1=261 AND w.ImplicitTargetA_1=1 AND w.EffectMiscValue_1=65537 "
            "AND w.SchoolMask=1 AND w.Effect_2=0 AND w.Effect_3=0 AND w.EffectTriggerSpell_1=0 "
            "AND w.EffectAura_2=0 AND w.EffectAura_3=0")
    probe("spell_dbc", "spell_dbc", f"w.ID {SPELL_RANGE} AND NOT COALESCE(({seed}),0)")
    probe("spell_area", "spell_area", f"w.spell {SPELL_RANGE} OR ABS(w.aura_spell) {SPELL_RANGE} OR w.quest_start {RANGE} OR w.quest_end {RANGE}")
    probe("smart_scripts", "smart_scripts", f"(w.source_type IN (0,1) AND w.entryorguid {RANGE}) OR (w.source_type=9 AND w.entryorguid {SCRIPT_RANGE})")
    probe("conditions", "conditions", f"(w.SourceTypeOrReferenceId=4 AND (w.SourceGroup {RANGE} OR w.SourceEntry {RANGE})) OR (w.SourceTypeOrReferenceId=22 AND ((w.SourceId IN (0,1) AND w.SourceEntry {RANGE}) OR (w.SourceId=9 AND w.SourceEntry {SCRIPT_RANGE}))) OR (w.ConditionTypeOrReference IN (8,9,14,28,47) AND w.ConditionValue1 {RANGE})")

    # GUIDs, patrol paths and event IDs do not occupy the custom entry range.
    # Check them even if the parent template/creature row is missing.
    owners = f"(SELECT guid,payload FROM {studio}.placement_drafts WHERE guid>0 UNION ALL SELECT guid,payload FROM {studio}.world_bosses WHERE guid>0)"
    def owned_guid(expr):
        return f"EXISTS(SELECT 1 FROM {owners} o WHERE o.guid={expr})"
    for table in ("creature", "creature_addon", "game_event_creature"):
        probe(table+" recorded GUID", table, owned_guid("w.guid"))
    probe("creature_multispawn recorded GUID", "creature_multispawn", owned_guid("w.spawnId"))
    probe("smart_scripts recorded GUID", "smart_scripts", "w.source_type=0 AND "+owned_guid("-w.entryorguid"))
    probe("conditions recorded GUID", "conditions", "w.SourceTypeOrReferenceId=22 AND w.SourceId=0 AND "+owned_guid("-w.SourceEntry"))
    for table, col in (("waypoint_data","id"), ("creature_addon","path_id"), ("creature_template_addon","path_id")):
        probe(table+" recorded path", table, f"EXISTS(SELECT 1 FROM {owners} o WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(o.payload,'$.movement.path_id')) AS UNSIGNED)>0 AND CAST(JSON_UNQUOTE(JSON_EXTRACT(o.payload,'$.movement.path_id')) AS UNSIGNED)=w.{col})")
    for table in ("game_event","game_event_creature"):
        probe(table+" recorded event", table, f"EXISTS(SELECT 1 FROM {studio}.world_bosses b WHERE b.event_id>0 AND b.event_id=ABS(w.eventEntry))")

    try:
        npcs, objects, triggers = audit_references(studio, sql)
        # Chunk lists to avoid massive statements. IDs are parsed integers only.
        for name, ids, table, col, other in (
            ("NPC quest giver flag", npcs, "creature_template", "entry", " AND (w.npcflag & 2)<>0"),
            ("Game Object Studio GUID", objects, "gameobject", "guid", ""),
            ("Game Object Studio addon GUID", objects, "gameobject_addon", "guid", ""),
            ("Game Object Studio event GUID", objects, "game_event_gameobject", "guid", ""),
            ("Portal trigger GUID", triggers, "creature", "guid", ""),
            ("Portal trigger addon GUID", triggers, "creature_addon", "guid", ""),
            ("Portal trigger event GUID", triggers, "game_event_creature", "guid", ""),
            ("Portal trigger multispawn GUID", triggers, "creature_multispawn", "spawnId", ""),
            ("Portal trigger spawn script", {-x for x in triggers}, "smart_scripts", "entryorguid", " AND w.source_type=0"),
            ("Portal trigger spawn conditions", {-x for x in triggers}, "conditions", "SourceEntry", " AND w.SourceTypeOrReferenceId=22 AND w.SourceId=0"),
        ):
            ordered = sorted(ids)
            for n in range(0,len(ordered),500):
                values = ",".join(map(str,ordered[n:n+500]))
                probe(f"{name} group {n//500+1}", table, f"w.{col} IN ({values})"+other)
        query = " UNION ALL ".join(f"SELECT '{name}', {expr}" for name,expr in checks.items())
        result = sql(query)
    except (subprocess.SubprocessError, OSError):
        raise ValueError("World reset cannot be verified: a required read-only database check failed. Keep Studio data and inspect the realm schema.") from None
    actual = {}
    for line in result.splitlines():
        fields = line.split("\t")
        if len(fields)!=2 or fields[0] in actual or fields[1] not in ("0","1"):
            raise ValueError("World reset check returned an unexpected result. Keep Studio data.")
        actual[fields[0]] = fields[1]
    if actual.keys()!=checks.keys():
        raise ValueError("World reset check was incomplete. Keep Studio data.")
    blocked = [name for name in checks if actual[name]=="1"]
    if blocked:
        raise ValueError("World reset cleanup blocked: surviving or ambiguous rows / empty catalog in "+", ".join(blocked)+". No world rows were changed. Keep Studio data until reviewed.")
