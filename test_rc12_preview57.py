# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import publishing, installation_identity
class QuestActionStyle(unittest.TestCase):
 def test_style(self):
  css=Path('source/public/studio-layout.css').read_text()
  self.assertIn('main .quest-row-actions>a,main .quest-row-actions>details>summary{display:inline-flex;align-items:center',css)
  self.assertIn('height:40px',css)
  self.assertIn('main .quest-row-actions>details{border:0;padding:0;margin:0',css)
  self.assertIn('studio-layout.css?v='+installation_identity.VERSION,Path('source/public/index.php').read_text())
 def test_upgrade(self):
  self.assertEqual(publishing.VERSION,installation_identity.VERSION)
  self.assertIn('3.0.0-rc12-preview5.6',publishing.WRITE_VERSIONS)
