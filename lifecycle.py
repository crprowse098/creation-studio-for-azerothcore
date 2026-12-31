# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import publishing
import reset_recovery
from release import VERSION
"""Preview 2: journaled removal and restoration of registered local deployments."""
import os, json, socket, tempfile, shutil, hashlib, re, subprocess
from pathlib import Path
import detach as d
import installation_identity as i
import realm_discovery as rd
import maintenance as m
from adoption import atomic
ROOT=Path('/root/creationstudio-preview2')
PENDING=ROOT/'pending.json'
PATHS=(i.DEST,Path('/opt/creation-studio-viewer'),Path('/etc/apache2/conf-available/creationstudio.conf'),Path('/etc/systemd/system/creation-studio-monitor-sync.service'),Path('/etc/systemd/system/creation-studio-monitor-sync.timer'),Path('/etc/systemd/system/wotlk-viewer.service'),Path('/usr/local/sbin/creation-studio-monitor-sync'))
OPS=('REMOVE','PURGE','RESTORE','RECOVER','ARCHIVE_RECORD','ARCHIVE_BACKUP')
def init():
    ROOT.mkdir(mode=0o700,exist_ok=True)
    if ROOT.is_symlink() or ROOT.stat().st_uid or ROOT.stat().st_mode&0o077: raise ValueError('Unsafe lifecycle directory')
def read(p):
    if not p.exists(): return None
    if p.is_symlink() or p.stat().st_uid or p.stat().st_mode&0o077: raise ValueError('Unsafe journal')
    v=i.read_json(p)
    if not v: raise ValueError('Invalid journal')
    return v
def record(db):
    if not re.fullmatch(r'[A-Za-z0-9_]+',db): raise ValueError('Invalid database')
    return ROOT/(db+'.json')
def status():
    if not ROOT.exists(): return dict(pending=None,preserved=[],stale=[])
    init(); j=read(PENDING)
    if j: return dict(pending={'database':j['meta']['database'],'operation':j['operation']},preserved=[],stale=[])
    preserved=[]; stale=[]
    for p in ROOT.glob('*.json'):
        if p==PENDING: continue
        v=read(p)
        if v['operation']!='REMOVE': continue
        row={'database':v['meta']['database'],'uuid':v['meta']['installation_uuid']}
        try: verify_db(v); check_backup(v)
        except (ValueError,OSError,subprocess.SubprocessError) as exc: stale.append(dict(row,reason=str(exc)))
        else: preserved.append(row)
    return dict(pending={'database':j['meta']['database'],'operation':j['operation']} if j else None,preserved=preserved,stale=stale)

def verify_db(j,missing=False):
    meta=j['meta']; b=j['binding']; db=meta['database']; q=rd.ident(db)
    if meta['application_host']!=socket.gethostname() or meta['mysql_uuid']!=rd.sql('SELECT @@server_uuid'): raise ValueError('Host identity mismatch')
    realms=rd.discover(); matches=[r for r in realms if r['verified'] and all(r.get(k)==b.get(k)==meta.get(k) for k in i.KEYS) and all(r[k]==b[k] for k in ('port','worldconf'))]
    protected={r.get(k) for r in realms for k in ('auth','world','characters')}|{'mysql','sys','information_schema','performance_schema','acore_playerbots'}
    protected.update(r['world'].removesuffix('_world')+'_playerbots' for r in realms if r.get('world'))
    if len(matches)!=1 or db in protected or not db.endswith('_creationstudio'): raise ValueError('Unsafe realm mapping')
    if not matches[0]['existing_candidate']:
        if missing:return
        raise ValueError('Studio database missing')
    if json.loads(rd.sql(f'SELECT metadata FROM {q}.studio_installation_identity WHERE id=1'))!=meta: raise ValueError('Database identity mismatch')
def account(j):
    n=rd.sql("SELECT COUNT(*) FROM mysql.user WHERE user='creationstudio'")
    if n=='0': return False
    if n!='1': raise ValueError('Unexpected Studio accounts')
    meta=j['meta']; suffix=' TO `creationstudio`@`127.0.0.1`'
    publishing.verify(meta, rd.sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines())
    return True
def digest(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
def archive_path(j,p):return Path(j['backup'])/'files'/str(p).lstrip('/')
def check_backup(j):
    p=Path(j['backup'])/'studio.sql'
    if not p.is_file() or digest(p)!=j['sha256']:raise ValueError('Backup verification failed')
    if 'reset_backup' in j:
        name=j['reset_backup']
        if not re.fullmatch(r'studio-reset-[A-Za-z0-9_]+\.sql',name):raise ValueError('Invalid reset backup name')
        p=Path(j['backup'])/name
        if not p.is_file() or digest(p)!=j['reset_sha256']:raise ValueError('Reset backup verification failed')
def dump_studio(db,path):
    with path.open('xb') as f:
        os.fchmod(f.fileno(),0o600); m.s.run(['mysqldump','--protocol=SOCKET','-u','root','--single-transaction','--no-tablespaces','--databases',db],stdout=f); f.flush(); os.fsync(f.fileno())
    if not path.stat().st_size:raise ValueError('Empty backup')
    return digest(path)
def move(src,dst):
    if os.path.lexists(src) and os.path.lexists(dst):raise ValueError('Conflicting paths: '+str(src))
    if os.path.lexists(src):
        dst.parent.mkdir(parents=True,exist_ok=True); src.rename(dst)
    elif not os.path.lexists(dst):raise ValueError('Missing path: '+str(src))
PROTECTED_ASSETS=(Path('/opt/wotlk-assets'),Path('/opt/wotlk-client'),Path('/opt/wotlk-assets.mpq-checkpoint.json'),Path('/opt/wotlk-assets/.creationstudio-map-cache'))
def protected_snapshot():
    schemas=rd.sql('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA ORDER BY SCHEMA_NAME').splitlines()
    return {'schemas':[x for x in schemas if not x.endswith('_creationstudio')], 'assets':{str(p):[p.stat().st_dev,p.stat().st_ino] for p in PROTECTED_ASSETS if p.exists()}}
def execute(j):
    check_backup(j); op=j['operation']; meta=j['meta']; db=meta['database']; verify_db(j,missing=op=='PURGE' and j.get('drop_started',False))
    if op in ('REMOVE','PURGE'):
        if account(j):
            if j.get('phase')=='prepared': d.verify(meta,j['binding'])
        if j.get('phase')=='prepared':
            d.command('a2disconf','creationstudio'); d.command('apache2ctl','configtest'); d.command('systemctl','reload','apache2')
            for u in d.units(meta):d.command('systemctl','disable','--now',u)
            d.command('systemctl','stop','creation-studio-monitor-sync.service')
            j['phase']='stopped'; atomic(PENDING,j)
        if op=='PURGE' and j.get('world_reset'):
            exists=rd.sql("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='"+db+"'")
            if exists=='1':
                if rd.sql("SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE USER='creationstudio'")!='0':
                    raise ValueError('Studio connections remain active. Close Studio sessions and recover the pending uninstall; Studio data is still preserved.')
                reset_recovery.verify(meta)
                import secrets
                name='studio-reset-'+secrets.token_hex(8)+'.sql'
                checksum=dump_studio(db,Path(j['backup'])/name)
                j.update(reset_backup=name,reset_sha256=checksum)
                atomic(PENDING,j); check_backup(j)
            elif exists!='0' or not j.get('drop_started'):
                raise ValueError('Unexpected Studio database state; preserve the recovery journal.')
        for p in map(Path,j['paths']):move(p,archive_path(j,p))
        d.command('systemctl','daemon-reload')
        if account(j):rd.sql("DROP USER 'creationstudio'@'127.0.0.1'")
        if op=='PURGE':
            j['drop_started']=True; atomic(PENDING,j); rd.sql('DROP DATABASE IF EXISTS '+rd.ident(db))
        if 'protected' in j and protected_snapshot()!=j['protected']: raise ValueError('Protected resource inventory changed; inspect journal before recovery')
        atomic(record(db),j); PENDING.unlink()
        return {'message':'Uninstall complete; Studio database '+('deleted' if op=='PURGE' else 'preserved')+('. Confirmed clean-world reset recovery completed.' if j.get('world_reset') else '')+'. Protected resource inventory checked when recorded. Backup: '+j['backup']+('/'+j['reset_backup'] if j.get('reset_backup') else '')}
    if op=='RESTORE':
        if not j.get('account_ready'):
            secret=j['secret']
            n=rd.sql("SELECT COUNT(*) FROM mysql.user WHERE user='creationstudio'")
            if n not in ('0','1'):raise ValueError('Unexpected Studio accounts')
            if n=='1':
                suffix=' TO `creationstudio`@`127.0.0.1`'
                allowed=publishing.expected(meta)
                if not set(rd.sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines())<=allowed:raise ValueError('Unexpected partial grants')
            rd.sql("CREATE USER IF NOT EXISTS 'creationstudio'@'127.0.0.1' IDENTIFIED BY '"+secret+"'; GRANT SELECT ON "+rd.ident(meta['world'])+".* TO 'creationstudio'@'127.0.0.1'; GRANT SELECT, INSERT, UPDATE, DELETE ON "+rd.ident(db)+".* TO 'creationstudio'@'127.0.0.1'")
            publishing.apply(meta)
            account(j); j['account_ready']=True; atomic(PENDING,j)
        else:account(j)
        for p in map(Path,j['paths']):move(archive_path(j,p),p)
        d.command('systemctl','daemon-reload'); d.command('a2enconf','creationstudio'); d.command('apache2ctl','configtest'); d.command('systemctl','reload','apache2')
        for u in d.units(meta):d.command('systemctl','enable','--now',u)
        d.command('systemctl','start','creation-studio-monitor-sync.service'); m.health(meta['profile']); d.verify(meta,j['binding'])
        record(db).unlink(missing_ok=True); PENDING.unlink(); return {'message':'Original installation restored: '+meta['installation_uuid']}
    raise ValueError('Unknown operation')
def run(cfg):
    if os.geteuid()!=0:raise ValueError('Root required')
    init(); op=cfg.get('operation'); pending=read(PENDING)
    if pending:
        if op!='RECOVER' or cfg.get('confirmation')!='RECOVER '+pending['meta']['database']:raise ValueError('Recover pending operation first')
        return execute(pending)
    if op in ('ARCHIVE_RECORD','ARCHIVE_BACKUP'):
        if d.state() or (i.DEST/'maintenance-pending.json').exists() or (i.DEST/'adoption-pending.json').exists() or (i.DEST/'install-recovery.json').exists(): raise ValueError('Resolve pending maintenance first')
        name=cfg.get('backup_id','')
        if cfg.get('confirmation')!='ARCHIVE '+name: raise ValueError('Incorrect confirmation')
        if op=='ARCHIVE_RECORD':
            if name not in {r['database'] for r in status()['stale']}: raise ValueError('Only invalid restore records may be archived')
            src=record(name); target=ROOT/'archived-records'
        else:
            if not re.fullmatch(r'creationstudio-maintenance-[A-Za-z0-9_-]+',name): raise ValueError('Invalid backup identifier')
            src=m.BACKUP_ROOT/name; target=m.BACKUP_ROOT/'archived-studio-maintenance'
        if src.is_symlink() or not src.exists() or src.stat().st_uid or src.stat().st_mode&0o077: raise ValueError('Unsafe backup path')
        target.mkdir(mode=0o700,exist_ok=True)
        if target.is_symlink() or target.stat().st_uid or target.stat().st_mode&0o077: raise ValueError('Unsafe archive directory')
        if os.path.lexists(target/src.name): raise ValueError('Archive already exists')
        src.rename(target/src.name); return {'message':'Archived: '+str(target/src.name)}
    if d.state():raise ValueError('Reattach detached installation first')
    if op=='RESTORE':
        db=cfg.get('confirmation','').removeprefix('RESTORE '); j=read(record(db))
        if not j or j['operation']!='REMOVE' or cfg.get('confirmation')!='RESTORE '+db:raise ValueError('No preserved installation')
        if any(os.path.lexists(p) for p in PATHS) or rd.sql("SELECT COUNT(*) FROM mysql.user WHERE user='creationstudio'")!='0':raise ValueError('Uninstall active application first')
        verify_db(j); check_backup(j); j['operation']='RESTORE'; atomic(PENDING,j); return execute(j)
    if op not in ('REMOVE','PURGE'):raise ValueError('Unknown lifecycle operation')
    meta=i.read_json(i.DEST/'installation-identity.json'); binding=i.read_json(i.DEST/'realm-binding.json')
    if not meta or not binding:raise ValueError('Registered installation required')
    db=meta['database']; j=dict(meta=meta,binding=binding,operation=op,phase='prepared')
    if cfg.get('confirmation')!=op+' '+db or (op=='PURGE' and cfg.get('delete_confirmation')!='DELETE DATABASE '+db):raise ValueError('Incorrect confirmation')
    if any(os.path.lexists(i.DEST/n) for n in ('maintenance-pending.json','adoption-pending.json','install-recovery.json','public.previous-r8','public.stage-r8')):raise ValueError('Pending maintenance')
    verify_db(j); d.verify(meta,binding); account(j); m.health(meta['profile'])
    reset_confirmation=cfg.get('reset_confirmation')
    if reset_confirmation is not None:
        if op!='PURGE' or meta['version'] not in ('3.6.0','3.6.1','3.7.0',VERSION) or reset_confirmation!='WORLD RESET '+meta['world']:
            raise ValueError('Incorrect world reset confirmation or unsupported version')
        reset_recovery.verify(meta)
        j['world_reset']=True
    else:
        if op=='PURGE' and meta['version'] in publishing.NPC_SERVICE_VERSIONS:
            world=rd.ident(meta['world']); studio=rd.ident(db)
            for table,col in (('npc_vendor','entry'),('creature_default_trainer','CreatureId'),('creature_template','entry')):
                extra=" AND (s.npcflag & 135312)<>0" if table=='creature_template' else ""
                query=f"SELECT COUNT(*) FROM {world}.{rd.ident(table)} s WHERE EXISTS (SELECT 1 FROM {studio}.audit a WHERE a.message LIKE CONCAT('Created custom creature ',s.{rd.ident(col)},' from appearance %')){extra}"
                if rd.sql(query)!='0': raise ValueError('Remove published NPC services before purging Studio, or use verified clean-world reset recovery. Preserve ownership records.')
        if op=='PURGE' and meta['version'] in publishing.POI_VERSIONS:
            if rd.sql("SELECT COUNT(*) FROM "+rd.ident(db)+".drafts WHERE status='published' AND JSON_LENGTH(JSON_EXTRACT(payload,'$._collections'))>0")!='0': raise ValueError('Remove published collection fields through Quest Studio before purging; preserve their ownership records. If you already recreated the entire world database, cancel and use Delete Studio database after world reset.')
            world=rd.ident(meta['world']); studio=rd.ident(db)
            for table in publishing.POI_TABLES:
                query=f"SELECT COUNT(*) FROM {world}.{rd.ident(table)} p JOIN {studio}.drafts d ON p.QuestID=d.id WHERE JSON_LENGTH(JSON_EXTRACT(d.payload,'$._poi'))>0"
                if rd.sql(query)!='0': raise ValueError('Remove published quest map markers or restore the clean world backup before purging. Preserve ownership records.')
        if op=='PURGE' and meta['version'] in publishing.OBJECT_VERSIONS:
            world=rd.ident(meta['world']); studio=rd.ident(db)
            for table,col in (('gameobject_template','entry'),('gameobject','id'),('page_text','ID'),('gameobject_loot_template','Entry')):
                query=f"SELECT COUNT(*) FROM {world}.{rd.ident(table)} g WHERE g.{rd.ident(col)} BETWEEN 900000 AND 999999 AND EXISTS (SELECT 1 FROM {studio}.audit a WHERE a.message LIKE CONCAT('GO STUDIO ',g.{rd.ident(col)},' %'))"
                if rd.sql(query)!='0': raise ValueError('Published Game Object Studio content remains; preserve its ownership records or restore the clean world backup before purging.')
        if op=='PURGE' and meta['version'] in publishing.NPC_SERVICE_VERSIONS:
            world=rd.ident(meta['world']); studio=rd.ident(db)
            for table, col, where in (('smart_scripts','entryorguid','g.source_type=1'),('conditions','SourceEntry','g.SourceTypeOrReferenceId=22 AND g.SourceId=1')):
                query=f"SELECT COUNT(*) FROM {world}.{rd.ident(table)} g WHERE {where} AND EXISTS (SELECT 1 FROM {studio}.audit a WHERE a.message LIKE CONCAT('GO STUDIO ',g.{rd.ident(col)},' %'))"
                if rd.sql(query)!='0': raise ValueError('Published Portal Studio scripts or access conditions remain. Remove portals before purging Studio.')
            # Reserved walk-through entries belong to the portal, not Creature Studio.
            for table,col,where in (
                ('creature_template','entry','1=1'),('creature','id','1=1'),
                ('creature_template_model','CreatureID','1=1'),('creature_template_addon','entry','1=1'),
                ('creature_loot_template','Entry','1=1'),('creature_text','CreatureID','1=1'),
                ('npc_vendor','entry','1=1'),('creature_default_trainer','CreatureId','1=1'),
                ('creature_queststarter','id','1=1'),('creature_questender','id','1=1'),
                ('smart_scripts','entryorguid','g.source_type=0'),
                ('conditions','SourceEntry','((g.SourceTypeOrReferenceId=22 AND g.SourceId=0) OR (g.SourceTypeOrReferenceId=30 AND g.SourceGroup=0))')):
                query=f"SELECT COUNT(*) FROM {world}.{rd.ident(table)} g WHERE {where} AND g.{rd.ident(col)} {reset_recovery.TRIGGER_RANGE}"
                if rd.sql(query)!='0': raise ValueError('Published or ambiguous walk-through portal trigger rows remain. Remove portals before purging Studio.')
            _, _, trigger_guids=reset_recovery.audit_references(studio,rd.sql)
            for table,col,where,ids in (
                ('creature_addon','guid','1=1',trigger_guids),
                ('game_event_creature','guid','1=1',trigger_guids),
                ('creature_multispawn','spawnId','1=1',trigger_guids),
                ('smart_scripts','entryorguid','g.source_type=0',{-n for n in trigger_guids}),
                ('conditions','SourceEntry','g.SourceTypeOrReferenceId=22 AND g.SourceId=0',{-n for n in trigger_guids})):
                ordered=sorted(ids)
                for offset in range(0,len(ordered),500):
                    values=",".join(map(str,ordered[offset:offset+500]))
                    query=f"SELECT COUNT(*) FROM {world}.{rd.ident(table)} g WHERE {where} AND g.{rd.ident(col)} IN ({values})"
                    if rd.sql(query)!='0': raise ValueError('Portal trigger GUID associations remain. Preserve ownership records before purging.')

        if op=='PURGE' and meta['version'] in publishing.AI_VERSIONS and rd.sql("SELECT COUNT(*) FROM "+rd.ident(db)+".world_bosses WHERE guid IS NOT NULL AND guid<>0 AND JSON_LENGTH(JSON_EXTRACT(payload,'$.abilities'))>0")!='0': raise ValueError('Remove published boss abilities before purging Studio; preserve their ownership records. After a complete world reset, use the separate reset recovery option.')
        if op=='PURGE' and meta.get('ai_revision')==2:
            for table, col, where in (('smart_scripts','entryorguid','s.source_type=0 AND '),('creature_text','CreatureID','')):
                query=f"SELECT COUNT(*) FROM {rd.ident(meta['world'])}.{rd.ident(table)} s WHERE {where} s.{rd.ident(col)} BETWEEN 900000 AND 999999 AND EXISTS (SELECT 1 FROM {rd.ident(db)}.audit a WHERE a.message LIKE CONCAT('Created custom creature ',s.{rd.ident(col)},' from appearance %'))"
                if rd.sql(query)!='0': raise ValueError('Published Studio creature scripts or dialogue remain (combat abilities or conversation scenes). Keep the Studio database to preserve their ownership records; purge only after their managed world rows are safely removed.')
        if op=='PURGE':
            world=rd.ident(meta['world']); studio=rd.ident(db)
            # A public patrol is owned per GUID, not per creature template.
            query=f"SELECT COUNT(*) FROM {studio}.placement_drafts p JOIN {world}.creature c ON c.guid=p.guid AND c.Comment=CONCAT('Content Studio placement ',p.id) WHERE JSON_EXTRACT(p.payload,'$.movement') IS NOT NULL AND c.MovementType<>0"
            if rd.sql(query)!='0': raise ValueError('Remove published public patrols or restore the clean world backup before purging. Keep the Studio database to preserve movement ownership.')
            query=f"SELECT COUNT(*) FROM {studio}.world_bosses b JOIN {world}.creature c ON c.guid=b.guid AND c.Comment=CONCAT('World Boss Manager ',b.id) WHERE JSON_EXTRACT(b.payload,'$.movement.pattern') IS NOT NULL AND c.MovementType<>0"
            if rd.sql(query)!='0': raise ValueError('Remove published boss patrols or restore the clean world backup before purging.')
        # Do not lose ownership metadata while live custom loot remains.
        if op=='PURGE' and meta.get('loot_revision')==1:
            world=rd.ident(meta['world']); studio=rd.ident(db)
            query=f"SELECT COUNT(*) FROM {world}.creature_loot_template l JOIN {world}.creature_template c ON c.lootid=l.Entry WHERE c.entry BETWEEN 900000 AND 999999 AND (EXISTS (SELECT 1 FROM {studio}.audit a WHERE a.message LIKE CONCAT('Created custom creature ',c.entry,' from appearance %')) OR EXISTS (SELECT 1 FROM {studio}.world_bosses b WHERE b.id=c.entry AND b.guid IS NOT NULL AND b.guid<>0))"
            if rd.sql(query)!='0': raise ValueError('Remove published custom loot before purging Studio; preserve its ownership records.')
    paths=[p for p in PATHS if os.path.lexists(p)]
    for p in paths:
        if p.is_symlink() or p.stat().st_uid or p.stat().st_mode&0o022:raise ValueError('Unsafe owned path: '+str(p))
    secret=re.search(r"'password'=>'([0-9a-f]{64})'",(i.DEST/'config.php').read_text())
    if not secret:raise ValueError('Unsupported account configuration')
    backup=Path(tempfile.mkdtemp(prefix='backup-',dir=ROOT)); j.update(backup=str(backup),paths=list(map(str,paths)),secret=secret.group(1))
    # Rename only on the same filesystem; fail before changing services otherwise.
    if any(p.stat().st_dev!=backup.stat().st_dev for p in paths):raise ValueError('Backup and application paths must share filesystem')
    j['sha256']=dump_studio(db,backup/'studio.sql'); j['protected']=protected_snapshot(); atomic(PENDING,j); return execute(j)

def fresh_allowed(inv):
    if inv['local_application'] or inv['leftovers'] or inv['studio_account'] or status()['pending'] or d.state():return False
    for r in inv['realms']:
        if r['existing_candidate']:
            j=read(record(r['database'])) if ROOT.exists() and r.get('database') else None
            if not j or j['operation']!='REMOVE':return False
            verify_db(j); check_backup(j)
    return True
