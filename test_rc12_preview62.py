# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import release, publishing
class Preview62(unittest.TestCase):
 def test_previous_permissions(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.0.0-rc12-preview6.1')
  self.assertIn(m['version'],release.SUPPORTED_VERSIONS)
  self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version=release.VERSION)))
  self.assertEqual(len(publishing.expected(m)),20)
 def test_revision_routes(self):
  s=Path('source/public/index.php').read_text()
  for action in ['ic_publish','ic_discard','cm_publish','cm_discard']: self.assertIn(action,s)
  self.assertIn("revWrite('creature',$id",s)
  self.assertIn("revWrite('item',$id",Path('source/public/item-creator.php').read_text())
