# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE.
"""Read-only, best-effort index of named spell references from local core scripts.

Only spell IDs and script identifiers are exported. This is not a C++ parser,
and does not establish which spells are actually cast or portable to SmartAI.
"""
import json
import os
import re
from pathlib import Path

# Preserve quoted strings for explicit CreatureScript registration aliases,
# but mask comments and all literals before scanning code/braces.
TOKEN = re.compile(r'//[^\n]*|/\*.*?\*/|"(?:\\.|[^"\\])*"|\'(?:\\.|[^\'\\])*\'', re.S)
CLASS = re.compile(r'\b(?:class|struct)\s+([A-Za-z_]\w*)\s*(?:final\s*)?(?::[^{};]+)?\{')
CONSTANT = re.compile(r'\b(SPELL_[A-Za-z_0-9]+)\s*=\s*(\d+)\s*[,;}]')
SPELL = re.compile(r'\bSPELL_[A-Za-z_0-9]+\b')
ALIAS = re.compile(r'\bCreatureScript\s*\(\s*"([A-Za-z_]\w*)"\s*\)')
MAX_FILE = 2_000_000
MAX_BYTES = 250_000_000
MAX_FILES = 12000

def scan(text):
    uncommented = TOKEN.sub(lambda m: ' '*len(m[0]) if m[0].startswith('/') else m[0], text)
    code = TOKEN.sub(lambda m: ' '*len(m[0]), text)
    constants = {}
    ambiguous = set()
    for name, number in CONSTANT.findall(code):
        value = int(number)
        if name in constants and constants[name] != value:
            ambiguous.add(name)
        constants[name] = value
    for name in ambiguous:
        constants.pop(name, None)
    # Precompute closing braces once; nested AI classes belong to their wrapper.
    stack, ends = [], {}
    for m in re.finditer(r'[{}]', code):
        if m[0] == '{':
            stack.append(m.start())
        elif stack:
            ends[stack.pop()] = m.start()
    scripts = {}
    for m in CLASS.finditer(code):
        start = m.end()-1
        end = ends.get(start)
        if end is None:
            continue
        name = m[1]
        fragment = code[start:end]
        ids = sorted({constants[s] for s in SPELL.findall(fragment) if s in constants and 0 < constants[s] <= 4294967295})
        if not ids:
            continue
        aliases = ALIAS.findall(uncommented[start:end])
        # Modern RegisterCreatureAI uses the type name; legacy wrappers often
        # register an explicit string. Avoid assigning nested helper aliases.
        for key in set([name, *aliases]):
            scripts.setdefault(key, set()).update(ids)
    return scripts

def build(core):
    scripts = {}
    collisions = set()
    root = Path(core)/'src/server/scripts'
    count = total = 0
    partial = False
    if not core or not root.is_dir() or root.is_symlink():
        return {'status':'unavailable','scripts':{}}
    for folder, dirs, files in os.walk(root, followlinks=False):
        dirs[:] = sorted(d for d in dirs if not (Path(folder)/d).is_symlink())
        for filename in sorted(files):
            if not filename.endswith('.cpp'):
                continue
            p = Path(folder)/filename
            if p.is_symlink():
                continue
            try:
                size = p.stat().st_size
                if not p.is_file() or size > MAX_FILE:
                    partial = True
                    continue
                if count >= MAX_FILES or total+size > MAX_BYTES:
                    return {'status':'partial','scripts':{k:sorted(v) for k,v in scripts.items() if k not in collisions}}
                count += 1
                total += size
                for key, ids in scan(p.read_text(errors='replace')).items():
                    if key in scripts:
                        collisions.add(key)
                    scripts.setdefault(key,set()).update(ids)
            except OSError:
                partial = True
    return {'status':'partial' if partial else ('indexed' if count else 'unavailable'),
            'scripts':{k:sorted(v) for k,v in scripts.items() if k not in collisions}}

def write_index(core, public, log=lambda _:None):
    # Generated data is disposable and may be rebuilt on repair. Never edit
    # the core source, game files, or database.
    try:
        data = build(core)
    except (OSError, ValueError, TypeError, RecursionError):
        data = {'status':'unavailable','scripts':{}}
    target = Path(public)/'creature-ability-index.json'
    target.write_text(json.dumps(data, separators=(',', ':'), sort_keys=True))
    log('Creature ability reference index: '+data['status']+'; '+str(len(data['scripts']))+' script names')
