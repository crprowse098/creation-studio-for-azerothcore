<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
if(!function_exists('q')){http_response_code(404);exit;}
function wbMovement($p){
 $mode=$_POST['patrol_mode']??'stationary'; if(!in_array($mode,['stationary','random','loop','return'],true))throw new Exception('Invalid movement mode');
 $speed=$_POST['patrol_speed']??'walk'; if(!in_array($speed,['walk','run'],true))throw new Exception('Invalid patrol speed');
 $radius=csCombatNumber('patrol_radius',1,500); $points=[];
 if(in_array($mode,['loop','return'],true)){
 $raw=json_decode($_POST['patrol_points']??'[]',true,512,JSON_THROW_ON_ERROR);if(!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>60)throw new Exception('Add 1–60 patrol destinations.');
 foreach($raw as $a){if(!is_array($a))throw new Exception('Invalid waypoint');$u=$a['u']??null;$v=$a['v']??null;$w=filter_var($a['wait']??0,FILTER_VALIDATE_INT);if($w===false||$w<0||$w>3600)throw new Exception('Invalid waypoint wait');$pt=psPoint($p['zone'],$u,$v);$points[]=$pt+['u'=>(float)$u,'v'=>(float)$v,'wait'=>$w];}}
 return ['mode'=>$mode,'speed'=>$speed,'radius'=>$radius,'points'=>$points];
}
function wbPatrolApply($guid,$p,$old=[],$delete=false){
 $guid=(int)$guid;$prev=$old['movement']??[];$m=$p['movement']??['mode'=>'stationary'];$addon=q('SELECT * FROM acore_world.creature_addon WHERE guid=? FOR UPDATE',[$guid])->fetch();$owned=(int)($prev['path_id']??0);$current=(int)($addon['path_id']??0);
 if($old&&!isset($old['movement'])&&(int)q('SELECT MovementType FROM acore_world.creature WHERE guid=?',[$guid])->fetchColumn()!==0)throw new Exception('Existing movement is unmanaged; review manually first.');
 if($current!==$owned)throw new Exception('Existing path is not owned by World Boss Manager; refusing to change it.');
 if($owned){if(q('SELECT 1 FROM acore_world.creature_addon WHERE path_id=? AND guid<>? LIMIT 1',[$owned,$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.creature_template_addon WHERE path_id=? LIMIT 1',[$owned])->fetchColumn())throw new Exception('Patrol path is shared.');q('DELETE FROM acore_world.waypoint_data WHERE id=?',[$owned]);q('UPDATE acore_world.creature_addon SET path_id=0 WHERE guid=?',[$guid]);}
 if($delete){q('DELETE FROM acore_world.creature_addon WHERE guid=?',[$guid]);return $p;}
 $type=0;$radius=0;unset($m['path_id']);
 if($m['mode']==='random'){$type=1;$radius=$m['radius'];}
 if(in_array($m['mode'],['loop','return'],true)){
 $type=2;$path=$owned?:$guid*10;if($path>4294967295)throw new Exception('Path ID out of range');
 if(q('SELECT 1 FROM acore_world.waypoint_data WHERE id=? LIMIT 1',[$path])->fetchColumn()||q('SELECT 1 FROM acore_world.creature_addon WHERE path_id=? LIMIT 1',[$path])->fetchColumn()||q('SELECT 1 FROM acore_world.creature_template_addon WHERE path_id=? LIMIT 1',[$path])->fetchColumn())throw new Exception('Path ID collision');
 $route=array_merge([['x'=>$p['x'],'y'=>$p['y'],'z'=>$p['z'],'wait'=>0]],$m['points']);if($m['mode']==='return')$route=array_merge($route,array_reverse(array_slice($route,1,-1)));
 foreach($route as $i=>$pt)q('INSERT INTO acore_world.waypoint_data (id,point,position_x,position_y,position_z,delay,move_type) VALUES (?,?,?,?,?,?,?)',[$path,$i+1,$pt['x'],$pt['y'],$pt['z'],$pt['wait']*1000,$m['speed']==='run'?1:0]);
 q('INSERT INTO acore_world.creature_addon (guid,path_id) VALUES (?,?) ON DUPLICATE KEY UPDATE path_id=VALUES(path_id)',[$guid,$path]);$m['path_id']=$path;
 }
 q('UPDATE acore_world.creature SET MovementType=?,wander_distance=?,currentwaypoint=0 WHERE guid=?',[$type,$radius,$guid]);$p['movement']=$m;return $p;
}
function wbMovementView($p){$m=$p['movement']??[];?>
<h3>Movement &amp; Patrol</h3><div class="guide" id="wbpatrol"><div class="grid"><label>Movement type<select name="patrol_mode" id="patrolmode"><?php foreach(['stationary'=>'Stationary','random'=>'Random roaming','loop'=>'Continuous waypoint patrol','return'=>'Back-and-forth patrol'] as $k=>$label):?><option value="<?=$k?>" <?=($m['mode']??'stationary')===$k?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label><label id="patrolradiuslabel">Roaming radius (yards)<input name="patrol_radius" type="number" min="1" max="500" value="<?=h($m['radius']??50)?>" required></label><label id="patrolspeedlabel">Waypoint speed<select name="patrol_speed"><option value="walk">Walk</option><option value="run" <?=($m['speed']??'')==='run'?'selected':''?>>Run</option></select></label></div><div id="patroltools"><p>Click the patrol map to add destinations. Drag numbered points to move them. The gold marker is the spawn.</p><button type="button" id="patrolpreview">Preview route</button> <button type="button" id="patrolclear">Clear route</button><div style="position:relative;margin-top:12px;touch-action:none" id="patrolmap"><img id="patrolimage" style="width:100%;display:block" draggable="false" alt="Patrol zone map"><svg id="patrolsvg" viewBox="0 0 1000 1000" preserveAspectRatio="none" style="position:absolute;inset:0;width:100%;height:100%;cursor:crosshair"></svg></div><p id="patrolstatus" aria-live="polite"></p><div id="patrolrows"></div></div><input type="hidden" name="patrol_points" id="patrolpoints"><p class="muted">Ground elevation only; test obstacles, water and boss AI in game.</p></div>
<script type="application/json" id="patrolinitial"><?=json_encode($m['points']??[],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><script src="worldboss-patrol.js?v=240" defer></script>
<?php }
