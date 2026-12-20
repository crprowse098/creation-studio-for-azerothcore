# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, hashlib
from pathlib import Path
import release, publishing
class Preview67(unittest.TestCase):
 def test_shared_banner(self):
  p=Path('source/public')
  self.assertNotEqual(hashlib.sha256((p/'azerothcore-banner.webp').read_bytes()).hexdigest(),'f43bdb0ef6a74146419511a9bbb396902e5ca4a06d1f29348b1b0f202ad55fe4')
  for f in ('index.php','dashboard.php'):
   s=(p/f).read_text(); self.assertIn('src="azerothcore-banner.webp?brand=gold-compact"',s); self.assertNotIn('src="quest-banner.webp',s)
 def test_upgrade(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.0.0-rc12-preview6.6')
  self.assertIn(m['version'],release.WRITE_VERSIONS)
  self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version=release.VERSION)))
