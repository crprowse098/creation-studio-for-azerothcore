<?php
// Synthetic scene reservation and ownership tests; all state and writes are in memory.
function check($ok,$why){if(!$ok)throw new Exception($why);}
function reject($fn,$needle){try{$fn();throw new Error('Invalid actor addition accepted: '.$needle);}catch(Exception $e){check(str_contains($e->getMessage(),$needle),$e->getMessage());}}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
class AdditionResult {
    function __construct(public array $rows=[]){}
    function fetch($mode=null){return $this->rows[0]??false;}
    function fetchColumn(){return $this->rows?array_values($this->rows[0])[0]:false;}
    function fetchAll($mode=null){return $mode===PDO::FETCH_COLUMN?array_map(fn($r)=>array_values($r)[0],$this->rows):$this->rows;}
}
class AdditionDB {public int $last=2;function lastInsertId(){return (string)$this->last;}}
function q($sql,$args=[]){
    global $placements,$draft,$templates,$db,$writes;
    check(substr_count($sql,'?')===count($args),'SQL parameters');
    if(str_starts_with($sql,'SELECT * FROM acore_world.creature_template'))return new AdditionResult(isset($templates[$args[0]])?[$templates[$args[0]]]:[]);
    if(str_starts_with($sql,'SELECT DISTINCT CAST('))return new AdditionResult(array_map(fn($r)=>[json_decode($r['payload'],true)['entry']],$placements));
    if(str_starts_with($sql,'SELECT 1 FROM placement_drafts')){
        $matching=array_filter($placements,fn($r)=>json_decode($r['payload'],true)['entry']===(int)$args[0]&&(count($args)===1||json_decode($r['payload'],true)['quest']!==(int)$args[1]));
        return new AdditionResult($matching?[[1]]:[]);
    }
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.creature_template t WHERE'))return new AdditionResult([[1]]);
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.'))return new AdditionResult();
    if(str_starts_with($sql,'INSERT INTO placement_drafts')){
        $db->last++;$placements[]=['id'=>$db->last,'guid'=>null,'payload'=>$args[0]];
    }elseif(str_starts_with($sql,'DELETE FROM placement_drafts')){
        $placements=array_values(array_filter($placements,fn($r)=>!((int)$r['id']===(int)$args[0]&&$r['guid']===null)));
    }elseif(str_starts_with($sql,'UPDATE drafts SET payload=')){
        $draft=json_decode($args[0],true,512,JSON_THROW_ON_ERROR);
    }else throw new Exception('Unexpected query: '.$sql);
    $writes[]=[$sql,$args];return new AdditionResult();
}
function managedCreature($entry){return $entry!==900009;}
function wbOwned($entry){return $entry===900008;}
function revRead($kind,$entry){return $entry===900007?['pending'=>true]:null;}
function csAiRead($entry){return [];}
function csLootRead($entry){return [];}
function cdColumns(){return [];}
function cdSpawnWhere($cols){return '1=1';}
function cdEvidence($entry,$cols){return $entry===900006?['Summon group']:[];}
function wbAiGuard($entry,$guid,$old,$lock=true){}
function creatureQuestRefs($entry){return $entry===900005?['World quest 100']:[];}
function csEncounters($id){global $placements;return array_values(array_filter($placements,fn($r)=>json_decode($r['payload'],true)['quest']===$id));}
function psManifest(){return [12=>['map_id'=>0,'x1'=>-1000,'x2'=>1000,'y1'=>-1000,'y2'=>1000]];}
function psHeight($map,$x,$y){return ['height'=>20,'terrain_area'=>87];}
function psPoint($zone,$u,$v){return ['map'=>0,'zone'=>$zone,'x'=>100+(float)$u,'y'=>100+(float)$v];}
function locationRefs(){return ['parents'=>[87=>12]];}
require __DIR__.'/../../source/public/quest-scene.php';
$db=new AdditionDB();$writes=[];$draft=null;$templates=[];
foreach(range(900001,900009) as $entry)$templates[$entry]=['entry'=>$entry,'name'=>'Actor '.$entry,'rank'=>0,'npcflag'=>0,'AIName'=>'','ScriptName'=>'','lootid'=>0,'pickpocketloot'=>0,'skinloot'=>0,'mingold'=>0,'maxgold'=>0,'faction'=>14,'unit_flags'=>0,'MovementType'=>0];
$templates[900004]['mingold']=10;
$p=['entry'=>900001,'quest'=>900000,'map'=>0,'zone'=>12,'x'=>100,'y'=>100,'z'=>20,'area'=>87,'orientation'=>0,'respawn'=>60,'phase'=>131072,'spell'=>110001];
$placements=[['id'=>1,'guid'=>5300001,'payload'=>json_encode($p)],['id'=>2,'guid'=>5300002,'payload'=>json_encode(array_replace($p,['entry'=>900002,'quest'=>900010]))]];
$old=['starter'=>240,'ender'=>240,'_scene'=>['version'=>1,'leader'=>1,'name'=>'Original meeting','objective'=>'Listen','radius'=>15,'completion_radius'=>25,'lines'=>[['speaker'=>1,'delay'=>0,'channel'=>'say','text'=>'Hello']]]];
$available=csSceneAvailableActors(900000,$old,array_values($templates),csEncounters(900000));
check(array_column($available,'entry')===[900003],'Filter must omit assigned, loot, referenced, externally scripted, pending, boss, and unowned templates');
check(!$writes,'Reading dropdown changed data');
$_POST=['zone'=>12,'u'=>'1','v'=>'1','scene_orientation'=>'90'];
csSceneAddActorDraft(900000,$old,true,900003);
check(count($writes)===2&&!str_contains($writes[0][0],'acore_world')&&!str_contains($writes[1][0],'acore_world'),'Stage touched world');
$pending=$draft['_pending_revision'];check($pending['_scene_added']===[3]&&$pending['_scene']['lines']===$old['_scene']['lines'],'Staging did not preserve timeline and reservation');
check($draft['_scene']===$old['_scene'],'Live scene metadata changed');
$all=csEncounters(900000);[$live,$added]=csSceneRevisionRows($all,$pending);
check(count($live)===1&&count($added)===1&&$added[0]['guid']===null,'Live reservation partition');
$allActors=csSceneActors($all);check(isset($allActors[3])&&abs($allActors[3]['o']-M_PI/2)<0.00001,'New actor is available to editors');
check(!csSceneAvailableActors(900000,$pending,array_values($templates),$all),'Reserved actor remains selectable');
reject(fn()=>csSceneRevisionRows($all,[]),'Unexpected unpublished placement');
reject(fn()=>csSceneRevisionRows($all,['_scene_added'=>[3,3]]),'Duplicate');
reject(fn()=>csSceneRevisionRows($all,['_scene_added'=>[4]]),'Unexpected unpublished placement');
$bad=$all;$bad[1]['guid']=123;reject(fn()=>csSceneRevisionRows($bad,$pending),'world assignment');
$bad=$all;$p2=json_decode($bad[1]['payload'],true);$p2['phase']=131072;$bad[1]['payload']=json_encode($p2);reject(fn()=>csSceneRevisionRows($bad,$pending),'world assignment');
$writes=[];csSceneDiscardAdded(900000,$pending);
check(count($writes)===1&&$writes[0]===['DELETE FROM placement_drafts WHERE id=? AND guid IS NULL',[3]],'Discard exact unspawned reservation only');
check(count(csEncounters(900000))===1&&count($placements)===2,'Discard removed existing actors');
check(array_column(csSceneAvailableActors(900000,$old,array_values($templates),csEncounters(900000)),'entry')===[900003],'Discard does not release candidate');
$original=['actors'=>[1=>$allActors[1]],'previous_templates'=>[900001=>$templates[900001]]];
$snapshot=['actors'=>[3=>array_replace($allActors[3],['guid'=>5300003])],'previous_templates'=>[900003=>$templates[900003]]];
$merged=csSceneMergeActorSnapshots($original,[3],[$snapshot]);
check(count($merged['actors'])===2&&$merged['actors'][3]['guid']===5300003&&$merged['previous_templates'][900003]===$templates[900003],'Added actor restoration snapshot');
reject(fn()=>csSceneMergeActorSnapshots($original,[3],[]),'Missing');
reject(fn()=>csSceneMergeActorSnapshots($original,[3],[$snapshot,$snapshot]),'does not match');
echo "Scene actor addition smoke passed.\n";
