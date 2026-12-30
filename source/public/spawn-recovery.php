<?php
// Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only.
if(!function_exists('q')){http_response_code(404);exit;}
function psGpsRecovery($id,$r,$p,$action){
 if(!$r['guid']||$p['quest']||empty($p['gps_manual'])||isset($p['_pending_movement'])||($p['movement']['mode']??'stationary')!=='stationary'||($_POST['offline']??'')!=='1')throw new Exception('Recovery requires a published stationary GPS placement, offline server and verified backups.');
 $expected=['ps_gps_move'=>'MOVE','ps_gps_adopt'=>'ADOPT','ps_gps_forget'=>'FORGET'][$action];
 if(($_POST['confirm']??'')!==$expected)throw new Exception('Type '.$expected.' to confirm.');
 $entry=(int)$p['entry'];$guid=(int)$r['guid'];psRequirePlacementCreature($entry,0);
 if(creatureQuestRefs($entry))throw new Exception('Quest dependency: resolve quest references before changing this location.');
 $live=q(csSpawnSelect().' FROM acore_world.creature WHERE guid=? FOR UPDATE',[$guid])->fetch(PDO::FETCH_ASSOC);
 if($action==='ps_gps_forget'){
  if($live)throw new Exception('The live GUID still exists. No ownership records removed.');
  foreach(['creature_addon'=>'guid','creature_multispawn'=>'spawnId','creature_formations'=>'leaderGUID','creature_movement_override'=>'SpawnId','game_event_creature'=>'guid','pool_creature'=>'guid','spawn_group'=>'spawnId'] as $t=>$col)if(q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$guid])->fetchColumn())throw new Exception('Remaining GUID dependency in '.$t.'. Keep the record.');
  if(q('SELECT 1 FROM acore_world.creature_formations WHERE memberGUID=? LIMIT 1',[$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.smart_scripts WHERE entryorguid=? LIMIT 1',[-$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=0 AND SourceEntry=? LIMIT 1',[-$guid])->fetchColumn())throw new Exception('Remaining GUID dependencies. Keep the record.');
  q('INSERT INTO audit(message) VALUES (?)',['Forgot missing GPS placement '.$id.' GUID '.$guid.' '.json_encode($p,JSON_THROW_ON_ERROR)]);
  q('DELETE FROM placement_drafts WHERE id=? AND guid=?',[$id,$guid]);
  $_SESSION['placement_notice']='Removed stale Studio placement record only. Creature template and services retained.';return;
 }
 // Adoption is limited to coordinate/facing drift within the original map, zone
 // and area (or a verified child area), with all ownership checks intact.
 $sp=psPatrolLive($id,$r,$p,$action==='ps_gps_adopt');
 if($action==='ps_gps_adopt'){
  $actual=$sp;
  foreach(['position_x'=>'x','position_y'=>'y','position_z'=>'z','orientation'=>'orientation'] as $col=>$key)$p[$key]=csSpawnNumber($actual,$col);
  $p['orientation']=fmod(fmod($p['orientation'],2*M_PI)+2*M_PI,2*M_PI);
  csNpcGpsSaved($p);
 }else{
  $new=csNpcGpsPoint($_POST);
  $p=array_replace($p,$new);
  q('UPDATE acore_world.creature SET map=?,zoneId=?,areaId=?,position_x=?,position_y=?,position_z=?,orientation=? WHERE guid=? AND id=?',[$p['map'],$p['zone'],$p['area'],$p['x'],$p['y'],$p['z'],$p['orientation'],$guid,$entry]);
 }
 q('INSERT INTO audit(message) VALUES (?)',['Previous GPS placement '.$id.' GUID '.$guid.' '.$r['payload']]);
 q('UPDATE placement_drafts SET payload=? WHERE id=? AND guid=?',[json_encode($p,JSON_THROW_ON_ERROR),$id,$guid]);
 $_SESSION['placement_notice']=($action==='ps_gps_adopt'?'Reviewed live GPS location adopted. No world rows changed.':'GPS location updated; same spawn GUID. Restart worldserver.').csSpawnWarning($p,$guid);
}
function psGpsFields($p,$prefix='gps_'){
 ?><div class="grid"><?php foreach(['map'=>'Map ID','zone'=>'Zone ID','area'=>'Area ID','x'=>'X','y'=>'Y','z'=>'Standing Z','orientation'=>'Facing (radians)'] as $k=>$label):?><label><?=h($label)?><input type="number" name="<?=h($prefix.$k)?>" value="<?=h($p[$k]??'')?>" step="<?=in_array($k,['map','zone','area'],true)?'1':'any'?>" required></label><?php endforeach;?></div><?php
}
function psGpsReviewView($id,$r,$p){
 $guid=(int)$r['guid'];$sp=q(csSpawnSelect().' FROM acore_world.creature WHERE guid=?',[$guid])->fetch(PDO::FETCH_ASSOC);
 $diff=$sp?csSpawnDifference($sp,$p):null;
 ?>
 <details><summary>Review or relocate exact GPS spawn</summary>
 <p>Saved: <?=h(sprintf('Map %d · %.6f, %.6f, %.6f · facing %.6f',$p['map'],$p['x'],$p['y'],$p['z'],$p['orientation']))?> · Zone <?=h($p['zone'])?> / Area <?=h($p['area'])?></p>
 <?php if($sp):?><p>Live zone <?=h($sp['zoneId'])?> / Area <?=h($sp['areaId'])?>. <?php if(!csSpawnAreaRefinement($p,$sp)):?><span class="error">Zone or area mismatch; manual review required.</span><?php elseif((int)$sp['areaId']!==(int)$p['area']):?>Verified child area; Studio reconciles it on the next successful location or movement save.<?php endif;?></p><?php endif;?>
 <?php if(!$sp):?><p class="error">GUID <?=h($guid)?> is absent from the world. Forget the stale placement only after verifying it was intentionally deleted.</p>
 <?php elseif($diff):?><p class="error"><?=h($diff)?></p><p>Live: <?=h(sprintf('Map %d · %.6f, %.6f, %.6f · facing %.6f',$sp['map'],csSpawnNumber($sp,'position_x'),csSpawnNumber($sp,'position_y'),csSpawnNumber($sp,'position_z'),csSpawnNumber($sp,'orientation')))?></p>
 <?php else:?><p>Live coordinates match the saved location. Move the spawn without creating a new GUID.</p><?php endif;?>
 <form method="post"><?php token();?><input type="hidden" name="placement_id" value="<?=h($id)?>"><input type="hidden" name="context_creature" value="<?=h($p['entry'])?>"><input type="hidden" name="context_method" value="gps">
 <?php if(!$sp):$verb='FORGET';$act='ps_gps_forget';?><p>Removes the Studio record only; never deletes the creature template.</p>
 <?php elseif($diff):$verb='ADOPT';$act='ps_gps_adopt';?><p>Adopt the displayed live coordinates only if the original map, zone, verified area, ownership and dependency checks pass. Confirm that the live position was personally scouted.</p>
 <?php else:$verb='MOVE';$act='ps_gps_move';psGpsFields($p);?><label><input type="checkbox" name="gps_confirm" value="1" required> Personally scouted standing point.</label><?php endif;?>
 <label>Type <?=h($verb)?><input name="confirm" required pattern="<?=h($verb)?>" autocomplete="off"></label><label><input type="checkbox" name="offline" required value="1"> Worldserver stopped; world and Studio backups taken</label><button name="action" value="<?=h($act)?>"><?=h(ucfirst(strtolower($verb)))?> location</button></form></details><?php
}
