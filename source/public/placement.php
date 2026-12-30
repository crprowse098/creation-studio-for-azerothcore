<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// Included by index.php after authentication helpers. No direct access.
if (!function_exists('q')) { http_response_code(404); exit; }
require_once __DIR__.'/actor-placement.php';
require_once __DIR__.'/spawn-precision.php';
require_once __DIR__.'/worldboss-movement.php';
require_once __DIR__.'/zone-selector.php';
require_once __DIR__.'/spawn-recovery.php';
function psManifest(){return json_decode(file_get_contents('/opt/creationstudio/map-engine/data/map-manifest.json'),true,512,JSON_THROW_ON_ERROR);}
function psHeight($map,$x,$y){
 $p=proc_open(['/usr/bin/python3','/opt/creationstudio/map-engine/terrain/height.py',(string)$map,(string)$x,(string)$y],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($p))throw new Exception('Terrain engine unavailable');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($p)!==0)throw new Exception('Terrain lookup rejected this location');$r=json_decode($out,true,512,JSON_THROW_ON_ERROR);if(empty($r['holes_validated'])||!is_numeric($r['height']))throw new Exception('Unvalidated terrain');return $r;
}
function psPoint($zone,$u,$v){$m=psManifest();$z=$m[$zone]??throw new Exception('Unknown zone');foreach([$u,$v] as $n)if(!is_numeric($n)||!is_finite((float)$n)||$n<0||$n>1)throw new Exception('Invalid map point');$x=$z['x1']+$v*($z['x2']-$z['x1']);$y=$z['y1']+$u*($z['y2']-$z['y1']);$r=psHeight($z['map_id'],$x,$y);return ['map'=>$z['map_id'],'zone'=>$zone,'x'=>$x,'y'=>$y,'z'=>$r['height'],'area'=>$r['terrain_area']];}
function psApi(){if(empty($_SESSION['admin'])){http_response_code(403);exit;}try{$zone=num($_GET['zone']??0,1,65535);$m=psManifest();$z=$m[$zone]??throw new Exception('Unknown zone');if($_GET['placement_api']==='image'){header('Content-Type: image/png');header('Cache-Control: private, max-age=3600'); $file='/opt/creationstudio/map-engine/maps/explored-'.$zone.'.png';readfile(is_readable($file)?$file:'/opt/creationstudio/map-engine/maps/zone-'.$zone.'.png');exit;}header('Content-Type: application/json');if($_GET['placement_api']==='markers'){$rows=q('SELECT c.guid,c.id,t.name,c.position_x AS x,c.position_y AS y,c.position_z AS z,c.phaseMask,t.faction,(t.npcflag | c.npcflag) AS npcflag FROM acore_world.creature c JOIN acore_world.creature_template t ON t.entry=c.id WHERE c.map=? AND (c.zoneId=? OR c.areaId=?) ORDER BY (c.id>=900000) DESC,c.guid LIMIT 20000',[$z['map_id'],$zone,$zone])->fetchAll(PDO::FETCH_ASSOC);$f=json_decode(@file_get_contents('/opt/creationstudio/faction-flags.json')?:'{}',true);foreach($rows as &$r){$v=$f[$r['faction']]??null;$r['kind']=$r['phaseMask']!=1?'phased':($r['id']>=900000?'custom':(($r['npcflag']&2)?'quest':($v===null?'unknown':(($v[2]&6)===6?'hostile':(($v[2]&6)?'mixed':(($v[1]&6)?'friendly':'neutral'))))));}unset($r);$objects=q('SELECT g.guid,g.id,t.name,g.position_x AS x,g.position_y AS y,g.position_z AS z,g.phaseMask FROM acore_world.gameobject g JOIN acore_world.gameobject_template t ON t.entry=g.id WHERE g.map=? AND (g.zoneId=? OR g.areaId=?) LIMIT 20000',[$z['map_id'],$zone,$zone])->fetchAll(PDO::FETCH_ASSOC);foreach($objects as &$r)$r['kind']='object';unset($r);echo json_encode(array_merge($rows,$objects),JSON_INVALID_UTF8_SUBSTITUTE);}else echo json_encode(psPoint($zone,$_GET['u']??null,$_GET['v']??null));}catch(Throwable $e){http_response_code(400);header('Content-Type: application/json');echo json_encode(['error'=>$e instanceof PDOException?'Database error':$e->getMessage()]);}exit;}
// Public placements are standalone, Studio-owned spawns, not quest actors.
function psPlacementConflict($entry,$quest,$lock=false){
    $op=$quest?'=':'>';
    return (bool)q("SELECT 1 FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? AND CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.quest')) AS UNSIGNED)$op"."0 LIMIT 1".($lock?' FOR UPDATE':''),[$entry])->fetchColumn();
}
// Share the exact eligibility rules between the picker and the locked publish action.
// Public placement does not inspect roles, flags, loot or external service rows.
function psPlacementBlockReason($entry,$quest,$lock=false){
    if(!managedCreature($entry))return 'Not registered as a Studio-managed creature.';
    if(wbOwned($entry))return 'World Boss Manager owns this creature. Manage its location there.';
    if(csSceneOwner($entry))return 'Creature is reserved by a conversation scene.';
    if(psPlacementConflict($entry,$quest,$lock))return $quest?'This creature has a public placement. Select it as a normal quest objective instead, or duplicate it for a private encounter.':'This creature is assigned to a private quest encounter. Duplicate it for a public spawn.';
    if($quest&&csNpcService(csNpcRead($entry)))return 'Service NPCs use permanent public placements, not private quest encounters.';
    return null;
}
function psPlacementEligible($entry,$quest){
    return psPlacementBlockReason($entry,$quest)===null;
}
function psRequirePlacementCreature($entry,$quest){
    if(!q('SELECT entry FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry])->fetchColumn())throw new Exception('Published creature template is missing.');
    if(($reason=psPlacementBlockReason($entry,$quest,true))!==null)throw new Exception($reason);
}
// Both manual publication and package imports use an identical public spawn
// recipe. Exact GPS preserves the scouted coordinates; movement is applied
// separately using the same native per-spawn path ownership checks.
function psInsertPublicSpawn($entry,$id,$p){
    global $db;
    if(!empty($p['quest']))throw new Exception('A private encounter cannot use public spawn insertion.');
    if(!empty($p['gps_manual'])){
        csNpcGpsSaved($p);
        if(isset($p['_pending_movement']))throw new Exception('Resolve pending movement before inserting a public spawn.');
        if(isset($p['movement']))wbGpsMovement($p['movement'],$p);
    }
    // The spawn is initially stationary; the separate patrol publisher can
    // configure map-based placements afterwards.
    q('INSERT INTO acore_world.creature (id,map,zoneId,areaId,spawnMask,phaseMask,position_x,position_y,position_z,orientation,spawntimesecs,Comment,MovementType,wander_distance) VALUES (?,?,?,?,1,1,?,?,?,?,?,?,0,0)',[$entry,$p['map'],!empty($p['gps_manual'])?$p['zone']:0,!empty($p['gps_manual'])?$p['area']:0,$p['x'],$p['y'],$p['z'],$p['orientation'],$p['respawn'],'Content Studio placement '.$id]);
    return $db->lastInsertId();
}
function psPatrolLive($id,$r,&$p,$review=false){
 $entry=(int)$p['entry'];$guid=(int)$r['guid'];
 if(!$guid||$p['quest']||!q('SELECT entry FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry])->fetchColumn()||!managedCreature($entry)||wbOwned($entry)||csSceneOwner($entry))throw new Exception('Public spawn ownership mismatch.');
 $sp=q(csSpawnSelect().' FROM acore_world.creature WHERE guid=? FOR UPDATE',[$guid])->fetch(PDO::FETCH_ASSOC);
 if(!$sp||(int)$sp['id']!==$entry||(int)$sp['phaseMask']!==1||$sp['Comment']!=='Content Studio placement '.$id||(int)$sp['map']!==(int)$p['map']||(int)$sp['spawnMask']!==1||(int)$sp['spawntimesecs']!==(int)$p['respawn'])throw new Exception('Live spawn differs from the saved placement; manual review required.');
 $refinedArea=!empty($p['gps_manual'])?csSpawnAssertArea($p,$sp):null;
 if(!$review)csSpawnAssertGeometry($sp,$p);
 foreach(['creature_multispawn'=>'spawnId','creature_formations'=>'leaderGUID','creature_movement_override'=>'SpawnId','game_event_creature'=>'guid','pool_creature'=>'guid','spawn_group'=>'spawnId'] as $t=>$col)if(q("SELECT 1 FROM acore_world.`$t` WHERE `$col`=? LIMIT 1",[$guid])->fetchColumn())throw new Exception("Spawn dependency in $t; manual review required.");
 if(q('SELECT 1 FROM acore_world.creature_formations WHERE memberGUID=? LIMIT 1',[$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.smart_scripts WHERE entryorguid=? LIMIT 1',[-$guid])->fetchColumn())throw new Exception('Spawn formation or script dependency.');
 wbPatrolVerify($guid,$p,true);if($refinedArea!==null)$p['area']=$refinedArea;return $review?$sp:$guid;
}
function psPatrolTerrain($p){
 $m=$p['movement'];
 if(!empty($p['gps_manual'])){wbGpsMovement($m,$p);return;}
 wbPatrolBounds($p,$m);
 foreach($m['points'] as $pt){$fresh=psPoint($p['zone'],$pt['u'],$pt['v']);csSceneAssertTerrainZone($fresh['area'],$p['zone']);foreach(['x','y','z'] as $k)if(abs($fresh[$k]-$pt[$k])>0.05)throw new Exception('Patrol terrain has changed since it was saved. Reopen and save the movement draft.');}
}
function psPatrolView($id,$selectedCreature){
 $r=q('SELECT * FROM placement_drafts WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
 if(!$r){echo '<p>Placement no longer exists.</p>';return;}
 $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
 if(csNpcStationary((int)$p['entry'])){echo '<p>This spawn uses a stationary location. <a class="cs-action cs-action-secondary" href="?view=placement&amp;creature='.(int)$p['entry'].'">Return to locations</a>.</p>';return;}
 if(empty($p['gps_manual'])&&!is_readable('/opt/creationstudio/map-engine/data/map-manifest.json')){echo '<p>Map-based patrol editing requires generated map tools.</p>';return;}
 if($p['quest']||($selectedCreature&&$selectedCreature!=(int)$p['entry'])){echo '<p>Movement is available only for ordinary public spawns; use Scene Director for quest actors.</p>';return;}
 $back='?view=placement&creature='.(int)$p['entry'].(!empty($p['gps_manual'])?'&method=gps':'');$name=q('SELECT name FROM acore_world.creature_template WHERE entry=?',[$p['entry']])->fetchColumn();
 $pending=isset($p['_pending_movement']);$edit=$pending?array_replace($p,['movement'=>$p['_pending_movement']]):$p;
 ?>
 <h1>Creature Movement &amp; Patrol</h1><p><a class="cs-action cs-action-secondary" href="<?=h($back)?>">← Creature locations &amp; spawns</a></p>
 <?php if(isset($_SESSION['placement_notice'])):?><p class="guide" role="status"><?=h($_SESSION['placement_notice'])?></p><?php unset($_SESSION['placement_notice']);endif;?>
 <section class="panel"><h2><?=h($name)?> · Placement #<?=h($id)?></h2><p class="muted">Spawn: X <?=h(round($p['x'],3))?> · Y <?=h(round($p['y'],3))?> · Z <?=h(round($p['z'],3))?> · <?=$r['guid']?'Published GUID '.h($r['guid']):'Draft'?><?=$pending?' · unpublished movement changes':''?></p>
 <form method="post"><?php token();?><input type="hidden" name="placement_id" value="<?=h($id)?>"><input type="hidden" name="context_creature" value="<?=h($p['entry'])?>">
 <?php if(!empty($p['gps_manual'])):?><input type="hidden" name="context_method" value="gps"><?php endif;?><?php wbMovementView($edit,true);?><button class="primary" name="action" value="ps_movement_save">Save movement draft</button></form>
 <p class="muted">Save returns to Creature Locations &amp; Spawns. Publish the spawn or its movement changes there when you are ready.</p>
 </section><?php
}
function psAction($a){
    global $db;
    if($a==='ps_actor_layout'){psActorLayout();return;}
    if($a==='ps_save'){
        $quest=num($_POST['quest']??0,0,999999);
        $exactGps=($_POST['gps_island']??'')==='1';
        if($exactGps&&$quest)throw new Exception('Exact GPS supports public spawns only. Use Scene & Placement for private quest encounters.');
        $db->beginTransaction();
        if($quest){
            $qr=q('SELECT payload,status FROM drafts WHERE id=? FOR UPDATE',[$quest])->fetch(PDO::FETCH_ASSOC);
            if(!$qr||$qr['status']!=='draft')throw new Exception('Unknown or published quest');
            if(csSceneMeta(json_decode($qr['payload'],true,512,JSON_THROW_ON_ERROR)))throw new Exception('Remove the saved conversation before changing its placements.');
        }
        $entry=num($_POST['entry'],900000,999999);
        psRequirePlacementCreature($entry,$quest);
        if($exactGps){$p=csNpcGpsPoint($_POST);}else $p=psPoint(num($_POST['zone'],1,65535),$_POST['u'],$_POST['v']);
        $p['entry']=$entry;$p['quest']=$quest;
        $p['respawn']=num($_POST['respawn'],1,604800);
        if(empty($p['gps_manual']))$p['orientation']=psOrientationDegrees($_POST['orientation']??0);
        if(empty($p['gps_manual'])&&isset($_POST['override'])){
            if(!is_numeric($_POST['manual_z'])||!is_finite((float)$_POST['manual_z'])||abs((float)$_POST['manual_z'])>20000)throw new Exception('Invalid elevation');
            $p['z']=(float)$_POST['manual_z'];
        }
        q('INSERT INTO placement_drafts(payload) VALUES (?)',[json_encode($p,JSON_THROW_ON_ERROR)]);
        $db->commit();return;
    }
    $id=num($_POST['placement_id'],1);
    $db->beginTransaction();
    $r=q('SELECT * FROM placement_drafts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r)throw new Exception('Placement missing');
    $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
    $entry=num($p['entry'],900000,999999);
    if(in_array($a,['ps_gps_move','ps_gps_adopt','ps_gps_forget'],true)){
        psGpsRecovery($id,$r,$p,$a);$db->commit();return;
    }
    if(in_array($a,['ps_movement_save','ps_movement_publish','ps_movement_discard'],true)){
        if($p['quest'])throw new Exception('Quest actors use Scene Director, not public patrols.');
        psRequirePlacementCreature($entry,0);
        if($a!=='ps_movement_discard'&&csNpcStationary($entry))throw new Exception('This NPC must remain stationary.');
        if($a==='ps_movement_save'){
            $m=wbMovement($p);
            if(in_array($m['mode'],['loop','return'],true)&&!isset($m['pattern']))throw new Exception('Select a current patrol pattern.');
            if($r['guid']){$p['_pending_movement']=$m;psPatrolLive($id,$r,$p);}
            else $p['movement']=$m;
            $_SESSION['placement_notice']='Movement draft saved. No live changes.';
        }elseif($a==='ps_movement_discard'){
            if(!$r['guid'])throw new Exception('Not a published spawn.');
            unset($p['_pending_movement']);$_SESSION['placement_notice']='Pending movement discarded.';
        }else{
            if(!$r['guid']||!isset($p['_pending_movement'])||($_POST['offline']??'')!=='1')throw new Exception('Save movement first; stop worldserver and back up before publishing.');
            $guid=psPatrolLive($id,$r,$p);$old=$p;$p['movement']=$p['_pending_movement'];unset($p['_pending_movement']);
            psPatrolTerrain($p);$p=wbPatrolApply($guid,$p,$old,false,true);
            q('INSERT INTO audit(message) VALUES (?)',['Published movement for placement '.$id.' GUID '.$guid]);
            $_SESSION['placement_notice']='Movement published. Restart worldserver before testing.';
        }
        q('UPDATE placement_drafts SET payload=? WHERE id=?',[json_encode($p,JSON_THROW_ON_ERROR),$id]);
    }elseif($a==='ps_discard'){
        if($p['quest']){
            $qr=q('SELECT payload,status FROM drafts WHERE id=? FOR UPDATE',[$p['quest']])->fetch(PDO::FETCH_ASSOC);
            if(!$qr||$qr['status']!=='draft'||csSceneMeta(json_decode($qr['payload'],true,512,JSON_THROW_ON_ERROR)))throw new Exception('Remove the saved conversation before discarding actor placements.');
        }
        if($r['guid'])throw new Exception('Published placement cannot be discarded');
        q('DELETE FROM placement_drafts WHERE id=?',[$id]);
    }elseif($a==='ps_publish'){
        if($r['guid']||($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and confirm');
        if($p['quest'])throw new Exception('Publish the complete quest from Quest Chains');
        psRequirePlacementCreature($entry,0);
        if(isset($p['movement'])&&csNpcStationary($entry)&&($p['movement']['mode']??'stationary')!=='stationary')throw new Exception('Remove the patrol draft before publishing this stationary NPC.');
        $guid=psInsertPublicSpawn($entry,$id,$p);
        if(isset($p['movement'])){psPatrolTerrain($p);$p=wbPatrolApply($guid,$p,[],false,true);}
        q('UPDATE placement_drafts SET guid=?,payload=? WHERE id=?',[$guid,json_encode($p,JSON_THROW_ON_ERROR),$id]);
        q('INSERT INTO audit(message) VALUES (?)',['Published placement '.$id.' GUID '.$guid]);
        $_SESSION['placement_notice']='Public spawn published. Restart the managed worldserver before testing.'.csSpawnWarning($p,(int)$guid);
    }elseif($a==='ps_unpublish'){
        if($p['quest']||!$r['guid']||($_POST['offline']??'')!=='1'||($_POST['confirm']??'')!=='DELETE')throw new Exception('Select a published public spawn, confirm backup and type DELETE.');
        if(isset($p['_pending_movement']))throw new Exception('Discard or publish pending movement before removing this spawn.');
        $g=psPatrolLive($id,$r,$p);
        if(creatureQuestRefs($entry))throw new Exception('Creature is referenced by a quest. Remove its quest dependencies before removing spawns.');
        if(isset($p['movement']))wbPatrolApply($g,$p,$p,true,true);
        q('DELETE FROM acore_world.creature WHERE id=? AND guid=?',[$entry,$g]);
        q('DELETE FROM placement_drafts WHERE id=?',[$id]);
        q('INSERT INTO audit(message) VALUES (?)',['Removed public placement '.$id.' GUID '.$g]);
        $_SESSION['placement_notice']='Public spawn removed; creature template retained. Restart the managed worldserver.';
    }else throw new Exception('Unknown action');
    $db->commit();
}
function psView(){ $quest=num($_GET['quest']??0,0,999999);$selectedCreature=$quest?0:num($_GET['creature']??0,0,999999);$hasMaps=is_readable('/opt/creationstudio/map-engine/data/map-manifest.json');$gpsMode=!$quest&&(($_GET['method']??'')==='gps'||!$hasMaps);if(!$hasMaps&&$quest){echo '<h1>Creature &amp; encounter placement</h1><p>Map and terrain tools are required for quest scenes.</p>';return;}$m=$hasMaps?psManifest():[];if(!$quest&&isset($_GET['patrol'])){psPatrolView(num($_GET['patrol'],1),$selectedCreature);return;}$published=false;$pending=false;$questRow=$quest?q('SELECT status,payload FROM drafts WHERE id=?',[$quest])->fetch(PDO::FETCH_ASSOC):null;
if($quest){if(!$questRow){echo '<p>Save a quest first.</p>';return;}$live=json_decode($questRow['payload'],true,512,JSON_THROW_ON_ERROR);$published=$questRow['status']==='published';if($published&&!csSceneMeta($live)){echo '<p>Published combat placements are read-only.</p>';return;}$pending=isset($live['_pending_revision']);$d=$published?csScenePublishedDraft($live):$live;}else $d=[];
$baseRows=csEncounters($quest);if($selectedCreature)$baseRows=array_values(array_filter($baseRows,fn($r)=>(int)(json_decode($r['payload'],true)['entry']??0)===$selectedCreature));$rows=$baseRows;if($published){csSceneRevisionRows($rows,$d);$rows=csScenePendingRows($rows,$d);}$scene=csSceneMeta($d);$draftPoints=[];foreach($rows as $r){$p=json_decode($r['payload'],true);$p['placement']=(int)$r['id'];$p['published']=!empty($r['guid']);$p['name']=(string)q('SELECT name FROM acore_world.creature_template WHERE entry=?',[$p['entry']])->fetchColumn();$draftPoints[]=$p;}$selectedZone=$draftPoints[0]['zone']??12;if(!isset($m[$selectedZone])&&!$scene)$selectedZone=isset($m[12])?12:array_key_first($m);$library=q('SELECT entry,name,`rank` FROM acore_world.creature_template WHERE entry BETWEEN 900000 AND 999999 ORDER BY name')->fetchAll();$available=$scene?csSceneAvailableActors($quest,$d,$library,$rows):[];$selectedTarget=($_POST['action']??'')==='scene_move'&&(int)($_POST['context_quest']??0)===$quest&&is_string($_POST['move_target']??null)?$_POST['move_target']:'all'; ?>
<?php if(!$quest):?><div class="cs-brand-banner cs-brand-compact"><img src="azerothcore-banner.webp?brand=gold-compact-v3.7.0" alt="Creation Studio for AzerothCore — Community Edition" width="2170" height="364"></div><?php endif;?><h1><?=$quest?'Encounters &amp; Placement':'Creature Locations &amp; Spawns'?></h1><?php if(!$quest):?><p><a class="cs-action cs-action-secondary" href="?view=creatures">← Creature Library</a><?php if($selectedCreature):?> · <a class="cs-action cs-action-secondary" href="?view=placement">View all public placements</a><?php endif;?></p><p>Create shared, permanent spawns of your custom creatures. All players in the normal world phase can encounter them, whether or not they have a quest. Publish each draft separately. You can use the creature entry as a normal kill objective.</p><?php if(isset($_SESSION['placement_notice'])):?><p class="guide" role="status"><?=h($_SESSION['placement_notice'])?></p><?php unset($_SESSION['placement_notice']);endif;?><?php endif;?><?php if($quest):?><div class="guide"><p class="muted">Choose a location, arrange actors, build the scene timeline, then plan movement routes. Without a saved scene, placements remain normal quest encounters.</p><?php if($published):?><p class="guide">Published scene. Select an existing actor to relocate or an available creature to add. Choose a point in the original zone and save. Nothing changes live until Publish Changes. <?=$pending?'Unpublished changes saved.':''?> <a class="cs-action cs-action-secondary" href="?view=dashboard">Quest Dashboard →</a></p><?php elseif($scene):?><p class="muted">Conversation saved. Choose an existing actor to move or an available creature to add without removing the timeline.</p><?php endif;?></div><?php endif;?>
<?php if($quest):
$activePlacementTab=match($_POST['action']??''){'ps_actor_layout'=>'actors','scene_save','scene_clear'=>'director','ps_save','ps_discard','scene_move'=>'location',default=>''};
?>
<?php if(isset($_SESSION['scene_notice'])):?><p role="status" class="guide"><?=h($_SESSION['scene_notice'])?></p><?php unset($_SESSION['scene_notice']);endif;?>
<div id="placement-workspace" data-start-tab="<?=h($activePlacementTab)?>">
  <div class="panel placement-nav" id="placement-tabs" role="tablist" aria-label="Scene and placement" hidden>
    <?php foreach(['location'=>'Location & Actors','actors'=>'Visual Actor Placement','director'=>'Scene Director','routes'=>'Route Planner'] as $key=>$title):?>
      <button type="button" id="placement-tab-<?=h($key)?>" role="tab" aria-controls="placement-pane-<?=h($key)?>" aria-selected="false" tabindex="-1" data-placement-tab="<?=h($key)?>"><?=h($title)?></button>
    <?php endforeach;?>
  </div>
  <p class="muted placement-save-note">Tabs keep your work while you switch. Save actor changes before planning routes against the new positions; saving any form reloads this page.</p>
  <div id="placement-pane-location" data-placement-pane="location" role="tabpanel" aria-labelledby="placement-tab-location">
<?php endif;?>
<?php if(!$quest):?><div class="tabs"><a class="button cs-action cs-action-secondary" href="?view=placement<?= $selectedCreature?'&amp;creature='.h($selectedCreature):''?>">Zone map placement</a> <a class="button cs-action cs-action-secondary" href="?view=placement&amp;method=gps<?= $selectedCreature?'&amp;creature='.h($selectedCreature):''?>">Exact GPS placement (GM Island / buildings)</a></div><?php endif;?>
<?php if($gpsMode): csNpcGpsView($selectedCreature,$library); else:?>
<p class="muted">Choose an outdoor location. Terrain height is not building or water collision validation.</p>
<section class="panel"><form method="post" id="psform"><?php token();?><div class="grid"><label title="Select a generated zone map">Zone<select name="zone" id="pszone" data-cs-zone-search><?php csZoneOptions($scene?array_intersect_key($m,[$selectedZone=>true]):$m,$selectedZone,!$quest);?></select></label><?php if($scene):?><label>Actor placement<select name="move_target" id="ps-target"><option value="all" <?=$selectedTarget==='all'?'selected':''?>>Entire scene (preserve spacing)</option><optgroup label="Existing actors"><?php foreach($draftPoints as $p):?><option value="<?=h($p['placement'])?>" <?=$selectedTarget===(string)$p['placement']?'selected':''?>><?=h($p['name'])?></option><?php endforeach;?></optgroup><optgroup label="Available custom creatures"><?php foreach($available as $c):?><option value="new:<?=h($c['entry'])?>" <?=$selectedTarget==='new:'.$c['entry']?'selected':''?>>+ <?=h($c['name'].' — '.$c['entry'])?></option><?php endforeach;?></optgroup></select></label><?php else:?><label title="Existing custom creature template entry">Creature entry<select name="entry" required><option value="">Select creature</option><?php foreach($library as $c):if(($selectedCreature&&(int)$c['entry']!==$selectedCreature)||!psPlacementEligible((int)$c['entry'],$quest))continue;?><option value="<?=h($c['entry'])?>" <?=($selectedCreature&&(int)$c['entry']===$selectedCreature)?'selected':''?>><?=h($c['name'].' — '.$c['entry'])?></option><?php endforeach;?></select></label><?php endif;?></div><?php if($scene):?><p class="muted" id="ps-target-help"><?=count($draftPoints)?> / <?=CS_SCENE_MAX_ACTORS?> actors · <?=count($draftPoints)>=CS_SCENE_MAX_ACTORS?'Scene is full.':(count($available)?'Select an available custom creature to add it to this scene.':'No unassigned scene-ready creatures available. Create or publish a dedicated creature with no loot, AI, NPC services or other placements, then reload.')?></p><?php endif;?><div class="guide"><label>Search markers by name or entry<input id="pssearch" placeholder="Marshal Dughan or 240"></label><div id="psfilters" style="display:flex;flex-wrap:wrap;gap:12px"></div><button type="button" id="psall">Show all</button> <button type="button" id="psnone">Hide all</button> <button type="button" id="psplus">Zoom +</button> <button type="button" id="psminus">Zoom −</button> <button type="button" id="psreset">Reset view</button><p class="muted">Drag to pan when zoomed. Click map to place; click marker to inspect. Faction colors are estimates.</p><p id="pscount"></p><div id="psinspect"></div><button type="button" id="psanchor" disabled>Use marker as placement reference</button></div><?php if($quest&&$draftPoints):?><div class="guide" id="ps-relative-panel" <?=$scene?'hidden':''?>><h3>Precise actor placement</h3><p class="muted">Place a new actor a few yards from a saved actor using map X/Y offsets. The terrain engine recalculates elevation.</p><div class="grid"><label>Relative to<select id="ps-relative"><?php foreach($draftPoints as $p):?><option value="<?=h($p['placement'])?>"><?=h($p['name'].' — placement #'.$p['placement'])?></option><?php endforeach;?></select></label><label>X offset (yards)<input id="ps-dx" type="number" min="-30" max="30" step=".5" value="3"></label><label>Y offset (yards)<input id="ps-dy" type="number" min="-30" max="30" step=".5" value="0"></label></div><button type="button" id="ps-relative-place">Use relative position</button><details class="cs-local-placement" open><summary>Local actor placement map</summary><p class="muted">Click within 100 yards of the selected reference. The 10-yard grid makes choosing a meeting position or staging point easier. The terrain lookup fills the existing placement form; review and save separately.</p><div id="ps-local-map" class="cs-local-map"></div></details></div><?php endif;?><?php if($scene):?><div class="guide"><h3>Precise coordinates (optional)</h3><p>Enter X and Y from in-game GPS, or choose a map point. The server recalculates each Z elevation.</p><div class="grid"><label>X<input id="ps-gps-x" type="number" step="any"></label><label>Y<input id="ps-gps-y" type="number" step="any"></label></div><button type="button" id="ps-gps">Use coordinates</button></div><?php endif;?><?php if(!$scene&&!$published):?><div class="guide"><h3>Scout location (.gps)</h3><label>Paste GPS output<textarea id="ps-gps-text" rows="3" placeholder="Map: 0 …&#10;X: -9085.746 Y: 309.68887 Z: 94.22346 Orientation: 2.907907"></textarea></label><div class="grid"><label>World X<input id="ps-first-x" type="number" step="any"></label><label>World Y<input id="ps-first-y" type="number" step="any"></label><label>Scouted Z (optional)<input id="ps-first-z" type="number" step="any"></label><label>Orientation (radians)<input id="ps-first-o" type="number" min="0" max="6.283185307179586" step="any" value="0"></label></div><button type="button" id="ps-first-import">Parse GPS output</button> <button type="button" id="ps-first-use">Use scouted location</button><p class="muted">Select the zone, then enter or import coordinates and use the location. Check the terrain result and save the placement below.</p></div><?php endif;?><div id="psviewport" style="overflow:auto;max-height:75vh;touch-action:pan-x pan-y"><div id="psmap" style="position:relative;overflow:hidden;cursor:crosshair"><img id="psimg" alt="Zone map" style="display:block;width:100%"><svg id="psmarkers" viewBox="0 0 1000 1000" preserveAspectRatio="none" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none"></svg></div></div><p id="ps-cursor" class="muted">Move cursor over map for world coordinates.</p><p id="psstatus" aria-live="polite">Click the map to calculate terrain height.</p><input type="hidden" name="u" id="psu"><input type="hidden" name="v" id="psv"><div class="grid"><input type="hidden" name="quest" value="<?=h($quest)?>"><input type="hidden" name="context_quest" value="<?=h($quest)?>"><input type="hidden" name="context_creature" value="<?=h($selectedCreature)?>"><?php if($scene):?><p id="ps-save-help"><?=$published?'Save as an unpublished revision. Existing GUIDs and phase are retained.':'Save the placement in this draft.'?></p><label>Optional individual facing (degrees)<input name="scene_orientation" type="number" min="0" max="359" step="1" placeholder="Keep current facing"></label><?php else:?><p><?=$scene?'Conversation scene (placements locked)':($quest?'Quest-controlled encounter':'Public spawn · normal phase (1)')?></p><label title="Seconds before creature respawns">Respawn seconds<input type="number" name="respawn" min="1" max="604800" value="60" required></label><label title="Facing angle in degrees">Orientation<input type="number" name="orientation" min="0" max="360" step="any" value="0" required></label><label><input type="checkbox" name="override"> Manual Z override<input name="manual_z" type="number" step="any"></label><?php endif;?></div><button id="pssave" class="primary" name="action" value="<?=$scene?'scene_move':'ps_save'?>" disabled><?=$scene?'Save relocation draft':'Save placement draft'?></button></form></section>
<?php endif;?>
<section class="panel"><h2><?=$quest?($published?'Scene placements':'Placement drafts'):'Public spawn drafts &amp; published locations'?></h2><?php if(!$rows&&!$quest):?><p class="muted">No public placements yet. Select a creature and a location above.</p><?php endif;?><?php foreach($rows as $r):$p=json_decode($r['payload'],true);?><div class="guide"><div class="cs-spawn-heading"><strong>#<?=h($r['id'])?> · <?=h(q('SELECT name FROM acore_world.creature_template WHERE entry=?',[$p['entry']])->fetchColumn())?> · Creature <?=h($p['entry'])?></strong><?php if(!$quest):?><span class="cs-status cs-status-<?=$r['guid']?'published':'draft'?>"><?=$r['guid']?'Published':'Draft'?></span><?php endif;?></div><p class="muted">Facing <?=h(round(rad2deg((float)($p['orientation']??0)),2))?>° · <?=h(round((float)($p['orientation']??0),6))?> rad</p><p><?=h(sprintf('Map %d / %.3f, %.3f, %.3f / Quest %d',$p['map'],$p['x'],$p['y'],$p['z'],$p['quest']))?></p><?php if(!$quest):?>
<?php if(!empty($p['gps_manual'])):?><p class="muted">Exact GPS placement</p><?php endif;?>
<?php
$stationary=csNpcStationary((int)$p['entry']);
$canEditMovement=!$stationary&&(!empty($p['gps_manual'])||$hasMaps);
$movementHref=$canEditMovement?'?view=placement&creature='.(int)$p['entry'].'&patrol='.(int)$r['id'].(!empty($p['gps_manual'])?'&method=gps':''):null;
$movementNote=$stationary?'Stationary NPC role — patrol editing is unavailable.':(!$canEditMovement?'Map tools are required to edit this patrol.':'');
wbMovementCard($stationary?['mode'=>'stationary']:($p['movement']??[]),$movementHref,!empty($r['guid']),$p['_pending_movement']??null,$movementNote,false);
?>
<?php endif;?><?php if(!$quest):?><?php $near=csSpawnWarning($p,(int)($r['guid']??0));if($near):?><p class="guide" role="status"><?=h($near)?></p><?php endif;?><?php endif;?><?php if($r['guid']):?>Published GUID <?=h($r['guid'])?><?php if(!$quest):?><?php if(isset($p['_pending_movement'])):?><div class="guide"><p>Movement draft awaiting publication.</p><form method="post"><?php token();?><input type="hidden" name="placement_id" value="<?=h($r['id'])?>"><input type="hidden" name="context_creature" value="<?=h($p['entry'])?>"><?php if($gpsMode||!empty($p['gps_manual'])):?><input type="hidden" name="context_method" value="gps"><?php endif;?><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped and backup taken</label><button class="primary" name="action" value="ps_movement_publish">Publish movement changes</button></form><form method="post"><?php token();?><input type="hidden" name="placement_id" value="<?=h($r['id'])?>"><input type="hidden" name="context_creature" value="<?=h($p['entry'])?>"><?php if($gpsMode||!empty($p['gps_manual'])):?><input type="hidden" name="context_method" value="gps"><?php endif;?><button name="action" value="ps_movement_discard">Discard movement changes</button></form></div><?php endif;?><?php if(!empty($p['gps_manual'])){if(!isset($p['_pending_movement'])&&($p['movement']['mode']??'stationary')==='stationary')psGpsReviewView((int)$r['id'],$r,$p);else echo '<p class="muted">Set and publish Stationary movement before relocating or recovering this GPS spawn.</p>';}?><details><summary class="cs-action cs-action-danger">Remove public spawn</summary><form method="post"><?php token();?><?php if($gpsMode):?><input type="hidden" name="context_method" value="gps"><?php endif;?><input type="hidden" name="context_creature" value="<?=h($selectedCreature)?>"><input type="hidden" name="placement_id" value="<?=h($r['id'])?>"><p>Removes only this spawn, not the creature template. Quest dependencies block removal.</p><label>Type DELETE<input name="confirm" required pattern="DELETE" autocomplete="off"></label><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped and backup taken</label><button name="action" value="ps_unpublish">Remove this spawn</button></form></details><?php endif;?><?php elseif($published):?><p>New actor — unpublished. Publish Changes to add its spawn, or discard the quest revision to release the reservation.</p><?php else:?><form method="post"><?php token();?><?php if($gpsMode):?><input type="hidden" name="context_method" value="gps"><?php endif;?><input type="hidden" name="context_quest" value="<?=h($quest)?>"><input type="hidden" name="context_creature" value="<?=h($selectedCreature)?>"><input type="hidden" name="placement_id" value="<?=h($r['id'])?>"><?php if(!$p['quest']):?><label><input type="checkbox" name="offline" value="1"> Worldserver stopped; backup taken; location reviewed</label><button name="action" value="ps_publish">Publish public spawn</button><?php else:?><p>Quest encounter — publishes with its quest.</p><?php endif;?><button name="action" value="ps_discard" <?=$scene?'disabled':''?>>Discard draft</button></form><?php endif;?></div><?php endforeach;?></section>
<?php if($quest):?>
  </div>
  <div id="placement-pane-actors" data-placement-pane="actors" role="tabpanel" aria-labelledby="placement-tab-actors">
    <?php if(!$draftPoints):?><section class="panel"><h2>Visual Actor Placement</h2><p>Place and save at least one actor in Location &amp; Actors first.</p><button type="button" data-placement-open="location">Go to Location &amp; Actors</button></section>
    <?php elseif(count($draftPoints)>CS_SCENE_MAX_ACTORS):?><section class="panel"><h2>Visual Actor Placement</h2><p>The visual scene editor supports up to <?=h(CS_SCENE_MAX_ACTORS)?> actors. Manage these placements in Location &amp; Actors.</p><button type="button" data-placement-open="location">Go to Location &amp; Actors</button></section>
    <?php else: psLayoutView($quest,$questRow,$baseRows,$draftPoints,$scene,$m,$published); endif;?>
  </div>
  <?php csSceneView($quest,$rows,$scene,$published,$m);?>
</div>
<?php endif;?>
<?php if(!$gpsMode):?><script src="actor-placement.js?v=3400-tabs-visibility" defer></script>
<script>
(()=>{const zones=<?=json_encode($m,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>, draftPoints=<?=json_encode($draftPoints,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?>, sceneLocked=false, sceneConfig=<?=json_encode($scene?['leader'=>$scene['leader'],'radius'=>$scene['radius']]:null)?>, $=id=>document.getElementById(id),z=$('pszone'),img=$('psimg'),svg=$('psmarkers'),status=$('psstatus'),save=$('pssave'),target=$('ps-target'),vp=$('psviewport'),map=$('psmap');const kinds={quest:['Quest givers','#4caf50'],friendly:['Friendly estimate','#eab308'],hostile:['Hostile to both factions','#ef4444'],mixed:['Faction dependent','#fb923c'],neutral:['Neutral estimate','#38bdf8'],custom:['Custom creatures','#a855f7'],phased:['Non-default phase','#f97316'],object:['Game objects','#a3a3a3'],unknown:['Unknown faction','#ffffff']};let rows=[],seq=0,lookup=0,zoom=1,selected=null,anchor=null,drag=null,moved=false;let circle=sceneConfig;
if(target){
 const updateTarget=()=>{const adding=target.value.startsWith('new:');if($('ps-relative-panel'))$('ps-relative-panel').hidden=!adding;save.textContent=adding?'Save new actor draft':'Save relocation draft';$('ps-save-help').textContent=adding?'Create a new scene actor at the selected point. Its template is reserved; world changes require publishing.':'Save the selected relocation. Whole-scene moves preserve spacing and facing.';};
 target.addEventListener('change',updateTarget);updateTarget();
}
const scenePoint=p=>window.dispatchEvent(new CustomEvent('cs-scene-map-point',{detail:p}));window.addEventListener('cs-scene-preview',e=>{circle=e.detail;draw();});const checks={};for(const [k,[label,color]] of Object.entries(kinds)){const l=document.createElement('label'),c=document.createElement('input');c.type='checkbox';c.checked=['quest','custom','phased'].includes(k);c.onchange=draw;checks[k]=c;l.style.color=color;l.append(c,document.createTextNode(' '+label));$('psfilters').append(l);}function dot(u,v,color,r){const c=document.createElementNS('http://www.w3.org/2000/svg','circle');c.setAttribute('cx',u*1000);c.setAttribute('cy',v*1000);c.setAttribute('r',r);c.setAttribute('fill',color);svg.append(c);return c;}function uv(p){const m=zones[z.value];return [(p.y-m.y1)/(m.y2-m.y1),(p.x-m.x1)/(m.x2-m.x1)];}function draw(){svg.replaceChildren();let count=0;const term=$('pssearch').value.trim().toLowerCase();for(const p of rows){if(!checks[p.kind]?.checked||term&&!String(p.name).toLowerCase().includes(term)&&!String(p.id).includes(term))continue;const [u,v]=uv(p);if(u<0||u>1||v<0||v>1)continue;const c=dot(u,v,kinds[p.kind][1],3/Math.sqrt(zoom));c.style.pointerEvents='all';c.style.cursor='pointer';const t=document.createElementNS('http://www.w3.org/2000/svg','title');t.textContent=`${p.name} (${p.id}) GUID ${p.guid}`;c.append(t);c.onclick=e=>{e.stopPropagation();if(moved)return;anchor=p;$('psinspect').textContent=`${p.name} | Entry ${p.id} | GUID ${p.guid} | X ${p.x} Y ${p.y} Z ${p.z} | Phase ${p.phaseMask}`;$('psanchor').disabled=false;};count++;}const leaderPoint=draftPoints.find(p=>Number(p.placement)===Number(circle?.leader)&&Number(p.zone)===Number(z.value));
if(leaderPoint&&Number.isFinite(circle.radius)&&circle.radius>=5&&circle.radius<=30){const [u,v]=uv(leaderPoint),m=zones[z.value],ring=document.createElementNS('http://www.w3.org/2000/svg','ellipse');ring.setAttribute('cx',u*1000);ring.setAttribute('cy',v*1000);ring.setAttribute('rx',Math.abs(circle.radius/(m.y2-m.y1))*1000);ring.setAttribute('ry',Math.abs(circle.radius/(m.x2-m.x1))*1000);ring.setAttribute('fill','#dcb95e26');ring.setAttribute('stroke','#e2b765');ring.setAttribute('stroke-width',String(.8/Math.sqrt(zoom)));svg.append(ring);}
for(const p of draftPoints){if(Number(p.zone)!==Number(z.value))continue;const [u,v]=uv(p);if(u<0||u>1||v<0||v>1)continue;const c=dot(u,v,p===leaderPoint?'#e2b765':(p.published?'#a855f7':'#64daec'),3/Math.sqrt(zoom));c.setAttribute('stroke','#142331');c.setAttribute('stroke-width',String(.8/Math.sqrt(zoom)));const t=document.createElementNS('http://www.w3.org/2000/svg','title');t.textContent=p.name+' · placement '+p.placement;c.append(t);c.style.pointerEvents='all';c.onclick=e=>{e.stopPropagation();$('psinspect').textContent=p.name+' · '+(p.published?'published spawn #':'draft #')+p.placement+' · X '+p.x+' Y '+p.y+' Z '+p.z;};}
if(leaderPoint&&circle?.advanced){
const starts=new Map(draftPoints.map(p=>[Number(p.placement),p]));
for(const p of circle.routes||[]){const from=starts.get(p.actor);if(!from||Number(from.zone??leaderPoint.zone)!==Number(z.value))continue;const [u,v]=uv(p),[a,b]=uv(from);if([u,v,a,b].every(Number.isFinite)&&u>=0&&u<=1&&v>=0&&v<=1){const l=document.createElementNS('http://www.w3.org/2000/svg','line');l.setAttribute('x1',a*1000);l.setAttribute('y1',b*1000);l.setAttribute('x2',u*1000);l.setAttribute('y2',v*1000);l.setAttribute('stroke','#e2b765');l.setAttribute('stroke-width',String(1.4/Math.sqrt(zoom)));l.setAttribute('stroke-dasharray','3 2');svg.append(l);const c=dot(u,v,'#e2b765',4/Math.sqrt(zoom));const title=document.createElementNS('http://www.w3.org/2000/svg','title');title.textContent='Route step '+p.step;c.append(title);}starts.set(p.actor,{...p,zone:Number(z.value)});}
}
if(selected)dot(...selected,'#ff5555',7/Math.sqrt(zoom));$('pscount').textContent=`${count} visible / ${rows.length} loaded (up to 20,000 per type)`;}function scale(n){zoom=Math.max(1,Math.min(20,n));map.style.width=zoom*100+'%';draw();} $('psplus').onclick=()=>scale(zoom*1.4);$('psminus').onclick=()=>scale(zoom/1.4);$('psreset').onclick=()=>{scale(1);vp.scrollTo(0,0);};$('psall').onclick=()=>{Object.values(checks).forEach(c=>c.checked=true);draw();};$('psnone').onclick=()=>{Object.values(checks).forEach(c=>c.checked=false);draw();};$('pssearch').oninput=draw;async function load(){const n=++seq;++lookup;rows=[];selected=anchor=null;scenePoint(null);$('psanchor').disabled=true;$('psinspect').textContent='';save.disabled=true;scale(1);img.src='?placement_api=image&zone='+z.value+'&rev=191';status.textContent='Click map to place';try{const res=await fetch('?placement_api=markers&zone='+z.value);const data=await res.json();if(!res.ok||!Array.isArray(data))throw Error('Markers unavailable');if(n!==seq)return;rows=data;draw();}catch(e){if(n===seq)$('pscount').textContent=e.message;}}async function place(u,v){if(sceneLocked&&!circle?.advanced)return;scenePoint(null);if(!Number.isFinite(u)||!Number.isFinite(v)||u<0||u>1||v<0||v>1){status.textContent='Relative point is outside the selected zone map.';return;}const n=++lookup;selected=[u,v];draw();save.disabled=true;status.textContent='Looking up terrain…';try{const p=await(await fetch('?placement_api=height&zone='+z.value+'&u='+u+'&v='+v)).json();if(n!==lookup)return;if(p.error)throw Error(p.error);$('psu').value=u;$('psv').value=v;status.textContent=`X ${p.x.toFixed(3)} / Y ${p.y.toFixed(3)} / Z ${p.z.toFixed(3)} / terrain area ${p.area}`;save.disabled=sceneLocked;scenePoint({x:Number(p.x),y:Number(p.y),zone:Number(z.value)});if(sceneLocked)status.textContent+=' · Route point selected; actor placements remain locked.';}catch(e){if(n===lookup)status.textContent=e.message;}}$('psanchor').onclick=()=>{if(anchor)place(...uv(anchor));};
if($('ps-relative-place'))$('ps-relative-place').onclick=async()=>{const p=draftPoints.find(p=>Number(p.placement)===Number($('ps-relative').value));if(!p)return;const dx=Number($('ps-dx').value),dy=Number($('ps-dy').value);if(!Number.isFinite(dx)||!Number.isFinite(dy)||Math.abs(dx)>30||Math.abs(dy)>30){status.textContent='Offsets must be between -30 and 30 yards.';return;}if(Number(z.value)!==Number(p.zone)){z.value=String(p.zone);await load();}place(...uv({...p,x:Number(p.x)+dx,y:Number(p.y)+dy}));};
if($('ps-local-map'))document.addEventListener('DOMContentLoaded',()=>{
 const local=window.CSLocalMap;if(!local)return;
 const points=draftPoints.map(p=>({...p,id:Number(p.placement),x:Number(p.x),y:Number(p.y)}));
 const ref=$('ps-relative'),selectedRef=()=>points.find(p=>p.id===Number(ref.value));
 const widget=local.create($('ps-local-map'),{choose(p){
    const a=selectedRef();if(!a||!local.inside(p,a)||!local.zoneContains(p,zones[a.zone]))return;
    if(Number(z.value)!==Number(a.zone)){z.value=String(a.zone);load();}
    place(...uv(p));widget.notice('Selected '+local.distance(a,p).toFixed(1)+' yd from '+a.name+' · review terrain result below, then Save placement draft.');
 }});
 function center(){const a=selectedRef();if(a)widget.set({anchor:a,actors:points,zone:zones[a.zone],zoneId:a.zone,canChoose:!sceneLocked,message:'Select a location relative to '+a.name+'. No placement is saved yet.'});}
 ref.addEventListener('change',center);center();
});
if($('ps-gps'))$('ps-gps').onclick=()=>{const x=$('ps-gps-x').value,y=$('ps-gps-y').value;if(!x||!y||!Number.isFinite(Number(x))||!Number.isFinite(Number(y))){status.textContent='Enter valid X and Y coordinates.';return;}place(...uv({x:Number(x),y:Number(y)}));};
// Public GPS fallback: image edges are not world boundaries. Keep the existing exact-GPS validation.
function outsideGps(p){
 if($('psform').elements.quest.value!=='0'||![0,1,530,571].includes(Number(p.map)))return false;
 ++lookup;save.disabled=true;selected=null;draw();
 const params=new URLSearchParams({view:'placement',method:'gps',gps_prefill:'1'});
 const entry=$('psform').elements.entry?.value;
 if(entry)params.set('creature',entry);
 for(const k of ['map','zone','area','x','y','z','orientation'])if(p[k]!=null&&p[k]!==''&&Number.isFinite(Number(p[k])))params.set('gps_'+k,String(p[k]));
 const a=document.createElement('a');a.className='button';a.href='?'+params.toString();a.textContent='Use Exact GPS placement';
 status.textContent='This location is outside the selected map image. Verify the real zone and area IDs and scouted standing Z in Exact GPS. Save the public spawn, then configure its movement separately. ';
 status.append(a);return true;
}
if($('ps-first-import'))$('ps-first-import').onclick=async()=>{try{const raw=$('ps-gps-text').value,p=window.CSActorPlacement.gps(raw);const area=raw.match(/(?:^|\s)Area:\s*(\d+)\b/i);if(area)p.area=Number(area[1]);const zone=p.zone!=null&&zones[p.zone]&&Number(zones[p.zone].map_id)===p.map?String(p.zone):z.value;const m=zones[zone];if(!m||Number(m.map_id)!==p.map||!window.CSActorPlacement.contains(p,m)){if(outsideGps(p))return;throw Error('Choose the generated zone matching these GPS coordinates.');}if(z.value!==zone){z.value=zone;await load();}$('ps-first-x').value=p.x;$('ps-first-y').value=p.y;$('ps-first-z').value=p.z;$('ps-first-o').value=p.orientation;status.textContent='GPS imported. Choose Use scouted location.';}catch(e){status.textContent=e.message;}};
if($('ps-first-use'))$('ps-first-use').onclick=async()=>{const x=$('ps-first-x').value,y=$('ps-first-y').value,o=$('ps-first-o').value,manual=$('ps-first-z').value;if([x,y,o].some(v=>v.trim()===''||!Number.isFinite(Number(v)))||Number(o)<0||Number(o)>2*Math.PI||manual!==''&&(!Number.isFinite(Number(manual))||Math.abs(Number(manual))>20000)){status.textContent='Enter valid GPS coordinates and orientation.';return;}const p={x:Number(x),y:Number(y)};const [u,v]=uv(p);if(u<0||u>1||v<0||v>1){if(outsideGps({...p,map:zones[z.value].map_id,zone:Number(z.value),z:manual,orientation:Number(o)}))return;status.textContent='GPS is outside this zone map.';return;}const form=$('psform');form.elements.orientation.value=(Number(o)%(2*Math.PI))*180/Math.PI;form.elements.override.checked=manual!=='';form.elements.manual_z.value=manual;await place(u,v);};
map.addEventListener('pointermove',e=>{const r=img.getBoundingClientRect(),u=(e.clientX-r.left)/r.width,v=(e.clientY-r.top)/r.height,m=zones[z.value];if(!m||u<0||u>1||v<0||v>1)return;$('ps-cursor').textContent='Map '+m.map_id+' · X '+(m.x1+v*(m.x2-m.x1)).toFixed(5)+' · Y '+(m.y1+u*(m.y2-m.y1)).toFixed(5)+' · Z checked on selection';});
z.onchange=()=>{if(z.value==='gps:876'){const entry=document.querySelector('#psform [name="entry"]')?.value;location.href='?view=placement&method=gps&island=1'+(entry?'&creature='+encodeURIComponent(entry):'');return;}load();};img.draggable=false;vp.addEventListener('pointerdown',e=>{moved=false;if(zoom>1&&e.button===0)drag=[e.clientX,e.clientY,vp.scrollLeft,vp.scrollTop];});window.addEventListener('pointermove',e=>{if(!drag)return;const dx=e.clientX-drag[0],dy=e.clientY-drag[1];if(Math.abs(dx)+Math.abs(dy)>5)moved=true;if(moved){vp.scrollLeft=drag[2]-dx;vp.scrollTop=drag[3]-dy;}});window.addEventListener('pointerup',()=>drag=null);window.addEventListener('pointercancel',()=>drag=null);img.onclick=e=>{if(moved)return;const r=img.getBoundingClientRect();place((e.clientX-r.left)/r.width,(e.clientY-r.top)/r.height);};load();})();
</script><?php endif; }
