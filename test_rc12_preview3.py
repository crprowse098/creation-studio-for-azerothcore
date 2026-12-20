# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess, shutil
from pathlib import Path
import publishing as p
import installation_identity as i
class Preview3(unittest.TestCase):
 def test_previous_permissions(self):
  m=dict(world='sargon_acore_world',database='sargon_acore_creationstudio',version="3.0.0-rc12-preview4.4")
  self.assertEqual(p.expected(m),p.expected(dict(m,version='3.0.0-rc12-preview2.1')))
 def test_version(self):
  self.assertEqual(i.VERSION,p.VERSION)
  self.assertNotIn('2.5.0',Path('source/public/index.php').read_text())
  self.assertIn(i.VERSION,Path('installer/index.html').read_text())
 @unittest.skipUnless(shutil.which('php'),'PHP required')
 def test_health(self):
  code='''require 'source/public/combat.php'; $_POST=['health_mode'=>'multiplier','target_hp'=>'100','HealthModifier'=>'10']; if(csHealthMode()!=='multiplier'||csCombatNumber('HealthModifier',0.01,100000)!==10.0)exit(1); $_POST=['health_mode'=>'target','target_hp'=>'500000']; if(csHealthMode()!=='target'||csHealthMultiplier(50000,500000,1)!=10)exit(2); try{csHealthMultiplier(50000,100,1);exit(3);}catch(Exception $e){if(!str_contains($e->getMessage(),'0.002'))exit(4);} $_POST=['health_mode'=>'multiplier','target_hp'=>'']; if(csHealthMode()!=='multiplier')exit(5); try{csCombatNumber('respawn',10,100,true);exit(6);}catch(Exception $e){if(!str_contains($e->getMessage(),'respawn'))exit(7);}'''
  subprocess.run(['php','-r',code],check=True)
