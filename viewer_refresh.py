# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE.
"""Verified local browser bundle deployment; never touches the viewer service or game assets."""
from pathlib import Path
import hashlib
import json
import shutil

def validate_bundle(base):
    bundle=Path(base)/'viewer-preview-dist'
    manifest_path=Path(base)/'viewer-preview-manifest.json'
    if bundle.is_symlink() or not bundle.is_dir() or manifest_path.is_symlink() or not manifest_path.is_file():
        raise ValueError('Missing bundled creature viewer')
    expected=json.loads(manifest_path.read_text())
    if not isinstance(expected,dict) or 'index.html' not in expected or not any(n.endswith('.js') for n in expected):
        raise ValueError('Invalid creature viewer manifest')
    actual={}
    for p in bundle.rglob('*'):
        if p.is_symlink() or not (p.is_dir() or p.is_file()):
            raise ValueError('Unsafe viewer bundle path')
        if p.is_file():
            name=p.relative_to(bundle).as_posix()
            if p.suffix not in ('.html','.js','.css'):
                raise ValueError('Unexpected viewer bundle content: '+name)
            actual[name]=hashlib.sha256(p.read_bytes()).hexdigest()
    if actual!=expected:
        raise ValueError('Creature viewer bundle failed integrity verification')
    return bundle

def install_bundle(base,stage):
    bundle=validate_bundle(base)
    target=Path(stage)/'viewer'
    if target.is_symlink() or (target.exists() and not target.is_dir()):
        raise ValueError('Unsafe staged viewer')
    if target.exists(): shutil.rmtree(target)
    shutil.copytree(bundle,target)

def restore_bundles(saved,stage):
    """Actual rollback must restore the matching viewer and API from the same backup."""
    for name in ('viewer','item-viewer'):
        source=Path(saved)/name; target=Path(stage)/name
        if source.is_symlink() or not (source/'index.html').is_file():
            raise ValueError('Missing saved browser bundle: '+name)
        if target.is_symlink(): raise ValueError('Unsafe staged browser bundle')
        if target.exists(): shutil.rmtree(target)
        shutil.copytree(source,target)
