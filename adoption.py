# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Local legacy adoption; explicit confirmation, backup, journaled retry."""
import os, json, tempfile, subprocess, re, socket, datetime, shutil
from pathlib import Path
import installation_identity as i
import realm_discovery as rd

def atomic(path, data):
    fd,name=tempfile.mkstemp(dir=path.parent)
    try:
        with os.fdopen(fd,'w') as f:
            json.dump(data,f,indent=2); f.flush(); os.fsync(f.fileno())
        os.replace(name,path)
        fd=os.open(path.parent,os.O_DIRECTORY); os.fsync(fd); os.close(fd)
    finally:
        if os.path.exists(name): os.unlink(name)

def adopt(cfg):
    if os.geteuid()!=0: raise ValueError('Root required')
    dest=i.DEST; journal=dest/'adoption-pending.json'; local=dest/'installation-identity.json'
    if (dest/'maintenance-pending.json').exists(): raise ValueError('Maintenance recovery pending')
    inv=i.inventory(); binding=i.read_json(dest/'realm-binding.json')
    candidates=[r for r in inv['realms'] if r['verified'] and binding and all(binding.get(k)==r[k] for k in i.KEYS) and binding.get('port')==r['port'] and binding.get('worldconf')==r['worldconf']]
    if len(candidates)!=1: raise ValueError('Realm binding not verified')
    r=candidates[0]; db=r['database']; q=rd.ident(db)
    if cfg.get('confirmation')!='ADOPT '+db: raise ValueError('Confirmation must be ADOPT '+db)
    if (dest/'install-recovery.json').exists(): raise ValueError('Installation recovery pending')
    if r['installation_status']=='registered_local' and not journal.exists(): return {'message':'Already registered','identity':i.read_json(local)}
    if journal.is_symlink() or local.is_symlink(): raise ValueError('Unsafe identity path')
    if not journal.exists() and (r['installation_status']!='legacy_local' or os.path.lexists(local)): raise ValueError('Not an eligible legacy installation')
    for p in (dest,dest/'config.php',dest/'realm-binding.json',dest/'public/index.php'):
        if p.is_symlink() or p.stat().st_uid!=0 or p.stat().st_mode & 0o022: raise ValueError('Unsafe application path')
    php=(dest/'public/index.php').read_text()
    if 'dbname='+db+';' not in php or 'Publishing disabled in this installation candidate.' not in php: raise ValueError('Application database or publishing guard mismatch')
    grants=set(rd.sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines()); suffix=' TO `creationstudio`@`127.0.0.1`'
    if grants!={x+suffix for x in ('GRANT USAGE ON *.*','GRANT SELECT ON '+rd.ident(r['world'])+'.*','GRANT SELECT, INSERT, UPDATE, DELETE ON '+q+'.*')}: raise ValueError('Unexpected Studio account grants')
    if not i.TABLES.issubset(set(rd.sql('SHOW TABLES FROM '+q).splitlines())): raise ValueError('Missing Studio tables')
    for table,cols in {'audit':{'id','message','created'},'drafts':{'id','payload','status'},'placement_drafts':{'id','payload','guid'},'world_bosses':{'id','payload','guid','event_id'}}.items():
        actual={line.split('\t')[0] for line in rd.sql('SHOW COLUMNS FROM '+q+'.'+table).splitlines()}
        if not cols.issubset(actual): raise ValueError('Unexpected Studio schema')
    profile='complete' if (dest/'public/viewer/index.html').is_file() and (dest/'public/item-viewer/index.html').is_file() else 'maps' if (dest/'map-engine').is_dir() else 'standard'
    if journal.exists():
        pending=i.read_json(journal); meta=pending['identity']; backup=Path(pending['backup'])
        if not backup.is_dir() or backup.parent!=Path('/root') or not (backup/'studio.sql').stat().st_size: raise ValueError('Adoption backup missing')
        if any(meta.get(k)!=r[k] for k in i.KEYS) or meta.get('mysql_uuid')!=rd.sql('SELECT @@server_uuid') or meta.get('application_host')!=socket.gethostname(): raise ValueError('Pending identity mismatch')
    else:
        backup=Path(tempfile.mkdtemp(prefix='creationstudio-adoption-',dir='/root'))
        with (backup/'studio.sql').open('xb') as f:
            subprocess.run(['mysqldump','--protocol=SOCKET','-u','root','--single-transaction','--no-tablespaces','--databases',db],stdout=f,stderr=subprocess.PIPE,check=True); f.flush(); os.fsync(f.fileno())
        if not (backup/'studio.sql').stat().st_size: raise ValueError('Empty backup')
        for name in ('config.php','realm-binding.json'): shutil.copyfile(dest/name,backup/name); (backup/name).chmod(0o600)
        meta=i.make(r,profile,rd.sql); meta['version']='3.0.0-rc11-r5'; meta.pop('ai_revision',None); meta.pop('loot_revision',None); meta['adopted_at']=meta.pop('installed_at'); meta['installed_at']=None; meta['identity_revision']='rc11-r7'
        atomic(journal,{'identity':meta,'backup':str(backup)})
    tables=set(rd.sql('SHOW TABLES FROM '+q).splitlines())
    if 'studio_installation_identity' not in tables: rd.sql('CREATE TABLE '+q+'.studio_installation_identity (id TINYINT PRIMARY KEY, metadata JSON NOT NULL) ENGINE=InnoDB')
    raw=rd.sql('SELECT metadata FROM '+q+'.studio_installation_identity WHERE id=1')
    if not raw:
        if rd.sql('SELECT COUNT(*) FROM '+q+'.studio_installation_identity')!='0': raise ValueError('Unexpected identity rows')
        payload=json.dumps(meta,sort_keys=True).encode().hex(); rd.sql('INSERT INTO '+q+'.studio_installation_identity VALUES (1,CONVERT(0x'+payload+' USING utf8mb4))')
    elif json.loads(raw)!=meta: raise ValueError('Database identity conflict')
    if os.path.lexists(local) and i.read_json(local)!=meta: raise ValueError('Local identity conflict')
    atomic(local,meta)
    if i.read_json(local)!=json.loads(rd.sql('SELECT metadata FROM '+q+'.studio_installation_identity WHERE id=1')): raise ValueError('Identity verification failed')
    journal.unlink()
    return {'message':'Adoption complete. Backup: '+str(backup),'identity':meta}
