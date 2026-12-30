<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
if(!function_exists('q')){http_response_code(404);exit;}
// The same portable recipe and compiler serve public spawns and world bosses.
require_once __DIR__.'/spawn-precision.php';
const CS_PUBLIC_PATROL_FEATURE=1;
const CS_GPS_PATROL_FEATURE=1;
function wbPatrolRoute($p){
 $m=$p['movement']??[];if(!in_array($m['mode']??'stationary',['loop','return'],true))return [];
 $pattern=$m['pattern']??'legacy';
 $route=in_array($pattern,['circle','back'],true)?$m['points']:array_merge([['x'=>$p['x'],'y'=>$p['y'],'z'=>$p['z'],'wait'=>0]+(!empty($p['gps_manual'])?['orientation'=>$p['orientation']]:[])],$m['points']);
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
// GPS patrol coordinates are scouted standing positions, not terrain samples.
function wbGpsPatrolPoint($pt,$anchor){
 $keys=['map','zone','area','x','y','z','orientation','wait'];
 if(!is_array($pt)||array_diff($keys,array_keys($pt))||array_diff(array_keys($pt),$keys))throw new Exception('GPS waypoint needs map, zone, area, X, Y, Z, facing and wait.');
 foreach($keys as $k)if(!isset($pt[$k])||!is_scalar($pt[$k]))throw new Exception('Complete all GPS waypoint fields.');
 $out=array_intersect_key(csNpcGpsSaved($pt),array_flip(array_slice($keys,0,7)));
 if($out['map']!==(int)$anchor['map']||$out['zone']!==(int)$anchor['zone'])throw new Exception('GPS waypoints must stay on the same map and zone as the spawn.');
 return $out+['wait'=>num($pt['wait'],0,3600)];
}
function wbGpsMovement($m,$p){
 csNpcGpsSaved($p);
 if(!is_array($m)||!in_array($m['mode']??null,['stationary','random','loop','return'],true)||!in_array($m['speed']??null,['walk','run'],true)||!is_array($m['points']??null)||!array_is_list($m['points'])||count($m['points'])>60)throw new Exception('Invalid GPS patrol.');
 $radius=$m['radius']??null;
 if(!is_scalar($radius)||!is_numeric($radius)||!is_finite((float)$radius)||$radius<1||$radius>500)throw new Exception('GPS patrol radius must be 1–500 yards.');
 $out=['mode'=>$m['mode'],'speed'=>$m['speed'],'radius'=>(float)$radius,'points'=>[]];
 $routed=in_array($m['mode'],['loop','return'],true);
 if($routed){
  $pattern=$m['pattern']??null;
  if(!in_array($pattern,['circle','back','custom'],true)||!$m['points'])throw new Exception('Choose a supported GPS patrol pattern and add waypoints.');
  $out['pattern']=$pattern;
  foreach($m['points'] as $pt)$out['points'][]=wbGpsPatrolPoint($pt,$p);
 }elseif(isset($m['pattern'])||$m['points'])throw new Exception('Stationary or roaming movement does not use waypoints.');
 wbPatrolBounds($p,$out);
 return $out;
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
   if(!empty($p['gps_manual'])){$points[]=wbGpsPatrolPoint($a,$p);continue;}
   $pt=psPoint($p['zone'],$u,$v);
   // The zone map may include neighboring zones: check terrain area too.
   if(!in_array($choice,['loop','return'],true))csSceneAssertTerrainZone($pt['area'],$p['zone']);
   $points[]=$pt+['u'=>(float)$u,'v'=>(float)$v,'wait'=>$w];
  }
 }
 $m=['mode'=>$mode,'speed'=>$speed,'radius'=>$radius,'points'=>$points];
 if(in_array($choice,['circle','back','custom'],true))$m['pattern']=$choice;
 if(!empty($p['gps_manual'])){
  if($mode!=='stationary'&&($_POST['gps_patrol_confirm']??'')!=='1')throw new Exception('Confirm that you scouted and reviewed the GPS patrol route.');
  return wbGpsMovement($m,$p);
 }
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
 $rows=q(csSpawnSelect(['position_x','position_y','position_z','orientation']).' FROM acore_world.waypoint_data WHERE id=? ORDER BY point'.$suffix,[$owned])->fetchAll(PDO::FETCH_ASSOC);$route=wbPatrolRoute($p);
 if(count($rows)!==count($route))throw new Exception('Live waypoint count differs from the saved patrol.');
 foreach($rows as $i=>$row){
  $pt=$route[$i];if((int)$row['point']!==$i+1||(int)$row['delay']!==$pt['wait']*1000||(int)$row['move_type']!==($m['speed']==='run'?1:0)||!empty($row['action']))throw new Exception('Live waypoint settings differ from the saved patrol.');
  csSpawnAssertGeometry($row,$pt+['orientation'=>0],['position_x'=>'x','position_y'=>'y','position_z'=>'z','orientation'=>'orientation']);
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
  foreach($route as $i=>$pt)q('INSERT INTO acore_world.waypoint_data (id,point,position_x,position_y,position_z,delay,move_type,orientation) VALUES (?,?,?,?,?,?,?,?)',[$path,$i+1,$pt['x'],$pt['y'],$pt['z'],$pt['wait']*1000,$m['speed']==='run'?1:0,$pt['orientation']??0]);
  q('INSERT INTO acore_world.creature_addon (guid,path_id) VALUES (?,?) ON DUPLICATE KEY UPDATE path_id=VALUES(path_id)',[$guid,$path]);$m['path_id']=$path;
  if($strict)$m['addon_hash']=wbPatrolAddonHash(q('SELECT * FROM acore_world.creature_addon WHERE guid=?',[$guid])->fetch(PDO::FETCH_ASSOC));
 }
 q('UPDATE acore_world.creature SET MovementType=?,wander_distance=?,currentwaypoint=0 WHERE guid=?',[$type,$radius,$guid]);$p['movement']=$m;return $p;
}
// Read-only dashboard presentation shared by public spawns and world bosses.
function wbMovementSummary($m){
 $mode=$m['mode']??'stationary';$pattern=$m['pattern']??$mode;
 $labels=['stationary'=>'Stationary','random'=>'Random roaming','circle'=>'Circular loop','back'=>'Back-and-forth','custom'=>'Custom waypoints','loop'=>'Waypoint loop','return'=>'Return route'];
 $details=[];
 if($mode!=='stationary'&&isset($m['radius'])&&is_numeric($m['radius']))$details[]=($mode==='random'?'Roaming radius: ':'Patrol radius: ').rtrim(rtrim(sprintf('%.2f',(float)$m['radius']),'0'),'.').' yards';
 if(in_array($mode,['loop','return'],true)){
  $count=is_array($m['points']??null)?count($m['points']):0;$details[]=$count.' saved waypoint'.($count===1?'':'s');
  $details[]=($m['speed']??'walk')==='run'?'Run':'Walk';
 }
 return ['label'=>$labels[$pattern]??$labels[$mode]??'Unknown movement','details'=>implode(' · ',$details)];
}
function wbMovementPending($saved,$pending){
 if($pending===null)return null;
 $keys=array_flip(['mode','pattern','radius','speed','points']);
 return array_intersect_key($saved,$keys)==array_intersect_key($pending,$keys)?null:$pending;
}
function wbMovementCard($m,$href,$published,$pending=null,$note='',$showStatus=true){
 $summary=wbMovementSummary($m);$next=$pending===null?null:wbMovementSummary($pending);
 ?>
 <div class="cs-movement-card">
  <div class="cs-movement-overview">
   <span class="cs-movement-art" data-art="patrol" aria-hidden="true"></span>
   <div class="cs-movement-info">
    <div class="cs-movement-heading"><strong>Movement &amp; Patrol</strong><?php if($showStatus):?><span class="cs-status cs-status-<?=$published?'published':'draft'?>"><?=$published?'Published':'Draft'?></span><?php endif;?></div>
    <strong class="cs-movement-pattern"><?=h($summary['label'])?></strong>
    <?php if($summary['details']!==''):?><p class="muted"><?=h($summary['details'])?></p><?php endif;?>
    <?php if($next!==null):?><div class="cs-movement-pending"><span class="cs-status cs-status-modified">Unpublished changes</span><p>Pending: <strong><?=h($next['label'])?></strong><?=$next['details']!==''?' · '.h($next['details']):''?></p></div><?php endif;?>
   </div>
  </div>
  <?php if($href!==null):?><a class="cs-action cs-action-primary cs-movement-action" href="<?=h($href)?>">Edit Movement &amp; Patrol <span aria-hidden="true">→</span></a><?php endif;?>
  <?php if($note!==''):?><p class="muted cs-movement-note"><?=h($note)?></p><?php endif;?>
 </div>
 <?php
}
function wbMovementView($p,$public=false){
 if($public&&!empty($p['gps_manual'])){wbGpsMovementView($p);return;}
 $m=$p['movement']??[];$choice=$m['pattern']??$m['mode']??'stationary';
 $zone=$public?psManifest()[(int)$p['zone']]:null;
 $data=['public'=>$public,'anchor'=>$public?array_intersect_key($p,array_flip(['x','y','zone','map'])):null,'zones'=>$public?[(int)$p['zone']=>$zone]:psManifest(),'points'=>$m['points']??[]];
 ?>
<h3 class="cs-section-title" data-art="patrol">Movement &amp; Patrol</h3><div class="guide" id="wbpatrol">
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

function wbGpsMovementView($p){
 $m=$p['movement']??[];$choice=$m['pattern']??$m['mode']??'stationary';
 $data=['anchor'=>array_intersect_key($p,array_flip(['map','zone','area','x','y','z','orientation'])),'points'=>$m['points']??[]];
 ?>
 <section id="gpspatrol" class="guide"><h3 class="cs-section-title" data-art="patrol">Exact GPS Movement &amp; Patrol</h3>
 <p class="muted">Use scouted standing coordinates, even where a zone map is unavailable. All waypoints must be in the spawn's map and zone. Vendors and other stationary service roles cannot patrol. Verify obstacles, floors and pathfinding in game.</p>
 <div class="grid"><label>Movement type<select name="patrol_mode" id="gpspatrolmode"><?php foreach(['stationary'=>'Stationary','random'=>'Random roaming','circle'=>'Circular loop','back'=>'Back-and-forth','custom'=>'Custom waypoints'] as $key=>$title):?><option value="<?=h($key)?>" <?=$choice===$key?'selected':''?>><?=h($title)?></option><?php endforeach;?></select></label>
 <label id="gpspatrolradiuslabel">Patrol radius (yards)<input id="gpspatrolradius" name="patrol_radius" type="number" min="1" max="500" step="any" value="<?=h($m['radius']??50)?>" required></label>
 <label id="gpspatrolspeedlabel">Speed<select name="patrol_speed"><option value="walk">Walk</option><option value="run" <?=($m['speed']??'')==='run'?'selected':''?>>Run</option></select></label></div>
 <div class="patrol-grid"><div><svg id="gpspatrolsvg" viewBox="0 0 600 600" role="img" aria-label="Local GPS patrol grid"></svg><p id="gpspatrolcoords" class="muted">Move cursor over grid for coordinates. Gold = spawn; blue = waypoint; red = unreviewed or invalid.</p></div>
 <div><p id="gpspatrolstatus" role="status"></p><div id="gpspatrolroute">
 <div class="grid"><label>Heading (degrees)<input id="gpspatrolheading" type="number" min="0" max="360" value="0"></label><label>Default wait (seconds)<input id="gpspatrolwait" type="number" min="0" max="3600" value="0"></label></div>
 <button type="button" id="gpspatrolgenerate">Generate route</button> <button type="button" id="gpspatrolclear">Clear route</button>
 <p class="muted">Generated points are suggestions only: edit each and enter its personally scouted Z and area before saving. Click the grid to fill X/Y; dragging an existing point requires rescouting it.</p>
 <label>Paste waypoint .gps output<textarea id="gpspatrolpaste" rows="3" placeholder="Map: … Zone: … Area: … X: … Y: … Z: … Orientation: …"></textarea></label><button type="button" id="gpspatrolimport">Import waypoint GPS</button>
 <h4 id="gpspatroleditlabel">Add waypoint</h4>
 <div class="grid"><?php foreach(['map'=>'Map ID','zone'=>'Zone ID','area'=>'Area ID','x'=>'World X','y'=>'World Y','z'=>'Standing Z','orientation'=>'Facing (radians)','wait'=>'Wait (seconds)'] as $key=>$label):?><label><?=h($label)?><input id="gpspatrol-<?=h($key)?>" type="number" step="<?=in_array($key,['map','zone','area','wait'],true)?'1':'any'?>"></label><?php endforeach;?></div>
 <button type="button" id="gpspatroladd">Add waypoint</button> <button type="button" id="gpspatrolcancel">Cancel edit</button>
 <div id="gpspatrolrows" style="max-height:360px;overflow:auto"></div></div></div></div>
 <label id="gpspatrolconfirm"><input type="checkbox" name="gps_patrol_confirm" value="1"> I scouted the route or roaming area in game and reviewed the standing elevations and facing.</label>
 <input type="hidden" name="patrol_points" id="gpspatrolpoints">
 </section><link rel="stylesheet" href="worldboss-patrol.css?v=370gps"><script type="application/json" id="gpspatrolinitial"><?=json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script><script src="gps-placement.js?v=370gps" defer></script><script src="worldboss-patrol.js?v=370gps" defer></script><script src="gps-patrol.js?v=370gps" defer></script>
 <?php
}
