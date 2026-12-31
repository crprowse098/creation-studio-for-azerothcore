"""World Collections preview integration and compatibility."""
from pathlib import Path
import hashlib
import shutil
import subprocess
import unittest
import release

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class WorldCollectionsTests(unittest.TestCase):
    def test_existing_release_can_upgrade(self):
        self.assertEqual(release.VERSION,'3.8.0')
        for family in (release.WRITE_VERSIONS,release.POI_VERSIONS,release.NPC_SERVICE_VERSIONS,release.LOCAL_SCENE_MAP_VERSIONS):
            self.assertIn('3.7.0',family)
            self.assertIn('3.8.0',family)

    def test_routes_and_assets(self):
        app=(PUBLIC/'index.php').read_text()
        self.assertIn("require __DIR__.'/world-collections.php';",app)
        self.assertIn("elseif($view==='worldcollections'): wcView($all)",app)
        self.assertIn("'wc_create','wc_rename','wc_delete','wc_assign'",app)
        self.assertIn('href="?view=worldcollections"',app)
        self.assertIn("world-collections.css?v=380p4",app)
        self.assertIn("world-collections.js?v=380p3",app)
        self.assertIn('wcAfterSave($location)',(PUBLIC/'form-support.php').read_text())

    def test_no_world_writes_or_schema_change(self):
        php=(PUBLIC/'world-collections.php').read_text()
        self.assertNotRegex(php,r'(?i)(?:UPDATE|INSERT INTO|DELETE FROM|ALTER TABLE)\s+acore_world')
        self.assertIn('INSERT INTO audit(message)',php)
        self.assertIn("FROM studio_installation_identity",php)
        self.assertIn("FROM placement_drafts",php)
        self.assertIn("FROM world_bosses",php)
        self.assertIn("cpRoots()",php)

    def test_tree_and_layout_preview2(self):
        php=(PUBLIC/'world-collections.php').read_text()
        css=(PUBLIC/'world-collections.css').read_text()
        self.assertIn('wcVisibleMaps($catalog,$counts,$state', php)
        self.assertIn('wcQuestDependencies', php)
        self.assertIn('wcResolveDependencies', php)
        self.assertIn('wcChains($rows)', php)
        self.assertIn("if(!$list)continue", php)
        self.assertIn('align-items:stretch', css)
        self.assertIn('.wc-tree-footer{margin-top:auto', css)
        self.assertIn('.wc-tree-head{position:sticky', css)
        self.assertNotIn('max-height:min(78vh,850px)', css)
        self.assertIn('.wc-workspace.is-collapsed .wc-tree-footer', css)
        self.assertIn('CS COLLECTION LIVE', php)
        self.assertIn('Quest dependencies', php)

    def test_original_artwork_unchanged(self):
        self.assertEqual(hashlib.sha256((PUBLIC/'azerothcore-banner.webp').read_bytes()).hexdigest(),hashlib.sha256((ROOT/'installer/header.webp').read_bytes()).hexdigest())

    def test_installer_checks_and_rollback(self):
        for name in ('standalone.py','maintenance.py'):
            self.assertIn('world_collections_smoke.php',(ROOT/name).read_text())
        maintenance=(ROOT/'maintenance.py').read_text()
        for f in ('world-collections.php','world-collections.css','world-collections.js'):
            self.assertIn(f,maintenance)

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_js_syntax(self):
        subprocess.run(['node','--check',str(PUBLIC/'world-collections.js')],check=True)
        subprocess.run(['node',str(ROOT/'tests/fixtures/world_collections_controls.js'),str(PUBLIC/'world-collections.js')],check=True)

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_fixture_and_lint(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/world_collections_smoke.php')],check=True)
        for name in ('world-collections.php','index.php','form-support.php','worldboss.php','portal-studio.php','revisions.php'):
            subprocess.run(['php','-l',str(PUBLIC/name)],check=True)

if __name__=='__main__':unittest.main()
