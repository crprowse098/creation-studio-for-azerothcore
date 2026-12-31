#!/usr/bin/env python3
# Creation Studio: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see NOTICE.
"""Index only local, existing WotLK assets. No client writes or network requests."""
from contextlib import closing, contextmanager
import hashlib
import io
import json
import math
import os
from pathlib import Path
import re
import sqlite3
import struct
import sys
import tempfile

SCHEMA = {'ItemDisplayInfo': 25, 'Spell': 234, 'SpellIcon': 2,
          'SpellCastTimes': 4, 'SpellDuration': 4, 'SpellRange': 40,
          'SpellItemEnchantment': 38, 'GemProperties': 5}
BASE = Path(__file__).resolve().parent
LIMIT = 200


def children(parent, name):
    try:
        return sorted((p for p in parent.iterdir() if p.name.casefold() == name.casefold()),
                      key=lambda p: (p.name != name, p.name))
    except OSError:
        return []


def inside(path, root):
    try:
        return path.resolve(strict=True).is_relative_to(root.resolve(strict=True))
    except (OSError, RuntimeError):
        return False


def dbc(path, fields):
    with path.open('rb') as f:
        header = f.read(20)
        if len(header) != 20:
            raise ValueError('Truncated DBC')
        magic, count, cols, size, strings = struct.unpack('<4s4I', header)
        if (magic != b'WDBC' or cols != fields or size != fields * 4
                or count > 250000 or strings > 64_000_000
                or path.stat().st_size != 20 + count * size + strings):
            raise ValueError('Unsupported DBC layout')
        data = f.read()
    end = count * size
    if len(data) != end + strings:
        raise ValueError('Truncated DBC')
    return struct.iter_unpack('<' + 'I' * fields, memoryview(data)[:end]), data[end:]


def string(pool, off):
    if not 0 < off < len(pool):
        return ''
    end = pool.find(b'\0', off, min(len(pool), off + 16385))
    return pool[off:end].decode('utf-8', 'replace') if end >= 0 else ''


def icon_key(value):
    name = value.replace('\\', '/').split('/')[-1]
    if name.lower().endswith('.blp'):
        name = name[:-4]
    return name.casefold() if re.fullmatch(r'[A-Za-z0-9_-]{1,160}', name) else ''


def signed(n):
    return n if n < 2**31 else n - 2**32


def floating(n):
    return struct.unpack('<f', struct.pack('<I', n))[0]


def seconds(ms):
    return f'{ms / 1000:g} sec'


def spell_details(r, pool, cast, duration, ranges):
    def localized(start):
        return next((s for off in r[start:start + 16] if (s := string(pool, off))), '')
    name, desc, aura = localized(136), localized(170), localized(187)
    c = cast.get(r[28])
    d = duration.get(r[40])
    rg = ranges.get(r[46])
    stats = {}
    if c:
        stats['Cast time'] = ('Instant' if c[1] == 0 else seconds(signed(c[1]))) if not c[2] else 'Level-dependent (base ' + seconds(signed(c[1])) + ')'
    if r[29] or r[30]:
        stats['Cooldown'] = ', '.join(v for v in [seconds(r[29]) if r[29] else '', 'category ' + seconds(r[30]) if r[30] else ''] if v)
    if d:
        base, scaling, maximum = map(signed, d[1:4])
        if base == -1:
            stats['Duration'] = 'Indefinite'
        elif base >= 0:
            stats['Duration'] = seconds(base) if scaling == 0 else 'Level-dependent (base ' + seconds(base) + ')'
    if rg:
        vals = [floating(x) for x in rg[1:5]]
        if all(math.isfinite(x) and 0 <= x <= 100000 for x in vals):
            a, b, cmax, dmax = vals
            if (a, cmax) == (b, dmax):
                stats['Range'] = f'{a:g}–{cmax:g} yd'
            else:
                stats['Range'] = f'Hostile {a:g}–{cmax:g} yd; friendly {b:g}–{dmax:g} yd'
    powers = {0:'mana', 1:'rage (raw units)', 2:'focus', 3:'energy', 4:'happiness', 5:'runes', 6:'runic power (raw units)', -2:'health'}
    power = powers.get(signed(r[41]), 'resource type ' + str(signed(r[41])))
    cost = []
    if r[42]: cost.append(str(r[42]) + ' ' + power)
    if r[43]: cost.append(str(r[43]) + ' per level')
    if r[44]: cost.append(str(r[44]) + ' per sec')
    if r[45]: cost.append(str(r[45]) + ' per sec per level')
    if r[204]: cost.append(str(r[204]) + '% base ' + power)
    if r[226]: cost.append('Rune cost profile #' + str(r[226]))
    stats['Resource cost'] = ', '.join(cost) if cost else 'None listed'
    # Limited fixed-value substitutions. Preserve complex expressions or scaling.
    def substitute(text):
        if not text or any(x in text for x in ('${', '$?', '$<', '$*', '$/')) or r[232]:
            return text
        def replace(m):
            tok = m.group(1)
            if tok == 'd' and d and signed(d[1]) >= 0 and d[2] == 0:
                return seconds(d[1])
            if tok.startswith('t') and r[98 + int(tok[1]) - 1]:
                return f'{r[98 + int(tok[1]) - 1] / 1000:g}'
            if tok.startswith('s'):
                i = int(tok[1]) - 1
                if r[71+i] and r[74+i] in (0, 1) and floating(r[77+i]) == 0 and floating(r[119+i]) == 0:
                    return str(signed(r[80+i]) + r[74+i])
            return m.group(0)
        return re.sub(r'\$(d|[st][123])(?![A-Za-z0-9])', replace, text)
    desc, aura = substitute(desc), substitute(aura)
    return {'name':name, 'description':desc, 'aura':aura, 'stats':stats,
            'unresolved':bool(re.search(r'\$[A-Za-z0-9?{<*/]', desc + aura))}


def build(root, locale, server, dest):
    root, server, dest = map(Path, (root, server, dest))
    locations = []
    for loc in (locale, 'enUS'):
        for p in children(root, loc):
            if inside(p, root) and p not in locations:
                locations.append(p)
    locations.append(root)
    folders = [d for p in locations for d in children(p, 'DBFilesClient') if inside(d, root)]
    def table(name, prefer_server=False):
        dirs = ([server] + folders) if prefer_server else (folders + [server])
        for directory in dirs:
            for path in children(directory, name + '.dbc'):
                if not inside(path, server if directory == server else root):
                    continue
                try:
                    return dbc(path, SCHEMA[name]), 'server DBC' if directory == server else 'extracted client DBC'
                except (OSError, ValueError, struct.error):
                    continue
        return (iter(()), b''), 'unavailable'
    dest.parent.mkdir(parents=True, exist_ok=True)
    fd, tmp = tempfile.mkstemp(prefix='.asset-preview-', dir=dest.parent)
    os.close(fd)
    try:
        with closing(sqlite3.connect(tmp)) as conn, conn:
            conn.executescript('CREATE TABLE items(id INTEGER PRIMARY KEY, icon TEXT); CREATE TABLE spells(id INTEGER PRIMARY KEY, icon TEXT, details TEXT); CREATE TABLE textures(icon TEXT,path TEXT,priority INTEGER,PRIMARY KEY(icon,path)); CREATE TABLE enchantments(id INTEGER PRIMARY KEY, name TEXT); CREATE TABLE gems(id INTEGER PRIMARY KEY, enchant INTEGER, color INTEGER);')
            priority = 0
            seen_dirs = set()
            for p in locations:
                for interface in children(p, 'Interface'):
                    for icons in children(interface, 'Icons'):
                        if not inside(icons, root) or icons.resolve() in seen_dirs:
                            continue
                        seen_dirs.add(icons.resolve())
                        try:
                            for item in sorted(icons.iterdir()):
                                if item.suffix.lower() != '.blp' or not inside(item, root) or not item.is_file():
                                    continue
                                key = icon_key(item.name)
                                if key:
                                    conn.execute('INSERT OR IGNORE INTO textures VALUES(?,?,?)', (key,str(item.resolve()),priority))
                        except OSError:
                            pass
                        priority += 1
            (records,pool),_ = table('ItemDisplayInfo')
            conn.executemany('INSERT OR IGNORE INTO items VALUES(?,?)', ((r[0],icon_key(string(pool,r[5]))) for r in records if r[0]))
            (records,pool),_ = table('SpellIcon')
            iconmap = {r[0]:icon_key(string(pool,r[1])) for r in records}
            # The localized client spell table is for display only; runtime validation stays server-side.
            (records,pool),source = table('Spell')
            def lookup(name):
                (rs,_),_ = table(name, prefer_server=(source == 'server DBC'))
                return {r[0]:r for r in rs}
            cast,duration,ranges = (lookup(n) for n in ('SpellCastTimes','SpellDuration','SpellRange'))
            def spellrows():
                for r in records:
                    if not r[0]:
                        continue
                    detail = spell_details(r,pool,cast,duration,ranges)
                    detail['source'] = source
                    yield r[0],iconmap.get(r[133],''),json.dumps(detail,ensure_ascii=False,separators=(',',':'))
            conn.executemany('INSERT OR IGNORE INTO spells VALUES(?,?,?)',spellrows())
            # Verified 3.3.5a DBC schemas. Missing or incompatible tables remain empty.
            (records,pool),_ = table('SpellItemEnchantment')
            conn.executemany('INSERT OR IGNORE INTO enchantments VALUES(?,?)',
                ((r[0],next((v for off in r[14:30] if (v:=string(pool,off))),'')) for r in records if r[0]))
            (records,_),_ = table('GemProperties')
            conn.executemany('INSERT OR IGNORE INTO gems VALUES(?,?,?)',
                ((r[0],r[1],r[4]) for r in records if r[0]))
            counts = {t:conn.execute('SELECT count(*) FROM '+t).fetchone()[0] for t in ('items','spells','textures')}
        os.replace(tmp,dest)
        return counts
    finally:
        Path(tmp).unlink(missing_ok=True)


@contextmanager
def open_index(path):
    with closing(sqlite3.connect(Path(path).resolve().as_uri() + '?mode=ro', uri=True)) as conn:
        yield conn


def details(conn, ids):
    out = {}
    for id in ids[:LIMIT]:
        row = conn.execute('SELECT details, EXISTS(SELECT 1 FROM textures t WHERE t.icon=s.icon) FROM spells s WHERE id=?',(id,)).fetchone()
        if row:
            out[str(id)] = json.loads(row[0])
            out[str(id)]['icon'] = bool(row[1])
    return out


def item_effects(conn, gem, bonus):
    # Older index files can still serve basic item tooltips.
    try:
        row = conn.execute('SELECT g.color,e.name FROM gems g LEFT JOIN enchantments e ON e.id=g.enchant WHERE g.id=?',(gem,)).fetchone()
        enchant = conn.execute('SELECT name FROM enchantments WHERE id=?',(bonus,)).fetchone()
    except sqlite3.OperationalError:
        return {}
    return {'gem_color':row[0] if row else None, 'gem_effect':row[1] if row else None,
            'socket_bonus':enchant[0] if enchant else None}


def png(conn, kind, id, root, cache):
    from PIL import Image
    table = {'item':'items','spell':'spells'}[kind]
    rows = conn.execute('SELECT t.path FROM '+table+' s JOIN textures t ON t.icon=s.icon WHERE s.id=? ORDER BY t.priority,t.path',(id,))
    for (path,) in rows:
        icon = Path(path)
        if not inside(icon, Path(root)):
            continue
        try:
            st = icon.stat()
            if st.st_size > 16_000_000: continue
            key = hashlib.sha256(f'v1:{icon}:{st.st_mtime_ns}:{st.st_size}'.encode()).hexdigest()
            target = Path(cache)/(key+'.png')
            if target.is_file() and not target.is_symlink() and target.stat().st_size <= 262144:
                data = target.read_bytes()
                if data.startswith(b'\x89PNG\r\n\x1a\n'):
                    return data
            with Image.open(icon) as im:
                if im.width > 4096 or im.height > 4096: continue
                im.thumbnail((128,128))
                buf = io.BytesIO()
                im.convert('RGBA').save(buf,format='PNG')
            data = buf.getvalue()
            if len(data) > 262144: continue
            try:
                with tempfile.NamedTemporaryFile(dir=cache,prefix='.icon-',delete=False) as f:
                    tmp = f.name
                    f.write(data)
                try:
                    os.replace(tmp,target)
                finally:
                    Path(tmp).unlink(missing_ok=True)
            except OSError:
                pass
            return data
        except (OSError, ValueError, SyntaxError, struct.error, IndexError, OverflowError, Image.DecompressionBombError):
            continue
    return None


def main(args):
    if len(args)==5 and args[0]=='build':
        if not re.fullmatch('[A-Za-z]{4}',args[2]): raise ValueError('Invalid locale')
        print(json.dumps(build(*args[1:])))
        return 0
    with open_index(BASE/'asset-preview.sqlite') as conn:
        if len(args)==2 and args[0]=='details':
            values = args[1].split(',')
            if len(values)>LIMIT or not all(re.fullmatch(r'[0-9]{1,10}',v) and 0<int(v)<=2147483647 for v in values):
                return 1
            print(json.dumps(details(conn,[int(v) for v in values]),ensure_ascii=False))
            return 0
        if len(args)==3 and args[0]=='item-effects' and all(re.fullmatch(r'[0-9]{1,10}',v) and int(v)<=2147483647 for v in args[1:]):
            print(json.dumps(item_effects(conn,int(args[1]),int(args[2])),ensure_ascii=False))
            return 0
        if len(args)==3 and args[0]=='icon' and args[1] in ('item','spell') and re.fullmatch(r'[0-9]{1,10}',args[2]) and 0<int(args[2])<=2147483647:
            data = png(conn,args[1],int(args[2]),'/opt/wotlk-assets',BASE/'icon-cache')
            if data:
                sys.stdout.buffer.write(data)
                return 0
    return 1


if __name__=='__main__':
    try:
        sys.exit(main(sys.argv[1:]))
    except (OSError,ValueError,sqlite3.Error,struct.error,ImportError) as e:
        print(str(e),file=sys.stderr)
        sys.exit(1)
