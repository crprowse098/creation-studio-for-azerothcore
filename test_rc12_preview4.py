# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import installation_identity as i, publishing as p
class Preview4(unittest.TestCase):
 def test_previous_permissions(self):
  m=dict(world='sargon_acore_world',database='sargon_acore_creationstudio',version="3.0.0-rc12-preview4.4")
  self.assertEqual(p.expected(m),p.expected(dict(m,version='3.0.0-rc12-preview3')))
 def test_library_controls(self):
  s=Path('source/public/worldboss.php').read_text()
  for marker in ['wb-card','wb-search','wb-filter','wb-technical','wb_publish','wb_disable','wb_enable','wb_delete','name="offline" value="1"','name="confirm" required']:
   self.assertIn(marker,s)
