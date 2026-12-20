# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,tempfile,json
from pathlib import Path
from unittest.mock import patch
import recovery as r
class RecoveryTest(unittest.TestCase):
 def test_resume(self):
  with tempfile.TemporaryDirectory() as tmp:
   p=Path(tmp); dest=p/'app'; dest.mkdir(); view=p/'view'; (view/'node_modules').mkdir(parents=True); assets=p/'assets'; assets.mkdir(); (dest/'config.php').touch()
   with patch.multiple(r.s,DEST=dest,VIEW=view,ASSETS=assets),patch.object(r.s,'finish') as finish:
    self.assertEqual(r.inspect()['status'],'none')
    (dest/'install-recovery.json').write_text(json.dumps(dict(core=tmp,dbc=tmp,terrain=tmp,client=tmp,locale='enUS',profile='complete')))
    cp=Path(str(assets)+'.mpq-checkpoint.json'); d=dict(version=1,out=str(assets),locale='enUS',completed=5,fingerprint=json.dumps([[]]*31)); cp.write_text(json.dumps(d))
    self.assertEqual(r.inspect()['completed'],5); r.resume(lambda m:None); finish.assert_called_once()
    d['completed']=32; cp.write_text(json.dumps(d)); self.assertEqual(r.inspect()['status'],'blocked')
if __name__=='__main__': unittest.main()
