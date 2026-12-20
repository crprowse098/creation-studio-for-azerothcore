# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import release,publishing

class Preview691(unittest.TestCase):
    def test_layout_rules(self):
        h=Path('installer/index.html').read_text()
        self.assertIn('table-layout:fixed',h)
        self.assertIn('.dependency-table th:last-child{width:182px}',h)
        self.assertIn('.dependency-table th:last-child,.dependency-table td:last-child{white-space:nowrap',h)
        self.assertIn('.dependency-table-scroll{max-width:100%;overflow-x:auto',h)
        self.assertIn("const table=add(region,'table','')",h)
    def test_69_compatibility(self):
        old='3.0.0-rc12-preview6.9'
        for items in (release.ITEM_VERSIONS,release.LOOT_VERSIONS,release.WRITE_VERSIONS,release.SUPPORTED_VERSIONS):
            self.assertIn(old,items)
        m=dict(world='acore_world',database='acore_creationstudio',version=old)
        self.assertEqual(publishing.expected(m),publishing.expected(dict(m,version=release.VERSION)))
