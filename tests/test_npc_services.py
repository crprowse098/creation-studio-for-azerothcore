import pathlib, shutil, subprocess, unittest
import publishing, release
ROOT=pathlib.Path(__file__).resolve().parents[1]
class NpcServices(unittest.TestCase):
    def test_grants_scope_and_upgrade(self):
        m=dict(world='maelstrom_acore_world', database='maelstrom_acore_creationstudio', ai_revision=2, version=release.VERSION)
        old=publishing.expected(dict(m,version='3.6.1'))
        new=publishing.expected(m)
        self.assertEqual(new-old,{f'GRANT INSERT, UPDATE, DELETE ON `maelstrom_acore_world`.`{t}`'+publishing.SUFFIX for t in ('npc_vendor','creature_default_trainer')})
        self.assertFalse(any('`trainer`' in g or '`trainer_spell`' in g for g in new))
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_recipes(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/npc_services_smoke.php')],check=True)
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_js_syntax(self):
        subprocess.run(['node','--check',str(ROOT/'source/public/npc-services.js')],check=True)
    def test_safety_integration(self):
        p=ROOT/'source/public'
        for file, needles in {'index.php':['csNpcGuard','csNpcApply','csNpcValues','csNpcForm'],
                              'placement.php':['csNpcGpsPoint','csNpcGpsView','csNpcStationary','1,1,?,?,?,?,?,?'],
                              'quest-packages.php':['creation-studio-creature/7','npc_package_ack','trainer_fingerprint','csNpcApply'],
                              'npc-services.php':['FOR UPDATE','not restricted','External vendor','maxcount,incrtime,ExtendedCost']}.items():
            for needle in needles:
                self.assertIn(needle,(p/file).read_text())
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_gps_and_zone_selector(self):
        subprocess.run(['node',str(ROOT/'tests/fixtures/gps_zone_selector_smoke.js')],check=True)
    def test_preview2_integration(self):
        p=ROOT/'source/public'
        placement=(p/'placement.php').read_text()
        self.assertIn("csNpcGpsSaved($p)",placement)
        self.assertIn("?$p['zone']:0",placement)
        self.assertIn("$gpsMode=!$quest",placement)
        self.assertIn("gps:876",placement)
        self.assertIn("GM Island — exact GPS",(p/'zone-selector.php').read_text())
        self.assertIn("cm_adopt_services",(p/'index.php').read_text())
        adoption=(p/'npc-services.php').read_text().split('function csNpcAdoption(',1)[1].split('function csNpcAdoptView(',1)[0]
        self.assertNotIn("DELETE FROM",adoption)
        self.assertNotIn("UPDATE acore_world",adoption)
        self.assertIn("csNpcGuard($id,$d,$r,$lock)",adoption)

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_public_gps_flow(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/gps_public_placement_smoke.php')],check=True)
    def test_preview3_integration(self):
        p=ROOT/'source/public'
        s=(p/'placement.php').read_text()
        n=(p/'npc-services.php').read_text()
        k=(p/'quest-packages.php').read_text()
        selector=n.split('function csGpsCandidates(',1)[1].split('function csNpcGpsView(',1)[0]
        self.assertIn('psPlacementBlockReason($entry,0)',selector)
        self.assertNotIn('csNpcStationary',selector)
        guard=s.split('function psPlacementBlockReason(',1)[1].split('function psPlacementEligible(',1)[0]
        self.assertIn('if($quest&&csNpcService',guard)
        self.assertIn('if($exactGps&&$quest)',s)
        self.assertIn('if($exactGps){$p=csNpcGpsPoint($_POST);}',s)
        self.assertIn('psInsertPublicSpawn($entry,$id,$p)',s)
        self.assertIn('psInsertPublicSpawn($id,$pid,$p)',k)
        self.assertIn("pkPublicGpsFormat($m['format'],$r['public_spawns']??[])",k)
        self.assertIn('cannot be selected:',n)

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_vendor_table_state(self):
        subprocess.run(['node',str(ROOT/'tests/fixtures/npc_vendor_table_state.js')],check=True)
    def test_vendor_table_markup(self):
        p=ROOT/'source/public'
        n=(p/'npc-services.php').read_text()
        css=(p/'npc-services.css').read_text()
        self.assertNotIn('data-npc="results" multiple',n)
        for key in ('results','stock','stock-filter','stock-fields','remove','clear','result-selected'):
            self.assertIn('data-npc="'+key+'"',n)
        self.assertIn('npc-services.css?v=370p4',n)
        self.assertIn('npc-services.js?v=370p4',n)
        self.assertIn('BuyPrice,RequiredLevel FROM acore_world.item_template WHERE entry=?',n)
        self.assertIn('max-height:calc(11 * var(--vendor-row) + 2px)',css)
        self.assertIn('position:sticky;top:0',css)
        self.assertIn('@container cs-vendor (min-width:1280px)',css)
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_vendor_table_browser(self):
        import os
        exe=os.environ.get('CHROMIUM_PATH')
        if not exe and not pathlib.Path('/usr/lib/chromium/chromium').is_file():
            self.skipTest('Chromium executable unavailable')
        probe=subprocess.run(['node','-e',"require('playwright')"],capture_output=True)
        if probe.returncode:
            self.skipTest('Playwright unavailable')
        subprocess.run(['node',str(ROOT/'tests/fixtures/npc_vendor_table_browser.js')],check=True)
