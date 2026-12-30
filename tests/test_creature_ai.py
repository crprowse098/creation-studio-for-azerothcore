"""Expanded combat AI grant upgrade, editor wiring and compilation."""
from pathlib import Path
import shutil, subprocess, unittest
import publishing, release

class CreatureAI(unittest.TestCase):
 def test_same_version_grant_upgrade(self):
  old=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version=release.VERSION)
  new=dict(old,ai_revision=2)
  grants=publishing.expected(old)
  self.assertEqual(publishing.expected(new)-grants,{'GRANT INSERT, UPDATE, DELETE ON `maelstrom_acore_world`.`creature_text`'+publishing.SUFFIX})
  def sql(query):
   if query.startswith('SHOW'):return '\n'.join(grants)
   if query.startswith('SELECT ENGINE'):return 'InnoDB'
   if query.startswith('GRANT'):grants.add(query)
   if query.startswith('REVOKE'):grants.remove(query.replace('REVOKE ','GRANT ',1).replace(' FROM ',' TO '))
  publishing.apply(new,sql);publishing.verify(new,grants)
  publishing.apply(old,sql);publishing.verify(old,grants)
  with self.assertRaisesRegex(ValueError,'creature_text'):
   publishing.validate_world(new,lambda q:'MyISAM' if 'creature_text' in q else 'InnoDB')
 def test_wiring(self):
  index=Path('source/public/index.php').read_text()
  for part in ("wbAiView($newDraft??[],false)","wbAiPosted()","'ai_base'=>$ai","wbAiApply($id,0,$rules,$ai)","['_studio_ai']","wbAiApply($new,0,$rules,[])"):
   self.assertIn(part,index)
  self.assertIn('wbAiView(',Path('source/public/combat.php').read_text())
  self.assertIn('ai_revision=2',Path('standalone.py').read_text())
  self.assertIn('ai_revision=2',Path('installation_identity.py').read_text())
 @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
 def test_compile(self):
  for name in ('worldboss-ai.php','index.php','combat.php','worldboss.php'):
   subprocess.run(['php','-l','source/public/'+name],check=True)
  subprocess.run(['php','-r',r'''
function q($sql,$args=[]){throw new Exception('Unexpected query');}
require 'source/public/worldboss-ai.php';
$spell=fn($id)=>$id===42;$summon=fn($id)=>$id===123;
$rules=wbAiRows([
 ['spell'=>42,'kind'=>'spell','trigger'=>'timer','target'=>'victim','initial'=>5,'repeat'=>15,'chance'=>75],
 ['kind'=>'summon','entry'=>123,'trigger'=>'health','health'=>50,'target'=>'random','lifetime'=>30,'chance'=>100],
 ['kind'=>'talk','text'=>'Prepare yourself!','channel'=>'yell','trigger'=>'aggro','chance'=>80]
],$spell,$summon);
$r=wbAiCompile(900001,$rules);$t=wbAiTextCompile(900001,$rules);
if($r[0]['event_chance']!==75||$r[1]['action_type']!==12||$r[1]['action_param2']!==3||$r[1]['action_param3']!==30000||$r[1]['action_param4']!==1||$r[2]['action_type']!==1||$r[2]['action_param1']!==2||$t[0]['GroupID']!==2||$t[0]['Type']!==14)exit(1);
if(wbAiFingerprint($r,[])!==wbAiHash($r)||wbAiFingerprint($r,$t)===wbAiHash($r))exit(2);
foreach([['kind'=>'summon','entry'=>900001,'trigger'=>'aggro','target'=>'victim','lifetime'=>30],['kind'=>'summon','entry'=>123,'trigger'=>'timer','target'=>'victim','initial'=>5,'repeat'=>10,'lifetime'=>30],['kind'=>'talk','text'=>'','trigger'=>'aggro'],['spell'=>42,'trigger'=>'aggro','target'=>'self','chance'=>101]] as $bad){try{wbAiRows([$bad],$spell,$summon);exit(3);}catch(Exception $e){}}
'''],check=True)
