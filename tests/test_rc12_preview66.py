# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import release, publishing
class Preview66(unittest.TestCase):
 def test_login_banner(self):
  p=Path('source/public'); s=(p/'index.php').read_text(); d=(p/'dashboard.php').read_text()
  self.assertIn('<main class="login login-fantasy"><div class="login-banner"><div class="cs-brand-banner"><img src="azerothcore-banner.webp?brand=gold-compact-v3.8.0"',s)
  self.assertIn('src="azerothcore-banner.webp?brand=gold-compact-v3.8.0"',d)
  self.assertTrue((p/'azerothcore-banner.webp').is_file())
  self.assertIn('width:min(900px,92vw)',s)
 def test_upgrade(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.0.0-rc12-preview6.5')
  self.assertIn(m['version'],release.WRITE_VERSIONS)
  self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version='3.0.0')))
