# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import publishing, installation_identity
class QuestActions(unittest.TestCase):
 def test_dashboard_actions(self):
  s=Path('source/public/index.php').read_text().split("elseif($view==='dashboard')",1)[1].split("elseif($view==='worldboss')",1)[0]
  for x in ['?edit=', 'value="publish"', 'value="delete"', 'name="confirm_delete"', 'name="offline" value="1"', "cs-status-<?=$r['status']==='published'?'published':'draft'?>", 'cs-status-modified' , 'Unpublished changes']:
   self.assertIn(x,s)
  self.assertEqual(s.count('name="ids"'),5)
  self.assertEqual(s.count('token();'),5)
 def test_upgrade(self):
  self.assertEqual(installation_identity.VERSION,publishing.VERSION)
  self.assertIn('3.0.0-rc12-preview5.5',publishing.WRITE_VERSIONS)
  m=dict(world='acore_world',database='acore_creationstudio',version='3.0.0')
  self.assertEqual({g for g in publishing.expected(m) if '`item_template`' not in g},publishing.expected(dict(m,version='3.0.0-rc12-preview5.5')))
