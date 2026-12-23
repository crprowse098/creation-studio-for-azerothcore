"""Published-scene actor reservation, publication and rollback checks."""
import shutil,subprocess,tempfile,unittest
from pathlib import Path
from unittest.mock import patch
import studio_schema as m
ROOT=Path(__file__).resolve().parents[1]
META=dict(auth='acore_auth',world='maelstrom_acore_world',characters='maelstrom_acore_characters',realm_id=2,database='maelstrom_acore_creationstudio')
class ActorAddition(unittest.TestCase):
    def test_rollback_guard(self):
        with tempfile.TemporaryDirectory() as tmp:
            p=Path(tmp);(p/'quest-scene.php').write_text('<?php const CS_SCENE_VISIBILITY_FEATURE=1;')
            with patch.object(m.rd,'sql',return_value='1') as sql:
                with self.assertRaisesRegex(ValueError,'actor reservations'):
                    m.verify_rollback_actor_additions(META,p)
                self.assertIn('$._pending_revision._scene_added',sql.call_args.args[0])
                self.assertIn('$._scene_added_published',sql.call_args.args[0])
            with patch.object(m.rd,'sql',return_value='0'):
                m.verify_rollback_actor_additions(META,p)
            (p/'quest-scene.php').write_text('<?php const CS_SCENE_ADDITION_FEATURE=1;')
            with patch.object(m.rd,'sql') as sql:
                m.verify_rollback_actor_additions(META,p)
                sql.assert_not_called()
    def test_wiring_and_publish_order(self):
        s=(ROOT/'source/public/quest-scene.php').read_text()
        page=(ROOT/'source/public/placement.php').read_text()
        self.assertIn('label="Available custom creatures"',page)
        self.assertIn('value="new:<?=h($c[\'entry\'])?>"',page)
        self.assertIn('Save new actor draft',page)
        stage=s[s.index('function csSceneAddActorDraft('):s.index('function csSceneDiscardAdded(')]
        self.assertLess(stage.index('csSceneCheckActors('),stage.index('INSERT INTO placement_drafts'))
        self.assertNotIn('INSERT INTO acore_world',stage)
        pub=s[s.index('function csScenePublishRevision('):s.index('function csSceneRestoreFields(')]
        self.assertLess(pub.index('csSceneValidateLive('),pub.index('csSceneCheckActors('))
        self.assertLess(pub.index('csSceneCheckActors('),pub.index('INSERT INTO acore_world.creature'))
        self.assertLess(pub.index('INSERT INTO acore_world.creature'),pub.index('Added quest scene actors'))
        self.assertIn("['phase']=(int)$phaseSource['phase']",pub)
        self.assertNotIn('INSERT INTO acore_world.spell_dbc',pub)
        self.assertIn('csSceneDiscardAdded($id,$pending)',(ROOT/'source/public/index.php').read_text())
        self.assertIn('csSceneMergeActorSnapshots($original,$old',s)
        for f in ['standalone.py','maintenance.py']:
            self.assertIn('scene_actor_addition_smoke.php',(ROOT/f).read_text())
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_reservation(self):
        p=subprocess.run(['php',str(ROOT/'tests/fixtures/scene_actor_addition_smoke.php')],capture_output=True,text=True)
        self.assertEqual(p.returncode,0,p.stderr+p.stdout)
