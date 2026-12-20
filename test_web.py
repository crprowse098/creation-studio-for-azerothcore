# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from standalone import web_rule
class WebTest(unittest.TestCase):
 def test_local(self): self.assertEqual(web_rule('local'),'Require local')
 def test_lan(self): self.assertEqual(web_rule('network','192.168.0.0/24'),'Require ip 127.0.0.1 ::1 192.168.0.0/24')
 def test_invalid(self):
  for x in ('','0.0.0.0/0','8.8.8.0/24','192.168.0.217/24','192.168.0.0/24\nRequire all granted'):
   with self.assertRaises(ValueError): web_rule('network',x)
