# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Explicit, conservative cleanup of pre-database installation leftovers."""
import os, time, subprocess
from pathlib import Path
import installation_identity as identity
import realm_discovery as rd
import lifecycle, detach, recovery
VIEW=Path('/opt/creation-studio-viewer')

def eligible(inv):
    return (not inv['local_application'] and not inv['adoption_pending'] and not inv['maintenance_pending']
            and bool(inv['realms']) and all(r['verified'] and not r['existing_candidate'] for r in inv['realms'])
            and set(inv['leftovers']) <= {str(VIEW)} and bool(inv['leftovers'] or inv['studio_account']))

def cleanup(cfg):
    inv=identity.inventory()
    life=lifecycle.status()
    if not eligible(inv) or any(life.values()) or detach.state() or recovery.inspect()['status']!='none':
        raise ValueError('Unsafe recovery state; no cleanup performed')
    if cfg.get('confirmation')!='RECOVER FAILED INSTALL': raise ValueError('Confirmation required')
    if rd.sql("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE '%creationstudio%' OR SCHEMA_NAME LIKE '%questcreator%'"):
        raise ValueError('Studio database exists; manual diagnosis required')
    accounts=rd.sql("SELECT Host FROM mysql.user WHERE User='creationstudio'").splitlines()
    if accounts not in ([],['127.0.0.1']): raise ValueError('Unexpected Studio accounts; manual diagnosis required')
    if accounts and cfg.get('remove_account') is not True: raise ValueError('Explicit account removal approval required')
    if accounts and rd.sql("SELECT ID FROM information_schema.PROCESSLIST WHERE USER='creationstudio'"):
        raise ValueError('Studio account has active connections')
    if os.path.lexists(VIEW):
        if VIEW.is_symlink() or not VIEW.is_dir(): raise ValueError('Unexpected viewer path')
        if cfg.get('archive_viewer') is not True: raise ValueError('Explicit viewer archive approval required')
        for p in Path('/proc').iterdir():
            if not p.name.isdigit(): continue
            try:
                cwd=os.readlink(p/'cwd'); cmd=(p/'cmdline').read_bytes()
                if cwd==str(VIEW) or cwd.startswith(str(VIEW)+'/') or str(VIEW).encode() in cmd:
                    raise ValueError('Viewer directory in use; stop viewer first')
            except (FileNotFoundError,ProcessLookupError): pass
        dest=VIEW.with_name(VIEW.name+'-backup-'+time.strftime('%Y%m%d-%H%M%S'))
        if os.path.lexists(dest): raise ValueError('Archive already exists')
        VIEW.rename(dest)
    else: dest=None
    if accounts: rd.sql("DROP USER 'creationstudio'@'127.0.0.1'")
    return {'message':'Recovery cleanup complete. Viewer archive: '+str(dest or 'not needed')}
