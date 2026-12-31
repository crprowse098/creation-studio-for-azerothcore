<?php
// Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only.
if(!function_exists('q')){http_response_code(404);exit;}
const CS_PORTAL_FORMAT='creation-studio-portal/1';
const CS_PORTAL_FORMAT_ARRIVALS='creation-studio-portal/2';
const CS_PORTAL_FORMAT_DISABLED='creation-studio-portal/3';
const CS_PORTAL_FORMAT_WALK='creation-studio-portal/4';
const CS_PORTAL_TRIGGER_OFFSET=300000; // reserved internal creature entries 1200000–1299999
// Preview 7.5 policy: native LOS range includes *both* combat reaches, so
// never assume the nominal radius is the center-to-center trigger boundary.
const CS_PORTAL_LANDING_AUTO=true;
const CS_PORTAL_FALLBACK_CLEARANCE=12;
const CS_PORTAL_PLAYER_REACH_ALLOWANCE=3.0; // twice normal player reach
const CS_PORTAL_CLEARANCE_MARGIN=.5;
function cpClearance($radius,$reach=1.5){
 if($reach===null)return max(CS_PORTAL_FALLBACK_CLEARANCE,(int)$radius+5);
 return (int)$radius+max(5,(int)ceil(max(1.5,$reach)+CS_PORTAL_PLAYER_REACH_ALLOWANCE+CS_PORTAL_CLEARANCE_MARGIN));
}
function cpNativeTriggerReach(){
 // Read the native invisible model's reach from the actual realm, no writes.
 // If the server schema/model does not expose a valid value, retain 12 yd.
 $cols=cdColumns();$display=cdServerDisplayColumn($cols);$info=$cols['creature_model_info']??[];
 $reachCol=isset($info['combatreach'])?'combatreach':(isset($info['combat_reach'])?'combat_reach':'');
 if(!$display||!$reachCol)return null;
 $v=q("SELECT `$reachCol` FROM acore_world.creature_model_info WHERE `$display`=11686 LIMIT 1")->fetchColumn();
 return is_numeric($v)&&is_finite((float)$v)&&(float)$v>=0?max(1.5,(float)$v):null;
}
function cpMode($r){return $r['activation']??'click';}
function cpWalk($r){return cpEnabled($r)&&in_array(cpMode($r),['walk','both'],true);}
function cpClick($r){return cpEnabled($r)&&in_array(cpMode($r),['click','both'],true);}
function cpModeLabel($r){return ['click'=>'Right-click','walk'=>'Walk through','both'=>'Walk through or right-click'][cpMode($r)];}
function cpTriggerEntry($id){return num($id,900000,999999)+CS_PORTAL_TRIGGER_OFFSET;}
// Data only; never accept SQL, action types, scripts, or arbitrary conditions.
function cpPoint($p){
 pkKeys($p,['map','zone','area','x','y','z','orientation']);
 foreach(['map','zone','area'] as $k)if(!isset($p[$k]))throw new Exception('Portal location requires explicit map, zone and area.');
 return array_intersect_key(csNpcGpsSaved($p),array_flip(['map','zone','area','x','y','z','orientation']));
}
function cpIsland($p){
 // Do not infer account permissions from a geographic label. Also reject
 // coordinates around GM Island if someone supplies an incorrect zone ID.
 return (int)$p['map']===1&&((int)$p['zone']===876||(int)$p['area']===876||($p['x']>=16000&&$p['x']<=16500&&$p['y']>=16000&&$p['y']<=16500));
}
function cpDistance($a,$b){return sqrt(($a['x']-$b['x'])**2+($a['y']-$b['y'])**2+($a['z']-$b['z'])**2);}
function cpEnabled($r){return ($r['enabled']??true)===true;}
function cpFormat($r){if(array_key_exists('activation',$r))return CS_PORTAL_FORMAT_WALK;return array_key_exists('enabled',$r)?CS_PORTAL_FORMAT_DISABLED:(array_key_exists('arrival_to',$r)?CS_PORTAL_FORMAT_ARRIVALS:CS_PORTAL_FORMAT);}
function cpRecipe($r){
 $keys=['name','appearance','display','size','from','to','return','return_name','team','min_level','quest','quest_title'];
 if(is_array($r)&&(array_key_exists('arrival_to',$r)||array_key_exists('arrival_from',$r)))$keys=array_merge($keys,['arrival_to','arrival_from']);
 if(is_array($r)&&array_key_exists('enabled',$r))$keys[]='enabled';
 if(is_array($r)&&(array_key_exists('activation',$r)||array_key_exists('radius',$r)))$keys=array_merge($keys,['activation','radius']);
 pkKeys($r,$keys);
 if(array_key_exists('enabled',$r)&&$r['enabled']!==false)throw new Exception('Invalid disabled portal state.');
 if(array_key_exists('radius',$r)!==array_key_exists('activation',$r))throw new Exception('Portal activation and radius must be provided together.');
 if(array_key_exists('activation',$r)){
  if(!in_array($r['activation'],['walk','both'],true))throw new Exception('Unsupported portal activation.');
  $r['radius']=num($r['radius'],1,3);
 }
 $r['name']=pkText($r['name'],100,true);$r['return_name']=pkText($r['return_name'],100,(bool)$r['return']);
 $r['appearance']=num($r['appearance'],1,899999);$r['display']=num($r['display'],1,2147483647);$r['size']=pkNumber($r['size'],.25,3);
 if(!is_bool($r['return']))throw new Exception('Invalid return portal option.');
 $r['from']=cpPoint($r['from']);$r['to']=cpPoint($r['to']);
 if(cpIsland($r['to'])||($r['return']&&cpIsland($r['from'])))throw new Exception('Travel into GM Island is not enabled: native portal conditions do not prove GM account access.');
 if($r['from']['map']===$r['to']['map']&&sqrt(($r['from']['x']-$r['to']['x'])**2+($r['from']['y']-$r['to']['y'])**2+($r['from']['z']-$r['to']['z'])**2)<5)throw new Exception('Select endpoints at least five yards apart.');
 if(array_key_exists('arrival_to',$r)){
  if($r['arrival_to']===null&&$r['arrival_from']===null)throw new Exception('No custom arrival specified.');
  if(!$r['return']&&$r['arrival_from']!==null)throw new Exception('A return arrival requires a linked return portal.');
  foreach(['arrival_to'=>'to','arrival_from'=>'from'] as $key=>$endpoint){
   if($r[$key]===null)continue;
   $a=$r[$key]=cpPoint($r[$key]);$anchor=$r[$endpoint];$source=$r[$endpoint==='to'?'from':'to'];
   if(cpIsland($a))throw new Exception('Travel into GM Island is not enabled.');
   $label=$key==='arrival_to'?'Destination landing':'Return landing';
   if($a['map']!==$anchor['map']||$a['zone']!==$anchor['zone']||cpDistance($a,$anchor)>50)throw new Exception($label.' must be in the endpoint zone and within 50 yards of it.');
   if($a['map']===$source['map']&&cpDistance($a,$source)<5)throw new Exception(sprintf('%s is too close to its departure portal: %.2f yards; at least five yards required.',$label,cpDistance($a,$source)));
  }
 }
 if(!in_array($r['team'],[0,469,67],true))throw new Exception('Invalid faction restriction.');
 $r['min_level']=num($r['min_level'],1,80);$r['quest']=num($r['quest'],0,2147483647);$r['quest_title']=pkText($r['quest_title'],255,(bool)$r['quest']);
 if(!$r['quest']&&$r['quest_title']!=='')throw new Exception('Unexpected quest name.');
 // Persist the actual reviewed landing coordinates, never a deferred offset.
 if(cpWalk($r)){
  if($r['return']&&(!isset($r['arrival_to'])||!isset($r['arrival_from'])))throw new Exception('Walk-through linked portals require separate destination and return landing points. Enable automatic landing calculation or enter both manually.');
  // Recipe-only validation is the lower bound. The realm-specific reach
  // (or conservative fallback) is applied again to staging/publication/import.
  cpCheckTravelClearance([$r]);
 }
 return $r;
}
function cpTravelPoints($r,$root=0){
 if(!cpEnabled($r))return [];
 $group=$r['name'].($root?' #'.$root:' (current portal)');
 $out=[['entrance'=>$r['from'],'landing'=>$r['arrival_to']??$r['to'],'walk'=>cpWalk($r),'radius'=>$r['radius']??1,'entrance_label'=>$group.' — entrance','landing_label'=>$group.' — destination landing']];
 if($r['return'])$out[]=['entrance'=>$r['to'],'landing'=>$r['arrival_from']??$r['from'],'walk'=>cpWalk($r),'radius'=>$r['radius']??1,'entrance_label'=>$group.' — return entrance','landing_label'=>$group.' — return landing'];
 return $out;
}
function cpTravelIssues($recipes,$reach=1.5,$focus=null){
 $points=[];foreach($recipes as $id=>$r)foreach(cpTravelPoints($r,$id) as $p)$points[]=$p+['group'=>$id];
 $issues=[];
 foreach($points as $i=>$a)if($a['walk'])foreach($points as $j=>$b){
  // Old unrelated pairs may be invalid after external changes. Block only
  // interactions involving this edit/import; the other portals are not touched.
  if($focus!==null&&$a['group']!==$focus&&$b['group']!==$focus)continue;
  $need=cpClearance($a['radius'],$reach);
  if($a['entrance']['map']===$b['landing']['map']&&($d=cpDistance($a['entrance'],$b['landing']))<$need)
   $issues[]=sprintf('%s is too close to %s: %.2f yards; minimum %d yards. Move that landing or recalculate it.',$b['landing_label'],$a['entrance_label'],$d,$need);
  if($i!==$j&&$a['entrance']['map']===$b['entrance']['map']&&($d=cpDistance($a['entrance'],$b['entrance']))<$need)
   $issues[]=sprintf('%s is too close to %s: %.2f yards; minimum %d yards between entrances. Move one physical portal.',$b['entrance_label'],$a['entrance_label'],$d,$need);
 }
 return array_values(array_unique($issues));
}
function cpCheckTravelClearance($recipes,$reach=1.5,$focus=null){
 $issues=cpTravelIssues($recipes,$reach,$focus);
 if($issues)throw new Exception($issues[0].(count($issues)>1?' Additional conflicts: '.(count($issues)-1).'.':''));
}
function cpCheckRealmClearance($r,$root=0){
 if(!cpEnabled($r))return;
 $recipes=[(int)$root=>$r];foreach(cpRoots() as $id=>$rec)if((int)$id!==(int)$root)$recipes[(int)$id]=$rec['recipe'];
 // Native reach is fetched at write time (not supplied by the browser).
 $hasWalk=false;foreach($recipes as $recipe)if(cpWalk($recipe)){$hasWalk=true;break;}
 if($hasWalk)cpCheckTravelClearance($recipes,cpNativeTriggerReach(),(int)$root);
}
function cpQuestTitle($id,$allowDraft=false){
 if(!$id)return '';
 $title=q('SELECT LogTitle FROM acore_world.quest_template WHERE ID=?',[$id])->fetchColumn();
 if(is_string($title)&&trim($title)!=='')return $title;
 if($allowDraft){
  $raw=q("SELECT payload FROM drafts WHERE id=? AND status='draft'",[$id])->fetchColumn();
  if(is_string($raw)){$d=json_decode($raw,true,64,JSON_THROW_ON_ERROR);$title=$d['LogTitle']??'';if(is_string($title)&&trim($title)!=='')return $title;}
 }
 throw new Exception('Required quest #'.$id.($allowDraft?' was not found in the world or Quest Dashboard. Import or create it first.':' has not been published or is missing. Publish it from Quest Dashboard before publishing this portal.'));
}
function cpDependencies($r,$allowDraft=false){
 $src=q('SELECT displayId,type FROM acore_world.gameobject_template WHERE entry=?',[$r['appearance']])->fetch(PDO::FETCH_ASSOC);
 if(!$src||(int)$src['displayId']!==$r['display']||!in_array((int)$src['type'],[5,10,22],true))throw new Exception('Appearance source is missing, changed, or unsupported on this realm.');
 if($r['quest']&&cpQuestTitle($r['quest'],$allowDraft)!==$r['quest_title'])throw new Exception('Required quest #'.$r['quest'].' title differs. Edit the portal and select the correct local quest before publishing.');
}
function cpQuestGuard($id){
 $portal=q('SELECT SourceEntry FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=1 AND ConditionTypeOrReference=8 AND ConditionValue1=? LIMIT 1 FOR UPDATE',[$id])->fetchColumn();
 if($portal!==false)throw new Exception('Quest is required by game object #'.$portal.'. Remove its portal prerequisite before removing this quest.');
 foreach(cpRoots() as $root=>$rec)if((int)$rec['recipe']['quest']===(int)$id)throw new Exception('Quest is required by portal #'.$root.'. Remove its prerequisite before removing this quest.');
}
function cpCondition($id,$type,$v1=0,$v2=0,$v3=0,$neg=0){
 return ['SourceTypeOrReferenceId'=>22,'SourceGroup'=>1,'SourceEntry'=>$id,'SourceId'=>1,'ElseGroup'=>0,'ConditionTypeOrReference'=>$type,'ConditionTarget'=>0,'ConditionValue1'=>$v1,'ConditionValue2'=>$v2,'ConditionValue3'=>$v3,'NegativeCondition'=>$neg,'ErrorType'=>0,'ErrorTextId'=>0,'ScriptName'=>'','Comment'=>'Creation Studio portal '.$id];
}
function cpRows($id,$r,$back=false){
 $from=$back?$r['to']:$r['from'];$to=$back?($r['arrival_from']??$r['from']):($r['arrival_to']??$r['to']);
 $template=goStudioTemplate($id,10,$r['display'],$back?$r['return_name']:$r['name'],$r['size']);
 $template['AIName']='SmartGameObjectAI';
 // Goober auto-close. No independent spell, event, loot or quest credit.
 $template['data3']=1;
 $sp=['id'=>$id,'map'=>$from['map'],'zoneId'=>$from['zone'],'areaId'=>$from['area'],'spawnMask'=>1,'phaseMask'=>1,'position_x'=>$from['x'],'position_y'=>$from['y'],'position_z'=>$from['z'],'orientation'=>$from['orientation'],'rotation0'=>0,'rotation1'=>0,'rotation2'=>sin($from['orientation']/2),'rotation3'=>cos($from['orientation']/2),'spawntimesecs'=>300,'animprogress'=>255,'state'=>1,'VerifiedBuild'=>12340];
 // Filter 1 is actual GossipHello, not report-use (avoids duplicate teleport).
 $script=csSceneScriptRow($id,1,0,64,62,[$to['map']],7,[],'Creation Studio portal '.$id,[1]);
 $script+=['target_x'=>$to['x'],'target_y'=>$to['y'],'target_z'=>$to['z'],'target_o'=>$to['orientation']];
 // Player, alive, within 5 yards of the actual source object. AND all
 // conditions, no cross-player or proximity-triggered teleport.
 $conditions=[cpCondition($id,31,4),cpCondition($id,36),cpCondition($id,35,1,5,4),cpCondition($id,46,0,0,0,1)];
 if(!$back){if($r['team'])$conditions[]=cpCondition($id,6,$r['team']);if($r['min_level']>1)$conditions[]=cpCondition($id,27,$r['min_level'],3);if($r['quest'])$conditions[]=cpCondition($id,8,$r['quest']);}
 if(!cpClick($r)){
  $template=goStudioTemplate($id,5,$r['display'],$back?$r['return_name']:$r['name'],$r['size']);
  $script=null;$conditions=[];
 }
 return ['template'=>$template,'spawn'=>$sp,'script'=>$script,'conditions'=>$conditions];
}
function cpAvailable($id,$exceptDraft=0,$exceptObject=0,$allowUnpublished=false){
 return ccEntryAvailable($id,$exceptDraft,$exceptObject,$allowUnpublished)&&!q('SELECT 1 FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=? LIMIT 1 FOR UPDATE',[$id])->fetchColumn()&&!q('SELECT 1 FROM acore_world.conditions WHERE (SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=?) OR (SourceTypeOrReferenceId=30 AND SourceGroup=1 AND SourceEntry=?) LIMIT 1 FOR UPDATE',[$id,$id])->fetchColumn();
}
function cpAllocate($preferred,$used=[],$exceptDraft=0){
 if($preferred>=900000&&$preferred<=999999&&!in_array($preferred,$used,true)&&cpAvailable($preferred,$exceptDraft))return $preferred;
 for($id=920000;$id<=999999;$id++)if(!in_array($id,$used,true)&&cpAvailable($id,$exceptDraft))return $id;
 for($id=900000;$id<920000;$id++)if(!in_array($id,$used,true)&&cpAvailable($id,$exceptDraft))return $id;
 throw new Exception('No free custom game object entry.');
}
function cpSnapshot($id,$guid,$lock=true){
 $s=$lock?' FOR UPDATE':'';
 $t=q(csSpawnSelect(['size']).' FROM acore_world.gameobject_template WHERE entry=?'.$s,[$id])->fetch(PDO::FETCH_ASSOC);
 $sp=q(csSpawnSelect(['position_x','position_y','position_z','orientation','rotation0','rotation1','rotation2','rotation3']).' FROM acore_world.gameobject WHERE id=?'.$s,[$id])->fetchAll(PDO::FETCH_ASSOC);
 $script=q(csSpawnSelect(['target_x','target_y','target_z','target_o']).' FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=? ORDER BY id,link'.$s,[$id])->fetchAll(PDO::FETCH_ASSOC);
 $conditions=q('SELECT * FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=? ORDER BY SourceGroup,ElseGroup,ConditionTypeOrReference,ConditionTarget,ConditionValue1,ConditionValue2,ConditionValue3'.$s,[$id])->fetchAll(PDO::FETCH_ASSOC);
 if(!$t)throw new Exception('Portal #'.$id.' template is missing. No rows changed.');
 if(count($sp)!==1||(int)$sp[0]['guid']!==$guid)throw new Exception('Portal #'.$id.' expected one spawn with GUID '.$guid.'; found '.count($sp).' spawn(s) with GUIDs '.implode(', ',array_column($sp,'guid')).'. No rows changed.');
 return ['template'=>$t,'gameobject'=>$sp,'scripts'=>$script,'conditions'=>$conditions];
}
// Normalize storage representations, not the underlying data. Retain all columns.
function cpFloatFields(){return ['size','position_x','position_y','position_z','orientation','rotation0','rotation1','rotation2','rotation3','target_x','target_y','target_z','target_o','wander_distance','speed_walk','speed_run','speed_swim','speed_flight','detection_range','damagemodifier','basevariance','rangevariance','hoverheight','healthmodifier','manamodifier','armormodifier','experiencemodifier','displayscale','probability','scale'];}
function cpNormalizeRow($row){
 $row=array_change_key_case($row,CASE_LOWER);$out=[];
 foreach($row as $key=>$v){
  if(str_starts_with($key,'cs_')&&in_array(substr($key,3),cpFloatFields(),true))continue;
  if(in_array($key,cpFloatFields(),true)){
   $v=csSpawnNumber($row,$key);
  }elseif(!in_array($key,['name','iconname','castbarcaption','unk1','ainame','scriptname','comment'],true)&&is_numeric($v)&&is_finite((float)$v)&&(float)$v===(float)(int)$v){$v=(int)$v;}
  $out[$key]=$v;
 }
 ksort($out);return $out;
}
function cpNormalizedSnapshot($s){
 $s['template']=cpNormalizeRow($s['template']);
 foreach(array_merge(['gameobject','scripts','conditions'],isset($s['models'])?['models']:[]) as $key){
  $s[$key]=array_map('cpNormalizeRow',$s[$key]);
  // SQL row ordering is not ownership; every row and value still must match.
  usort($s[$key],fn($a,$b)=>strcmp(pkJson($a),pkJson($b)));
 }
 return $s;
}
function cpValueText($v){return substr(pkJson($v),0,160);}
function cpRowDifference($expected,$actual,$path,$legacy=false){
 foreach($expected as $k=>$v){
  if(!array_key_exists($k,$actual))return "$path.$k missing";
  $a=$actual[$k];
  if(in_array($k,cpFloatFields(),true)&&is_numeric($a)&&is_numeric($v)){
   // Legacy recipe contains double-precision authored data; native columns
   // are FLOAT. Accept only the stored float representation (decimal cast
   // introduces at most half a unit in its final decimal digit).
   $want=$legacy?csSpawnFloat($v):(float)$v;
   if($legacy?abs((float)$a-$want)<=5.1e-13:(float)$a===$want)continue;
  }elseif($v===$a)continue;
  return "$path.$k: expected ".cpValueText($v).', live '.cpValueText($a);
 }
 foreach($actual as $k=>$v)if(!array_key_exists($k,$expected))return "$path.$k unexpected column";
 return null;
}
function cpAreaDescends($area,$parent,$map,$refs){
 $maps=$refs['areaMaps']??[];$parents=$refs['parents']??[];
 for($i=0;$i<32&&$area>0;$i++){
  if(!isset($maps[$area])||(int)$maps[$area]!==$map)return false;
  if($area===$parent)return true;
  $area=(int)($parents[$area]??0);
 }
 return false;
}
function cpAreaMetadataCorrection($expected,$live,$refs=null){
 // The core can populate a more specific AreaId after publication. Allow only
 // a descendant on the same map within the SAME saved zone, not arbitrary IDs.
 foreach(['map','zoneid','areaid'] as $k)if(!isset($expected[$k],$live[$k]))return false;
 if($expected['map']!==$live['map']||$expected['zoneid']!==$live['zoneid'])return false;
 if($expected['areaid']===$live['areaid'])return true;
 $refs=$refs??locationRefs();$map=(int)$live['map'];$zone=(int)$live['zoneid'];
 return cpAreaDescends((int)$expected['areaid'],$zone,$map,$refs)
   &&cpAreaDescends((int)$live['areaid'],(int)$expected['areaid'],$map,$refs);
}
function cpSnapshotDifference($expected,$actual,$legacy=false){
 if(($d=cpRowDifference($expected['template'],$actual['template'],'gameobject_template',$legacy))!==null)return $d;
 foreach(array_merge(['gameobject','scripts','conditions'],isset($expected['models'])||isset($actual['models'])?['models']:[]) as $key){
  if(!isset($expected[$key],$actual[$key]))return "$key: missing ownership section";
  if(count($expected[$key])!==count($actual[$key]))return "$key: expected ".count($expected[$key]).', live '.count($actual[$key]).' rows';
  foreach($expected[$key] as $i=>$row){
   $live=$actual[$key][$i];
   if($key==='gameobject'&&cpAreaMetadataCorrection($row,$live))$row['areaid']=$live['areaid'];
   if(($d=cpRowDifference($row,$live,$key.'['.$i.']',$legacy))!==null)return $d;
  }
 }
 return null;
}
// Reconstruct a legacy ownership baseline. Do not adopt arbitrary live rows.
// Only explicitly known schema defaults may fill omitted compiler columns.
function cpLegacySnapshot($id,$rec,$actual){
 $r=cpRecipe($rec['recipe']);$rows=cpRows($id,$r,$id!==(int)$rec['root']);
 $expected=['template'=>$rows['template'],'gameobject'=>[['guid'=>(int)$rec['guid']]+$rows['spawn']],'scripts'=>$rows['script']===null?[]:[$rows['script']],'conditions'=>$rows['conditions']];
 $expected=cpNormalizedSnapshot($expected);
 foreach(['iconname'=>'','castbarcaption'=>'','unk1'=>''] as $k=>$v)if(array_key_exists($k,$actual['template']))$expected['template'][$k]=$v;
 foreach(['scriptname'=>'','comment'=>null] as $k=>$v)if(array_key_exists($k,$actual['gameobject'][0]))$expected['gameobject'][0][$k]=$v;
 if($expected['scripts']&&$actual['scripts'])foreach(['event_param6'=>0,'target_param4'=>0] as $k=>$v)if(array_key_exists($k,$actual['scripts'][0]))$expected['scripts'][0][$k]=$v;
 return $expected;
}
function cpOwnershipDifference($id,$rec,$snapshot){
 $actual=cpNormalizedSnapshot($snapshot);
 if(isset($rec['snapshot']))return cpSnapshotDifference($rec['snapshot'],$actual);
 if(hash_equals($rec['hash'],pkHash($snapshot)))return null;
 return cpSnapshotDifference(cpLegacySnapshot($id,$rec,$actual),$actual,true);
}
function cpGuard($id,$rec){
 $snapshot=cpSnapshot($id,(int)$rec['guid']);
 if(cpWalk($rec['recipe']))cpTriggerGuard($id,$rec['trigger']??null);
 elseif(!empty($rec['trigger']))throw new Exception('Unexpected linked trigger ownership. No rows changed.');
 if(($diff=cpOwnershipDifference($id,$rec,$snapshot))!==null)throw new Exception('Portal #'.$id.' differs from Studio ownership ('.$diff.'). No rows changed.');
 ccExternal($id,$snapshot);
 if(q('SELECT 1 FROM acore_world.gameobject_loot_template WHERE Entry=? LIMIT 1',[$id])->fetchColumn()||q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=4 AND SourceGroup=? LIMIT 1',[$id])->fetchColumn())throw new Exception('External portal loot association. No rows changed.');
 $g=(int)$rec['guid'];
 if(q('SELECT 1 FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=? LIMIT 1',[-$g])->fetchColumn()||q('SELECT 1 FROM acore_world.conditions WHERE (SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=?) OR (SourceTypeOrReferenceId=30 AND SourceGroup=1 AND SourceEntry=?) LIMIT 1',[-$g,$id])->fetchColumn())throw new Exception('External portal script or visibility condition.');
 if(ccHasColumn('spawn_group','spawnType')&&q('SELECT 1 FROM acore_world.spawn_group WHERE spawnType=1 AND spawnId=? LIMIT 1',[$g])->fetchColumn())throw new Exception('External portal spawn group.');
 // Draft objectives are checked, too.
 foreach(q('SELECT payload FROM drafts')->fetchAll(PDO::FETCH_COLUMN) as $raw){
  $d=json_decode($raw,true,512,JSON_THROW_ON_ERROR);foreach([$d,$d['_pending_revision']??[]] as $v)for($i=1;$i<=4;$i++)if((int)($v['RequiredNpcOrGo'.$i]??0)===-$id)throw new Exception('Portal is referenced by a Studio quest.');
 }
}
function cpRecord($id,$lock=false){
 $r=goStudioRecord($id,$lock);
 if(!$r||empty($r['portal'])||!empty($r['deleted']))throw new Exception('Portal group is missing or retired.');
 return $r;
}
function cpGroup($id,$lock=true){
 $r=cpRecord($id,$lock);if((int)$r['root']!==$id)throw new Exception('Select the primary portal.');
 $ids=$r['members'];if(!is_array($ids)||$ids[0]!==$id||count($ids)!==($r['recipe']['return']?2:1))throw new Exception('Invalid portal ownership.');
 $out=[];foreach($ids as $member){$rec=cpRecord($member,$lock);if($rec['members']!==$ids||$rec['recipe']!==$r['recipe']||$rec['root']!==$id)throw new Exception('Portal group ownership differs.');$out[$member]=$rec;}return $out;
}
function cpInsert($table,$row){q(insertSql($table,$row),array_values($row));}
function cpUpdate($table,$row,$key,$id){
 unset($row[$key]);$set=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($row)));
 q("UPDATE acore_world.`$table` SET $set WHERE `$key`=?",[...array_values($row),$id]);
}
function cpWrite($r,$ids,$old=[],$exceptDraft=0){
 cpDependencies($r);$root=$ids[0];cpCheckRealmClearance($r,$root);
 if(cpWalk($r))foreach($ids as $id)if(empty($old[$id]['trigger']))cpTriggerFree($id);

 foreach($ids as $i=>$id){
  $rows=cpRows($id,$r,$i===1);
  if(isset($old[$id])){
   $guid=(int)$old[$id]['guid'];cpUpdate('gameobject_template',$rows['template'],'entry',$id);
   // Keep authoritative subarea metadata when the actual spawn coordinates
   // and zone have not moved. If moved, the new scouted area is supplied.
   $live=cpNormalizeRow(cpSnapshot($id,$guid)['gameobject'][0]);$want=cpNormalizeRow($rows['spawn']);
   $same=$want['map']===$live['map'];foreach(['position_x','position_y','position_z'] as $k)if(abs(csSpawnFloat($want[$k])-$live[$k])>5.1e-13)$same=false;
   if($same&&cpAreaMetadataCorrection($want,$live))$rows['spawn']['areaId']=$live['areaid'];
   cpUpdate('gameobject',$rows['spawn'],'guid',$guid);
   q('DELETE FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=?',[$id]);
   q('DELETE FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=?',[$id]);
  }else{
   if(!cpAvailable($id,$exceptDraft))throw new Exception('Portal entry conflict. Review and retry.');
   cpInsert('gameobject_template',$rows['template']);
   $guid=num((int)q('SELECT guid FROM acore_world.gameobject ORDER BY guid DESC LIMIT 1 FOR UPDATE')->fetchColumn()+1,1,4294967295);
   cpInsert('gameobject',['guid'=>$guid]+$rows['spawn']);
  }
  if($rows['script']!==null)cpInsert('smart_scripts',$rows['script']);foreach($rows['conditions'] as $c)cpInsert('conditions',$c);
  $snapshot=cpSnapshot($id,$guid);
  if(count($snapshot['scripts'])!==($rows['script']===null?0:1)||count($snapshot['conditions'])!==count($rows['conditions']))throw new Exception('Unexpected portal rows after writing. Transaction rolled back.');
  $record=['portal'=>true,'root'=>$root,'members'=>$ids,'recipe'=>$r,'guid'=>$guid,'name'=>$rows['template']['name'],'type'=>$rows['template']['type'],'quest'=>0,'hash'=>pkHash($snapshot),'snapshot'=>cpNormalizedSnapshot($snapshot)];
  $prior=$old[$id]['trigger']??null;
  if(cpWalk($r))$record['trigger']=cpTriggerWrite($id,$r,$i===1,$prior,$rows['spawn']['areaId']);
  elseif($prior){cpTriggerRemove($id,$prior);$record['retired_trigger_guid']=(int)$prior['guid'];}
  goStudioLog($id,$record);
 }
 return $ids;
}
// Dedicated trigger rows are not normal Creature Studio creations. Their IDs
// are deterministic and outside the user-creature range. No source NPC is edited.
function cpTriggerRows($id,$r,$back=false,$area=null){
 $entry=cpTriggerEntry($id);$from=$back?$r['to']:$r['from'];$to=$back?($r['arrival_from']??$r['from']):($r['arrival_to']??$r['to']);
 $template=['entry'=>$entry,'name'=>'Creation Studio portal trigger '.$id,'minlevel'=>1,'maxlevel'=>1,'faction'=>35,'unit_class'=>1,'type'=>10,'npcflag'=>0,'unit_flags'=>33554434,'flags_extra'=>0x20C0,'AIName'=>'SmartAI','MovementType'=>0,'BaseAttackTime'=>2000,'RangeAttackTime'=>2000,'VerifiedBuild'=>12340];
 $model=['CreatureID'=>$entry,'Idx'=>0,'CreatureDisplayID'=>11686,'DisplayScale'=>1,'Probability'=>1,'VerifiedBuild'=>12340];
 $spawn=['id'=>$entry,'map'=>$from['map'],'zoneId'=>$from['zone'],'areaId'=>$area??$from['area'],'spawnMask'=>1,'phaseMask'=>1,'position_x'=>$from['x'],'position_y'=>$from['y'],'position_z'=>$from['z'],'orientation'=>$from['orientation'],'spawntimesecs'=>300,'MovementType'=>0,'wander_distance'=>0,'Comment'=>'Creation Studio portal trigger '.$id];
 // OOC LOS, any hostility, integer radius, zero shared cooldown, player only.
 // Action invoker = the actual player who entered LOS. A separate spawn event
 // sets passive react, even on cores where SmartAI triggers default aggressive.
 $script=csSceneScriptRow($entry,0,0,10,62,[$to['map']],7,[],'Creation Studio portal trigger '.$id,[2,$r['radius'],0,0,1]);
 $script+=['target_x'=>$to['x'],'target_y'=>$to['y'],'target_z'=>$to['z'],'target_o'=>$to['orientation']];
 $passive=csSceneScriptRow($entry,0,1,11,8,[0],1,[],'Creation Studio portal passive '.$id);
 $conditions=[cpCondition($entry,31,4),cpCondition($entry,36),cpCondition($entry,35,1,$r['radius'],4),cpCondition($entry,46,0,0,0,1)];
 if(!$back){if($r['team'])$conditions[]=cpCondition($entry,6,$r['team']);if($r['min_level']>1)$conditions[]=cpCondition($entry,27,$r['min_level'],3);if($r['quest'])$conditions[]=cpCondition($entry,8,$r['quest']);}
 foreach($conditions as &$c){$c['SourceId']=0;$c['Comment']='Creation Studio portal trigger '.$id;}unset($c);
 return compact('entry','template','model','spawn','script','passive','conditions');
}
function cpTriggerRefs($entry,$guid=0){
 // Known native inbound associations. Read only, and fail closed on conflicts.
 foreach(['creature_template_addon'=>'entry','creature_equip_template'=>'CreatureID','creature_template_spell'=>'CreatureID','creature_template_locale'=>'entry','creature_text'=>'CreatureID','creature_multispawn'=>'entry','creature_loot_template'=>'Entry','npc_vendor'=>'entry','creature_default_trainer'=>'CreatureId','creature_queststarter'=>'id','creature_questender'=>'id'] as $t=>$col)
  if(ccHasColumn($t,$col)&&q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$entry])->fetchColumn())throw new Exception('Portal trigger #'.$entry.' has external association: '.$t.'. No rows changed.');
 foreach(['spawn_entry','spawn_group_entry'] as $t)if(ccHasColumn($t,'entry')&&ccHasColumn($t,'spawnType')&&q("SELECT 1 FROM acore_world.`$t` WHERE spawnType=0 AND entry=? LIMIT 1",[$entry])->fetchColumn())throw new Exception('Portal trigger is referenced by an external spawn group.');
 if(creatureQuestRefs($entry))throw new Exception('Portal trigger is referenced by a quest. No rows changed.');
 if(q('SELECT 1 FROM acore_world.creature_template WHERE entry<>? AND (difficulty_entry_1=? OR difficulty_entry_2=? OR difficulty_entry_3=? OR KillCredit1=? OR KillCredit2=?) LIMIT 1',[$entry,$entry,$entry,$entry,$entry,$entry])->fetchColumn())throw new Exception('Portal trigger referenced by another template.');
 if($guid){
  foreach(['creature_addon'=>'guid','creature_multispawn'=>'spawnId','creature_formations'=>'leaderGUID','creature_movement_override'=>'SpawnId','game_event_creature'=>'guid','pool_creature'=>'guid'] as $t=>$col)
   if(ccHasColumn($t,$col)&&q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$guid])->fetchColumn())throw new Exception('Portal trigger spawn association: '.$t.'. No rows changed.');
  if((ccHasColumn('creature_formations','memberGUID')&&q('SELECT 1 FROM acore_world.creature_formations WHERE memberGUID=? LIMIT 1',[$guid])->fetchColumn())||(ccHasColumn('spawn_group','spawnType')&&q('SELECT 1 FROM acore_world.spawn_group WHERE spawnType=0 AND spawnId=? LIMIT 1',[$guid])->fetchColumn())||q('SELECT 1 FROM acore_world.smart_scripts WHERE source_type=0 AND entryorguid=? LIMIT 1',[-$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=0 AND SourceEntry=? LIMIT 1',[-$guid])->fetchColumn())throw new Exception('Portal trigger has external spawn script or group.');
 }
}
function cpTriggerAvailable($id){
 $entry=cpTriggerEntry($id);
 foreach(['creature_template'=>'entry','creature_template_model'=>'CreatureID','creature'=>'id'] as $t=>$col)
  if(q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1 FOR UPDATE",[$entry])->fetchColumn())return false;
 if(q('SELECT 1 FROM acore_world.smart_scripts WHERE source_type=0 AND entryorguid=? LIMIT 1 FOR UPDATE',[$entry])->fetchColumn()||q('SELECT 1 FROM acore_world.conditions WHERE (SourceTypeOrReferenceId=22 AND SourceId=0 AND SourceEntry=?) OR (SourceTypeOrReferenceId=30 AND SourceGroup=0 AND SourceEntry=?) LIMIT 1 FOR UPDATE',[$entry,$entry])->fetchColumn())return false;
 return true;
}
function cpTriggerFree($id){
 if(!cpTriggerAvailable($id))throw new Exception('Portal #'.$id.' reserved trigger entry is already used; no rows changed.');
 cpTriggerRefs(cpTriggerEntry($id));
 $col=cdServerDisplayColumn(cdColumns());
 if(!$col||!q("SELECT 1 FROM acore_world.creature_model_info WHERE `$col`=11686 LIMIT 1")->fetchColumn())throw new Exception('Native invisible trigger display #11686 is missing. Use right-click or restore the realm model catalog.');
}
function cpAllocateFor($preferred,$used,$r,$exceptDraft=0){
 if(!cpWalk($r))return cpAllocate($preferred,$used,$exceptDraft);
 if($preferred>=900000&&$preferred<=999999&&!in_array($preferred,$used,true)&&cpAvailable($preferred,$exceptDraft)&&cpTriggerAvailable($preferred))return $preferred;
 for($id=920000;$id<=999999;$id++)if(!in_array($id,$used,true)&&cpAvailable($id,$exceptDraft)&&cpTriggerAvailable($id))return $id;
 for($id=900000;$id<920000;$id++)if(!in_array($id,$used,true)&&cpAvailable($id,$exceptDraft)&&cpTriggerAvailable($id))return $id;
 throw new Exception('No free portal and trigger entry pair.');
}
function cpTriggerSnapshot($id,$guid){
 $entry=cpTriggerEntry($id);$t=q('SELECT * FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry])->fetch(PDO::FETCH_ASSOC);
 $sp=q(csSpawnSelect(['position_x','position_y','position_z','orientation','wander_distance']).' FROM acore_world.creature WHERE id=? FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_ASSOC);
 $models=q('SELECT * FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_ASSOC);
 $scripts=q(csSpawnSelect(['target_x','target_y','target_z','target_o']).' FROM acore_world.smart_scripts WHERE source_type=0 AND entryorguid=? ORDER BY id,link FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_ASSOC);
 $conditions=q('SELECT * FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=0 AND SourceEntry=? FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_ASSOC);
 if(!$t||count($sp)!==1||(int)$sp[0]['guid']!==$guid)throw new Exception('Portal #'.$id.' trigger template or GUID missing or extra spawn. No rows changed.');
 // For native float template fields, select exact decimal aliases for every
 // available field; schema versions differ. Identifiers come only from allowlist.
 $keys=array_change_key_case($t,CASE_LOWER);$fields=array_values(array_intersect(cpFloatFields(),array_keys($keys)));
 if($fields)$t=q('SELECT *,'.implode(',',array_map(fn($f)=>"CAST(`$f` AS DECIMAL(24,12)) AS `cs_$f`",$fields)).' FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry])->fetch(PDO::FETCH_ASSOC);
 if($models)$models=q('SELECT *,CAST(DisplayScale AS DECIMAL(24,12)) AS cs_displayscale,CAST(Probability AS DECIMAL(24,12)) AS cs_probability FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_ASSOC);
 return cpNormalizedSnapshot(['template'=>$t,'gameobject'=>$sp,'models'=>$models,'scripts'=>$scripts,'conditions'=>$conditions]);
}
function cpTriggerGuard($id,$record){
 if(!is_array($record)||(int)($record['entry']??0)!==cpTriggerEntry($id)||empty($record['guid'])||!isset($record['snapshot']))throw new Exception('Missing portal trigger ownership. No rows changed.');
 $live=cpTriggerSnapshot($id,(int)$record['guid']);
 if(($diff=cpSnapshotDifference($record['snapshot'],$live))!==null)throw new Exception('Portal #'.$id.' trigger differs ('.$diff.'). No rows changed.');
 cpTriggerRefs($record['entry'],(int)$record['guid']);
 if(q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=30 AND SourceGroup=0 AND SourceEntry=? LIMIT 1',[$record['entry']])->fetchColumn())throw new Exception('External portal trigger visibility condition.');
}
function cpTriggerClearLogic($entry){
 q('DELETE FROM acore_world.smart_scripts WHERE source_type=0 AND entryorguid=?',[$entry]);
 q('DELETE FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=0 AND SourceEntry=?',[$entry]);
}
function cpTriggerWrite($id,$r,$back,$prior=null,$area=null){
 global $db;$rows=cpTriggerRows($id,$r,$back,$area);$entry=$rows['entry'];
 if($prior){
  $guid=(int)$prior['guid'];cpUpdate('creature_template',$rows['template'],'entry',$entry);
  cpUpdate('creature',$rows['spawn'],'guid',$guid);cpTriggerClearLogic($entry);
 }else{
  cpTriggerFree($id);
  cpInsert('creature_template',$rows['template']);cpInsert('creature_template_model',$rows['model']);
  cpInsert('creature',$rows['spawn']);$guid=num($db->lastInsertId(),1,4294967295);
 }
 cpInsert('smart_scripts',$rows['script']);cpInsert('smart_scripts',$rows['passive']);foreach($rows['conditions'] as $c)cpInsert('conditions',$c);
 $snap=cpTriggerSnapshot($id,$guid);
 if(count($snap['models'])!==1||count($snap['scripts'])!==2||count($snap['conditions'])!==count($rows['conditions']))throw new Exception('Unexpected trigger rows after publication; transaction rolled back.');
 return ['entry'=>$entry,'guid'=>$guid,'snapshot'=>$snap];
}
function cpTriggerRemove($id,$record){
 $entry=cpTriggerEntry($id);$guid=(int)$record['guid'];
 cpTriggerClearLogic($entry);
 q('DELETE FROM acore_world.creature WHERE guid=? AND id=?',[$guid,$entry]);
 q('DELETE FROM acore_world.creature_template_model WHERE CreatureID=?',[$entry]);
 q('DELETE FROM acore_world.creature_template WHERE entry=?',[$entry]);
}
function cpPostedPoint($prefix){
 $raw=['gps_confirm'=>$_POST['gps_confirm']??''];
 foreach(['map','zone','area','x','y','z','orientation'] as $key){
  $v=$_POST[$prefix.$key]??null;
  if(!is_scalar($v)||trim((string)$v)==='')throw new Exception('Select a complete '.(['from_'=>'entrance','to_'=>'destination','arrival_to_'=>'destination landing','arrival_from_'=>'return landing'][$prefix]??(str_starts_with($prefix,'loc')?'object placement '.$prefix:'portal location')).' ('.$key.').');
  $raw['gps_'.$key]=$v;
 }
 $p=array_intersect_key(csNpcGpsPoint($raw),array_flip(['map','zone','area','x','y','z','orientation']));
 // Map clicks use terrain height. Exact GPS/manual coordinates never go through height lookup.
 if(($_POST[$prefix.'mode']??'manual')==='map'&&($_POST[$prefix.'u']??'')!==''){
  $map=psPoint($p['zone'],$_POST[$prefix.'u'],$_POST[$prefix.'v']??null);
  if((int)$map['map']!==$p['map']||(int)$map['area']!==$p['area']||cpDistance($p,$map)>.01)throw new Exception('Map point changed or terrain differs. Select it again or use exact GPS/manual placement.');
 }
 return $p;
}
function cpPosted(){
 $appearance=num($_POST['appearance']??0,1,899999);$quest=num($_POST['quest']??0,0,2147483647);
 $r=['name'=>$_POST['portal_name']??'','appearance'=>$appearance,'display'=>(int)q('SELECT displayId FROM acore_world.gameobject_template WHERE entry=?',[$appearance])->fetchColumn(),'size'=>$_POST['size']??1,'from'=>cpPostedPoint('from_'),'to'=>cpPostedPoint('to_'),'return'=>isset($_POST['return']),'return_name'=>$_POST['return_name']??'','team'=>num($_POST['team']??0,0,469),'min_level'=>$_POST['min_level']??1,'quest'=>$quest,'quest_title'=>cpQuestTitle($quest,true)];
 if(isset($_POST['custom_arrival_to'])||isset($_POST['custom_arrival_from'])){
  $r['arrival_to']=isset($_POST['custom_arrival_to'])?cpPostedPoint('arrival_to_'):null;
  $r['arrival_from']=isset($_POST['custom_arrival_from'])?cpPostedPoint('arrival_from_'):null;
 }
 $mode=$_POST['activation']??'click';
 if($mode!=='click'){$r['activation']=$mode;$r['radius']=$_POST['radius']??1;}
 if(isset($_POST['portal_disabled']))$r['enabled']=false;
 return cpRecipe($r);
}
function cpManifest($m){
 pkKeys($m,['format','entries','recipe']);
 if(!in_array($m['format'],[CS_PORTAL_FORMAT,CS_PORTAL_FORMAT_ARRIVALS,CS_PORTAL_FORMAT_DISABLED,CS_PORTAL_FORMAT_WALK],true))throw new Exception('Unsupported portal package.');
 $r=cpRecipe($m['recipe']);if($m['format']!==cpFormat($r))throw new Exception('Portal package format does not match its recipe fields.');$ids=$m['entries'];
 if(!is_array($ids)||!array_is_list($ids)||count($ids)!==($r['return']?2:1))throw new Exception('Incorrect portal entry list.');
 foreach($ids as &$id)$id=num($id,900000,999999);unset($id);
 if(count(array_unique($ids))!==count($ids))throw new Exception('Duplicate portal entry.');
 return ['format'=>cpFormat($r),'entries'=>$ids,'recipe'=>$r];
}
function cpPlan($m,$allowDraft=false,$exceptDraft=0){cpDependencies($m['recipe'],$allowDraft);cpCheckRealmClearance($m['recipe']);$ids=[];foreach($m['entries'] as $id)$ids[]=cpAllocateFor($id,$ids,$m['recipe'],$exceptDraft);return $ids;}
function cpRoots(){
 $roots=[];$seen=[];foreach(q("SELECT message FROM audit WHERE message LIKE 'GO STUDIO %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN) as $line){
  if(!preg_match('/^GO STUDIO ([0-9]{6}) /',$line,$m))continue;$id=(int)$m[1];if(isset($seen[$id]))continue;$seen[$id]=true;
  $rec=json_decode(substr($line,strlen($m[0])),true,64,JSON_THROW_ON_ERROR);if(!empty($rec['portal'])&&empty($rec['deleted'])&&$rec['root']===$id)$roots[$id]=$rec;
 }return $roots;
}
function cpPending($id,$lock=false){
 $prefix="PORTAL REVISION $id ";
 $raw=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1'.($lock?' FOR UPDATE':''),[$prefix.'%'])->fetchColumn();
 if($raw===false)return null;
 $v=json_decode(substr($raw,strlen($prefix)),true,64,JSON_THROW_ON_ERROR);
 return isset($v['recipe'])?$v:null;
}
function cpRevisionLog($id,$v){q('INSERT INTO audit(message) VALUES (?)',["PORTAL REVISION $id ".pkJson($v)]);}
function cpBase($record){return pkHash($record);}
function cpDraftToken($pending){return pkHash($pending??[]);}
function cpCheckRevision($record,$pending,$base,$token,$allowStale=false){
 if(!is_string($base)||!hash_equals(cpBase($record),$base)||!is_string($token)||!hash_equals(cpDraftToken($pending),$token))throw new Exception('Portal or its draft changed since this page was opened. Reload and review.');
 if(!$allowStale&&$pending&&!hash_equals(cpBase($record),$pending['base']))throw new Exception('Draft is based on an older published portal. Discard it and start again.');
}
function cpEditIds($root,$recipe,$old,$allocate){
 $ids=[$root];if($recipe['return'])$ids[]=array_keys($old)[1]??$allocate($root+1,$ids);return $ids;
}
function cpRemove($id,$rec){
 if(!empty($rec['trigger']))cpTriggerRemove($id,$rec['trigger']);
 q('DELETE FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=?',[$id]);
 q('DELETE FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=?',[$id]);
 q('DELETE FROM acore_world.gameobject WHERE guid=? AND id=?',[$rec['guid'],$id]);
 q('DELETE FROM acore_world.gameobject_template WHERE entry=?',[$id]);
 goStudioLog($id,array_replace($rec,['deleted'=>true]));
}
function cpRepublish($root,$r,$old){
 foreach($old as $id=>$rec)cpGuard($id,$rec);
 cpDependencies($r);
 $ids=cpEditIds($root,$r,$old,fn($preferred,$used)=>cpAllocateFor($preferred,$used,$r));
 // Validate the entire group before changing a single row. Removed return IDs
 // are retired; additions allocate new ownership. All changes are atomic.
 foreach($old as $id=>$rec)if(!in_array($id,$ids,true))cpRemove($id,$rec);
 cpWrite($r,$ids,$old);
}
function cpDraftId($id){return num($id,900000,999999);}
function cpDrafts(){return deployList('portal');}
function cpDraftForm($id,$draft){?>
 <form method="post"><?php token();?><input type="hidden" name="portal_id" value="<?=h($id)?>"><input type="hidden" name="deploy_token" value="<?=h(pkHash($draft))?>"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; world and Studio backups taken</label><button class="primary" name="action" value="cp_new_publish">Publish</button></form>
 <form method="post" onsubmit="return confirm('Discard this unpublished portal?')"><?php token();?><input type="hidden" name="portal_id" value="<?=h($id)?>"><input type="hidden" name="deploy_token" value="<?=h(pkHash($draft))?>"><button name="action" value="cp_new_discard">Discard</button></form><?php
}
function cpRevisionForms($id,$rec,$pending){if(!$pending)return;?>
 <form method="post"><?php token();?><input type="hidden" name="portal_id" value="<?=h($id)?>"><input type="hidden" name="portal_base" value="<?=h(cpBase($rec))?>"><input type="hidden" name="portal_draft_token" value="<?=h(cpDraftToken($pending))?>"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; backups taken</label><button name="action" value="cp_publish" class="primary">Publish changes</button></form>
 <form method="post"><?php token();?><input type="hidden" name="portal_id" value="<?=h($id)?>"><input type="hidden" name="portal_base" value="<?=h(cpBase($rec))?>"><input type="hidden" name="portal_draft_token" value="<?=h(cpDraftToken($pending))?>"><button name="action" value="cp_discard">Discard changes</button></form><?php
}
function cpRouteLabel($r,$catalog){return ($catalog['areas'][$r['from']['zone']]['name']??('Zone '.$r['from']['zone'])).($r['return']?' ⇄ ':' → ').($catalog['areas'][$r['to']['zone']]['name']??('Zone '.$r['to']['zone']));}
function cpAppearanceRows($search){return q('SELECT entry,name,displayId,type FROM acore_world.gameobject_template WHERE entry<900000 AND displayId>0 AND type IN (5,10,22) AND (entry=? OR displayId=? OR name LIKE ?) ORDER BY name,entry LIMIT 80',[(int)$search,(int)$search,'%'.$search.'%'])->fetchAll(PDO::FETCH_ASSOC);}
function cpAppearanceApi(){if(empty($_SESSION['admin'])){http_response_code(403);exit;}header('Content-Type: application/json');header('Cache-Control: no-store');echo json_encode(cpAppearanceRows(substr(trim((string)($_GET['portal_appearance']??'')),0,80)),JSON_THROW_ON_ERROR);exit;}
function cpAction($a){
 global $db;
 if($a==='cp_preview'){
  unset($_SESSION['cp_preview']);$f=$_FILES['portal_package']??[];
  if(($f['error']??1)!==UPLOAD_ERR_OK||($f['size']??0)>65536||!is_uploaded_file($f['tmp_name']))throw new Exception('Choose a .csportal file, maximum 64 KiB.');
  $m=cpManifest(json_decode(file_get_contents($f['tmp_name']),true,32,JSON_THROW_ON_ERROR));
  if(trim((string)($_POST['quest_override']??''))!==''){
   $qid=num($_POST['quest_override'],1,2147483647);
   if(!$m['recipe']['quest'])throw new Exception('No quest dependency to remap.');
   $m['recipe']['quest']=$qid;$m['recipe']['quest_title']=cpQuestTitle($qid,true);$m=cpManifest($m);
  }
  $db->beginTransaction();$ids=cpPlan($m,true);$db->rollBack();
  $_SESSION['cp_preview']=['m'=>$m,'ids'=>$ids,'expires'=>time()+900];return;
 }
 if($a==='cp_cancel'){unset($_SESSION['cp_preview']);return;}
 $db->beginTransaction();if(function_exists('wcLock'))wcLock();
 if($a==='cp_export'){
  $id=num($_POST['portal_id']??0,900000,999999);$group=cpGroup($id);foreach($group as $key=>$rec)cpGuard($key,$rec);
  $r=$group[$id];cpDependencies($r['recipe']);$m=cpManifest(['format'=>cpFormat($r['recipe']),'entries'=>$r['members'],'recipe'=>$r['recipe']]);$db->commit();
  header('Content-Type: application/json');header('Content-Disposition: attachment; filename="portal-'.$id.'.csportal"');echo pkJson($m);exit;
 }
 if(in_array($a,['cp_create','cp_import','cp_new_publish','cp_new_discard'],true)){
  if($a==='cp_new_publish'||$a==='cp_new_discard'){
   $id=cpDraftId($_POST['portal_id']??0);$draft=deployRequire('portal',$id);
   if($a==='cp_new_publish'){
    if(($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and back up world and Studio databases.');
    $r=cpRecipe($draft['recipe']);$m=cpManifest(['format'=>cpFormat($r),'entries'=>$draft['entries'],'recipe'=>$r]);$ids=cpPlan($m,false,$id);if(!empty($draft['fixed_entries'])&&$ids!==$draft['entries'])csFieldFail('portal_entry','A saved portal ID is now occupied. Discard the draft and create a new one with an available ID.');cpWrite($r,$ids,[],$id);
   }
   if(function_exists('wcForget')){if($a==='cp_new_discard')wcForget('portal',$id);elseif($ids[0]!==$id){$wcState=wcState();$wcFolder=$wcState['members'][wcKey('portal',$id)]??null;wcForget('portal',$id);wcForget('portal',$ids[0]);if(isset($wcState['folders'][$wcFolder??'']))wcWrite('MEMBER',wcKey('portal',$ids[0]),$wcFolder);}}
   deployWrite('portal',$id,null);$db->commit();$_SESSION['cp_notice']=$a==='cp_new_publish'?'Portal published. Restart worldserver before testing.':'Unpublished portal discarded.';return;
  }
  if($a==='cp_import'){
   $preview=$_SESSION['cp_preview']??null;if(!$preview||$preview['expires']<time()||($_POST['portal_ack']??'')!=='1')throw new Exception('Review the package and confirm the scouted locations.');
   $m=cpManifest($preview['m']);$r=$m['recipe'];$ids=$preview['ids'];
  }else{$r=cpPosted();$id=num($_POST['new_draft']??0,0,999999);$prior=$id?deployRequire('portal',cpDraftId($id)):null;
   $root=csFieldNum('portal_entry',$_POST['portal_entry']??null,900000,999999);
   if($prior&&$root!==($prior['entries'][0]??0))csFieldFail('portal_entry','The saved portal ID cannot be changed.');
   if(!csContentIdFree('portal',$root,$id))csFieldFail('portal_entry','Portal ID already exists or is reserved. Choose an available ID.');
   $ids=[$root];if($r['return']){
    $returnId=(int)($prior['entries'][1]??0);
    if($returnId&&$returnId!==$root&&csContentIdFree('portal',$returnId,$id))$ids[]=$returnId;
    else $ids[]=csNextContentId('portal',null,$id,$ids);
   }
   if(!$id)$id=$root;
  }
  cpDependencies($r,true);
  $id=$id??0;if(!$id){$id=$ids[0];if(csPortalDraftReserved($id))throw new Exception('Portal import reservations changed. Preview the package again.');}
  deployWrite('portal',$id,['recipe'=>$r,'entries'=>$ids,'name'=>$r['name'],'fixed_entries'=>$a==='cp_create']);
  $db->commit();if($a==='cp_import')unset($_SESSION['cp_preview']);$_SESSION['cp_notice']='Portal draft saved. Publish from the dashboard when ready.';return;
 }
 if(in_array($a,['cp_stage','cp_discard','cp_publish','cp_check'],true)){
  $root=num($_POST['portal_id']??0,900000,999999);$group=cpGroup($root);$pending=cpPending($root,true);
  if($a==='cp_check'){
   foreach($group as $id=>$rec)cpGuard($id,$rec);
   $db->commit();$_SESSION['cp_notice']='Portal #'.$root.' ownership verified. No world rows changed.';return;
  }
  cpCheckRevision($group[$root],$pending,$_POST['portal_base']??'',$_POST['portal_draft_token']??'',$a==='cp_discard');
  if($a==='cp_stage'){
   $r=cpPosted();cpDependencies($r,true);cpCheckRealmClearance($r,$root);cpRevisionLog($root,['base'=>cpBase($group[$root]),'recipe'=>$r]);
   $db->commit();$_SESSION['cp_notice']='Portal draft saved. Published portals are unchanged.';return;
  }
  if(!$pending)throw new Exception('Save a portal draft first.');
  if($a==='cp_discard'){
   cpRevisionLog($root,['recipe'=>null]);$db->commit();$_SESSION['cp_notice']='Portal draft discarded. Published portals are unchanged.';return;
  }
  if(($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and back up world and Studio databases.');
  cpRepublish($root,cpRecipe($pending['recipe']),$group);
  cpRevisionLog($root,['recipe'=>null]);
 }else{
  if(($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and back up world and Studio databases.');
  if($a==='cp_edit'){
   throw new Exception('Reload Portal Studio and save a draft before publishing an edit.');
  }elseif($a==='cp_delete'){
   if(($_POST['confirm']??'')!=='DELETE')throw new Exception('Type DELETE to remove a portal group.');
   $root=num($_POST['portal_id']??0,900000,999999);$group=cpGroup($root);
   if(cpPending($root,true))throw new Exception('Discard the pending portal draft before deleting the group.');
   foreach($group as $id=>$rec)cpGuard($id,$rec);
   foreach($group as $id=>$rec)cpRemove($id,$rec);if(function_exists('wcForget'))wcForget('portal',$root);
  }else throw new Exception('Unknown portal action.');
 }
 $db->commit();$_SESSION['cp_notice']='Portal group changes committed. Restart the managed worldserver before testing.';
}
// Use the same authenticated zone imagery and height engine as placement.
function cpCatalog($refs=null,$zones=null){
 $refs=$refs??locationRefs();
 if($zones===null){try{$zones=is_readable('/opt/creationstudio/map-engine/data/map-manifest.json')?psManifest():[];}catch(Throwable $e){$zones=[];}}
 $maps=[0=>'Eastern Kingdoms',1=>'Kalimdor',530=>'Outland',571=>'Northrend'];
 $names=[];foreach($refs['zones']??[] as $v)if($v['id']>0)$names[(int)$v['id']]=$v['name'];
 $areas=[];$imagery=[];
 foreach($refs['areaMaps']??[] as $id=>$map){
  $id=(int)$id;$map=(int)$map;if($id<1||$id>65535||!isset($maps[$map]))continue;
  $areas[$id]=['name'=>$names[$id]??('Area '.$id),'map'=>$map,'parent'=>(int)($refs['parents'][$id]??0)];
  $z=$zones[$id]??null;
  if(is_array($z)&&isset($z['map_id'],$z['x1'],$z['x2'],$z['y1'],$z['y2'])&&(int)$z['map_id']===$map&&$z['x1']!=$z['x2']&&$z['y1']!=$z['y2'])
   $imagery[$id]=array_intersect_key($z,array_flip(['map_id','x1','x2','y1','y2']));
 }
 $areas[876]=['name'=>'GM Island','map'=>1,'parent'=>0];
 uasort($areas,fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));
 return ['maps'=>$maps,'areas'=>$areas,'imagery'=>(object)$imagery];
}
function cpLocationEditor($k,$label,$p,$catalog,$enabled=true){
 $prefix=$k.'_';$dis=$enabled?'':' disabled';
 ?><section class="guide cp-point" data-cp-point="<?=h($k)?>" <?=$enabled?'':'hidden'?>>
 <h3><?=h($label)?></h3>
 <div class="cp-selects">
 <label>Placement method<select name="<?=h($prefix)?>mode" data-cp-mode<?=$dis?>><option value="map" <?=$p?'':'selected'?>>Choose on zone map</option><option value="gps">Paste exact .gps</option><option value="manual" <?=$p?'selected':''?>>Manual coordinates</option></select></label>
 <label>Map<select name="<?=h($prefix)?>map" required<?=$dis?>><option value="">Choose map</option><?php foreach($catalog['maps'] as $id=>$name):?><option value="<?=h($id)?>" <?=isset($p['map'])&&$p['map']===$id?'selected':''?>><?=h($name.' (#'.$id.')')?></option><?php endforeach;?></select></label>
 <label>Find zone<input type="search" data-cp-zone-search placeholder="Name or ID"<?=$dis?>></label>
 <label>Zone<select name="<?=h($prefix)?>zone" required<?=$dis?>><option value="">Choose zone</option><?php if(isset($p['zone'])):?><option selected value="<?=h($p['zone'])?>"><?=h($catalog['areas'][$p['zone']]['name']??('Zone '.$p['zone']))?></option><?php endif;?></select></label>
 <label>Area / subzone<select name="<?=h($prefix)?>area" required<?=$dis?>><option value="">Choose area</option><?php if(isset($p['area'])):?><option selected value="<?=h($p['area'])?>"><?=h($catalog['areas'][$p['area']]['name']??('Area '.$p['area']))?></option><?php endif;?></select></label>
 </div>
 <div data-cp-gps-box hidden><label>Paste in-game .gps output<textarea rows="3" data-cp-gps placeholder="Map: 0 ... Zone: 12 ... Area: 87 ... X: ... Y: ... Z: ... Orientation: ..."<?=$dis?>></textarea></label><button type="button" data-cp-parse<?=$dis?>>Use GPS</button></div>
 <div class="cp-map-frame" data-cp-map-frame hidden>
 <div class="cp-toolbar"><button type="button" data-cp-zoom="in"<?=$dis?>>Zoom +</button><button type="button" data-cp-zoom="out"<?=$dis?>>Zoom −</button><button type="button" data-cp-reset<?=$dis?>>Reset</button><button type="button" data-cp-center<?=$dis?>>Center on point</button><button type="button" data-cp-expand<?=$dis?>>Expand map</button><span data-cp-scale>100%</span><label><input type="checkbox" data-cp-references<?=$dis?>> Quest giver references</label></div>
 <svg class="cp-canvas" data-cp-canvas viewBox="0 0 1002 668" aria-label="<?=h($label)?> zone map"><image data-cp-image width="1002" height="668" preserveAspectRatio="none"/><g data-cp-reference-layer pointer-events="none"/><g data-cp-travel-layer pointer-events="none"/><g data-cp-pin hidden><circle r="8" fill="#eac06f" stroke="#101823" stroke-width="2"/><path d="M 0 0 L 0 -27 L -5 -19 M 0 -27 L 5 -19" fill="none" stroke="#ffd786" stroke-width="3" stroke-linejoin="round"/></g></svg>
 <p class="muted" data-cp-reference-status></p><p class="muted" data-cp-cursor>Click to place; drag the marker to move it. Drag the map to pan when zoomed.</p>
 </div>
 <p class="muted" data-cp-map-help>Choose a map and zone. Exact coordinates are available even without a zone image.</p>
 <div class="cp-coords"><?php foreach(['x'=>'World X','y'=>'World Y','z'=>'Standing Z','orientation'=>'Facing (radians)'] as $key=>$title):?><label><?=h($title)?><input name="<?=h($prefix.$key)?>" type="number" step="any" required <?=$key==='orientation'?'min="0" max="'.h(2*M_PI).'"':''?> value="<?=h($p[$key]??($key==='orientation'?0:''))?>"<?=$dis?>></label><?php endforeach;?>
 <label>Facing (degrees)<input type="number" min="0" max="360" step="any" data-cp-degrees<?=$dis?>></label><label>Rotate facing<input type="range" min="0" max="360" step="0.1" data-cp-rotate<?=$dis?>></label></div>
 <input type="hidden" name="<?=h($prefix)?>u"<?=$dis?>><input type="hidden" name="<?=h($prefix)?>v"<?=$dis?>>
 <p data-cp-status role="status" class="cp-status"></p>
 </section><?php
}
function cpView(){
 $roots=cpRoots();$drafts=cpDrafts();$draftId=num($_GET['draft']??0,0,999999);$draft=$drafts[$draftId]??null;$edit=num($_GET['portal']??0,0,999999);$duplicate=num($_GET['duplicate']??0,0,999999);
 if($edit&&!isset($roots[$edit])){$edit=0;$_SESSION['cp_notice']='The selected portal is no longer published.';}
 if($duplicate&&!isset($roots[$duplicate])){$duplicate=0;$_SESSION['cp_notice']='The selected portal is no longer published.';}
 if($edit)$duplicate=0;
 $pending=$edit?cpPending($edit):null;
 $r=$edit?($pending['recipe']??$roots[$edit]['recipe']):($draft['recipe']??$roots[$duplicate]['recipe']??[]);$editor=(bool)($edit||$duplicate||$draft||isset($_GET['new']));
 $search=isset($_GET['appearance_search'])&&is_string($_GET['appearance_search'])?substr(trim($_GET['appearance_search']),0,80):'Portal';
 $catalog=cpCatalog();
 $reach=cpNativeTriggerReach();
 $catalog['landing_clearances']=[1=>cpClearance(1,$reach),2=>cpClearance(2,$reach),3=>cpClearance(3,$reach)];
 $catalog['other_portals']=[];foreach($roots as $id=>$rec)if($id!==$edit)foreach(cpTravelPoints($rec['recipe'],$id) as $point)$catalog['other_portals'][]=$point;
 $src=$editor?cpAppearanceRows($search):[];
 ?><link rel="stylesheet" href="portal-studio.css?v=370final">
 
 <div class="top cs-dashboard-heading"><div><h1><?=$editor?($edit?'Edit Portal':($draft?'Edit portal draft':'Create Portal')):'Portal Dashboard'?></h1></div><?php if($editor):?><a class="cs-action cs-action-secondary" href="?view=portals">← Portal Dashboard</a><?php else:?><div class="cs-dashboard-actions"><a class="primary cs-create-button" href="?view=portals&new=1">+ Create Portal</a></div><?php endif;?></div>
 <?php if(isset($_SESSION['cp_notice'])):?><p class="guide" role="status"><?=h($_SESSION['cp_notice'])?></p><?php unset($_SESSION['cp_notice']);endif;?>
 <?php if(!$editor):?>
 <div class="stats"><div class="stat">Portal groups<strong><?=count($roots)+count($drafts)?></strong></div><div class="stat">Drafts<strong><?=count($drafts)?></strong></div><div class="stat">Published<strong><?=count($roots)?></strong></div></div>
 <section class="panel"><h2 class="cs-section-title" data-art="portal">All portals</h2><table><thead><tr><th>Name</th><th>Route</th><th>Status / access</th><th>Actions</th></tr></thead><tbody>
 <?php foreach($drafts as $id=>$d):$p=$d['recipe'];?><tr id="wc-portal-<?=h($id)?>"><td><?=h($p['name'])?></td><td class="cp-route"><?=h(cpRouteLabel($p,$catalog))?></td><td><span class="cs-status cs-status-draft">Draft</span><?php if($p['quest']):?><p><?=h($p['quest_title'].' #'.$p['quest'])?> · <?=q('SELECT ID FROM acore_world.quest_template WHERE ID=?',[$p['quest']])->fetchColumn()?'Published quest':'Publish quest first'?></p><?php endif;?></td><td><a class="cs-action cs-action-primary" href="?view=portals&amp;draft=<?=h($id)?>">Edit</a><?php cpDraftForm($id,$d);?></td></tr><?php endforeach;?>
 <?php foreach($roots as $id=>$rec):$p=$rec['recipe'];$revision=cpPending($id);?><tr id="wc-portal-<?=h($id)?>"><td><?=h($p['name'].' #'.$id)?></td><td class="cp-route"><?=h(cpRouteLabel($p,$catalog))?></td><td><span class="cs-status cs-status-published">Published</span> <span class="cs-status cs-status-<?=cpEnabled($p)?'neutral':'disabled'?>"><?=cpEnabled($p)?h(cpModeLabel($p)):'Disabled'?></span><?php if($revision):?> <span class="cs-status cs-status-modified">Unpublished changes</span><?php endif;?><p><?=h([0=>'Both factions',469=>'Alliance',67=>'Horde'][$p['team']].' · level '.$p['min_level'].'+')?></p></td><td><a class="cs-action cs-action-primary" href="?view=portals&amp;portal=<?=h($id)?>">Edit</a> · <a class="cs-action cs-action-secondary" href="?view=portals&amp;duplicate=<?=h($id)?>">Duplicate</a><?php cpRevisionForms($id,$rec,$revision);?><details><summary>More</summary><form method="post"><?php token();?><input type="hidden" name="portal_id" value="<?=h($id)?>"><button name="action" value="cp_export">Export published</button><button name="action" value="cp_check">Check ownership</button></form><form method="post"><?php token();?><input type="hidden" name="portal_id" value="<?=h($id)?>"><label>Type DELETE<input name="confirm" required pattern="DELETE"></label><label><input name="offline" type="checkbox" value="1" required> Server stopped and backups taken</label><button name="action" value="cp_delete">Delete group</button></form></details></td></tr><?php endforeach;?>
 <?php if(!$roots&&!$drafts):?><tr><td colspan="4">No portals yet.</td></tr><?php endif;?></tbody></table></section>
 <?php else:?>
 <section class="panel">
 <?php if($edit):$base=cpBase($roots[$edit]);$draftToken=cpDraftToken($pending);?><p class="guide">Saving creates a draft; live portals are unchanged until published from the dashboard.</p><?php endif;?>
 <form method="post" id="cp-editor"><?php token();?><input type="hidden" name="portal_id" value="<?=h($edit)?>"><input type="hidden" name="new_draft" value="<?=h($draftId)?>"><?php if($draft):?><input type="hidden" name="deploy_token" value="<?=h(pkHash($draft))?>"><?php endif;?><?php if($edit):?><input type="hidden" name="portal_base" value="<?=h($base)?>"><input type="hidden" name="portal_draft_token" value="<?=h($draftToken)?>"><?php endif;?>
 <div class="cp-appearance cs-illustrated-form"><div class="cs-form-fields"><h3 class="cs-section-title" data-art="portal">Portal appearance</h3><label>Find an existing object appearance<input type="search" id="cp-appearance-search" value="<?=h($search)?>"></label><button type="button" id="cp-appearance-find">Search appearances</button><p id="cp-appearance-status" role="status"></p>
 <label>Portal ID<input type="number" name="portal_entry" data-cs-id="portal" min="900000" max="999999" required value="<?=h($edit?:($draft['entries'][0]??''))?>" <?=$edit||$draft?'readonly':''?>></label><label>Portal name<input name="portal_name" required maxlength="100" value="<?=h($r['name']??'')?>"></label>
 <label>Appearance source<select name="appearance" required><option value="">Choose an appearance</option><?php if($r&&!in_array($r['appearance'],array_map(fn($x)=>(int)$x['entry'],$src),true)):?><option selected data-display="<?=h($r['display'])?>" value="<?=h($r['appearance'])?>">Existing source #<?=h($r['appearance'])?></option><?php endif;?><?php foreach($src as $s):?><option data-display="<?=h($s['displayId'])?>" value="<?=h($s['entry'])?>" <?=((int)$s['entry']===($r['appearance']??0))?'selected':''?>><?=h($s['name'].' (#'.$s['entry'].' · display '.$s['displayId'].')')?></option><?php endforeach;?></select></label>
 <label>Scale<input type="number" name="size" min=".25" max="3" step="any" value="<?=h($r['size']??1)?>" required></label>
 <div class="guide cp-appearance-preview"><h3>Selected appearance</h3><p id="cp-display-label">Select a source appearance.</p><p class="muted">Appearance reference only. The installed creature/item renderer does not support game-object models; confirm the actual appearance in game.</p></div><div class="grid"><label>Faction<select name="team"><?php foreach([0=>'Both factions',469=>'Alliance',67=>'Horde'] as $k=>$v):?><option value="<?=$k?>" <?=($r['team']??0)===$k?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label><label>Minimum level<input name="min_level" type="number" min="1" max="80" required value="<?=h($r['min_level']??1)?>"></label><label>Required rewarded quest ID (0 = none)<input name="quest" type="number" min="0" max="2147483647" required value="<?=h($r['quest']??0)?>"></label></div>
 <p class="muted">A draft quest can be selected now; it must be published before the portal. Players must complete and turn in the quest to unlock travel.</p>
 <div class="grid"><label>Activation<select name="activation"><?php foreach(['walk'=>'Walk through','click'=>'Right-click','both'=>'Walk through or right-click'] as $v=>$label):?><option value="<?=h($v)?>" <?=($r?cpMode($r):'walk')===$v?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label><label>Walk-through radius (yards)<select name="radius"><?php foreach([1,2,3] as $v):?><option value="<?=$v?>" <?=($r['radius']??1)===$v?'selected':''?>><?=$v?> yd</option><?php endforeach;?></select></label></div>
 <p class="muted">Walk-through activation uses a nearby invisible, stationary player-only trigger. Radius is approximate and line of sight is required. Right-click activation works within 5 yards. Linked walk-through portals automatically calculate distinct landing locations. The minimum clearance depends on the trigger radius and native creature reach. Review both landings before publishing.</p></div><div class="cs-form-art" data-art="portal" aria-hidden="true"></div></div>
 <label><input type="checkbox" name="portal_disabled" value="1" <?=cpEnabled($r)?'':'checked'?>> Disable travel (keep the visual objects; remove all teleport interactions and triggers when published)</label>
 <label><input type="checkbox" name="return" value="1" <?=!empty($r['return'])?'checked':''?>> Create linked return portal (same appearance, no faction/level/quest requirement on return)</label>
 <label>Return portal name<input name="return_name" maxlength="100" value="<?=h($r['return_name']??'Return portal')?>"></label><div class="cp-route" id="cp-route-label" aria-live="polite">Entrance → Destination</div>
 <div class="cp-points" id="cp-locations"><?php cpLocationEditor('from','Entrance location',$r['from']??[],$catalog);cpLocationEditor('to','Destination location',$r['to']??[],$catalog);?></div>
 <details class="guide cp-arrivals" <?=isset($r['arrival_to'])||isset($r['arrival_from'])||($r&&cpMode($r)!=='click')?'open':''?>><summary>Separate landing locations (required for linked walk-through portals)</summary>
 <p class="muted">Default one-way travel lands at the destination. For linked walk-through portals, Studio can calculate both landing points from the physical portals and their facing. Existing saved points are retained until recalculated. Exact GPS or manual coordinates preserve standing Z; map-selected locations sample outdoor ground. Confirm that the points are safe for players; collision, liquids and indoor floors are not validated.</p>
 <div class="cp-landing-tools" data-cp-landing-tools hidden>
 <label><input type="checkbox" name="automatic_arrivals" value="1" <?=!isset($r['arrival_to'])&&!isset($r['arrival_from'])?'checked':''?>> Automatically calculate landing points for linked walk-through portals</label>
 <button type="button" data-cp-recalculate>Recalculate both landing points</button>
 <p data-cp-auto-status role="status" class="muted"></p>
 </div>
 <div class="cp-points"><div><label><input type="checkbox" name="custom_arrival_to" value="1" <?=isset($r['arrival_to'])?'checked':''?>> Set custom destination arrival</label>
 <div class="cp-landing-review" data-cp-review="arrival_to" hidden><p data-cp-distance="arrival_to" role="status"></p><svg data-cp-local="arrival_to" viewBox="-55 -55 110 110" aria-label="Destination portal and landing, local yard diagram"></svg><button type="button" data-cp-recalc-one="arrival_to">Calculate destination landing</button></div>
 <?php cpLocationEditor('arrival_to','Destination landing point',$r['arrival_to']??[],$catalog,isset($r['arrival_to']));?></div>
 <div data-cp-return-arrival <?=empty($r['return'])?'hidden':''?>><label><input type="checkbox" name="custom_arrival_from" value="1" <?=isset($r['arrival_from'])?'checked':''?> <?=empty($r['return'])?'disabled':''?>> Set custom return arrival</label>
 <div class="cp-landing-review" data-cp-review="arrival_from" hidden><p data-cp-distance="arrival_from" role="status"></p><svg data-cp-local="arrival_from" viewBox="-55 -55 110 110" aria-label="Return portal and landing, local yard diagram"></svg><button type="button" data-cp-recalc-one="arrival_from">Calculate return landing</button></div>
 <?php cpLocationEditor('arrival_from','Return landing point',$r['arrival_from']??[],$catalog,isset($r['arrival_from']));?></div></div>
 <p class="muted">Local diagram: gold = portal; blue ring = conservative clearance; green/red = landing. Diagram shows horizontal position; validation uses 3-D distances.</p><div data-cp-conflicts role="status"></div></details>
 <p class="guide">Only public continent maps. No instance entrances or GM-only entry. Travel into GM Island is disabled. Both endpoints must be scouted in game; map clicks sample outdoor terrain only; exact GPS preserves standing Z. Collision, water, pathfinding, access policy, and combat restrictions are not verified by Studio. Portals are visible to players able to reach them; restrictions apply to teleportation.</p>
 <label><input type="checkbox" name="gps_confirm" value="1" required> I scouted all entrance and arrival locations and reviewed access.</label><button class="primary" name="action" value="<?=$edit?'cp_stage':'cp_create'?>">Save draft</button> <a class="cs-action cs-action-secondary" href="?view=portals">Cancel</a></form></section><?php endif;?>
 <?php if(!$editor):?><section class="panel"><h2>Import a portal package</h2><form method="post" enctype="multipart/form-data"><?php token();?><label>Portal package (.csportal)<input type="file" accept=".csportal,application/json" name="portal_package" required></label><label>Map required quest to a local quest ID (draft or published), if needed<input type="number" min="1" name="quest_override"></label><button name="action" value="cp_preview">Review import</button></form>
 <?php if(($preview=$_SESSION['cp_preview']??null)&&$preview['expires']>=time()):$p=$preview['m']['recipe'];?><div class="guide"><h3><?=h($p['name'])?></h3><p>Independent copy: <?=h(implode(', ',$preview['m']['entries']))?> → <?=h(implode(', ',$preview['ids']))?></p><p><?=h(json_encode($p['from']))?> → <?=h(json_encode($p['to']))?></p><?php if(isset($p['arrival_to'])):?><p>Custom destination arrival: <?=h(json_encode($p['arrival_to']))?></p><?php endif;?><?php if(isset($p['arrival_from'])):?><p>Custom return arrival: <?=h(json_encode($p['arrival_from']))?></p><?php endif;?><p><?=h([0=>'Both factions',469=>'Alliance',67=>'Horde'][$p['team']].' · level '.$p['min_level'].'+ · '.($p['quest_title']?:'No quest').' · '.($p['return']?'Linked return':'One way').' · '.(cpEnabled($p)?cpModeLabel($p):'Disabled'))?></p>
 <form method="post"><?php token();?><label><input name="portal_ack" type="checkbox" value="1" required> I reviewed the locations, dependency mapping, and access rules.</label><button name="action" value="cp_import" class="primary">Save imported portal draft</button></form><form method="post"><?php token();?><button name="action" value="cp_cancel">Cancel preview</button></form></div><?php endif;?></section><?php endif;?>
 <script type="application/json" id="cp-catalog"><?=json_encode($catalog,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?></script><link rel="stylesheet" href="portal-studio.css?v=370p75"><script src="gps-placement.js?v=370p7" defer></script><script src="portal-studio.js?v=370final" defer></script><?php
}
