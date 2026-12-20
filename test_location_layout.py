# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import re
import unittest
from pathlib import Path

class LocationLayoutTests(unittest.TestCase):
    def test_consent_layout_and_default_state(self):
        html=Path('installer/index.html').read_text()
        self.assertIn('<label class="location-consent" for="locationack"><input type="checkbox" id="locationack"', html)
        self.assertRegex(html, r'<input type="checkbox" id="locationack" aria-describedby="location-backup-note">')
        self.assertIn('<button type="button" id="locationenable" disabled>', html)
        self.assertIn('.location-consent{display:flex;align-items:flex-start', html)
        self.assertIn('.location-consent #locationack{display:block;flex:0 0 20px;width:20px;height:20px;margin:2px 0 0',html)
        self.assertIn('.location-config-actions{display:flex;align-items:center;gap:18px;flex-wrap:wrap}',html)
        self.assertIn('.location-config-actions button{width:100%}',html)
        self.assertIn("location_ack:ack.checked?'yes':'no'", html)
        self.assertIn("ack.onchange=()=>enable.disabled=!ack.checked||busy",html)
