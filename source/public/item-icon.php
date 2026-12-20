<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// Read-only preview from existing extracted client assets. Never modifies assets.
if(!function_exists('q')){http_response_code(403);exit;}
function icIcon(){
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 $id=filter_var($_GET['ic_icon']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
 if(!$id){http_response_code(404);exit;}
 session_write_close();
 $code=<<<'PY'
import sys,struct,re,io
from pathlib import Path
from PIL import Image
id=int(sys.argv[1]); root=Path('/opt/wotlk-assets')
def child(p,n):
    if not p.is_dir(): return None
    return next((x for x in p.iterdir() if x.name.casefold()==n.casefold()),None)
for locale in sorted(root.glob('*')):
    dbc=child(locale,'DBFilesClient'); interface=child(locale,'Interface')
    if not dbc or not interface: continue
    table=child(dbc,'ItemDisplayInfo.dbc'); icons=child(interface,'Icons')
    if not table or not icons: continue
    try:
        data=table.read_bytes(); magic,count,fields,size,strings=struct.unpack_from('<4s4I',data)
        if magic!=b'WDBC' or fields!=25 or size!=100 or len(data)!=20+count*size+strings: continue
        start=20+count*size
        for pos in range(20,start,size):
            if struct.unpack_from('<I',data,pos)[0]!=id: continue
            off=struct.unpack_from('<I',data,pos+20)[0]
            if not 0<off<strings: break
            name=data[start+off:].split(b'\0',1)[0].decode('ascii')
            if not re.fullmatch(r'[A-Za-z0-9_-]+',name): break
            icon=child(icons,name+'.blp')
            if not icon: break
            with Image.open(icon) as im:
                im.thumbnail((128,128)); out=io.BytesIO(); im.convert('RGBA').save(out,format='PNG'); sys.stdout.buffer.write(out.getvalue())
            sys.exit(0)
    except (OSError,ValueError,struct.error): continue
sys.exit(1)
PY;
 $proc=proc_open(['/usr/bin/python3','-c',$code,(string)$id],[0=>['pipe','r'],1=>['pipe','w'],2=>['file','/dev/null','a']],$pipes);
 if(!is_resource($proc)){http_response_code(404);exit;}
 fclose($pipes[0]);$png=stream_get_contents($pipes[1],262144);fclose($pipes[1]);$status=proc_close($proc);
 if($status!==0||!str_starts_with($png,"\x89PNG\r\n\x1a\n")){http_response_code(404);exit;}
 header('Content-Type: image/png');header('Cache-Control: private, max-age=3600');header('X-Content-Type-Options: nosniff');echo $png;exit;
}
