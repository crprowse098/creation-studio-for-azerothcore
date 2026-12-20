# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess, shutil
from pathlib import Path
import publishing, installation_identity
class ScaleRegression(unittest.TestCase):
 def test_read_and_failure(self):
  if not shutil.which('php'): self.skipTest('PHP unavailable')
  script='''function h($v){return (string)$v;} class Result {function fetchColumn(){return $GLOBALS['value'];}} function q($sql,$args){if(strpos($sql,'DisplayScale')===false)throw new Exception('Wrong query');if($GLOBALS['value']==='error')throw new Exception('Missing column');return new Result();} require 'source/public/worldboss.php'; foreach([2.4,false,'error',0] as $value){$actual=wbCurrentScale(900000,[]);if($value===2.4 ? $actual!==2.4 : $actual!==null)exit(1);} if(wbScaleLabel(null)!=='Unavailable'||wbScaleLabel(2.4)!=='2.4×')exit(2);'''
  subprocess.run(['php','-r',script],check=True)
 def test_write_paths(self):
  s=Path('source/public/worldboss.php').read_text()
  self.assertNotIn('SELECT scale FROM',s)
  for x in ["unset($c['scale'])", "unset($update['unit_class'],$update['exp'],$update['scale'])", "UPDATE acore_world.creature_template_model SET DisplayScale=? WHERE CreatureID=?", "wbApplyScale($id,$c['scale'])", 'wbScaleLabel($b[', 'Edit boss', 'Technical details']:
   self.assertIn(x,s)
  self.assertEqual(s.count("$m['DisplayScale']=$p['combat']['scale']"),2)
 def test_previous_release(self):
  self.assertEqual(publishing.VERSION,installation_identity.VERSION)
  self.assertIn('3.0.0-rc12-preview4.3',publishing.WRITE_VERSIONS)
