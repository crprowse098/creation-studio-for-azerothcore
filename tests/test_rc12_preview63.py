# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import release,publishing
class Preview63(unittest.TestCase):
 def test_upgrade(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.0.0-rc12-preview6.2')
  self.assertIn(m['version'],release.ITEM_VERSIONS)
  self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version=release.VERSION)))
 def test_dashboard(self):
  s=Path('source/public/index.php').read_text()
  self.assertIn('$itemRows=icLibrary()',s)
  self.assertIn('Creature &amp; Item Library',s)
  self.assertIn('item_edit=',s)
  self.assertIn('cm_unpublish',s)
  self.assertNotIn("['Item Studio',$view",s)
