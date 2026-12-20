# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import tempfile, unittest
from pathlib import Path
from location_readiness import enable, inspect_config, KEYS
class LocationTests(unittest.TestCase):
    def test_correction(self):
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/'worldserver.conf'; original='# comment\n'+KEYS[0]+' = 0\n'+KEYS[1]+' = 0 # keep\nOther = 5\n'; p.write_text(original)
            cfg={'worldconf':str(p)}
            with self.assertRaises(ValueError): enable(cfg)
            self.assertEqual(p.read_text(),original)
            cfg['location_ack']='yes'; enable(cfg)
            self.assertEqual(list(inspect_config(p).values()),['1','1'])
            self.assertEqual(next(p.parent.glob('*.bak')).read_text(),original)
            self.assertIn('Other = 5',p.read_text()); self.assertIn('Already enabled',enable(cfg))
            p.write_text(original+KEYS[0]+' = 0\n')
            with self.assertRaises(ValueError): enable(cfg)
