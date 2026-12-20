# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,tempfile
from pathlib import Path
from unittest.mock import patch
import detach as d
class DetachTests(unittest.TestCase):
 def test_no_state(self):
  with tempfile.TemporaryDirectory() as t, patch.object(d,'STATE',Path(t)/'journal'), patch.object(d.os,'geteuid',return_value=0):
   self.assertIsNone(d.state())
   with self.assertRaisesRegex(ValueError,'No detached'): d.detach({'operation':'REINSTALL'})
 def test_confirmation(self):
  with tempfile.TemporaryDirectory() as t, patch.object(d,'STATE',Path(t)/'journal'), patch.object(d.i,'DEST',Path(t)), patch.object(d.os,'geteuid',return_value=0):
   d.atomic(Path(t)/'installation-identity.json',{'database':'test'}); d.atomic(Path(t)/'realm-binding.json',{'database':'test'})
   with self.assertRaisesRegex(ValueError,'Incorrect confirmation'): d.detach({'operation':'UNINSTALL'})
