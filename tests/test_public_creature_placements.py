"""Public spawn preview: ownership and phase-free objective contracts."""
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class PublicCreaturePlacements(unittest.TestCase):
    def test_public_spawn_contract(self):
        p=(PUBLIC/'placement.php').read_text()
        index=(PUBLIC/'index.php').read_text()
        self.assertIn('Creature Locations &amp; Spawns',p)
        self.assertIn('Place this creature in the world',index)
        self.assertIn('Location &amp; spawns',index)
        self.assertIn('psRequirePlacementCreature($entry,0)',p)
        self.assertNotIn('Only rank 3 world bosses may have public placements',p)
        self.assertIn('VALUES (?,?,?,?,1,1,?,?,?,?,?,?,0,0)',p)
        self.assertIn('if(creatureQuestRefs($entry))throw',p)
        self.assertIn("DELETE FROM acore_world.creature WHERE id=? AND guid=?",p)
        self.assertIn("name=\"action\" value=\"ps_unpublish\"",p)
        self.assertIn("'ps_publish','ps_unpublish'",index)
        self.assertIn("if(wbOwned($entry))return",p)
        self.assertIn("if(csSceneOwner($entry))return",p)
        self.assertIn('name="context_creature"',p)

    def test_public_objectives_do_not_need_phasing(self):
        p=(PUBLIC/'encounters.php').read_text()
        self.assertIn('c.phaseMask=1',p)
        self.assertIn("c.Comment=CONCAT('Content Studio placement ',p.id)",p)
        self.assertIn('c.guid=p.guid',p)
        self.assertIn('if(!csPublicSpawnExists($entry))',p)
        self.assertLess(p.index('if(!$rs){if($required)'),p.index('[$s,$dbcUsed]=csPhaseSeed()'))
        self.assertIn('csPrivateObjectiveEntries($pending)',(PUBLIC/'index.php').read_text())
        self.assertIn('pkPublicRead($id)',(PUBLIC/'quest-packages.php').read_text())

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_phase_free_objective(self):
        for name in ('placement.php','encounters.php','index.php','quest-packages.php'):
            subprocess.run(['php','-l',str(PUBLIC/name)],check=True,capture_output=True)
        result=subprocess.run(['php',str(ROOT/'tests/fixtures/public_creature_placements.php')],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(result.returncode,0,result.stdout+result.stderr)
