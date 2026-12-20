# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,tempfile,json
from pathlib import Path
from asset_reuse import asset_state_for,valid_map_cache,save_map_cache
class ReuseTest(unittest.TestCase):
 def test_states(self):
  with tempfile.TemporaryDirectory() as t:
   p=Path(t); a=p/'assets'; c=p/'client'; (c/'Data').mkdir(parents=True); f=c/'Data/common.MPQ'; f.write_bytes(b'MPQ'); cp=Path(str(a)+'.mpq-checkpoint.json')
   self.assertEqual(asset_state_for(a,c,'enUS'),'new'); a.mkdir(); (a/'junk').touch()
   with self.assertRaises(ValueError): asset_state_for(a,c,'enUS')
   d=dict(version=1,out=str(a),locale='enUS',completed=0,fingerprint=json.dumps([[str(f),'',3,f.stat().st_mtime_ns/1e6]])); cp.write_text(json.dumps(d)); self.assertEqual(asset_state_for(a,c,'enUS'),'partial')
   for name in ('DBFilesClient','Interface/WORLDMAP'):
    q=a/'enUS'/name; q.mkdir(parents=True); (q/'sample').touch()
   d['completed']=1; cp.write_text(json.dumps(d)); self.assertEqual(asset_state_for(a,c,'enUS'),'complete'); f.write_bytes(b'changed')
   with self.assertRaises(ValueError): asset_state_for(a,c,'enUS')
 def test_map_cache(self):
  from PIL import Image
  with tempfile.TemporaryDirectory() as t:
   p=Path(t); m=p/'m'; (m/'maps').mkdir(parents=True); (m/'data').mkdir(); cache=p/'cache'
   (m/'data/map-manifest.json').write_text(json.dumps({'1':dict(image='one.png',width=2,height=2)}))
   for n in ('one.png','explored-1.png'): Image.new('RGB',(2,2)).save(m/'maps'/n)
   save_map_cache(m,cache,'key'); self.assertTrue(valid_map_cache(cache,'key')); self.assertFalse(valid_map_cache(cache,'other')); (cache/'maps/one.png').write_bytes(b'bad'); self.assertFalse(valid_map_cache(cache,'key'))
