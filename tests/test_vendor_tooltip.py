import pathlib, shutil, subprocess, unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]
PUB=ROOT/'source/public'
class VendorTooltip(unittest.TestCase):
    def test_readonly_and_shared_wiring(self):
        php=(PUB/'item-tooltip.php').read_text()
        self.assertIn("empty($_SESSION['admin'])",php)
        self.assertIn('icRow($id)',php)
        self.assertIn('csAssetSpellDetails($ids)',php)
        self.assertIn("['item-effects'",php)
        self.assertNotIn('UPDATE acore_world',php)
        self.assertNotIn('INSERT INTO',php)
        for marker in ('item-tooltip.php','item-tooltip.css','item-tooltip.js','csItemTooltipApi()'):
            self.assertIn(marker,(PUB/'index.php').read_text())
        for filename in ('npc-services.js','reference.js','spawn-explorer.js','worldboss.php'):
            self.assertIn('dataset.csItem',(PUB/filename).read_text())
        self.assertIn('data-cs-item',(PUB/'item-creator.php').read_text())
        self.assertIn('vendor_tooltip_smoke.php',(ROOT/'standalone.py').read_text())
        self.assertIn('vendor_tooltip_smoke.php',(ROOT/'maintenance.py').read_text())
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_tooltip_interaction(self):
        subprocess.run(['node',str(ROOT/'tests/fixtures/item_tooltip_state.js')],check=True)
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/vendor_tooltip_smoke.php')],check=True)
