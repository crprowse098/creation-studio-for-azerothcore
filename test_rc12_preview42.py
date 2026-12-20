# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import publishing as p
class DashboardSeparation(unittest.TestCase):
 def test_routes_and_library_guard(self):
  s=Path('source/public/worldboss.php').read_text()
  self.assertIn("$editor=isset($_GET['new'])||isset($_GET['wbedit'])||isset($_GET['duplicate']);",s)
  self.assertIn('$rows=$editor?[]:',s)
  self.assertLess(s.index('<?php if(!$editor):?><p class="muted"'),s.index('class="panel wb-management"'))
  self.assertIn('</script><?php endif;?>',s)
 def test_previous_permissions(self):
  self.assertIn('3.0.0-rc12-preview4.1',p.WRITE_VERSIONS)
