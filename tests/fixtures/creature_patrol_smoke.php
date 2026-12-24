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
 [$a,$b,$c,$d,$e,$f,$g]=array_pad($args,7,null);
 if(str_contains($sql,'SELECT MovementType,wander_distance'))return new PatrolResult(isset($spawns[$a])?[$spawns[$a]]:[]);
 if(str_contains($sql,'SELECT * FROM acore_world.creature_addon'))return new PatrolResult(isset($addons[$a])?[$addons[$a]]:[]);
 if(str_contains($sql,'SELECT 1 FROM acore_world.creature_template_addon')){check(!str_contains($sql,'FOR UPDATE'),'Read-only template addon requires UPDATE privilege.');check(str_contains($sql,'LOCK IN SHARE MODE'),'Template addon reference must retain shared lock.');return new PatrolResult(isset($shared[$a])?[[1]]:[]);}
 if(str_contains($sql,'SELECT 1 FROM acore_world.creature_addon'))return new PatrolResult(array_filter($addons,fn($r)=>$r['path_id']==$a&&(!str_contains($sql,'guid<>')||$r['guid']!=$b))?[[1]]:[]);
 if(str_contains($sql,'SELECT 1 FROM acore_world.waypoint_data'))return new PatrolResult(!empty($waypoints[$a])?[[1]]:[]);
 if(str_contains($sql,'SELECT * FROM acore_world.waypoint_data'))return new PatrolResult($waypoints[$a]??[]);
 if(str_starts_with($sql,'INSERT INTO acore_world.waypoint_data')){$waypoints[$a][]=['point'=>$b,'position_x'=>$c,'position_y'=>$d,'position_z'=>$e,'delay'=>$f,'move_type'=>$g,'action'=>0,'orientation'=>0];return new PatrolResult();}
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
