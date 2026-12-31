"""3.1.0 visual refinement regression tests (no database or client required)."""
from pathlib import Path
import json
import re
import shutil
import subprocess
import unittest

PUBLIC = Path('source/public')


class CombatLayout(unittest.TestCase):
    def test_preview_layout_and_spell_search(self):
        boss = (PUBLIC / 'worldboss.php').read_text()
        creature = (PUBLIC / 'index.php').read_text()
        ai = (PUBLIC / 'worldboss-ai.php').read_text()
        css = (PUBLIC / 'studio-layout.css').read_text()
        self.assertIn('class="creature-preview-grid"', boss)
        self.assertIn('class="creature-preview-stage"', boss)
        self.assertIn('class="creature-preview-stage"', creature)
        self.assertIn('.creature-preview-stage{height:480px', creature)
        self.assertNotIn('height:350px', boss)
        self.assertIn('id="wbpreview" title="Selected world boss 3D preview" allowfullscreen hidden', boss)
        self.assertIn('name="base" id="wbbase" required', boss)
        self.assertIn('<select id="wbdisplay" disabled>', boss)
        self.assertIn('name="scale" id="wbscale"', boss)
        self.assertRegex(ai, r'class="cs-spell-search".*?</label><button type="button" data-role="find"')
        self.assertIn('align-items:flex-end', css)
        self.assertIn('.cs-spell-search>label>input', css)
        self.assertIn('height:44px', css)
        self.assertIn('studio-layout.css?v=3.8.0',creature)

    @unittest.skipUnless(shutil.which('node'), 'Node unavailable')
    def test_worldboss_preview_selection(self):
        boss = (PUBLIC / 'worldboss.php').read_text()
        # Execute the production preview controller in a small DOM test double.
        script = boss.split('<script src="worldboss-tabs.js?v=370-fantasy4" defer></script><script>', 1)[1].split('function pin(){', 1)[0] + '})();'
        script = re.sub(r'<\?=json_encode\(\(object\)\$models,.*?\?>',
                        json.dumps({'100': [2468, 2469, 2468], '200': [3579]}), script)
        setup = r"""
const assert=require('node:assert/strict');
function element(value=''){
 return {value,hidden:true,options:[],listeners:{},addEventListener(n,fn){this.listeners[n]=fn;},
 replaceChildren(){this.options=[];this.value='';},
 add(option){if(!this.options.length)this.value=option.value;this.options.push(option);},
 removeAttribute(n){delete this[n];}};
}
const elements=Object.fromEntries(['wbbase','wbdisplay','wbpreview','wbpreview-empty','wbpreview-status','wbpreview-open'].map(n=>[n,element()]));
const document={getElementById:n=>elements[n]};
const Option=function(label,value){this.label=label;this.value=value;};
"""
        verify = r"""
const s=elements.wbbase,d=elements.wbdisplay,f=elements.wbpreview,o=elements['wbpreview-open'];
assert(d.disabled && f.hidden && o.hidden);
s.value='100';s.listeners.change();
assert.equal(d.options.length,2);assert.equal(d.value,'2468');
assert(!f.hidden && !o.hidden);
assert(f.src.endsWith('display=2468&entry=100'));assert.equal(o.href,f.src);
d.value='2469';d.listeners.change();assert(f.src.endsWith('display=2469&entry=100'));assert.equal(s.value,'100');
s.value='300';s.listeners.change();assert(d.disabled && f.hidden && o.hidden);assert(!f.src && !o.href);
s.value='200';s.listeners.change();assert(!d.disabled && !f.hidden);assert(f.src.endsWith('display=3579&entry=200'));
"""
        subprocess.run(['node', '-e', setup + script + '\n' + verify], check=True)
