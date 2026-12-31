"""Preview 7 regression checks. Native PHP fixtures run when PHP is available."""
from pathlib import Path
import subprocess, shutil, unittest, struct
import maintenance
ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
class Preview7(unittest.TestCase):
    def test_portal_routes_and_isolation(self):
        index=(PUBLIC/'index.php').read_text()
        self.assertIn("'collections','portals','deployment','worldcollections']))", index)
        self.assertIn("cpAction($a)", index)
        self.assertIn("cpView();", index)
        self.assertIn("cpQuestGuard($id)", index)
        self.assertIn("cpQuestGuard($qid)", index)
        self.assertIn("empty($rec['portal'])",(PUBLIC/'gameobject-studio.php').read_text())
        self.assertIn("!empty($r['portal'])",(PUBLIC/'quest-packages.php').read_text())
    def test_precision_example(self):
        f32=lambda x:struct.unpack('f',struct.pack('f',x))[0]
        self.assertAlmostEqual(f32(16230.424),16230.4238281250)
        self.assertGreater(abs(16230.4-f32(16230.424)),.01)
        self.assertIn('CAST(`$f` AS DECIMAL(24,12))',(PUBLIC/'spawn-precision.php').read_text())
        self.assertIn("csSpawnAssertGeometry",(PUBLIC/'placement.php').read_text())
        self.assertIn("csSpawnAssertGeometry",(PUBLIC/'quest-packages.php').read_text())
    def test_recovery_guards(self):
        s=(PUBLIC/'spawn-recovery.php').read_text()
        self.assertIn("if($live)throw",s)
        self.assertIn("creatureQuestRefs($entry)",s)
        self.assertIn("WHERE guid=? AND id=?",s)
        self.assertIn("DELETE FROM placement_drafts WHERE id=? AND guid=?",s)
        self.assertNotIn("DELETE FROM acore_world.creature",s)
    def test_portal_package_and_guards(self):
        s=(PUBLIC/'portal-studio.php').read_text()
        self.assertIn("CS_PORTAL_FORMAT='creation-studio-portal/1'",s)
        self.assertIn("cpIsland($r['to'])",s)
        self.assertIn("cpGuard($id,$rec)",s)
        self.assertIn("cpPlan($m,false,$id)",s)
        self.assertIn("hash_equals",s)
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_compiler_fixture(self):
        subprocess.run(['php',str(ROOT/'tests/fixtures/portal_precision_smoke.php')],check=True)
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_portal_javascript(self):
        subprocess.run(['node','--check',str(PUBLIC/'portal-studio.js')],check=True)
