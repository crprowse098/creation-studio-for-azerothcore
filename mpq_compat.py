# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Plan and create relative case-compatibility links without changing originals."""
import os, re, json
from pathlib import Path

def prepare(client, locale, log, manifest, dry_run=False):
    data = client / 'Data'
    if not re.fullmatch('[A-Za-z]{4}', locale): raise ValueError('Invalid locale')
    plans = []
    for directory, required in [(data, ['common.MPQ','common-2.MPQ','expansion.MPQ','lichking.MPQ','patch.MPQ']), (data/locale, [f'locale-{locale}.MPQ'])]:
        groups = {}
        for p in directory.iterdir():
            if p.name.startswith('._') or not p.name.lower().endswith('.mpq'): continue
            if not p.is_file(): raise ValueError(f'Invalid MPQ: {p}')
            groups.setdefault(p.name.lower(), []).append(p)
        for name in required:
            if name.lower() not in groups: raise ValueError(f'Missing required MPQ: {directory/name}')
        for key, paths in sorted(groups.items()):
            if len({(p.stat().st_dev,p.stat().st_ino) for p in paths}) != 1: raise ValueError(f'Ambiguous MPQ names: {paths}')
            target = next((p for p in paths if not p.is_symlink()), paths[0])
            with target.open('rb') as f:
                if not f.read(4): raise ValueError(f'Empty MPQ: {target}')
            stem = key[:-4]
            if directory != data: stem = re.sub(r'(?<=-)'+locale.lower()+r'(?=-|$)', locale, stem)
            canonical = directory/(stem+'.MPQ')
            if not os.path.lexists(canonical): plans.append((canonical,target))
    if dry_run: return
    prior=json.loads(manifest.read_text()) if manifest.exists() else []
    created=[]
    try:
        for link,target in plans:
            link.symlink_to(target.name); created.append((link,target)); log(f'MPQ compatibility: {link} -> {target.name}')
        manifest.write_text(json.dumps(prior+[{'link':str(l),'target':t.name} for l,t in created],indent=2)+'\n')
    except BaseException:
        for link,target in reversed(created):
            if link.is_symlink() and os.readlink(link)==target.name: link.unlink()
        raise
    log(f'MPQ filename preflight passed; {len(created)} compatibility links created')
