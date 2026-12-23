"""Verify the 3.5.0 tab workspace without altering existing POST contracts."""
import re
import shutil
import subprocess
import unittest
from pathlib import Path

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class PlacementTabs(unittest.TestCase):
    def test_markup_and_form_contract(self):
        p=(PUBLIC/'placement.php').read_text()
        s=(PUBLIC/'quest-scene.php').read_text()
        scene=s.split('function csSceneView(',1)[1]
        self.assertIn("'location'=>'Location & Actors','actors'=>'Visual Actor Placement','director'=>'Scene Director','routes'=>'Route Planner'",p)
        self.assertLess(p.index('id="psmap"'),p.index('id="placement-pane-actors"'))
        self.assertLess(p.index('id="placement-pane-actors"'),p.index('psLayoutView($quest,$questRow,$baseRows'))
        form=scene.split('<form method="post" id="scene-form"',1)[1].split('</form>',1)[0]
        for id in ['placement-pane-director','placement-pane-routes','scene-lines','scene-local-planner']:
            self.assertIn(f'id="{id}"',form)
        self.assertLess(form.index('id="scene-lines"'),form.index('id="placement-pane-routes"'))
        for name in ['speaker[]','delay[]','dialogue[]','route_x[]','route_y[]','route_x2[]','route_y2[]','actor_ack']:
            self.assertIn(f'name="{name}"',form)
        self.assertIn('name="action" value="scene_save"',form)
        self.assertIn("data-start-tab",p)
        self.assertIn('ps_actor_layout',p)
        self.assertIn('actor-placement.js?v=3400-tabs',p)
        self.assertIn('quest-scene.js?v=3400-tabs',scene)

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_switching_tabs(self):
        r=subprocess.run(['node',str(ROOT/'tests/fixtures/placement_tab_state.js')],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(r.returncode,0,r.stdout+r.stderr)
