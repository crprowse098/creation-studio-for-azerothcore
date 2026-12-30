"""Conversation scene contracts; synthetic actor data, no client/game assets needed."""
from pathlib import Path
import re
import shutil
import subprocess
import tempfile
import unittest
import maintenance
import publishing
import release

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
PHP=shutil.which('php')
NODE=shutil.which('node')

class SceneTests(unittest.TestCase):
    def test_realm_grants_and_versions(self):
        for prefix in ('acore','sargon_acore','maelstrom_acore'):
            old=dict(world=prefix+'_world',database=prefix+'_creationstudio',version='3.2.0',ai_revision=2,loot_revision=1)
            new=dict(old,version=release.VERSION)
            grants=publishing.expected(old)
            conditions='GRANT INSERT, UPDATE, DELETE ON `'+old['world']+'`.`conditions`'+publishing.SUFFIX
            self.assertEqual(publishing.expected(new)-grants,{conditions}|{f"GRANT INSERT, UPDATE, DELETE ON `{old['world']}`.`{t}`"+publishing.SUFFIX for t in publishing.OBJECT_TABLES+publishing.POI_TABLES+publishing.NPC_SERVICE_TABLES})
            self.assertEqual(publishing.expected(old)-publishing.expected(new),set())
            def sql(query):
                if query.startswith('SHOW'): return '\n'.join(grants)
                if query.startswith('SELECT ENGINE'): return 'InnoDB'
                if query.startswith('GRANT'): grants.add(query)
                if query.startswith('REVOKE'): grants.remove(query.replace('REVOKE ','GRANT ',1).replace(' FROM ',' TO '))
            publishing.apply(new,sql)
            publishing.verify(new,grants)
            publishing.apply(old,sql)
            publishing.verify(old,grants)
            with self.assertRaisesRegex(ValueError,'conditions'):
                publishing.validate_world(new,lambda q:'MyISAM' if 'conditions' in q else 'InnoDB')
        self.assertIn('3.2.0',release.WRITE_VERSIONS)
        self.assertIn(release.VERSION,release.SCENE_VERSIONS)
        with tempfile.TemporaryDirectory() as d:
            self.assertTrue(maintenance.SCENE_PUBLIC_FILES.isdisjoint(dict(maintenance.backup_public_sources(Path(d),'3.2.0'))))
            self.assertTrue(maintenance.SCENE_PUBLIC_FILES.issubset(dict(maintenance.backup_public_sources(Path(d),release.VERSION))))

    def test_wiring_and_safety_contracts(self):
        index=(PUBLIC/'index.php').read_text()
        scene=(PUBLIC/'quest-scene.php').read_text()
        placement=(PUBLIC/'placement.php').read_text()
        encounter=(PUBLIC/'encounters.php').read_text()
        for needle in ("require __DIR__.'/quest-scene.php';","csSceneAction($a)","csSceneQuestRows($r,$d)","csSceneCheckQuestReferences($d,$id)","name=\"scene_requested\"","$d['_scene']=$prior['_scene']","csScenePublishRevision($id,$old,$pending)"):
            self.assertIn(needle,index)
        self.assertIn('csSceneView($quest,$rows,$scene,$published,$m)',placement)
        self.assertIn('ps-relative-place',placement)
        self.assertIn('cs-scene-preview',placement)
        self.assertIn('csSceneValidateQuest($id,$d,$rs)',encounter)
        self.assertIn('csScenePublish($id,$scene,csEncounters($id))',encounter)
        self.assertIn("WHERE ID=110000 FOR UPDATE",encounter)
        self.assertIn("!==12&&!$scene",encounter)
        self.assertIn('AreaDescription',scene)
        self.assertIn('CS_SCENE_EVENT_FLAG=2',scene)
        self.assertIn("$add(15,[$qid],17",scene)
        self.assertIn('unit_flags=unit_flags | 770',scene)
        self.assertIn('wbAiGuard($entry,0,[])',scene)
        self.assertIn("cdSpawnWhere(cdColumns())",scene)
        self.assertIn('script-free',scene)
        self.assertIn("q(insertSql($table,$r),array_values($r))",scene)
        self.assertNotRegex(scene,r'(?i)(?:CREATE|ALTER|DROP)\s+TABLE')
        self.assertIn('Older application cannot safely manage scene',Path('maintenance.py').read_text())

    @unittest.skipUnless(NODE,'Node unavailable')
    def test_javascript_syntax(self):
        subprocess.run([NODE,'--check',str(PUBLIC/'quest-scene.js')],check=True,capture_output=True)
        # Validate the placement JS after substituting only the server-rendered JSON literals.
        s=(PUBLIC/'placement.php').read_text().split('<script>',1)[1].split('</script>',1)[0]
        s=re.sub(r'<\?=json_encode\(.*?\)\?>','null',s,flags=re.S)
        self.assertNotIn('<?',s)
        with tempfile.TemporaryDirectory() as d:
            p=Path(d)/'placement.js';p.write_text(s)
            subprocess.run([NODE,'--check',str(p)],check=True,capture_output=True)

    @unittest.skipUnless(PHP,'PHP CLI unavailable')
    def test_php_compile_and_validation(self):
        for name in ('quest-scene.php','index.php','encounters.php','placement.php'):
            subprocess.run([PHP,'-l',str(PUBLIC/name)],check=True,capture_output=True)
        proc=subprocess.run([PHP,'-r',r'''
function q($sql,$args=[]){throw new Exception('Unexpected query');}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
require 'source/public/quest-scene.php';
function check($ok,$why){if(!$ok)throw new Exception($why);}
function reject($fn){try{$fn();}catch(Exception $ex){return;}throw new Exception('Invalid input accepted');}
$rows=[];
foreach([900011,900012,900013] as $i=>$entry)$rows[]=['id'=>$i+1,'guid'=>60001+$i,'payload'=>json_encode(['entry'=>$entry,'map'=>0,'zone'=>12,'x'=>100+$i*3,'y'=>200,'z'=>15])];
$actors=csSceneActors($rows);
$scene=['name'=>'Meeting','objective'=>'Overhear the meeting','radius'=>20,'leader'=>1,'lines'=>[
 ['speaker'=>1,'delay'=>0,'channel'=>'say','text'=>'First line'],
 ['speaker'=>2,'delay'=>4,'channel'=>'yell','text'=>'Second line'],
 ['speaker'=>3,'delay'=>5,'channel'=>'emote','text'=>'Nods.'],
 ['speaker'=>1,'delay'=>4,'channel'=>'say','text'=>'Final line']
]];
$s=csSceneNormalize($scene,$actors);
check(csSceneDuration($s)===16,'duration');
$c=csSceneCompile(900100,$s,$actors);
check($c['list']===90001100,'leader action list');
check(count($c['scripts'])===9&&count($c['texts'])===4&&count($c['conditions'])===2,'compiled count');
$start=$c['scripts'][0];$credit=end($c['scripts']);
check($start['event_type']===10&&$start['event_param2']===20&&$start['event_param3']===21000&&$start['event_param5']===1,'trigger');
check($start['action_type']===80&&$start['action_param1']===90001100&&$start['action_param3']===0,'no overlap');
check($c['scripts'][5]['target_type']===10&&$c['scripts'][5]['target_param1']===60002&&$c['texts'][1]['CreatureID']===900012,'speaker GUID');
check($c['texts'][2]['Type']===16&&$c['texts'][1]['Type']===14,'channels');
check($credit['action_type']===15&&$credit['action_param1']===900100&&$credit['target_type']===17&&$credit['target_param2']===20&&$credit['event_param1']===3000,'event credit');
check($c['conditions'][0]['SourceEntry']===900011&&$c['conditions'][0]['SourceGroup']===1&&$c['conditions'][0]['ConditionValue1']===900100,'eligibility');
$r=['quest_template'=>['RequiredNpcOrGo1'=>100],'quest_template_addon'=>['SpecialFlags'=>1]];
$x=csSceneQuestRows($r,['_scene'=>$s]);
check($x['quest_template']['AreaDescription']==='Overhear the meeting'&&$x['quest_template']['RequiredNpcOrGo1']===100&&$x['quest_template_addon']['SpecialFlags']===3,'preserve normal objectives and flags');
check(csSceneQuestRows($r,[])===$r,'no changes for normal quests');
reject(fn()=>csSceneValidateQuest(900100,['_scene_requested'=>true],[]));
foreach([['leader'=>99],['radius'=>31],['objective'=>''],['lines'=>[]],['lines'=>[['speaker'=>99,'delay'=>0,'channel'=>'say','text'=>'Hello']]],['lines'=>[['speaker'=>1,'delay'=>0,'channel'=>'whisper','text'=>'Hello']]],['lines'=>[['speaker'=>1,'delay'=>0,'channel'=>'say','text'=>"line\nother"]]],['lines'=>array_fill(0,25,$scene['lines'][0])]] as $bad)reject(fn()=>csSceneNormalize(array_replace($scene,$bad),$actors));
$far=$actors;$far[2]['x']=140;reject(fn()=>csSceneNormalize($scene,$far));
$otherZone=$actors;$otherZone[2]['zone']=40;reject(fn()=>csSceneNormalize($scene,$otherZone));
$dupes=$rows;$dupes[1]['payload']=$rows[0]['payload'];reject(fn()=>csSceneActors($dupes));
$notSpawned=$actors;$notSpawned[2]['guid']=0;reject(fn()=>csSceneCompile(900100,$s,$notSpawned));
echo 'ok';
'''],capture_output=True,text=True,check=True)
        self.assertEqual(proc.stdout,'ok')
