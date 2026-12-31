# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import publishing
import creature_ability_index
import node_runtime
from server_address import completion_access, completion_message
"""Fresh installation. No existing application or database overwritten."""
import ipaddress
import realm_discovery
import installation_identity
import os,re,json,shutil,subprocess,secrets,grp,socket,time,tempfile
from mpq_compat import prepare
from artwork import validate_artwork, validate_artwork_preflight, pillow_version
from pathlib import Path
from asset_reuse import asset_state_for, map_key_for, valid_map_cache, save_map_cache
def asset_state(client,locale): return asset_state_for(ASSETS,client,locale)
def map_key(m,locale): return map_key_for(ASSETS,m,locale)
BASE=Path(__file__).resolve().parent/'source'
DEST=Path('/opt/creationstudio'); VIEW=Path('/opt/creation-studio-viewer'); ASSETS=Path('/opt/wotlk-assets')
def secure_owned_file(path, mode):
    # Refuse symlinks and non-regular files; enforce exact ownership and mode.
    import stat
    fd=os.open(path, os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK)
    try:
        if not stat.S_ISREG(os.fstat(fd).st_mode): raise ValueError('Not a regular owned file: '+str(path))
        os.fchown(fd,0,0)
        os.fchmod(fd,mode)
        info=os.fstat(fd)
        if (info.st_uid,info.st_gid,stat.S_IMODE(info.st_mode)) != (0,0,mode):
            raise ValueError('Owned file permissions could not be enforced: '+str(path))
    finally: os.close(fd)

def secure_service_files(viewer):
    paths=[(Path('/etc/apache2/conf-available/creationstudio.conf'),0o644),
           (Path('/etc/systemd/system/creation-studio-monitor-sync.service'),0o644),
           (Path('/etc/systemd/system/creation-studio-monitor-sync.timer'),0o644),
           (Path('/usr/local/sbin/creation-studio-monitor-sync'),0o750)]
    if viewer: paths.append((Path('/etc/systemd/system/wotlk-viewer.service'),0o644))
    for path,mode in paths: secure_owned_file(path,mode)

def run(args,**kw):
    # Capture PHP preflight failures so maintenance can identify the failing fixture.
    # Never include arbitrary command arguments (which can contain credentials).
    if args and str(args[0]) == 'php' and '-r' not in args:
        options=dict(kw)
        options.pop('stdout',None); options.pop('stderr',None)
        options.pop('capture_output',None); options.pop('text',None)
        result=subprocess.run(args,check=False,capture_output=True,text=True,**options)
        if result.returncode:
            detail=(result.stderr or result.stdout or '').strip()[-1500:]
            raise ValueError(f"PHP preflight {Path(str(args[-1])).name} failed (exit {result.returncode}): {detail}")
        return result
    return subprocess.run(args,check=True,**kw)
def wait_http(log):
    deadline=time.monotonic()+60
    while True:
        probe=subprocess.run(['curl','--silent','--show-error','--output','/dev/null','--write-out','%{http_code}','--connect-timeout','2','--max-time','5','http://127.0.0.1/creationstudio/'],capture_output=True,text=True)
        if probe.returncode==0 and probe.stdout=='200': return
        if time.monotonic()>=deadline: raise RuntimeError('Apache readiness failed; preserve installed assets and diagnose port 80')
        time.sleep(2)

def web_rule(mode, subnet=''):
    if mode == 'local': return 'Require local'
    if mode != 'network': raise ValueError('Invalid web access mode')
    try:
        net=ipaddress.ip_network(subnet, strict=True)
        if '/' not in subnet or net.prefixlen == 0 or not net.is_private or net.is_multicast or net.is_unspecified:
            raise ValueError()
    except (ValueError, TypeError): raise ValueError('Enter a private LAN subnet in CIDR notation, e.g. 192.168.0.0/24')
    return 'Require ip 127.0.0.1 ::1 '+str(net)

def validate_admin(admin):
    if not isinstance(admin,str) or len(admin)<12 or '\x00' in admin:
        raise ValueError('Administrator password must contain at least 12 characters and no NUL characters')
    try: size=len(admin.encode('utf-8'))
    except UnicodeError: raise ValueError('Administrator password contains invalid Unicode')
    if size>72: raise ValueError('Administrator password must not exceed 72 UTF-8 bytes')
    return admin

def preflight(cfg):
    if os.geteuid()!=0: raise RuntimeError('Run installer as root')
    profile=cfg.get('profile'); maps=profile in ('maps','complete'); viewer=profile=='complete'
    if profile not in ('standard','maps','complete'): raise ValueError('Invalid profile')
    if cfg.get('studio')!=str(DEST) or cfg.get('assets')!=str(ASSETS): raise ValueError('This installer supports default destination paths only')
    core=Path(cfg['core']).resolve(); dbc=Path(cfg['dbc']).resolve(); terrain=Path(cfg['terrain']).resolve(); client=Path(cfg['client']).resolve(); locale=cfg['locale']; world=cfg['world']; database=cfg['database']; user='creationstudio'
    for p in (core,dbc,terrain,client):
        if not re.fullmatch(r'/[A-Za-z0-9_./-]*',str(p)): raise ValueError('Unsupported path characters')
    for v in (world,database):
        if not re.fullmatch('[A-Za-z0-9_]{1,48}',v): raise ValueError('Invalid database name')
    if world==database or database in ('mysql','sys','information_schema','performance_schema','acore_auth','acore_characters','acore_playerbots'): raise ValueError('Unsafe studio database name')
    if cfg['dbuser'].strip() != 'root':
        raise ValueError('Local socket authentication requires MySQL root')
    if cfg['dbhost'].strip() not in ('localhost', '127.0.0.1'):
        raise ValueError('Local socket authentication requires a local database')
    if str(cfg['dbport']).strip() != '3306':
        raise ValueError('This installer requires MySQL port 3306')
    admin=validate_admin(cfg.get('admin'))
    if not core.is_dir(): raise ValueError('Missing AzerothCore directory')
    if not (dbc/'Spell.dbc').is_file(): raise ValueError('Missing server DBC')
    if maps and (not terrain.is_dir() or not any(terrain.glob('*.map')) or not re.fullmatch('[A-Za-z]{4}',locale)):
        raise ValueError('Missing server terrain map files or invalid locale')
    if maps and not (client/'Data'/locale).is_dir():
        data=client/'Data'
        if not data.is_dir():
            choices=[p.name for p in client.iterdir() if p.is_dir() and p.name.casefold()=='data'] if client.is_dir() else []
            raise ValueError('Missing client Data directory at '+str(data)+('; detected '+', '.join(choices)+' (directory case must match)' if choices else ''))
        choices=[p.name for p in data.iterdir() if p.is_dir() and re.fullmatch('[A-Za-z]{4}',p.name)]
        raise ValueError('Missing client locale directory: '+str(data/locale)+('; detected locales: '+', '.join(sorted(choices))+' (enter exact spelling)' if choices else ''))
    if maps and not any(p.name.lower()==f'locale-{locale.lower()}.mpq' for p in (client/'Data'/locale).iterdir()): raise ValueError('Missing locale MPQ')
    reuse=asset_state(client,locale) if maps else 'new'
    required=4 if reuse=='complete' else 60 if maps else 2
    free=shutil.disk_usage('/opt').free/2**30
    if free < required: raise ValueError(f'Insufficient free storage on /opt: {required} GiB required, {free:.1f} GiB available; free at least {required-free:.1f} GiB more.')
    for p in [DEST,Path('/opt/questcreator'),Path('/etc/apache2/conf-available/creationstudio.conf'),Path('/etc/systemd/system/creation-studio-monitor-sync.service'),Path('/etc/systemd/system/creation-studio-monitor-sync.timer'),Path('/usr/local/sbin/creation-studio-monitor-sync')]+([VIEW] if maps else [])+([Path('/etc/systemd/system/wotlk-viewer.service')] if viewer else []):
        if os.path.lexists(p): raise ValueError('Existing path: '+str(p))
    mode=cfg.get('webmode','local')
    subnet=cfg.get('subnet','')
    web_rule(mode,subnet)
    if mode not in ('local','network'): raise ValueError('Invalid web access mode')
    if mode=='network' and cfg.get('ackhttp')!='yes': raise ValueError('Network HTTP requires explicit acknowledgement')
    if viewer:
        with socket.socket() as s: s.bind(('127.0.0.1',8090))
    def sql(q):
        socket_env = dict(os.environ)
        socket_env.pop('MYSQL_PWD', None)
        return run(
            ['mysql', '--protocol=SOCKET', '-u', 'root', '-N', '-B'],
            input=q,
            text=True,
            env=socket_env,
            capture_output=True
        ).stdout.strip()
    realm=realm_discovery.validate(cfg)
    inv=installation_identity.inventory()
    if inv['blocked']:
        import lifecycle
        if not lifecycle.fresh_allowed(inv): raise ValueError('Existing installation inventory requires maintenance; no changes made')
    if sql(f"SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='{database}';")!='0': raise ValueError('Studio database already exists')
    if sql(f"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='{world}' AND table_name='creature_template';")!='1': raise ValueError('World database missing')
    if sql(f"SELECT COUNT(*) FROM mysql.user WHERE user='{user}';")!='0': raise ValueError('Studio account already exists')
    if maps:
        prepare(client,locale,lambda m:None,None,dry_run=True)
    publishing.validate_world(dict(realm,version=publishing.VERSION,ai_revision=2),sql)
    validate_artwork_preflight(BASE/'public')
    return dict(core=core,dbc=dbc,terrain=terrain,client=client,locale=locale,world=world,database=database,user=user,admin=admin,profile=profile,maps=maps,viewer=viewer,mode=mode,subnet=subnet,sql=sql,reuse=reuse,realm=realm)

def check_command(args):
    try:
        p=subprocess.run(args,capture_output=True,text=True,check=True,timeout=15)
        return p.stdout.strip()[:200]
    except (OSError,subprocess.SubprocessError): return None

def php_ready():
    return check_command(['php','-r','if (PHP_VERSION_ID < 80100 || !extension_loaded("pdo_mysql") || !extension_loaded("curl")) exit(1); echo PHP_VERSION;'])

def dependency_checks():
    checks=[]
    def add(name,details,ready,required='all',automatic=True):
        checks.append(dict(name=name,details=details,ready=bool(ready),required=required,automatic=automatic))
    add('Python 3',os.sys.version.split()[0],True,automatic=False)
    for name,cmd in [('Apache','apache2'),('systemd','systemctl'),('curl','curl')]:
        loc=shutil.which(cmd)
        version=check_command([loc,'-v' if cmd=='apache2' else '--version']) if loc else None
        add(name,version.splitlines()[0] if version else 'Missing or unusable',version,automatic=cmd!='systemctl')
    php=php_ready()
    add('PHP + PDO MySQL + cURL',php or 'Missing, unsupported, or required extensions unavailable',php)
    pillow=pillow_version()
    add('Pillow (python3-pil)',pillow or 'Missing or unusable',pillow)
    try:
        mysql=realm_discovery.sql('SELECT VERSION()')
    except (OSError,subprocess.SubprocessError,ValueError): mysql=None
    add('Local MySQL root socket',mysql or 'Unavailable; configure the existing server first',mysql,automatic=False)
    n=node_runtime.status()
    add('Node.js / npm / npx', (n.get('error') or ('Node '+str(n['node'] or 'missing')+' · npm '+str(n['npm'] or 'missing')+' · '+n['bin'])),n['ready'],'maps')
    compiler=shutil.which('g++') and shutil.which('make')
    add('Build tools',compiler or 'Missing',compiler,'maps')
    return checks

def package_installed(name):
    return check_command(['dpkg-query','-W','-f=${db:Status-Status}',name])=='installed'

def install_dependencies(maps,log):
    apt_env=dict(os.environ,DEBIAN_FRONTEND='noninteractive')
    packages=['apache2','php','libapache2-mod-php','php-mysql','php-curl','python3-pil','curl']
    if maps: packages+=['build-essential','ca-certificates','gpgv']
    missing=[p for p in packages if not package_installed(p)]
    if missing:
        log('Installing missing Debian dependencies: '+', '.join(missing))
        run(['apt-get','update'],env=apt_env)
        run(['apt-get','--no-remove','install','-y',*missing],env=apt_env)
    else: log('Debian dependency packages already installed')
    version=pillow_version()
    if version is None: raise ValueError('Pillow (python3-pil) not usable by Debian system Python. No Studio database created.')
    log('Pillow verified: '+version)
    php=php_ready()
    if not php: raise ValueError('PHP 8.1+ with pdo_mysql and curl extensions required. No Studio database created.')
    log('PHP verified: '+php)
    if maps:
        selected=node_runtime.provision(run,log)
        log('Node.js and npm verified: '+selected['node']+' / '+selected['npm']+' ('+selected['bin']+')')
    failures=[c['name'] for c in dependency_checks() if not c['ready'] and (c['required']=='all' or maps)]
    if failures: raise ValueError('Dependency verification failed: '+', '.join(failures)+'. No Studio database created.')

def run_node(runtime,args,**kw):
    run([str(Path(runtime['bin'])/args[0]),*args[1:]],env=node_runtime.environment(runtime['bin']),**kw)

def required_node():
    result=node_runtime.select()
    if not result: raise ValueError('Node.js 22.12+ and matching npm/npx unavailable; run System Check dependency correction first')
    return result

def install(cfg,log):
    v=preflight(cfg)
    core,dbc,terrain,client,locale,world,database,user,admin,profile,maps,viewer,mode,subnet,sql,reuse=(v[k] for k in ('core','dbc','terrain','client','locale','world','database','user','admin','profile','maps','viewer','mode','subnet','sql','reuse'))
    log('Preflight passed; installing Debian dependencies')
    install_dependencies(maps,log)
    # Validate all banner data before creating viewer files or the database.
    validate_artwork(BASE/'public')
    for page in (BASE/'public').glob('*.php'): run(['php','-l',str(page)],stdout=subprocess.DEVNULL)
    run(['php',str(BASE.parent/'tests/fixtures/mounted_scene_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/timeline_48.php')])
    run(['php',str(BASE.parent/'tests/fixtures/scene_deletion_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/scene_actor_addition_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/quest_packages_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/quest_poi_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/quest_collection_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/public_creature_placements.php')])
    run(['php',str(BASE.parent/'tests/fixtures/creature_patrol_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/dashboard_tabs.php')])
    run(['php',str(BASE.parent/'tests/fixtures/item_creator_layout.php')])
    run(['php',str(BASE.parent/'tests/fixtures/actor_placement_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/shared_template_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/npc_services_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/vendor_tooltip_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/gps_public_placement_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/portal_precision_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/world_collections_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/gameobject_builder_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/form_support_smoke.php')])
    run(['php',str(BASE.parent/'tests/fixtures/deployment_drafts_smoke.php')])
    log('Mounted scene compiler and interface preflight passed.')
    if maps:
        runtime=required_node()
        log('Validating MPQ archives'); prepare(client, locale, log, Path(__file__).resolve().parent/'mpq-links.json')
        shutil.copytree(BASE/'viewer-source',VIEW); VIEW.chmod(0o755)
        try:
            run_node(runtime,['npm','ci','--ignore-scripts'],cwd=VIEW)
            run_node(runtime,['npm','exec','--workspace','packages/server','--','tsx','src/mpq/preflight.ts',str(client),locale]+([str(ASSETS)+'.mpq-checkpoint.json'] if reuse!='new' else []),cwd=VIEW)
        except Exception:
            shutil.rmtree(VIEW)
            raise
    log('Creating dedicated database and realm-scoped publishing account')
    secret=secrets.token_hex(32)
    sql(f"CREATE DATABASE `{database}` CHARACTER SET utf8mb4; CREATE USER '{user}'@'127.0.0.1' IDENTIFIED BY '{secret}'; GRANT SELECT,INSERT,UPDATE,DELETE ON `{database}`.* TO '{user}'@'127.0.0.1'; GRANT SELECT ON `{world}`.* TO '{user}'@'127.0.0.1'; USE `{database}`;\n"+(BASE/'database/studio-schema.sql').read_text())
    publishing.apply(dict(v['realm'],version=publishing.VERSION,ai_revision=2),sql)
    log('Deploying application')
    DEST.mkdir(mode=0o750); shutil.copytree(BASE/'public',DEST/'public'); shutil.copytree(dbc,DEST/'dbc',ignore=shutil.ignore_patterns('.*'))
    creature_ability_index.write_index(core,DEST/'public',log)
    hashed=run(['php','-r','echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);'],input=admin,text=True,capture_output=True).stdout
    (DEST/'config.php').write_text("<?php return ['user'=>'"+user+"','password'=>'"+secret+"','hash'=>'"+hashed+"'];\n")
    (DEST/'realm-binding.json').write_text(json.dumps({k:v['realm'][k] for k in ('auth','realm_id','world','characters','port','worldconf','database','name','address')}))
    installation_identity.persist(installation_identity.make(v['realm'],profile,sql),sql,DEST)
    for p in (DEST/'public').glob('*.php'):
        s=p.read_text().replace('acore_world',world).replace('mysql:host=localhost;dbname=acore_questcreator;',f'mysql:host=127.0.0.1;port=3306;dbname={database};').replace("'secure'=>true","'secure'=>false").replace("'secure' => true","'secure' => false")
        if p.name=='index.php':
            old="csrf();$a=$_POST['action']??'';"; assert s.count(old)==1
            if not maps: s=s.replace("if(isset($_GET['placement_api']))psApi();","if(isset($_GET['placement_api'])){http_response_code(503);exit('Map tools not installed');}").replace('wbView();',"echo '<p>Map tools not installed.</p>';" ).replace("if(isset($_GET['spawn_explorer_api']))sxApi();","if(isset($_GET['spawn_explorer_api'])){http_response_code(503);exit('Map tools not installed');}").replace('sxView($sxEmbedded);',"echo '<h1>Creature Spawn Explorer</h1><p>Map tools not installed. Use Maps or Complete profile.</p>';")
        p.write_text(s)
        run(['php','-l',str(p)],stdout=subprocess.DEVNULL)
    for name in ('import-locations.py','import-factions.py'):
        p=DEST/name; p.write_text((BASE/'scripts'/name).read_text().replace('/root/azerothcore-wotlk/env/dist/bin/dbc',str(dbc))); run(['python3',str(p)])
    (DEST/'reference-icons.json').write_text('{}'); (DEST/'mount-spells.json').write_text('{}')
    if maps:
        state=DEST/'install-recovery.json'
        state.write_text(json.dumps({'core':str(core),'dbc':str(dbc),'terrain':str(terrain),'client':str(client),'locale':locale,'profile':profile,'webmode':mode,'subnet':subnet}))
        state.chmod(0o600)
    return finish(core,dbc,terrain,client,locale,maps,viewer,log,mode,subnet)

def refresh_asset_preview(locale=None,log=print):
    """Optional read-only asset cache, including on same-version Repair."""
    if not isinstance(locale,str) or not re.fullmatch('[A-Za-z]{4}',locale):
        try:
            locale=json.loads(Path(str(ASSETS)+'.mpq-checkpoint.json').read_text()).get('locale','enUS')
        except (OSError,ValueError,AttributeError):
            locale='enUS'
    if not isinstance(locale,str) or not re.fullmatch('[A-Za-z]{4}',locale): locale='enUS'
    gid=grp.getgrnam('www-data').gr_gid
    try:
        cache=DEST/'icon-cache'
        if cache.is_symlink(): raise ValueError('Unsafe icon cache path')
        cache.mkdir(mode=0o750,exist_ok=True)
        if not cache.is_dir() or cache.stat().st_uid!=0: raise ValueError('Unsafe icon cache ownership')
        os.chown(cache,0,gid); cache.chmod(0o770)
        script=DEST/'asset-preview.py'
        with tempfile.NamedTemporaryFile(dir=DEST,prefix='.preview-script-',delete=False) as f:
            tmp=Path(f.name); f.write((BASE/'scripts/asset-preview.py').read_bytes())
        try:
            os.chown(tmp,0,gid); tmp.chmod(0o640); os.replace(tmp,script)
        finally:
            tmp.unlink(missing_ok=True)
        # Build into a new private file; readers of an older index keep their
        # open SQLite handle during atomic replacement.
        with tempfile.TemporaryDirectory(prefix='.preview-index-',dir=DEST) as td:
            index=Path(td)/'index.sqlite'
            result=run(['/usr/bin/python3',str(script),'build',str(ASSETS),locale,str(DEST/'dbc'),str(index)],capture_output=True,text=True)
            os.chown(index,0,gid); index.chmod(0o640); os.replace(index,DEST/'asset-preview.sqlite')
        log('Local item/spell preview index: '+result.stdout.strip())
    except (OSError,ValueError,subprocess.CalledProcessError) as exc:
        log('Optional asset previews unavailable: '+str(exc))

def finish(core,dbc,terrain,client,locale,maps,viewer,log,mode='local',subnet=''):
    if maps:
        runtime=required_node()
        reuse=asset_state(client,locale)
        log('Extracting MPQ client assets' if reuse!='complete' else 'Extracting MPQ client assets: verifying existing completed extraction (no archive writes)')
        run_node(runtime,['npm','run','extract','-w','packages/server','--','--client',str(client),'--out',str(ASSETS),'--locale',locale,'--jobs','2','--resume'],cwd=VIEW)
        log('Generating terrain maps')
        shutil.copytree(BASE/'map-engine',DEST/'map-engine'); m=DEST/'map-engine'; (m/'maps').mkdir(exist_ok=True); shutil.copytree(terrain,m/'terrain/maps',ignore=shutil.ignore_patterns('.*'))
        key=map_key(m,locale)
        cache=ASSETS/'.creationstudio-map-cache'
        if valid_map_cache(cache,key):
            log('Generating terrain maps: reusing validated map cache')
            shutil.copytree(cache/'maps',m/'maps',dirs_exist_ok=True)
            shutil.copyfile(cache/'map-manifest.json',m/'data/map-manifest.json')
        else:
            build_maps(m,locale,log)
            save_map_cache(m,cache,key)
        if not json.loads((m/'data/map-manifest.json').read_text()): raise RuntimeError('No maps generated')
        log('Importing mount data'); p=DEST/'import-mounts.py'; p.write_text((BASE/'scripts/import-mounts.py').read_text().replace('/opt/wotlk-assets/enUS',str(ASSETS/locale))); run(['python3',str(p)])
    if viewer:
        log('Compiling creature and item viewers')
        run_node(runtime,['npm','run','build','-w','packages/core'],cwd=VIEW); run_node(runtime,['npm','run','build','-w','packages/server'],cwd=VIEW)
        for config,out,dst in [('vite.preview.config.ts','dist-preview','viewer'),('vite.item-preview.config.ts','dist-item-preview','item-viewer')]:
            run_node(runtime,['npx','--no-install','vite','build','--config',config],cwd=VIEW/'apps/demo'); shutil.copytree(VIEW/'apps/demo'/out,DEST/'public'/dst); (DEST/'public'/dst/('preview.html' if dst=='viewer' else 'item-preview.html')).rename(DEST/'public'/dst/'index.html')
        run(['id','wotlkviewer'],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL) if shutil.which('getent') and subprocess.run(['getent','passwd','wotlkviewer'],capture_output=True).returncode==0 else run(['useradd','--system','--no-create-home','--shell','/usr/sbin/nologin','wotlkviewer'])
        unit=(BASE/'systemd/wotlk-viewer.service').read_text().replace('/opt/wotlk-viewer',str(VIEW)).replace('/usr/bin/node',str(Path(runtime['bin'])/'node')).replace('Environment=NODE_ENV=production','Environment=NODE_ENV=production\nEnvironment=PATH='+node_runtime.environment(runtime['bin'])['PATH']); Path('/etc/systemd/system/wotlk-viewer.service').write_text(unit); secure_owned_file(Path('/etc/systemd/system/wotlk-viewer.service'),0o644)
    else:
        for n in ('creature-preview.php','item-preview.php','viewer-data.php'): (DEST/'public'/n).write_text("<?php http_response_code(503); exit('Viewer not installed');")
    refresh_asset_preview(locale,log)
    log('Configuring services'); monitor=Path('/usr/local/sbin/creation-studio-monitor-sync'); monitor.write_text((BASE/'scripts/creation-studio-monitor-sync').read_text().replace('/root/azerothcore-wotlk',str(core)).replace('viewer=8090','viewer='+('8090' if viewer else 'None'))); secure_owned_file(monitor,0o750)
    for n in ('creation-studio-monitor-sync.service','creation-studio-monitor-sync.timer'): shutil.copyfile(BASE/'systemd'/n,Path('/etc/systemd/system')/n); secure_owned_file(Path('/etc/systemd/system')/n,0o644)
    gid=grp.getgrnam('www-data').gr_gid
    for p in [DEST,*DEST.rglob('*')]:
        os.chown(p,0,gid); p.chmod(0o750 if p.is_dir() else 0o640)
    if (DEST/'icon-cache').is_dir() and not (DEST/'icon-cache').is_symlink(): (DEST/'icon-cache').chmod(0o770)
    if (DEST/'install-recovery.json').exists(): (DEST/'install-recovery.json').chmod(0o600)
    for p in (DEST/'public').glob('*.php'): run(['php','-l',str(p)])
    run(['systemctl','daemon-reload']); run(['systemctl','enable','--now','creation-studio-monitor-sync.timer']); run(['systemctl','start','creation-studio-monitor-sync.service'])
    if viewer: run(['systemctl','enable','--now','wotlk-viewer.service'])
    log('Configuring Apache website')
    Path('/etc/apache2/conf-available/creationstudio.conf').write_text('''
Alias /creationstudio/ /opt/creationstudio/public/
<Directory /opt/creationstudio/public>
Options -Indexes
AllowOverride None
Require local
AcceptPathInfo On
</Directory>
<LocationMatch "^/creationstudio/(viewer|item-viewer)/.*\\.html$">
Require all denied
</LocationMatch>
'''.replace('Require local',web_rule(mode,subnet)))
    secure_owned_file(Path('/etc/apache2/conf-available/creationstudio.conf'),0o644)
    run(['a2enconf','creationstudio']); run(['apache2ctl','configtest']); run(['systemctl','reload','apache2']); wait_http(log)
    secure_service_files(viewer)
    log('Verified root-owned Apache and systemd configuration permissions')
    (DEST/'install-recovery.json').unlink(missing_ok=True)
    access=completion_access(mode,subnet)
    log('Installation complete. '+completion_message(access)+' Publishing enabled for the managed realm.')
    return access


def build_maps(m,locale,log):
    for name in ('build-maps.py','build-overlays.py'):
        log('Generating map overlays' if name=='build-overlays.py' else 'Generating terrain maps'); p=m/name; p.write_text(p.read_text().replace('/opt/wotlk-assets/enUS',str(ASSETS/locale))); run(['python3',str(p)])
