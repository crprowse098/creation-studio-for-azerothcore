<?php
// Creation Studio for AzerothCore. GPL-3.0-only.
if(!function_exists('q')){http_response_code(404);exit;}
function csZoneOptions($zones,$selected,$gps=false){
 $names=[];foreach(locationRefs()['zones']??[] as $v)$names[(int)$v['id']]=$v['name'];
 $groups=[0=>'Eastern Kingdoms',1=>'Kalimdor',530=>'Outland',571=>'Northrend'];$rows=[];
 foreach($zones as $id=>$z){$map=(int)$z['map_id'];if(!isset($groups[$map]))continue;$rows[$map][$id]=$names[$id]??$z['texture']??('Zone '.$id);}
 foreach($groups as $map=>$label){
  if(empty($rows[$map]))continue;natcasesort($rows[$map]);echo '<optgroup label="'.h($label).'">';
  foreach($rows[$map] as $id=>$name)echo '<option value="'.h($id).'"'.((string)$id===(string)$selected?' selected':'').'>'.h($name).'</option>';
  echo '</optgroup>';
 }
 if($gps)echo '<optgroup label="Exact GPS placement"><option value="gps:876">GM Island — exact GPS</option></optgroup>';
}
function csZoneNamed($zones){
 $names=[];foreach(locationRefs()['zones']??[] as $v)$names[(int)$v['id']]=$v['name'];
 foreach($zones as $id=>&$z)$z['name']=$names[$id]??$z['name']??$z['texture']??('Zone '.$id);unset($z);return $zones;
}
