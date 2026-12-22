"""Mounted scene compiler contract and upgrade guard."""
import shutil, subprocess, unittest
from pathlib import Path
import release, publishing
ROOT=Path(__file__).resolve().parents[1]
class MountedScene(unittest.TestCase):
    def test_upgrade(self):
        old=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.3.0-preview4.1',ai_revision=2)
        self.assertEqual(release.VERSION,'3.3.0')
        self.assertIn(old['version'],release.SUPPORTED_VERSIONS)
        self.assertEqual(publishing.expected(old),publishing.expected(dict(old,version=release.VERSION)))
        for name in ('standalone.py','maintenance.py'):
            self.assertIn('tests/fixtures/mounted_scene_smoke.php',(ROOT/name).read_text())
        self.assertIn('Older application cannot safely manage mounted scene scripts',(ROOT/'maintenance.py').read_text())
    def test_wiring(self):
        s=(ROOT/'source/public/quest-scene.php').read_text()
        for marker in ("csSceneAdvancedCompile($qid,$scene,$actors)","csSceneAdvancedVerify($newScene,$newActors)","csSceneAdvancedQuestContract($d,$scene)","$add(15,[$qid],17","data-route-map","csSceneMountCatalog()","UPDATE acore_world.creature_template SET npcflag=2"):
            self.assertIn(marker,s)
        self.assertIn('cs-scene-map-point',(ROOT/'source/public/placement.php').read_text())
        self.assertIn('csSceneCheckQuestReferences($d,$id)',(ROOT/'source/public/index.php').read_text())
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_compiler(self):
        p=subprocess.run(['php',str(ROOT/'tests/fixtures/mounted_scene_smoke.php')],capture_output=True,text=True,cwd=ROOT)
        self.assertEqual(p.returncode,0,p.stderr+p.stdout)
        self.assertIn('smoke test passed',p.stdout)
