# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import release, publishing
class QuestRevision(unittest.TestCase):
 def test_compatibility(self):
  for prefix in ('acore','maelstrom_acore','sargon_acore'):
   m=dict(world=prefix+'_world',database=prefix+'_creationstudio',version=release.VERSION)
   self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version='3.0.0-rc12-preview5.11')))
 def test_revision_guards(self):
  s=Path('source/public/index.php').read_text(); f=s.split('function questRevisionAction',1)[1].split('function retiredId',1)[0]
  for x in ['FOR UPDATE','beginTransaction','commit()','Live quest differs','progress_ack','csEncounters','quest snapshot','unset($values[\'ID\']','External quest links','Custom creature objectives']:
   self.assertIn(x,f)
  self.assertNotIn('acore_characters',f)
 def test_save_stages_only(self):
  s=Path('source/public/index.php').read_text(); f=s.split("elseif($a==='save')",1)[1].split("elseif(in_array($a,['chain'",1)[0]
  self.assertIn("$live['_pending_revision']=$d",f)
  self.assertNotIn('UPDATE acore_world',f)
