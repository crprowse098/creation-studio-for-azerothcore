<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
if(!function_exists('q')){http_response_code(404);exit;}
// The same portable recipe and compiler serve public spawns and world bosses.
const CS_PUBLIC_PATROL_FEATURE=1;
function wbPatrolRoute($p){
 $m=$p['movement']??[];if(!in_array($m['mode']??'stationary',['loop','return'],true))return [];
 $pattern=$m['pattern']??'legacy';
 $route=in_array($pattern,['circle','back'],true)?$m['points']:array_merge([['x'=>$p['x'],'y'=>$p['y'],'z'=>$p['z'],'wait'=>0]],$m['points']);
 if($m['mode']==='return')$route=array_merge($route,array_reverse(array_slice($route,1,-1)));
 return $route;
}
function wbPatrolBounds($p,$m){
 $pattern=$m['pattern']??'legacy';
 if(!in_array($pattern,['legacy','circle','back','custom'],true))throw new Exception('Invalid patrol pattern.');
 if($pattern==='circle'&&($m['mode']!=='loop'||count($m['points'])<3))throw new Exception('A circular loop needs at least three destinations.');
 if($pattern==='back'&&($m['mode']!=='return'||count($m['points'])<2))throw new Exception('A back-and-forth route needs at least two destinations.');
 if($pattern==='custom'&&$m['mode']!=='loop')throw new Exception('Invalid custom waypoint mode.');
 foreach($m['points'] as $pt){
  if((int)$pt['map']!==(int)$p['map']||(int)$pt['zone']!==(int)$p['zone'])throw new Exception('Patrol destination is outside the spawn zone.');
  if($pattern!=='legacy'&&hypot($pt['x']-$p['x'],$pt['y']-$p['y'])>$m['radius']+0.001)throw new Exception('A waypoint is outside the chosen patrol radius. Increase the radius or move the waypoint inside the circle.');
 }
 $route=wbPatrolRoute(array_replace($p,['movement'=>$m]));
 if($pattern!=='legacy')foreach($route as $i=>$pt){
  $next=$route[($i+1)%count($route)];
  if(hypot($pt['x']-$next['x'],$pt['y']-$next['y'])<0.25)throw new Exception('Consecutive patrol destinations overlap. Separate them by at least 0.25 yards.');
 }
}
function wbMovement($p){
 $choice=$_POST['patrol_mode']??'stationary';
 $modes=['stationary'=>'stationary','random'=>'random','loop'=>'loop','return'=>'return','circle'=>'loop','back'=>'return','custom'=>'loop'];
 if(!isset($modes[$choice]))throw new Exception('Invalid movement mode');
 $mode=$modes[$choice];$speed=$_POST['patrol_speed']??'walk';if(!in_array($speed,['walk','run'],true))throw new Exception('Invalid patrol speed');
 $radius=csCombatNumber('patrol_radius',1,500);$points=[];
 if(in_array($mode,['loop','return'],true)){
  $raw=json_decode($_POST['patrol_points']??'[]',true,512,JSON_THROW_ON_ERROR);
  if(!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>60)throw new Exception('Add 1–60 patrol destinations.');
  foreach($raw as $a){
   if(!is_array($a))throw new Exception('Invalid waypoint');
   $u=$a['u']??null;$v=$a['v']??null;$w=filter_var($a['wait']??0,FILTER_VALIDATE_INT);
   if($w===false||$w<0||$w>3600)throw new Exception('Invalid waypoint wait');
   $pt=psPoint($p['zone'],$u,$v);
   // The zone map may include neighboring zones: check terrain area too.
   if(!in_array($choice,['loop','return'],true))csSceneAssertTerrainZone($pt['area'],$p['zone']);
   $points[]=$pt+['u'=>(float)$u,'v'=>(float)$v,'wait'=>$w];
  }
 }
 $m=['mode'=>$mode,'speed'=>$speed,'radius'=>$radius,'points'=>$points];
 if(in_array($choice,['circle','back','custom'],true))$m['pattern']=$choice;
 wbPatrolBounds($p,$m);return $m;
}
function wbPatrolAddonHash($addon){
 unset($addon['guid'],$addon['path_id']);ksort($addon);
 return hash('sha256',json_encode(array_map(fn($x)=>$x===null?null:(string)$x,$addon),JSON_THROW_ON_ERROR));
}
// Validate the ownership record, before touching live waypoint data.
function wbPatrolVerify($guid,$p,$strict=false,$lock=true){
 $m=$p['movement']??['mode'=>'stationary'];$owned=(int)($m['path_id']??0);
 $suffix=$lock?' FOR UPDATE':'';
 // Template addons are read-only: a shared locking read protects the reference
 // without requiring UPDATE privileges (MySQL 8 / MariaDB syntax).
 $templateSuffix=$lock?' LOCK IN SHARE MODE':'';
 $sp=q('SELECT MovementType,wander_distance FROM acore_world.creature WHERE guid=?'.$suffix,[$guid])->fetch(PDO::FETCH_ASSOC);
 if(!$sp)throw new Exception('Patrol spawn is missing.');
 $pathMode=in_array($m['mode'],['loop','return'],true);
 $type=$pathMode?2:($m['mode']==='random'?1:0);
 if((int)$sp['MovementType']!==$type||abs((float)$sp['wander_distance']-($type===1?(float)$m['radius']:0))>0.01)throw new Exception('Live movement differs from the saved patrol. Manual review required.');
 $addon=q('SELECT * FROM acore_world.creature_addon WHERE guid=?'.$suffix,[$guid])->fetch(PDO::FETCH_ASSOC);
 if((int)($addon['path_id']??0)!==$owned||$pathMode!==($owned>0))throw new Exception('Existing path is not owned by Creation Studio; refusing to change it.');
 if($strict&&$addon&&(!$owned||!isset($m['addon_hash'])||!hash_equals($m['addon_hash'],wbPatrolAddonHash($addon))))throw new Exception('Spawn addon was modified outside Studio or is not owned. Manual review required.');
 if(!$owned)return;
 if(q('SELECT 1 FROM acore_world.creature_addon WHERE path_id=? AND guid<>? LIMIT 1'.$suffix,[$owned,$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.creature_template_addon WHERE path_id=? LIMIT 1'.$templateSuffix,[$owned])->fetchColumn())throw new Exception('Patrol path is shared.');
 $rows=q('SELECT * FROM acore_world.waypoint_data WHERE id=? ORDER BY point'.$suffix,[$owned])->fetchAll(PDO::FETCH_ASSOC);$route=wbPatrolRoute($p);
 if(count($rows)!==count($route))throw new Exception('Live waypoint count differs from the saved patrol.');
 foreach($rows as $i=>$row){
  $pt=$route[$i];if((int)$row['point']!==$i+1||(int)$row['delay']!==$pt['wait']*1000||(int)$row['move_type']!==($m['speed']==='run'?1:0)||!empty($row['action'])||abs((float)($row['orientation']??0))>0.001)throw new Exception('Live waypoint settings differ from the saved patrol.');
  foreach(['position_x'=>'x','position_y'=>'y','position_z'=>'z'] as $col=>$key)if(abs((float)$row[$col]-(float)$pt[$key])>0.01)throw new Exception('Live waypoint coordinates differ from the saved patrol.');
 }
}
function wbPatrolAllocate($guid,$preferred=0){
 $first=$preferred?:$guid*10;
 if($first<1||$first>4294967295)$first=$guid;
 for($i=0;$i<1000;$i++){
  $path=$first+$i;if($path>4294967295)break;
  if(!q('SELECT 1 FROM acore_world.waypoint_data WHERE id=? LIMIT 1 FOR UPDATE',[$path])->fetchColumn()&&!q('SELECT 1 FROM acore_world.creature_addon WHERE path_id=? LIMIT 1 FOR UPDATE',[$path])->fetchColumn()&&!q('SELECT 1 FROM acore_world.creature_template_addon WHERE path_id=? LIMIT 1 LOCK IN SHARE MODE',[$path])->fetchColumn())return $path;
 }
 throw new Exception('No free patrol path ID in the allocation range.');
}
function wbPatrolApply($guid,$p,$old=[],$delete=false,$strict=false){
 $guid=(int)$guid;$prev=$old['movement']??[];$m=$p['movement']??['mode'=>'stationary'];$owned=(int)($prev['path_id']??0);
 wbPatrolVerify($guid,$old?:['movement'=>['mode'=>'stationary']],$strict);
 if($owned){q('DELETE FROM acore_world.waypoint_data WHERE id=?',[$owned]);if($strict)q('DELETE FROM acore_world.creature_addon WHERE guid=?',[$guid]);else q('UPDATE acore_world.creature_addon SET path_id=0 WHERE guid=?',[$guid]);}
 if($delete){if(!$strict)q('DELETE FROM acore_world.creature_addon WHERE guid=?',[$guid]);return $p;}
 $type=0;$radius=0;unset($m['path_id'],$m['addon_hash']);
 if($m['mode']==='random'){$type=1;$radius=$m['radius'];}
 if(in_array($m['mode'],['loop','return'],true)){
  $type=2;$path=wbPatrolAllocate($guid,$owned);
  $route=wbPatrolRoute(array_replace($p,['movement'=>$m]));
  foreach($route as $i=>$pt)q('INSERT INTO acore_world.waypoint_data (id,point,position_x,position_y,position_z,delay,move_type) VALUES (?,?,?,?,?,?,?)',[$path,$i+1,$pt['x'],$pt['y'],$pt['z'],$pt['wait']*1000,$m['speed']==='run'?1:0]);
  q('INSERT INTO acore_world.creature_addon (guid,path_id) VALUES (?,?) ON DUPLICATE KEY UPDATE path_id=VALUES(path_id)',[$guid,$path]);$m['path_id']=$path;
  if($strict)$m['addon_hash']=wbPatrolAddonHash(q('SELECT * FROM acore_world.creature_addon WHERE guid=?',[$guid])->fetch(PDO::FETCH_ASSOC));
 }
 q('UPDATE acore_world.creature SET MovementType=?,wander_distance=?,currentwaypoint=0 WHERE guid=?',[$type,$radius,$guid]);$p['movement']=$m;return $p;
}
function wbMovementView($p,$public=false){
 $m=$p['movement']??[];$choice=$m['pattern']??$m['mode']??'stationary';
 $zone=$public?psManifest()[(int)$p['zone']]:null;
 $data=['public'=>$public,'anchor'=>$public?array_intersect_key($p,array_flip(['x','y','zone','map'])):null,'zones'=>$public?[(int)$p['zone']=>$zone]:psManifest(),'points'=>$m['points']??[]];
 ?>
<h3>Movement &amp; Patrol</h3><div class="guide" id="wbpatrol">
<div class="grid"><label>Movement type<select name="patrol_mode" id="patrolmode"><?php
 $modes=['stationary'=>'Stationary','random'=>'Random roaming','circle'=>'Circular loop','back'=>'Back-and-forth','custom'=>'Custom waypoints'];
 if(in_array($choice,['loop','return'],true))$modes+=['loop'=>'Saved waypoint loop (legacy)','return'=>'Saved return route (legacy)'];
 foreach($modes as $k=>$label):?><option value="<?=h($k)?>" <?=$choice===$k?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label>
<label id="patrolradiuslabel">Patrol radius (yards)<input id="patrolradius" name="patrol_radius" type="number" min="1" max="500" step="any" value="<?=h($m['radius']??50)?>" required></label>
<label id="patrolspeedlabel">Waypoint speed<select name="patrol_speed"><option value="walk">Walk</option><option value="run" <?=($m['speed']??'')==='run'?'selected':''?>>Run</option></select></label></div>
<div id="patroltools"><div class="patrol-grid"><div><label><input type="checkbox" id="patrolbackground" checked> Zone map background</label><svg id="patrolsvg" viewBox="0 0 600 600" role="img" aria-label="Patrol yard grid with spawn, route and radius"></svg><p id="patrolcoords" class="muted">Move cursor over the grid for coordinates.</p></div>
<div><p id="patrolstatus" aria-live="polite"></p><div id="patrolpathcontrols"><div class="grid"><label>Default wait (seconds)<input type="number" id="patrolwait" min="0" max="3600" value="0"></label><label>Heading (degrees)<input type="number" id="patrolheading" min="0" max="360" value="0"></label></div><button type="button" id="patrolgenerate">Generate route</button> <button type="button" id="patrolclear">Clear route</button> <button type="button" id="patrolpreview">Preview route</button><div class="grid"><label>World X<input type="number" step="any" id="patrolx"></label><label>World Y<input type="number" step="any" id="patroly"></label></div><button type="button" id="patroladd">Add waypoint</button><div id="patrolrows"></div></div></div></div></div>
<input type="hidden" name="patrol_points" id="patrolpoints"><p class="muted">Gold marker: spawn. Click within the circle or drag a numbered waypoint. Terrain is checked when saving; test obstacles, water and pathfinding in game. Random roaming uses the server's native movement; waypoint speed applies to routes.</p></div>
<link rel="stylesheet" href="worldboss-patrol.css?v=3501"><script type="application/json" id="patrolinitial"><?=json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><script src="worldboss-patrol.js?v=3501" defer></script>
<?php }
