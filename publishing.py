# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Realm-scoped publishing privileges; no DDL or character/auth writes."""
import realm_discovery as rd
from release import VERSION, WRITE_VERSIONS, LOOT_VERSIONS, ITEM_VERSIONS, AI_VERSIONS, SCENE_VERSIONS, OBJECT_VERSIONS, POI_VERSIONS, NPC_SERVICE_VERSIONS
POI_TABLES=('quest_poi','quest_poi_points')
NPC_SERVICE_TABLES=('npc_vendor','creature_default_trainer')
OBJECT_TABLES=('gameobject_template','gameobject','page_text','gameobject_loot_template')
TABLES=('quest_template','quest_template_addon','quest_offer_reward','quest_request_items','creature_queststarter','creature_questender','creature_template','creature_template_model','creature','spell_dbc','spell_area','game_event','game_event_creature','creature_addon','waypoint_data','creature_loot_template','item_template','smart_scripts','creature_text','conditions')+OBJECT_TABLES+POI_TABLES+NPC_SERVICE_TABLES
SUFFIX=' TO `creationstudio`@`127.0.0.1`'
def scopes(meta):
    w=rd.ident(meta['world']); d=rd.ident(meta['database'])
    if not meta['world'].endswith('_world') or meta['world']=='_world' or meta['database']!=meta['world'].removesuffix('_world')+'_creationstudio': raise ValueError('Unsafe publishing realm')
    if any(meta.get(k) in (meta['world'],meta['database']) for k in ('auth','characters')): raise ValueError('Unsafe publishing realm overlap')
    return w,d

def expected(meta):
    w,d=scopes(meta)
    out={x+SUFFIX for x in ('GRANT USAGE ON *.*','GRANT SELECT ON '+w+'.*','GRANT SELECT, INSERT, UPDATE, DELETE ON '+d+'.*')}
    if meta['version'] in WRITE_VERSIONS:
        out|={'GRANT INSERT, UPDATE, DELETE ON '+w+'.'+rd.ident(t)+SUFFIX for t in TABLES if (t not in NPC_SERVICE_TABLES or meta['version'] in NPC_SERVICE_VERSIONS) and (t not in POI_TABLES or meta['version'] in POI_VERSIONS) and (t not in OBJECT_TABLES or meta['version'] in OBJECT_VERSIONS) and (t!='creature_loot_template' or meta['version'] in LOOT_VERSIONS) and (t!='item_template' or meta['version'] in ITEM_VERSIONS) and (t!='smart_scripts' or meta['version'] in AI_VERSIONS) and (t!='creature_text' or (meta['version'] in AI_VERSIONS and meta.get('ai_revision')==2)) and (t!='conditions' or meta['version'] in SCENE_VERSIONS)}
    return out

def apply(meta,sql=rd.sql):
    w,d=scopes(meta)
    actual=set(sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines())
    base=expected(dict(meta,version='legacy')); full=expected(dict(meta,version=VERSION,ai_revision=2))
    if not base<=actual<=full: raise ValueError('Unexpected publishing account grants')
    target=expected(meta)
    if meta['version'] in WRITE_VERSIONS: validate_world(meta,sql)
    for t in TABLES:
        g='GRANT INSERT, UPDATE, DELETE ON '+w+'.'+rd.ident(t)+SUFFIX
        if g in target-actual: sql(g)
        if g in actual-target: sql(g.replace('GRANT ','REVOKE ',1).replace(' TO ',' FROM '))
    if set(sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines())!=target: raise ValueError('Publishing grants verification failed')

def validate_world(meta,sql=rd.sql):
    scopes(meta)
    for t in TABLES+('creature_template_addon',)+(('trainer','trainer_spell') if meta.get('version',VERSION) in NPC_SERVICE_VERSIONS else ()):
        if t in NPC_SERVICE_TABLES and meta.get('version',VERSION) not in NPC_SERVICE_VERSIONS: continue
        if t in POI_TABLES and meta.get('version',VERSION) not in POI_VERSIONS: continue
        if t in OBJECT_TABLES and meta.get('version',VERSION) not in OBJECT_VERSIONS: continue
        if t=='conditions' and meta.get('version',VERSION) not in SCENE_VERSIONS: continue
        if t=='creature_text' and (meta.get('version',VERSION) not in AI_VERSIONS or meta.get('ai_revision')!=2): continue
        if t=='smart_scripts' and meta.get('version',VERSION) not in AI_VERSIONS: continue
        if t=='item_template' and meta.get('version',VERSION) not in ITEM_VERSIONS: continue
        if t=='creature_loot_template' and meta.get('version',VERSION) not in LOOT_VERSIONS: continue
        engine=sql('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=\''+meta['world']+'\' AND TABLE_NAME=\''+t+'\'')
        if engine.upper()!='INNODB': raise ValueError('Publishing requires InnoDB table: '+t)


def verify(meta, actual):
    target = expected(meta)
    actual = set(actual)
    if actual != target:
        raise ValueError("Unexpected Studio grants; missing: " + repr(sorted(target-actual)) + "; unexpected: " + repr(sorted(actual-target)))
