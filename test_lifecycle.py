# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,tempfile
from pathlib import Path
from unittest.mock import patch
import lifecycle as l
class LifecycleTests(unittest.TestCase):
 def test_invalid_database(self):
  with self.assertRaises(ValueError):l.record('../mysql')
 def test_move_retry(self):
  with tempfile.TemporaryDirectory() as t:
   a=Path(t)/'a';b=Path(t)/'b';a.write_text('original');l.move(a,b);l.move(a,b);self.assertEqual(b.read_text(),'original');l.move(b,a);self.assertEqual(a.read_text(),'original')
 def test_conflicting_paths(self):
  with tempfile.TemporaryDirectory() as t:
   a=Path(t)/'a';b=Path(t)/'b';a.touch();b.touch()
   with self.assertRaises(ValueError):l.move(a,b)
 def test_backup_integrity(self):
  with tempfile.TemporaryDirectory() as t:
   p=Path(t)/'studio.sql';p.write_text('backup');j={'backup':t,'sha256':l.digest(p)};l.check_backup(j);p.write_text('changed')
   with self.assertRaises(ValueError):l.check_backup(j)
 def test_fresh_blocked(self):
  self.assertFalse(l.fresh_allowed({'local_application':True}))
