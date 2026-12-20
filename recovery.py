# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Shared graphical and command-line recovery for RC2 extraction checkpoints."""
import json, os, fcntl
from contextlib import contextmanager
from pathlib import Path
import standalone as s

@contextmanager
def installation_lock():
    fd=os.open('/run/lock/creation-studio-install.lock',os.O_CREAT|os.O_RDWR|os.O_NOFOLLOW,0o600)
    try:
        try: fcntl.flock(fd,fcntl.LOCK_EX|fcntl.LOCK_NB)
        except BlockingIOError: raise ValueError('Another installation is running')
        # Keep lock alive in subprocesses if the installer is killed.
        old=s.run
        def locked_run(args,**kw):
            return old(args,pass_fds=(fd,),**kw)
        s.run=locked_run
        s.lock_fd=fd
        try: yield
        finally: s.run=old
    finally: os.close(fd)

def inspect():
    state=s.DEST/'install-recovery.json'
    if not state.exists(): return {'status':'none'}
    try:
        c=json.loads(state.read_text())
        if c['profile'] not in ('maps','complete'): raise ValueError('Invalid profile')
        for k in ('core','dbc','terrain','client'):
            if not Path(c[k]).is_absolute() or not Path(c[k]).is_dir(): raise ValueError('Missing '+k)
        if not (s.DEST/'config.php').is_file() or not (s.VIEW/'node_modules').is_dir(): raise ValueError('Missing installed prerequisites')
        if (s.DEST/'map-engine').exists():
            if not Path('/etc/apache2/conf-enabled/creationstudio.conf').exists(): raise ValueError('Later stage partially completed; manual diagnosis required')
            return {'status':'ready','stage':'HTTP verification','completed':None,'total':None}
        p=Path(str(s.ASSETS)+'.mpq-checkpoint.json')
        n=0; total=None
        if p.exists():
            d=json.loads(p.read_text()); n=d['completed']; total=len(json.loads(d['fingerprint']))
            if d['version']!=1 or d['out']!=str(s.ASSETS) or d['locale']!=c['locale'] or type(n)!=int or not 0<=n<=total or not s.ASSETS.is_dir(): raise ValueError('Invalid extraction checkpoint')
        elif s.ASSETS.exists() and any(s.ASSETS.iterdir()): raise ValueError('Assets exist without a checkpoint')
        return {'status':'ready','stage':'MPQ extraction','completed':n,'total':total}
    except (OSError,ValueError,KeyError,TypeError) as e: return {'status':'blocked','message':str(e)}

def resume(log):
    info=inspect()
    if info['status']!='ready': raise ValueError(info.get('message','No pending recovery'))
    state=s.DEST/'install-recovery.json'; c=json.loads(state.read_text())
    s.web_rule(c.get('webmode','local'),c.get('subnet',''))
    if info['stage']=='HTTP verification':
        for service in ['apache2','creation-studio-monitor-sync.timer']+(['wotlk-viewer.service'] if c['profile']=='complete' else []): s.run(['systemctl','is-active','--quiet',service])
        s.wait_http(log); state.unlink(); log('Deployment HTTP verification passed')
        access=s.completion_access(c.get('webmode','local'),c.get('subnet',''))
        log('Installation complete. '+s.completion_message(access)); return access
    log('Resuming installation from '+str(info['completed'])+' completed archives; preserving database and assets')
    return s.finish(*(Path(c[k]) for k in ('core','dbc','terrain','client')),c['locale'],True,c['profile']=='complete',log,c.get('webmode','local'),c.get('subnet',''))
