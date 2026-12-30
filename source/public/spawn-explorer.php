<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE. Third-party rights retained.
if(!function_exists('q')){http_response_code(404);exit;}
function sxZones(){
    $path='/opt/creationstudio/map-engine/data/map-manifest.json';
    if(!is_readable($path))return [];
    $out=[];$refs=locationRefs();$names=[];
    foreach($refs['zones']??[] as $v)$names[(int)$v['id']]=$v['name'];
    try{$manifest=psManifest();}catch(Throwable $e){return [];}
    if(!is_array($manifest))return [];
    foreach($manifest as $id=>$z){
        if(!in_array((int)$z['map_id'],[0,1,530,571],true)||$z['x1']==$z['x2']||$z['y1']==$z['y2'])continue;
        $z['name']=$names[$id]??$z['texture']??('Zone '.$id);$out[$id]=$z;
    }
    return $out;
}
function sxAreas($zone,$refs){
    $ids=[$zone=>true];
    foreach($refs['parents']??[] as $id=>$parent){
        $seen=[];$p=(int)$parent;
        while($p>0&&!isset($seen[$p])){
            if($p===$zone){$ids[(int)$id]=true;break;}
            $seen[$p]=true;$p=(int)($refs['parents'][$p]??0);
        }
    }
    return array_keys($ids);
}
function sxScope($zone,$z,$refs){
    $ids=sxAreas($zone,$refs);$marks=implode(',',array_fill(0,count($ids),'?'));
    return ['c.map=? AND c.position_x BETWEEN ? AND ? AND c.position_y BETWEEN ? AND ? AND (c.zoneId IN ('.$marks.') OR c.areaId IN ('.$marks.') OR (c.zoneId=0 AND c.areaId=0))',
        array_merge([(int)$z['map_id'],min($z['x1'],$z['x2']),max($z['x1'],$z['x2']),min($z['y1'],$z['y2']),max($z['y1'],$z['y2'])],$ids,$ids)];
}
function sxReaction($f){
    if(!is_array($f)||!isset($f[1],$f[2]))return 'unknown';
    $enemy=(int)$f[2]&6;$friend=(int)$f[1]&6;
    return $enemy===6?'hostile':($enemy!==0?'mixed':($friend===6?'friendly':($friend!==0?'mixed':'neutral')));
}
function sxLoot($entry){
    // Expand bounded reference groups, preserving raw row chances and source.
    // These are potential drops, not calculated player-specific probabilities.
    $out=[];$queue=[['table'=>'creature_loot_template','entry'=>$entry,'path'=>[]]];$seen=[];$truncated=false;
    while($queue){
        $node=array_shift($queue);$key=$node['table'].':'.$node['entry'];
        if(isset($seen[$key]))continue;
        if(count($seen)>=25){$truncated=true;break;}
        $seen[$key]=true;$t=$node['table']==='creature_loot_template'?'creature_loot_template':'reference_loot_template';
        $args=[$node['entry']];$where='l.Entry=?';
        $rows=q("SELECT l.Item,l.Reference,l.Chance,l.QuestRequired,l.LootMode,l.GroupId,l.MinCount,l.MaxCount,i.name,i.Quality,i.displayid FROM acore_world.`$t` l LEFT JOIN acore_world.item_template i ON i.entry=l.Item WHERE $where ORDER BY l.GroupId,l.Item LIMIT 301",$args)->fetchAll(PDO::FETCH_ASSOC);
        if(count($rows)>300){$truncated=true;$rows=array_slice($rows,0,300);}
        foreach($rows as $r){
            if((int)$r['Reference']>0){
                $ref=(int)$r['Reference'];
                if(count($queue)>=100||count($node['path'])>=5||in_array($ref,$node['path'],true)){$truncated=true;continue;}
                $queue[]=['table'=>'reference_loot_template','entry'=>$ref,'path'=>[...$node['path'],$ref]];
                continue;
            }
            if(count($out)>=300){$truncated=true;break 2;}
            $r['source']=$node['path']?'Reference #'.$node['entry']:'Direct';$out[]=$r;
        }
    }
    return ['rows'=>$out,'truncated'=>$truncated];
}
function sxApi(){
    if(empty($_SESSION['admin'])){http_response_code(403);exit;}
    session_write_close();
    header('Content-Type: application/json');header('Cache-Control: no-store');
    try{
        $mode=$_GET['spawn_explorer_api']??'';
        if(!in_array($mode,['markers','detail'],true))throw new InvalidArgumentException('Invalid operation');
        $zones=sxZones();$zone=num($_GET['zone']??0,1,65535);$z=$zones[$zone]??throw new InvalidArgumentException('Map not available');
        [$where,$params]=sxScope($zone,$z,locationRefs());
        $select='SELECT c.guid,c.id,c.position_x AS x,c.position_y AS y,c.position_z AS z,c.zoneId,c.areaId,c.phaseMask,c.spawnMask,c.spawntimesecs,t.name,t.minlevel,t.maxlevel,t.faction,t.`rank`,t.lootid,t.mingold,t.maxgold,t.ScriptName,t.AIName FROM acore_world.creature c JOIN acore_world.creature_template t ON t.entry=c.id WHERE ';
        $f=json_decode(@file_get_contents('/opt/creationstudio/faction-flags.json')?:'{}',true)?:[];
        if($mode==='markers'){
            $rows=q($select.$where.' ORDER BY c.guid LIMIT 20001',$params)->fetchAll(PDO::FETCH_ASSOC);
            $more=count($rows)>20000;$rows=array_slice($rows,0,20000);
            foreach($rows as &$r){
                $r['reaction']=sxReaction($f[$r['faction']]??null);
                $r['custom']=(int)$r['id']>=900000&&(int)$r['id']<=999999;
                foreach(['lootid','mingold','maxgold','ScriptName','AIName','z','spawntimesecs'] as $k)unset($r[$k]);
            }unset($r);
            $result=['rows'=>$rows,'truncated'=>$more];
        }else{
            $guid=num($_GET['guid']??0,1,4294967295);
            $r=q($select.$where.' AND c.guid=?',[...$params,$guid])->fetch(PDO::FETCH_ASSOC);
            if(!$r){http_response_code(404);echo '{"error":"Spawn not found in selected zone."}';exit;}
            $id=(int)$r['id'];$r['reaction']=sxReaction($f[$r['faction']]??null);
            $r['zone_count']=(int)q('SELECT COUNT(*) FROM acore_world.creature c WHERE '.$where.' AND c.id=?',[...$params,$id])->fetchColumn();
            $r['models']=q('SELECT CreatureDisplayID FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx LIMIT 32',[$id])->fetchAll(PDO::FETCH_COLUMN);
            try{$r['loot']=(int)$r['lootid']>0?sxLoot((int)$r['lootid']):['rows'=>[],'truncated'=>false];}catch(PDOException $e){error_log('Spawn Explorer loot lookup: '.$e->getMessage());$r['loot']=['rows'=>[],'truncated'=>false,'unavailable'=>true];}
            $result=$r;
        }
        echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    }catch(Throwable $e){error_log('Creature Spawn Explorer: '.$e->getMessage());http_response_code($e instanceof InvalidArgumentException?400:500);echo json_encode(['error'=>'Creature lookup failed. Verify map data and server logs.']);}exit;
}
function sxView($embedded=false){
    $zones=sxZones();
    if(!$zones){echo '<h1>Creature Spawn Explorer</h1><p class="panel">Zone maps are unavailable. Install the Maps or Complete profile to use the explorer.</p>';return;}
    $refs=locationRefs();$initial=filter_var($_GET['zone']??12,FILTER_VALIDATE_INT);$viewer=is_file(__DIR__.'/viewer/index.html');
    ?>
<link rel="stylesheet" href="spawn-explorer.css?v=3106">
<section id="sx-root" data-embedded="<?=$embedded?'1':'0'?>" data-viewer="<?=$viewer?'1':'0'?>">
<h1>Creature Spawn Explorer</h1>
<p class="muted">Explore existing spawns in your managed realm.</p>
<div class="sx-filters panel">
<label>Continent<select id="sx-continent"></select></label><label>Zone<select id="sx-zone" data-cs-zone-search></select></label>
<label>Area<select id="sx-area"></select></label>
<label>Level<select id="sx-level"><option value="">All levels</option><?php for($i=1;$i<=80;$i+=10):?><option value="<?=$i?>"><?=$i?> – <?=$i+9?></option><?php endfor;?><option value="81">81 – 85</option></select></label>
<label>Search creature<input id="sx-search" type="search" placeholder="Name or entry ID"></label>
</div>
<div class="sx-map-panel">
<div class="sx-map" id="sx-map"><canvas id="sx-canvas" aria-label="Zone spawn map. Use the creature list below for keyboard selection."></canvas>
<div id="sx-tooltip" class="sx-tooltip" role="tooltip" hidden></div>
<div class="sx-zoom"><button type="button" id="sx-plus" aria-label="Zoom in">+</button><button type="button" id="sx-minus" aria-label="Zoom out">−</button><button type="button" id="sx-reset">Reset</button></div></div>
<div class="sx-legend" id="sx-legend"></div>
<p id="sx-status" class="muted" role="status">Loading zone…</p>
</div>
<div class="sx-detail-grid">
<section class="panel sx-details" id="sx-details"><h2>Creature details</h2><p class="muted">Click a creature marker or choose a creature from the list.</p></section>
<section class="panel sx-viewer"><div class="sx-viewer-head"><h3>3D Preview</h3><select id="sx-model" aria-label="Display model" hidden></select></div><div class="sx-viewer-stage" id="sx-viewer-stage"><p class="muted"><?=$viewer?'Select a creature to preview.':'3D preview requires the Complete profile.'?></p></div></section>
</div>
<section class="panel sx-catalog"><h2 id="sx-list-title">Creatures in selected area</h2><p class="muted" id="sx-list-status"></p><div id="sx-list"></div><button type="button" id="sx-more" hidden>Show more creatures</button></section>
<p class="muted sx-note">Markers show database spawn positions, not live movement. Faction reactions are estimates based on template flags; phase, spawn mode and player reputation may affect visibility and behavior. Custom markers identify the reserved Studio entry range, not proof of ownership.</p>
</section>
<script type="application/json" id="sx-config"><?=json_encode(['zones'=>$zones,'refs'=>$refs,'initial'=>$initial?:12],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<script src="spawn-explorer.js?v=330p41" defer></script>
<?php }
