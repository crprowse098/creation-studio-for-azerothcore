<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt).
if(!function_exists('q')){http_response_code(404);exit;}
function goStudioTypes(){return [5=>'Decoration',10=>'Quest interaction',9=>'Readable object',3=>'Treasure chest'];}
function goStudioRecord($id,$lock=false){
    $s=q("SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1".($lock?' FOR UPDATE':''),["GO STUDIO $id %"])->fetchColumn();
    return $s===false?null:json_decode(substr($s,strlen("GO STUDIO $id ")),true,512,JSON_THROW_ON_ERROR);
}
function goStudioLog($id,$r){q('INSERT INTO audit(message) VALUES (?)',["GO STUDIO $id ".json_encode($r,JSON_THROW_ON_ERROR)]);}
function goStudioTemplate($id,$type,$display,$name,$size,$quest=0){
    if(!isset(goStudioTypes()[$type]))throw new Exception('Unsupported game object type.');
    $r=['entry'=>$id,'type'=>$type,'displayId'=>$display,'name'=>$name,'size'=>$size,'AIName'=>'','ScriptName'=>'','VerifiedBuild'=>12340];
    for($i=0;$i<24;$i++)$r['data'.$i]=0;
    if($type===10)$r['data1']=$quest;
    if($type===9)$r['data0']=$id;
    if($type===3){$r['data1']=$id;$r['data3']=1;}
    return $r;
}
function goStudioCheckText($v,$max,$label){
    if(!is_string($v)||!preg_match('//u',$v)||strlen(trim($v))<1||strlen($v)>$max||str_contains($v,"\0"))throw new Exception("Enter $label (maximum $max UTF-8 bytes).");
    return trim($v);
}
function goStudioNumber($v,$min,$max){
    if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new Exception('Invalid placement or size.');
    return (float)$v;
}
function goStudioPoint(){
    $zone=num($_POST['zone']??0,1,65535);$manifest=psManifest();$m=$manifest[$zone]??throw new Exception('Select an available outdoor zone.');
    $map=num($m['map_id'],0,65535);
    if(!in_array($map,[0,1,530,571],true))throw new Exception('Choose an outdoor continent.');
    $o=goStudioNumber($_POST['orientation']??0,0,6.2831854);
    $p=csSceneTerrainPoint($zone,$map,goStudioNumber($_POST['x']??null,-20000,20000),goStudioNumber($_POST['y']??null,-20000,20000));
    return ['map'=>$map,'zoneId'=>$zone,'areaId'=>$p['area'],'position_x'=>$p['x'],'position_y'=>$p['y'],'position_z'=>$p['z'],'orientation'=>$o,'rotation0'=>0,'rotation1'=>0,'rotation2'=>sin($o/2),'rotation3'=>cos($o/2)];
}
function goStudioMatches($want,$actual){
    if(count($want)!==count($actual))return false;
    foreach($want as $k=>$v){
        if(!array_key_exists($k,$actual))return false;
        if(preg_match('/^(position_[xyz]|orientation|rotation[0-3]|size)$/',$k)){if(abs((float)$v-(float)$actual[$k])>0.02)return false;}
        elseif((string)$v!==(string)$actual[$k])return false;
    }
    return true;
}
function goStudioSnapshot($id,$guid,$type){
    $t=q('SELECT * FROM acore_world.gameobject_template WHERE entry=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
    $sp=q('SELECT * FROM acore_world.gameobject WHERE id=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
    if(!$t||count($sp)!==1||(int)$sp[0]['guid']!==$guid)throw new Exception('Game object template or its single spawn is missing or changed.');
    $out=['template'=>$t,'spawn'=>$sp[0]];
    if($type===9){$pg=q('SELECT * FROM acore_world.page_text WHERE ID=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);if(!$pg)throw new Exception('Readable page missing.');$out['page']=$pg;}
    if($type===3){$loot=q('SELECT * FROM acore_world.gameobject_loot_template WHERE Entry=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);if(count($loot)!==1)throw new Exception('Managed chest loot changed.');$out['loot']=$loot[0];}
    return $out;
}
function goStudioAssertLive($id,$rec){
    if(!empty($rec['portal']))throw new Exception('Manage this object in Portal Studio.');
    $actual=goStudioSnapshot($id,(int)$rec['guid'],(int)$rec['type']);
    foreach($rec['snapshot'] as $key=>$r)if(!isset($actual[$key])||!goStudioMatches($r,$actual[$key]))throw new Exception('Live object differs from the Studio ownership snapshot; no rows changed.');
}
function goStudioValidateQuest($d,$qid){
    for($i=1;$i<=4;$i++){
        $entry=-(int)($d['RequiredNpcOrGo'.$i]??0);
        if($entry<900000||$entry>999999)continue;
        $r=goStudioRecord($entry,true);if(!$r)continue;
        if((int)$r['type']!==10||(int)$r['quest']!==(int)$qid||(int)($d['RequiredNpcOrGoCount'.$i]??0)!==1)throw new Exception("Object $entry is a Studio object. Use a quest interaction bound to this quest, quantity 1.");
        goStudioAssertLive($entry,$r);
        for($j=$i+1;$j<=4;$j++)if((int)($d['RequiredNpcOrGo'.$j]??0)===-$entry)throw new Exception('Use each quest interaction object once.');
    }
}
function goStudioAction($action){
    global $db;
    if(($_POST['offline']??'')!=='1')throw new Exception('Stop the managed worldserver and back up the world and Studio databases.');
    $id=num($_POST['object_id']??0,900000,999999);
    $p=goStudioPoint();$db->beginTransaction();
    if($action==='go_create'){
        $type=num($_POST['object_type']??0,0,35);if(!isset(goStudioTypes()[$type]))throw new Exception('Choose an object type.');
        $name=goStudioCheckText($_POST['object_name']??null,100,'an object name');
        $source=num($_POST['appearance']??0,1,2147483647);
        $src=q('SELECT entry,displayId,type FROM acore_world.gameobject_template WHERE entry=?',[$source])->fetch(PDO::FETCH_ASSOC);
        if(!$src||(int)$src['displayId']<1||(int)$src['type']!==$type)throw new Exception('Select an existing template of the same object type for its original client appearance.');
        if(goStudioRecord($id,true)||q('SELECT 1 FROM acore_world.gameobject_template WHERE entry=? FOR UPDATE',[$id])->fetchColumn()||q('SELECT 1 FROM acore_world.gameobject WHERE id=? LIMIT 1 FOR UPDATE',[$id])->fetchColumn())throw new Exception('Object entry is used or previously reserved.');
        $quest=0;$size=goStudioNumber($_POST['size']??1,0.25,3);
        if($type===10){
            $quest=num($_POST['quest_id']??0,900000,999999);
            $draft=q('SELECT status FROM drafts WHERE id=? FOR UPDATE',[$quest])->fetchColumn();
            if($draft!=='draft')throw new Exception('Save an unpublished quest draft first, then bind this object to its ID.');
            if(existsId('quest_template','ID',$quest))throw new Exception('Quest already exists in the world.');
        }
        $row=goStudioTemplate($id,$type,(int)$src['displayId'],$name,$size,$quest);
        if($type===9){
            if(q('SELECT 1 FROM acore_world.page_text WHERE ID=? FOR UPDATE',[$id])->fetchColumn()||q('SELECT 1 FROM acore_world.gameobject_template WHERE type=9 AND data0=? LIMIT 1',[$id])->fetchColumn())throw new Exception('Page ID already reserved; choose another object ID.');
            $page=['ID'=>$id,'Text'=>goStudioCheckText($_POST['page']??null,4000,'page text'),'NextPageID'=>0,'VerifiedBuild'=>12340];
            q(insertSql('page_text',$page),array_values($page));
        }
        if($type===3){
            if(q('SELECT 1 FROM acore_world.gameobject_loot_template WHERE Entry=? LIMIT 1 FOR UPDATE',[$id])->fetchColumn()||q('SELECT 1 FROM acore_world.gameobject_template WHERE type=3 AND data1=? LIMIT 1',[$id])->fetchColumn())throw new Exception('Loot ID already reserved; choose another object ID.');
            $item=num($_POST['loot_item']??0,1,2147483647);$qty=num($_POST['loot_count']??1,1,20);
            if(!existsId('item_template','entry',$item))throw new Exception('Unknown loot item.');
            $loot=['Entry'=>$id,'Item'=>$item,'Reference'=>0,'Chance'=>100,'QuestRequired'=>0,'LootMode'=>1,'GroupId'=>0,'MinCount'=>$qty,'MaxCount'=>$qty,'Comment'=>'Creation Studio chest'];
            q(insertSql('gameobject_loot_template',$loot),array_values($loot));
        }
        q(insertSql('gameobject_template',$row),array_values($row));
        // Explicit GUID allocation works on both auto-increment and manually keyed realm tables.
        $last=q('SELECT guid FROM acore_world.gameobject ORDER BY guid DESC LIMIT 1 FOR UPDATE')->fetchColumn();
        $guid=num((int)$last+1,1,4294967295);
        $spawn=['guid'=>$guid,'id'=>$id,'spawnMask'=>1,'phaseMask'=>1,'spawntimesecs'=>300,'animprogress'=>255,'state'=>1,'VerifiedBuild'=>12340]+$p;
        q(insertSql('gameobject',$spawn),array_values($spawn));
        $rec=['type'=>$type,'quest'=>$quest,'name'=>$name,'guid'=>$guid,'snapshot'=>goStudioSnapshot($id,$guid,$type)];
        goStudioLog($id,$rec);
        $_SESSION['go_notice']="Object $id published at spawn GUID $guid. Restart the managed worldserver.".($quest?" Before starting it, edit quest $quest and add objective -$id, count 1; publish the quest.":'');
    }elseif($action==='go_move'){
        $rec=goStudioRecord($id,true);if(!$rec)throw new Exception('Only Studio-managed objects can be moved.');
        goStudioAssertLive($id,$rec);
        $set=implode(',',array_map(fn($k)=>chr(96).$k.chr(96).'=?',array_keys($p)));
        q("UPDATE acore_world.gameobject SET $set WHERE guid=? AND id=?",array_merge(array_values($p),[$rec['guid'],$id]));
        $rec['snapshot']=goStudioSnapshot($id,(int)$rec['guid'],(int)$rec['type']);
        goStudioLog($id,$rec);$_SESSION['go_notice']="Object $id relocated. Restart the managed worldserver.";
    }else throw new Exception('Unknown object operation.');
    $db->commit();
}
function goStudioView(){
    global $error;
    $records=[];
    foreach(q("SELECT message FROM audit WHERE message LIKE 'GO STUDIO %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN) as $line){
        if(!preg_match('/^GO STUDIO ([0-9]{6}) /',$line,$m))continue;$id=(int)$m[1];
        if(!isset($records[$id]))$records[$id]=json_decode(substr($line,strlen($m[0])),true,512,JSON_THROW_ON_ERROR);
    }
    $records=array_filter($records,fn($r)=>empty($r['portal']));
    $edit=isset($_GET['object'])?num($_GET['object'],900000,999999):0;$r=$records[$edit]??null;
    $manifest=[];if(is_readable('/opt/creationstudio/map-engine/data/map-manifest.json'))try{$manifest=psManifest();}catch(Throwable $e){}
    $id=900000;while(goStudioRecord($id)||existsId('gameobject_template','entry',$id)){if(++$id>999999)break;}
    $search=isset($_GET['appearance_search'])&&is_string($_GET['appearance_search'])?substr(trim($_GET['appearance_search']),0,80):'';
    $templates=$search!==''?q("SELECT entry,name,type,displayId FROM acore_world.gameobject_template WHERE (entry=? OR name LIKE ?) AND type IN (3,5,9,10) AND displayId>0 ORDER BY name,entry LIMIT 60",[(int)$search,'%'.$search.'%'])->fetchAll(PDO::FETCH_ASSOC):[];
    ?>
    <h1>Game Object Studio</h1>
    <p class="muted">Create and position original objects using existing WotLK client appearances. Preview writes are transactional and managed per realm.</p>
    <?php if(isset($_SESSION['go_notice'])):?><p class="guide" role="status"><?=h($_SESSION['go_notice'])?></p><?php unset($_SESSION['go_notice']);endif;?>
    <section class="panel"><h2 class="cs-section-title" data-art="item">Managed objects</h2><table><thead><tr><th>Entry / name</th><th>Type</th><th>Spawn</th><th>Quest</th><th>Actions</th></tr></thead><tbody>
    <?php foreach($records as $key=>$obj):?><tr><td><?=h($key.' — '.$obj['name'])?></td><td><?=h(goStudioTypes()[$obj['type']])?></td><td><?=h($obj['guid'])?></td><td><?=h($obj['quest']?:'—')?></td><td><a class="cs-action cs-action-primary" href="?view=objects&amp;object=<?=h($key)?>">Relocate</a><?php if($obj['quest']):?> · <a class="cs-action cs-action-primary" href="?edit=<?=h($obj['quest'])?>">Edit quest</a><?php endif;?></td></tr><?php endforeach;?>
    <?php if(!$records):?><tr><td colspan="5">No objects created yet.</td></tr><?php endif;?></tbody></table>
    <p class="muted">Keep ownership records when uninstalling. Deletion and published template edits are not enabled in this preview; restore the world backup for a clean test reset.</p></section>
    <?php if(!$manifest):?><section class="panel">Object placement needs the Maps or Complete installation profile and terrain data.</section><?php return;endif;?>
    <?php if(!$r):?><section class="panel"><h2 class="cs-section-title" data-art="reference">Find an appearance</h2><form method="get"><input type="hidden" name="view" value="objects"><div class="lookup"><input name="appearance_search" value="<?=h($search)?>" placeholder="Name or existing object entry"><button>Search</button></div></form>
    <?php if($search!==''):?><table><thead><tr><th>Appearance source</th><th>Type</th><th></th></tr></thead><tbody><?php foreach($templates as $t):?><tr><td><?=h($t['entry'].' — '.$t['name'])?></td><td><?=h(goStudioTypes()[$t['type']])?></td><td><button type="button" data-go-appearance="<?=h($t['entry'])?>" data-go-type="<?=h($t['type'])?>">Use appearance</button></td></tr><?php endforeach;?></tbody></table><?php endif;?></section><?php endif;?>
    <section class="panel" id="go-editor"><h2 class="cs-section-title" data-art="item"><?=$r?'Relocate '.$edit:'Create and publish object'?></h2>
    <form method="post" id="go-form"><?php token();?>
    <?php if($r):?><input type="hidden" name="object_id" value="<?=h($edit)?>"><p><?=h($r['name'])?> · <a class="cs-action cs-action-primary" href="?view=objects">New object</a></p><?php else:?>
    <div class="cs-illustrated-form"><div class="cs-form-fields"><div class="grid"><label>New entry<input name="object_id" type="number" min="900000" max="999999" value="<?=h($id)?>" required></label><label>Name<input name="object_name" maxlength="100" required></label><label>Object type<select name="object_type"><?php foreach(goStudioTypes() as $k=>$v):?><option value="<?=h($k)?>"><?=h($v)?></option><?php endforeach;?></select></label><label>Appearance source entry<input name="appearance" type="number" min="1" required></label><label>Scale<input name="size" type="number" min=".25" max="3" step=".05" value="1" required></label></div>
    <div class="guide" data-go-type="10"><label>Bound quest draft ID<input name="quest_id" type="number" min="900000" max="999999"></label><p>Native quest interaction; add the new entry as a negative object objective with count 1. The object exists in the shared world; credit requires the active quest.</p></div>
    <div class="guide" data-go-type="9"><label>Readable page<textarea name="page" maxlength="4000"></textarea></label></div>
    <div class="guide" data-go-type="3"><label>Loot item entry<input name="loot_item" type="number" min="1"></label><label>Quantity<input name="loot_count" type="number" min="1" max="20" value="1"></label><p>Shared consumable chest, 5 minute respawn; not personal or one-time quest loot.</p></div>
    </div><div class="cs-form-art" data-art="item" aria-hidden="true"></div></div>
    <?php endif;?>
    <h3 class="cs-section-title" data-art="map">Outdoor placement</h3><p>Click a zone map or enter coordinates from .gps. Terrain supplies height; choose open dry ground (building/water collision is not checked).</p>
    <label>Zone<select id="go-zone" name="zone"><?php foreach($manifest as $z=>$m):if(!in_array((int)$m['map_id'],[0,1,530,571],true))continue;?><option value="<?=h($z)?>" <?=((int)($r['snapshot']['spawn']['zoneId']??0)===(int)$z)?'selected':''?>><?=h($m['name']??$z)?></option><?php endforeach;?></select></label>
    <img id="go-map" alt="Click to choose object location" style="width:100%;max-width:880px;cursor:crosshair;border:1px solid #526078">
    <div class="grid"><?php foreach(['x'=>'position_x','y'=>'position_y','orientation'=>'orientation'] as $k=>$field):?><label><?=h($k==='orientation'?'Facing (radians)':strtoupper($k))?><input name="<?=h($k)?>" type="number" step="any" value="<?=h($r['snapshot']['spawn'][$field]??($k==='orientation'?0:''))?>" required></label><?php endforeach;?></div><p id="go-map-status" role="status"></p>
    <label><input type="checkbox" name="offline" value="1" required> Managed worldserver stopped; world and Studio database backups verified.</label>
    <button class="primary" name="action" value="<?=$r?'go_move':'go_create'?>"><?=$r?'Publish relocation':'Publish object and spawn'?></button></form></section>
    <script src="gameobject-studio.js?v=330p41" defer></script>
    <?php
}
