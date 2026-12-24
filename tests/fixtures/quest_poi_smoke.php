<?php
// Pure geometry, objective and native row tests. No database access.
function q($sql,$args=[]){throw new RuntimeException('Unexpected SQL');}
function num($v,$min=0,$max=2147483647){
    if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid numeric field');
    return (int)$v;
}
require __DIR__.'/../../source/public/quest-poi.php';
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
function rejected($fn,$message){try{$fn();}catch(Exception $e){return;}throw new RuntimeException($message);}
$zones=[12=>['map_id'=>0,'record_id'=>30,'x1'=>-8000,'x2'=>-10000,'y1'=>1500,'y2'=>-1500]];
$d=['ender'=>240,'RequiredNpcOrGo1'=>900000,'RequiredNpcOrGoCount1'=>1,'RequiredItemId1'=>123,'RequiredItemCount1'=>1];
$p=['objective'=>0,'zone'=>12,'map'=>0,'world_map_area'=>30,'points'=>[['x'=>-9000,'y'=>100]]];
$turn=$p;$turn['objective']=-1;
$area=$p;$area['objective']=4;$area['points']=[['x'=>-9000,'y'=>100],['x'=>-9000,'y'=>200],['x'=>-8900,'y'=>200],['x'=>-8900,'y'=>100]];
$markers=csPoiNormalize([$p,$area,$turn],$d,$zones);
check(count($markers)===3,'3 valid marker types');
$rows=csPoiRows(900017,$markers);
check(count($rows['quest_poi'])===3&&count($rows['quest_poi_points'])===6,'native row count');
check($rows['quest_poi'][2]['ObjectiveIndex']===-1,'turn-in sentinel');
check($rows['quest_poi'][1]['WorldMapAreaId']===30,'DBC identity, not zone');
check($rows['quest_poi_points'][0]['X']===-9000,'signed world coordinate');
check($rows['quest_poi_points'][1]['Idx1']===1&&$rows['quest_poi_points'][4]['Idx2']===3,'polygon index ordering');
check(csPoiRows(900099,$markers)['quest_poi_points'][0]['QuestID']===900099,'import local quest ID');
check(csPoiNormalize([],$d)===[],'no maps needed for legacy quests');
$bad=$area;$bad['points']=[$area['points'][0],$area['points'][2],$area['points'][1],$area['points'][3]];
rejected(fn()=>csPoiNormalize([$bad],$d,$zones),'crossing polygon accepted');
rejected(fn()=>csPoiNormalize([array_replace($p,['world_map_area'=>12])],$d,$zones),'zone ID used as WorldMapArea');
rejected(fn()=>csPoiNormalize([array_replace($p,['objective'=>3])],$d,$zones),'empty objective accepted');
rejected(fn()=>csPoiNormalize([array_replace($area,['objective'=>-1])],$d,$zones),'turn-in polygon accepted');
rejected(fn()=>csPoiNormalize([array_replace($p,['points'=>[['x'=>-7000,'y'=>100]]])],$d,$zones),'out-of-zone coordinate accepted');
check(csPoiOnlyRevision($d,array_replace($d,['_poi'=>$markers])),'marker-only revision');
check(!csPoiOnlyRevision($d,array_replace($d,['ender'=>241,'_poi'=>$markers])),'non-marker change');
$refs=csPoiReferenceEntries(['starter'=>240,'ender'=>240,'RequiredNpcOrGo1'=>240,'RequiredNpcOrGoCount1'=>1,'RequiredNpcOrGo2'=>-123,'RequiredNpcOrGoCount2'=>2,'RequiredNpcOrGo3'=>99,'RequiredNpcOrGoCount3'=>0]);
check($refs['creature']===[240=>['starter','ender','objective:0']],'combined NPC roles');
check($refs['object']===[123=>['objective:1']],'negative objective is a game object');
check(csPoiContains($zones[12],0,-9000,100),'reversed map axes');
check(!csPoiContains($zones[12],1,-9000,100),'wrong continent rejected');
check(csPoiSpawnZone($zones,['map'=>0,'x'=>-9000,'y'=>100,'zoneId'=>0])===12,'infer zone when spawn metadata is empty');
echo "Quest POI geometry, objective indices and destination quest IDs verified.\n";
