"""Preview 7.3: installer integration and write boundaries."""
from pathlib import Path
import tempfile
import unittest
import maintenance

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class PortalRevision(unittest.TestCase):
    def test_draft_actions_and_republish_confirmation(self):
        p=(PUBLIC/'portal-studio.php').read_text()
        index=(PUBLIC/'index.php').read_text()
        for action in ('cp_stage','cp_discard','cp_publish','cp_check'):
            self.assertIn("'"+action+"'",index)
        self.assertIn("'cp_new_publish','cp_publish','cp_delete'", index)
        self.assertIn('cpCheckRevision($group[$root],$pending',p)
        staging=p.split("if($a==='cp_stage'){",1)[1].split("if(!$pending)",1)[0]
        self.assertIn('cpRevisionLog',staging)
        self.assertNotIn('cpWrite',staging)
        self.assertNotIn('cpRepublish',staging)
        self.assertIn("if(($_POST['offline']??'')!=='1')",p)
        self.assertIn("Export published",p)
        self.assertIn("right-click",p)
        self.assertIn("Check ownership",p)
    def test_republish_guards_and_ids(self):
        p=(PUBLIC/'portal-studio.php').read_text()
        update=p.split('function cpRepublish(',1)[1].split('function cpAction(',1)[0]
        self.assertLess(update.index('cpGuard'),update.index('cpRemove'))
        self.assertLess(update.index('cpGuard'),update.index('cpWrite'))
        self.assertIn('if(isset($old[$id]))',p)
        self.assertIn("cpUpdate('gameobject',$rows['spawn'],'guid',$guid)",p)
        self.assertIn("'snapshot'=>cpNormalizedSnapshot($snapshot)",p)
        self.assertIn('cpLegacySnapshot',p)
        self.assertIn('No rows changed.',p)
        self.assertIn("if(!cpClick($r))",p)
        self.assertIn("if($rows['script']!==null)",p)
    def test_rollback_guard(self):
        with tempfile.TemporaryDirectory() as t:
            old=Path(t)/'portal.php'
            old.write_text("const CS_PORTAL_FORMAT_ARRIVALS='creation-studio-portal/2';")
            with self.assertRaisesRegex(ValueError,'portal drafts and disabled states'):
                maintenance.verify_portal_arrival_rollback(PUBLIC/'portal-studio.php',old)
    def test_fixture_preflight(self):
        p=(ROOT/'tests/fixtures/portal_precision_smoke.php').read_text()
        for marker in ('Legacy reconstructs exact known ownership','Unauthorized teleport on disabled portal rejected','Existing linked IDs preserved','External name change rejected','older published'):
            self.assertIn(marker,p)
        for path in ('maintenance.py','standalone.py'):
            self.assertIn('portal_precision_smoke.php',(ROOT/path).read_text())
