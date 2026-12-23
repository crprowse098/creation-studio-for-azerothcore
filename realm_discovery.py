# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Local socket discovery; never expose worldserver credentials."""
import os, re, subprocess, socket
from pathlib import Path

def sql(query, *, timeout=20):
    env=dict(os.environ); env.pop('MYSQL_PWD',None)
    return subprocess.run(['mysql','--protocol=SOCKET','-u','root','-NB'],input=query,text=True,capture_output=True,check=True,timeout=timeout,env=env).stdout.strip()

def ident(s):
    if not re.fullmatch(r'[A-Za-z0-9_]{1,48}',s): raise ValueError('Unsupported database identifier')
    return '`'+s+'`'

def setting(path,key):
    matches=re.findall(r'^\s*'+re.escape(key)+r'\s*=\s*(.*?)\s*$',path.read_text(),re.M)
    if len(matches)!=1: raise ValueError('Missing or ambiguous '+key)
    return matches[0].strip().strip('"')

def database(path,key):
    parts=setting(path,key).split(';')
    if len(parts)!=5 or parts[0] not in ('127.0.0.1','localhost') or parts[1]!='3306': raise ValueError('Only local MySQL mappings supported in this build')
    ident(parts[4]); return parts[4]

# Known launcher metadata; unknown AC_ variables remain fail-closed.
LAUNCHER_ENV = frozenset(b"AC_PATH_CONF AC_BINPATH_FULL AC_PATH_MODULES AC_CONFIG_POLICY AC_PATH_VAR AC_ENABLE_ROOT_CMAKE_INSTALL AC_CONFIG_POLICY_PRESET_ZERO_CONF AC_PATH_DEPS AC_CONFIG_POLICY_PRESET_STRICT AC_ENABLE_CONF_COPY_ON_INSTALL AC_BASH_LIB_PATH AC_CONFIG_POLICY_PRESET_DEFAULT".split())

def launcher_environment_ok(raw, conf):
    env = dict(x.split(b'=', 1) for x in raw.split(b'\0') if b'=' in x)
    if any(k.startswith(b'AC_') and k not in LAUNCHER_ENV for k in env):
        return False
    if b'AC_PATH_CONF' in env:
        path = Path(os.fsdecode(env[b'AC_PATH_CONF']))
        # acore.sh exports its source-tree conf directory, not necessarily runtime etc.
        runtime = conf.parent
        allowed = {runtime.resolve()}
        if runtime.parts[-3:] == ("env", "dist", "etc"):
            allowed.add((runtime.parents[2] / "conf").resolve())
        if not path.is_absolute() or path.resolve() not in allowed:
            return False
    return True

def processes():
    for p in Path('/proc').iterdir():
        if not p.name.isdigit(): continue
        try:
            exe=(p/'exe').resolve(strict=True)
            if exe.name!='worldserver': continue
            args=(p/'cmdline').read_bytes().split(b'\0')
            if len([a for a in args if a])!=1: continue # explicit overrides not supported
            core=exe.parents[3]; conf=exe.parent.parent/'etc/worldserver.conf'
            if not launcher_environment_ok((p/'environ').read_bytes(), conf): continue
            cwd=(p/'cwd').resolve(strict=True)
            data=(cwd/setting(conf,'DataDir')).resolve()
            auth=database(conf,'LoginDatabaseInfo'); world=database(conf,'WorldDatabaseInfo'); chars=database(conf,'CharacterDatabaseInfo')
            rid=int(setting(conf,'RealmID')); port=int(setting(conf,'WorldServerPort'))
            if len({auth,world,chars})!=3: continue
            yield dict(core=str(core),worldconf=str(conf),dbc=str(data/'dbc'),terrain=str(data/'maps'),auth=auth,world=world,characters=chars,realm_id=rid,port=port)
        except (OSError,ValueError,IndexError): continue

def discover():
    schemas=sql("SELECT TABLE_SCHEMA FROM information_schema.TABLES WHERE TABLE_NAME='realmlist'").splitlines()
    mappings=list(processes()); result=[]
    for auth in schemas:
        try: rows=sql('SELECT id,HEX(name),HEX(address),port,gamebuild FROM '+ident(auth)+'.realmlist').splitlines()
        except (ValueError,subprocess.SubprocessError): continue
        for row in rows:
            rid,name,address,port,build=row.split('\t'); rid=int(rid); port=int(port)
            candidates=[m for m in mappings if m['auth']==auth and m['realm_id']==rid and m['port']==port]
            r=dict(auth=auth,realm_id=rid,name=bytes.fromhex(name).decode('utf-8','replace'),address=bytes.fromhex(address).decode('utf-8','replace'),port=port,build=int(build),verified=False)
            if len(candidates)==1:
                m=candidates[0]; shared=sum(x['world']==m['world'] or x['characters']==m['characters'] for x in mappings)>1
                if not shared and int(build)==12340:
                    r.update(m); r['verified']=True
                    r['database']='acore_creationstudio' if m['world']=='acore_world' else m['world'].removesuffix('_world')+'_creationstudio'
                    if len(r['database'])>48: r['database']='creationstudio_realm_'+str(rid)
            result.append(r)
    existing=sql("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA").splitlines()
    for r in result:
        r['existing_candidate']=r.get('database') in existing
    return result

def validate(cfg):
    matches=[r for r in discover() if r['verified'] and r['auth']==cfg.get('auth') and r['realm_id']==cfg.get('realm_id')]
    if len(matches)!=1: raise ValueError('Select a verified running realm first')
    r=matches[0]
    for k in ('core','worldconf','dbc','terrain','world','characters','port'):
        if cfg.get(k)!=r[k]: raise ValueError('Realm mapping changed or mismatched: '+k)
    if cfg.get('database')!=r['database']: raise ValueError('Use the proposed realm-specific Studio database for this build')
    if r['existing_candidate']: raise ValueError('Existing Studio database candidate; maintenance is not implemented')
    return r
