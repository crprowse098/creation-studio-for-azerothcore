# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import publishing
"""R9 reversible local detach; never deletes databases, accounts or shared assets."""
import os, socket, tempfile, shutil, subprocess
from pathlib import Path
import installation_identity as i
import maintenance as m
import realm_discovery as rd
from adoption import atomic

STATE=Path('/root/creationstudio-detached-r9.json')

def state():
    if not STATE.exists(): return None
    if STATE.is_symlink() or STATE.stat().st_uid or STATE.stat().st_mode & 0o077: raise ValueError('Unsafe detach journal')
    j=i.read_json(STATE)
    if not j: raise ValueError('Invalid detach journal')
    return j

def command(*args): m.s.run(list(args))

def verify(meta,binding):
    if meta['application_host']!=socket.gethostname() or meta['mysql_uuid']!=rd.sql('SELECT @@server_uuid'): raise ValueError('Host or MySQL identity mismatch')
    q=rd.ident(meta['database'])
    if __import__('json').loads(rd.sql(f'SELECT metadata FROM {q}.studio_installation_identity WHERE id=1'))!=meta: raise ValueError('Database identity mismatch')
    matches=[r for r in rd.discover() if r['verified'] and all(r.get(k)==binding.get(k)==meta.get(k) for k in i.KEYS) and r['port']==binding['port'] and r['worldconf']==binding['worldconf']]
    if len(matches)!=1: raise ValueError('Realm mapping mismatch')
    suffix=' TO `creationstudio`@`127.0.0.1`'
    publishing.verify(meta, rd.sql("SHOW GRANTS FOR 'creationstudio'@'127.0.0.1'").splitlines())

def units(meta):
    return ['creation-studio-monitor-sync.timer']+(['wotlk-viewer.service'] if meta['profile']=='complete' else [])

def detach(cfg):
    if os.geteuid()!=0: raise ValueError('Root required')
    op=cfg.get('operation'); j=state(); dest=i.DEST
    if op=='UNINSTALL':
        if j: raise ValueError('Detached installation already exists; use REINSTALL')
        meta=i.read_json(dest/'installation-identity.json'); binding=i.read_json(dest/'realm-binding.json')
        if not meta or not binding: raise ValueError('Registered local installation required')
        if cfg.get('confirmation')!='UNINSTALL '+meta['database']: raise ValueError('Incorrect confirmation')
        if any(os.path.lexists(dest/n) for n in ('maintenance-pending.json','adoption-pending.json','install-recovery.json','public.previous-r8','public.stage-r8')): raise ValueError('Pending maintenance exists')
        verify(meta,binding)
        for p in (dest,*dest.rglob('*')):
            if p.is_symlink() or p.stat().st_uid or p.stat().st_mode & 0o022 or not (p.is_file() or p.is_dir()): raise ValueError('Unsafe application path: '+str(p))
        m.health(meta['profile'])
        backup=Path(tempfile.mkdtemp(prefix='creationstudio-detach-',dir='/root'))
        with (backup/'studio.sql').open('xb') as f:
            os.fchmod(f.fileno(),0o600); m.s.run(['mysqldump','--protocol=SOCKET','-u','root','--single-transaction','--no-tablespaces','--databases',meta['database']],stdout=f); f.flush(); os.fsync(f.fileno())
        if not (backup/'studio.sql').stat().st_size: raise ValueError('Empty backup')
        # Same filesystem rename, no copy or deletion of application tree.
        parked=dest.parent/('creationstudio-detached-'+meta['installation_uuid'])
        if os.path.lexists(parked): raise ValueError('Detached path already exists')
        j=dict(meta=meta,binding=binding,backup=str(backup),phase='detaching'); atomic(STATE,j)
        try:
            command('a2disconf','creationstudio'); command('apache2ctl','configtest'); command('systemctl','reload','apache2')
            for u in units(meta): command('systemctl','disable','--now',u)
            command('systemctl','stop','creation-studio-monitor-sync.service')
            dest.rename(parked); j['phase']='detached'; atomic(STATE,j)
        except Exception as e: raise ValueError('Detach interrupted; use REINSTALL to recover: '+str(e)) from e
        return {'message':'Application detached. Database, account, service definitions and assets retained. Backup: '+str(backup)}
    if op!='REINSTALL' or not j: raise ValueError('No detached installation to reinstall')
    meta=j['meta']; binding=j['binding']; verify(meta,binding)
    if cfg.get('confirmation')!='REINSTALL '+meta['database']: raise ValueError('Incorrect confirmation')
    parked=dest.parent/('creationstudio-detached-'+meta['installation_uuid'])
    if dest.exists()==parked.exists(): raise ValueError('Ambiguous application paths; preserve journal')
    source=dest if dest.exists() else parked
    if source.is_symlink() or i.read_json(source/'installation-identity.json')!=meta or i.read_json(source/'realm-binding.json')!=binding: raise ValueError('Detached application identity mismatch')
    j['phase']='reattaching'; atomic(STATE,j)
    try:
        if source==parked: parked.rename(dest)
        command('a2enconf','creationstudio'); command('apache2ctl','configtest'); command('systemctl','reload','apache2')
        for u in units(meta): command('systemctl','enable','--now',u)
        command('systemctl','start','creation-studio-monitor-sync.service'); m.health(meta['profile'])
        STATE.unlink()
    except Exception as e: raise ValueError('Reinstall interrupted; retry REINSTALL: '+str(e)) from e
    return {'message':'Reinstall complete; original application and database retained.'}
