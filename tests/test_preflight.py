# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from unittest.mock import patch
from pathlib import Path
import standalone as s
class PreflightTest(unittest.TestCase):
 def test_network_errors(self):
  cfg=dict(profile='standard',studio=str(s.DEST),assets=str(s.ASSETS),core='/tmp',dbc='/tmp',terrain='/tmp',client='/tmp',locale='enUS',world='acore_world',database='acore_creationstudio',dbuser='root',dbhost='localhost',dbport='3306',admin='a'*12,webmode='network',subnet='',ackhttp='no')
  with patch.object(s.os,'geteuid',return_value=0),patch.object(Path,'is_file',return_value=True),patch.object(s.os.path,'lexists',return_value=False):
   with self.assertRaisesRegex(ValueError,'CIDR'): s.preflight(cfg)
   cfg['subnet']='192.168.0.0/24'
   with self.assertRaisesRegex(ValueError,'acknowledgement'): s.preflight(cfg)
