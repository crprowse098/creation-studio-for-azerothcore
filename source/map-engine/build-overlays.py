#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import json,struct,os
from pathlib import Path
from PIL import Image
base=Path('/opt/creationstudio/map-engine'); assets=Path('/opt/wotlk-assets/enUS'); manifest=json.loads((base/'data/map-manifest.json').read_text())
def dbc(name):
 b=(assets/'DBFilesClient'/f'{name}.dbc').read_bytes(); magic,n,f,r,s=struct.unpack_from('<4s4I',b); assert magic==b'WDBC' and r==f*4 and len(b)==20+n*r+s
 strings=b[20+n*r:]; return [struct.unpack_from(f'<{f}I',b,20+i*r) for i in range(n)],lambda o:strings[o:strings.index(b'\0',o)].decode()
areas,_=dbc('WorldMapArea'); overlays,string=dbc('WorldMapOverlay'); assert all(len(r)==17 for r in overlays), 'Unexpected overlay layout'
ids={r[0]:str(r[2]) for r in areas}; root=assets/'Interface/WORLDMAP'; folders={p.name.casefold():p for p in root.iterdir() if p.is_dir()}; count=0; errors=0
for zone,m in manifest.items():
 canvas=Image.open(base/'maps'/m['image']).convert('RGBA'); folder=folders.get(m['texture'].casefold()); files={p.name.casefold():p for p in folder.iterdir() if p.is_file()} if folder else {}; applied=0
 for r in overlays:
  if ids.get(r[1])!=zone:continue
  try:
   name=string(r[8]); w,h,x,y=r[9:13]; x=struct.unpack('<i',struct.pack('<I',x))[0]; y=struct.unpack('<i',struct.pack('<I',y))[0]
   if not name or not w or not h:continue
   if w>2048 or h>2048:raise ValueError('Invalid dimensions')
   layer=Image.new('RGBA',(w,h)); cols=(w+255)//256; rows=(h+255)//256
   for j in range(rows):
    for i in range(cols):
     with Image.open(files[(name+str(j*cols+i+1)+'.blp').casefold()]) as tile:layer.paste(tile.convert('RGBA'),(i*256,j*256))
   canvas.alpha_composite(layer,(x,y)); applied+=1
  except Exception as e:errors+=1; print('SKIP',zone,r[0],e)
 out=base/'maps'/f'explored-{zone}.png'; canvas.convert('RGB').save(out); os.chown(out,0,__import__('grp').getgrnam('www-data').gr_gid); out.chmod(0o640); count+=applied; print(zone,m['texture'],applied)
print('Overlays applied:',count,'Skipped:',errors)
