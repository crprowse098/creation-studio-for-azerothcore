# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest, subprocess
from pathlib import Path
import release,publishing
class Preview64(unittest.TestCase):
 def test_upgrade(self):
  m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.0.0-rc12-preview6.3')
  self.assertIn(m['version'],release.ITEM_VERSIONS)
  self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version='3.0.0')))
 def test_revision_normalization(self):
  if not __import__('shutil').which('php'): self.skipTest('PHP CLI unavailable')
  code='require "source/public/revisions.php"; $live=["value"=>0.0]; if(!revBaseMatches(["value"=>0],$live)||revBaseMatches(["value"=>1],$live)||revBaseMatches(["value"=>"0"],$live)) exit(1);'
  subprocess.run(['php','-r',code],check=True)
 def test_table(self):
  s=Path('source/public/index.php').read_text()
  self.assertIn('<th>Type</th><th>ID</th><th>Name</th><th>Assigned quest</th><th>Status</th><th>Actions</th>',s)
  self.assertIn('quest-row-actions',s)
  self.assertIn('revBaseMatches',s)
