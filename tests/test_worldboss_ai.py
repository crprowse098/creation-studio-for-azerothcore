"""3.1 upgrade permissions and PHP SmartAI contract tests."""
from pathlib import Path
import shutil, subprocess, unittest
import release, publishing

class BossAI(unittest.TestCase):
 def test_upgrade_and_recovery_grants(self):
  for prefix in ('acore','maelstrom_acore','sargon_acore','custom'):
   old=dict(world=prefix+'_world',database=prefix+'_creationstudio',version='3.0.0')
   new=dict(old,version=release.VERSION)
   grants=publishing.expected(old)
   target=publishing.expected(new)
   self.assertEqual(target-grants,{'GRANT INSERT, UPDATE, DELETE ON `'+old['world']+'`.`'+table+'`'+publishing.SUFFIX for table in ('smart_scripts','conditions')+publishing.OBJECT_TABLES+publishing.POI_TABLES+publishing.NPC_SERVICE_TABLES})
   def sql(query):
    if query.startswith('SHOW'):return '\n'.join(grants)
    if query.startswith('SELECT ENGINE'):return 'InnoDB'
    if query.startswith('GRANT'):grants.add(query)
    if query.startswith('REVOKE'):grants.remove(query.replace('REVOKE ','GRANT ',1).replace(' FROM ',' TO '))
   publishing.apply(new,sql);self.assertEqual(grants,target)
   publishing.apply(old,sql);self.assertEqual(grants,publishing.expected(old))
   with self.assertRaisesRegex(ValueError,'smart_scripts'):
    publishing.validate_world(new,lambda q:'MyISAM' if 'smart_scripts' in q else 'InnoDB')
 def test_integration_points(self):
  boss=Path('source/public/worldboss.php').read_text()
  for needle in ('wbAiView($p)','wbAiRows($_POST','wbAiApply($id,$guid','wbAiApply($id,$r[\'guid\'],[],$p)','wbAiApply($id,$r[\'guid\'],$p[\'abilities\'],$old)'):
   self.assertIn(needle,boss)
  self.assertIn('wbSpellSearch();',Path('source/public/index.php').read_text())
  self.assertIn('downgrade requires manual migration',Path('maintenance.py').read_text())
 @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
 def test_php_compile_and_guards(self):
  subprocess.run(['php','-l','source/public/worldboss-ai.php'],check=True)
  subprocess.run(['php','-l','source/public/worldboss.php'],check=True)
  subprocess.run(['php','-r',r'''
function q($sql,$args=[]){throw new Exception('Unexpected query');}
require 'source/public/worldboss-ai.php';
$valid=fn($id)=>$id===42;
$base=['spell'=>42,'trigger'=>'timer','target'=>'random','initial'=>5,'repeat'=>15,'health'=>50,'cast'=>'triggered'];
$abilities=wbAiRows([$base,array_replace($base,['trigger'=>'health','target'=>'self']),array_replace($base,['trigger'=>'aggro'])],$valid);
$rows=wbAiCompile(900001,$abilities);
if(count($rows)!==3||$rows[0]['event_param1']!==5000||$rows[0]['event_param3']!==15000||$rows[0]['target_type']!==5||$rows[0]['action_param2']!==2||$rows[1]['event_flags']!==1||$rows[1]['event_param2']!==50||$rows[1]['target_type']!==1||$rows[2]['event_type']!==4)exit(1);
foreach([['spell'=>43],['repeat'=>0],['target'=>'everyone'],['trigger'=>'health','health'=>100],['cast'=>'invalid']] as $bad){try{wbAiRows([array_replace($base,$bad)],$valid);exit(2);}catch(Exception $e){}}
if(wbAiHash([['id'=>1,'value'=>'1']])!==wbAiHash([['value'=>1,'id'=>'1']]))exit(3);
if(wbAiHash($rows)===wbAiHash(array_slice($rows,1)))exit(4);
'''],check=True)
