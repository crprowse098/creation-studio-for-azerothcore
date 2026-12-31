# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import publishing
from release import LOCAL_SCENE_MAP_VERSIONS, MOUNTED_SCENE_VERSIONS, DISCOVERY_VERSIONS, SCENE_VERSIONS, OBJECT_VERSIONS
import creature_ability_index
import viewer_refresh
import studio_schema
"""Local public application refresh; journaled rollback and additive Studio audit capacity migration. No game-schema writes."""
import os, json, shutil, tempfile, datetime, socket, grp, subprocess
from pathlib import Path
import installation_identity as i
import realm_discovery as rd
import standalone as s
from adoption import atomic

JOURNAL=i.DEST/'maintenance-pending.json'

def render_public(stage, realm, profile):
    for p in (s.BASE/'public').iterdir():
        if not p.is_file(): raise ValueError('Unexpected bundled public path')
        target=stage/p.name
        if p.suffix=='.php':
            text=p.read_text().replace('acore_world',realm['world']).replace('mysql:host=localhost;dbname=acore_questcreator;',f"mysql:host=127.0.0.1;port=3306;dbname={realm['database']};").replace("'secure'=>true","'secure'=>false").replace("'secure' => true","'secure' => false")
            if p.name=='index.php':
                marker="csrf();$a=$_POST['action']??'';"
                if text.count(marker)!=1: raise ValueError('Publishing guard insertion failed')
                if profile=='standard': text=text.replace("if(isset($_GET['placement_api']))psApi();","if(isset($_GET['placement_api'])){http_response_code(503);exit('Map tools not installed');}").replace('wbView();',"echo '<p>Map tools not installed.</p>';").replace("if(isset($_GET['spawn_explorer_api']))sxApi();","if(isset($_GET['spawn_explorer_api'])){http_response_code(503);exit('Map tools not installed');}").replace('sxView($sxEmbedded);',"echo '<h1>Creature Spawn Explorer</h1><p>Map tools not installed. Use Maps or Complete profile.</p>';")
            if profile!='complete' and p.name in ('creature-preview.php','item-preview.php','viewer-data.php'): text="<?php http_response_code(503); exit('Viewer not installed');"
            target.write_text(text)
        else: shutil.copyfile(p,target)
        os.chown(target,0,grp.getgrnam('www-data').gr_gid); target.chmod(0o640)
        if p.suffix=='.php': s.run(['php','-l',str(target)],stdout=subprocess.DEVNULL)

    creature_ability_index.write_index(realm.get('core',''),stage)

def prepare_stage(stage):
    gid=grp.getgrnam('www-data').gr_gid
    for p in (stage,*stage.rglob('*')):
        if p.is_symlink() or not (p.is_dir() or p.is_file()):
            raise ValueError('Unsupported staged path: '+str(p))
        os.chown(p,0,gid)
        p.chmod(0o750 if p.is_dir() else 0o640)
    # Check traversal and readability using the actual Apache account.
    s.run(['runuser','-u','www-data','--','python3','-c',
           'import os,sys; from pathlib import Path; p=Path(sys.argv[1]); assert os.access(p,os.R_OK|os.X_OK); assert os.access(p/"index.php",os.R_OK); assert all(os.access(x,os.R_OK| (os.X_OK if x.is_dir() else 0)) for x in p.rglob("*"))',str(stage)])

def update_identity(meta):
    q=rd.ident(meta['database']); payload=json.dumps(meta,sort_keys=True).encode().hex()
    rd.sql(f'UPDATE {q}.studio_installation_identity SET metadata=CONVERT(0x{payload} USING utf8mb4) WHERE id=1')
    atomic(i.DEST/'installation-identity.json',meta)
    if json.loads(rd.sql(f'SELECT metadata FROM {q}.studio_installation_identity WHERE id=1'))!=meta: raise ValueError('Identity verification failed')

def health(profile):
    for service in ['apache2','creation-studio-monitor-sync.timer']+(['wotlk-viewer.service'] if profile=='complete' else []): s.run(['systemctl','is-active','--quiet',service])
    s.wait_http(lambda x:None)

def rollback(j):
    dest=i.DEST; backup=Path(j['backup']); old=dest/'public.previous-r8'; public=dest/'public'; stage=dest/'public.stage-r8'
    if old.exists():
        if public.exists():
            if stage.exists(): raise ValueError('Ambiguous rollback paths; manual recovery required')
            public.rename(stage)
        old.rename(public)
    if not public.is_dir(): raise ValueError('Previous public directory missing; manual recovery required')
    publishing.apply(j['old'])
    update_identity(j['old'])
    s.run(["systemctl","reload","apache2"])
    health(j['old']['profile'])
    if stage.exists(): shutil.rmtree(stage)
    JOURNAL.unlink()
    return {'message':'Previous application restored. Any completed audit column expansion is retained. Backup: '+str(backup)}

# Legacy backups have no signed manifest. Restrict rollback to the known
# schema-preserving RC11 lineage and compare all bundled application files.
BACKUP_ROOT=Path('/root')
ROLLBACK_VERSIONS={*publishing.WRITE_VERSIONS,'3.0.0-rc11-r9-preview4','3.0.0-rc11-r9-preview3','3.0.0-rc11-r9-preview3.1','3.0.0-rc11-r9-preview2','3.0.0-rc11-r9','3.0.0-rc11-r5','3.0.0-rc11-r8','3.0.0-rc11-r8.1','3.0.0-rc11-r8.2',i.VERSION}

LEGAL_PUBLIC_FILES=frozenset(('about.html','LICENSE.txt','NOTICE.txt','THIRD-PARTY-NOTICES.txt'))

DISCOVERY_PUBLIC_FILES=frozenset(('creature-discovery.php','creature-discovery.css'))
OBJECT_PUBLIC_FILES=frozenset(('gameobject-studio.php','gameobject-studio.js','quest-planner.php','quest-planner.js','quest-planner.css','chain-designer.js'))
SCENE_PUBLIC_FILES=frozenset(('quest-scene.php','quest-scene.css','quest-scene.js'))
ACTOR_LAYOUT_PUBLIC_FILES=frozenset(('actor-placement.php','actor-placement.js','actor-placement.css'))
LOCAL_SCENE_MAP_PUBLIC_FILES=frozenset(('scene-local-map.js',))

def backup_public_sources(public, version=None):
    # A complete pre-attribution backup had none of these static documents.
    # Keep old rollback points valid without weakening executable-file checks.
    # A partially missing new legal set is still reported as incomplete.
    index=public/'index.php'
    legacy=index.is_file() and 'href="about.html"' not in index.read_text() and not any((public/n).exists() for n in LEGAL_PUBLIC_FILES)
    # Feature-dependent files may be absent from a genuinely older snapshot.
    # Never skip a missing dependency declared by the backed-up application.
    feature_files={
        'portal-studio.php':('index.php',),
        'gameobject-studio.css':('gameobject-studio.php',),
        'portal-studio.js':('index.php','portal-studio.php'),
        'portal-studio.css':('portal-studio.php',),
        'spawn-precision.php':('placement.php','worldboss-movement.php'),
        'spawn-recovery.php':('placement.php',),
        'npc-services.css':('npc-services.php',),
        'item-tooltip.php':('index.php',),
        'item-tooltip.js':('index.php',),
        'item-tooltip.css':('index.php',),
        'gps-patrol.js':('worldboss-movement.php',),
        'fantasy-theme.css':('index.php',),
        'fantasy-art.webp':('fantasy-theme.css',),
        'fantasy-scenes.webp':('fantasy-theme.css',),
        'form-support.php':('index.php',),
        'form-support.js':('index.php',),
        'form-support.css':('index.php',),
        'field-help.js':('index.php',),
        'login-theme.css':('index.php',),
        'world-collections.php':('index.php',),
        'world-collections.js':('index.php',),
        'world-collections.css':('index.php',),
        'login-landscape.webp':('login-theme.css',),
        'login-divider.webp':('index.php',),
    }
    for p in (s.BASE/'public').iterdir():
        if p.name in feature_files and not (public/p.name).exists():
            markers=[public/name for name in feature_files[p.name]]
            # For old releases, the entire feature may not exist yet. A
            # missing index/module that is required elsewhere is still
            # reported by the ordinary completeness checks below.
            if index.is_file() and not any(marker.is_file() and p.name in marker.read_text() for marker in markers):
                continue
        # Test 1 and older backups did not contain the new map editor stylesheet.
        if version in ROLLBACK_VERSIONS and p.name in ('quest-collection.php','quest-collection.js','quest-collection.css') and not (public/p.name).exists():
            marker=public/'index.php'
            if marker.is_file() and "quest-collection.php" not in marker.read_text():
                continue
        if version in ROLLBACK_VERSIONS and p.name=='quest-poi.css' and not (public/p.name).exists():
            poi=public/'quest-poi.php'
            if not poi.is_file() or 'quest-poi.css' not in poi.read_text():
                continue
        if p.name in ('zone-selector.php','zone-selector.js','gps-placement.js') and not (public/p.name).exists() and index.is_file() and 'zone-selector.js' not in index.read_text():
            continue
        if version in ROLLBACK_VERSIONS and version not in publishing.NPC_SERVICE_VERSIONS and p.name in ('npc-services.php','npc-services.js'):
            continue
        if version in ROLLBACK_VERSIONS and version not in publishing.POI_VERSIONS and p.name in ('quest-poi.php','quest-poi.js'):
            continue
        if version in ROLLBACK_VERSIONS and version not in ('3.5.0','3.6.0','3.6.1','3.7.0',i.VERSION) and p.name=='quest-packages.php':
            continue
        if version in ROLLBACK_VERSIONS and version not in ('3.4.0','3.5.0','3.6.0','3.6.1','3.7.0',i.VERSION) and p.name in ACTOR_LAYOUT_PUBLIC_FILES:
            continue
        if version in ROLLBACK_VERSIONS and version not in LOCAL_SCENE_MAP_VERSIONS and p.name in LOCAL_SCENE_MAP_PUBLIC_FILES:
            continue
        if version in ROLLBACK_VERSIONS and version not in OBJECT_VERSIONS and p.name in OBJECT_PUBLIC_FILES:
            continue
        if version in ROLLBACK_VERSIONS and version not in SCENE_VERSIONS and p.name in SCENE_PUBLIC_FILES:
            continue
        if version in ROLLBACK_VERSIONS and version not in DISCOVERY_VERSIONS and p.name in DISCOVERY_PUBLIC_FILES:
            continue
        if p.name in ('spell-preview.js','spell-preview.css') and not (public/p.name).exists() and index.is_file() and 'spell-preview.js' not in index.read_text():
            continue
        candidate=public/p.name
        yield p.name, p if legacy and p.name in LEGAL_PUBLIC_FILES else candidate

def verify_object_builder_rollback(installed, backup):
    # Capability marker, not the authoring flag: the final release preserves
    # standalone object data and therefore needs the same rollback restriction.
    def supports(p):
        return p.is_file() and any(f'const CS_OBJECT_BUILDER={flag};' in p.read_text() for flag in (0,1))
    if supports(installed) and not supports(backup):
        raise ValueError('Older application cannot manage standalone object drafts or ownership. Restore coordinated application and database backups.')

def verify_portal_arrival_rollback(installed_portal, backup_portal):
    if installed_portal.is_file() and 'CS_PORTAL_FORMAT_ARRIVALS' in installed_portal.read_text() and (not backup_portal.is_file() or 'CS_PORTAL_FORMAT_ARRIVALS' not in backup_portal.read_text()):
        raise ValueError('Older portal previews cannot manage custom arrival locations. Restore coordinated application and database backups.')
    if installed_portal.is_file() and 'CS_PORTAL_FORMAT_DISABLED' in installed_portal.read_text() and (not backup_portal.is_file() or 'CS_PORTAL_FORMAT_DISABLED' not in backup_portal.read_text()):
        raise ValueError('Older portal previews cannot manage portal drafts and disabled states. Restore coordinated application and database backups.')
    if installed_portal.is_file() and 'CS_PORTAL_FORMAT_WALK' in installed_portal.read_text() and (not backup_portal.is_file() or 'CS_PORTAL_FORMAT_WALK' not in backup_portal.read_text()):
        raise ValueError('Older portal previews cannot manage walk-through trigger ownership. Restore coordinated application and database backups.')
    if installed_portal.is_file() and 'CS_PORTAL_LANDING_AUTO' in installed_portal.read_text() and (not backup_portal.is_file() or 'CS_PORTAL_LANDING_AUTO' not in backup_portal.read_text()):
        raise ValueError('Older portal previews cannot manage compact landing clearance. Restore coordinated application and database backups.')

def validate_backup(path, meta, binding):
    if path.parent!=BACKUP_ROOT or not path.name.startswith('creationstudio-maintenance-'):
        raise ValueError('Invalid backup identifier')
    for p in (path,*path.rglob('*')):
        if p.is_symlink() or p.stat().st_uid!=0 or p.stat().st_mode & 0o022 or not (p.is_file() or p.is_dir()):
            raise ValueError('Unsafe backup path: '+p.name)
    if not path.is_dir() or path.stat().st_mode & 0o077: raise ValueError('Backup directory not private')
    old=i.read_json(path/'installation-identity.json')
    keys=(*i.KEYS,'installation_uuid','mysql_uuid','application_host','profile')
    if not old or any(old.get(k)!=meta.get(k) for k in keys): raise ValueError('Backup identity mismatch')
    if old.get('version') not in ROLLBACK_VERSIONS or meta.get('version') not in ROLLBACK_VERSIONS: raise ValueError('Unsupported rollback version')
    if meta.get('version') in publishing.NPC_SERVICE_VERSIONS and old.get('version') not in publishing.NPC_SERVICE_VERSIONS:
        raise ValueError('Older versions cannot safely manage NPC service ownership; use coordinated pre-upgrade application and database backups.')
    if meta.get('version') in MOUNTED_SCENE_VERSIONS and old.get('version') not in MOUNTED_SCENE_VERSIONS:
        raise ValueError('Older application cannot safely manage mounted scene scripts and turn-in roles; restore coordinated pre-upgrade application and database backups.')
    if meta.get('version') in OBJECT_VERSIONS and old.get('version') not in OBJECT_VERSIONS:
        raise ValueError('Older application cannot safely manage Scene Director actions or Game Object Studio; restore matching application and database backups.')
    if meta.get('version')=='3.3.0-preview3' and old.get('version') in ('3.3.0-preview2','3.3.0-preview1'):
        raise ValueError('Older previews cannot safely manage full published quest revisions; restore coordinated pre-upgrade snapshots instead.')
    if meta.get('version')=='3.3.0-preview2' and old.get('version')=='3.3.0-preview1':
        raise ValueError('Preview 1 cannot safely manage scene revisions or separate completion radii; restore coordinated pre-upgrade snapshots instead.')
    if meta.get('version') in SCENE_VERSIONS and old.get('version') not in SCENE_VERSIONS:
        raise ValueError('Older application cannot safely manage scene drafts or published scene scripts; restore coordinated pre-upgrade snapshots if downgrade is needed.')
    if meta.get('loot_revision')==1 and old.get('loot_revision')!=1: raise ValueError('Older application cannot manage quest-required or creature loot; use coordinated snapshot restore.')
    if meta.get('ai_revision')==2 and old.get('ai_revision')!=2: raise ValueError('Older application cannot manage expanded combat AI; downgrade requires manual migration.')
    if meta['version'] in publishing.AI_VERSIONS and old['version'] not in publishing.AI_VERSIONS: raise ValueError('Older application cannot manage SmartAI bosses; downgrade requires manual migration.')
    if i.read_json(path/'realm-binding.json')!=binding: raise ValueError('Backup realm binding mismatch')
    if not (path/'studio.sql').is_file() or not (path/'studio.sql').stat().st_size: raise ValueError('Missing SQL backup')
    public=path/'public'
    installed=i.DEST/'public/index.php'
    if installed.is_file() and (public/'index.php').is_file() and 'portal-studio.php' in installed.read_text() and 'portal-studio.php' not in (public/'index.php').read_text():
        raise ValueError('Older previews cannot manage portal ownership. Restore coordinated application and database backups.')
    verify_portal_arrival_rollback(i.DEST/'public/portal-studio.php',public/'portal-studio.php')
    verify_object_builder_rollback(i.DEST/'public/gameobject-studio.php',public/'gameobject-studio.php')
    missing=[name for name,p in backup_public_sources(public,old['version']) if not p.is_file()]
    if meta['profile']=='complete': missing += [n+'/index.html' for n in ('viewer','item-viewer') if not (public/n/'index.html').is_file()]
    if missing: raise ValueError('Missing files: '+', '.join(missing))
    text=(public/'index.php').read_text()
    if 'dbname='+meta['database']+';' not in text or (old['version'] not in publishing.WRITE_VERSIONS and 'Publishing disabled in this installation candidate.' not in text): raise ValueError('Backup database or publishing guard mismatch')
    return old

def backup_inventory():
    meta=i.read_json(i.DEST/'installation-identity.json'); binding=i.read_json(i.DEST/'realm-binding.json')
    if not meta or not binding: return []
    rows=[]
    for p in sorted(BACKUP_ROOT.glob('creationstudio-maintenance-*'),key=lambda p:p.name):
        row={'id':p.name,'version':'unknown','eligible':False,'reason':'','date':datetime.datetime.fromtimestamp(p.lstat().st_mtime,datetime.timezone.utc).isoformat()}
        try:
            if not p.is_symlink() and p.is_dir():
                saved=i.read_json(p/'installation-identity.json'); row['version']=saved.get('version','unknown') if saved else 'unknown'
            old=validate_backup(p,meta,binding); row.update(version=old['version'],eligible=True,reason='Legacy backup; schema and PHP checks required at activation')
        except (ValueError,OSError) as exc: row['reason']=str(exc)
        rows.append(row)
    return rows

def schema_signature(dump):
    # Compare mysqldump CREATE TABLE definitions, ignoring changing counters.
    import re
    text=dump.read_text(errors='strict')
    tables=re.findall(r'^CREATE TABLE `([^`]+)` \(\n(.*?)^\) (.*?);$',text,re.M|re.S)
    if not tables: raise ValueError('Cannot establish backup schema compatibility')
    return {name:(body,re.sub(r' AUTO_INCREMENT=\d+','',opts)) for name,body,opts in tables}

def verify_application_paths(dest):
    for p in (dest,dest/'public',dest/'config.php',dest/'realm-binding.json',dest/'installation-identity.json',*(dest/'public').rglob('*')):
        if p.is_symlink() or p.stat().st_uid!=0 or p.stat().st_mode & 0o022: raise ValueError('Unsafe application path: '+str(p))

def maintain(cfg):
    if os.geteuid()!=0: raise ValueError('Root required')
    dest=i.DEST; op=cfg.get('operation'); binding=i.read_json(dest/'realm-binding.json')
    if not binding or op not in ('UPGRADE','REPAIR','ROLLBACK'): raise ValueError('Invalid maintenance request')
    db=binding['database']; q=rd.ident(db)
    if cfg.get('confirmation')!=op+' '+db: raise ValueError('Confirmation must be '+op+' '+db)
    if JOURNAL.exists():
        if op!='ROLLBACK': raise ValueError('Interrupted maintenance: use ROLLBACK first')
        j=i.read_json(JOURNAL)
        if not j or any(j['old'].get(k)!=binding.get(k) for k in i.KEYS) or j['old']['mysql_uuid']!=rd.sql('SELECT @@server_uuid'): raise ValueError('Recovery identity mismatch')
        return rollback(j)
    if op=='ROLLBACK' and not cfg.get('backup_id'): raise ValueError('Select a rollback backup')
    inv=i.inventory(); candidates=[r for r in inv['realms'] if r['installation_status']=='registered_local' and all(binding.get(k)==r[k] for k in i.KEYS) and binding.get('port')==r['port'] and binding.get('worldconf')==r['worldconf']]
    if len(candidates)!=1: raise ValueError('Registered realm not verified')
    r=candidates[0]; meta=i.read_json(dest/'installation-identity.json'); profile=meta['profile']
    if meta['application_host']!=socket.gethostname(): raise ValueError('Application host mismatch')
    if op=='REPAIR' and meta['version']!=i.VERSION: raise ValueError('Upgrade to the current release before same-version repair')
    if op=='UPGRADE' and meta['version']==i.VERSION: raise ValueError('Already on this release; use repair')
    for name in ('install-recovery.json','adoption-pending.json','public.previous-r8','public.stage-r8'):
        if os.path.lexists(dest/name): raise ValueError('Pending state: '+name)
    verify_application_paths(dest)
    suffix=' TO `creationstudio`@`127.0.0.1`'; grants=set(rd.sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines())
    publishing.verify(meta, grants)
    if profile=='complete' and not all((dest/'public'/n/'index.html').is_file() for n in ('viewer','item-viewer')): raise ValueError('Viewer repair not supported in R8')
    if op in ('UPGRADE','REPAIR'):
        s.run(['php',str(s.BASE.parent/'tests/fixtures/mounted_scene_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/timeline_48.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/scene_deletion_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/scene_actor_addition_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/quest_packages_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/quest_poi_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/quest_collection_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/public_creature_placements.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/creature_patrol_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/dashboard_tabs.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/item_creator_layout.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/actor_placement_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/shared_template_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/npc_services_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/vendor_tooltip_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/gps_public_placement_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/portal_precision_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/world_collections_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/gameobject_builder_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/form_support_smoke.php')])
        s.run(['php',str(s.BASE.parent/'tests/fixtures/deployment_drafts_smoke.php')])
        for page in (s.BASE/'public').glob('*.php'): s.run(['php','-l',str(page)],stdout=subprocess.DEVNULL)
    selected=None
    if op=='ROLLBACK':
        name=cfg.get('backup_id')
        if not isinstance(name,str) or Path(name).name!=name: raise ValueError('Invalid backup identifier')
        selected=BACKUP_ROOT/name
        target_meta=validate_backup(selected,meta,binding)
        studio_schema.verify_rollback_timeline(meta,selected/'public')
        studio_schema.verify_rollback_scene_features(meta,selected/'public')
        studio_schema.verify_rollback_actor_additions(meta,selected/'public')
        studio_schema.verify_rollback_packages(meta,selected/'public')
        studio_schema.verify_rollback_public_patrols(meta,selected/'public')
        studio_schema.verify_rollback_poi(meta,selected/'public')
        studio_schema.verify_rollback_collection(meta,selected/'public')
        if (dest/'public'/'revisions.php').is_file() and 'function deployList(' in (dest/'public'/'revisions.php').read_text() and (not (selected/'public'/'revisions.php').is_file() or 'function deployList(' not in (selected/'public'/'revisions.php').read_text()):
            raise ValueError('Older application cannot manage staged deployment drafts. Restore coordinated application and Studio backups instead.')
    backup=Path(tempfile.mkdtemp(prefix='creationstudio-maintenance-',dir='/root'))
    with (backup/'studio.sql').open('xb') as f:
        s.run(['mysqldump','--protocol=SOCKET','-u','root','--single-transaction','--no-tablespaces','--databases',db],stdout=f); f.flush(); os.fsync(f.fileno())
    (backup/'studio.sql').chmod(0o600)
    if not (backup/'studio.sql').stat().st_size: raise ValueError('Empty backup')
    for name in ('config.php','realm-binding.json','installation-identity.json'): shutil.copy2(dest/name,backup/name)
    shutil.copytree(dest/'public',backup/'public')
    if selected and not studio_schema.rollback_schema_compatible(schema_signature(selected/'studio.sql'),schema_signature(backup/'studio.sql')): raise ValueError('Backup schema differs from current Studio schema; rollback refused')
    stage=dest/'public.stage-r8'; old=dest/'public.previous-r8'; public=dest/'public'
    j={'backup':str(backup),'old':meta}; atomic(JOURNAL,j)
    try:
        if selected:
            # Restore the matching generated viewer bundles with the backed-up API.
            shutil.copytree(public,stage)
            for name,p in backup_public_sources(selected/'public',target_meta['version']): shutil.copy2(p,stage/name)
            if profile=='complete': viewer_refresh.restore_bundles(selected/'public',stage)
            if target_meta['version'] not in ('3.5.0','3.6.0','3.6.1','3.7.0',i.VERSION): (stage/'quest-packages.php').unlink(missing_ok=True)
            if target_meta['version'] not in LOCAL_SCENE_MAP_VERSIONS:
                for name in LOCAL_SCENE_MAP_PUBLIC_FILES: (stage/name).unlink(missing_ok=True)
            if target_meta['version'] not in OBJECT_VERSIONS:
                for name in OBJECT_PUBLIC_FILES: (stage/name).unlink(missing_ok=True)
            if target_meta['version'] not in SCENE_VERSIONS:
                for name in SCENE_PUBLIC_FILES: (stage/name).unlink(missing_ok=True)
            if target_meta['version'] not in DISCOVERY_VERSIONS:
                for name in DISCOVERY_PUBLIC_FILES: (stage/name).unlink(missing_ok=True)
            if 'item-tooltip.php' not in (stage/'index.php').read_text():
                for name in ('item-tooltip.php','item-tooltip.js','item-tooltip.css'): (stage/name).unlink(missing_ok=True)
            if 'world-collections.php' not in (stage/'index.php').read_text():
                for name in ('world-collections.php','world-collections.js','world-collections.css'): (stage/name).unlink(missing_ok=True)
            if 'login-theme.css' not in (stage/'index.php').read_text():
                for name in ('login-theme.css','login-landscape.webp','login-divider.webp'): (stage/name).unlink(missing_ok=True)
            if 'form-support.php' not in (stage/'index.php').read_text():
                for name in ('form-support.php','form-support.js','form-support.css','field-help.js'): (stage/name).unlink(missing_ok=True)
            if 'spell-preview.js' not in (stage/'index.php').read_text():
                for name in ('spell-preview.js','spell-preview.css'): (stage/name).unlink(missing_ok=True)
            for p in stage.rglob('*.php'): s.run(['php','-l',str(p)],stdout=subprocess.DEVNULL)
        else:
            shutil.copytree(public,stage); render_public(stage,r,profile)
            if profile=='complete': viewer_refresh.install_bundle(s.BASE,stage)
            s.refresh_asset_preview()
        prepare_stage(stage)
        target=dict(meta,version=target_meta['version'] if selected else i.VERSION,ai_revision=target_meta.get('ai_revision') if selected else 2,loot_revision=target_meta.get('loot_revision') if selected else 1)
        if target['ai_revision'] is None: target.pop('ai_revision')
        if target['loot_revision'] is None: target.pop('loot_revision')
        # The full Studio backup and journal are already durable. Widen only,
        # never narrow the audit column even if application activation rolls back.
        if not selected: studio_schema.ensure_audit_capacity(meta)
        publishing.apply(target)
        s.run(['apache2ctl','configtest']); public.rename(old); stage.rename(public)
        s.run(['systemctl','reload','apache2']); health(profile)
        new=dict(target,updated_at=datetime.datetime.now(datetime.timezone.utc).isoformat()); update_identity(new)
    except Exception as exc:
        try: rollback(j)
        except Exception as recovery_exc:
            raise ValueError(f'Maintenance failed: {exc}; rollback failed: {recovery_exc}; preserve journal. Backup: {backup}') from recovery_exc
        raise ValueError(f'Maintenance failed: {exc}; previous application restored. Any completed audit column expansion is retained. Backup: {backup}') from exc
    # Commit before deleting the redundant previous tree. Backup remains protected.
    JOURNAL.unlink()
    shutil.rmtree(old)
    return {'message':op.title()+' complete. Backup: '+str(backup),'identity':new}
