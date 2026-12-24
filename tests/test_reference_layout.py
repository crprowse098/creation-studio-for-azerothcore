"""Reference creature detail order and existing ability interactions."""
from pathlib import Path
import shutil
import subprocess
import unittest


class ReferenceLayout(unittest.TestCase):
    @unittest.skipUnless(shutil.which('node'), 'Node unavailable')
    def test_creature_detail_order_and_ability_lookup(self):
        subprocess.run(['node', '-e', r"""
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
class Node{
 constructor(tag,text=''){this.tag=tag;this.textContent=text;this.children=[];this.style={};this.className='';this.classList={add:c=>this.className+=' '+c};}
 append(...nodes){for(const n of nodes){n.parentElement=this;this.children.push(n);}}
 replaceChildren(...nodes){this.children=[];this.append(...nodes);}
 setAttribute(k,v){this[k]=v;}
}
const ids={};['ref-results','ref-detail','ref-status','ref-quality','ref-category','ref-search','ref-tabs','ref-filters','ref-term'].forEach(id=>ids[id]=new Node('div'));
ids['ref-term'].value='';
const clipboard=[];
const document={getElementById:id=>ids[id],createElement:tag=>new Node(tag),createTextNode:t=>new Node('#text',t),readyState:'loading',addEventListener(){}};
const creature={entry:17136,name:'Boulderfist Warrior',minlevel:65,maxlevel:66,rank:0,faction:45,npcflag:0,spawn_count:26,models:[18356,18357]};
const ctx={document,location:{search:'?abilities=1'},URLSearchParams,navigator:{clipboard:{writeText:async t=>clipboard.push(t)}},fetch:async url=>{const mode=new URLSearchParams(url.slice(1)).get('ref_api');return {ok:true,json:async()=>mode==='abilities'?{rows:[{name:'Dual Wield',id:30798,sources:['Template spell slot 1']},{name:'Shoulder Charge',id:31994,sources:['SmartAI cast (template)']}],creature:{AIName:'SmartAI',ScriptName:''},notes:['Test note']}:creature};}};
vm.createContext(ctx);
let code=fs.readFileSync('source/public/reference.js','utf8').replace("$('ref-search').onsubmit=", "globalThis.testShow=(type,id)=>{kind=type;return show(id);};$('ref-search').onsubmit=");
vm.runInContext(code,ctx);
function descendants(n){return [n,...n.children.flatMap(descendants)];}
(async()=>{
await ctx.testShow('creature',17136);
await new Promise(resolve=>setImmediate(resolve));
let d=ids['ref-detail'],tags=d.children.map(n=>n.tag);
assert.deepEqual(tags,['h2','label','iframe','dl','section']);
assert.equal(d.children[2].src,'creature-preview.php?display=18356&entry=17136');
const selector=d.children[1].children[0];selector.value=18357;selector.onchange();
assert.equal(d.children[2].src,'creature-preview.php?display=18357&entry=17136');
const facts=d.children[3];assert.equal(facts.className,'ref-creature-facts');
assert.deepEqual(facts.children.map(n=>n.children[0].textContent),['Entry ID','Level','Rank','Faction','NPC flags','Static spawns']);
assert.deepEqual(facts.children.map(n=>n.children[1].textContent),['17136','65 – 66','0','45','0','26']);
await facts.children[0].children[1].children[0].onclick();assert.equal(clipboard[0],'17136');
const abilities=d.children[4];assert.equal(abilities.className,'ref-abilities');
assert(descendants(abilities).some(n=>n.textContent==='2 linked spells'));
const spell=descendants(abilities).find(n=>n['aria-label']==='Copy spell ID 31994');await spell.onclick();assert.equal(clipboard[1],'31994');
let filter=descendants(abilities).find(n=>n.type==='search');filter.value='shoulder';filter.oninput();
assert(descendants(abilities).find(n=>n.className==='ref-ability-row').hidden);
creature.models=[];await ctx.testShow('creature',17136);await new Promise(resolve=>setImmediate(resolve));assert.deepEqual(d.children.map(n=>n.tag),['h2','p','dl','section']);
await ctx.testShow('object',17136);assert.deepEqual(d.children.map(n=>n.tag),['h2','dl','button']);assert.equal(d.children[1].children[0].textContent,'Entry ID');
})().catch(e=>{console.error(e);process.exitCode=1;});
"""],check=True)

    def test_responsive_styles_and_cache_version(self):
        css=Path('source/public/reference.css').read_text()
        php=Path('source/public/reference.php').read_text()
        self.assertIn('grid-template-columns:repeat(3,minmax(0,1fr))',css)
        self.assertIn('grid-template-columns:repeat(2,minmax(0,1fr))',css)
        self.assertIn('reference.css?v=360-final-preview',php)
        self.assertIn('reference.js?v=360-final-preview',php)

    @unittest.skipUnless(shutil.which('node'), 'Node unavailable')
    def test_item_preview_first(self):
        subprocess.run(['node','--check','source/public/reference.js'],check=True)
        subprocess.run(['node','tests/fixtures/reference_item_preview_order.js'],check=True)
