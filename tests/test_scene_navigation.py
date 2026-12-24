"""Scene placement must retain normal sidebar outside the editor's iframe."""
from pathlib import Path
import re
import shutil
import subprocess
import unittest

SOURCE = Path(__file__).resolve().parents[1] / 'source/public/index.php'


class SceneNavigation(unittest.TestCase):
    def test_quest_placement_opens_quest_studio(self):
        s = SOURCE.read_text()
        self.assertIn("$questPlacement = $view==='placement' && !empty($_GET['quest']);", s)
        self.assertIn("in_array($view,['dashboard','editor','chains','delete','packages','questmarkers','collections']) || $questPlacement", s)
        self.assertIn("['Quest Dashboard','?view=dashboard',$view==='dashboard' || $questPlacement]", s)
        self.assertIn("in_array($view,['creatures','creatureedit','bosses','placement','items']) && !$questPlacement", s)
        route = s.split("<?php elseif($view==='placement'):", 1)[1].split("psView();", 1)[0]
        self.assertIn(".cs-embedded-placement .shell>aside{display:none!important}", route)
        self.assertIn("if(window.self!==window.top)", route)
        self.assertNotIn("<style>aside{display:none", route)

    @unittest.skipUnless(shutil.which('node'), 'Node is unavailable')
    def test_iframe_detection(self):
        s = SOURCE.read_text()
        js = re.search(r'<script>(if\(window\.self!==window\.top\).*?)</script>', s).group(1)
        subprocess.run(['node', '-e', '''
const vm=require("vm");
for (const embedded of [false,true]) {
  const self={}, classes=[];
  vm.runInNewContext(process.argv[1], {
    window:{self,top:embedded?{}:self},
    document:{documentElement:{classList:{add:v=>classes.push(v)}}}
  });
  if(classes.length!==(embedded?1:0)) process.exit(1);
}
''', js], check=True)
