"""Regression checks for the 3.6.1 final preview workspace."""
from pathlib import Path
import shutil, subprocess, unittest
P=Path(__file__).resolve().parents[1]/'source/public'
class FinalPreviewUI(unittest.TestCase):
    def test_creature_edit_route(self):
        index=(P/'index.php').read_text(); combat=(P/'combat.php').read_text()
        self.assertIn('view=creatureedit&amp;cid=',index)
        self.assertIn("elseif($view==='creatureedit'): csCreatureEditView()",index)
        self.assertNotIn("csCombatForm($cid,$r,$refs",index)
        self.assertIn('!managedCreature($id)||wbOwned($id)',combat)
        self.assertIn("$owner['status']==='published'",combat)
        self.assertIn('value="cm_edit"',combat)
        self.assertIn('name="shared_confirm" value="1" required',combat)
        self.assertIn("revRead('creature',$id)",combat)
        for name in ['general','combat','abilities','loot']:
            self.assertIn('id="ce-panel-'+name+'"',combat)
        self.assertIn('wbAiView(',combat);self.assertIn('wbLootView(',combat)
        self.assertIn("revButtons('creature',$cid)",index)
    def test_object_drafts_without_removing_quest_validation(self):
        index=(P/'index.php').read_text(); planner=(P/'quest-planner.php').read_text()
        self.assertIn("'Game Object Studio',",index)
        self.assertIn('goStudioView();',index)
        self.assertNotIn('goStudioAction($a)',index)
        self.assertIn('goBuilderAction($a)',index)
        self.assertIn("['go_create','go_move'],true))throw",index)
        self.assertIn('goStudioValidateQuest(',index)
        self.assertNotIn('?view=objects',planner)
        for key in ['cc_save','cc_repair','poi_save','pk_import']:
            self.assertIn(key,index)
        self.assertTrue((P/'gameobject-studio.php').is_file())
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_tab_interaction(self):
        subprocess.run(['node',str(P.parents[1]/'tests/fixtures/creature_edit_state.js')],check=True)
