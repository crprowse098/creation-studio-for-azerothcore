<?php
// Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only.
if(!function_exists('q')){http_response_code(404);exit;}
// MySQL FLOAT output can be rounded to six significant digits. Cast on the
// server before PDO serializes the single-precision value.
function csSpawnSelect($fields=['position_x','position_y','position_z','orientation']){
 $allowed=['position_x','position_y','position_z','orientation','wander_distance','target_x','target_y','target_z','target_o','rotation0','rotation1','rotation2','rotation3','size'];
 foreach($fields as $f)if(!in_array($f,$allowed,true))throw new LogicException('Unknown precision column.');
 return 'SELECT *,'.implode(',',array_map(fn($f)=>"CAST(`$f` AS DECIMAL(24,12)) AS `cs_$f`",$fields));
}
function csSpawnNumber($row,$field){
 $v=$row['cs_'.$field]??$row[$field]??null;
 if(!is_numeric($v)||!is_finite((float)$v))throw new Exception('Invalid live coordinate '.$field.'.');
 return (float)$v;
}
function csSpawnFloat($v){return unpack('f',pack('f',(float)$v))[1];}
function csSpawnDifference($row,$p,$fields=['position_x'=>'x','position_y'=>'y','position_z'=>'z','orientation'=>'orientation']){
 foreach($fields as $col=>$key){
  if(!isset($p[$key])||!is_numeric($p[$key])||!is_finite((float)$p[$key]))throw new Exception('Invalid saved coordinate '.$key.'.');
  $want=csSpawnFloat($p[$key]);$actual=csSpawnNumber($row,$col);$delta=abs($actual-$want);
  $angle=in_array($col,['orientation','target_o'],true);
  if($angle){$delta=fmod($delta,2*M_PI);$delta=min($delta,2*M_PI-$delta);}
  if($delta>($angle?0.001:0.01))return sprintf('%s: saved %.9f, live %.9f', $key,(float)$p[$key],$actual);
 }
 return null;
}
function csSpawnAssertGeometry($row,$p,$fields=['position_x'=>'x','position_y'=>'y','position_z'=>'z','orientation'=>'orientation']){
 if(($diff=csSpawnDifference($row,$p,$fields))!==null)throw new Exception('Live spawn coordinates or facing changed ('.$diff.(!empty($row['guid'])?'; GUID '.(int)$row['guid']:'').'); manual review required.');
}
// Warning only: 3D one-yard neighborhood, public phase, same map.
// AzerothCore may refine a saved zone-level area to a known child during
// startup. Never relax map, zone, coordinates, facing or ownership checks.
function csSpawnAreaRefinement($saved,$live,$refs=null){
 foreach(['map','zone','area'] as $k)if(!isset($saved[$k])||filter_var($saved[$k],FILTER_VALIDATE_INT)===false)return false;
 foreach(['map','zoneId','areaId'] as $k)if(!isset($live[$k])||filter_var($live[$k],FILTER_VALIDATE_INT)===false)return false;
 $map=(int)$saved['map'];$zone=(int)$saved['zone'];$old=(int)$saved['area'];$new=(int)$live['areaId'];
 if($map!==(int)$live['map']||$zone!==(int)$live['zoneId']||$zone<1||$old<1||$new<1)return false;
 if($old===$new)return true;
 $refs=$refs??locationRefs();
 $descends=function($child,$parent)use($map,$refs){
  $seen=[];
  while($child>0&&!isset($seen[$child])){
   if(!isset($refs['areaMaps'][$child])||(int)$refs['areaMaps'][$child]!==$map)return false;
   if($child===$parent)return true;
   $seen[$child]=true;$child=(int)($refs['parents'][$child]??0);
  }
  return false;
 };
 return $descends($old,$zone)&&$descends($new,$old);
}
function csSpawnAssertArea($saved,$live){
 if(!csSpawnAreaRefinement($saved,$live))throw new Exception('Live spawn zone or area changed; manual review required. Saved zone '.($saved['zone']??'?').' / area '.($saved['area']??'?').'; live zone '.($live['zoneId']??'?').' / area '.($live['areaId']??'?').'.');
 return (int)$live['areaId'];
}
function csSpawnNeighbors($p,$exclude=0){
 $rows=q('SELECT c.guid,c.id,t.name, CAST(c.position_x AS DECIMAL(24,12)) AS x, CAST(c.position_y AS DECIMAL(24,12)) AS y, CAST(c.position_z AS DECIMAL(24,12)) AS z FROM acore_world.creature c JOIN acore_world.creature_template t ON t.entry=c.id WHERE c.map=? AND (c.phaseMask & 1)<>0 AND c.guid<>? AND c.position_x BETWEEN ? AND ? AND c.position_y BETWEEN ? AND ? AND c.position_z BETWEEN ? AND ? LIMIT 100',[$p['map'],$exclude,$p['x']-1,$p['x']+1,$p['y']-1,$p['y']+1,$p['z']-1,$p['z']+1])->fetchAll(PDO::FETCH_ASSOC);
 $out=[];foreach($rows as $r){$distance=sqrt(($r['x']-$p['x'])**2+($r['y']-$p['y'])**2+($r['z']-$p['z'])**2);if($distance<=1)$out[]=$r+['distance'=>$distance];}return $out;
}
function csSpawnWarning($p,$exclude=0){
 $near=csSpawnNeighbors($p,$exclude);if(!$near)return '';
 return ' Nearby public spawns (within 1 yard): '.implode('; ',array_map(fn($r)=>$r['name'].' #'.$r['guid'].' ('.number_format($r['distance'],2).' yd)',array_slice($near,0,5))).'. Check for unintended overlap.';
}
