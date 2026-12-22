"""Guarded scene ownership release and quest assignment dashboard."""
from pathlib import Path
import shutil
import subprocess
import unittest
import release

ROOT = Path(__file__).resolve().parents[1]

class SceneDeletion(unittest.TestCase):
    def test_upgrade(self):
        self.assertEqual(release.VERSION, '3.3.2')
        self.assertIn('3.3.1', release.LOCAL_SCENE_MAP_VERSIONS)
        self.assertIn('3.3.1', release.WRITE_VERSIONS)

    def test_wiring(self):
        index = (ROOT/'source/public/index.php').read_text()
        scene = (ROOT/'source/public/quest-scene.php').read_text()
        self.assertIn('<th>Assigned quest</th>', index)
        self.assertIn('creatureAssignments($cid,$refs,$csQuestTitles)', index)
        self.assertIn("if(creatureQuestRefs($id))throw new Exception('Quest dependencies block removal.')", index)
        deletion = index[index.index('function deleteQuests()'):index.index('function bossCreate()')]
        self.assertLess(deletion.index('csSceneDeletionPlan('), deletion.index('csSceneApplyDeletion('))
        self.assertLess(deletion.index('Deleted quest snapshot:'), deletion.index('csSceneApplyDeletion('))
        apply = scene[scene.index('function csSceneApplyDeletion('):scene.index('function csSceneView(')]
        self.assertNotIn('DELETE FROM acore_world.spell_dbc', apply)
        self.assertNotIn('DELETE FROM acore_world.creature_template', apply)
        self.assertIn('DELETE FROM acore_world.creature WHERE guid=? AND id=?', apply)
        self.assertIn('csSceneValidateLive($qid,$old,$rows)', scene)

    @unittest.skipUnless(shutil.which('php'), 'PHP CLI unavailable')
    def test_php_smoke(self):
        r = subprocess.run(['php',str(ROOT/'tests/fixtures/scene_deletion_smoke.php')], capture_output=True, text=True)
        self.assertEqual(r.returncode,0,r.stderr+r.stdout)
        self.assertIn('Scene deletion smoke passed',r.stdout)
