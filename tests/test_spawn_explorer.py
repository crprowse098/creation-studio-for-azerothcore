"""Read-only discovery and quest objective integration regression checks."""
from pathlib import Path
import unittest, subprocess, shutil

PUBLIC=Path('source/public')
class SpawnExplorer(unittest.TestCase):
    def test_route_and_profile(self):
        page=(PUBLIC/'index.php').read_text()
        self.assertIn("['Creature Spawn Explorer','?view=spawnexplorer'",page)
        self.assertIn("if(isset($_GET['spawn_explorer_api']))sxApi();",page)
        self.assertIn("sxView($sxEmbedded)",page)
        self.assertIn('id="sx-open-quest"',page)
        self.assertIn('id="sx-quest-dialog"',page)
        self.assertIn("!isset($_GET['edit'])&&isset($_GET['spawn_objective'])",page)
        php=(PUBLIC/'spawn-explorer.php').read_text()
        self.assertIn("if(empty($_SESSION['admin']))",php)
        self.assertIn("if(!function_exists('q'))",php)
        self.assertIn('if(!$zones)',php)
        self.assertIn('LIMIT 20001',php)
        self.assertIn("c.position_x BETWEEN ? AND ?",php)
        self.assertIn("c.position_y BETWEEN ? AND ?",php)
        self.assertIn("acore_world.creature",php)
        self.assertIn("acore_world.item_template",php)
        self.assertIn("reference_loot_template",php)
        self.assertIn("if(count($seen)>=25)",php)
        self.assertNotRegex(php,r"""(?i)q\(\s*['"]\s*(INSERT|UPDATE|DELETE|REPLACE|ALTER|DROP)\b""")
        self.assertIn("if(count($out)>=300)",php)
        self.assertIn("is_file(__DIR__.'/viewer/index.html')",php)
        picker=(PUBLIC/'spawn-quest-picker.js').read_text()
        self.assertIn("e.origin!==location.origin||e.source!==frame.contentWindow||!dialog.open",picker)
        self.assertIn("No existing objective was overwritten",picker)
        self.assertIn("tab('Objectives')",picker)
        self.assertIn("parent.postMessage({type:'cs-spawn-objective'",(PUBLIC/'spawn-explorer.js').read_text())
        self.assertIn("creature-preview.php?display=",(PUBLIC/'spawn-explorer.js').read_text())
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_map_and_objective_logic(self):
        script=r"""
const assert=require('node:assert/strict');
const {uv,match,cluster,grouped,kind}=require('./source/public/spawn-explorer.js');
const {nextSlot}=require('./source/public/spawn-quest-picker.js');
const z={x1:100,x2:0,y1:200,y2:100};
const a={id:1,guid:10,name:'Wolf',x:50,y:150,reaction:'hostile',areaId:2,minlevel:5,maxlevel:9};
const b={...a,guid:11,x:50.2,y:150};
const c={...a,id:2,guid:20,name:'Guard',reaction:'friendly',areaId:3};
const d={...a,id:900000,guid:30,custom:true};
assert.deepEqual(uv(a,z),[.5,.5]); assert.equal(kind(d),'custom');
const f={term:'wolf',area:'2',level:'1',kinds:new Set(['hostile'])};
assert(match(a,f));assert(!match(c,f));assert(!match(d,f));assert(!match(a,{...f,area:'3'}));assert(!match(a,{...f,level:'11'}));
assert(match(a,{...f,term:'1'}));assert(!match(a,{...f,term:'11'}));
let cells=cluster([a,b,c,d,{...a,x:999}],z,{x:0,y:0,w:500,h:500},1);
assert.equal(cells.length,1);assert.equal(cells[0].rows.length,4);assert.equal(cells[0].kind,'cluster');
assert.equal(cluster([a,b],z,{x:0,y:0,w:500,h:500},1)[0].rows.length,2);
assert.equal(grouped([a,b,c]).find(x=>x.row.id===1).count,2);
const fields={};for(let i=1;i<=4;i++){fields['RequiredNpcOrGo'+i]={value:'0'};fields['RequiredNpcOrGoCount'+i]={value:'0'};}
fields.RequiredNpcOrGo1.value='2';fields.RequiredNpcOrGoCount1.value='5';
assert.deepEqual(nextSlot(fields,2),{duplicate:true});assert.deepEqual(nextSlot(fields,1),{slot:2});
fields.RequiredNpcOrGoCount2.value='1';assert.deepEqual(nextSlot(fields,1),{slot:3});
fields.RequiredNpcOrGo3.value='-100';fields.RequiredNpcOrGo4.value='100';assert.deepEqual(nextSlot(fields,1),{});
"""
        subprocess.run(['node','-e',script],check=True)
        for name in ['spawn-explorer.js','spawn-quest-picker.js']:
            subprocess.run(['node','--check',str(PUBLIC/name)],check=True)
    @unittest.skipUnless(shutil.which('php'),'PHP unavailable')
    def test_php_scope_and_factions(self):
        for f in ['index.php','spawn-explorer.php']:
            subprocess.run(['php','-l',str(PUBLIC/f)],check=True)
        code=r"""
function q(){} require 'source/public/spawn-explorer.php';
$refs=['parents'=>[12=>0,100=>12,101=>100,200=>13]];
if(sxAreas(12,$refs)!==[12,100,101])exit(1);
[$sql,$args]=sxScope(12,['x1'=>100,'x2'=>0,'y1'=>200,'y2'=>100,'map_id'=>0],$refs);
if($args!==[0,0,100,100,200,12,100,101,12,100,101])exit(2);
if(sxReaction([0,0,6])!=='hostile'||sxReaction([0,6,0])!=='friendly'||sxReaction([0,2,0])!=='mixed'||sxReaction(null)!=='unknown')exit(3);
"""
        subprocess.run(['php','-r',code],check=True)
