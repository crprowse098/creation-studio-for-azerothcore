# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import tempfile, unittest
from pathlib import Path
from mpq_compat import prepare
class Compat(unittest.TestCase):
    def test_links_and_conflicts(self):
        with tempfile.TemporaryDirectory() as tmp:
            root=Path(tmp); data=root/'Data'; loc=data/'enUS'; loc.mkdir(parents=True)
            for n in ['common','common-2','expansion','lichking','patch','patch-a']:(data/(n+'.mpq')).write_bytes(b'MPQ\x1a')
            (loc/'locale-enus.mpq').write_bytes(b'MPQ\x1a'); (loc/'patch-enus-a.MPQ').write_bytes(b'MPQ\x1a'); (loc/'._junk.mpq').touch()
            manifest=root/'links.json'; prepare(root,'enUS',lambda _:None,manifest)
            self.assertEqual((data/'patch.MPQ').readlink(),Path('patch.mpq'))
            self.assertEqual((loc/'patch-enUS-a.MPQ').readlink(),Path('patch-enus-a.MPQ'))
            before=manifest.read_text(); prepare(root,'enUS',lambda _:None,manifest); self.assertEqual(before,manifest.read_text())
            (data/'PATCH.MPQ').write_bytes(b'other'); self.assertRaises(ValueError,prepare,root,'enUS',lambda _:None,manifest)
if __name__=='__main__': unittest.main()
