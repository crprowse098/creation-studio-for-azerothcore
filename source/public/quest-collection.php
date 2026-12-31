<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only.
if(!function_exists('q')){http_response_code(403);exit;}
const CS_COLLECTION_FEATURE=1;
const CS_COLLECTION_LOCK_FEATURE=1;
// Native interaction profile verified in Test 3 on the managed realm.
// Deliberately do not inherit profession/key requirements or trap/quest/loot links.
const CS_COLLECTION_OPEN_LOCK=43;
const CS_COLLECTION_MAX_SPAWNS=500; // infrastructure guard, independent of required item count
function ccContains($poly,$x,$y){
    $inside=false;$n=count($poly);
    for($i=0,$j=$n-1;$i<$n;$j=$i++){
        $a=$poly[$j];$b=$poly[$i];
        $cross=($x-$a['x'])*($b['y']-$a['y'])-($y-$a['y'])*($b['x']-$a['x']);
        if(abs($cross)<1e-7&&$x>=min($a['x'],$b['x'])&&$x<=max($a['x'],$b['x'])&&$y>=min($a['y'],$b['y'])&&$y<=max($a['y'],$b['y']))return true;
        if(($a['y']>$y)!==($b['y']>$y)&&$x<($b['x']-$a['x'])*($y-$a['y'])/($b['y']-$a['y'])+$a['x'])$inside=!$inside;
    }
    return $inside;
}
function ccFloat($v,$min,$max){
    if(!is_numeric($v)||!is_finite((float)$v)||$v<$min||$v>$max)throw new Exception('Invalid collectible position or orientation.');
    return round((float)$v,5);
}
function ccMarkers($collections,$zones){
    $out=[];
    foreach($collections as $c)foreach($c['fields'] as $f){
        $z=$zones[$f['zone']]??throw new Exception('Collection zone unavailable.');
        $out[]=['objective'=>$c['slot']+3,'zone'=>$f['zone'],'map'=>(int)$z['map_id'],'world_map_area'=>(int)$z['record_id'],'points'=>$f['polygon']];
    }
    return $out;
}
function ccAssertOpenProfile(){
    if(!q('SELECT 1 FROM acore_world.gameobject_template WHERE entry<900000 AND type=3 AND Data0=? AND Data3=1 LIMIT 1',[CS_COLLECTION_OPEN_LOCK])->fetchColumn())
        throw new Exception('The standard collection interaction profile (Lock 43) is absent from this realm. Ask the realm administrator to check the stock game object data.');
}
function ccSourceForDisplay($display){
    $v=q('SELECT entry FROM acore_world.gameobject_template WHERE entry<900000 AND type=3 AND displayId=? ORDER BY (Data0=43 AND Data3=1) DESC,entry LIMIT 1',[$display])->fetchColumn();
    if($v===false)throw new Exception('Stock collectible appearance missing. Choose another appearance.');
    return (int)$v;
}
function ccExplicitRecipe($c){
    if(!isset($c['source']))$c['source']=ccSourceForDisplay($c['display']);
    $c['lock']=CS_COLLECTION_OPEN_LOCK;
    return $c;
}
function ccNormalize($raw,$d,$zones=null,$catalog=true){
    if(!is_array($raw)||!array_is_list($raw)||count($raw)>6)throw new Exception('Invalid collection objective list.');
    if(!$raw)return [];
    if($catalog)ccAssertOpenProfile();
    $zones??=csPoiZones();$out=[];$slots=[];$items=[];$total=0;$fields=0;$positions=[];
    foreach($raw as $c){
        $explicit=is_array($c)&&(array_key_exists('source',$c)||array_key_exists('lock',$c));
        csPoiExactKeys($c,array_merge(['slot','item','display','name','respawn','fields'],$explicit?['source','lock']:[]));
        $slot=num($c['slot'],1,6);$item=num($c['item'],1,2147483647);
        if(isset($slots[$slot])||isset($items[$item])||(int)($d['RequiredItemId'.$slot]??0)!==$item||empty($d['RequiredItemCount'.$slot]))throw new Exception('Collection item must match a unique active Collect Item objective. Edit or remove its fields first.');
        // Duplicate item objectives have ambiguous native item-eligibility semantics.
        for($i=1;$i<=6;$i++)if($i!==$slot&&(int)($d['RequiredItemId'.$i]??0)===$item&&!empty($d['RequiredItemCount'.$i]))throw new Exception('Use this collection item in only one objective of the quest.');
        $slots[$slot]=true;$items[$item]=true;
        $display=num($c['display'],1,2147483647);
        $name=goStudioCheckText($c['name'],100,'collection object name');
        if($explicit){
            $source=num($c['source'],1,899999);
            if(num($c['lock'],1,2147483647)!==CS_COLLECTION_OPEN_LOCK)throw new Exception('Unsupported collection lock. Only the verified standard interaction profile is supported.');
            if($catalog&&!q('SELECT 1 FROM acore_world.gameobject_template WHERE entry=? AND type=3 AND displayId=? LIMIT 1',[$source,$display])->fetchColumn())throw new Exception('Collection appearance source differs on this realm. Choose a valid stock collectible.');
        }elseif($catalog)ccSourceForDisplay($display); // Test 3 legacy recipe: keep its shape and package identity.
        if($catalog&&!existsId('item_template','entry',$item))throw new Exception('Collection item missing. Install the item separately before importing or publishing.');
        $respawn=num($c['respawn'],1,604800);
        if(!is_array($c['fields'])||!array_is_list($c['fields'])||!count($c['fields']))throw new Exception('Draw at least one collection field.');
        $fs=[];$count=0;
        foreach($c['fields'] as $f){
            csPoiExactKeys($f,['name','zone','polygon','spawns']);
            if(++$fields>CS_POI_MAX)throw new Exception('The quest supports at most 16 native map markers, including collection fields.');
            $zone=num($f['zone'],1,65535);$z=$zones[$zone]??throw new Exception('Collection zone unavailable.');
            if(!in_array((int)$z['map_id'],[0,1,530,571],true))throw new Exception('Choose an outdoor continent.');
            $m=csPoiNormalize([['objective'=>$slot+3,'zone'=>$zone,'map'=>(int)$z['map_id'],'world_map_area'=>(int)$z['record_id'],'points'=>$f['polygon']]],$d,$zones)[0];
            $poly=$m['points'];if(count($poly)<3)throw new Exception('Draw a closed field with at least three corners.');
            if(!is_array($f['spawns'])||!array_is_list($f['spawns'])||!count($f['spawns']))throw new Exception('Place at least one object inside each collection field.');
            $sp=[];
            foreach($f['spawns'] as $p){
                csPoiExactKeys($p,['x','y','orientation','respawn']);
                if(++$total>CS_COLLECTION_MAX_SPAWNS)throw new Exception('Test build safety limit: 500 placements per quest, independent of required quantity.');
                $x=ccFloat($p['x'],-20000,20000);$y=ccFloat($p['y'],-20000,20000);
                if(!ccContains($poly,$x,$y))throw new Exception('A collectible is outside its collection field.');
                $key=$z['map_id'].':'.$x.':'.$y;if(isset($positions[$key]))throw new Exception('Duplicate collection object location. Move overlapping objects apart.');$positions[$key]=true;
                $sp[]=['x'=>$x,'y'=>$y,'orientation'=>min(2*M_PI,ccFloat($p['orientation'],0,2*M_PI+0.00001)),'respawn'=>num($p['respawn'],0,604800)];$count++;
            }
            $fs[]=['name'=>goStudioCheckText($f['name'],80,'field name'),'zone'=>$zone,'polygon'=>$poly,'spawns'=>$sp];
        }
        $recipe=['slot'=>$slot,'item'=>$item,'display'=>$display,'name'=>$name,'respawn'=>$respawn,'fields'=>$fs];
        if($explicit){$recipe['source']=$source;$recipe['lock']=CS_COLLECTION_OPEN_LOCK;}
        $out[]=$recipe;
    }
    usort($out,fn($a,$b)=>$a['slot']<=>$b['slot']);return $out;
}
function ccStripMarkers($markers,$generated){
    foreach($generated as $g){
        $found=false;
        foreach($markers as $i=>$m)if($m==$g){unset($markers[$i]);$found=true;break;}
        if(!$found)throw new Exception('Collection search polygons are managed in Collection Fields. Restore them there before publishing.');
    }
    return array_values($markers);
}
function ccCheck($d,$zones=null,$catalog=true){
    if(!isset($d['_collections'])||$d['_collections']===[])return [];
    $zones??=csPoiZones();$c=ccNormalize($d['_collections'],$d,$zones,$catalog);
    ccStripMarkers($d['_poi']??[],ccMarkers($c,$zones));return $c;
}
function ccPrepare($d,$raw){
    $zones=csPoiZones();
    // Old objective can have been changed in the normal quest editor; use the
    // saved polygon recipe without validating the stale objective first.
    $manual=ccStripMarkers($d['_poi']??[],ccMarkers($d['_collections']??[],$zones));
    $new=ccNormalize($raw,$d,$zones);
    $markers=csPoiNormalize(array_merge($manual,ccMarkers($new,$zones)),$d,$zones);
    if($new)$d['_collections']=$new;else unset($d['_collections']);
    if($markers)$d['_poi']=$markers;else unset($d['_poi']);
    return $d;
}
function ccTerrainValidate($collections){
    if(!$collections)return;
    $zones=csPoiZones();
    foreach($collections as $c)foreach($c['fields'] as $f)foreach($f['spawns'] as $p)csSceneTerrainPoint($f['zone'],(int)$zones[$f['zone']]['map_id'],$p['x'],$p['y']);
}
function ccSave(){
    global $db;
    $id=num($_POST['quest_id']??0,900000,999999);$raw=$_POST['collections']??'';
    if(!is_string($raw)||strlen($raw)>300000)throw new Exception('Collection layout is too large.');
    $db->beginTransaction();$r=q('SELECT payload,status FROM drafts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r)throw new Exception('Quest not found.');
    if(!hash_equals(hash('sha256',$r['payload']),$_POST['collection_token']??''))throw new Exception('Quest changed in another editor. Reload the collection editor.');
    $live=json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR);$d=ccPrepare($live['_pending_revision']??$live,json_decode($raw,true,32,JSON_THROW_ON_ERROR));
    // Validate all terrain before staging the layout. World publication repeats this check.
    ccTerrainValidate($d['_collections']??[]);
    if($r['status']==='published')csSceneStoreRevision($id,$live,$d);else q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($d,JSON_THROW_ON_ERROR),$id]);
    $db->commit();$_SESSION['cc_notice']='Collection fields saved with their native search polygons. Publish the quest to create or update the objects.';
}
function ccLive($qid){
    $prefix="CS COLLECTION LIVE $qid ";
    $v=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',[$prefix.'%'])->fetchColumn();
    return $v===false?[]:json_decode(substr($v,strlen($prefix)),true,32,JSON_THROW_ON_ERROR);
}
function ccSnapshot($entry){
    $sets=[];
    foreach(['gameobject_template'=>['entry','entry'],'gameobject'=>['id','guid'],'gameobject_loot_template'=>['Entry','Item']] as $t=>[$col,$ord])
        $sets[$t]=q("SELECT * FROM acore_world.`$t` WHERE `$col`=? ORDER BY `$ord` FOR UPDATE",[$entry])->fetchAll(PDO::FETCH_ASSOC);
    $sets['conditions']=q('SELECT * FROM acore_world.conditions WHERE SourceTypeOrReferenceId=4 AND SourceGroup=? ORDER BY SourceEntry,ElseGroup,ConditionTypeOrReference,ConditionValue1 FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_ASSOC);
    return $sets;
}
function ccLockKey($s){
    foreach(array_keys($s['gameobject_template'][0]??[]) as $k)if(strcasecmp($k,'Data0')===0)return $k;
    throw new Exception('Collection template has no Lock ID column.');
}
function ccSnapshotLock($s){return (int)$s['gameobject_template'][0][ccLockKey($s)];}
function ccWithLock($s,$lock){
    $k=ccLockKey($s);$v=$s['gameobject_template'][0][$k];
    $s['gameobject_template'][0][$k]=is_string($v)?(string)$lock:$lock;
    return $s;
}
function ccOwnedSnapshotMatches($s,$r){
    $actual=ccSnapshotLock($s);
    if(isset($r['lock']))return (int)$r['lock']===CS_COLLECTION_OPEN_LOCK&&$actual===CS_COLLECTION_OPEN_LOCK&&hash_equals($r['hash'],pkHash($s));
    // Only legacy Test 3 records can be repaired. An already-manually-corrected
    // row is accepted ONLY when reversing Data0 to zero reproduces the exact
    // original hash of every template, spawn, loot and condition row.
    if($actual===0)return hash_equals($r['hash'],pkHash($s));
    return $actual===CS_COLLECTION_OPEN_LOCK&&hash_equals($r['hash'],pkHash(ccWithLock($s,0)));
}
function ccVerify($qid,$d){
    $owned=ccLive($qid);$c=$d['_collections']??[];
    if(count($owned)!==count($c))throw new Exception('Collection object ownership records differ from this quest. Restore the coordinated backup.');
    foreach($c as $v){
        $r=$owned[$v['slot']]??throw new Exception('Missing collection ownership record.');
        $s=ccSnapshot($r['entry']);
        if(count($s['gameobject_template'])!==1||count($s['gameobject_loot_template'])!==1||count($s['conditions'])!==1||count($s['gameobject'])!==array_sum(array_map(fn($f)=>count($f['spawns']),$v['fields']))||!ccOwnedSnapshotMatches($s,$r))throw new Exception('Published collectible rows changed outside Studio. No rows changed.');
    }
    return $owned;
}
// Call only with the quest row and all owned world rows locked in a transaction.
// Do not rewrite the quest recipe or recreate GUIDs during a lock-only repair.
function ccRepairOwned($qid,$owned){
    $legacy=array_filter($owned,fn($r)=>!isset($r['lock']));
    if(!$legacy)return 0;
    ccAssertOpenProfile();
    foreach($legacy as $slot=>$r){
        $entry=$r['entry'];$before=ccSnapshot($entry);
        if(!ccOwnedSnapshotMatches($before,$r))throw new Exception('Published collectible rows changed outside Studio. No rows changed.');
        ccExternal($entry,$before);
        $want=ccWithLock($before,CS_COLLECTION_OPEN_LOCK);
        if(ccSnapshotLock($before)===0)q('UPDATE acore_world.gameobject_template SET Data0=? WHERE entry=? AND type=3 AND Data0=0',[CS_COLLECTION_OPEN_LOCK,$entry]);
        $after=ccSnapshot($entry);
        if(pkHash($after)!==pkHash($want))throw new Exception('Collection repair did not match its expected snapshot. No rows changed.');
        $owned[$slot]=['entry'=>$entry,'hash'=>pkHash($after),'lock'=>CS_COLLECTION_OPEN_LOCK];
    }
    q('INSERT INTO audit(message) VALUES (?)',["CS COLLECTION LIVE $qid ".json_encode($owned,JSON_THROW_ON_ERROR)]);
    return count($legacy);
}
function ccRepairAction(){
    global $db;
    $id=num($_POST['quest_id']??0,900000,999999);
    if(($_POST['offline']??'')!=='1')throw new Exception('Stop the managed worldserver and back up the world and Studio databases before repairing collectibles.');
    $db->beginTransaction();
    $r=q('SELECT payload,status FROM drafts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r||$r['status']!=='published'||!hash_equals(hash('sha256',$r['payload']),$_POST['collection_token']??''))throw new Exception('The published quest changed. Reload Collection Fields.');
    $live=json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR);unset($live['_pending_revision']);
    ccCheck($live);
    $n=ccRepairOwned($id,ccVerify($id,$live));
    $db->commit();
    $_SESSION['cc_notice']=$n?"Repaired $n collection interaction profile(s), keeping all placements. Restart worldserver.":'No collection interaction repair needed.';
}
function ccEntryAvailable($id,$exceptPortal=0,$exceptObject=0,$allowUnpublished=false){
    if(function_exists('deployRead')&&$id!==$exceptObject&&deployRead('object',$id))return false;
    if(function_exists('csPortalDraftReserved')&&(csPortalDraftReserved($id,$exceptPortal)||csIdPackageReserved('object',$id)))return false;
    if((($record=goStudioRecord($id))&&!($allowUnpublished&&$id===$exceptObject&&!empty($record['builder'])&&!empty($record['unpublished'])))||q('SELECT 1 FROM acore_world.gameobject_template WHERE entry=? OR (type=3 AND data1=?) LIMIT 1 FOR UPDATE',[$id,$id])->fetchColumn())return false;
    foreach(['gameobject'=>'id','gameobject_loot_template'=>'Entry'] as $t=>$col)if(q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1 FOR UPDATE",[$id])->fetchColumn())return false;
    if(q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=4 AND SourceGroup=? LIMIT 1 FOR UPDATE',[$id])->fetchColumn())return false;
    foreach(['gameobject_queststarter'=>'id','gameobject_questender'=>'id','gameobject_questitem'=>'GameObjectEntry','gameobject_template_addon'=>'entry','gameobject_template_locale'=>'entry'] as $t=>$col)
        if(ccHasColumn($t,$col)&&q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$id])->fetchColumn())return false;
    return !q('SELECT 1 FROM acore_world.quest_template WHERE RequiredNpcOrGo1=? OR RequiredNpcOrGo2=? OR RequiredNpcOrGo3=? OR RequiredNpcOrGo4=? LIMIT 1',[-$id,-$id,-$id,-$id])->fetchColumn();
}
function ccExternal($entry,$snapshot){
    if(q('SELECT 1 FROM acore_world.gameobject_template WHERE entry<>? AND type=3 AND data1=? LIMIT 1',[$entry,$entry])->fetchColumn()||q('SELECT 1 FROM acore_world.quest_template WHERE RequiredNpcOrGo1=? OR RequiredNpcOrGo2=? OR RequiredNpcOrGo3=? OR RequiredNpcOrGo4=? LIMIT 1',[-$entry,-$entry,-$entry,-$entry])->fetchColumn())throw new Exception('External quest or loot reference to collection object. Removal blocked.');
    // Read-only inspection of known external associations when the table exists.
    foreach(['gameobject_queststarter'=>'id','gameobject_questender'=>'id','gameobject_questitem'=>'GameObjectEntry','gameobject_template_addon'=>'entry','gameobject_template_locale'=>'entry'] as $t=>$col)
        if(ccHasColumn($t,$col)&&q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$entry])->fetchColumn())throw new Exception('External object association blocks removal: '.$t);
    foreach(['game_event_gameobject'=>'guid','pool_gameobject'=>'guid','gameobject_addon'=>'guid'] as $t=>$col)if(ccHasColumn($t,$col))
        foreach($snapshot['gameobject'] as $sp)if(q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$sp['guid']])->fetchColumn())throw new Exception('External spawn association blocks removal: '.$t);
}
function ccHasColumn($table,$col){
    return (bool)q("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1",[$table,$col])->fetchColumn();
}
function ccNativeRows($entry,$qid,$c){
    $t=goStudioTemplate($entry,3,$c['display'],$c['name'],1);
    if(($c['lock']??CS_COLLECTION_OPEN_LOCK)!==CS_COLLECTION_OPEN_LOCK)throw new Exception('Unsupported collection interaction lock.');
    $t['data0']=CS_COLLECTION_OPEN_LOCK;
    // Leave chest.questId zero: activation follows outstanding quest-item loot,
    // not merely the quest's incomplete status.
    $loot=['Entry'=>$entry,'Item'=>$c['item'],'Reference'=>0,'Chance'=>100,'QuestRequired'=>1,'LootMode'=>1,'GroupId'=>0,'MinCount'=>1,'MaxCount'=>1,'Comment'=>'Creation Studio collection quest '.$qid];
    $condition=['SourceTypeOrReferenceId'=>4,'SourceGroup'=>$entry,'SourceEntry'=>$c['item'],'SourceId'=>0,'ElseGroup'=>0,'ConditionTypeOrReference'=>9,'ConditionTarget'=>0,'ConditionValue1'=>$qid,'ConditionValue2'=>0,'ConditionValue3'=>0,'NegativeCondition'=>0,'ErrorType'=>0,'ErrorTextId'=>0,'ScriptName'=>'','Comment'=>'Creation Studio collection quest '.$qid];
    return ['gameobject_template'=>$t,'gameobject_loot_template'=>$loot,'conditions'=>$condition];
}
function ccReplace($qid,$old,$next){
    if(empty($old['_collections'])&&empty($next['_collections']))return;
    $owned=ccVerify($qid,$old);$new=ccCheck($next);
    if(($old['_collections']??[])==$new){ccRepairOwned($qid,$owned);return;}
    // Validate everything before deleting a managed row.
    $zones=$new?csPoiZones():[];$terrain=[];
    foreach($new as $c)foreach($c['fields'] as $fi=>$f)foreach($f['spawns'] as $si=>$p)
        $terrain[$c['slot']][$fi][$si]=csSceneTerrainPoint($f['zone'],(int)$zones[$f['zone']]['map_id'],$p['x'],$p['y']);
    foreach($owned as $r){$entry=$r['entry'];ccExternal($entry,ccSnapshot($entry));}
    foreach($owned as $r){
        $entry=$r['entry'];
        q('DELETE FROM acore_world.conditions WHERE SourceTypeOrReferenceId=4 AND SourceGroup=?',[$entry]);
        q('DELETE FROM acore_world.gameobject WHERE id=?',[$entry]);
        q('DELETE FROM acore_world.gameobject_loot_template WHERE Entry=?',[$entry]);
        q('DELETE FROM acore_world.gameobject_template WHERE entry=?',[$entry]);
    }
    $records=[];$candidate=900000;
    if($new)$guid=(int)q('SELECT guid FROM acore_world.gameobject ORDER BY guid DESC LIMIT 1 FOR UPDATE')->fetchColumn();
    foreach($new as $c){
        $entry=$owned[$c['slot']]['entry']??0;
        if(!$entry||!ccEntryAvailable($entry)){
            while($candidate<=999999&&!ccEntryAvailable($candidate))$candidate++;
            if($candidate>999999)throw new Exception('Custom game object ID range exhausted.');
            $entry=$candidate++;
        }
        foreach(ccNativeRows($entry,$qid,$c) as $t=>$row)q(insertSql($t,$row),array_values($row));
        foreach($c['fields'] as $fi=>$f)foreach($f['spawns'] as $si=>$p){
            $pt=$terrain[$c['slot']][$fi][$si];$o=$p['orientation'];
            $row=['guid'=>num(++$guid,1,4294967295),'id'=>$entry,'map'=>(int)$zones[$f['zone']]['map_id'],'zoneId'=>$f['zone'],'areaId'=>$pt['area'],'spawnMask'=>1,'phaseMask'=>1,'position_x'=>$pt['x'],'position_y'=>$pt['y'],'position_z'=>$pt['z'],'orientation'=>$o,'rotation0'=>0,'rotation1'=>0,'rotation2'=>sin($o/2),'rotation3'=>cos($o/2),'spawntimesecs'=>$p['respawn']?:$c['respawn'],'animprogress'=>255,'state'=>1,'VerifiedBuild'=>12340];
            q(insertSql('gameobject',$row),array_values($row));
        }
        $records[$c['slot']]=['entry'=>$entry,'hash'=>pkHash(ccSnapshot($entry)),'lock'=>CS_COLLECTION_OPEN_LOCK];
    }
    q('INSERT INTO audit(message) VALUES (?)',["CS COLLECTION LIVE $qid ".json_encode($records,JSON_THROW_ON_ERROR)]);
}
function ccAppearanceApi(){
    if(empty($_SESSION['admin'])){http_response_code(403);exit;}
    header('Content-Type: application/json');header('Cache-Control: no-store');
    $term=is_string($_GET['term']??null)?trim($_GET['term']):'';
    if(!$term||strlen($term)>100){echo '[]';exit;}
    echo json_encode(q('SELECT entry,name,displayId,Data0 AS sourceLock FROM acore_world.gameobject_template WHERE type=3 AND entry<900000 AND displayId>0 AND (entry=? OR name LIKE ?) ORDER BY (Data0=43 AND Data3=1) DESC,name,entry LIMIT 100',[(int)$term,'%'.$term.'%'])->fetchAll(PDO::FETCH_ASSOC),JSON_INVALID_UTF8_SUBSTITUTE);exit;
}
function ccView(){
    $id=num($_GET['quest']??0,900000,999999);
    $r=q('SELECT payload,status FROM drafts WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r){echo '<h1>Quest not found</h1>';return;}
    $live=json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR);$d=$live['_pending_revision']??$live;
    echo '<div class="top"><h1>Collection Fields</h1><a class="cs-action cs-action-secondary" href="?edit='.h($id).'">← Quest editor</a></div><p>'.h($d['LogTitle']).' · #'.h($id).'</p>';
    if(isset($_SESSION['cc_notice'])){echo '<p class="panel">'.h($_SESSION['cc_notice']).'</p>';unset($_SESSION['cc_notice']);}
    try{$zones=array_filter(csPoiZones(),fn($z)=>in_array((int)$z['map_id'],[0,1,530,571],true));}catch(Throwable $e){echo '<p>'.h($e->getMessage()).'</p>';return;}
    $objectives=[];
    for($i=1;$i<=6;$i++)if(!empty($d['RequiredItemId'.$i])&&!empty($d['RequiredItemCount'.$i])){
        $item=(int)$d['RequiredItemId'.$i];$name=q('SELECT name FROM acore_world.item_template WHERE entry=?',[$item])->fetchColumn();
        $objectives[]=['slot'=>$i,'item'=>$item,'name'=>$name?:'Missing item','count'=>(int)$d['RequiredItemCount'.$i]];
    }
    try{$suggested=csPoiSuggestedZone($d,$zones);}catch(Throwable $e){$suggested=isset($zones[12])?12:(int)(array_key_first($zones)??0);}
    // Legacy recipes keep their stored identity. The editor can resolve an exact
    // stock source for an appearance when the author chooses to update it.
    $legacySources=[];
    foreach($d['_collections']??[] as $c)if(!isset($c['source'])){
        try{$legacySources[$c['slot']]=ccSourceForDisplay($c['display']);}catch(Throwable $e){$legacySources[$c['slot']]=0;}
    }
    $data=['zones'=>csZoneNamed($zones),'objectives'=>$objectives,'collections'=>$d['_collections']??[],'legacySources'=>$legacySources,'quest'=>$id,'suggestedZone'=>$suggested];
    ?>
    <?php if($r['status']==='published'&&!empty($live['_collections'])): ?>
    <details class="panel"><summary>Repair Test 3 collectible interactions</summary>
      <p>For older published collections, safely correct the interaction Lock ID or record the previously applied manual fix. No quest, field or spawn GUID changes are made. Other external changes still block repair.</p>
      <form method="post"><?php token();?><input type="hidden" name="quest_id" value="<?=h($id)?>"><input type="hidden" name="collection_token" value="<?=h(hash('sha256',$r['payload']))?>"><label><input type="checkbox" name="offline" value="1" required> Managed worldserver stopped; world and Studio databases backed up</label><button name="action" value="cc_repair">Repair collectible interactions</button></form>
    </details>
    <?php endif;?>
    <link rel="stylesheet" href="quest-poi.css?v=360-test4">
    <link rel="stylesheet" href="quest-collection.css?v=360-test4">
    <section id="cc-editor" class="panel">
      <div class="cc-row"><h2 class="cs-section-title" data-art="item">Collection objectives</h2><button type="button" id="cc-expand">Full screen</button></div>
      <p class="muted">Choose a saved Collect Item objective. Draw separate fields, then place any number of objects inside them. Each field becomes a quest search area.</p>
      <p class="muted">The collected inventory item uses the quest's item ID, independently of the placed object's appearance. Prefer an existing item ID for the original client icon; a custom item ID may show a red question mark even with a valid display. Studio does not modify the client.</p>
      <div class="cc-grid"><label>Item objective<select id="cc-objective"></select></label><label>Object name<input id="cc-name" maxlength="100"></label><label>Default respawn (seconds)<input id="cc-respawn" type="number" min="1" max="604800" value="60"></label></div>
      <div class="cc-grid"><label>Search existing collectible appearance<input id="cc-query" placeholder="e.g. lumber or crate"></label><button type="button" id="cc-search">Find appearances</button><label>Collectible appearance source<select id="cc-appearance"><option value="">Choose an appearance</option></select></label></div>
      <p class="muted">Uses the standard collectible interaction (Lock 43). Original objects, loot tables and profession locks are not copied or modified.</p>
      <div class="cc-row"><button type="button" id="cc-create" class="primary">Create / Update collection</button><select id="cc-collection" aria-label="Saved collection objective"></select><button type="button" id="cc-remove">Remove collection</button></div>
      <hr>
      <div class="cc-grid"><label>Zone<select id="cc-zone" data-cs-zone-search></select></label><label>Collection field<select id="cc-field"></select></label><label>Field name<input id="cc-field-name" maxlength="80"></label></div>
      <div class="cc-row"><button type="button" id="cc-draw">Draw new field</button><button type="button" id="cc-finish">Finish field</button><button type="button" id="cc-undo">Undo corner</button><button type="button" id="cc-cancel">Cancel drawing</button><button type="button" id="cc-delete-field">Delete selected field</button></div>
      <div class="cc-row"><button type="button" id="cc-zoom-in">Zoom +</button><button type="button" id="cc-zoom-out">Zoom −</button><button type="button" id="cc-reset">Reset view</button><button type="button" id="cc-center">Center on field</button><button type="button" id="cc-pan" aria-pressed="false">Pan mode</button><strong id="cc-zoom">100%</strong><label><input type="checkbox" id="cc-npcs" checked> Quest NPC dots</label><span id="cc-count" class="muted"></span></div><p id="cc-mode" role="status" class="cc-mode">Configure a collection to begin.</p>
      <div id="cc-map-wrap"><svg id="cc-map" viewBox="0 0 1002 668" aria-label="Collection field map"><image id="cc-image" width="1002" height="668" preserveAspectRatio="none" pointer-events="none"/><g id="cc-layer"></g></svg></div>
      <div class="cc-row"><span id="cc-cursor" class="muted">World X/Y</span><span id="cc-status" role="status"></span><span id="cc-npc-status" class="muted"></span></div>
      <p class="muted">Scroll to zoom, drag empty map to pan, drag field corners or objects to move them. Click inside the selected field to place a new object. Terrain height is checked; scout dry, accessible ground in-game.</p>
      <div class="cc-grid"><label>World X<input id="cc-x" type="number" step="any"></label><label>World Y<input id="cc-y" type="number" step="any"></label><label>Facing (degrees)<input id="cc-facing" type="number" min="0" max="360" step="1" value="0"></label><label>Respawn override (0 = default)<input id="cc-override" type="number" min="0" max="604800" value="0"></label></div>
      <div class="cc-row"><button type="button" id="cc-use">Place / update object</button><button type="button" id="cc-delete-spawn">Remove selected object</button><button type="button" id="cc-deselect">Deselect object</button></div>
      <details><summary>Paste in-game .gps</summary><textarea id="cc-gps" rows="3" placeholder="Map: 0 … X: -9452.32 Y: 64.18 Z: 52.6 Orientation: 1.57"></textarea><button type="button" id="cc-gps-use">Use GPS coordinates</button></details>
      <p id="cc-fields-summary"></p>
      <form method="post" id="cc-form"><?php token();?><input type="hidden" name="quest_id" value="<?=h($id)?>"><input type="hidden" name="collection_token" value="<?=h(hash('sha256',$r['payload']))?>"><input type="hidden" name="collections" id="cc-json"><button name="action" value="cc_save" class="primary">Save collection layout</button> <a class="cs-action cs-action-secondary" href="?view=dashboard">Return to Quest Dashboard</a></form>
    </section>
    <script type="application/json" id="cc-data"><?=json_encode($data,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
    <script src="quest-collection.js?v=370p2" defer></script>
    <?php
}
