# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess
from pathlib import Path
import publishing as p
class Loot(unittest.TestCase):
 def test_grant_transition(self):
  for world in ('acore_world','sargon_acore_world'):
   m=dict(world=world,database=world.removesuffix('_world')+'_creationstudio',version=p.VERSION)
   old=dict(m,version='3.0.0-rc12-preview4.4'); grants=p.expected(old)
   def sql(s):
    if s.startswith('SHOW'): return '\n'.join(grants)
    if s.startswith('SELECT ENGINE'): return 'InnoDB'
    if s.startswith('GRANT'): grants.add(s)
    if s.startswith('REVOKE'): grants.remove(s.replace('REVOKE ','GRANT ',1).replace(' FROM ',' TO '))
   p.apply(m,sql); self.assertEqual(grants,p.expected(m)); p.apply(old,sql); self.assertEqual(grants,p.expected(old))
 def test_validation(self):
  if not __import__('shutil').which('php'): self.skipTest('PHP CLI unavailable')
  source=Path('source/public/worldboss.php').read_text(); helper=source[source.index('function wbLootRows'):source.index('function wbLootGuard')]
  code='function q($s,$a){return new class{function fetchColumn(){return 1;}};}'+helper+'''$r=['item'=>1,'chance'=>50,'min'=>1,'max'=>2];if(count(wbLootRows([$r]))!==1)exit(1);foreach([[$r,$r],[array_replace($r,['chance'=>101])],[array_replace($r,['min'=>3])]] as $bad){try{wbLootRows($bad);exit(2);}catch(Exception $e){}}'''
  subprocess.run(['php','-r',code],check=True)
