# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import os, tempfile, unittest, stat
from pathlib import Path
from standalone import secure_owned_file
@unittest.skipUnless(os.geteuid()==0,'root required for ownership enforcement')
class PermissionsTests(unittest.TestCase):
 def test_group_writable_umask(self):
  with tempfile.TemporaryDirectory() as d:
   old=os.umask(0o002)
   try:
    for name,mode in [('apache.conf',0o644),('monitor.service',0o644),('monitor.timer',0o644),('viewer.service',0o644),('monitor',0o750)]:
     p=Path(d)/name; p.write_text('test'); self.assertEqual(stat.S_IMODE(p.stat().st_mode),0o664)
     secure_owned_file(p,mode); self.assertEqual(stat.S_IMODE(p.stat().st_mode),mode); self.assertEqual((p.stat().st_uid,p.stat().st_gid),(0,0))
   finally: os.umask(old)
 def test_symlink_rejected(self):
  with tempfile.TemporaryDirectory() as d:
   p=Path(d)/'target'; p.write_text('test'); q=Path(d)/'link'; q.symlink_to(p)
   with self.assertRaises(OSError): secure_owned_file(q,0o644)
