<?php
// Database-free installer smoke: verify cleanup writes and retained reservations.
require __DIR__.'/../../source/public/quest-scene.php';
function check($ok,$message){if(!$ok)throw new Exception($message);}
function num($v,$min=0,$max=2147483647){if(!is_numeric($v)||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
function q($sql,$args=[]){global $writes;check(substr_count($sql,'?')===count($args),'SQL parameter mismatch');$writes[]=[$sql,$args];}
function rejected($fn,$reason){try{$fn();throw new Error('Invalid cleanup accepted: '.$reason);}catch(Exception $e){check(str_contains($e->getMessage(),$reason),$e->getMessage());}}
$writes=[];
$id=900010;$entry=900011;$pid=7;$guid=5300999;
$before=['entry'=>$entry,'AIName'=>'','faction'=>14,'unit_flags'=>32,'MovementType'=>1,'npcflag'=>0,'ScriptName'=>''];
$live=array_replace($before,['AIName'=>'SmartAI','faction'=>35,'unit_flags'=>802,'MovementType'=>0,'npcflag'=>2]);
$f=csSceneRestoreFields($entry,$before,$live,true);
check($f===['AIName'=>'','faction'=>14,'unit_flags'=>32,'MovementType'=>1,'npcflag'=>0],'Actor fields not restored');
rejected(fn()=>csSceneRestoreFields($entry,$before,array_replace($live,['faction'=>99]),true),'ownership fields changed');
rejected(fn()=>csSceneRestoreFields($entry,[],$live,true),'snapshot');
$phase=['ID'=>110001,'Name_Lang_enUS'=>'Content Studio quest '.$id,'EffectAura_1'=>261,'EffectMiscValue_1'=>131073];
check(csSceneRetiredPhase($id,110001,131072,$phase)===$phase,'phase identity');
rejected(fn()=>csSceneRetiredPhase($id,110001,131072,array_replace($phase,['Name_Lang_enUS'=>'foreign'])),'ownership');
$p=['quest'=>$id,'entry'=>$entry,'map'=>0,'zone'=>12,'x'=>100,'y'=>100,'z'=>20,'orientation'=>0];
$rows=[['id'=>$pid,'guid'=>null,'payload'=>json_encode($p)]];
$old=['_scene'=>['leader'=>$pid]];
$draft=csSceneDeletionPlan($id,'draft',$old,$rows);
check(!$writes&&!$draft['published'],'draft preflight wrote data');
csSceneApplyDeletion($id,$draft);
check($writes===[['DELETE FROM placement_drafts WHERE id=?',[$pid]]],'draft touched world');
$rows[0]['guid']=$guid;
rejected(fn()=>csSceneDeletionPlan($id,'draft',$old,$rows),'live GUID');
$writes=[];$_POST=[];
rejected(fn()=>csSceneDeletionPlan($id,'published',$old,$rows),'acknowledge');
check(!$writes,'missing acknowledgement wrote rows');
$plan=['published'=>true,'actors'=>csSceneActors($rows),'placements'=>$rows,'restore'=>[$entry=>$f],'retired_phase_spell'=>$phase];
csSceneApplyDeletion($id,$plan);
check(count($writes)===7,'unexpected number of cleanup statements');
check(in_array(['DELETE FROM acore_world.creature WHERE guid=? AND id=?',[$guid,$entry]],$writes,true),'wrong spawn scope');
check(in_array(['UPDATE acore_world.creature_template SET AIName=?,faction=?,unit_flags=?,MovementType=?,npcflag=? WHERE entry=?',['',14,32,1,0,$entry]],$writes,true),'restore actor fields');
check(in_array(['DELETE FROM acore_world.spell_area WHERE spell=? AND quest_start=? AND quest_end=?',[110001,$id,$id]],$writes,true),'phase binding not detached');
foreach($writes as [$sql,$args])check(!str_contains($sql,'spell_dbc')&&!str_contains($sql,'DELETE FROM acore_world.creature_template'),'deleted reserved phase or actor template');
echo "Scene deletion smoke passed.\n";
