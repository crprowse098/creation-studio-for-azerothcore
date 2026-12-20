#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import struct,json,os,tempfile
from pathlib import Path
base=Path('/root/azerothcore-wotlk/env/dist/bin/dbc')
parents={}
areaMaps={}
def read(name,col):
 b=(base/(name+'.dbc')).read_bytes(); magic,n,f,r,s=struct.unpack_from('<4s4I',b)
 if magic!=b'WDBC' or r!=f*4 or col>=f or len(b)!=20+n*r+s: raise ValueError('Unexpected DBC layout: '+name)
 strings=b[20+n*r:]; result=[]
 for i in range(n):
  row=struct.unpack_from('<'+str(f)+'I',b,20+i*r); off=row[col]
  if off>=s: raise ValueError('Invalid string offset: '+name)
  end=strings.find(b'\0',off)
  if end<0: raise ValueError('Invalid string: '+name)
  label=strings[off:end].decode('utf-8',errors='replace')
  if name=='AreaTable':
   parents[row[0]]=row[2]
   areaMaps[row[0]]=row[1]
  if label: result.append((row[0],label))
 return result
areas=read('AreaTable',11); sorts=read('QuestSort',1); maps=read('Map',5)
if not areas or not maps or not sorts: raise ValueError('Missing English reference names')
zones=[{'id':i,'name':n} for i,n in areas if 0<i<=32767]+[{'id':-i,'name':n+' (category)'} for i,n in sorts if 0<i<=32768]
path='/opt/creationstudio/locations.json'
fd,tmp=tempfile.mkstemp(dir='/opt/creationstudio');
with os.fdopen(fd,'w') as out: json.dump({'zones':sorted(zones,key=lambda z:z['name'].lower()),'maps':dict(maps),'parents':parents,'areaMaps':areaMaps},out,ensure_ascii=False)
os.chmod(tmp,0o644);os.replace(tmp,path)
print(f'Imported {len(zones)} zones/categories and {len(maps)} maps into {path}')
