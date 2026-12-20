# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import publishing, installation_identity
class QuestLocation(unittest.TestCase):
 def test_category(self):
  s=Path('source/public/index.php').read_text()
  self.assertIn("'Location'=>[]",s)
  self.assertEqual(s.count('name="QuestSortID"'),1)
  for x in ['strnatcasecmp','Custom category','syncQuestCategory','questMaps','Advanced category ID']:
   self.assertIn(x,s)
 def test_upgrade(self):
  for v in ['3.0.0-rc12-preview5.1','3.0.0-rc12-preview5.2']:
   self.assertIn(v,publishing.WRITE_VERSIONS)
   self.assertIn(v,installation_identity.SUPPORTED_VERSIONS)
  self.assertIn('publishing.WRITE_VERSIONS - {identity.VERSION}',Path('apply-patch.py').read_text())
