# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess, shutil
from pathlib import Path
import publishing, installation_identity
class ScaleTests(unittest.TestCase):
 def test_scale_validation(self):
  if not shutil.which('php'): self.skipTest('PHP unavailable')
  script='''function q(){} require 'source/public/worldboss.php'; foreach([0.1,1,2.4,10] as $v){if(wbScale($v)!==(float)$v)exit(1);} foreach([0,-1,10.1,'',null,[], 'NaN','1e999'] as $v){try{wbScale($v);exit(2);}catch(Exception $e){}}'''
  subprocess.run(['php','-r',script],check=True)
 def test_scale_paths(self):
  s=Path('source/public/worldboss.php').read_text()
  for fragment in ["'scale'=>wbScale($_POST['scale']??null)","$p['combat']['scale']=wbScale($p['combat']['scale']??1)","wbCurrentScale($r['id'],$c)","wbCurrentScale($copy['id'],$c)", 'name="scale"', 'Model scale</small>']:
   self.assertIn(fragment,s)
 def test_versions(self):
  self.assertEqual(publishing.VERSION,installation_identity.VERSION)
  self.assertIn('3.0.0-rc12-preview4.2',publishing.WRITE_VERSIONS)
