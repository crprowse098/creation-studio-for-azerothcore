# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,tempfile
from pathlib import Path
from unittest.mock import patch
import lifecycle as l
class Preview3Tests(unittest.TestCase):
 def test_missing_db_not_restorable(self):
  with tempfile.TemporaryDirectory() as t:
   root=Path(t); p=root/'studio.json'; p.touch(); j={'operation':'REMOVE','meta':{'database':'studio','installation_uuid':'uuid'}}
   with patch.object(l,'ROOT',root),patch.object(l,'PENDING',root/'pending.json'),patch.object(l,'init'),patch.object(l,'read',side_effect=lambda p:j if p.name=='studio.json' else None),patch.object(l,'verify_db',side_effect=ValueError('Studio database missing')):
    status=l.status(); self.assertEqual(status['preserved'],[]); self.assertEqual(status['stale'][0]['reason'],'Studio database missing')
 def test_valid_record(self):
  with tempfile.TemporaryDirectory() as t:
   root=Path(t); (root/'studio.json').touch(); j={'operation':'REMOVE','meta':{'database':'studio','installation_uuid':'uuid'}}
   with patch.object(l,'ROOT',root),patch.object(l,'PENDING',root/'pending.json'),patch.object(l,'init'),patch.object(l,'read',side_effect=lambda p:j if p.name=='studio.json' else None),patch.object(l,'verify_db'),patch.object(l,'check_backup'):
    self.assertEqual(l.status()['preserved'][0]['uuid'],'uuid')
 def test_pending_precedence(self):
  with tempfile.TemporaryDirectory() as t:
   root=Path(t); j={'operation':'PURGE','meta':{'database':'studio'}}
   with patch.object(l,'ROOT',root),patch.object(l,'PENDING',root/'pending.json'),patch.object(l,'init'),patch.object(l,'read',return_value=j):
    self.assertEqual(l.status()['pending']['operation'],'PURGE')
