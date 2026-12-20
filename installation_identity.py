# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Read-only inventory of local deployments; no legacy adoption or repair."""
import json, uuid, socket, datetime, os
from pathlib import Path
import realm_discovery as rd
DEST=Path('/opt/creationstudio')
from release import VERSION, SUPPORTED_VERSIONS
KEYS=('auth','realm_id','world','characters','database')
TABLES={'audit','drafts','placement_drafts','world_bosses'}

def make(realm,profile,sql):
    return dict({k:realm[k] for k in KEYS}, installation_uuid=str(uuid.uuid4()), version=VERSION, ai_revision=2, loot_revision=1, profile=profile, application_host=socket.gethostname(), mysql_uuid=sql('SELECT @@server_uuid'), installed_at=datetime.datetime.now(datetime.timezone.utc).isoformat())

def persist(meta,sql,dest):
    db=rd.ident(meta['database']); payload=json.dumps(meta,sort_keys=True).encode().hex()
    sql(f'CREATE TABLE {db}.studio_installation_identity (id TINYINT PRIMARY KEY, metadata JSON NOT NULL) ENGINE=InnoDB; INSERT INTO {db}.studio_installation_identity VALUES (1, CONVERT(0x{payload} USING utf8mb4));')
    p=dest/'installation-identity.json'; p.write_text(json.dumps(meta,indent=2)+'\n'); p.chmod(0o600)

def read_json(p):
    try:
        d=json.loads(p.read_text()); return d if isinstance(d,dict) else None
    except (OSError,ValueError): return None

def classify(realm,tables,meta,binding,local,app,server):
    match=lambda d: isinstance(d,dict) and all(d.get(k)==realm.get(k) for k in KEYS)
    if not realm['verified']: return 'unverified'
    if not realm['existing_candidate']:
        return 'missing_database' if match(binding) else 'realm_conflict' if app else 'available'
    if not TABLES.issubset(tables): return 'unrecognized_database'
    if 'studio_installation_identity' not in tables:
        return 'legacy_local' if match(binding) else 'legacy_database_only'
    try:
        if not match(meta) or meta['mysql_uuid']!=server or str(uuid.UUID(meta['installation_uuid']))!=meta['installation_uuid'] or meta['version'] not in SUPPORTED_VERSIONS or meta['profile'] not in ('standard','maps','complete'): return 'identity_conflict'
    except (KeyError,ValueError,TypeError,AttributeError): return 'identity_conflict'
    if not app: return 'registered_database_only'
    if not match(binding) or local!=meta: return 'identity_conflict'
    return 'registered_local'

def inventory():
    realms=rd.discover(); app=os.path.lexists(DEST); binding=read_json(DEST/'realm-binding.json'); local=read_json(DEST/'installation-identity.json'); server=rd.sql('SELECT @@server_uuid')
    for r in realms:
        tables=set(); meta=None
        if r['existing_candidate']:
            db=rd.ident(r['database']); tables=set(rd.sql('SHOW TABLES FROM '+db).splitlines())
            if 'studio_installation_identity' in tables:
                try: meta=json.loads(rd.sql('SELECT metadata FROM '+db+'.studio_installation_identity WHERE id=1'))
                except (ValueError,rd.subprocess.SubprocessError): pass
        r['installation_status']=classify(r,tables,meta,binding,local,app,server)
        if r['installation_status'] in ('registered_local','registered_database_only'):
            r['identity']={k:meta.get(k) for k in ('installation_uuid','version','profile','application_host','installed_at')}
    leftovers=[str(p) for p in (Path('/opt/questcreator'),Path('/opt/creation-studio-viewer'),Path('/etc/apache2/conf-available/creationstudio.conf'),Path('/etc/systemd/system/creation-studio-monitor-sync.service'),Path('/etc/systemd/system/creation-studio-monitor-sync.timer'),Path('/etc/systemd/system/wotlk-viewer.service'),Path('/usr/local/sbin/creation-studio-monitor-sync')) if os.path.lexists(p)]
    account=rd.sql("SELECT COUNT(*) FROM mysql.user WHERE user='creationstudio'")!='0'
    journal=read_json(DEST/'adoption-pending.json') or {}
    return dict(adoption_pending=(DEST/'adoption-pending.json').exists(),adoption_database=(journal.get('identity') or {}).get('database'),maintenance_pending=(DEST/'maintenance-pending.json').exists(),realms=realms,blocked=app or bool(leftovers) or account or any(r['existing_candidate'] for r in realms),local_application=app,leftovers=leftovers,studio_account=account)
