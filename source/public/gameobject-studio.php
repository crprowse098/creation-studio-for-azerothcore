<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt).
if(!function_exists('q')){http_response_code(404);exit;}
function goStudioTypes(){return [5=>'Decoration',10=>'Quest interaction',9=>'Readable object',3=>'Treasure chest'];}
function goStudioRecord($id,$lock=false){
    $s=q("SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1".($lock?' FOR UPDATE':''),["GO STUDIO $id %"])->fetchColumn();
    return $s===false?null:json_decode(substr($s,strlen("GO STUDIO $id ")),true,512,JSON_THROW_ON_ERROR);
}
function goStudioLog($id,$r){q('INSERT INTO audit(message) VALUES (?)',["GO STUDIO $id ".json_encode($r,JSON_THROW_ON_ERROR|(!empty($r['builder'])?JSON_PRESERVE_ZERO_FRACTION:0))]);}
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

// Preview 3: standalone native objects. Keep legacy quest/portal helpers above
// intact; never activate the former direct-publish endpoints.
// Standalone authoring is deferred for the public 3.8.0 release. Keep
// compiler, ownership and ID-reservation support for existing preview data.
const CS_OBJECT_BUILDER=0;
function goBuilderEnabled(){return (bool)CS_OBJECT_BUILDER;}
function goBuilderRequireEnabled(){if(!goBuilderEnabled())throw new Exception('Standalone Game Object Studio is deferred in 3.8.0. Existing objects and drafts are preserved.');}
const CS_OBJECT_MAX_PLACEMENTS=12;
function goBuilderTypes(){return [5=>'Decoration',3=>'Treasure chest'];}
function goBuilderCatalog($file=null){
 static $cache=null;
 if($file===null&&$cache!==null)return $cache;
 $default=$file===null;
 if($default){
  $files=['/opt/creationstudio/dbc/GameObjectDisplayInfo.dbc',...(glob('/opt/wotlk-assets/????/DBFilesClient/GameObjectDisplayInfo.dbc')?:[])];
  $file=null;foreach($files as $f)if(is_file($f)&&is_readable($f)){$file=$f;break;}
 }
 if(!$file)throw new Exception('Local GameObjectDisplayInfo.dbc is unavailable. Install or repair the local client reference data.');
 $dbc=cdDbc($file,19);if($dbc[2]!==76)throw new Exception('Expected WotLK 3.3.5a GameObjectDisplayInfo layout.');
 $out=[];for($i=0;$i<$dbc[1];$i++){
  $v=unpack('Vid/Vname',substr($dbc[0],20+$i*$dbc[2],8));$name=cdString($dbc,$v['name']);
  if($v['id']&&preg_match('/\.(?:mdx|m2|wmo)$/iD',$name)&&preg_match('//u',$name))$out[$v['id']]=$name;
 }
 if(!$out)throw new Exception('No native object display records available.');
 if($default)$cache=$out;
 return $out;
}
function goBuilderSource($entry,$type,$catalog=null){
 $src=q('SELECT entry,name,type,displayId,size FROM acore_world.gameobject_template WHERE entry=?',[$entry])->fetch(PDO::FETCH_ASSOC);
 $catalog=$catalog??goBuilderCatalog();
 if(!$src||$entry<1||$entry>=900000||!isset(goBuilderTypes()[$type])||(int)$src['type']!==$type||!isset($catalog[(int)$src['displayId']]))
  throw new Exception('Choose an original template of the selected native type with a registered WotLK display.');
 return $src;
}
function goBuilderSources($search,$type){
 $catalog=goBuilderCatalog();$matches=[];
 if($search!=='')foreach($catalog as $id=>$model)if(stripos($model,$search)!==false)$matches[]=$id;
 // All identifiers are validated integers; query bindings are used for values.
 $matches=array_slice($matches,0,300);
 $extra=$matches?' OR displayId IN ('.implode(',',array_fill(0,count($matches),'?')).')':'';
 $rows=q('SELECT entry,name,type,displayId,size FROM acore_world.gameobject_template WHERE entry<900000 AND type=? AND displayId>0 AND (entry=? OR displayId=? OR name LIKE ?'.$extra.') ORDER BY name,entry LIMIT 300',[$type,(int)$search,(int)$search,'%'.$search.'%',...$matches])->fetchAll(PDO::FETCH_ASSOC);
 $out=[];foreach($rows as $row)if(isset($catalog[(int)$row['displayId']])){$out[]=$row+['model'=>$catalog[(int)$row['displayId']]];if(count($out)>=80)break;}
 return $out;
}
function goBuilderSearch(){
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 header('Content-Type: application/json');header('Cache-Control: no-store');
 if(!goBuilderEnabled()){http_response_code(403);echo json_encode(['error'=>'Standalone Game Object Studio is deferred in 3.8.0.']);exit;}
 try{$term=$_GET['object_appearance']??'';if(!is_string($term)||strlen($term)>100)throw new Exception('Invalid search.');
  echo json_encode(goBuilderSources(trim($term),num($_GET['object_type']??5,0,35)),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
 }catch(Throwable $e){http_response_code(400);echo json_encode(['error'=>$e instanceof PDOException?'Appearance search unavailable.':$e->getMessage()],JSON_INVALID_UTF8_SUBSTITUTE);}exit;
}
function goBuilderRecipe($r){
 pkKeys($r,['name','type','appearance','display','size','placements','loot']);
 $r['name']=goStudioCheckText($r['name'],100,'an object name');
 $r['type']=num($r['type'],0,35);if(!isset(goBuilderTypes()[$r['type']]))throw new Exception('Unsupported object type in this preview.');
 $r['appearance']=num($r['appearance'],1,899999);$r['display']=num($r['display'],1,2147483647);$r['size']=goStudioNumber($r['size'],.25,3);
 if(!is_array($r['placements'])||!array_is_list($r['placements'])||count($r['placements'])<1||count($r['placements'])>CS_OBJECT_MAX_PLACEMENTS)throw new Exception('Choose 1–12 placements.');
 $points=[];foreach($r['placements'] as $p){
  pkKeys($p,['map','zone','area','x','y','z','orientation','respawn']);$respawn=num($p['respawn'],5,604800);unset($p['respawn']);
  $p=cpPoint($p)+['respawn'=>$respawn];
  foreach($points as $prior)if($prior['map']===$p['map']&&cpDistance($prior,$p)<.05)throw new Exception('Two placements occupy the same point.');
  $points[]=$p;
 }$r['placements']=$points;
 if(!is_array($r['loot'])||!array_is_list($r['loot'])||count($r['loot'])>16)throw new Exception('Choose at most 16 distinct loot items.');
 if($r['type']===5&&$r['loot'])throw new Exception('Decorations cannot contain loot.');
 if($r['type']===3&&!$r['loot'])throw new Exception('Add at least one loot item to the chest.');
 $seen=[];$loot=[];foreach($r['loot'] as $l){
  pkKeys($l,['item','chance','min','max']);$item=num($l['item'],1,2147483647);
  if(isset($seen[$item]))throw new Exception('Each loot item may appear only once.');$seen[$item]=true;
  $min=num($l['min'],1,255);$max=num($l['max'],$min,255);$chance=goStudioNumber($l['chance'],.01,100);
  $loot[]=['item'=>$item,'chance'=>$chance,'min'=>$min,'max'=>$max];
 }$r['loot']=$loot;return $r;
}
function goBuilderDependencies($r){
 if($r['type']===3)ccAssertOpenProfile();
 $src=goBuilderSource($r['appearance'],$r['type']);
 if((int)$src['displayId']!==$r['display'])throw new Exception('Source appearance changed. Review the draft.');
 foreach($r['loot'] as $l)if(!existsId('item_template','entry',$l['item']))throw new Exception('Loot item #'.$l['item'].' is missing.');
}
function goBuilderPosted(){
 if(!is_string($_POST['object_name']??null)||trim($_POST['object_name'])==='')csFieldFail('object_name','Enter an object name.');
 $type=csFieldNum('object_type',$_POST['object_type']??null,0,35);
 $source=csFieldNum('appearance',$_POST['appearance']??null,1,899999);
 try{$src=goBuilderSource($source,$type);}catch(PDOException $e){throw $e;}catch(Exception $e){csFieldFail('appearance',$e->getMessage());}
 $placements=[];for($i=0;$i<CS_OBJECT_MAX_PLACEMENTS;$i++){
  $k='loc'.$i;if($i>0&&($_POST['use_'.$k]??'')!=='1')continue;
  $p=cpPostedPoint($k.'_');
  $placements[]=$p+['respawn'=>csFieldNum($k.'_respawn',$_POST[$k.'_respawn']??null,5,604800)];
 }
 $loot=[];if($type===3)for($i=0;$i<16;$i++){
  $item=$_POST['loot_item_'.$i]??'';
  if($item==='')continue;
  $loot[]=['item'=>csFieldNum('loot_item_'.$i,$item,1,2147483647),'chance'=>$_POST['loot_chance_'.$i]??null,'min'=>$_POST['loot_min_'.$i]??null,'max'=>$_POST['loot_max_'.$i]??null];
 }
 return goBuilderRecipe(['name'=>$_POST['object_name'],'type'=>$type,'appearance'=>$source,'display'=>(int)$src['displayId'],'size'=>$_POST['size']??null,'placements'=>$placements,'loot'=>$loot]);
}
function goBuilderRows($id,$r){
 $template=goStudioTemplate($id,$r['type'],$r['display'],$r['name'],$r['size']);
 // Native chest interaction: use the verified ordinary interaction lock,
 // not an arbitrary source lock, quest binding, spell or script.
 if($r['type']===3)$template['data0']=CS_COLLECTION_OPEN_LOCK;
 $spawns=[];foreach($r['placements'] as $p){
  $o=$p['orientation'];$spawns[]=['id'=>$id,'map'=>$p['map'],'zoneId'=>$p['zone'],'areaId'=>$p['area'],'spawnMask'=>1,'phaseMask'=>1,'position_x'=>$p['x'],'position_y'=>$p['y'],'position_z'=>$p['z'],'orientation'=>$o,'rotation0'=>0,'rotation1'=>0,'rotation2'=>sin($o/2),'rotation3'=>cos($o/2),'spawntimesecs'=>$p['respawn'],'animprogress'=>255,'state'=>1,'VerifiedBuild'=>12340];
 }
 $loot=[];foreach($r['loot'] as $l)$loot[]=['Entry'=>$id,'Item'=>$l['item'],'Reference'=>0,'Chance'=>$l['chance'],'QuestRequired'=>0,'LootMode'=>1,'GroupId'=>0,'MinCount'=>$l['min'],'MaxCount'=>$l['max'],'Comment'=>'Creation Studio chest '.$id];
 return ['template'=>$template,'gameobject'=>$spawns,'loot'=>$loot];
}
function goBuilderOwned(){
 $out=[];$seen=[];foreach(q("SELECT message FROM audit WHERE message LIKE 'GO STUDIO %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN) as $line){
  if(!preg_match('/^GO STUDIO (9[0-9]{5}) /D',$line,$m))continue;$id=(int)$m[1];if(isset($seen[$id]))continue;$seen[$id]=true;
  $rec=json_decode(substr($line,strlen($m[0])),true,64,JSON_THROW_ON_ERROR);
  if(!empty($rec['builder'])&&empty($rec['portal'])&&empty($rec['deleted']))$out[$id]=$rec;
 }return $out;
}
function goBuilderSnapshot($id,$guids){
 $t=q(csSpawnSelect(['size']).' FROM acore_world.gameobject_template WHERE entry=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
 $sp=q(csSpawnSelect(['position_x','position_y','position_z','orientation','rotation0','rotation1','rotation2','rotation3']).' FROM acore_world.gameobject WHERE id=? ORDER BY guid FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
 $actual=array_map('intval',array_column($sp,'guid'));$expected=array_map('intval',$guids);sort($expected);
 if(!$t||$actual!==$expected)throw new Exception('Object template or placement GUID set changed outside Studio. No rows changed.');
 $scripts=q('SELECT * FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
 $conditions=q('SELECT * FROM acore_world.conditions WHERE (SourceTypeOrReferenceId=4 AND SourceGroup=?) OR (SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=?) OR (SourceTypeOrReferenceId=30 AND SourceGroup=1 AND SourceEntry=?) FOR UPDATE',[$id,$id,$id])->fetchAll(PDO::FETCH_ASSOC);
 if($scripts||$conditions)throw new Exception('External scripts or conditions on this object. No rows changed.');
 $loot=q('SELECT *,CAST(Chance AS DECIMAL(24,12)) AS cs_chance FROM acore_world.gameobject_loot_template WHERE Entry=? ORDER BY Item,Reference FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
 return ['template'=>cpNormalizeRow($t),'gameobject'=>array_map('cpNormalizeRow',$sp),'scripts'=>[],'conditions'=>[],'loot'=>array_map(function($row){$chance=(float)$row['cs_chance'];unset($row['cs_chance']);$row=cpNormalizeRow($row);$row['chance']=$chance;return $row;},$loot)];
}
function goBuilderDifference($saved,$actual){
 $d=cpSnapshotDifference($saved,$actual);
 if($d!==null)return $d;
 $normalize=fn($list)=>array_map(function($row){$row['chance']=(float)$row['chance'];return $row;},$list);
 return pkHash($normalize($saved['loot']))===pkHash($normalize($actual['loot']))?null:'loot changed';
}
function goBuilderGuard($id,$rec){
 $snap=goBuilderSnapshot($id,$rec['guids']);
 if(($diff=goBuilderDifference($rec['snapshot'],$snap))!==null)throw new Exception('Object #'.$id.' differs from Studio ownership ('.$diff.'). No rows changed.');
 ccExternal($id,$snap);
 foreach($rec['guids'] as $guid){
  if(q('SELECT 1 FROM acore_world.smart_scripts WHERE source_type=1 AND entryorguid=? LIMIT 1',[-$guid])->fetchColumn()||q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND SourceId=1 AND SourceEntry=? LIMIT 1',[-$guid])->fetchColumn())throw new Exception('External spawn script or condition.');
  if(ccHasColumn('spawn_group','spawnType')&&q('SELECT 1 FROM acore_world.spawn_group WHERE spawnType=1 AND spawnId=? LIMIT 1',[$guid])->fetchColumn())throw new Exception('External spawn group.');
 }
 foreach(q('SELECT payload FROM drafts')->fetchAll(PDO::FETCH_COLUMN) as $raw){
  $d=json_decode($raw,true,512,JSON_THROW_ON_ERROR);foreach([$d,$d['_pending_revision']??[]] as $v)for($i=1;$i<=4;$i++)if((int)($v['RequiredNpcOrGo'.$i]??0)===-$id)throw new Exception('Object referenced by a Studio quest. Remove the relationship first.');
 }
 return $snap;
}
function goBuilderAvailable($id,$except=0,$allowUnpublished=false){
 if($id<900000||$id>999999)return false;
 $rec=goStudioRecord($id);if($rec&&!($id===$except&&$allowUnpublished&&!empty($rec['builder'])&&!empty($rec['unpublished'])))return false;
 return cpAvailable($id,0,$except,$allowUnpublished);
}
function goBuilderNext(){
 // Use the free common object namespace, including portal and collection reservations.
 for($id=900000;$id<=999999;$id++)if(goBuilderAvailable($id))return $id;
 throw new Exception('No free custom object entry.');
}
function goBuilderPublish($id,$r,$old=null){
 goBuilderRequireEnabled();
 goBuilderDependencies($r);$rows=goBuilderRows($id,$r);$guids=[];$prior=[];
 if($old&&!empty($old['unpublished']))$old=null; // historical record stays reserved through the draft
 if($old){
  $prior=$old['guids'];$snap=goBuilderGuard($id,$old);
  cpUpdate('gameobject_template',$rows['template'],'entry',$id);
  q('DELETE FROM acore_world.gameobject_loot_template WHERE Entry=?',[$id]);
 }else cpInsert('gameobject_template',$rows['template']);
 foreach($rows['gameobject'] as $i=>$sp){
  if(isset($prior[$i])){
   $guid=$prior[$i];$live=null;foreach($snap['gameobject'] as $candidate)if((int)$candidate['guid']===$guid){$live=$candidate;break;}
   $want=cpNormalizeRow($sp);$same=$live&&$want['map']===$live['map'];foreach(['position_x','position_y','position_z'] as $k)if(!$live||abs(csSpawnFloat($want[$k])-$live[$k])>5.1e-13)$same=false;
   if($same&&cpAreaMetadataCorrection($want,$live))$sp['areaId']=$live['areaid'];
   cpUpdate('gameobject',$sp,'guid',$guid);
  }else{
   $guid=num((int)q('SELECT guid FROM acore_world.gameobject ORDER BY guid DESC LIMIT 1 FOR UPDATE')->fetchColumn()+1,1,4294967295);
   cpInsert('gameobject',['guid'=>$guid]+$sp);
  }$guids[]=$guid;
 }
 foreach(array_diff($prior,$guids) as $guid)q('DELETE FROM acore_world.gameobject WHERE guid=? AND id=?',[$guid,$id]);
 foreach($rows['loot'] as $l)cpInsert('gameobject_loot_template',$l);
 $snap=goBuilderSnapshot($id,$guids);
 if(count($snap['loot'])!==count($rows['loot']))throw new Exception('Unexpected chest loot after publishing.');
 ccExternal($id,$snap);
 goStudioLog($id,['builder'=>true,'type'=>$r['type'],'quest'=>0,'name'=>$r['name'],'guid'=>$guids[0],'guids'=>$guids,'recipe'=>$r,'snapshot'=>$snap]);
}
function goBuilderAction($a){
 goBuilderRequireEnabled();
 global $db;$id=csFieldNum('object_id',$_POST['object_id']??null,900000,999999);
 $db->beginTransaction();wcLock();
 $rec=goStudioRecord($id,true);$draft=deployRead('object',$id,true);
 $owned=$rec&&!empty($rec['builder'])&&empty($rec['portal'])&&empty($rec['deleted']);
 $unpublished=$rec&&!empty($rec['builder'])&&empty($rec['portal'])&&!empty($rec['unpublished']);
 if($rec&&!$owned&&!$unpublished)throw new Exception('This ID belongs to another or retired object.');
 $token=$_POST['object_token']??null;
 if(!is_string($token)||!hash_equals(pkHash([$rec,$draft]),$token))throw new Exception('Object or draft changed. Reload and review.');
 if($a==='gob_save'){
  $r=goBuilderPosted();goBuilderDependencies($r);
  if(!$owned&&!goBuilderAvailable($id,$draft?$id:0,$unpublished))csFieldFail('object_id','Object ID already used or reserved. Choose another ID.');
  deployWrite('object',$id,['recipe'=>$r,'base'=>$rec?pkHash($rec):null]);
  $_SESSION['go_notice']='Object draft saved. No world changes made.';
 }elseif($a==='gob_discard'){
  if(!$draft)throw new Exception('No saved draft.');
  deployWrite('object',$id,null);
  if(!$owned){if($unpublished)goStudioLog($id,array_replace($rec,['unpublished'=>false]));wcForget('object',$id);}
  $_SESSION['go_notice']='Draft discarded.';
 }else{
  if(($_POST['offline']??'')!=='1')throw new Exception('Stop the managed worldserver and back up world and Studio databases first.');
  if($a==='gob_publish'){
   if(!$draft||($draft['base']??null)!==($rec?pkHash($rec):null))throw new Exception('Draft must be reviewed again.');
   $r=goBuilderRecipe($draft['recipe']);if(!$owned&&!goBuilderAvailable($id,$id,$unpublished))throw new Exception('Object entry conflict; no rows changed.');
   goBuilderPublish($id,$r,$owned?$rec:null);deployWrite('object',$id,null);
   $_SESSION['go_notice']='Object published. Restart the managed worldserver to test.';
  }elseif(in_array($a,['gob_delete','gob_unpublish'],true)){
   if(!$owned)throw new Exception('Select a published Studio object.');
   if($draft)throw new Exception('Publish or discard pending changes before removing the object.');
   if(($_POST['confirm_delete']??'')!=='DELETE')throw new Exception('Type DELETE to confirm removal from the world.');
   goBuilderGuard($id,$rec);
   q('DELETE FROM acore_world.gameobject_loot_template WHERE Entry=?',[$id]);
   foreach($rec['guids'] as $guid)q('DELETE FROM acore_world.gameobject WHERE guid=? AND id=?',[$guid,$id]);
   q('DELETE FROM acore_world.gameobject_template WHERE entry=?',[$id]);
   $retired=array_replace($rec,['deleted'=>true,'unpublished'=>$a==='gob_unpublish']);goStudioLog($id,$retired);
   if($a==='gob_unpublish')deployWrite('object',$id,['recipe'=>$rec['recipe'],'base'=>pkHash($retired)]);
   else wcForget('object',$id);
   $_SESSION['go_notice']=$a==='gob_unpublish'?'Object unpublished; draft retained.':'Object removed; its ID is retired.';
  }else throw new Exception('Unknown object action.');
 }
 $db->commit();
}
function goBuilderButtons($id,$rec,$draft){
 $token=pkHash([$rec,$draft]);foreach($draft?['gob_publish'=>'Publish','gob_discard'=>'Discard draft']:['gob_unpublish'=>'Unpublish','gob_delete'=>'Delete'] as $action=>$label){
 ?><details><summary class="cs-action <?=in_array($action,['gob_delete','gob_discard','gob_unpublish'],true)?'cs-action-danger':'cs-action-primary'?>"><?=h($label)?></summary><form method="post"><?php token();?><input type="hidden" name="object_id" value="<?=$id?>"><input type="hidden" name="object_token" value="<?=h($token)?>"><?php if($action!=='gob_discard'):?><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; world and Studio backups taken</label><?php endif;?><?php if(in_array($action,['gob_delete','gob_unpublish'],true)):?><label>Type DELETE to confirm world removal<input name="confirm_delete" required pattern="DELETE" autocomplete="off"></label><?php endif;?><button name="action" value="<?=h($action)?>"><?=h($label)?></button></form></details><?php
 }
}
function goStudioView(){
 if(!goBuilderEnabled()){http_response_code(403);echo '<section class="panel"><h1>Game Object Studio</h1><p>Standalone object creation and editing are deferred. Existing objects and drafts are preserved.</p><a class="cs-action cs-action-primary" href="?view=worldcollections">World Collections</a></section>';return;}
 $owned=goBuilderOwned();$drafts=deployList('object');$edit=num($_GET['object']??0,0,999999);$dup=num($_GET['duplicate']??0,0,999999);
 $editor=$edit||$dup||isset($_GET['new']);
 ?><link rel="stylesheet" href="gameobject-studio.css?v=380p3"><?php
 if(isset($_SESSION['go_notice'])){?><p class="panel" role="status"><?=h($_SESSION['go_notice'])?></p><?php unset($_SESSION['go_notice']);}
 if(!$editor){?>
 <div class="top cs-dashboard-heading"><div><h1>Game Object Dashboard</h1><p class="muted">Manage treasure chests and decorative world objects.</p></div><div class="cs-dashboard-actions"><a class="primary cs-create-button" href="?view=objects&amp;new=1">+ Create Object</a></div></div>
 <section class="panel"><h2 class="cs-section-title" data-art="item">Game objects</h2><div class="go-table"><table><thead><tr><th>Name / ID</th><th>Type</th><th>Placements</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php
 $ids=array_unique(array_merge(array_keys($owned),array_keys($drafts)));sort($ids);
 foreach($ids as $id){$rec=$owned[$id]??goStudioRecord($id);$d=$drafts[$id]??null;$r=$d['recipe']??$rec['recipe'];$live=isset($owned[$id]);?>
 <tr id="wc-object-<?=$id?>"><td><strong><?=h($r['name'])?></strong><small>#<?=$id?></small></td><td><?=h(goBuilderTypes()[$r['type']])?></td><td><?=count($r['placements'])?></td><td><span class="cs-status cs-status-<?=$live?'published':'draft'?>"><?=$live?'Published':'Draft'?></span><?=($live&&$d)?' · Unpublished changes':''?></td><td><div class="wc-row-actions"><a class="cs-action cs-action-primary" href="?view=objects&amp;object=<?=$id?>">Edit</a><a class="cs-action cs-action-secondary" href="?view=objects&amp;duplicate=<?=$id?>">Duplicate</a><?php goBuilderButtons($id,$rec,$d);?></div></td></tr><?php
 }if(!$ids){?><tr><td colspan="5" class="muted">No game objects yet.</td></tr><?php }?></tbody></table></div></section><?php return;}
 $selected=$edit?:$dup;
 if($selected&&!isset($owned[$selected])&&!isset($drafts[$selected]))throw new Exception('Select a saved Studio object.');
 $rec=$edit?goStudioRecord($edit):null;$draft=$edit?($drafts[$edit]??null):null;
 $r=$drafts[$selected]['recipe']??$owned[$selected]['recipe']??['name'=>'','type'=>5,'appearance'=>0,'display'=>0,'size'=>1,'placements'=>[],'loot'=>[]];
 $id=$edit?:goBuilderNext();$catalog=cpCatalog();
 $model='';$source=null;$catalogError='';
 try{$displays=goBuilderCatalog();if($r['appearance']){$source=goBuilderSource($r['appearance'],$r['type'],$displays);$model=$displays[$r['display']]??'';}}catch(Throwable $e){$catalogError=$e->getMessage();}
 ?>
 <div class="top"><h1><?=$edit?'Edit Game Object':'Create Game Object'?></h1><a class="cs-action cs-action-secondary" href="?view=objects">← Game Object Dashboard</a></div>
 <?php if($catalogError):?><p class="error"><?=h($catalogError)?></p><?php endif;?>
 <form method="post" id="cp-editor" data-object-editor="1"><?php token();?>
 <input type="hidden" name="object_token" value="<?=h(pkHash([$rec,$draft]))?>">
 <section class="panel"><h2 class="cs-section-title" data-art="item">Identity &amp; appearance</h2>
 <div class="cs-illustrated-form"><div class="cs-form-fields"><div class="grid">
 <label>Object ID<input name="object_id" data-cs-id="object" type="number" min="900000" max="999999" value="<?=$id?>" required <?=$edit?'readonly':''?>></label>
 <label>Name<input name="object_name" value="<?=h($r['name'])?>" maxlength="100" required></label>
 <label>Native object type<select name="object_type"><?php foreach(goBuilderTypes() as $k=>$v):?><option value="<?=$k?>" <?=$k===$r['type']?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label>
 <label>Scale<input name="size" type="number" min=".25" max="3" step="any" value="<?=h($r['size'])?>" required></label></div>
 <label>Find existing template (name, entry, display or model path)<div class="lookup"><input id="go-search" type="search" maxlength="100" placeholder="Chest, tent, fence…"><button type="button" id="go-find">Find appearances</button></div></label>
 <label>Appearance source<select name="appearance" required><option value="">Choose an appearance</option><?php if($source):?><option value="<?=h($source['entry'])?>" data-model="<?=h($model)?>" data-display="<?=h($source['displayId'])?>" selected><?=h($source['name'].' (#'.$source['entry'].' · display '.$source['displayId'].')')?></option><?php endif;?></select></label>
 <p id="go-source-status" role="status" class="muted"><?=h($model)?></p><p class="muted">Native registered display only. No source scripts, loot, quest flags, locks or battlefield behavior are copied. Verify the model and collision in game.</p>
 </div><div class="cs-form-art" data-art="item" aria-hidden="true"></div></div></section>
 <section class="panel" id="go-loot" <?=$r['type']===3?'':'hidden'?>><h2 class="cs-section-title" data-art="item">Chest contents</h2><p class="muted">Existing item IDs only. Each row rolls independently. Shared chest; not personal or quest-only loot.</p><div class="lookup"><input type="search" id="go-item-search" placeholder="Find item by name or ID" aria-label="Find loot item"><button type="button" id="go-item-find">Find items</button></div><label>Search results<select id="go-item-results"><option value="">Choose an item</option></select></label><button type="button" id="go-item-add">Add selected item</button><p id="go-item-status" role="status" class="muted"></p><div class="go-table"><table><thead><tr><th>Item ID</th><th>Chance (%)</th><th>Min</th><th>Max</th></tr></thead><tbody>
 <?php for($i=0;$i<16;$i++):$l=$r['loot'][$i]??[];?><tr data-go-loot-row <?=$i>=max(1,count($r['loot']))?'hidden':''?>><?php foreach(['item'=>['',1,2147483647,1],'chance'=>[100,.01,100,.01],'min'=>[1,1,255,1],'max'=>[1,1,255,1]] as $key=>[$def,$min,$max,$step]):?><td><input aria-label="<?=h(ucfirst($key).' row '.($i+1))?>" type="number" name="loot_<?=$key?>_<?=$i?>" value="<?=h($l[$key]??$def)?>" min="<?=$min?>" max="<?=$max?>" step="<?=$step?>"></td><?php endforeach;?></tr><?php endfor;?></tbody></table></div><button type="button" id="go-add-loot">+ Add loot row</button><p class="muted">Clear an item ID to remove its row. Up to 16 items.</p></section>
 <section class="panel"><h2 class="cs-section-title" data-art="map">Object placements</h2><p class="muted">Place up to 12 copies. Use the zone map for outdoor terrain or paste exact .gps for elevation and facing. This does not validate walls, floors, water or pathfinding.</p>
 <?php for($i=0;$i<CS_OBJECT_MAX_PLACEMENTS;$i++):$p=$r['placements'][$i]??[];$enabled=$i===0||!empty($p);$k='loc'.$i;?>
 <details class="go-placement" data-go-placement="<?=$k?>" <?=$i===0?'open':''?> <?=$enabled?'':'hidden'?>><summary>Placement <?=$i+1?></summary>
 <?php if($i>0):?><label><input type="checkbox" name="use_<?=$k?>" value="1" data-go-use="<?=$k?>" <?=$enabled?'checked':''?>> Include this placement</label><?php endif;?>
 <?php cpLocationEditor($k,'Location and facing',$p,$catalog,$enabled);?>
 <label>Respawn (seconds)<input type="number" name="<?=$k?>_respawn" min="5" max="604800" value="<?=h($p['respawn']??300)?>" required <?=$enabled?'':'disabled'?>></label></details><?php endfor;?>
 <button type="button" id="go-add-placement">+ Add placement</button>
 <label><input type="checkbox" name="gps_confirm" value="1" required> I scouted and reviewed every placement in game.</label></section>
 <button class="primary" name="action" value="gob_save">Save draft</button> <a class="cs-action cs-action-secondary" href="?view=objects">Cancel</a></form>
 <script type="application/json" id="cp-catalog"><?=json_encode($catalog,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?></script><link rel="stylesheet" href="portal-studio.css?v=370p75"><script src="gps-placement.js?v=370p7" defer></script><script src="portal-studio.js?v=380p3" defer></script><script src="gameobject-studio.js?v=380p3" defer></script><?php
}
