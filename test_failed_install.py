# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from unittest.mock import patch
import failed_install as f
class Recovery(unittest.TestCase):
 def setUp(self):
  self.inv=dict(local_application=False,adoption_pending=False,maintenance_pending=False,realms=[dict(verified=True,existing_candidate=False)],leftovers=[str(f.VIEW)],studio_account=False)
 def test_viewer(self): self.assertTrue(f.eligible(self.inv))
 def test_database(self):
  self.inv['realms'][0]['existing_candidate']=True
  self.assertFalse(f.eligible(self.inv))
 def test_unknown_path(self):
  self.inv['leftovers'].append('/opt/questcreator')
  self.assertFalse(f.eligible(self.inv))
 def test_pending(self):
  with patch.object(f.identity,'inventory',return_value=self.inv),patch.object(f.lifecycle,'status',return_value={'pending':True}):
   with self.assertRaises(ValueError): f.cleanup({})
