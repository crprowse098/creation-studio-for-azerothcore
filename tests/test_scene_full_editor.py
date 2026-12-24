"""Exercise the real rendered quest form for a published conversation."""
from pathlib import Path
import shutil
import subprocess
import unittest
import release

ROOT=Path(__file__).resolve().parents[1]
PHP=shutil.which('php')


class FullSceneEditor(unittest.TestCase):
    def test_upgrade_contract(self):
        self.assertEqual(release.VERSION,'3.6.0')
        self.assertIn('3.3.0-preview2',release.SUPPORTED_VERSIONS)
        self.assertIn('3.3.0-preview2',release.WRITE_VERSIONS)
        m=(ROOT/'maintenance.py').read_text()
        self.assertIn("meta.get('version')=='3.3.0-preview3' and old.get('version') in ('3.3.0-preview2','3.3.0-preview1')",m)

    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_render_form(self):
        code=r'''
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function token(){echo '<input type="hidden" name="csrf" value="test">';}
function q($sql,$args=[]){throw new Exception('Unexpected DB call');}
function locationRefs(){return ['zones'=>[['id'=>12,'name'=>'Elwynn Forest']]];}
require 'source/public/quest-scene.php';
require 'source/public/quest-planner.php';
$s=file_get_contents('source/public/index.php');
$a=strpos($s,'function fieldHelp(');$b=strpos($s,'function existsId(',$a);
eval(substr($s,$a,$b-$a));
$id=900000;$_GET=['edit'=>$id];
$r=['status'=>'published'];
$d=['LogTitle'=>'Secrets in the Shadows','RewardMoney'=>500,'RewardXPDifficulty'=>3,'RewardItem1'=>889,'RewardAmount1'=>2,'QuestSortID'=>12,'starter'=>240,'ender'=>240,'_scene_requested'=>true,'_scene'=>['name'=>'The Secret Meeting','objective'=>'Listen']];
$a=strpos($s,'<?php else: $isPublished=');
$b=strpos($s,'</form><?php if(isset($_GET[\'edit\']) && $d',$a);
if($a===false||$b===false)throw new Exception('Editor template not found');
$form=substr($s,$a,$b-$a+strlen('</form>'));
$form=preg_replace('/^<\?php else:/','<?php',$form,1);
eval('?>'.$form);
'''
        r=subprocess.run([PHP,'-r',code],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(r.returncode,0,r.stderr+r.stdout[-600:])
        self.assertEqual(r.stderr,'')
        for tab in ('General','Storyline','Personalization','Location','Objectives','Conditions','Rewards','NPCs','Advanced'):
            self.assertIn(f'data-tab="{tab}"',r.stdout)
        for field,value in [('RewardMoney',500),('RewardXPDifficulty',3),('RewardItem1',889),('RewardAmount1',2)]:
            self.assertIn(f'name="{field}" type="number" value="{value}"',r.stdout)
        self.assertIn('name="id" type="number" min="900000" max="999999" value="900000" readonly',r.stdout)
        self.assertIn('name="scene_requested" value="1" checked disabled',r.stdout)
        self.assertIn('Scene &amp; placement →',r.stdout)
        self.assertIn('Save changes</button>',r.stdout)
        self.assertNotIn('scene_story_save',r.stdout)
