# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Conservative reuse of checkpointed assets and generated map images."""
import json, hashlib, shutil, os, tempfile
from pathlib import Path

def asset_state_for(assets,client,locale):
    cp=Path(str(assets)+'.mpq-checkpoint.json')
    if not assets.exists() and not cp.exists(): return 'new'
    if assets.is_symlink() or not assets.is_dir() or cp.is_symlink(): raise ValueError('Invalid existing asset directory/checkpoint; preserve and inspect')
    if not cp.exists():
        if not any(assets.iterdir()): return 'new'
        raise ValueError('Existing assets have no extraction checkpoint; preserve them and use a fresh destination')
    try:
        d=json.loads(cp.read_text()); entries=json.loads(d['fingerprint']); n=d['completed']
        if d['version']!=1 or d['out']!=str(assets) or d['locale']!=locale or not entries or type(n)!=int or not 0<=n<=len(entries): raise ValueError()
        for name,folder,size,mtime in entries:
            p=Path(name); st=p.stat()
            if not p.is_relative_to(client/'Data') or st.st_size!=size or abs(st.st_mtime_ns/1e6-mtime)>0.01: raise ValueError()
        if n==len(entries):
            for p in (assets/locale/'DBFilesClient',assets/locale/'Interface'/'WORLDMAP'):
                if not p.is_dir() or not any(p.iterdir()): raise ValueError()
            return 'complete'
        return 'partial'
    except (OSError,ValueError,KeyError,TypeError): raise ValueError('Existing asset checkpoint is incompatible or incomplete; preserve files and inspect')

def map_key_for(assets,m,locale):
    d=json.loads(Path(str(assets)+'.mpq-checkpoint.json').read_text())
    h=hashlib.sha256((d['fingerprint']+locale).encode())
    for p in (m/'build-maps.py',m/'build-overlays.py',m/'data/zones.json'): h.update(p.read_bytes())
    return h.hexdigest()

def valid_map_cache(cache,key):
    try:
        if cache.is_symlink() or (cache/'key').read_text()!=key: return False
        manifest=json.loads((cache/'map-manifest.json').read_text())
        if not manifest: return False
        from PIL import Image
        for zone,v in manifest.items():
            for name in (v['image'],f'explored-{zone}.png'):
                if Path(name).name!=name: return False
                p=cache/'maps'/name
                if p.is_symlink(): return False
                with Image.open(p) as im:
                    if im.size!=(v['width'],v['height']): return False
                    im.verify()
        return True
    except (OSError,ValueError,KeyError,TypeError): return False

def save_map_cache(m,cache,key):
    # Never replace an existing cache automatically.
    if os.path.lexists(cache): return
    tmp=Path(tempfile.mkdtemp(prefix='.map-cache-',dir=cache.parent))
    try:
        shutil.copytree(m/'maps',tmp/'maps'); shutil.copyfile(m/'data/map-manifest.json',tmp/'map-manifest.json'); (tmp/'key').write_text(key)
        if valid_map_cache(tmp,key): tmp.rename(cache)
    finally:
        if tmp.exists(): shutil.rmtree(tmp)
