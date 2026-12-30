"""Preserve item publishing rules while aligning its appearance workspace."""
from pathlib import Path
import re
import shutil
import subprocess
import unittest

ROOT=Path(__file__).resolve().parents[1]
SOURCE=ROOT/'source/public/item-creator.php'
class ItemCreatorLayout(unittest.TestCase):
    def test_layout_and_form_contract(self):
        s=SOURCE.read_text()
        self.assertIn('class="panel boss-workspace item-workspace"',s)
        self.assertIn('class="creature-preview-grid"',s)
        self.assertIn('id="ic-source"',s)
        self.assertIn('id="ic-preview-frame"',s)
        self.assertIn('Clone selected item',s)
        self.assertIn('Use appearance only',s)
        self.assertIn('name="base" value="<?=$base?>"',s)
        self.assertIn('name="clear_links" value="1"',s)
        self.assertNotIn('name="offline" value="1" required',s)
        self.assertIn("deployRequire('item',$draftId)",s)
        self.assertIn('value="<?=$edit?\'ic_edit\':\'ic_create\'?>"',s)
        self.assertIn("if(generation!==seq",s)
        self.assertIn("display.value=String(item.display)",s)
        self.assertIn("ref_api:'detail',kind:'item'",s)

    @unittest.skipUnless(shutil.which('node'),'Node CLI unavailable')
    def test_inline_js_syntax(self):
        js=SOURCE.read_text().split('<script>')[-1].split('</script>')[0]
        js=re.sub(r'<\?=.*?\?>','null',js,flags=re.S)
        r=subprocess.run(['node','--check','-'],input=js,text=True,capture_output=True)
        self.assertEqual(r.returncode,0,r.stderr)

    @unittest.skipUnless(shutil.which('node'),'Node CLI unavailable')
    def test_preview_state(self):
        r=subprocess.run(['node',str(ROOT/'tests/fixtures/item_creator_state.js')],capture_output=True,text=True)
        self.assertEqual(r.returncode,0,r.stderr+r.stdout)
        self.assertIn('Item creator state checks passed',r.stdout)

    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_render(self):
        p=subprocess.run(['php',str(ROOT/'tests/fixtures/item_creator_layout.php')],capture_output=True,text=True)
        self.assertEqual(p.returncode,0,p.stderr+p.stdout)
        self.assertIn('Item creator layout passed',p.stdout)
