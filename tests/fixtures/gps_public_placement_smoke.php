<?php
// Exercise the public picker, save and publish paths without a live realm.
function ck($v,$msg){if(!$v)throw new RuntimeException($msg);}
function rejects($fn,$message){try{$fn();}catch(Exception $e){ck(str_contains($e->getMessage(),$message),$e->getMessage());return;}throw new RuntimeException('Invalid placement accepted: '.$message);}
function locationRefs(){return ['areaMaps'=>[12=>0,87=>0,876=>1],'parents'=>[12=>0,87=>12,876=>0]];}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES);}
function token(){}
function managedCreature($id){return $id!==910005;}
function wbOwned($id){return $id===910003;}
function csSceneOwner($id){return $id===910004;}
function revRead($kind,$id){throw new RuntimeException('Public GPS must not consult NPC role metadata');}
class GpsResult{
 function __construct(private $value=null){}
 function fetchAll($mode=null){return $this->value??[];}
 function fetchColumn(){return $this->value;}
 function fetch($mode=null){return $this->value;}
}
class GpsDb{
 public $last=0;
 function beginTransaction(){}
 function commit(){}
 function lastInsertId(){return $this->last;}
}
$db=new GpsDb;
$drafts=[];$spawns=[];$private=[910002];
function q($sql,$args=[]){
 global $db,$drafts,$spawns,$private;
 if(str_contains($sql,'FROM acore_world.creature c JOIN acore_world.creature_template'))return new GpsResult([]);
 if(str_starts_with($sql,'SELECT 1 FROM placement_drafts WHERE'))return new GpsResult(in_array($args[0],$private,true));
 if($sql==='SELECT entry FROM acore_world.creature_template WHERE entry=? FOR UPDATE')return new GpsResult($args[0]);
 if($sql==='INSERT INTO placement_drafts(payload) VALUES (?)'){
   $db->last=count($drafts)+1;$drafts[$db->last]=['payload'=>$args[0],'guid'=>null];return new GpsResult;
 }
 if($sql==='SELECT * FROM placement_drafts WHERE id=? FOR UPDATE')return new GpsResult($drafts[$args[0]]??null);
 if(str_starts_with($sql,'INSERT INTO acore_world.creature (')){
   ck(str_contains($sql,'spawnMask,phaseMask')&&str_contains($sql,'MovementType,wander_distance) VALUES (?,?,?,?,1,1,?,?,?,?,?,?,0,0)'),'phase and idle movement');
   $db->last=7000000+count($spawns);$spawns[$db->last]=$args;return new GpsResult;
 }
 if($sql==='UPDATE placement_drafts SET guid=?,payload=? WHERE id=?'){
   $drafts[$args[2]]=['guid'=>$args[0],'payload'=>$args[1]];return new GpsResult;
 }
 if($sql==='INSERT INTO audit(message) VALUES (?)')return new GpsResult;
 throw new RuntimeException('Unexpected SQL: '.$sql);
}
require __DIR__.'/../../source/public/npc-services.php';
require __DIR__.'/../../source/public/placement.php';
require __DIR__.'/../../source/public/quest-packages.php';
$library=[];foreach(['Grand Quartermaster','Combat creature','Private encounter','World boss','Scene actor','Unowned template','Civilian','Trainer','Banker'] as $i=>$name)$library[]=['entry'=>910000+$i,'name'=>$name];
[$yes,$no]=csGpsCandidates($library);
ck(array_keys($yes)===[910000,910001,910006,910007,910008],'all eligible roles');
ck(array_keys($no)===[910002,910003,910004,910005],'ownership exclusions');
ob_start();csNpcGpsView(910000,$library);$html=ob_get_clean();
ck(str_contains($html,'value="910000" selected')&&str_contains($html,'Grand Quartermaster'),'selected vendor');
ck(str_contains($html,'Creatures unavailable for public placement (4)'),'explicit exclusions');
$_GET=['gps_prefill'=>'1','gps_map'=>'1','gps_zone'=>'440','gps_x'=>'-10500','gps_z'=>'25.5','gps_area'=>['bad']];
ob_start();csNpcGpsView(910001,$library);$prefillHtml=ob_get_clean();$_GET=[];
ck(str_contains($prefillHtml,'Coordinates transferred')&&str_contains($prefillHtml,'name="gps_x" type="number" step="any" value="-10500"'),'outside-map coordinates transferred');
ck(str_contains($prefillHtml,'name="gps_area" type="number" step="1" value="" required'),'missing/invalid area requires user review');
ck(!str_contains($prefillHtml,'name="gps_confirm" value="1" checked'),'prefill never confirms placement');

$gps=['quest'=>'0','entry'=>'910000','gps_island'=>'1','gps_confirm'=>'1','gps_map'=>'1','gps_zone'=>'876','gps_area'=>'876','gps_x'=>'16231.103','gps_y'=>'16290.374','gps_z'=>'31.42793','gps_orientation'=>'3.1556756','respawn'=>'60'];
foreach(array_keys($yes) as $entry){
 $_POST=array_replace($gps,['entry'=>(string)$entry]);psAction('ps_save');$id=$db->last;
 $p=json_decode($drafts[$id]['payload'],true,512,JSON_THROW_ON_ERROR);
 ck($p['entry']===$entry&&$p['quest']===0&&$p['gps_manual']===true,'public draft');
 ck($p['z']===31.42793&&$p['orientation']===3.1556756,'scouted elevation and facing');
 $_POST=['placement_id'=>$id,'offline'=>'1'];psAction('ps_publish');
 ck($spawns[$drafts[$id]['guid']]===[$entry,1,876,876,16231.103,16290.374,31.42793,3.1556756,60,'Content Studio placement '.$id],'exact published coordinate/ID');
}
foreach($no as $entry=>$c){
 $_POST=array_replace($gps,['entry'=>(string)$entry]);rejects(fn()=>psAction('ps_save'),$c['reason']);
}
$_POST=array_replace($gps,['quest'=>'900000']);rejects(fn()=>psAction('ps_save'),'public spawns only');
$_POST=$gps;psAction('ps_save');$id=$db->last;$private[]=910000;
$_POST=['placement_id'=>$id,'offline'=>'1'];rejects(fn()=>psAction('ps_publish'),'private quest encounter');
ck(!$drafts[$id]['guid'],'publish rechecks ownership');
$p=json_decode($drafts[$id]['payload'],true,512,JSON_THROW_ON_ERROR);
rejects(fn()=>psInsertPublicSpawn(910000,$id,$p+['movement'=>['mode'=>'random']]),'Invalid GPS patrol');
$p=pkPublicPoint($p);
pkPublicGpsFormat('creation-studio-creature/7',[$p]);pkPublicGpsFormat('creation-studio-quest/7',[$p]);
rejects(fn()=>pkPublicGpsFormat('creation-studio-quest/6',[$p]),'format 7');
$guid=psInsertPublicSpawn(910099,99,$p);
ck($spawns[$guid]===[910099,1,876,876,16231.103,16290.374,31.42793,3.1556756,60,'Content Studio placement 99'],'import spawn remaps entry and preserves exact geometry');
echo "Public GPS picker, save, publish and package spawn checks passed\n";
