<?php
// Database-free patrol compiler, ownership and package portability checks.
function check($truth,$label){if(!$truth)throw new RuntimeException($label);}
function rejects($fn,$label){try{$fn();}catch(Exception $e){return;}throw new RuntimeException($label);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid integer');return (int)$v;}
class PatrolResult{
 function __construct(public array $rows=[]){}
 function fetch($mode=null){return $this->rows[0]??false;}
 function fetchAll($mode=null){return $this->rows;}
 function fetchColumn(){return $this->rows?array_values($this->rows[0])[0]:false;}
}
$spawns=[41=>['MovementType'=>0,'wander_distance'=>0],42=>['MovementType'=>0,'wander_distance'=>0]];
$addons=[];$waypoints=[410=>[['point'=>1,'position_x'=>123]]];$shared=[];
function q($sql,$args=[]){
 global $spawns,$addons,$waypoints,$shared;
 [$a,$b,$c,$d,$e,$f,$g,$h]=array_pad($args,8,null);
 if(str_contains($sql,'SELECT MovementType,wander_distance'))return new PatrolResult(isset($spawns[$a])?[$spawns[$a]]:[]);
 if(str_contains($sql,'SELECT * FROM acore_world.creature_addon'))return new PatrolResult(isset($addons[$a])?[$addons[$a]]:[]);
 if(str_contains($sql,'SELECT 1 FROM acore_world.creature_template_addon')){check(!str_contains($sql,'FOR UPDATE'),'Read-only template addon requires UPDATE privilege.');check(str_contains($sql,'LOCK IN SHARE MODE'),'Template addon reference must retain shared lock.');return new PatrolResult(isset($shared[$a])?[[1]]:[]);}
 if(str_contains($sql,'SELECT 1 FROM acore_world.creature_addon'))return new PatrolResult(array_filter($addons,fn($r)=>$r['path_id']==$a&&(!str_contains($sql,'guid<>')||$r['guid']!=$b))?[[1]]:[]);
 if(str_contains($sql,'SELECT 1 FROM acore_world.waypoint_data'))return new PatrolResult(!empty($waypoints[$a])?[[1]]:[]);
 if(str_contains($sql,'FROM acore_world.waypoint_data WHERE id=? ORDER BY point'))return new PatrolResult($waypoints[$a]??[]);
 if(str_starts_with($sql,'INSERT INTO acore_world.waypoint_data')){$waypoints[$a][]=['point'=>$b,'position_x'=>$c,'position_y'=>$d,'position_z'=>$e,'delay'=>$f,'move_type'=>$g,'action'=>0,'orientation'=>$h];return new PatrolResult();}
 if(str_starts_with($sql,'INSERT INTO acore_world.creature_addon')){$addons[$a]=['guid'=>$a,'path_id'=>$b,'mount'=>0,'auras'=>''];return new PatrolResult();}
 if(str_starts_with($sql,'DELETE FROM acore_world.waypoint_data')){unset($waypoints[$a]);return new PatrolResult();}
 if(str_starts_with($sql,'DELETE FROM acore_world.creature_addon')){unset($addons[$a]);return new PatrolResult();}
 if(str_starts_with($sql,'UPDATE acore_world.creature SET MovementType')){$spawns[$c]=['MovementType'=>$a,'wander_distance'=>$b];return new PatrolResult();}
 throw new RuntimeException('Unexpected fixture SQL: '.$sql);
}
require __DIR__.'/../../source/public/quest-packages.php';
$a=['map'=>0,'zone'=>12,'area'=>12,'x'=>-9000.0,'y'=>100.0,'z'=>60.0,'orientation'=>0.0,'respawn'=>60];
$pt=fn($x,$y,$wait)=>['map'=>0,'zone'=>12,'area'=>12,'x'=>$x,'y'=>$y,'z'=>60.0,'u'=>.3,'v'=>.4,'wait'=>$wait];
$points=[$pt(-8990,100,1),$pt(-9000,110,2),$pt(-9010,100,3),$pt(-9000,90,4)];
$m=['mode'=>'loop','pattern'=>'circle','speed'=>'run','radius'=>15,'points'=>$points];
$p=array_replace($a,['movement'=>$m]);
wbPatrolBounds($p,$m);
check(wbPatrolRoute($p)===$points,'Circle must not return to center.');
$back=array_replace($m,['mode'=>'return','pattern'=>'back','points'=>array_slice($points,0,3)]);
$r=wbPatrolRoute(array_replace($a,['movement'=>$back]));
check(count($r)===4&&$r[3]===$points[1],'Back and forth must reverse intermediate destinations.');
$legacy=array_replace($m,['mode'=>'return']);unset($legacy['pattern']);$r=wbPatrolRoute(array_replace($a,['movement'=>$legacy]));
check(count($r)===8&&$r[0]['x']===$a['x'],'Legacy route must retain spawn and reverse behavior.');
rejects(fn()=>wbPatrolBounds($a,array_replace($m,['radius'=>5])),'Out-of-radius waypoint accepted.');
rejects(fn()=>pkMovement(array_replace($m,['points'=>[$points[0],$points[0],$points[2]]]),$a),'Overlapping path accepted.');
$shared[411]=true;
$first=wbPatrolApply(41,$p,[],false,true);
check($first['movement']['path_id']===412&&isset($first['movement']['addon_hash']),'Path collision not remapped.');
check(count($waypoints[410])===1&&count($waypoints[412])===4&&$waypoints[412][2]['delay']===3000&&$waypoints[412][0]['move_type']===1,'Wrong compiler output or overwrote unrelated path.');
wbPatrolVerify(41,$first,true);
$shared[412]=true;
rejects(fn()=>wbPatrolVerify(41,$first,true),'Shared template path not detected.');
unset($shared[412]);
$portable=pkPublicPoint($first);
check(!isset($portable['movement']['path_id'],$portable['movement']['addon_hash'])&&$portable['movement']['pattern']==='circle','Local path IDs leaked.');
check(pkPublicPoint($portable)===$portable,'Portable movement not stable through reimport.');
$second=wbPatrolApply(42,$portable,[],false,true);
check($second['movement']['path_id']===420&&count($waypoints[420])===4,'Imported route not recreated with new GUID.');
$waypoints[412][0]['delay']=999;
rejects(fn()=>wbPatrolVerify(41,$first,true),'Changed live waypoint not detected.');
$waypoints[412][0]['delay']=1000;
$addons[41]['auras']='123';
rejects(fn()=>wbPatrolVerify(41,$first,true),'Modified external addon not detected.');
$addons[41]['auras']='';
$roam=array_replace($a,['movement'=>['mode'=>'random','speed'=>'walk','radius'=>20,'points'=>[]]]);
$changed=wbPatrolApply(41,$roam,$first,false,true);
check(!isset($waypoints[412],$addons[41])&&isset($waypoints[410],$waypoints[420])&&$spawns[41]['MovementType']===1&&$spawns[41]['wander_distance']===20,'Switch to roaming did not safely remove owned path.');
wbPatrolVerify(41,$changed,true);
wbPatrolApply(42,$second,$second,true,true);
check(!isset($waypoints[420],$addons[42])&&isset($waypoints[410]),'Removing own patrol damaged other path.');
check(pkRootKind(['format'=>'creation-studio-creature/3'])==='creature','New package root wrong.');
check(!isset(pkPublicPoint($a)['movement']),'Old stationary package shape changed.');
echo "Creature patrol geometry, ownership, collision, portable route and cleanup verified.\n";

// Exact GPS patrols use the same compiler with scouted standing Z and facing.
function locationRefs(){return ['areaMaps'=>[440=>1,441=>1,14=>1],'parents'=>[440=>0,441=>440,14=>0]];}
function csCombatNumber($k,$min,$max){$v=$_POST[$k];if(!is_numeric($v)||$v<$min||$v>$max)throw new Exception('Invalid number');return (float)$v;}
require_once __DIR__.'/../../source/public/npc-services.php';
$gps=['map'=>1,'zone'=>440,'area'=>440,'x'=>-10500.0,'y'=>-3600.0,'z'=>25.0,'orientation'=>1.0,'respawn'=>60,'gps_manual'=>true];
$gp1=['map'=>1,'zone'=>440,'area'=>441,'x'=>-10510.0,'y'=>-3600.0,'z'=>25.25,'orientation'=>1.25,'wait'=>2];
$gp2=array_replace($gp1,['x'=>-10490.0,'z'=>27.5,'orientation'=>2.75,'wait'=>5]);
$gm=['mode'=>'return','pattern'=>'back','speed'=>'walk','radius'=>30,'points'=>[$gp1,$gp2]];
$gpsMove=wbGpsMovement($gm,$gps);check($gpsMove['points'][0]['z']===25.25,'GPS standing elevation preserved.');
rejects(fn()=>wbGpsMovement(array_replace($gm,['radius'=>5]),$gps),'GPS radius bypass.');
rejects(fn()=>wbGpsMovement(array_replace($gm,['points'=>[$gp1,array_replace($gp2,['zone'=>14,'area'=>14])]]),$gps),'Cross-zone GPS route accepted.');
rejects(fn()=>wbGpsMovement(array_replace($gm,['points'=>[$gp1,array_replace($gp2,['z'=>null])]]),$gps),'Unscouted GPS waypoint accepted.');
rejects(fn()=>wbGpsMovement(array_replace($gm,['points'=>[$gp1,$gp1]]),$gps),'Overlapping GPS points accepted.');
$_POST=['patrol_mode'=>'back','patrol_radius'=>'30','patrol_speed'=>'walk','patrol_points'=>json_encode([$gp1,$gp2])];
rejects(fn()=>wbMovement($gps),'Unconfirmed GPS route accepted.');$_POST['gps_patrol_confirm']='1';
check(wbMovement($gps)===$gpsMove,'Posted GPS route mismatch.');
$spawns[43]=['MovementType'=>0,'wander_distance'=>0];$spawns[44]=$spawns[43];
$liveGps=wbPatrolApply(43,$gps+['movement'=>$gpsMove],[],false,true);
wbPatrolVerify(43,$liveGps,true);
check($waypoints[430][0]['orientation']===1.25&&$waypoints[430][1]['position_z']===27.5&&$waypoints[430][1]['delay']===5000,'GPS patrol native rows.');
$portableGps=pkPublicPoint($liveGps);
pkPublicGpsFormat('creation-studio-quest/8',[$portableGps]);pkPublicGpsFormat('creation-studio-creature/8',[$portableGps]);
rejects(fn()=>pkPublicGpsFormat('creation-studio-creature/7',[$portableGps]),'GPS movement accepted on old package.');
check(!isset($portableGps['movement']['path_id'],$portableGps['movement']['addon_hash'])&&pkPublicPoint($portableGps)===$portableGps,'GPS package portable roundtrip.');
$importedGps=wbPatrolApply(44,$portableGps,[],false,true);
check($importedGps['movement']['path_id']===440&&$waypoints[440]===$waypoints[430],'GPS import remaps native path.');
$waypoints[430][0]['orientation']=2.0;rejects(fn()=>wbPatrolVerify(43,$liveGps,true),'Externally changed GPS facing accepted.');
$waypoints[430][0]['orientation']=1.25;
$idle=wbPatrolApply(43,$gps+['movement'=>['mode'=>'stationary','speed'=>'walk','radius'=>30,'points'=>[]]],$liveGps,false,true);
check(!isset($waypoints[430],$addons[43])&&isset($waypoints[440]),'GPS path cleanup changed another spawn.');
wbPatrolVerify(43,$idle,true);
echo "Exact GPS patrol validation, native orientation, portable remapping and cleanup passed.\n";

// Read-only movement card: accurate saved settings, separate staged settings,
// and no editable action for a stationary service NPC.
if(!function_exists('h')){function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}}
$still=wbMovementSummary([]);
check($still===['label'=>'Stationary','details'=>''],'Missing stationary summary.');
$roam=['mode'=>'random','radius'=>10.25,'speed'=>'walk','points'=>[]];
check(wbMovementSummary($roam)===['label'=>'Random roaming','details'=>'Roaming radius: 10.25 yards'],'Random radius display.');
$circle=['mode'=>'loop','pattern'=>'circle','radius'=>15,'speed'=>'run','points'=>[['x'=>1],['x'=>2],['x'=>3]]];
check(wbMovementSummary($circle)===['label'=>'Circular loop','details'=>'Patrol radius: 15 yards · 3 saved waypoints · Run'],'Waypoint and speed display.');
check(wbMovementPending($circle+['path_id'=>421,'addon_hash'=>'ignored'],$circle)===null,'Ownership metadata is not a movement edit.');
check(wbMovementPending($circle,array_replace($circle,['points'=>[['x'=>4],['x'=>5],['x'=>6]]]))!==null,'Same-size waypoint change must remain pending.');
ob_start();wbMovementCard($roam,'?view=placement&creature=900000&patrol=9',true,$circle);$card=ob_get_clean();
check(str_contains($card,'cs-movement-art')&&str_contains($card,'Edit Movement &amp; Patrol')&&str_contains($card,'&amp;patrol=9'),'Movement button and escaping.');
check(str_contains($card,'Random roaming')&&str_contains($card,'Unpublished changes')&&str_contains($card,'Circular loop'),'Saved and pending movement separated.');
ob_start();wbMovementCard([],null,true,null,'Stationary NPC role.');$locked=ob_get_clean();
check(!str_contains($locked,'cs-movement-action')&&str_contains($locked,'Stationary NPC role.'),'Locked movement must not offer edit.');
echo "Movement summary, pending state and accessible card actions passed.\n";
