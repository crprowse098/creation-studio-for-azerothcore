import pathlib, shutil, subprocess, unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]

class PackageTests(unittest.TestCase):
    def test_version_and_upgrade(self):
        import release
        self.assertEqual(release.VERSION,'3.5.0')
        self.assertIn('3.4.0',release.WRITE_VERSIONS)
        for name in ['standalone.py','maintenance.py']:
            self.assertIn('quest_packages_smoke.php',(ROOT/name).read_text())
    def test_php_fixture(self):
        if not shutil.which('php'): self.skipTest('PHP CLI not installed')
        subprocess.run(['php',str(ROOT/'tests/fixtures/quest_packages_smoke.php')],check=True)
    def test_route_and_guards(self):
        index=(ROOT/'source/public/index.php').read_text()
        source=(ROOT/'source/public/quest-packages.php').read_text()
        for s in ['quest-packages.php','Quest Package Manager','pkAction($a)','pkView($all)']:
            self.assertIn(s,index)
        for s in ['GET_LOCK','rollBack()','pkManifest','pkPlan','pkHash','csSceneNormalize','csSceneAdvancedVerify','csSceneStoreRevision','pkRemapScene','pkOccupied','is_uploaded_file','CS_PACKAGE_BYTES']:
            self.assertIn(s,source)
        self.assertIn('verify_rollback_packages',(ROOT/'maintenance.py').read_text())
