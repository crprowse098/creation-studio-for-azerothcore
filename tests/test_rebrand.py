"""Checks for independent Creation Studio for AzerothCore branding."""
from pathlib import Path
import unittest
import release

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
INSTALLER=ROOT/'installer'

class RebrandTests(unittest.TestCase):
    def test_brand_and_version(self):
        self.assertEqual(release.VERSION,'3.0.0')
        for p in (INSTALLER/'index.html', PUBLIC/'index.php'):
            s=p.read_text()
            self.assertIn('Creation Studio for AzerothCore',s)
            self.assertNotIn('AzerothCore Creation Studio',s)
            self.assertNotIn('>AZEROTHCORE</small>',s)
        self.assertIn('Configuration complete</h2><p id="completeaccess"></p>\';break;', (INSTALLER/'index.html').read_text())

    def test_banner_labels(self):
        for name in ('dashboard.php','index.php','worldboss.php','reference.php'):
            with self.subTest(name=name):
                s=(PUBLIC/name).read_text()
                self.assertIn('alt="Creation Studio for AzerothCore — Community Edition v3.0.0"',s)
                self.assertIn('cs-brand-banner',s)
                self.assertNotIn('class="cs-brand-text"',s)

    def test_same_approved_banner(self):
        from PIL import Image
        contents=(PUBLIC/'azerothcore-banner.webp').read_bytes()
        for name in ('quest','creature','reference','worldboss'):
            self.assertEqual(contents,(PUBLIC/(name+'-banner.webp')).read_bytes())
        self.assertEqual(contents,(INSTALLER/'header.webp').read_bytes())
        with Image.open(INSTALLER/'header.webp') as im:
            self.assertEqual((im.width,im.height),(2170,364))
        self.assertNotIn('class="installer-brand-text"',(INSTALLER/'index.html').read_text())

    def test_legacy_art_removed(self):
        self.assertFalse((INSTALLER/'features.webp').exists())
        self.assertFalse((INSTALLER/'design.webp').exists())
        html=(INSTALLER/'index.html').read_text()
        self.assertNotIn('src="features.webp"',html)
        self.assertIn('alt="Creation Studio for AzerothCore — Community Edition v3.0.0"',html)
        self.assertIn('Community Edition · v3.0.0',html)

    def test_about_independence(self):
        for folder in (PUBLIC,INSTALLER):
            s=(folder/'about.html').read_text()
            self.assertIn('not an official AzerothCore product',s)
            self.assertIn('not affiliated with, sponsored by, or endorsed by',s)
            self.assertIn('Christopher R. Prowse',s)
            self.assertIn('GPL',s)
