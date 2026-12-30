<?php
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
function rejects($f,$m){try{$f();}catch(Exception $e){ck(str_contains($e->getMessage(),$m),$e->getMessage());return;}throw new RuntimeException('Accepted invalid value: '.$m);}
$portalQuestLive=[];$portalQuestDraft=[];
class PortalQuestResult{function __construct(public $value){}function fetchColumn(){return $this->value;}function fetch($mode=null){return $this->value;}}
function q($sql,$args=[]){
 global $portalQuestLive,$portalQuestDraft;
 if(str_starts_with($sql,'SELECT LogTitle FROM acore_world.quest_template'))return new PortalQuestResult($portalQuestLive[$args[0]]??false);
 if(str_starts_with($sql,'SELECT payload FROM drafts WHERE id='))return new PortalQuestResult($portalQuestDraft[$args[0]]??false);
 if(str_starts_with($sql,'SELECT displayId,type FROM acore_world.gameobject_template'))return new PortalQuestResult(['displayId'=>456,'type'=>10]);
 throw new RuntimeException('Unexpected database access: '.$sql);
}
function locationRefs(){return ['areaMaps'=>[12=>0,87=>0,14=>1,876=>1],'parents'=>[12=>0,87=>12,14=>0,876=>0]];}
function psPoint($zone,$u,$v){return ['map'=>0,'zone'=>(int)$zone,'area'=>87,'x'=>-9300.0,'y'=>200.0,'z'=>60.0];}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
require __DIR__.'/../../source/public/npc-services.php';
require __DIR__.'/../../source/public/quest-scene.php';
require __DIR__.'/../../source/public/gameobject-studio.php';
require __DIR__.'/../../source/public/quest-packages.php';
require __DIR__.'/../../source/public/portal-studio.php';
// Tanaris exact GPS: same-zone refinement is safe; siblings, ancestors,
 // unknown or cross-map IDs must never be silently adopted.
 $areaRefs=['areaMaps'=>[440=>1,2317=>1,2318=>1,2319=>1,9901=>0],'parents'=>[440=>0,2317=>440,2318=>440,2319=>2317,9901=>440]];
 $gps=['map'=>1,'zone'=>440,'area'=>440];
 $liveArea=['map'=>'1','zoneId'=>'440','areaId'=>'2317'];
 ck(csSpawnAreaRefinement($gps,$liveArea,$areaRefs),'Core child area refinement accepted');
 ck(csSpawnAreaRefinement($gps,array_replace($liveArea,['areaId'=>440]),$areaRefs),'Unchanged area accepted');
 ck(csSpawnAreaRefinement($gps,array_replace($liveArea,['areaId'=>2319]),$areaRefs),'Nested child area accepted');
 foreach([['map'=>0],['zoneId'=>2317],['areaId'=>9999],['areaId'=>9901]] as $bad)ck(!csSpawnAreaRefinement($gps,array_replace($liveArea,$bad),$areaRefs),'Unknown or mismatched area rejected');
 $child=array_replace($gps,['area'=>2317]);
 ck(!csSpawnAreaRefinement($child,array_replace($liveArea,['areaId'=>2318]),$areaRefs),'Sibling area rejected');
 ck(!csSpawnAreaRefinement($child,array_replace($liveArea,['areaId'=>440]),$areaRefs),'Ancestor area rejected');
 ck(!csSpawnAreaRefinement($gps,$liveArea,[]),'Missing local area references rejected');
 $p=['map'=>1,'zone'=>876,'area'=>876,'respawn'=>60,'x'=>16230.424,'y'=>16287.430,'z'=>31.4304,'orientation'=>2.737174];
$sp=['guid'=>5300680,'map'=>1,'spawntimesecs'=>60,'position_x'=>16230.4,'position_y'=>16287.4,'position_z'=>31.4304,'orientation'=>2.73717,'cs_position_x'=>'16230.4238281250','cs_position_y'=>'16287.4296875000','cs_position_z'=>'31.4304046631','cs_orientation'=>'2.7371742725'];
ck(csSpawnDifference($sp,$p)===null,'High-precision GM Island comparison');
pkSpawnMatch($sp,$p);
rejects(fn()=>pkSpawnMatch(array_replace($sp,['cs_position_x'=>'16230.5']),$p),'manual review required');
ck(str_contains(csSpawnSelect(),'DECIMAL(24,12)'),'SQL precision');
ck(csSpawnDifference(['orientation'=>6.28318],['orientation'=>0],['orientation'=>'orientation'])===null,'angle wrapping');
$from=['map'=>0,'zone'=>12,'area'=>87,'x'=>-9300,'y'=>200,'z'=>60,'orientation'=>1.2];
$to=['map'=>1,'zone'=>14,'area'=>14,'x'=>-100,'y'=>-4000,'z'=>40,'orientation'=>2.0];
$r=cpRecipe(['name'=>'Travel portal','appearance'=>123,'display'=>456,'size'=>1,'from'=>$from,'to'=>$to,'return'=>true,'return_name'=>'Back','team'=>469,'min_level'=>10,'quest'=>900001,'quest_title'=>'A journey']);
$rows=cpRows(920000,$r);
ck($rows['template']['type']===10&&$rows['template']['AIName']==='SmartGameObjectAI','native game object');
ck($rows['script']['event_type']===64&&$rows['script']['event_param1']===1&&$rows['script']['action_type']===62&&$rows['script']['target_type']===7,'actual use and invoker teleport');
ck($rows['script']['action_param1']===1&&$rows['script']['target_x']===-100.0&&$rows['spawn']['phaseMask']===1,'destination and public phase');
ck(array_column($rows['conditions'],'ConditionTypeOrReference')===[31,36,35,46,6,27,8],'all restrictions compiled');
$back=cpRows(920001,$r,true);
ck($back['script']['action_param1']===0&&$back['script']['target_x']===-9300.0&&count($back['conditions'])===4,'return is directed to source, no entry restrictions');
$m=cpManifest(['format'=>CS_PORTAL_FORMAT,'entries'=>[920000,920001],'recipe'=>$r]);
ck(pkHash($m)===pkHash(cpManifest(json_decode(pkJson($m),true))),'package roundtrip');
rejects(fn()=>cpManifest(array_replace($m,['entries'=>[920000,920000]])),'Duplicate');
rejects(fn()=>cpRecipe($r+['sql'=>'DROP TABLE']),'Unsupported');
$island=array_intersect_key($p,array_flip(['map','zone','area','x','y','z','orientation']));
rejects(fn()=>cpRecipe(array_replace($r,['to'=>$island])),'GM Island');
rejects(fn()=>cpRecipe(array_replace($r,['from'=>$island])),'GM Island');
ck(!cpRecipe(array_replace($r,['from'=>$island,'return'=>false]))['return'],'outbound island allowed');
rejects(fn()=>cpRecipe(array_replace($r,['to'=>$from])),'five yards');
// Custom landing points do not move either actual object. Legacy /1 remains identical.
$landing=array_replace($to,['x'=>-104,'y'=>-4002,'z'=>39.125,'orientation'=>.5]);
$returnLanding=array_replace($from,['x'=>-9303,'y'=>203,'z'=>45.75,'orientation'=>3.2]);
$custom=cpRecipe($r+['arrival_to'=>$landing,'arrival_from'=>$returnLanding]);
$forwardRows=cpRows(920000,$custom);$backRows=cpRows(920001,$custom,true);
ck($forwardRows['spawn']===$rows['spawn']&&$backRows['spawn']===$back['spawn'],'Arrival must not move portals');
ck($forwardRows['script']['target_z']===39.125&&$forwardRows['script']['target_o']===.5,'Indoor arrival Z and facing');
ck($backRows['script']['target_z']===45.75&&$backRows['script']['target_o']===3.2,'Independent return arrival');
$m2=cpManifest(['format'=>CS_PORTAL_FORMAT_ARRIVALS,'entries'=>[920000,920001],'recipe'=>$custom]);
ck(pkHash($m2)===pkHash(cpManifest(json_decode(pkJson($m2),true))),'Extended package roundtrip');
ck(cpFormat($r)===CS_PORTAL_FORMAT,'Legacy package format unchanged');
rejects(fn()=>cpManifest(array_replace($m2,['format'=>CS_PORTAL_FORMAT])),'format does not match');
rejects(fn()=>cpRecipe(array_replace($custom,['return'=>false])),'requires a linked');
rejects(fn()=>cpRecipe(array_replace($custom,['arrival_to'=>array_replace($landing,['x'=>-500])])),'within 50 yards');
rejects(fn()=>cpRecipe(array_replace($custom,['arrival_to'=>$island])),'GM Island');
rejects(fn()=>cpRecipe(array_replace($custom,['arrival_to'=>null,'arrival_from'=>null])),'No custom arrival');
rejects(fn()=>cpPoint(array_replace($from,['map'=>null])),'explicit map');
$c=cpCatalog(['zones'=>[['id'=>12,'name'=>'Elwynn Forest'],['id'=>87,'name'=>'Goldshire'],['id'=>-5,'name'=>'Category'],['id'=>14,'name'=>'Durotar'],['id'=>999,'name'=>'Instance']], 'areaMaps'=>[12=>0,87=>0,14=>1,999=>33],'parents'=>[87=>12]], [12=>['map_id'=>0,'x1'=>-8000,'x2'=>-10000,'y1'=>1000,'y2'=>-1000]]);
ck($c['areas'][87]['parent']===12&&$c['areas'][876]['map']===1&&!isset($c['areas'][999]),'Public map and area catalog');
ck(isset($c['imagery']->{'12'})&&!isset($c['imagery']->{'14'}),'Image availability independent of exact placement');
$_POST=['gps_confirm'=>'1'];foreach($from as $k=>$v)$_POST['from_'.$k]=(string)$v;
ck(cpPostedPoint('from_')===cpPoint($from),'Manual placement preserves exact coordinates');
$_POST['from_mode']='map';$_POST['from_u']='0.5';$_POST['from_v']='0.5';
ck(cpPostedPoint('from_')===cpPoint($from),'Rechecked map terrain point');
$_POST['from_z']='45.25';rejects(fn()=>cpPostedPoint('from_'),'terrain differs');
$_POST['from_mode']='manual';ck(cpPostedPoint('from_')['z']===45.25,'Manual indoor Z not snapped even with old map metadata');
unset($_POST['from_zone']);rejects(fn()=>cpPostedPoint('from_'),'complete entrance (zone)');
echo "GPS precision, drift detection, native portal compiler and package checks passed\n";
// Preview 7.3: round trip the entire native portal row set through MySQL/PDO-style
// scalar strings and exact decimal aliases. Legacy fingerprints remain safe.
function fixturePortalSnapshot($id,$recipe,$guid,$back=false){
 $rows=cpRows($id,$recipe,$back);
 $s=['template'=>$rows['template']+['IconName'=>'','castBarCaption'=>'','unk1'=>''],
     'gameobject'=>[['guid'=>$guid]+$rows['spawn']+['ScriptName'=>'','Comment'=>null]],
     'scripts'=>$rows['script']===null?[]:[$rows['script']+['event_param6'=>0,'target_param4'=>0]],
     'conditions'=>$rows['conditions']];
 $convert=function($row){
  foreach($row as $k=>$v){
   if(in_array(strtolower($k),cpFloatFields(),true)){
    $f=csSpawnFloat($v);$row['cs_'.strtolower($k)]=sprintf('%.12F',$f);
    $row[$k]=sprintf('%.6g',$f);
   }elseif(is_int($v))$row[$k]=(string)$v;
  }
  return $row;
 };
 $s['template']=$convert($s['template']);
 foreach(['gameobject','scripts','conditions'] as $key)$s[$key]=array_map($convert,$s[$key]);
 return $s;
}
$legacy=['root'=>920000,'members'=>[920000,920001],'recipe'=>$custom,'guid'=>5714446,'hash'=>str_repeat('0',64)];
$live=fixturePortalSnapshot(920000,$custom,5714446);
ck(cpOwnershipDifference(920000,$legacy,$live)===null,'Legacy reconstructs exact known ownership despite stale raw hash');
$stable=$legacy+['snapshot'=>cpNormalizedSnapshot($live)];
$stable=json_decode(json_encode($stable,JSON_THROW_ON_ERROR),true,64,JSON_THROW_ON_ERROR);
$driver=$live;$driver['gameobject'][0]['position_x']=-9300.0;$driver['gameobject'][0]['map']=0;$driver['conditions']=array_reverse($driver['conditions']);
ck(cpOwnershipDifference(920000,$stable,$driver)===null,'Normalized snapshot survives driver numeric types, raw rounding, audit JSON, row ordering');
foreach([$legacy,$stable] as $record){
 $tampered=$live;$tampered['gameobject'][0]['cs_position_x']='-9299.875000000000';
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'position_x'),'Actual coordinate change rejected');
 $tampered=$live;$tampered['gameobject'][0]['cs_rotation3']='0.900000000000';
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'rotation3'),'Quaternion change rejected');
 $tampered=$live;$tampered['scripts'][0]['action_type']='1';
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'action_type'),'Script change rejected');
 $tampered=$live;$tampered['conditions']=array_slice($live['conditions'],1);
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'conditions'),'Removed restriction rejected');
 $tampered=$live;$tampered['template']['name']='Foreign change';
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'name'),'External name change rejected');
 $tampered=$live;$tampered['template']['UnknownNewColumn']='changed';
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'unexpected column'),'Unknown column rejected');
 $tampered=$live;$tampered['gameobject'][]=$tampered['gameobject'][0];
 ck(str_contains(cpOwnershipDifference(920000,$record,$tampered),'gameobject'),'Extra spawn rejected');
}
$disabled=cpRecipe($custom+['enabled'=>false]);
ck(cpFormat($disabled)===CS_PORTAL_FORMAT_DISABLED,'Disabled package format');
$off=cpRows(920000,$disabled);
ck($off['template']['type']===5&&$off['template']['AIName']===''&&$off['script']===null&&!$off['conditions'],'Disabled portal decorative only');
ck($off['spawn']===$forwardRows['spawn'],'Disable preserves geometry');
$disabledPackage=cpManifest(['format'=>CS_PORTAL_FORMAT_DISABLED,'entries'=>[920000,920001],'recipe'=>$disabled]);
ck(pkHash($disabledPackage)===pkHash(cpManifest(json_decode(pkJson($disabledPackage),true))),'Disabled custom-arrival package roundtrip');
rejects(fn()=>cpRecipe($custom+['enabled'=>true]),'Invalid disabled');
rejects(fn()=>cpManifest(array_replace($disabledPackage,['format'=>CS_PORTAL_FORMAT_ARRIVALS])),'format does not match');
$disabledLive=fixturePortalSnapshot(920000,$disabled,5714446);
$disabledRecord=['root'=>920000,'guid'=>5714446,'recipe'=>$disabled,'snapshot'=>cpNormalizedSnapshot($disabledLive)];
ck(cpOwnershipDifference(920000,$disabledRecord,$disabledLive)===null,'Disabled empty script and conditions accepted');
$disabledLive['scripts']=$live['scripts'];
ck(str_contains(cpOwnershipDifference(920000,$disabledRecord,$disabledLive),'scripts'),'Unauthorized teleport on disabled portal rejected');
$old=[920000=>$stable,920001=>['guid'=>5714447]];
$never=fn()=>throw new RuntimeException('Unexpected allocation');
ck(cpEditIds(920000,$custom,$old,$never)===[920000,920001],'Existing linked IDs preserved');
ck(cpEditIds(920000,array_replace($r,['return'=>false]),$old,$never)===[920000],'Removed return omitted');
ck(cpEditIds(920000,$custom,[920000=>$stable],fn($p,$used)=>920009)===[920000,920009],'New return allocated independently');
$pending=['base'=>cpBase($stable),'recipe'=>$disabled];
cpCheckRevision($stable,$pending,cpBase($stable),cpDraftToken($pending));
rejects(fn()=>cpCheckRevision($stable,$pending,cpBase($stable),cpDraftToken(null)),'Reload');
$changed=$stable;$changed['guid']=5714448;
rejects(fn()=>cpCheckRevision($changed,$pending,cpBase($changed),cpDraftToken($pending)),'older published');
cpCheckRevision($changed,$pending,cpBase($changed),cpDraftToken($pending),true);
echo "Portal ownership normalization, legacy verification, state, ID and draft tests passed\n";
// Preview 7.4: same-zone parent -> child refinement is safe; geometry,
// different zones and arbitrary area IDs remain guarded.
$parentRecipe=cpRecipe(array_replace($r,['from'=>array_replace($from,['area'=>12])]));
$parentLive=fixturePortalSnapshot(920000,$parentRecipe,5714446);
$parentRec=['root'=>920000,'guid'=>5714446,'recipe'=>$parentRecipe,'hash'=>str_repeat('0',64)];
$childLive=$parentLive;$childLive['gameobject'][0]['areaId']='87';
$canonicalRec=$parentRec+['snapshot'=>cpNormalizedSnapshot($parentLive)];
foreach([$parentRec,$canonicalRec] as $owner){
 ck(cpOwnershipDifference(920000,$owner,$childLive)===null,'Elwynn zone 12 to Goldshire child area 87 accepted');
 $changed=$childLive;$changed['gameobject'][0]['cs_position_x']='-9299.875000000000';
 ck(str_contains(cpOwnershipDifference(920000,$owner,$changed),'position_x'),'Metadata correction does not bypass position guard');
 $changed=$childLive;$changed['gameobject'][0]['zoneId']='14';
 ck(cpOwnershipDifference(920000,$owner,$changed)!==null,'Different zone rejected');
 $changed=$childLive;$changed['gameobject'][0]['areaId']='14';
 ck(str_contains(cpOwnershipDifference(920000,$owner,$changed),'areaid'),'Unrelated area rejected');
}
ck(!cpAreaMetadataCorrection(['map'=>0,'zoneid'=>12,'areaid'=>87],['map'=>0,'zoneid'=>12,'areaid'=>12]),'Do not accept less-specific changes');
ck(!cpAreaMetadataCorrection(['map'=>0,'zoneid'=>12,'areaid'=>87],['map'=>0,'zoneid'=>12,'areaid'=>88],['areaMaps'=>[12=>0,87=>0,88=>0],'parents'=>[87=>12,88=>12]]),'Sibling area rejected');
$autoLanding=array_replace($to,['x'=>-120]);
$autoReturn=array_replace($from,['x'=>-9320]);
rejects(fn()=>cpRecipe($r+['activation'=>'walk','radius'=>1]),'separate destination and return');
rejects(fn()=>cpRecipe($custom+['activation'=>'walk','radius'=>1]),'too close');
$walk=cpRecipe($r+['arrival_to'=>$autoLanding,'arrival_from'=>$autoReturn,'activation'=>'walk','radius'=>2]);
ck(cpWalk($walk)&&!cpClick($walk)&&cpFormat($walk)===CS_PORTAL_FORMAT_WALK,'Walk mode');
$click=cpRows(920000,$walk);
ck($click['template']['type']===5&&$click['script']===null&&!$click['conditions'],'Walk visual is decorative, no right-click');
$trigger=cpTriggerRows(920000,$walk);
ck($trigger['entry']===1220000&&$trigger['spawn']['phaseMask']===1&&$trigger['spawn']['MovementType']===0,'Dedicated public stationary trigger');
ck($trigger['model']['CreatureDisplayID']===11686&&$trigger['template']['AIName']==='SmartAI','Invisible trigger display and SmartAI');
ck($trigger['template']['unit_flags']===33554434&&($trigger['template']['flags_extra']&0x20C0)===0x20C0,'Unselectable noncombat trigger');
ck($trigger['script']['event_type']===10&&$trigger['script']['event_param1']===2&&$trigger['script']['event_param2']===2&&$trigger['script']['event_param5']===1,'Player-only proximity event');
ck($trigger['script']['action_type']===62&&$trigger['script']['target_type']===7&&$trigger['script']['action_param1']===1&&$trigger['script']['target_x']===-120.0,'Invoker-only teleport to custom arrival');
ck($trigger['passive']['event_type']===11&&$trigger['passive']['action_type']===8&&$trigger['passive']['action_param1']===0,'Passive on spawn');
ck(array_column($trigger['conditions'],'SourceId')===array_fill(0,7,0),'Creature source conditions');
ck(array_column($trigger['conditions'],'ConditionTypeOrReference')===[31,36,35,46,6,27,8],'Player, alive, distance, no taxi, faction, level and quest checks');
$triggerBack=cpTriggerRows(920001,$walk,true);
ck($triggerBack['script']['target_x']===-9320.0&&count($triggerBack['conditions'])===4,'Return lands outside entrance and has base restrictions');
$both=cpRecipe(array_replace($walk,['activation'=>'both']));
ck(cpWalk($both)&&cpClick($both)&&cpRows(920000,$both)['script']['event_type']===64,'Both native activations');
$offWalk=cpRecipe($walk+['enabled'=>false]);
ck(!cpWalk($offWalk)&&!cpClick($offWalk)&&cpFormat($offWalk)===CS_PORTAL_FORMAT_WALK,'Disable retains activation recipe but removes both modes');
$m4=cpManifest(['format'=>CS_PORTAL_FORMAT_WALK,'entries'=>[920000,920001],'recipe'=>$walk]);
ck(pkHash($m4)===pkHash(cpManifest(json_decode(pkJson($m4),true))),'Walk-through package roundtrip');
rejects(fn()=>cpRecipe(array_replace($walk,['radius'=>4])),'Invalid number');
rejects(fn()=>cpManifest(array_replace($m4,['format'=>CS_PORTAL_FORMAT_DISABLED])),'format does not match');
rejects(fn()=>cpCheckTravelClearance([$walk,$walk]),'too close');
ck(cpRecipe(array_replace($r,['return'=>false])+['activation'=>'walk','radius'=>1])['activation']==='walk','One-way portal needs no separate landing if clear');
echo "Portal area refinement, walk-through compiler, restrictions and loop prevention passed\n";

// Preview 7.5: clearance accounts for the actual trigger reach and both directions.
ck(cpClearance(1,1.5)===6&&cpClearance(2,1.5)===7&&cpClearance(3,1.5)===8,'Native combat reach allowance');
ck(cpClearance(1,null)===12&&cpClearance(1,4)===9,'Missing model metadata and larger native reach');
$compact=cpRecipe(array_replace($walk,['radius'=>1,'arrival_to'=>array_replace($to,['x'=>-108]),'arrival_from'=>array_replace($from,['x'=>-9308])]));
ck(cpDistance($compact['to'],$compact['arrival_to'])===8.0&&cpDistance($compact['from'],$compact['arrival_from'])===8.0,'Compact eight yard offsets accepted');
ck(cpTravelIssues([920000=>$compact],1.5,920000)===[],'Compact pair passes standard reach');
ck(count(cpTravelIssues([920000=>$compact],null,920000))===2,'Fallback preserves conservative minimum');
$bad=cpRecipe(array_replace($compact,['activation'=>'walk','enabled'=>false,'arrival_from'=>$from]));
unset($bad['enabled']);
$issues=cpTravelIssues([920000=>$bad],1.5,920000);
ck(count($issues)===1&&str_contains($issues[0],'return landing')&&str_contains($issues[0],'0.00 yards; minimum 6 yards'),'Identifies actual return landing conflict');
$badTo=array_replace($compact,['arrival_to'=>$to]);
rejects(fn()=>cpRecipe($badTo),'destination landing');
$another=array_replace($compact,['name'=>'Distant portal','from'=>array_replace($from,['x'=>-9500]),'to'=>array_replace($to,['x'=>-300]),'arrival_to'=>array_replace($to,['x'=>-308]),'arrival_from'=>array_replace($from,['x'=>-9508])]);
ck(cpTravelIssues([920000=>$compact,920002=>$compact,920004=>$another],1.5,920004)===[],'Unrelated published conflict cannot block a distant edit');
ck(count(cpTravelIssues([920000=>$compact,920002=>$compact,920004=>$another],1.5,920000))>0,'Conflicts involving edited group still blocked');
ck(cpTravelIssues([920000=>$compact,920002=>$compact+['enabled'=>false]],1.5,920000)===[],'Disabled portals do not trigger or land');
echo "Compact clearance policy, exact conflict labels and focused validation passed\n";

$portalQuestDraft[900001]=json_encode(['LogTitle'=>'A journey']);
ck(cpQuestTitle(900001,true)==='A journey','Draft quest lookup');
cpDependencies($r,true);
rejects(fn()=>cpDependencies($r),'has not been published');
rejects(fn()=>cpQuestTitle(900002,true),'was not found');
$portalQuestLive[900001]='A journey';cpDependencies($r);
$portalQuestLive[900001]='Other title';rejects(fn()=>cpDependencies($r),'title differs');
echo "Portal draft quest dependency and publication gate passed.\n";
