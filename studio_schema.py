# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""One-way audit capacity migration for the verified managed Studio database.

Maintenance invokes this only after the full Studio dump and recovery journal
exist. Do not grant ALTER to the application account or modify game databases.
"""
import re
import realm_discovery as rd

def studio_db(meta):
    db=meta['database']
    rd.ident(db)
    if any(db.casefold()==meta[k].casefold() for k in ('world','characters','auth')):
        raise ValueError('Studio database conflicts with a game database')
    # Accept exactly the naming policy used by verified realm discovery.
    expected='acore_creationstudio' if meta['world']=='acore_world' else meta['world'].removesuffix('_world')+'_creationstudio'
    if len(expected)>48: expected='creationstudio_realm_'+str(meta['realm_id'])
    if db!=expected: raise ValueError('Unexpected managed Studio database')
    return db

def audit_column(db):
    row=rd.sql(
        "SELECT c.DATA_TYPE,c.IS_NULLABLE,c.CHARACTER_SET_NAME,c.COLLATION_NAME,"
        "IF(c.COLUMN_DEFAULT IS NULL,1,0),IF(c.EXTRA='',1,0),IF(c.COLUMN_COMMENT='',1,0) "
        "FROM information_schema.COLUMNS c JOIN information_schema.TABLES t "
        "ON c.TABLE_SCHEMA=t.TABLE_SCHEMA AND c.TABLE_NAME=t.TABLE_NAME "
        f"WHERE c.TABLE_SCHEMA='{db}' AND c.TABLE_NAME='audit' AND c.COLUMN_NAME='message' "
        "AND t.TABLE_TYPE='BASE TABLE' AND t.ENGINE='InnoDB'")
    parts=row.split('\t')
    if len(parts)!=7 or parts[1]!='NO' or parts[4:]!=['1','1','1'] or parts[0] not in ('text','mediumtext','longtext'):
        raise ValueError('Unsupported Studio audit.message definition; no automatic schema change')
    kind,_,charset,collation,*_=parts
    for value in (charset,collation):
        if not re.fullmatch(r'[A-Za-z0-9_]{1,64}',value):
            raise ValueError('Unexpected audit column character set or collation')
    return kind,charset,collation

def ensure_audit_capacity(meta):
    db=studio_db(meta)
    kind,charset,collation=audit_column(db)
    if kind in ('mediumtext','longtext'):
        return False
    # ALTER is implicit-commit DDL. A bounded metadata-lock wait avoids hanging
    # behind active web requests; a larger audit table may need longer to copy.
    rd.sql(f'SET SESSION lock_wait_timeout=15; ALTER TABLE {rd.ident(db)}.`audit` '
           f'MODIFY COLUMN `message` MEDIUMTEXT CHARACTER SET {charset} COLLATE {collation} NOT NULL;',
           timeout=300)
    if audit_column(db)!=('mediumtext',charset,collation):
        raise ValueError('Studio audit column expansion verification failed')
    return True

_AUDIT_MESSAGE=re.compile(r'^  `message` (text|mediumtext|longtext)(?=\s|,|$)',re.M)
_ORDER={'text':0,'mediumtext':1,'longtext':2}

def rollback_schema_compatible(saved,current):
    """Only tolerate widening of audit.message; never narrow or restore SQL."""
    if saved==current: return True
    if saved.keys()!=current.keys() or 'audit' not in saved: return False
    if any(saved[n]!=current[n] for n in saved if n!='audit'): return False
    old,old_opts=saved['audit']; new,new_opts=current['audit']
    before=_AUDIT_MESSAGE.findall(old); after=_AUDIT_MESSAGE.findall(new)
    return (old_opts==new_opts and len(before)==len(after)==1 and
            _ORDER[before[0]]<_ORDER[after[0]] and
            _AUDIT_MESSAGE.sub('  `message` CAPACITY',old)==_AUDIT_MESSAGE.sub('  `message` CAPACITY',new))

def verify_rollback_timeline(meta,public):
    """Refuse restoring a smaller editor over longer live or pending scenes."""
    db=studio_db(meta)
    page=public/'quest-scene.php'
    text=page.read_text() if page.is_file() else ''
    matches=re.findall(r'const CS_SCENE_MAX_LINES\s*=\s*(\d+)\s*;',text)
    cap=int(matches[0]) if len(matches)==1 else 0
    if cap>=48: return
    count=rd.sql(f'SELECT COUNT(*) FROM {rd.ident(db)}.`drafts` WHERE '
                 f"COALESCE(JSON_LENGTH(JSON_EXTRACT(payload,'$._scene.lines')),0)>{cap} OR "
                 f"COALESCE(JSON_LENGTH(JSON_EXTRACT(payload,'$._pending_revision._scene.lines')),0)>{cap}")
    if count!='0':
        raise ValueError('Backup editor cannot manage current or pending scene timelines. Retain the current installer or use coordinated application and database recovery.')

def verify_rollback_scene_features(meta,public):
    """Older 3.4.0 test builds cannot manage expanded/visibility scenes."""
    db=studio_db(meta)
    page=public/'quest-scene.php'
    source=page.read_text() if page.is_file() else ''
    if re.search(r'const CS_SCENE_VISIBILITY_FEATURE\s*=\s*1\s*;',source):
        return
    condition=" OR ".join(
        f"JSON_EXTRACT(payload,'{prefix}.expanded_scene') IS NOT NULL"
        for prefix in ('$._scene','$._pending_revision._scene'))
    count=rd.sql(f'SELECT COUNT(*) FROM {rd.ident(db)}.`drafts` WHERE '+condition)
    if count!='0':
        raise ValueError('Backup editor cannot manage expanded or visibility-controlled scenes. Retain this installer or use coordinated application and database recovery.')


def verify_rollback_actor_additions(meta, public):
    """Older editors cannot discard new reservations or release added actors."""
    db=studio_db(meta)
    page=public/'quest-scene.php'
    source=page.read_text() if page.is_file() else ''
    if re.search(r'const CS_SCENE_ADDITION_FEATURE\s*=\s*1\s*;',source):
        return
    count=rd.sql(f"SELECT COUNT(*) FROM {rd.ident(db)}.`drafts` WHERE "
                 "JSON_EXTRACT(payload,'$._scene_added_published') IS NOT NULL OR "
                 "JSON_EXTRACT(payload,'$._pending_revision._scene_added') IS NOT NULL")
    if count!='0':
        raise ValueError('Backup editor cannot manage new published scene actors or pending actor reservations. Retain the current installer or recover the application and databases together.')

def verify_rollback_packages(meta,public):
    page=public/'quest-packages.php'
    if page.is_file() and 'const CS_PACKAGE_FEATURE=1;' in page.read_text():
        return
    db=studio_db(meta)
    count=rd.sql(f"SELECT COUNT(*) FROM {rd.ident(db)}.`audit` WHERE message LIKE 'CS PACKAGE installed %' OR message LIKE 'CS PACKAGE exported %'")
    if count!='0':
        raise ValueError('Backup does not support quest package ownership and IDs; restore coordinated pre-import backups instead.')


def verify_rollback_public_patrols(meta, public):
    """Do not install an editor that could lose per-spawn path ownership."""
    page = public / 'worldboss-movement.php'
    source = page.read_text() if page.is_file() else ''
    if 'const CS_GPS_PATROL_FEATURE=1;' not in source:
        db = rd.ident(studio_db(meta))
        gps_queries = [
            f"SELECT COUNT(*) FROM {db}.`placement_drafts` WHERE JSON_UNQUOTE(JSON_EXTRACT(payload,'$.gps_manual'))='true' AND (JSON_EXTRACT(payload,'$.movement') IS NOT NULL OR JSON_EXTRACT(payload,'$._pending_movement') IS NOT NULL)",
            f"SELECT COUNT(*) FROM {db}.`audit` WHERE (message LIKE 'CS PACKAGE %' OR message LIKE 'DEPLOY DRAFT package %') AND (message LIKE '%creation-studio-creature/8%' OR message LIKE '%creation-studio-quest/8%')",
        ]
        if any(rd.sql(query) != '0' for query in gps_queries):
            raise ValueError('Backup does not support Exact GPS patrols or format 8 packages. Restore coordinated application and database backups instead.')
    if 'const CS_PUBLIC_PATROL_FEATURE=1;' in source:
        return
    db = rd.ident(studio_db(meta))
    queries = [
        f"SELECT COUNT(*) FROM {db}.`placement_drafts` WHERE JSON_EXTRACT(payload,'$.movement') IS NOT NULL OR JSON_EXTRACT(payload,'$._pending_movement') IS NOT NULL",
        f"SELECT COUNT(*) FROM {db}.`world_bosses` WHERE JSON_EXTRACT(payload,'$.movement.pattern') IS NOT NULL",
        f"SELECT COUNT(*) FROM {db}.`audit` WHERE message LIKE 'CS PATROL package format 3 %'",
    ]
    if any(rd.sql(query) != '0' for query in queries):
        raise ValueError('Backup does not support public patrol ownership or patrol packages. Restore coordinated application and database backups instead.')

def verify_rollback_poi(meta, public):
    page = public / 'quest-poi.php'
    if page.is_file() and 'const CS_QUEST_POI_FEATURE=1;' in page.read_text():
        return
    db = rd.ident(studio_db(meta))
    queries = [
        f"SELECT COUNT(*) FROM {db}.`drafts` WHERE JSON_LENGTH(JSON_EXTRACT(payload,'$._poi'))>0 OR JSON_LENGTH(JSON_EXTRACT(payload,'$._pending_revision._poi'))>0",
        f"SELECT COUNT(*) FROM {db}.`audit` WHERE message LIKE 'CS POI package format 4 %'",
    ]
    if any(rd.sql(query) != '0' for query in queries):
        raise ValueError('Backup does not support quest map markers or marker packages; restore coordinated application and database backups instead.')

def verify_rollback_collection(meta, public):
    page = public / 'quest-collection.php'
    source = page.read_text() if page.is_file() else ''
    if 'const CS_COLLECTION_LOCK_FEATURE=1;' in source:
        return
    db = rd.ident(studio_db(meta))
    # A Test 3 rollback would create unusable lock-zero objects even for the
    # old recipe shape, and cannot verify the new ownership records/packages.
    queries = [
        f"SELECT COUNT(*) FROM {db}.`drafts` WHERE JSON_LENGTH(JSON_EXTRACT(payload,'$._collections'))>0 OR JSON_LENGTH(JSON_EXTRACT(payload,'$._pending_revision._collections'))>0",
        f"SELECT COUNT(*) FROM {db}.`audit` WHERE message LIKE 'CS COLLECTION package format 5 %' OR message LIKE 'CS COLLECTION package format 6 %'",
    ]
    if any(rd.sql(query) != '0' for query in queries):
        raise ValueError('Backup does not support the corrected collectible interaction profile or collection packages; restore coordinated application and database backups instead.')
