"""Fantasy Preview 4: action and movement-card presentation contracts."""
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class ActionHierarchyTests(unittest.TestCase):
    def test_card_guard_and_pending_status(self):
        placement=(PUBLIC/'placement.php').read_text()
        movement=(PUBLIC/'worldboss-movement.php').read_text()
        self.assertIn('$canEditMovement=!$stationary&&(!empty($p[\'gps_manual\'])||$hasMaps);',placement)
        self.assertIn("$movementHref=$canEditMovement?'?view=placement&creature='",placement)
        self.assertIn("wbMovementCard($stationary?['mode'=>'stationary']",placement)
        self.assertIn("$p['_pending_movement']??null,$movementNote,false",placement)
        self.assertIn('cs-movement-art" data-art="patrol" aria-hidden="true"',movement)
        self.assertIn('cs-action cs-action-primary cs-movement-action',movement)
        self.assertIn('if($href!==null)',movement)
        self.assertIn('Unpublished changes',movement)
        self.assertIn("wbMovementPending($saved,$pending)",movement)
        card=movement.split('function wbMovementCard',1)[1].split('function wbMovementView',1)[0]
        self.assertNotIn("q(",card)
        self.assertNotIn("$_POST",card)
        self.assertIn("href=\"<?=h($href)?>\"",card)
        self.assertIn("wbMovementSummary($pending)",card)

    def test_consistent_primary_secondary_and_destructive_actions(self):
        css=(PUBLIC/'fantasy-theme.css').read_text()
        for marker in ['.cs-action-primary','.cs-action-danger','.cs-status-published','.cs-status-modified','.cs-status-disabled','.cs-movement-art','main a.cs-movement-action', 'min-height:44px','@container studio-workspace (max-width:620px)']:
            self.assertIn(marker,css)
        for filename in ('index.php','combat.php','item-creator.php','worldboss.php','portal-studio.php','placement.php','revisions.php','quest-packages.php','quest-collection.php','quest-poi.php'):
            self.assertIn('cs-action', (PUBLIC/filename).read_text(),filename)
        for filename in ('index.php','portal-studio.php','worldboss.php'):
            self.assertIn('cs-status-modified',(PUBLIC/filename).read_text())
        install=(ROOT/'installer/index.html').read_text()
        self.assertIn("const maintTone=title=>",install)
        self.assertIn("b.className=maintTone(title)",install)
        self.assertIn("input.value!==phrase",install)
        self.assertIn("DELETE DATABASE ",install)
        self.assertIn("b.disabled=true",install)

    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_worldboss_movement_shortcut_and_default_tab(self):
        boss=(PUBLIC/'worldboss.php').read_text()
        self.assertIn("'#wb-pane-movement'",boss)
        self.assertIn("wbMovementPending($d['movement']??[]",boss)
        script=(PUBLIC/'worldboss-tabs.js').read_text()
        stub=r"""
const assert=require('node:assert/strict');
function run(hash){
 const script=SCRIPT;
 const keys=['appearance','combat','movement','schedule'];
 const tabs=keys.map(key=>({dataset:{pane:key},setAttribute(name,v){this[name]=v},addEventListener(name,fn){this[name]=fn},focus(){}}));
 const panes=keys.map(key=>({id:'wb-pane-'+key,setAttribute(name,v){this[name]=v}}));
 const nav={querySelectorAll:()=>tabs,setAttribute(){},hidden:true};
 const form={querySelector:()=>nav,querySelectorAll:()=>panes,addEventListener(name,fn){this[name]=fn}};
 const document={getElementById:()=>form},location={hash};
 eval(script);
 return {tabs,panes,nav};
}
for(const [hash,expected] of [['','appearance'],['#wb-pane-movement','movement'],['#arbitrary','appearance']]){
 const {tabs,panes,nav}=run(hash);
 assert.equal(nav.hidden,false);
 assert.equal(tabs.find(t=>t['aria-selected']==='true').dataset.pane,expected);
 assert.equal(panes.find(p=>p.hidden===false).id,'wb-pane-'+expected);
 tabs[1].click();
 assert.equal(panes.find(p=>p.hidden===false).id,'wb-pane-combat');
}
"""
        import json
        subprocess.run(['node','-e',stub.replace('SCRIPT',json.dumps(script))],check=True)
