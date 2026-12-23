"""Visual placement geometry, draft/upgrade compatibility, and server smoke."""
import shutil,subprocess,unittest
from pathlib import Path
import release,publishing,maintenance
ROOT=Path(__file__).resolve().parents[1]
class ActorPlacement(unittest.TestCase):
    def test_upgrade_332(self):
        self.assertIn('3.3.2',release.SUPPORTED_VERSIONS)
        old=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.3.2',ai_revision=2,loot_revision=1)
        self.assertEqual(publishing.expected(old),publishing.expected(dict(old,version=release.VERSION)))
        self.assertNotIn('actor-placement.js',dict(maintenance.backup_public_sources(ROOT/'source/public','3.3.2')))
        self.assertIn('actor-placement.js',dict(maintenance.backup_public_sources(ROOT/'source/public',release.VERSION)))
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_geometry(self):
        r=subprocess.run(['node',str(ROOT/'tests/fixtures/actor_placement_geometry.js')],capture_output=True,text=True)
        self.assertEqual(r.returncode,0,r.stdout+r.stderr)
    @unittest.skipUnless(shutil.which('php'),'PHP unavailable')
    def test_server(self):
        r=subprocess.run(['php',str(ROOT/'tests/fixtures/actor_placement_smoke.php')],capture_output=True,text=True)
        self.assertEqual(r.returncode,0,r.stdout+r.stderr)
    def test_wiring(self):
        p=(ROOT/'source/public/placement.php').read_text()
        self.assertIn('psActorLayout();return;',p)
        self.assertIn('psLayoutView($quest,$questRow,$baseRows',p)
        self.assertIn('ps-first-import',p)
        self.assertIn('ps-cursor',p)
        self.assertIn('actor-placement.js?v=3400',p)
        i=(ROOT/'source/public/index.php').read_text()
        self.assertIn("'ps_actor_layout'",i)
        for name in ['standalone.py','maintenance.py']:
            self.assertIn('actor_placement_smoke.php',(ROOT/name).read_text())
