<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt).
// Data-only packages. Never execute imported SQL or accept table/column identifiers from a file.
if(!function_exists('q')){http_response_code(403);exit;}
const CS_PACKAGE_FEATURE=1;
require_once __DIR__.'/worldboss-movement.php';
const CS_PACKAGE_BYTES=2097152;
const CS_PACKAGE_TYPES=['quest','creature','item','object'];
function pkJson($v){return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);}
function pkCanonical($v){if(is_array($v)){if(!array_is_list($v))ksort($v);foreach($v as &$x)$x=pkCanonical($x);unset($x);}return $v;}
function pkHash($v){return hash('sha256',pkJson(pkCanonical($v)));}
function pkUuid(){ $s=bin2hex(random_bytes(16));return substr($s,0,8).'-'.substr($s,8,4).'-4'.substr($s,13,3).'-8'.substr($s,17,3).'-'.substr($s,20);}
function pkUuidCheck($s){if(!is_string($s)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-8[0-9a-f]{3}-[0-9a-f]{12}$/D',$s))throw new Exception('Invalid package identity.');return $s;}
function pkText($s,$max,$required=false){if(!is_string($s)||!preg_match('//u',$s)||str_contains($s,"\0")||strlen($s)>$max||($required&&trim($s)===''))throw new Exception('Invalid package text.');return $s;}
function pkNumber($v,$min,$max){if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||$v<$min||$v>$max)throw new Exception('Invalid package number.');return (float)$v;}
function pkKeys($v,$keys){if(!is_array($v)||array_diff(array_keys($v),$keys)||array_diff($keys,array_keys($v)))throw new Exception('Unsupported or incomplete package fields.');}
function pkCustom($id){return $id>=900000&&$id<=999999;}
function pkSpec($kind){return match($kind){'quest'=>['quest_template','ID','LogTitle'],'creature'=>['creature_template','entry','name'],'item'=>['item_template','entry','name'],'object'=>['gameobject_template','entry','name'],default=>throw new Exception('Invalid dependency type.')};}
function pkLog($kind,$uuid,$r){q('INSERT INTO audit(message) VALUES (?)',["CS PACKAGE $kind $uuid ".pkJson($r)]);}
function pkRecords($kind){
 $out=[];$prefix="CS PACKAGE $kind ";
 foreach(q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC',[$prefix.'%'])->fetchAll(PDO::FETCH_COLUMN) as $s){
  $uuid=substr($s,strlen($prefix),36);if(isset($out[$uuid]))continue;pkUuidCheck($uuid);
  $out[$uuid]=json_decode(substr($s,strlen($prefix)+37),true,64,JSON_THROW_ON_ERROR);
 }return $out;
}
function pkMapGet($map,$kind,$id){$id=(int)$id;if(!$id)return 0;if(pkCustom($id)){if($kind==='item'&&!isset($map[$kind][$id]))return $id;if(!isset($map[$kind][$id]))throw new Exception("Missing packaged $kind dependency #$id.");return (int)$map[$kind][$id];}return $id;}
function pkQuestFields($d){
 $out=[];foreach(fields() as $k=>$f){$v=$d[$k]??$f[2]??'';$out[$k]=in_array($f[1],['text','area'],true)?pkText($v,16000,in_array($k,['LogTitle','LogDescription'],true)):num($v,$f[3],$f[4]);}
 foreach(['starter','ender'] as $k){$out['enable_'.$k]=num($d['enable_'.$k]??0,0);if($out['enable_'.$k]&&$out['enable_'.$k]!==$out[$k])throw new Exception('NPC flag authorization does not match the selected NPC.');foreach(['map','zone','area'] as $part)$out[$k.'_loc_'.$part]=num($d[$k.'_loc_'.$part]??-1,-1,65535);}
 if($out['MaxLevel']&&$out['MaxLevel']<$out['MinLevel'])throw new Exception('Invalid level range.');
 // ExclusiveGroup uses the signed quest ID of the group leader; preserve sign.
 return $out;
}
function pkQuestRefs($d){
 $r=[];foreach(fields() as $k=>$f){$id=(int)($d[$k]??0);if(!$id)continue;
  if($f[1]==='creature')$r[]=['creature',$id];
  elseif($f[1]==='item')$r[]=['item',$id];
  elseif($f[1]==='target')$r[]=[$id<0?'object':'creature',abs($id)];
  elseif(in_array($k,['PrevQuestID','NextQuestID','RewardNextQuest','ExclusiveGroup'],true))$r[]=['quest',abs($id)];
 }return $r;
}
function pkRemapQuest($d,$map){
 $d=pkQuestFields($d);
 foreach(fields() as $k=>$f){$v=$d[$k];if($f[1]==='creature')$d[$k]=pkMapGet($map,'creature',$v);
 elseif($f[1]==='item')$d[$k]=pkMapGet($map,'item',$v);
 elseif($f[1]==='target')$d[$k]=$v<0?-pkMapGet($map,'object',-$v):pkMapGet($map,'creature',$v);
 elseif(in_array($k,['PrevQuestID','NextQuestID','RewardNextQuest','ExclusiveGroup'],true))$d[$k]=($v<0?-1:1)*pkMapGet($map,'quest',abs($v));}
 foreach(['starter','ender'] as $k)if($d['enable_'.$k])$d['enable_'.$k]=$d[$k];return $d;
}
function pkRemapScene($s,$pmap,$cmap){
 if($s===null)return null;if(!is_array($s))throw new Exception('Invalid scene.');
 $get=static function($v)use($pmap){$id=num($v,1,4294967295);if(!isset($pmap[$id]))throw new Exception('Scene references a missing actor placement.');return $pmap[$id];};
 $s['leader']=$get($s['leader']??0);
 if(!empty($s['turnin']))$s['turnin']=$get($s['turnin']);
 if(!empty($s['turnin_entry']))$s['turnin_entry']=pkMapGet(['creature'=>$cmap],'creature',$s['turnin_entry']);
 foreach(['mounts','initial_hidden'] as $k)if(isset($s[$k])){$a=[];foreach($s[$k] as $pid=>$v)$a[$get($pid)]=$v;$s[$k]=$a;}
 if(!is_array($s['lines']??null)||count($s['lines'])>CS_SCENE_MAX_LINES)throw new Exception('Invalid scene timeline.');
 foreach($s['lines'] as &$l){$l['speaker']=$get($l['speaker']??0);foreach(['destination','partner'] as $k)if(!empty($l[$k]))$l[$k]=$get($l[$k]);}unset($l);
 return $s;
}
function pkPlacement($p){$out=[];foreach(['entry','quest'] as $k)$out[$k]=num($p[$k]??0,900000,999999);
 foreach(['map','zone','area'] as $k)$out[$k]=num($p[$k]??0,$k==='map'?0:1,65535);
 foreach(['x','y','z'] as $k)$out[$k]=pkNumber($p[$k]??null,-20000,20000);
 $out['orientation']=pkNumber($p['orientation']??null,0,2*M_PI);$out['respawn']=num($p['respawn']??60,1,604800);return $out;}
function pkQuestRead($id){
 $r=q('SELECT payload,status FROM drafts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
 if(!$r)throw new Exception("Quest #$id is not a Studio quest.");
 $d=json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR);if(isset($d['_pending_revision']))throw new Exception("Publish or discard pending changes to quest #$id first.");
 $s=csSceneMeta($d);if(!$s&&!empty($d['_scene_requested']))throw new Exception("Save the requested scene for quest #$id first.");
 $p=[];foreach(csEncounters($id) as $row){$v=pkPlacement(json_decode($row['payload'],true,64,JSON_THROW_ON_ERROR));if($v['quest']!==$id||($r['status']==='published')!==!empty($row['guid']))throw new Exception('Placement ownership mismatch.');$p[(int)$row['id']]=$v;}
 if($r['status']==='published'){csPoiVerify($id,$d);if(!empty($d['_collections']))ccVerify($id,$d);}
 $result=['fields'=>pkQuestFields($d),'scene'=>$s,'placements'=>$p];
 if(!empty($d['_poi']))$result['markers']=csPoiNormalize($d['_poi'],$d);
 if(!empty($d['_collections']))$result['collections']=ccCheck($d);
 return $result;
}
function pkCreatureFields($r){
 $out=['name'=>pkText($r['name']??null,100,true),'subname'=>pkText($r['subname']??'',100)];
 $ranges=['minlevel'=>[1,83],'maxlevel'=>[1,83],'rank'=>[0,4],'faction'=>[1,65535],'unit_class'=>[1,8],'type'=>[0,255],'exp'=>[0,2],'unit_flags'=>[0,4294967295],'MovementType'=>[0,0]];
 foreach($ranges as $k=>[$min,$max])$out[$k]=num($r[$k]??0,$min,$max);
 if($out['maxlevel']<$out['minlevel'])throw new Exception('Invalid creature levels or world boss classification.');
 foreach(csCombatFields() as $k=>$f){$v=$r[$k]??null;$out[$k]=in_array($k,['BaseAttackTime','RangeAttackTime','RegenHealth','mingold','maxgold'],true)?num($v,$f[1],$f[2]):pkNumber($v,$f[1],$f[2]);}
 if($out['maxgold']<$out['mingold'])throw new Exception('Invalid creature gold range.');return $out;
}
function pkModels($rows){
 if(!is_array($rows)||!array_is_list($rows)||count($rows)<1||count($rows)>8)throw new Exception('Invalid creature model list.');
 $out=[];foreach($rows as $r){$idx=num($r['Idx']??null,0,255);if(isset($out[$idx]))throw new Exception('Duplicate model index.');$display=num($r['CreatureDisplayID']??0,1);
 $out[$idx]=['Idx'=>$idx,'CreatureDisplayID'=>$display,'DisplayScale'=>pkNumber($r['DisplayScale']??null,0.1,10),'Probability'=>pkNumber($r['Probability']??null,0,1)];}
 ksort($out);return array_values($out);
}
function pkOriginalActor($qid,$entry,$d){
 $prefix="Published quest scene $qid: ";$orig=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 2',[$prefix.'%'])->fetchAll(PDO::FETCH_COLUMN);
 if(count($orig)!==1)throw new Exception('Missing unique original scene actor snapshot.');
 $s=json_decode(substr($orig[0],strlen($prefix)),true,64,JSON_THROW_ON_ERROR);
 if(!empty($d['_scene_added_published'])){$prefix="Added quest scene actors $qid: ";$a=[];foreach(q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id',[$prefix.'%'])->fetchAll(PDO::FETCH_COLUMN) as $msg)$a[]=json_decode(substr($msg,strlen($prefix)),true,64,JSON_THROW_ON_ERROR);$s=csSceneMergeActorSnapshots($s,$d['_scene_added_published'],$a);}
 return $s['previous_templates'][$entry]??throw new Exception('Missing original scene actor template.');
}
function pkCreatureRead($id){
 $npc=csNpcRead($id);
 if((!managedCreature($id)&&!wbOwned($id))||revRead('creature',$id)||revRead('worldboss',$id))throw new Exception("Creature #$id is not an independent Studio creature or has pending edits.");
 $r=q('SELECT * FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);if(!$r)throw new Exception("Missing creature #$id.");
 $owner=csSceneOwner($id);$ai=csAiRead($id);$loot=csLootRead($id);$boss=null; if(wbOwned($id)){ $br=q('SELECT * FROM world_bosses WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);if(!$br['guid']||$br['event_id'])throw new Exception('Only published permanent world bosses are portable in this test build.');$bp=json_decode($br['payload'],true,64,JSON_THROW_ON_ERROR);$ai=$loot=$bp;$boss=pkBoss($bp);$sp=q(csSpawnSelect().' FROM acore_world.creature WHERE id=?',[$id])->fetchAll(PDO::FETCH_ASSOC);if(count($sp)!==1||(int)$sp[0]['guid']!==(int)$br['guid']||$sp[0]['Comment']!=='World Boss Manager '.$id||(int)$sp[0]['phaseMask']!==1)throw new Exception('Boss spawn ownership mismatch.');pkSpawnMatch($sp[0],$boss);wbPatrolVerify((int)$br['guid'],$bp,false);if(q('SELECT 1 FROM acore_world.game_event_creature WHERE guid=?',[$br['guid']])->fetchColumn())throw new Exception('Boss has an external event association.'); }
 if($owner&&$owner['status']==='published'){
  $qid=(int)$owner['id'];$d=json_decode(q('SELECT payload FROM drafts WHERE id=?',[$qid])->fetchColumn(),true,64,JSON_THROW_ON_ERROR);
  if(isset($d['_pending_revision']))throw new Exception('Resolve all pending scene edits before packaging.');
  csSceneValidateLive($qid,$d,csEncounters($qid));$orig=pkOriginalActor($qid,$id,$d);
  $r=array_replace($r,csSceneRestoreFields($id,$orig,$r,csSceneTurnin($d)===$id));
 }else{wbAiGuard($id,0,$ai);}
 wbLootGuard($id,$loot,true);
 if(!wbOwned($id))csNpcGuard($id,$npc,$r);
 if(!empty($r['ScriptName'])||!empty($r['pickpocketloot'])||!empty($r['skinloot'])||(((int)$r['npcflag']&~2)!==csNpcFlag($npc)))throw new Exception("Creature #$id has unsupported external services, script or loot.");
 foreach(['creature_template_addon'=>'entry','creature_equip_template'=>'CreatureID','creature_template_spell'=>'CreatureID','creature_multispawn'=>'entry'] as $table=>$col)if(q("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME=? AND COLUMN_NAME=?",[$table,$col])->fetchColumn()&&q("SELECT 1 FROM acore_world.`$table` WHERE `$col`=? LIMIT 1",[$id])->fetchColumn())throw new Exception("Creature #$id has an external $table dependency.");
 $models=q('SELECT * FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx',[$id])->fetchAll(PDO::FETCH_ASSOC);
 return ['fields'=>pkCreatureFields($r),'models'=>pkModels($models),'loot'=>wbLootRows($loot['loot']??[]),'abilities'=>wbAiRows($ai['abilities']??[])]+($npc['role']!=='combat'?['npc'=>$npc+['trainer_fingerprint'=>$npc['trainer']?csNpcTrainerFingerprint($npc['trainer']):'']]:[])+($boss?['boss'=>$boss]:pkPublicRead($id));
}
function pkSpawnMatch($sp,$p){if((int)$sp['map']!==(int)$p['map']||(int)$sp['spawntimesecs']!==(int)$p['respawn'])throw new Exception('Live spawn map or respawn differs from saved location.');csSpawnAssertGeometry($sp,$p);}
function pkPublicRead($id){
 $out=[];
 foreach(q("SELECT * FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? ORDER BY id",[$id])->fetchAll(PDO::FETCH_ASSOC) as $row){
  $p=json_decode($row['payload'],true,64,JSON_THROW_ON_ERROR);if((int)$p['quest']!==0)continue;
  if(!$row['guid']||isset($p['_pending_movement']))throw new Exception('Publish or discard public spawn and movement drafts before exporting.');
  $sp=q(csSpawnSelect().' FROM acore_world.creature WHERE guid=?',[$row['guid']])->fetch(PDO::FETCH_ASSOC);
  if(!$sp||(int)$sp['id']!==$id||(int)$sp['phaseMask']!==1||(int)$sp['spawnMask']!==1||$sp['Comment']!=='Content Studio placement '.$row['id'])throw new Exception('Unsupported public spawn or ownership mismatch.');
  $refinedArea=!empty($p['gps_manual'])?csSpawnAssertArea($p,$sp):null;
  pkSpawnMatch($sp,$p);wbPatrolVerify((int)$row['guid'],$p,true);
  foreach(['creature_multispawn'=>'spawnId','game_event_creature'=>'guid','pool_creature'=>'guid','creature_formations'=>'leaderGUID','creature_movement_override'=>'SpawnId','spawn_group'=>'spawnId'] as $t=>$col)if(q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$row['guid']])->fetchColumn())throw new Exception('Public spawn has an external dependency: '.$t);
  if(q('SELECT 1 FROM acore_world.creature_formations WHERE memberGUID=? LIMIT 1',[$row['guid']])->fetchColumn()||q('SELECT 1 FROM acore_world.smart_scripts WHERE entryorguid=? LIMIT 1',[-(int)$row['guid']])->fetchColumn())throw new Exception('Public spawn has an external formation or script.');
  // Export the verified live area without mutating the saved placement.
  if($refinedArea!==null)$p['area']=$refinedArea;
  $out[]=pkPublicPoint($p);
 }
 return $out?['public_spawns'=>$out]:[];
}
function pkLocation($p){
 $out=[];foreach(['map','zone','area'] as $k)$out[$k]=num($p[$k]??0,$k==='map'?0:1,65535);
 foreach(['x','y','z'] as $k)$out[$k]=pkNumber($p[$k]??null,-20000,20000);
 $out['orientation']=pkNumber($p['orientation']??null,0,2*M_PI);$out['respawn']=num($p['respawn']??0,1,31536000);return $out;
}
function pkMovement($m,$anchor,$legacy=false){
 if(!is_array($m)||!in_array($m['mode']??null,['stationary','random','loop','return'],true)||!in_array($m['speed']??null,['walk','run'],true)||!is_array($m['points']??null)||!array_is_list($m['points'])||count($m['points'])>60)throw new Exception('Invalid creature patrol.');
 $points=[];
 foreach($m['points'] as $pt){
  if(!is_array($pt))throw new Exception('Invalid patrol point.');
  $v=pkLocation($pt+['orientation'=>0,'respawn'=>1]);
  if($v['map']!==$anchor['map']||$v['zone']!==$anchor['zone'])throw new Exception('Patrol outside spawn zone.');
  $points[]=array_intersect_key($v,array_flip(['map','zone','area','x','y','z']))+['u'=>pkNumber($pt['u']??null,0,1),'v'=>pkNumber($pt['v']??null,0,1),'wait'=>num($pt['wait']??null,0,3600)];
 }
 if(in_array($m['mode'],['loop','return'],true)!==!empty($points))throw new Exception('Invalid patrol points.');
 $out=['mode'=>$m['mode'],'speed'=>$m['speed'],'radius'=>pkNumber($m['radius']??null,1,500),'points'=>$points];
 if(isset($m['pattern'])){
  if(!in_array($m['pattern'],['circle','back','custom'],true))throw new Exception('Invalid patrol pattern.');
  $out['pattern']=$m['pattern'];
 }elseif(!$legacy&&$points)throw new Exception('Public patrols require an explicit supported pattern.');
 wbPatrolBounds($anchor,$out);
 return $out;
}
function pkPublicPoint($p){
 $out=pkLocation($p);
 if(isset($p['gps_manual'])){
   if($p['gps_manual']!==true)throw new Exception('Invalid GPS recipe.');
   csNpcGpsSaved($out);
   $out['gps_manual']=true;
 }
 if($out['respawn']>604800)throw new Exception('Public spawn respawn exceeds supported range.');
 if(isset($p['movement']))$out['movement']=!empty($out['gps_manual'])?wbGpsMovement($p['movement'],$out):pkMovement($p['movement'],$out);
 return $out;
}
// Format 7 introduced GPS recipes, including ones on regular creatures.
function pkPublicGpsFormat($format,$spawns){
 foreach($spawns as $p)if(!empty($p['gps_manual'])){
  if(!in_array($format,['creation-studio-quest/7','creation-studio-creature/7','creation-studio-quest/8','creation-studio-creature/8'],true))throw new Exception('Exact GPS requires package format 7 or newer.');
  if(isset($p['movement'])&&!str_ends_with($format,'/8'))throw new Exception('Exact GPS movement requires package format 8.');
 }
}
function pkBoss($p){
 $out=pkLocation($p);foreach(['u','v'] as $k)$out[$k]=pkNumber($p[$k]??null,0,1);
 $out['movement']=pkMovement($p['movement']??['mode'=>'stationary','speed'=>'walk','radius'=>50,'points'=>[]],$out,true);
 return $out;
}

function pkItemFields($r){$out=[];foreach(icFields() as $k=>$f){$v=$r[$k]??null;$out[$k]=$f[1]==='text'?pkText($v,$f[3],$k==='name'):num($v,$f[2],$f[3]);}if(($out['maxcount']??0)>0&&$out['stackable']>$out['maxcount'])throw new Exception('Invalid item stack size.');if(!empty($out['PageText']))throw new Exception('Items with linked page text are not portable in this preview.');return $out;}
function pkItemExtra($r){unset($r['entry']);return array_diff_key($r,icFields());}
function pkItemBase($base,$clear){if(!$base)return [];if($base>=900000)throw new Exception('Custom-source item clones are not portable in this preview.');$r=icRow($base);if(!$r)throw new Exception('Item appearance source missing.');
 if($clear){foreach(array_keys($r) as $k)if(preg_match('/^(spellid_[1-5]|spelltrigger_[1-5]|spellcharges_[1-5]|spellppmRate_[1-5]|spellcooldown_[1-5]|spellcategory_[1-5]|spellcategorycooldown_[1-5]|ScriptName)$/i',$k))$r[$k]=strcasecmp($k,'ScriptName')===0?'':(stripos($k,'cooldown')!==false?-1:0);foreach(['startquest','PageText'] as $k)if(isset($r[$k]))$r[$k]=0;}
 return $r;}
function pkScalarHash($row){return pkHash(array_map(fn($v)=>$v===null?null:(string)$v,$row));}
function pkItemRead($id){
 if(!icOwned($id)||revRead('item',$id))throw new Exception("Item #$id is not Studio-owned or has pending changes.");$r=icRow($id);if(!$r||!empty($r['ScriptName']))throw new Exception('Missing item or external item script.');
 $msg=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id LIMIT 1',["Created custom item $id from source %"])->fetchColumn();
 if(!preg_match('/ source ([0-9]+)$/D',$msg,$m))throw new Exception('Item source history missing.');$base=(int)$m[1];$clear=false;$extra=pkScalarHash(pkItemExtra($r));
 if($base){if(pkScalarHash(pkItemExtra(pkItemBase($base,false)))!==$extra){$clear=true;if(pkScalarHash(pkItemExtra(pkItemBase($base,true)))!==$extra)throw new Exception('Item has unsupported changes outside the Item Creator.');}}
 return ['fields'=>pkItemFields($r),'source'=>$base,'clear_links'=>$clear,'extras'=>$extra];
}
function pkObjectRead($id){
 $r=goStudioRecord($id,true);if(!$r||!empty($r['portal'])||(int)$r['type']!==10)throw new Exception('Only Studio quest interaction objects are supported as object dependencies in this preview.');goStudioAssertLive($id,$r);$t=$r['snapshot']['template'];$p=$r['snapshot']['spawn'];
 return ['name'=>pkText($t['name'],100,true),'display'=>num($t['displayId'],1),'size'=>pkNumber($t['size'],0.25,3),'quest'=>num($r['quest'],900000,999999),'map'=>num($p['map'],0,65535),'zone'=>num($p['zoneId'],1,65535),'x'=>pkNumber($p['position_x'],-20000,20000),'y'=>pkNumber($p['position_y'],-20000,20000),'z'=>pkNumber($p['position_z'],-20000,20000),'orientation'=>pkNumber($p['orientation'],0,2*M_PI)];
}
function pkRead($kind,$id){return match($kind){'quest'=>pkQuestRead($id),'creature'=>pkCreatureRead($id),'item'=>pkItemRead($id),'object'=>pkObjectRead($id)};}
function pkRefs($kind,$r){
 $refs=match($kind){'quest'=>pkQuestRefs($r['fields']),'creature'=>[],'item'=>!empty($r['fields']['startquest'])?[['quest',$r['fields']['startquest']]]:[],'object'=>[['quest',$r['quest']]]};
 if($kind==='quest')foreach($r['placements'] as $p)$refs[]=['creature',$p['entry']];
 if($kind==='creature'){foreach($r['loot'] as $l)$refs[]=['item',$l['item']];foreach($r['npc']['items']??[] as $item)$refs[]=['item',$item];foreach($r['abilities'] as $a)if($a['kind']==='summon')$refs[]=['creature',$a['entry']];}
 return $refs;
}
function pkStock($kind,$id){[$t,$col,$name]=pkSpec($kind);$s=q("SELECT `$name` FROM acore_world.`$t` WHERE `$col`=?",[$id])->fetchColumn();if($s===false)throw new Exception("Missing existing $kind #$id.");return (string)$s;}
function pkCollect($root,$rootKind="quest"){
 $out=array_fill_keys(CS_PACKAGE_TYPES,[]);$stock=$out;$queue=[[$rootKind,$root]];
 while($queue){[$kind,$id]=array_shift($queue);$id=(int)$id;if(!$id)continue;if(isset($out[$kind][$id])||isset($stock[$kind][$id]))continue;
  if($kind==='item'||!pkCustom($id)){$stock[$kind][$id]=pkStock($kind,$id);continue;}
  if(count($out[$kind])>=100)throw new Exception('Maximum 100 entities of each type per package.');
  $r=pkRead($kind,$id);$out[$kind][$id]=$r;array_push($queue,...pkRefs($kind,$r));
  if($kind==='quest'){// Include reverse chain references, not unrelated quests sharing a creature.
   foreach(q('SELECT id,payload FROM drafts WHERE id<>?',[$id])->fetchAll(PDO::FETCH_ASSOC) as $v){$d=json_decode($v['payload'],true,64,JSON_THROW_ON_ERROR);foreach(['PrevQuestID','NextQuestID','RewardNextQuest'] as $k)if((int)($d[$k]??0)===$id){$queue[]=['quest',(int)$v['id']];break;}}
  }
 }
 foreach($out['creature'] as $id=>$unused){
  if(isset($unused['boss']))continue;$guids=[];foreach(q("SELECT guid,payload FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=?",[$id])->fetchAll(PDO::FETCH_ASSOC) as $row){
   $p=json_decode($row['payload'],true,64,JSON_THROW_ON_ERROR);if((int)($p['quest']??0)!==0&&!isset($out['quest'][$p['quest']??0]))throw new Exception("Creature #$id has a placement outside this quest chain.");if($row['guid'])$guids[]=(int)$row['guid'];
  }
  $live=array_map('intval',q('SELECT guid FROM acore_world.creature WHERE id=?',[$id])->fetchAll(PDO::FETCH_COLUMN));sort($live);sort($guids);
  if($live!==$guids)throw new Exception("Creature #$id has unmanaged or missing live spawns.");
 }
 foreach($out as &$r)ksort($r);unset($r);return [$out,$stock];
}
function pkTransform($kind,$r,$map,$placementMap=null){
 if($kind==='quest'){
  $r['fields']=pkRemapQuest($r['fields'],$map);if(isset($r['collections']))foreach($r['collections'] as &$c){$c['item']=pkMapGet($map,'item',$c['item']);}unset($c);$p=[];$pm=$placementMap??array_combine(array_keys($r['placements']),array_keys($r['placements']));
  foreach($r['placements'] as $id=>$v){$v=pkPlacement($v);$v['quest']=pkMapGet($map,'quest',$v['quest']);$v['entry']=pkMapGet($map,'creature',$v['entry']);$p[$pm[$id]]=$v;}
  $r['placements']=$p;$r['scene']=pkRemapScene($r['scene'],$pm,$map['creature']);
 }elseif($kind==='creature'){foreach($r['loot'] as &$l)$l['item']=pkMapGet($map,'item',$l['item']);unset($l);if(isset($r['npc']))foreach($r['npc']['items'] as &$item)$item=pkMapGet($map,'item',$item);unset($item);}
 elseif($kind==='item'&&!empty($r['fields']['startquest']))$r['fields']['startquest']=pkMapGet($map,'quest',$r['fields']['startquest']);
 elseif($kind==='object')$r['quest']=pkMapGet($map,'quest',$r['quest']);
 return $r;
}
function pkRootKind($m){return in_array($m['format'],['creation-studio-creature/2','creation-studio-creature/3','creation-studio-creature/7','creation-studio-creature/8'],true)?'creature':'quest';}
function pkManifest($m){
 pkKeys($m,['format','uuid','revision','name','author','description','root','entities','stock']);
 if(!in_array($m['format'],['creation-studio-quest/1','creation-studio-quest/2','creation-studio-creature/2','creation-studio-quest/3','creation-studio-creature/3','creation-studio-quest/4','creation-studio-quest/5','creation-studio-quest/6','creation-studio-quest/7','creation-studio-creature/7','creation-studio-quest/8','creation-studio-creature/8'],true))throw new Exception('Unsupported quest package format.');
 pkUuidCheck($m['uuid']);$m['revision']=num($m['revision'],1,1000000);$m['name']=pkText($m['name'],100,true);$m['author']=pkText($m['author'],100,true);$m['description']=pkText($m['description'],2000);
 $m['root']=num($m['root'],900000,999999);pkKeys($m['entities'],CS_PACKAGE_TYPES);pkKeys($m['stock'],CS_PACKAGE_TYPES);
 if(pkRootKind($m)==='creature'&&($m['entities']['quest']||$m['entities']['object']))throw new Exception('Standalone creature packages cannot contain quests or objects.');if($m['format']!=='creation-studio-quest/1'&&$m['entities']['item'])throw new Exception('New packages cannot contain item definitions.');if(!isset($m['entities'][pkRootKind($m)][$m['root']]))throw new Exception('Package root entity missing.');
 foreach(CS_PACKAGE_TYPES as $kind){
  if(!is_array($m['entities'][$kind])||count($m['entities'][$kind])>100||!is_array($m['stock'][$kind])||count($m['stock'][$kind])>500)throw new Exception('Package dependency limit exceeded.');
  foreach($m['stock'][$kind] as $id=>$name){num($id,1);if((($kind!=='item'||$m['format']==='creation-studio-quest/1')&&pkCustom($id))||pkStock($kind,$id)!==pkText($name,255))throw new Exception("Existing $kind #$id differs on this realm.");}
  foreach($m['entities'][$kind] as $id=>&$r){
   num($id,900000,999999);
   if($kind==='quest'){
    pkKeys($r,array_merge(['fields','scene','placements'],isset($r['markers'])&&in_array($m['format'],['creation-studio-quest/4','creation-studio-quest/5','creation-studio-quest/6','creation-studio-quest/7','creation-studio-quest/8'],true)?['markers']:[],isset($r['collections'])&&in_array($m['format'],['creation-studio-quest/5','creation-studio-quest/6','creation-studio-quest/7','creation-studio-quest/8'],true)?['collections']:[]));$r['fields']=pkQuestFields($r['fields']);
    if(isset($r['markers'])){$r['markers']=csPoiNormalize($r['markers'],$r['fields']);if(!$r['markers'])unset($r['markers']);}
    if(isset($r['collections'])){
     if(!is_array($r['collections']))throw new Exception('Invalid collection list.');
     foreach($r['collections'] as $c){
      $hasProfile=is_array($c)&&array_key_exists('source',$c)&&array_key_exists('lock',$c);
      $hasEither=is_array($c)&&(array_key_exists('source',$c)||array_key_exists('lock',$c));
      if((in_array($m['format'],['creation-studio-quest/6','creation-studio-quest/7','creation-studio-quest/8'],true)&&!$hasProfile)||($m['format']==='creation-studio-quest/5'&&$hasEither))throw new Exception('Collection interaction profile does not match package format.');
     }
     $r['collections']=ccCheck($r['fields']+['_collections'=>$r['collections'],'_poi'=>$r['markers']??[]]);if(!$r['collections'])unset($r['collections']);}
    $spell=$r['fields']['RewardSpell'];if($spell&&($spell>=900000||($spell>=110000&&$spell<=110999)||!wbSpellExists($spell)))throw new Exception('Quest reward spell is not an existing supported catalog spell.');
    if(!is_array($r['placements'])||count($r['placements'])>100)throw new Exception('Invalid placements.');
    foreach($r['placements'] as $pid=>&$p){num($pid,1,4294967295);$p=pkPlacement($p);if($p['quest']!==$id)throw new Exception('Placement quest identity mismatch.');}unset($p);
    if($r['scene']!==null){
     $rows=[];foreach($r['placements'] as $pid=>$p)$rows[]=['id'=>$pid,'guid'=>null,'payload'=>pkJson($p)];
     $r['scene']=csSceneNormalize($r['scene'],csSceneActors($rows));
    }
   }elseif($kind==='creature'){
    pkKeys($r,array_merge(['fields','models','loot','abilities'],isset($r['boss'])?['boss']: (isset($r['public_spawns'])?['public_spawns']:[]),isset($r['npc'])&&(str_ends_with($m['format'],'/7')||str_ends_with($m['format'],'/8'))?['npc']:[]));if($m['format']==='creation-studio-quest/1'&&(isset($r['boss'])||isset($r['public_spawns'])))throw new Exception('Unsupported legacy creature extension.');if(!str_ends_with($m['format'],'/3')&&!str_ends_with($m['format'],'/4')&&!str_ends_with($m['format'],'/5')&&!str_ends_with($m['format'],'/6')&&!str_ends_with($m['format'],'/7')&&!str_ends_with($m['format'],'/8')){if(isset($r['boss']['movement']['pattern']))throw new Exception('New patrol patterns require package format 3.');foreach($r['public_spawns']??[] as $sp)if(isset($sp['movement']))throw new Exception('Public patrol movement requires package format 3.');}if(isset($r['boss']))$r['boss']=pkBoss($r['boss']);if(isset($r['public_spawns'])){if(!is_array($r['public_spawns'])||!array_is_list($r['public_spawns'])||count($r['public_spawns'])>100)throw new Exception('Invalid public spawns.');$r['public_spawns']=array_map('pkPublicPoint',$r['public_spawns']);}$r['fields']=pkCreatureFields($r['fields']);$r['models']=pkModels($r['models']);if(($r['fields']['rank']===3)!==isset($r['boss']))throw new Exception('Boss classification mismatch.');
    if(!is_array($r['loot'])||!array_is_list($r['loot'])||count($r['loot'])>100)throw new Exception('Invalid loot list.');
    $seen=[];foreach($r['loot'] as &$l){pkKeys($l,['item','chance','min','max','quest_required']);$l=['item'=>num($l['item'],1),'chance'=>pkNumber($l['chance'],0.0001,100),'min'=>num($l['min'],1,255),'max'=>num($l['max'],1,255),'quest_required'=>num($l['quest_required'],0,1)];if($l['min']>$l['max']||isset($seen[$l['item']]))throw new Exception('Invalid loot quantities or duplicate.');$seen[$l['item']]=true;}unset($l);
    $r['abilities']=wbAiRows($r['abilities'],fn($id)=>$id<900000&&($id<110000||$id>110999)&&wbSpellExists($id),'wbSummonExists');
    if(isset($r['npc'])){
     pkKeys($r['npc'],['role','items','repair','trainer','trainer_fingerprint']);$fingerprint=$r['npc']['trainer_fingerprint'];$r['npc']=csNpcDefinition($r['npc']);
     if($r['npc']['role']==='combat'||isset($r['boss'])||$r['loot']||$r['abilities']||$r['fields']['rank']!==0||$r['fields']['faction']!==35||!($r['fields']['unit_flags']&2)||$r['fields']['mingold']||$r['fields']['maxgold'])throw new Exception('Invalid non-combat NPC package.');
     if($fingerprint!==($r['npc']['trainer']?csNpcTrainerFingerprint($r['npc']['trainer']):''))throw new Exception('Trainer curriculum differs on this realm.');
     $r['npc']['trainer_fingerprint']=$fingerprint;
     foreach($r['public_spawns']??[] as $p)if(isset($p['movement'])&&$p['movement']['mode']!=='stationary')throw new Exception('Role-managed NPCs must use stationary spawns.');
    }
    pkPublicGpsFormat($m['format'],$r['public_spawns']??[]);

   }elseif($kind==='item'){
    pkKeys($r,['fields','source','clear_links','extras']);$r['fields']=pkItemFields($r['fields']);$r['source']=num($r['source'],0,899999);if(!is_bool($r['clear_links'])||!is_string($r['extras'])||!preg_match('/^[a-f0-9]{64}$/D',$r['extras']))throw new Exception('Invalid item source recipe.');
    if($r['source']&&pkScalarHash(pkItemExtra(pkItemBase($r['source'],$r['clear_links'])))!==$r['extras'])throw new Exception('Item source differs on this realm.');
   }else{
    pkKeys($r,['name','display','size','quest','map','zone','x','y','z','orientation']);$r['name']=pkText($r['name'],100,true);$r['display']=num($r['display'],1);$r['size']=pkNumber($r['size'],0.25,3);$r['quest']=num($r['quest'],900000,999999);$r['map']=num($r['map'],0,65535);$r['zone']=num($r['zone'],1,65535);foreach(['x','y','z'] as $k)$r[$k]=pkNumber($r[$k],-20000,20000);$r['orientation']=pkNumber($r['orientation'],0,2*M_PI);
   }
   foreach(pkRefs($kind,$r) as [$k,$ref])if($ref&&!((pkCustom($ref)&&isset($m['entities'][$k][$ref]))||isset($m['stock'][$k][$ref])))throw new Exception("Missing $k dependency #$ref.");
  }unset($r);
 }
 if(strlen(pkJson($m))>CS_PACKAGE_BYTES)throw new Exception('Package exceeds 2 MiB.');return $m;
}
function pkOccupied($kind,$id){
 if(in_array($kind,['creature','item'],true)&&function_exists('deployRead')&&deployRead($kind,$id))return true;
 [$table,$col]=pkSpec($kind);if(existsId($table,$col,$id))return true;
 if($kind==='quest'){if(retiredId($id)||q('SELECT 1 FROM drafts WHERE id=?',[$id])->fetchColumn())return true;foreach(['quest_template_addon'=>'ID','quest_offer_reward'=>'ID','quest_request_items'=>'ID','creature_queststarter'=>'quest','creature_questender'=>'quest','quest_poi'=>'QuestID','quest_poi_points'=>'QuestID'] as $t=>$c)if(existsId($t,$c,$id))return true;}
 elseif($kind==='creature'){if(managedCreature($id)||wbOwned($id)||existsId('npc_vendor','entry',$id)||existsId('creature_default_trainer','CreatureId',$id)||existsId('creature_template_model','CreatureID',$id)||existsId('creature_loot_template','Entry',$id)||existsId('creature_text','CreatureID',$id)||existsId('creature_template_addon','entry',$id)||existsId('smart_scripts','entryorguid',$id)||existsId('creature','id',$id)||q("SELECT 1 FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? LIMIT 1",[$id])->fetchColumn())return true;}
 elseif($kind==='item'){if(icOwned($id))return true;}
 elseif((function_exists('deployRead')&&deployRead('object',$id))||goStudioRecord($id)||existsId('gameobject','id',$id)||(function_exists('csPortalDraftReserved')&&csPortalDraftReserved($id)))return true;
 return false;
}
function pkAssign($source,$reserved,$occupied){
 if(!isset($reserved[$source])&&!$occupied($source))return $source;
 for($i=900000;$i<=999999;$i++)if(!isset($reserved[$i])&&!$occupied($i))return $i;
 throw new Exception('Custom ID range exhausted.');
}
function pkMaps($m,$prior=null,$occupied='pkOccupied'){
 $map=$prior['map']??array_fill_keys(CS_PACKAGE_TYPES,[]);$actions=[];
 foreach(CS_PACKAGE_TYPES as $kind){
  $map[$kind]??=[];$used=array_fill_keys(array_values($map[$kind]),true);
  if(array_diff_key($map[$kind],$m['entities'][$kind]))throw new Exception('Package removes existing content; explicit removal is not supported in this preview.');
  foreach($m['entities'][$kind] as $source=>$r){
   if(isset($map[$kind][$source])){$id=$map[$kind][$source];$action='Existing';}
   else{$id=pkAssign($source,$used,fn($n)=>$occupied($kind,$n));$used[$id]=true;$map[$kind][$source]=$id;$action='Create';}
   $actions[]=['kind'=>$kind,'source'=>$source,'local'=>$id,'action'=>$action,'name'=>$kind==='quest'?$r['fields']['LogTitle']:($kind==='object'?$r['name']:$r['fields']['name'].(isset($r['npc'])?' · '.csNpcRoles()[$r['npc']['role']].($r['npc']['items']?' · '.count($r['npc']['items']).' stock items':''):''))];
  }
 }
 return [$map,$actions];
}
function pkPlan($m,$copy=false){
 $records=pkRecords('installed');$prior=$copy?null:($records[$m['uuid']]??null);
 if($prior){
  if($m['revision']<$prior['revision'])throw new Exception('This package is older than the installed revision.');
  if($m['revision']===$prior['revision']){if(pkHash($m)!==$prior['hash'])throw new Exception('Same package revision has different contents. Export a new revision.');return ['unchanged'=>true,'map'=>$prior['map'],'actions'=>[],'prior'=>$prior];}
  // No import can replace a locally changed, removed, or pending entity.
  foreach($prior['map'] as $kind=>$ids)foreach($ids as $source=>$id)if(pkHash(pkRead($kind,$id))!==($prior['baseline'][$kind][$source]??''))throw new Exception("Local $kind #$id changed since import. Review it or import an independent copy.");
 }
 [$map,$actions]=pkMaps($m,$prior);
 foreach($actions as &$a)if($a['action']==='Existing'){
  $old=$prior['manifest']['entities'][$a['kind']][$a['source']]??null;$new=$m['entities'][$a['kind']][$a['source']];
  $a['action']=pkHash($old)===pkHash($new)?'Unchanged':'Update';
  if($a['action']==='Update'&&$a['kind']==='creature'&&(isset($new['npc'])||isset($old['npc'])))throw new Exception('Changed role-managed NPC requires manual review; import an independent copy instead.');
  if($a['action']==='Update'&&$a['kind']==='creature'&&(isset($new['boss'])||isset($new['public_spawns'])||isset($old['boss'])||isset($old['public_spawns'])||q('SELECT 1 FROM acore_world.creature WHERE id=? LIMIT 1',[$a['local']])->fetchColumn()))throw new Exception('Changed spawned creature requires manual review; import an independent copy instead.');
  if($a['action']==='Update'&&$a['kind']==='object')throw new Exception('Changed existing game objects need manual review in this preview. Import a copy instead.');
  if($a['action']==='Update'&&$a['kind']==='item'&&array_diff_assoc(array_intersect_key($old,array_flip(['source','clear_links','extras'])),array_intersect_key($new,array_flip(['source','clear_links','extras']))))throw new Exception('Item source recipe changed; import a copy instead.');
 }unset($a);return ['unchanged'=>false,'map'=>$map,'actions'=>$actions,'prior'=>$prior];
}
function pkPatrolTerrain($pt){
 pkTerrain($pt);$fresh=psPoint($pt['zone'],$pt['u'],$pt['v']);
 foreach(['x','y','z'] as $k)if(abs($fresh[$k]-$pt[$k])>0.05)throw new Exception('Imported waypoint map coordinates do not match local terrain.');
}
function pkTerrain($p){$t=csSceneTerrainPoint($p['zone'],$p['map'],$p['x'],$p['y']);if(abs($t['z']-$p['z'])>0.05||isset($p['area'])&&$p['area']!==$t['area'])throw new Exception('Imported position differs from local terrain. Rescout the original location before importing.');return $t;}
function pkApplyItem($id,$r){
 if(function_exists('wcForget'))wcForget('item',$id);
 $f=$r['fields'];if(!empty($f['displayid'])&&!q('SELECT 1 FROM acore_world.item_template WHERE displayid=? LIMIT 1',[$f['displayid']])->fetchColumn())throw new Exception('Item display missing on destination.');
 $base=pkItemBase($r['source'],$r['clear_links']);if(!empty($base['ScriptName']))throw new Exception('External item script cannot be imported.');
 $base=array_replace($base,$f,['entry'=>$id]);if(!$r['source']&&isset(icColumns()['VerifiedBuild']))$base['VerifiedBuild']=12340;
 q(insertSql('item_template',$base),array_values($base));$actual=icRow($id);if(pkScalarHash(pkItemExtra($actual))!==$r['extras'])throw new Exception('Item schema/defaults differ; import rolled back.');
 q('INSERT INTO audit(message) VALUES (?)',["Created custom item $id from source ".$r['source']]);
}
function pkCreatureModelsReady($models){$catalog=cdCatalog();$col=cdServerDisplayColumn(cdColumns());if(!$col||!preg_match('/^[A-Za-z0-9_]+$/D',$col))throw new Exception('Creature model schema unavailable.');foreach($models as $r){$id=$r['CreatureDisplayID'];if(!isset($catalog[$id])||!q("SELECT 1 FROM acore_world.creature_model_info WHERE `$col`=? LIMIT 1",[$id])->fetchColumn())throw new Exception("Creature display #$id missing on destination.");}}
function pkApplyCreature($id,$r,$update,$packageQuests){
 pkCreatureModelsReady($r['models']);$rules=wbAiRows($r['abilities']);$loot=wbLootRows($r['loot']);$fields=$r['fields'];
 if($update){
  if(csNpcStationary($id)||isset($r['npc']))throw new Exception('Role-managed NPC updates require manual review. Import an independent copy.');
  csNpcGuard($id,csNpcDefault());
  // Scene-owned and spawned templates are immutable in this first preview.
  $owner=csSceneOwner($id);if(($owner&&$owner['status']==='published')||q('SELECT 1 FROM acore_world.creature WHERE id=? LIMIT 1',[$id])->fetchColumn())throw new Exception("Creature #$id is already spawned; review its changes manually or import a copy.");
  foreach(creatureQuestRefs($id) as $ref)if(!preg_match('/^Studio quest ([0-9]+)$/D',$ref,$m)||!in_array((int)$m[1],$packageQuests,true))throw new Exception('Creature is referenced outside this package.');
  foreach(q("SELECT payload FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=?",[$id])->fetchAll(PDO::FETCH_COLUMN) as $raw)if(!in_array((int)json_decode($raw,true)['quest'],$packageQuests,true))throw new Exception('Creature has an unrelated placement.');
  $oldAi=csAiRead($id);$oldLoot=csLootRead($id);wbAiGuard($id,0,$oldAi);wbLootGuard($id,$oldLoot,true);
  q('INSERT INTO audit(message) VALUES (?)',["Package creature update $id: ".pkJson(creatureSnapshot($id))]);
  $set=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($fields)));q("UPDATE acore_world.creature_template SET $set WHERE entry=?",[...array_values($fields),$id]);
  q('DELETE FROM acore_world.creature_template_model WHERE CreatureID=?',[$id]);
 }else{
  if(function_exists('wcForget'))wcForget(isset($r['boss'])?'boss':'creature',$id);
  $oldAi=[];$oldLoot=[];$npc=isset($r['npc'])?csNpcDefinition($r['npc']):csNpcDefault();csNpcGuard($id,csNpcDefault());$row=['entry'=>$id,'npcflag'=>csNpcFlag($npc),'AIName'=>'','ScriptName'=>'','lootid'=>0,'VerifiedBuild'=>12340]+$fields;
  q(insertSql('creature_template',$row),array_values($row));
 }
 foreach($r['models'] as $model){$model=['CreatureID'=>$id]+$model;q(insertSql('creature_template_model',$model),array_values($model));}
 wbLootApply($id,$loot,$oldLoot,$update);csLootWrite($id,$loot);csAiWrite($id,$rules,wbAiApply($id,0,$rules,$oldAi));
 if(!$update){
 if(isset($r['npc']))csNpcApply($id,csNpcDefault(),$npc);
 if(isset($r['boss'])){$p=$r['boss'];pkTerrain($p);foreach($p['movement']['points'] as $pt)pkPatrolTerrain($pt);$spawn=['id'=>$id,'map'=>$p['map'],'spawnMask'=>1,'phaseMask'=>1,'position_x'=>$p['x'],'position_y'=>$p['y'],'position_z'=>$p['z'],'orientation'=>$p['orientation'],'spawntimesecs'=>$p['respawn'],'Comment'=>'World Boss Manager '.$id];q(insertSql('creature',$spawn),array_values($spawn));$guid=$GLOBALS['db']->lastInsertId();$p=wbPatrolApply($guid,$p);$p+=['base'=>$id,'combat'=>$fields+['scale'=>$r['models'][0]['DisplayScale']],'mode'=>'permanent','start'=>946684800,'end'=>2145916800,'interval'=>1440,'duration'=>60,'announce'=>0,'loot'=>$loot,'abilities'=>$rules,'ai_hash'=>csAiRead($id)['ai_hash']??null];q('INSERT INTO world_bosses(id,guid,payload) VALUES (?,?,?)',[$id,$guid,pkJson($p)]);}
 else{q('INSERT INTO audit(message) VALUES (?)',["Created custom creature $id from appearance 0"]);foreach($r['public_spawns']??[] as $p){if(empty($p['gps_manual'])){pkTerrain($p);foreach($p['movement']['points']??[] as $pt)pkPatrolTerrain($pt);}elseif(isset($p['movement']))wbGpsMovement($p['movement'],$p);$p+=['entry'=>$id,'quest'=>0];q('INSERT INTO placement_drafts(payload) VALUES (?)',[pkJson($p)]);$pid=$GLOBALS['db']->lastInsertId();$guid=psInsertPublicSpawn($id,$pid,$p);if(isset($p['movement']))$p=wbPatrolApply($guid,$p,[],false,true);q('UPDATE placement_drafts SET guid=?,payload=? WHERE id=?',[$guid,pkJson($p),$pid]);}}
 }
}
function pkApplyObject($id,$r){
 if(!q('SELECT 1 FROM acore_world.gameobject_template WHERE displayId=? AND type=10 LIMIT 1',[$r['display']])->fetchColumn())throw new Exception('Quest object display missing.');
 $terrain=pkTerrain($r);$t=goStudioTemplate($id,10,$r['display'],$r['name'],$r['size'],$r['quest']);q(insertSql('gameobject_template',$t),array_values($t));
 $guid=num((int)q('SELECT guid FROM acore_world.gameobject ORDER BY guid DESC LIMIT 1 FOR UPDATE')->fetchColumn()+1,1,4294967295);$o=$r['orientation'];
 $sp=['guid'=>$guid,'id'=>$id,'spawnMask'=>1,'phaseMask'=>1,'spawntimesecs'=>300,'animprogress'=>255,'state'=>1,'VerifiedBuild'=>12340,'map'=>$r['map'],'zoneId'=>$r['zone'],'areaId'=>$terrain['area'],'position_x'=>$r['x'],'position_y'=>$r['y'],'position_z'=>$r['z'],'orientation'=>$o,'rotation0'=>0,'rotation1'=>0,'rotation2'=>sin($o/2),'rotation3'=>cos($o/2)];
 q(insertSql('gameobject',$sp),array_values($sp));goStudioLog($id,['type'=>10,'quest'=>$r['quest'],'name'=>$r['name'],'guid'=>$guid,'snapshot'=>goStudioSnapshot($id,$guid,10)]);
}
function pkApply($m,$plan,$copy=false){
 global $db;
 if(!$db->inTransaction()||($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and back up Studio and world databases before importing dependency templates.');
 if($plan['unchanged'])return;
 $map=$plan['map'];$prior=$plan['prior'];$pm=$prior['placements']??[];$actions=[];
 foreach($plan['actions'] as $a)$actions[$a['kind']][$a['source']]=$a['action'];
 // New dependencies are installed first; quests are drafts, encounter GUIDs
 // and phases are deliberately left for the normal quest publisher.
 $stagedItems=[];
 foreach($m['entities']['item'] as $src=>$r){
  $id=$map['item'][$src];$local=pkTransform('item',$r,$map);
  if($actions['item'][$src]==='Create')pkApplyItem($id,$local);
  elseif($actions['item'][$src]==='Update'){
   $old=icRow($id);$f=$local['fields'];if(!q('SELECT 1 FROM acore_world.item_template WHERE displayid=? LIMIT 1',[$f['displayid']])->fetchColumn())throw new Exception('Item display missing.');
   revWrite('item',$id,['base'=>$old,'changes'=>$f]);$stagedItems[$src]=$local;
  }
 }
 foreach($m['entities']['creature'] as $src=>$r)if(in_array($actions['creature'][$src],['Create','Update'],true))pkApplyCreature($map['creature'][$src],pkTransform('creature',$r,$map),$actions['creature'][$src]==='Update',array_values($map['quest']));
 foreach($m['entities']['quest'] as $src=>$r)if($actions['quest'][$src]==='Create'){if(function_exists('wcForget'))wcForget('quest',$map['quest'][$src]);q('INSERT INTO drafts(id,payload) VALUES (?,?)',[$map['quest'][$src],pkJson(pkRemapQuest($r['fields'],$map))]);}
 foreach($m['entities']['object'] as $src=>$r)if($actions['object'][$src]==='Create')pkApplyObject($map['object'][$src],pkTransform('object',$r,$map));
 $batch=[];$staged=[];
 foreach($m['entities']['quest'] as $src=>$r){
  $id=$map['quest'][$src];$row=q('SELECT status,payload FROM drafts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);$old=json_decode($row['payload'],true,64,JSON_THROW_ON_ERROR);$pub=$row['status']==='published';$pm[$src]??=[];if($actions['quest'][$src]==='Unchanged'){$batch[$id]=$old;continue;}
  if(array_diff_key($pm[$src],$r['placements']))throw new Exception('Removing placements from an existing package requires manual review.');
  foreach($r['placements'] as $pid=>$p){
   $p['quest']=$id;$p['entry']=pkMapGet($map,'creature',$p['entry']);$p=pkPlacement($p);
   if(!isset($pm[$src][$pid])){
    if($pub)throw new Exception('Add actors to published scenes using Location & Actors in this preview.');
    pkTerrain($p);q('INSERT INTO placement_drafts(payload) VALUES (?)',[pkJson($p)]);$pm[$src][$pid]=num($db->lastInsertId(),1,4294967295);
   }elseif(!$pub&&$actions['quest'][$src]==='Update'){
    pkTerrain($p);q('UPDATE placement_drafts SET payload=? WHERE id=? AND guid IS NULL',[pkJson($p),$pm[$src][$pid]]);
   }
  }
  $local=pkTransform('quest',$r,$map,$pm[$src]);$d=$local['fields'];
  foreach(['starter','ender'] as $role){
   $npc=$d[$role];$f=q('SELECT npcflag FROM acore_world.creature_template WHERE entry=?',[$npc])->fetchColumn();
   if($f===false)throw new Exception('NPC missing from destination.');
   if(pkCustom($npc)){$d['enable_'.$role]=$npc;}
   else{$d['enable_'.$role]=((int)($old['enable_'.$role]??0)===$npc&&$actions['quest'][$src]!=='Create')?$npc:0;}
  }
  $local['fields']=$d;
  if(isset($local['markers']))$d['_poi']=$local['markers'];
  if(isset($local['collections'])){ccTerrainValidate($local['collections']);$d['_collections']=$local['collections'];}
  if($local['scene']!==null){$d['_scene_requested']=true;$d['_scene']=$local['scene'];}
  if($pub){
   if($actions['quest'][$src]==='Unchanged'){$batch[$id]=$old;continue;}
   if(csEncounters($id)&&!csSceneMeta($old))throw new Exception('Published combat encounter package revisions are not supported. Edit Map Markers directly for a marker-only update.');
   if((bool)csSceneMeta($old)!==(bool)$local['scene'])throw new Exception('Published scene mode cannot change.');
   $d=array_replace($old,$d);if(!isset($local['markers']))unset($d['_poi']);if(!isset($local['collections']))unset($d['_collections']);$moves=[];
   foreach(csEncounters($id) as $pr){$before=pkPlacement(json_decode($pr['payload'],true));$after=$local['placements'][$pr['id']]??throw new Exception('Published placement missing.');
    foreach(['entry','quest','map','zone','respawn'] as $k)if($before[$k]!==$after[$k])throw new Exception('Published actor identity, zone or respawn cannot change.');
    if(pkHash($before)!==pkHash($after)){pkTerrain($after);$moves[$pr['id']]=array_intersect_key($after,array_flip(['x','y','z','area','orientation']));}
   }
   if($moves)$d['_scene_moves']=$moves;
   if(csSceneMeta($old)){
    $actors=csSceneActors(csScenePendingRows(csEncounters($id),$d));$d['_scene']=csSceneNormalize($d['_scene'],$actors);csSceneAdvancedVerify($d['_scene'],$actors);
    csSceneValidateRevisionQuest($id,$old,$d,$actors);
   }
   $staged[$src]=$local;csSceneStoreRevision($id,$old,$d);
  }else{
   if($local['scene']!==null){$actors=csSceneActors(csEncounters($id));$d['_scene']=csSceneNormalize($d['_scene'],$actors);csSceneAdvancedVerify($d['_scene'],$actors);csSceneAdvancedQuestContract($d,$d['_scene']);}
   q('UPDATE drafts SET payload=? WHERE id=? AND status=\'draft\'',[pkJson($d),$id]);
  }
  $batch[$id]=$d;
 }
 foreach($batch as $id=>$d){validate($d,$id,$batch);if(csSceneMeta($d)&&!existsId('quest_template','ID',$id)){csSceneQuestRules($d);csSceneCheckActors($id,csSceneActors(csEncounters($id)),$d);}}
 $baseline=[];foreach($map as $kind=>$ids)foreach($ids as $src=>$id)$baseline[$kind][$src]=($actions[$kind][$src]==='Unchanged'&&isset($prior['baseline'][$kind][$src]))?$prior['baseline'][$kind][$src]:pkHash($kind==='quest'&&isset($staged[$src])?$staged[$src]:($kind==='item'&&isset($stagedItems[$src])?$stagedItems[$src]:pkRead($kind,$id)));
 $uuid=$copy?pkUuid():$m['uuid'];if($copy)$m['uuid']=$uuid;
 if(str_ends_with($m['format'],'/3'))q('INSERT INTO audit(message) VALUES (?)',['CS PATROL package format 3 installed']);
 if(str_ends_with($m['format'],'/4')||str_ends_with($m['format'],'/5')||str_ends_with($m['format'],'/6'))q('INSERT INTO audit(message) VALUES (?)',['CS POI package format 4 installed']);
 if(str_ends_with($m['format'],'/5'))q('INSERT INTO audit(message) VALUES (?)',['CS COLLECTION package format 5 installed']);
 if(str_ends_with($m['format'],'/6'))q('INSERT INTO audit(message) VALUES (?)',['CS COLLECTION package format 6 installed']);
 pkLog('installed',$uuid,['revision'=>$m['revision'],'hash'=>pkHash($m),'manifest'=>$m,'map'=>$map,'placements'=>$pm,'baseline'=>$baseline,'root_local'=>$map[pkRootKind($m)][$m['root']]]);
 return $uuid;
}
function pkExport($root,$name,$author,$description,$fork=false,$rootKind='quest'){
 $root=num($root,900000,999999);[$entities,$stock]=pkCollect($root,$rootKind);$prior=null;$uuid=null;
 if(!$fork){
  foreach(['exported','installed'] as $kind)foreach(pkRecords($kind) as $key=>$rec)if((int)$rec['root_local']===$root&&pkRootKind($rec['manifest'])===$rootKind&&in_array($rec['manifest']['format'],['creation-studio-'.$rootKind.'/2','creation-studio-'.$rootKind.'/3','creation-studio-quest/4','creation-studio-quest/5','creation-studio-quest/6','creation-studio-'.$rootKind.'/7','creation-studio-'.$rootKind.'/8'],true)&&empty($rec['manifest']['entities']['item'])){$prior=$rec;$uuid=$key;break 2;}
 }
 $uuid??=pkUuid();$map=$prior['map']??array_fill_keys(CS_PACKAGE_TYPES,[]);$reverse=[];
 foreach(CS_PACKAGE_TYPES as $kind){
  $map[$kind]??=[];$reverse[$kind]=array_flip($map[$kind]);$used=array_fill_keys(array_keys($map[$kind]),true);
  foreach($entities[$kind] as $local=>$r)if(!isset($reverse[$kind][$local])){$portable=pkAssign($local,$used,fn($n)=>false);$used[$portable]=true;$map[$kind][$portable]=$local;$reverse[$kind][$local]=$portable;}
 }
 $pm=$prior['placements']??[];$portable=array_fill_keys(CS_PACKAGE_TYPES,[]);
 foreach($entities as $kind=>$rs)foreach($rs as $id=>$r){$key=$reverse[$kind][$id];$rp=null;
  if($kind==='quest'){
   $pm[$key]??=[];$rp=array_flip($pm[$key]);$used=array_fill_keys(array_keys($pm[$key]),true);
   foreach($r['placements'] as $pid=>$p)if(!isset($rp[$pid])){$n=$pid;while(isset($used[$n]))$n++;$used[$n]=true;$rp[$pid]=$n;$pm[$key][$n]=$pid;}
  }
  $portable[$kind][$key]=pkTransform($kind,$r,$reverse,$rp);
  if($kind==='quest'&&!empty($portable[$kind][$key]['collections']))
   $portable[$kind][$key]['collections']=array_map('ccExplicitRecipe',$portable[$kind][$key]['collections']);
 }
 // New patrol recipes require /3 so older importers cannot silently drop movement.
 $format=2;
 foreach($portable['creature'] as $c){
  if(isset($c['boss']['movement']['pattern']))$format=3;
  foreach($c['public_spawns']??[] as $sp)if(isset($sp['movement']))$format=3;
 }
 if($rootKind==='quest'){foreach($portable['quest'] as $quest)if(!empty($quest['markers']))$format=4;if(($prior['manifest']['format']??'')==='creation-studio-quest/4')$format=4;foreach($portable['quest'] as $quest)if(!empty($quest['collections']))$format=6;if(in_array(($prior['manifest']['format']??''),['creation-studio-quest/5','creation-studio-quest/6'],true))$format=6;}
 // GPS-only combat spawns also need /7, even without a service role.
 foreach($portable['creature'] as $c){
  if(isset($c['npc']))$format=max($format,7);
  foreach($c['public_spawns']??[] as $sp)if(!empty($sp['gps_manual']))$format=max($format,isset($sp['movement'])?8:7);
 }
 if(str_ends_with($prior['manifest']['format']??'','/7'))$format=max($format,7);
 if(str_ends_with($prior['manifest']['format']??'','/8'))$format=8;
 $m=['format'=>'creation-studio-'.$rootKind.'/'.$format,'uuid'=>$uuid,'revision'=>($prior['revision']??0)+1,'name'=>pkText($name,100,true),'author'=>pkText($author,100,true),'description'=>pkText($description,2000),'root'=>$reverse[$rootKind][$root],'entities'=>$portable,'stock'=>$stock];
 $m=pkManifest($m);$same=$m;$same['revision']=$prior['revision']??0;
 if($prior&&pkHash($same)===($prior['hash']??''))$m=$same;
 if(str_ends_with($m['format'],'/3'))q('INSERT INTO audit(message) VALUES (?)',['CS PATROL package format 3 exported']);
 if(str_ends_with($m['format'],'/4')||str_ends_with($m['format'],'/5')||str_ends_with($m['format'],'/6'))q('INSERT INTO audit(message) VALUES (?)',['CS POI package format 4 exported']);
 if(str_ends_with($m['format'],'/5'))q('INSERT INTO audit(message) VALUES (?)',['CS COLLECTION package format 5 exported']);
 if(str_ends_with($m['format'],'/6'))q('INSERT INTO audit(message) VALUES (?)',['CS COLLECTION package format 6 exported']);
 pkLog('exported',$uuid,['revision'=>$m['revision'],'hash'=>pkHash($m),'manifest'=>$m,'map'=>$map,'placements'=>$pm,'root_local'=>$root]);
 return $m;
}
function pkTransaction($fn){
 global $db;
 if((int)q("SELECT GET_LOCK('creation_studio_quest_package_v1',10)")->fetchColumn()!==1)throw new Exception('Another package operation is in progress.');
 try{$db->beginTransaction();if(function_exists('wcLock'))wcLock();$r=$fn();$db->commit();return $r;}
 catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 finally{q("SELECT RELEASE_LOCK('creation_studio_quest_package_v1')");}
}
function pkNpcReview($m){
 foreach($m['entities']['creature'] as $r){if(isset($r['npc'])&&csNpcService($r['npc']))return true;foreach($r['public_spawns']??[] as $sp)if(!empty($sp['gps_manual']))return true;}return false;
}
function pkAction($action){
 if($action==='pk_export'){
  $m=pkTransaction(fn()=>pkExport($_POST['root']??0,$_POST['package_name']??'',$_POST['author']??'',$_POST['description']??'',($_POST['fork']??'')==='1',($_POST['root_kind']??'quest')==='creature'?'creature':'quest'));
  header('Content-Type: application/json');header('Cache-Control: no-store');header('Content-Disposition: attachment; filename="'.pkRootKind($m).'-'.$m['root'].'-'.$m['uuid'].'-r'.$m['revision'].'.csquest"');echo pkJson($m);exit;
 }
 if($action==='pk_preview'){
  unset($_SESSION['package_preview']);$f=$_FILES['package']??null;
  if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']>CS_PACKAGE_BYTES)throw new Exception('Select a .csquest file no larger than 2 MiB.');
  $raw=file_get_contents($f['tmp_name'],false,null,0,CS_PACKAGE_BYTES+1);if($raw===false||strlen($raw)>CS_PACKAGE_BYTES)throw new Exception('Package too large.');
  $copy=($_POST['copy']??'')==='1';[$m,$plan]=pkTransaction(function()use($raw,$copy){$m=pkManifest(json_decode($raw,true,64,JSON_THROW_ON_ERROR));return [$m,pkPlan($m,$copy)];});
  $_SESSION['package_preview']=['manifest'=>$m,'copy'=>$copy,'plan'=>pkHash([$plan['map'],$plan['actions'],$plan['prior']['hash']??null]),'actions'=>$plan['actions'],'unchanged'=>$plan['unchanged'],'expires'=>time()+900];
  return;
 }
 if($action==='pk_cancel'){unset($_SESSION['package_preview']);return;}
 if(in_array($action,['pk_deploy','pk_discard_staged','pk_recheck'],true)){
  $id=num($_POST['deploy_id']??0,900000,999999);
  if($action==='pk_deploy'&&($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and take world and Studio backups.');
  pkTransaction(function()use($id,$action){
   $p=deployRequire('package',$id);
   if($action==='pk_discard_staged'){deployWrite('package',$id,null);return;}
   $m=pkManifest($p['manifest']);$plan=pkPlan($m,$p['copy']);$hash=pkHash([$plan['map'],$plan['actions'],$plan['prior']['hash']??null]);
   if($action==='pk_recheck'){$p['plan']=$hash;$p['actions']=$plan['actions'];deployWrite('package',$id,$p);return;}
   if(!hash_equals($p['plan'],$hash))throw new Exception('Package conflicts changed. Recheck the staged package and review the updated dependency mapping.');
   pkApply($m,$plan,$p['copy']);deployWrite('package',$id,null);
  });
  $_SESSION['package_notice']=$action==='pk_deploy'?'Dependencies installed. Review and publish quest drafts before restarting worldserver.':($action==='pk_recheck'?'Mapping refreshed. Review the proposed changes before installing.':'Staged package discarded.');return;
 }
 if($action!=='pk_import')throw new Exception('Unknown package operation.');
 $p=$_SESSION['package_preview']??null;if(!$p||$p['expires']<time())throw new Exception('Package preview expired. Open the file again.');
 if(pkNpcReview($p['manifest'])&&($_POST['npc_package_ack']??'')!=='1')throw new Exception('Review native NPC access and the exact GPS locations before importing.');
 if(($_POST['package_ack']??'')!=='1')throw new Exception('Confirm reviewed dependency template installation.');
 pkTransaction(function()use($p){$m=pkManifest($p['manifest']);$plan=pkPlan($m,$p['copy']);if(!hash_equals($p['plan'],pkHash([$plan['map'],$plan['actions'],$plan['prior']['hash']??null])))throw new Exception('Package conflicts changed. Preview the file again.');$id=deployNext('package');unset($p['expires']);$p['name']=$m['name']??('Package '.$m['root']);deployWrite('package',$id,$p);});
 unset($_SESSION['package_preview']);$_SESSION['package_notice']='Package staged without world changes. Install reviewed dependencies from Deployment Center during maintenance.';
}
function pkView($all){
 $tab=$_GET['pk_tab']??'export';if(!in_array($tab,['export','import','installed'],true))$tab='export';
 ?><div class="top"><div><h1>Quest Package Manager</h1><p class="muted">Share original quests and connected storylines as data-only .csquest packages. <a class="cs-action cs-action-primary" href="?view=deployment">Review staged imports in Deployment Center →</a></p></div></div>
 <?php if(isset($_SESSION['package_notice'])):?><p class="panel" role="status"><?=h($_SESSION['package_notice'])?></p><?php unset($_SESSION['package_notice']);endif;?>
 <div class="panel"><nav class="tabs" aria-label="Quest package tasks"><?php foreach(['export'=>'Export','import'=>'Import','installed'=>'Installed packages'] as $k=>$label):?><a href="?view=packages&amp;pk_tab=<?=$k?>" style="padding:12px 16px;<?=$tab===$k?'border-bottom:2px solid #e6b96e;color:#f4c77c':''?>" <?=$tab===$k?'aria-current="page"':''?>><?=h($label)?></a><?php endforeach;?></nav>
 <?php if($tab==='export'):?><h2 class="cs-section-title" data-art="quest">Export quest or connected chain</h2><p class="muted">Includes linked Studio quests, their actors, encounter placement, scenes, rewards and supported creature/object dependencies. Items are references only and must already exist on the destination. Existing client assets are referenced, not bundled. Publish or discard pending revisions first.</p>
 <form method="post"><?php token();?><div class="grid"><label class="wide">Starting quest<select name="root" required><?php foreach($all as $r):$d=json_decode($r['payload'],true);?><option value="<?=h($r['id'])?>"><?=h($r['id'].' — '.($d['LogTitle']??'Untitled'))?></option><?php endforeach;?></select></label><label>Package name<input name="package_name" required maxlength="100"></label><label>Author<input name="author" required maxlength="100"></label><label class="wide">Description<textarea name="description" maxlength="2000"></textarea></label></div><label><input type="checkbox" style="width:auto" name="fork" value="1"> Export as an independent package with a new identity</label><button class="primary" name="action" value="pk_export" <?=!$all?'disabled':''?>>Export .csquest</button></form>
 <hr><h2 class="cs-section-title" data-art="creature" id="creature-export">Export creature or permanent world boss</h2><form method="post"><?php token();?><input type="hidden" name="root_kind" value="creature"><label>Creature<select name="root" required><?php foreach(q('SELECT entry,name FROM acore_world.creature_template WHERE entry BETWEEN 900000 AND 999999 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) as $c):if(!managedCreature($c['entry'])&&!wbOwned($c['entry']))continue;?><option value="<?=h($c['entry'])?>"><?=h($c['entry'].' — '.$c['name'])?></option><?php endforeach;?></select></label><label>Package name<input name="package_name" required maxlength="100"></label><label>Author<input name="author" required maxlength="100"></label><label>Description<textarea name="description" maxlength="2000"></textarea></label><button class="primary" name="action" value="pk_export">Export creature .csquest</button></form>
 <?php elseif($tab==='import'): $p=$_SESSION['package_preview']??null;if($p&&$p['expires']<time())$p=null;?>
 <h2 class="cs-section-title" data-art="reference">Import quest package</h2><form method="post" enctype="multipart/form-data"><?php token();?><label>Package file<input type="file" name="package" accept=".csquest,application/json" required></label><label><input type="checkbox" style="width:auto" name="copy" value="1"> Import as an independent copy (new IDs)</label><button class="primary" name="action" value="pk_preview">Inspect package</button></form>
 <?php if($p):$m=$p['manifest'];?><hr style="border:0;border-top:1px solid #39465a;margin:24px 0"><h2><?=h($m['name'])?></h2><p class="muted"><?=h($m['author'])?> · revision <?=h($m['revision'])?></p><p><?=h($m['description'])?></p>
 <?php if($p['unchanged']):?><p>This exact package revision is already installed. No changes will be made.</p><?php else:?><table><thead><tr><th>Content</th><th>Package ID</th><th>Local ID</th><th>Action</th></tr></thead><tbody><?php foreach($p['actions'] as $a):?><tr><td><?=h(ucfirst($a['kind']).' · '.$a['name'])?></td><td><?=h($a['source'])?></td><td><?=h($a['local'])?></td><td><?=h($a['action'])?></td></tr><?php endforeach;?></tbody></table><p class="muted" style="margin-top:16px">Existing catalog dependencies checked. Creature and item templates, and quest interaction objects, are installed transactionally while worldserver is stopped. Quest drafts and pending revisions are reviewed separately; quest actor spawns and phases are generated on publication.</p>
 <form method="post"><?php token();?><label><input style="width:auto" type="checkbox" name="package_ack" value="1" required> I reviewed the proposed dependency mapping</label><?php if(pkNpcReview($_SESSION['package_preview']['manifest'])):?><p class="error">This package includes public NPC services or manually scouted GPS positions. These services are not restricted to GM accounts. Exact GPS elevations are not collision-validated on the destination.</p><label><input type="checkbox" name="npc_package_ack" value="1" required> I reviewed the NPC roles and GPS locations.</label><?php endif;?><button class="primary" name="action" value="pk_import">Stage package</button></form><?php endif;?>
 <form method="post" style="margin-top:12px"><?php token();?><button name="action" value="pk_cancel">Clear preview</button></form><?php endif;?>
 <?php else:?><h2>Installed packages</h2><?php $records=pkRecords('installed');if(!$records):?><p class="muted">No quest packages installed.</p><?php else:?><table><thead><tr><th>Package</th><th>Revision</th><th>Quests</th><th>Creatures</th><th>Items / objects</th></tr></thead><tbody><?php foreach($records as $uuid=>$r):?><tr><td><strong><?=h($r['manifest']['name'])?></strong><br><small><?=h($r['manifest']['author'])?></small></td><td><?=h($r['revision'])?></td><td><?php foreach($r['map']['quest'] as $id):?><a href="?edit=<?=h($id)?>">#<?=h($id)?></a> <?php endforeach;?></td><td><?=count($r['map']['creature'])?></td><td><?=count($r['map']['item'])?> / <?=count($r['map']['object'])?></td></tr><?php endforeach;?></tbody></table><?php endif;?><p class="muted">Individual content remains manageable through the existing Studio dashboards. Whole-package removal and automatic updates of active/spawned creatures are reserved for a later test build.</p><?php endif;?>
 </div><?php
}
