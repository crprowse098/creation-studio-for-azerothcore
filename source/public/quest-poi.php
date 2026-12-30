<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE.
if(!function_exists('q')){http_response_code(403);exit;}
const CS_QUEST_POI_FEATURE=1;
const CS_POI_MAX=16;
const CS_POI_VERTICES=24;
function csPoiZones(){
    if(!is_readable('/opt/creationstudio/map-engine/data/map-manifest.json'))throw new Exception('Quest Map Markers require Standard + Maps or Complete installation.');
    return psManifest();
}
function csPoiObjectives($d){
    $out=[-1=>'Turn-in NPC #'.($d['ender']??0)];
    for($i=1;$i<=4;$i++)if(!empty($d['RequiredNpcOrGo'.$i])&&!empty($d['RequiredNpcOrGoCount'.$i]))$out[$i-1]='Kill / object objective '.$i.' (#'.$d['RequiredNpcOrGo'.$i].')';
    for($i=1;$i<=6;$i++)if(!empty($d['RequiredItemId'.$i])&&!empty($d['RequiredItemCount'.$i]))$out[$i+3]='Collect objective '.$i.' (#'.$d['RequiredItemId'.$i].')';
    return $out;
}
function csPoiExactKeys($v,$keys){
    if(!is_array($v)||array_diff(array_keys($v),$keys)||array_diff($keys,array_keys($v)))throw new Exception('Invalid quest marker fields.');
}
function csPoiCross($a,$b,$c){
    return ($b['x']-$a['x'])*($c['y']-$a['y'])-($b['y']-$a['y'])*($c['x']-$a['x']);
}
function csPoiOnSegment($a,$b,$c){
    return csPoiCross($a,$b,$c)===0&&$c['x']>=min($a['x'],$b['x'])&&$c['x']<=max($a['x'],$b['x'])&&$c['y']>=min($a['y'],$b['y'])&&$c['y']<=max($a['y'],$b['y']);
}
function csPoiSegmentsIntersect($a,$b,$c,$d){
    $x=csPoiCross($a,$b,$c);$y=csPoiCross($a,$b,$d);$z=csPoiCross($c,$d,$a);$w=csPoiCross($c,$d,$b);
    return (($x<0&&$y>0||$x>0&&$y<0)&&($z<0&&$w>0||$z>0&&$w<0))||csPoiOnSegment($a,$b,$c)||csPoiOnSegment($a,$b,$d)||csPoiOnSegment($c,$d,$a)||csPoiOnSegment($c,$d,$b);
}
function csPoiNormalize($markers,$quest,$zones=null){
    if(!is_array($markers)||!array_is_list($markers)||count($markers)>CS_POI_MAX)throw new Exception('Use at most 16 quest map markers.');
    if(!$markers)return [];
    $zones??=csPoiZones();$objectives=csPoiObjectives($quest);$out=[];
    foreach($markers as $m){
        csPoiExactKeys($m,['objective','zone','map','world_map_area','points']);
        $objective=num($m['objective'],-1,9);if(!isset($objectives[$objective]))throw new Exception('Marker refers to an empty objective. Update or remove its marker before publishing.');
        $zone=num($m['zone'],1,65535);$map=num($m['map'],0,65535);$area=num($m['world_map_area'],1,2147483647);
        $z=$zones[$zone]??throw new Exception('Marker zone is unavailable in the local map data.');
        if((int)$z['map_id']!==$map||(int)$z['record_id']!==$area)throw new Exception('Marker map/WorldMapArea does not match local client metadata.');
        $p=$m['points'];if(!is_array($p)||!array_is_list($p)||count($p)<1||count($p)>CS_POI_VERTICES||count($p)===2||($objective===-1&&count($p)!==1))throw new Exception('Use one point, or 3–24 polygon corners for an objective; turn-in markers must be single points.');
        $points=[];$seen=[];
        foreach($p as $v){
            csPoiExactKeys($v,['x','y']);$x=num($v['x'],-20000,20000);$y=num($v['y'],-20000,20000);
            if($x<min($z['x1'],$z['x2'])||$x>max($z['x1'],$z['x2'])||$y<min($z['y1'],$z['y2'])||$y>max($z['y1'],$z['y2']))throw new Exception('Marker point is outside its selected zone.');
            $key=$x.':'.$y;if(isset($seen[$key]))throw new Exception('Marker polygon contains duplicate corners.');$seen[$key]=true;$points[]=['x'=>$x,'y'=>$y];
        }
        $n=count($points);
        if($n>1){
            $sum=0;for($i=0;$i<$n;$i++){
                $a=$points[$i];$b=$points[($i+1)%$n];$sum+=$a['x']*$b['y']-$a['y']*$b['x'];
                for($j=$i+2;$j<$n;$j++){if($i===0&&$j===$n-1)continue;if(csPoiSegmentsIntersect($a,$b,$points[$j],$points[($j+1)%$n]))throw new Exception('Polygon edges cross or touch. Click the corners around the outside in order.');}
            }
            if(abs($sum)<2)throw new Exception('Search area has no usable area.');
        }
        $out[]=['objective'=>$objective,'zone'=>$zone,'map'=>$map,'world_map_area'=>$area,'points'=>$points];
    }
    return $out;
}
function csPoiRows($id,$markers){
    $headers=[];$points=[];
    foreach($markers as $i=>$m){
        // Stock outdoor WotLK POIs use floor 0, priority 0, flags 1.
        $headers[]=['QuestID'=>$id,'id'=>$i,'ObjectiveIndex'=>$m['objective'],'MapID'=>$m['map'],'WorldMapAreaId'=>$m['world_map_area'],'Floor'=>0,'Priority'=>0,'Flags'=>1,'VerifiedBuild'=>0];
        foreach($m['points'] as $j=>$p)$points[]=['QuestID'=>$id,'Idx1'=>$i,'Idx2'=>$j,'X'=>$p['x'],'Y'=>$p['y'],'VerifiedBuild'=>0];
    }
    return ['quest_poi'=>$headers,'quest_poi_points'=>$points];
}
function csPoiVerify($id,$old){
    $expected=csPoiRows($id,$old['_poi']??[]);
    foreach($expected as $table=>$rows){
        $cols=$table==='quest_poi'?'QuestID,id,ObjectiveIndex,MapID,WorldMapAreaId,Floor,Priority,Flags,VerifiedBuild':'QuestID,Idx1,Idx2,X,Y,VerifiedBuild';
        $order=$table==='quest_poi'?'id':'Idx1,Idx2';
        $live=q("SELECT $cols FROM acore_world.`$table` WHERE QuestID=? ORDER BY $order FOR UPDATE",[$id])->fetchAll(PDO::FETCH_ASSOC);
        if(count($live)!==count($rows))throw new Exception("Quest #$id has external or missing map markers. No rows changed.");
        foreach($rows as $i=>$v)foreach($v as $k=>$value)if((string)($live[$i][$k]??'')!==(string)$value)throw new Exception("Quest #$id map marker ownership differs. No rows changed.");
    }
}
function csPoiReplace($id,$old,$next){
    csPoiVerify($id,$old);
    if(function_exists('ccReplace'))ccReplace($id,$old,$next);
    $prior=$old['_poi']??[];$markers=csPoiNormalize($next['_poi']??[],$next);
    if($prior===$markers)return;
    if($prior){
        q('DELETE FROM acore_world.quest_poi_points WHERE QuestID=?',[$id]);
        q('DELETE FROM acore_world.quest_poi WHERE QuestID=?',[$id]);
    }
    foreach(csPoiRows($id,$markers) as $table=>$rows)foreach($rows as $r)q(insertSql($table,$r),array_values($r));
    q('INSERT INTO audit(message) VALUES (?)',["CS POI quest $id: ".count($markers)." published markers"]);
}
function csPoiSave(){
    global $db;
    $id=num($_POST['quest_id']??0,900000,999999);
    $raw=$_POST['markers']??'';if(!is_string($raw)||strlen($raw)>65536)throw new Exception('Marker data is too large.');
    $db->beginTransaction();
    $r=q('SELECT status,payload FROM drafts WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r)throw new Exception('Quest not found.');
    $live=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
    // A stale tab cannot overwrite newer changes, including changes in another editor.
    if(!hash_equals(hash('sha256',$r['payload']),$_POST['marker_token']??''))throw new Exception('Quest changed in another editor. Reload Map Markers and try again.');
    $d=$live['_pending_revision']??$live;unset($d['_pending_revision']);
    $markers=csPoiNormalize(json_decode($raw,true,32,JSON_THROW_ON_ERROR),$d);
    if(!empty($d['_collections']))ccStripMarkers($markers,ccMarkers($d['_collections'],csPoiZones()));
    if(($d['_poi']??[])===$markers){$db->commit();$_SESSION['poi_notice']='No marker changes to save.';return;}
    if($markers)$d['_poi']=$markers;else unset($d['_poi']);
    if($r['status']==='published'){
        csPoiVerify($id,$live);
        csSceneStoreRevision($id,$live,$d);
    }else q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($d,JSON_THROW_ON_ERROR),$id]);
    $db->commit();
    $_SESSION['poi_notice']='Map markers saved. Publish the quest or Publish Changes to apply them in game.';
}
function csPoiOnlyRevision($old,$pending){
    if(!is_array($pending))return false;
    $a=$old;$b=$pending;unset($a['_poi'],$b['_poi'],$a['_collections'],$b['_collections']);
    return $a===$b&&(($old['_poi']??[])!==($pending['_poi']??[])||($old['_collections']??[])!==($pending['_collections']??[]));
}
/** Read-only references for editor navigation. Never serialized into native POI or package rows. */
function csPoiReferenceEntries($d){
    $refs=['creature'=>[],'object'=>[]];
    foreach(['starter','ender'] as $role){
        $id=(int)($d[$role]??0);
        if($id>0)$refs['creature'][$id][]=$role;
    }
    for($i=1;$i<=4;$i++){
        $id=(int)($d['RequiredNpcOrGo'.$i]??0);
        if($id&& !empty($d['RequiredNpcOrGoCount'.$i]))$refs[$id>0?'creature':'object'][abs($id)][]='objective:'.($i-1);
    }
    return $refs;
}
function csPoiContains($z,$map,$x,$y){
    return (int)$z['map_id']===(int)$map&&is_finite((float)$x)&&is_finite((float)$y)&&
      $x>=min($z['x1'],$z['x2'])&&$x<=max($z['x1'],$z['x2'])&&
      $y>=min($z['y1'],$z['y2'])&&$y<=max($z['y1'],$z['y2']);
}
function csPoiSpawnZone($zones,$row){
    foreach(['zoneId','areaId'] as $k){
        $id=(int)($row[$k]??0);
        if(isset($zones[$id])&&csPoiContains($zones[$id],$row['map'],$row['x'],$row['y']))return $id;
    }
    $best=0;$area=INF;
    foreach($zones as $id=>$z)if(csPoiContains($z,$row['map'],$row['x'],$row['y'])){
        $a=abs(($z['x2']-$z['x1'])*($z['y2']-$z['y1']));
        if($a>0&&$a<$area){$best=(int)$id;$area=$a;}
    }
    return $best;
}
function csPoiSuggestedZone($d,$zones){
    foreach($d['_poi']??[] as $m)if(isset($zones[$m['zone']]))return (int)$m['zone'];
    foreach(['ender_loc_zone','starter_loc_zone','QuestSortID'] as $k){
        $id=(int)($d[$k]??0);if(isset($zones[$id]))return $id;
    }
    $refs=csPoiReferenceEntries($d);
    // Prefer the turn-in NPC, then starter, then objective spawn locations.
    $ids=array_unique(array_merge([(int)($d['ender']??0),(int)($d['starter']??0)],array_keys($refs['creature'])));
    foreach($ids as $id)if($id>0){
        foreach(q('SELECT map,zoneId,areaId,position_x AS x,position_y AS y FROM acore_world.creature WHERE id=? ORDER BY guid LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC) as $r){
            $zone=csPoiSpawnZone($zones,$r);if($zone)return $zone;
        }
    }
    foreach(array_keys($refs['object']) as $id){
        foreach(q('SELECT map,zoneId,areaId,position_x AS x,position_y AS y FROM acore_world.gameobject WHERE id=? ORDER BY guid LIMIT 100',[$id])->fetchAll(PDO::FETCH_ASSOC) as $r){
            $zone=csPoiSpawnZone($zones,$r);if($zone)return $zone;
        }
    }
    return isset($zones[12])?12:(int)(array_key_first($zones)??0);
}
function csPoiSpawnList($d,$z){
    $refs=csPoiReferenceEntries($d);
    $ids=array_keys($refs['creature'])?:[0];
    $in=implode(',',array_fill(0,count($ids),'?'));
    // Use real map bounds rather than zoneId, which may be 0 or stale.
    $bounds=[(int)$z['map_id'],min($z['x1'],$z['x2']),max($z['x1'],$z['x2']),min($z['y1'],$z['y2']),max($z['y1'],$z['y2'])];
    $where='c.map=? AND c.position_x BETWEEN ? AND ? AND c.position_y BETWEEN ? AND ?';
    $giver='(((t.npcflag | c.npcflag) & 2)<>0 OR EXISTS (SELECT 1 FROM acore_world.creature_queststarter qs WHERE qs.id=c.id))';
    // Prioritize the quest's own NPCs and targets before other quest givers.
    $rows=q("SELECT c.guid,c.id AS entry,t.name,c.position_x AS x,c.position_y AS y,c.position_z AS z,c.phaseMask AS phase,$giver AS giver FROM acore_world.creature c JOIN acore_world.creature_template t ON t.entry=c.id WHERE $where AND (c.id IN ($in) OR $giver) ORDER BY (c.id IN ($in)) DESC,c.guid LIMIT 5001",array_merge($bounds,$ids,$ids))->fetchAll(PDO::FETCH_ASSOC);
    $limited=count($rows)>5000;if($limited)array_pop($rows);
    $out=[];
    foreach($rows as $r){
        $entry=(int)$r['entry'];$roles=$refs['creature'][$entry]??[];
        if((int)$r['giver'])$roles[]='giver';
        $out[]=['key'=>'c:'.$r['guid'],'guid'=>(string)$r['guid'],'entry'=>$entry,'name'=>$r['name'],'x'=>(float)$r['x'],'y'=>(float)$r['y'],'z'=>(float)$r['z'],'phase'=>(int)$r['phase'],'roles'=>array_values(array_unique($roles)),'kind'=>'creature'];
    }
    if($refs['object']){
        $ids=array_keys($refs['object']);$in=implode(',',array_fill(0,count($ids),'?'));
        $rows=q("SELECT c.guid,c.id AS entry,t.name,c.position_x AS x,c.position_y AS y,c.position_z AS z,c.phaseMask AS phase FROM acore_world.gameobject c JOIN acore_world.gameobject_template t ON t.entry=c.id WHERE $where AND c.id IN ($in) ORDER BY c.guid LIMIT 2001",array_merge($bounds,$ids))->fetchAll(PDO::FETCH_ASSOC);
        if(count($rows)>2000){$limited=true;array_pop($rows);}
        foreach($rows as $r)$out[]=['key'=>'o:'.$r['guid'],'guid'=>(string)$r['guid'],'entry'=>(int)$r['entry'],'name'=>$r['name'],'x'=>(float)$r['x'],'y'=>(float)$r['y'],'z'=>(float)$r['z'],'phase'=>(int)$r['phase'],'roles'=>$refs['object'][(int)$r['entry']],'kind'=>'object'];
    }
    return ['spawns'=>$out,'limited'=>$limited];
}
function csPoiNpcApi(){
    if(empty($_SESSION['admin'])){http_response_code(403);exit;}
    header('Content-Type: application/json');header('Cache-Control: no-store');
    try{
        $id=num($_GET['quest']??0,900000,999999);$zone=num($_GET['zone']??0,1,65535);
        $r=q('SELECT payload FROM drafts WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
        if(!$r)throw new Exception('Quest not found.');
        $d=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);$d=$d['_pending_revision']??$d;
        $zones=csPoiZones();$z=$zones[$zone]??throw new Exception('Unknown zone.');
        echo json_encode(csPoiSpawnList($d,$z),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
    }catch(Throwable $e){if($e instanceof PDOException)error_log($e->getMessage());http_response_code(400);echo json_encode(['error'=>$e instanceof PDOException?'NPC lookup failed. Check server logs.':$e->getMessage()]);}
    exit;
}
function csPoiView(){
    $id=num($_GET['quest']??0,900000,999999);
    $r=q('SELECT status,payload FROM drafts WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$r){echo '<h1>Quest not found</h1>';return;}
    $live=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);$d=$live['_pending_revision']??$live;
    echo '<div class="top"><h1>Quest Map Markers</h1><a class="cs-action cs-action-secondary" href="?view=dashboard">← Quest Dashboard</a></div><p>'.h($d['LogTitle']).' · #'.h($id).'</p>';
    if(isset($_SESSION['poi_notice'])){echo '<p class="panel">'.h($_SESSION['poi_notice']).'</p>';unset($_SESSION['poi_notice']);}
    try{$zones=csPoiZones();}catch(Throwable $e){echo '<p class="panel">'.h($e->getMessage()).'</p>';return;}
    try{$suggested=csPoiSuggestedZone($d,$zones);}catch(Throwable $e){$suggested=isset($zones[12])?12:(int)(array_key_first($zones)??0);}
    $data=['zones'=>csZoneNamed($zones),'objectives'=>csPoiObjectives($d),'markers'=>$d['_poi']??[],'quest'=>$id,'suggestedZone'=>$suggested,'collectionMarkers'=>function_exists('ccMarkers')?ccMarkers($d['_collections']??[],$zones):[]];
    $dataJson=json_encode($data,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    ?>
    <link rel="stylesheet" href="quest-poi.css?v=360-test2">
    <section class="panel" id="quest-poi-editor">
      <div class="poi-editor-head"><h2 class="cs-section-title" data-art="map">Marker layout</h2><button type="button" id="poi-expand">Full screen</button></div>
      <div class="poi-fields">
        <label>Objective<select id="poi-objective"></select></label>
        <label>Zone<select id="poi-zone" data-cs-zone-search></select></label>
        <label>Marker type<select id="poi-kind"><option value="point">Single point</option><option value="area">Search area</option></select></label>
      </div>
      <div class="poi-map-tools">
        <button type="button" id="poi-zoom-in" aria-label="Zoom in">Zoom +</button>
        <button type="button" id="poi-zoom-out" aria-label="Zoom out">Zoom −</button>
        <button type="button" id="poi-reset">Reset view</button>
        <button type="button" id="poi-fit">Center on quest NPCs</button>
        <button type="button" id="poi-pan" aria-pressed="false">Pan mode</button>
        <span id="poi-zoom-level" class="muted">100%</span>
      </div>
      <div class="poi-layers">
        <label><input type="checkbox" id="poi-layer-giver" checked><span class="poi-dot poi-giver"></span> Quest givers</label>
        <label><input type="checkbox" id="poi-layer-starter" checked><span class="poi-dot poi-starter"></span> This quest's giver</label>
        <label><input type="checkbox" id="poi-layer-ender" checked><span class="poi-dot poi-ender"></span> Turn-in NPC</label>
        <label><input type="checkbox" id="poi-layer-objective" checked><span class="poi-dot poi-objective"></span> Objective spawns</label>
        <label><input type="checkbox" id="poi-layer-marker" checked><span class="poi-dot poi-marker"></span> Saved markers</label>
      </div>
      <div id="poi-map-wrap">
        <svg id="poi-canvas" viewBox="0 0 1002 668" aria-label="Quest map. Click to place points, drag to pan or move selected corners, scroll to zoom.">
          <image id="poi-map" width="1002" height="668" preserveAspectRatio="none" pointer-events="none"/>
          <g id="poi-saved-layer"></g><g id="poi-npc-layer"></g><g id="poi-draft-layer"></g>
        </svg>
      </div>
      <div class="poi-map-status"><span id="poi-cursor" class="muted">World X/Y: move over the map</span><span id="poi-npc-status" role="status" class="muted">Loading quest NPCs…</span></div>
      <p class="muted poi-hint">Scroll to zoom. Drag the map to pan, click a dot to select its spawn, then use its coordinates. Drag green marker handles to adjust corners. Only the saved marker layout is published.</p>
      <div class="poi-workbench">
        <div class="poi-subpanel">
          <h3>Find a spawn</h3>
          <div class="poi-fields">
            <label>Show<select id="poi-npc-filter"><option value="related">This quest's NPCs / targets</option><option value="all">All visible spawns</option><option value="starter">This quest's giver</option><option value="ender">Turn-in NPC</option><option value="objective">Objective spawns</option><option value="giver">All quest givers</option></select></label>
            <label>Search name, entry or GUID<input id="poi-npc-search" type="search" maxlength="100" placeholder="e.g. 240 or Marshal"></label>
          </div>
          <label>Spawn<select id="poi-npc-select"><option value="">Select a spawn</option></select></label>
          <div id="poi-npc-detail" class="poi-selection muted" aria-live="polite">Select a dot or a spawn from the list.</div>
          <div class="poi-actions"><button type="button" id="poi-npc-center" disabled>Center on spawn</button><button type="button" id="poi-npc-use" disabled class="primary">Use spawn coordinates</button></div>
          <p class="muted">Each GUID is a separate spawn location. Positions are stored locations, not live patrol positions. Phased or event NPCs may not currently be visible in game.</p>
        </div>
        <div class="poi-subpanel">
          <h3>Marker points</h3>
          <div class="poi-fields"><label>World X<input type="number" step="any" id="poi-x"></label><label>World Y<input type="number" step="any" id="poi-y"></label></div>
          <div class="poi-actions"><button type="button" id="poi-coordinate">Use coordinates</button><button type="button" id="poi-undo">Undo point</button></div>
          <details><summary>Paste in-game .gps coordinates</summary><label>GPS output<textarea id="poi-gps" rows="3" placeholder="Map: 0 … X: -9452.32 Y: 64.18 Z: 52.6"></textarea></label><button type="button" id="poi-gps-use">Use GPS point</button></details>
          <p id="poi-status" role="status" class="muted"></p><div id="poi-points"></div>
          <div class="poi-actions"><button type="button" class="primary" id="poi-add">Add marker</button><button type="button" id="poi-cancel">Clear / cancel edit</button></div>
        </div>
      </div>
      <h3>Saved marker layout</h3><div id="poi-list"></div>
      <form method="post" id="poi-form">
        <?php token();?><input type="hidden" name="quest_id" value="<?=h($id)?>"><input type="hidden" name="marker_token" value="<?=h(hash('sha256',$r['payload']))?>"><input type="hidden" name="markers" id="poi-json">
        <button name="action" value="poi_save" class="primary">Save marker layout</button> <a class="cs-action cs-action-secondary" href="?view=dashboard">Return to Quest Dashboard</a>
      </form>
      <p class="muted">Publish from Quest Dashboard with the worldserver stopped and backups taken. Restart worldserver and check the quest on the original client map.</p>
    </section>
    <script type="application/json" id="poi-data"><?= $dataJson ?></script>
    <script src="quest-poi.js?v=370p2"></script>
    <?php
}
