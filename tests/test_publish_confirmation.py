# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,re
from pathlib import Path
import publishing as p
class Confirmation(unittest.TestCase):
 def test_checkbox_values(self):
  for name in ('index.php','worldboss.php','placement.php'):
   source=(Path(__file__).resolve().parents[1]/'source/public'/name).read_text()
   for field in re.findall(r'<input\b[^>]*name="offline"[^>]*>',source):
    self.assertIn('value="1"',field,name)
 def test_previous_write_version(self):
  meta=dict(world='acore_world',database='acore_creationstudio',version='3.0.0-rc12-preview1')
  self.assertEqual(p.expected(meta),p.expected(dict(meta,version="3.0.0-rc12-preview4.4")))
  self.assertEqual(p.expected(dict(meta,version='3.0.0-rc12-preview2')),p.expected(dict(meta,version="3.0.0-rc12-preview4.4")))
 def test_guard_retained(self):
  source=(Path(__file__).resolve().parents[1]/'source/public/index.php').read_text()
  self.assertIn("($_POST['offline']??'')!=='1'",source)
  self.assertIn('World writes require a transaction.',source)
