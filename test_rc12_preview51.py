# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import publishing as p
class Tabs(unittest.TestCase):
 def test_panels_and_form(self):
  s=Path('source/public/worldboss.php').read_text(); s=s[s.index('id="wbform"'):];
  for key in ('appearance','combat','loot','location','movement','schedule'): self.assertEqual(s.count('id="wb-pane-'+key+'"'),1)
  self.assertIn('worldboss-tabs.js',s); self.assertIn('name="action" value="wb_save"',s)
  self.assertIn("x.type='hidden';x.dataset.item",Path('source/public/worldboss.php').read_text())
 def test_previous_grants(self):
  m=dict(world='sargon_acore_world',database='sargon_acore_creationstudio',version=p.VERSION)
  self.assertEqual({g for g in p.expected(m) if '`item_template`' not in g},p.expected(dict(m,version='3.0.0-rc12-preview5')))
  self.assertIn("3.0.0-rc12-preview5",__import__("release").SUPPORTED_VERSIONS)
