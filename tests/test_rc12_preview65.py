# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess
from pathlib import Path
import release,publishing
class Preview65(unittest.TestCase):
 def test_upgrade(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.0.0-rc12-preview6.4')
  self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version='3.0.0')))
  self.assertEqual(len(publishing.expected(m)),20)
 def test_schema_and_pending(self):
  if not __import__('shutil').which('php'): self.skipTest('PHP CLI unavailable')
  code='''function q($sql){return new class{function fetchAll($mode){return ['entry','name','displayid','InventoryType','stat_type1','stat_value1'];}};} require 'source/public/item-creator.php'; $f=icFields(); if(isset($f['StatsCount'])||isset($f['armor'])||!isset($f['stat_value1']))exit(1); if(icPendingChanges(['changes'=>['name'=>'New','StatsCount'=>1]])!==['name'=>'New'])exit(2); try{icPendingChanges(['changes'=>['entry'=>2]]);exit(3);}catch(Exception $e){} if(icOptions('InventoryType')[17]!=='Two-hand weapon'||icOptions('subclass',12)[0]!=='Quest')exit(4);'''
  subprocess.run(['php','-r',code],check=True)
 def test_icon_auth_and_read_only(self):
  s=Path('source/public/item-icon.php').read_text()
  self.assertIn("empty($_SESSION['admin'])",s)
  resolver=Path('source/scripts/asset-preview.py').read_text()
  self.assertIn('mode=ro',resolver)
  self.assertIn('Image.open(icon)',resolver)
  self.assertNotIn('icon.write_bytes',resolver)
  self.assertIn('io.BytesIO()',resolver)
