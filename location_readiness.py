# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Read-only readiness inspection and explicitly authorized config correction."""
import os, re, subprocess, tempfile, shutil, time
from pathlib import Path
KEYS=('Calculate.Creature.Zone.Area.Data','Calculate.Gameoject.Zone.Area.Data')
def config_path(core, explicit=''):
    if explicit: return Path(explicit).resolve()
    paths=[Path(core)/p for p in ('env/dist/etc/worldserver.conf','etc/worldserver.conf','worldserver.conf')]
    found=list(dict.fromkeys(p.resolve() for p in paths if p.is_file()))
    if len(found)!=1: raise ValueError('Specify the active worldserver.conf path (none or multiple detected).')
    return found[0]
def inspect_config(path):
    s=path.read_text(); result={}
    for k in KEYS:
        matches=re.findall(r'^\s*'+re.escape(k)+r'\s*=\s*([^\r\n#;]+)',s,re.M)
        result[k]=matches[0].strip() if len(matches)==1 else 'missing or ambiguous'
    return result
def readiness(cfg):
    world=cfg.get('world','')
    if not re.fullmatch(r'[A-Za-z0-9_]{1,48}',world): raise ValueError('Invalid world database name')
    result={'config':'','settings':{},'counts':{},'error':''}
    try:
        p=config_path(cfg.get('core',''),cfg.get('worldconf','')); result['config']=str(p); result['settings']=inspect_config(p)
    except (OSError,ValueError) as e: result['error']=str(e)
    env=dict(os.environ); env.pop('MYSQL_PWD',None)
    for table in ('creature','gameobject'):
        try:
            q=f'SELECT COUNT(*), COALESCE(SUM(zoneId IS NULL OR zoneId=0),0), COALESCE(SUM(areaId IS NULL OR areaId=0),0) FROM `{world}`.`{table}`;'
            r=subprocess.run(['mysql','--protocol=SOCKET','-u','root','-NB'],input=q,text=True,capture_output=True,check=True,timeout=20,env=env)
            total,z,a=map(int,r.stdout.split()); result['counts'][table]=dict(total=total,zone_missing=z,area_missing=a)
        except (OSError,ValueError,subprocess.SubprocessError): result['counts'][table]={'error':'Unable to read location counts'}
    return result
def enable(cfg):
    if cfg.get('location_ack')!='yes': raise ValueError('Explicit configuration authorization required')
    p=config_path(cfg.get('core',''),cfg.get('worldconf',''))
    if not p.is_file() or p.name!='worldserver.conf': raise ValueError('Select the active worldserver.conf file')
    values=inspect_config(p)
    if any(v not in ('0','1') for v in values.values()): raise ValueError('Missing, duplicate or unsupported calculation settings; edit manually')
    if all(v=='1' for v in values.values()): return 'Already enabled; no change made'
    original=p.read_bytes(); s=original.decode('utf-8'); updated=s
    for k in KEYS:
        updated,n=re.subn(r'(?m)^([ \t]*'+re.escape(k)+r'[ \t]*=[ \t]*)[01]([ \t]*(?:[#;][^\r\n]*)?)(?=\r?$)',r'\g<1>1\g<2>',updated)
        if n!=1: raise ValueError('Ambiguous configuration; no change made')
    backup=p.with_name(p.name+'.creationstudio-'+str(time.time_ns())+'.bak'); shutil.copy2(p,backup); st=p.stat(); os.chown(backup,st.st_uid,st.st_gid)
    fd,tmp=tempfile.mkstemp(dir=p.parent,prefix='.creationstudio-')
    try:
        with os.fdopen(fd,'wb') as f: f.write(updated.encode()); f.flush(); os.fsync(f.fileno())
        shutil.copystat(p,tmp); os.chown(tmp,st.st_uid,st.st_gid)
        if p.read_bytes()!=original: raise ValueError('Configuration changed concurrently; retry')
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp): os.unlink(tmp)
    if any(v!='1' for v in inspect_config(p).values()): raise ValueError('Verification failed; backup: '+str(backup))
    return 'Enabled both settings. Backup: '+str(backup)+'. Restart worldserver manually.'
