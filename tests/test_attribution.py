"""Attribution package and backward-compatible recovery checks."""
import tempfile
import unittest
from pathlib import Path
import maintenance
import release

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
INSTALLER=ROOT/'installer'

class AttributionTest(unittest.TestCase):
    def test_identity_and_completion(self):
        self.assertEqual(release.VERSION,'3.3.2')
        html=(INSTALLER/'index.html').read_text()
        self.assertIn('Christopher R. Prowse',html)
        self.assertIn('Configuration complete',html)
        self.assertIn("case 7:html='<h2>Configuration complete</h2><p id=\"completeaccess\"></p>';break;",html)
        self.assertIn('renderAccess(el(\'completeaccess\'),completedAccess)',html)
        self.assertIn('completedAccess=j.access',html)
        self.assertNotIn('http://localhost/creationstudio/',html)

    def test_legal_documents(self):
        self.assertIn('GNU GENERAL PUBLIC LICENSE',(ROOT/'LICENSE').read_text())
        for folder in (PUBLIC,INSTALLER):
            with self.subTest(folder=folder):
                for source,target in [('LICENSE','LICENSE.txt'),('NOTICE','NOTICE.txt'),('THIRD-PARTY-NOTICES.txt','THIRD-PARTY-NOTICES.txt')]:
                    self.assertEqual((ROOT/source).read_bytes(),(folder/target).read_bytes())
                    self.assertIn('href="'+target+'"',(folder/'about.html').read_text())
                self.assertIn('Christopher R. Prowse',(folder/'about.html').read_text())
        self.assertIn('Axel Cocat',(ROOT/'source/viewer-source/LICENSE').read_text())
        self.assertIn((ROOT/'source/viewer-source/LICENSE').read_text(),(ROOT/'THIRD-PARTY-NOTICES.txt').read_text())

    def test_login_and_sidebar_have_credit(self):
        page=(PUBLIC/'index.php').read_text()
        self.assertEqual(page.count('Created by Christopher R. Prowse'),2)
        self.assertEqual(page.count('href="about.html"'),2)
        self.assertLess(page.index('Created by Christopher R. Prowse'),page.index('<?php else: $all=q('))
        self.assertIn('csrf();$a=$_POST[\'action\']??\'\';',page)

    def test_legacy_rollback_documents_only(self):
        with tempfile.TemporaryDirectory() as d:
            backup=Path(d)
            (backup/'index.php').write_text('<?php echo "legacy";')
            paths=dict(maintenance.backup_public_sources(backup))
            for name in maintenance.LEGAL_PUBLIC_FILES:
                self.assertEqual(paths[name],PUBLIC/name)
            self.assertEqual(paths['worldboss.php'],backup/'worldboss.php')
            (backup/'index.php').write_text('<a href="about.html">About</a>')
            paths=dict(maintenance.backup_public_sources(backup))
            self.assertEqual(paths['NOTICE.txt'],backup/'NOTICE.txt')
            (backup/'index.php').write_text('<?php echo "legacy";')
            (backup/'NOTICE.txt').touch()
            paths=dict(maintenance.backup_public_sources(backup))
            self.assertEqual(paths['LICENSE.txt'],backup/'LICENSE.txt')

    def test_authenticated_installer_routes(self):
        server=(ROOT/'installer-server.py').read_text()
        for name in maintenance.LEGAL_PUBLIC_FILES:
            self.assertIn("'/"+name+"'",server)
        self.assertLess(server.index('if not self.authorized():'),server.index("'/about.html'"))
