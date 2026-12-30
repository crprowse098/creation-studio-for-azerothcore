"""Preview 4: real PHP compilation, safe object template contracts, and chain mutations."""
import unittest, shutil, subprocess
from pathlib import Path
import release, publishing, maintenance
PHP=shutil.which('php')
ROOT=Path(__file__).resolve().parents[1]
class WorldbuildingPreview(unittest.TestCase):
    def test_preview3_upgrade(self):
        m=dict(world='maelstrom_acore_world',database='maelstrom_acore_creationstudio',version='3.3.0-preview3',ai_revision=2)
        old=publishing.expected(m)
        target=publishing.expected(dict(m,version=release.VERSION))
        self.assertEqual(target-old,{f'GRANT INSERT, UPDATE, DELETE ON `maelstrom_acore_world`.`{t}`'+publishing.SUFFIX for t in publishing.OBJECT_TABLES+publishing.POI_TABLES+publishing.NPC_SERVICE_TABLES})
        self.assertTrue(old<target)
        self.assertTrue(set(maintenance.OBJECT_PUBLIC_FILES).isdisjoint(dict(maintenance.backup_public_sources(Path('/tmp/old'),m['version']))))
        self.assertIn('Published Game Object Studio content remains',(ROOT/'lifecycle.py').read_text())
    @unittest.skipUnless(PHP,'PHP unavailable')
    def test_compiler(self):
        script=r'''
function q($s,$a=[]){throw new Exception('Unexpected DB query');}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
function ck($v,$why){if(!$v)throw new Exception($why);}
function rejects($fn){try{$fn();}catch(Exception $e){return;}throw new Exception('Expected rejection');}
require 'source/public/quest-scene.php';
require 'source/public/gameobject-studio.php';
$actors=csSceneActors([
['id'=>1,'guid'=>1001,'payload'=>json_encode(['entry'=>900011,'map'=>0,'zone'=>12,'x'=>100,'y'=>200,'z'=>15])],
['id'=>2,'guid'=>1002,'payload'=>json_encode(['entry'=>900012,'map'=>0,'zone'=>12,'x'=>103,'y'=>200,'z'=>15])]
]);
$s=['name'=>'Meeting','objective'=>'Witness the meeting','leader'=>1,'radius'=>15,'completion_radius'=>25,'lines'=>[
['speaker'=>1,'delay'=>0,'channel'=>'say','text'=>'Hi'],
['speaker'=>2,'delay'=>1,'kind'=>'gesture','emote'=>66],
['speaker'=>1,'delay'=>2,'kind'=>'face','destination'=>2],
['speaker'=>2,'delay'=>2,'kind'=>'move','destination'=>1],
['speaker'=>2,'delay'=>6,'kind'=>'wait'],
['speaker'=>2,'delay'=>2,'channel'=>'say','text'=>'Goodbye']]];
$n=csSceneNormalize($s,$actors);ck($n['version']===2,'version');$c=csSceneCompile(900001,$n,$actors);
$time=0;$actions=[];foreach($c['scripts'] as $r)if($r['source_type']===9){$time+=$r['event_param1'];$actions[]=$r['action_type'];if($r['action_type']===201)ck($r['target_param1']===1002&&in_array($r['target_x'],[100,103]),'move target');}
ck($time===1000*csSceneDuration($n),'timeline duration');
ck($actions===[1,5,66,201,1,201,66,15],'compiled action sequence');
ck(count($c['texts'])===2,'only talk creates creature text');
$bad=$s;$bad['lines'][4]['delay']=3;rejects(fn()=>csSceneNormalize($bad,$actors));
$bad=$s;$bad['lines'][3]['speaker']=1;rejects(fn()=>csSceneNormalize($bad,$actors));
$bad=$s;$bad['lines'][1]['emote']=999;rejects(fn()=>csSceneNormalize($bad,$actors));
$r=goStudioTemplate(900001,10,123,'Clue',1,900005);ck($r['data1']===900005&&$r['ScriptName']===''&&$r['AIName']==='','native quest object');
ck(goStudioTemplate(900002,9,123,'Page',1)['data0']===900002,'readable');
$r=goStudioTemplate(900003,3,123,'Chest',1);ck($r['data1']===900003&&$r['data3']===1,'chest');
ck(goStudioTemplate(900004,5,123,'Deco',1)['data1']===0,'decoration');
rejects(fn()=>goStudioTemplate(900004,22,123,'Unknown',1));
echo 'ok';
'''
        p=subprocess.run([PHP,'-r',script],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(p.returncode,0,p.stderr+p.stdout)
        self.assertEqual(p.stdout,'ok')
    @unittest.skipUnless(PHP,'PHP unavailable')
    def test_chain_mutation_and_external_link_guard(self):
        script=r'''
function num($v,$min,$max){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('bad id');return (int)$v;}
class Result {function __construct(public $rows){} function fetchAll($mode){return $this->rows;}}
function q($s,$a=[]){global $rows,$writes;if(str_starts_with($s,'SELECT'))return new Result($rows);$writes[$a[1]]=json_decode($a[0],true);return new Result([]);}
require 'source/public/quest-planner.php';
$rows=[];$writes=[];foreach([900001,900002,900003] as $id)$rows[]=['id'=>$id,'status'=>'draft','payload'=>json_encode(['LogTitle'=>"Quest $id",'RewardMoney'=>99])];
qpChainStage(['900003','900001','900002']);
if($writes[900003]['NextQuestID']!==900001||$writes[900001]['PrevQuestID']!==900003||$writes[900002]['NextQuestID']!==0||$writes[900001]['RewardMoney']!==99)throw new Exception('wrong links');
$writes=[];$rows[2]['payload']=json_encode(['NextQuestID'=>900001]);
try{qpChainStage(['900001','900002']);}catch(Exception $e){if($writes)throw new Exception('partial writes');echo 'ok';return;}
throw new Exception('external link accepted');
'''
        p=subprocess.run([PHP,'-r',script],cwd=ROOT,capture_output=True,text=True)
        self.assertEqual(p.returncode,0,p.stderr+p.stdout)
        self.assertEqual(p.stdout,'ok')
