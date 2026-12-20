#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import struct,json,os,tempfile
from pathlib import Path
p=Path('/root/azerothcore-wotlk/env/dist/bin/dbc/FactionTemplate.dbc')
b=p.read_bytes(); magic,n,f,r,s=struct.unpack_from('<4s4I',b)
if magic!=b'WDBC' or f!=14 or r!=56 or len(b)!=20+n*r+s: raise ValueError('Unexpected FactionTemplate.dbc layout')
rows={}
for i in range(n):
    a=struct.unpack_from('<14I',b,20+i*r)
    rows[a[0]]=[a[3],a[4],a[5]]
fd,tmp=tempfile.mkstemp(dir='/opt/creationstudio')
with os.fdopen(fd,'w') as out: json.dump(rows,out)
os.chmod(tmp,0o644);os.replace(tmp,'/opt/creationstudio/faction-flags.json')
print(f'Imported {len(rows)} faction templates')
