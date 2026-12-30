<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE.
if (!function_exists('q')) {http_response_code(404);exit;}
function psLayoutStamp($quest,$rows){return hash('sha256',json_encode([$quest,$rows],JSON_THROW_ON_ERROR));}
function psLayoutNumber($v,$min,$max,$label){
    if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new Exception('Invalid '.$label);
    return (float)$v;
}
function psOrientationDegrees($v){$v=psLayoutNumber($v,0,360,'orientation');return $v==360?0:deg2rad($v);}
// Prepare changes as a single transaction. Existing placement identities, quest
// bindings, phasing, and all unrelated payload keys are never client-controlled.
function psLayoutPrepare($rows,$scene,$changes,$published,$translate=true){
    if(!is_array($changes)||!count($changes)||count($changes)>CS_SCENE_MAX_ACTORS)throw new Exception('Select 1–8 placements to adjust.');
    $byId=[];foreach($rows as $r)$byId[(int)$r['id']]=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
    $moves=[];foreach($changes as $id=>$change){
        if(!isset($byId[$id])||!is_array($change)||array_diff(array_keys($change),['x','y','orientation','manual_z']))throw new Exception('Invalid or unrelated actor placement.');
        $p=$byId[$id];$x=psLayoutNumber($change['x']??null,-20000,20000,'world X');$y=psLayoutNumber($change['y']??null,-20000,20000,'world Y');
        $o=psLayoutNumber($change['orientation']??null,0,2*M_PI,'orientation');if($o>=2*M_PI)$o=0.0;
        $manual=$change['manual_z']??null;
        if($published&&$manual!==null)throw new Exception('Published relocation uses server-validated terrain elevation.');
        $moved=abs($x-(float)$p['x'])>0.000001||abs($y-(float)$p['y'])>0.000001;
        if($moved||$manual!==null){
            $pos=csSceneTerrainPoint((int)$p['zone'],(int)$p['map'],$x,$y);
            if($manual!==null)$pos['z']=psLayoutNumber($manual,-20000,20000,'manual elevation');
        }else $pos=['x'=>(float)$p['x'],'y'=>(float)$p['y'],'z'=>(float)$p['z'],'area'=>(int)($p['area']??0)];
        $pos['orientation']=$o;
        $moves[$id]=$pos;
    }
    // Match existing relocation semantics: moving a controller translates
    // its absolute route targets. Individual non-controller moves do not.
    $lead=$scene['leader']??0;
    if($translate&&csSceneAdvanced($scene)&&isset($moves[$lead])){
        $a=$byId[$lead];$dx=$moves[$lead]['x']-$a['x'];$dy=$moves[$lead]['y']-$a['y'];
        if(abs($dx)>0.000001||abs($dy)>0.000001){
            foreach($scene['lines'] as &$l)foreach(['point','point2'] as $k)if(isset($l[$k]))$l[$k]=csSceneTerrainPoint((int)$a['zone'],(int)$a['map'],$l[$k]['x']+$dx,$l[$k]['y']+$dy);
            unset($l);
        }
    }
    $next=csScenePendingRows($rows,['_scene_moves'=>$moves]);
    if($scene){$actors=csSceneActors($next);$scene=csSceneNormalize($scene,$actors);csSceneAdvancedVerify($scene,$actors);}
    return [$moves,$scene,$next];
}
function psActorLayout(){
    global $db;
    $qid=num($_POST['context_quest']??0,900000,999999);
    $db->beginTransaction();
    $row=q('SELECT status,payload FROM drafts WHERE id=? FOR UPDATE',[$qid])->fetch(PDO::FETCH_ASSOC);
    if(!$row||!in_array($row['status'],['published','draft'],true))throw new Exception('Quest is unavailable.');
    $live=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
    $published=$row['status']==='published';
    if($published&&!csSceneMeta($live))throw new Exception('Published combat placements are read-only.');
    $base=q("SELECT * FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.quest')) AS UNSIGNED)=? ORDER BY id FOR UPDATE",[$qid])->fetchAll(PDO::FETCH_ASSOC);
    if(!hash_equals(psLayoutStamp($row,$base),(string)($_POST['layout_stamp']??'')))throw new Exception('Scene changed since this page loaded. Reload before saving placements.');
    if(!count($base)||count($base)>CS_SCENE_MAX_ACTORS)throw new Exception('Visual layout supports up to eight actors.');
    if(!$published)foreach($base as $r)if(!empty($r['guid']))throw new Exception('Unexpected published placement.');
    $pending=$published?csScenePublishedDraft($live):$live;
    if($published)csSceneRevisionRows($base,$pending);
    $rows=$published?csScenePendingRows($base,$pending):$base;
    $raw=$_POST['layout_changes']??'';
    if(!is_string($raw)||strlen($raw)>12000)throw new Exception('Invalid placement changes.');
    [$moves,$scene,$next]=psLayoutPrepare($rows,csSceneMeta($pending),json_decode($raw,true,512,JSON_THROW_ON_ERROR),$published);
    if($scene)$pending['_scene']=$scene;
    if($published){
        foreach($moves as $id=>$pos)$pending['_scene_moves'][$id]=array_replace($pending['_scene_moves'][$id]??[],$pos);
        csSceneStoreRevision($qid,$live,$pending);
    }else{
        foreach($next as $r)if(isset($moves[$r['id']]))q('UPDATE placement_drafts SET payload=? WHERE id=? AND guid IS NULL',[$r['payload'],$r['id']]);
        q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($pending,JSON_THROW_ON_ERROR),$qid]);
    }
    $db->commit();
    $_SESSION['scene_notice']=$published?'Actor layout saved as unpublished changes. Publish Changes from the Quest Dashboard.':'Actor layout saved. Existing scene dialogue and timeline retained.';
}
function psLayoutView($quest,$row,$base,$points,$scene,$zones,$published){
    if(!$quest||!$points||count($points)>CS_SCENE_MAX_ACTORS)return;
    $config=['actors'=>$points,'zones'=>$zones,'leader'=>$scene['leader']??$points[0]['placement'],'radius'=>$scene['radius']??null,'completion'=>$scene['completion_radius']??null,'limit'=>$scene?(csSceneAdvanced($scene)?CS_SCENE_ADVANCED_RANGE:12):CS_SCENE_ADVANCED_RANGE,'hasScene'=>(bool)$scene,'published'=>$published];
    // Retain unsaved edits after a validation rejection, but never replay a stale revision.
    if(($_POST['action']??'')==='ps_actor_layout'&&(int)($_POST['context_quest']??0)===$quest&&is_string($_POST['layout_stamp']??null)&&hash_equals(psLayoutStamp($row,$base),$_POST['layout_stamp'])&&is_string($_POST['layout_changes']??null)&&strlen($_POST['layout_changes'])<=12000){
        $attempt=json_decode($_POST['layout_changes'],true);if(is_array($attempt))$config['attempt']=$attempt;
    }
    ?>
    <section class="panel" id="actor-layout" data-config="<?=h(json_encode($config,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE))?>">
      <h2 class="cs-section-title" data-art="map">Visual Actor Placement</h2>
      <p class="muted">Select an actor, drag to reposition or drag its arrow to rotate. Changes stay in this editor until Save actor layout. Terrain is not collision, liquid or pathfinding validation.</p>
      <form method="post" id="actor-layout-form"><?php token();?>
        <input type="hidden" name="context_quest" value="<?=h($quest)?>">
        <input type="hidden" name="layout_stamp" value="<?=h(psLayoutStamp($row,$base))?>">
        <input type="hidden" name="layout_changes" id="al-changes">
        <div class="al-toolbar">
          <label>Center on<select id="al-anchor"></select></label>
          <label>Map view<select id="al-view"><option value="local">Wide yard grid (240 yd)</option><option value="close">Close yard grid (120 yd)</option><option value="zone">Zone overview</option></select></label>
          <label><input type="checkbox" id="al-background" checked> Zone map background</label>
          <label><input type="checkbox" id="al-lock" checked> Lock anchor position</label>
          <button type="button" id="al-recenter">Center on selected actor</button><button type="button" id="al-reset">Reset unsaved changes</button>
        </div>
        <div class="al-layout">
          <div><div id="al-map"></div><p id="al-cursor" class="muted">Move cursor over the map for world X/Y.</p></div>
          <div class="guide al-details">
            <label>Selected actor<select id="al-selected"></select></label>
            <div id="al-actor-list" class="al-actors"></div>
            <div class="grid">
              <label>World X<input id="al-x" type="number" step="any"></label>
              <label>World Y<input id="al-y" type="number" step="any"></label>
              <label>Elevation Z<input id="al-z" type="number" step="any" <?=$published?'readonly':''?>></label>
              <label>Facing (radians)<input id="al-radians" type="number" min="0" max="6.283185307179586" step="any"></label>
              <label>Facing (degrees)<input id="al-degrees" type="number" min="0" max="360" step="any"></label>
              <label>Rotate (counterclockwise)<input id="al-rotation" type="range" min="0" max="360" step="0.1"></label>
            </div>
            <?php if(!$published):?><label><input type="checkbox" id="al-manual"> Use scouted Z (manual override)</label><?php endif;?>
            <button type="button" id="al-apply">Apply coordinates &amp; facing</button>
            <div class="grid"><label>Face actor<select id="al-face"></select></label><button type="button" id="al-face-apply">Face selected target</button></div>
            <label>Paste .gps output<textarea id="al-gps" rows="3" placeholder="Map: 0 …&#10;X: -9085.746 Y: 309.68887 Z: 94.22346 Orientation: 2.907907"></textarea></label>
            <button type="button" id="al-import">Import GPS into fields</button>
            <p class="muted">Import, review, then apply. Existing actors remain in their original zone. Moving the scene controller shifts saved route destinations; other actor moves keep routes fixed.</p>
            <p id="al-status" role="status"></p>
            <div id="al-warnings" class="muted"></div>
          </div>
        </div>
        <button class="primary" id="al-save" name="action" value="ps_actor_layout" disabled>Save actor layout</button>
        <span id="al-count" class="muted"></span>
      </form>
    </section>
    <link rel="stylesheet" href="actor-placement.css?v=3400">
    <?php
}
