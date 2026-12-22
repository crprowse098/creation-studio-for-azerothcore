# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest
from pathlib import Path
import installation_identity as identity
import maintenance
import publishing
import release

class CommunityEditionRelease(unittest.TestCase):
    def test_691_upgrade_and_rollback(self):
        old = '3.0.0-rc12-preview6.9.1'
        self.assertIn('3.0.0', release.SUPPORTED_VERSIONS)
        for versions in (release.WRITE_VERSIONS, release.LOOT_VERSIONS, release.ITEM_VERSIONS, release.SUPPORTED_VERSIONS, maintenance.ROLLBACK_VERSIONS):
            self.assertIn(old, versions)
        for prefix in ('acore', 'sargon_acore', 'maelstrom_acore', 'frostmourne_acore'):
            r = dict(auth='acore_auth', realm_id=2, world=prefix+'_world', characters=prefix+'_characters', database=prefix+'_creationstudio', verified=True, existing_candidate=True)
            m = dict(identity.make(r, 'complete', lambda q:'server'), version='3.0.0')
            self.assertEqual(m['version'], '3.0.0')
            previous = dict(m, version=old)
            for meta in (m, previous):
                self.assertEqual(identity.classify(r, identity.TABLES|{'studio_installation_identity'}, meta, r, meta, True, 'server'), 'registered_local')
                publishing.verify(meta, publishing.expected(m))
            self.assertEqual(publishing.expected(m), publishing.expected(previous))
            unknown = dict(m, version='3.0.0-rc12-preview999')
            self.assertEqual(identity.classify(r, identity.TABLES|{'studio_installation_identity'}, unknown, r, unknown, True, 'server'), 'identity_conflict')

    def test_branding(self):
        installer = Path('installer/index.html').read_text()
        app = Path('source/public/index.php').read_text()
        self.assertIn('Creation Studio for AzerothCore — 3.3.1 Community Edition', installer)
        self.assertIn("registered.identity.version==='3.3.1'?'REPAIR':'UPGRADE'", installer)
        self.assertIn('<title>Creation Studio for AzerothCore — 3.3.1 Community Edition</title>', app)
        self.assertIn('COMMUNITY EDITION 3.3.1</small>', app)
        self.assertNotIn('RC12 PREVIEW', app.upper())
        self.assertNotIn('RC12 PREVIEW', installer.upper())
        self.assertIn('apply Creation Studio for AzerothCore — 3.3.1 Community Edition:', Path('apply-patch.py').read_text())
        self.assertIn('Installation complete', Path('installer-server.py').read_text())
        self.assertIn("log('Installation complete.", Path('standalone.py').read_text())
