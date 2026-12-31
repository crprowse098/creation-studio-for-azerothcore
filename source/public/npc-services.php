<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE.
if(!function_exists('q')){http_response_code(404);exit;}
function csNpcRoles(){return ['combat'=>'Combat creature','civilian'=>'Civilian / decorative NPC','actor'=>'Quest / scene actor','vendor'=>'Vendor / quartermaster','trainer'=>'Trainer','banker'=>'Banker'];}
function csNpcDefault(){return ['role'=>'combat','items'=>[],'repair'=>0,'trainer'=>0];}
function csNpcRead($id){return revRead('creature_role',$id)??csNpcDefault();}
function csNpcWrite($id,$d){revWrite('creature_role',$id,$d['role']==='combat'?null:$d);}
function csNpcFlag($d){return match($d['role']){'vendor'=>128|($d['repair']?4096:0),'trainer'=>16,'banker'=>131072,default=>0};}
function csNpcStationary($id){return csNpcRead($id)['role']!=='combat';}
function csNpcService($d){return csNpcFlag($d)!==0;}
function csNpcDefinition($raw){
 if(!is_array($raw)||!isset(csNpcRoles()[$raw['role']??'']))throw new Exception('Choose a valid creature role.');
 $d=csNpcDefault();$d['role']=$raw['role'];
 if($d['role']==='vendor'){
   $items=$raw['items']??[];if(!is_array($items)||count($items)>150)throw new Exception('A vendor can stock at most 150 different items.');
   foreach($items as $item){$item=num($item,1,16777215);if(in_array($item,$d['items'],true))throw new Exception('Duplicate vendor item.');$d['items'][]=$item;}
   $d['repair']=num($raw['repair']??0,0,1);
   // Empty vendor inventories are legitimate, and can be filled in a later revision.
 }elseif($d['role']==='trainer')$d['trainer']=num($raw['trainer']??0,1,16777215);
 return $d;
}
function csNpcValidateRefs($d){
 foreach($d['items'] as $item)if(!q('SELECT entry FROM acore_world.item_template WHERE entry=?',[$item])->fetchColumn())throw new Exception('Vendor item #'.$item.' no longer exists.');
 if($d['trainer']&&(!q('SELECT Id FROM acore_world.trainer WHERE Id=?',[$d['trainer']])->fetchColumn()||!q('SELECT TrainerId FROM acore_world.trainer_spell WHERE TrainerId=? LIMIT 1',[$d['trainer']])->fetchColumn()))throw new Exception('Select an existing trainer with spells.');
}
function csNpcTrainerFingerprint($id){
 $row=q('SELECT Id,Type,Requirement,Greeting FROM acore_world.trainer WHERE Id=?',[$id])->fetch(PDO::FETCH_ASSOC);
 $spells=q('SELECT * FROM acore_world.trainer_spell WHERE TrainerId=? ORDER BY SpellId',[$id])->fetchAll(PDO::FETCH_ASSOC);
 if(!$row||!$spells)throw new Exception('Trainer curriculum is missing.');
 return hash('sha256',json_encode([$row,$spells],JSON_THROW_ON_ERROR));
}
function csNpcPosted(){
 $d=csNpcDefinition($_POST['npc_role']??csNpcDefault());csNpcValidateRefs($d);
 if(csNpcService($d)&&($_POST['npc_public_confirm']??'')!=='1')throw new Exception('Confirm that native NPC services are not restricted to GM accounts.');
 return $d;
}
function csNpcExpectedVendor($d){
 $rows=[];foreach($d['items'] as $slot=>$item)$rows[]=[$slot,$item,0,0,0];return $rows;
}
function csNpcGuard($id,$old,$r=null,$lock=true){
 $vendor=q('SELECT slot,item,maxcount,incrtime,ExtendedCost FROM acore_world.npc_vendor WHERE entry=? ORDER BY slot,item'.($lock?' FOR UPDATE':''),[$id])->fetchAll(PDO::FETCH_NUM);
 $vendor=array_map(fn($row)=>array_map('intval',$row),$vendor);
 $trainer=array_map('intval',q('SELECT TrainerId FROM acore_world.creature_default_trainer WHERE CreatureId=?'.($lock?' FOR UPDATE':''),[$id])->fetchAll(PDO::FETCH_COLUMN));
 if($vendor!==csNpcExpectedVendor($old)||$trainer!==($old['trainer']?[$old['trainer']]:[]))throw new Exception('NPC service records differ from Studio ownership. External vendor or trainer rows are preserved.');
 if($r!==null&&((int)$r['npcflag']&~2)!==csNpcFlag($old))throw new Exception('NPC flags changed outside Studio. Existing NPC services are preserved.');
 if(q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=23 AND SourceGroup=? LIMIT 1',[$id])->fetchColumn())throw new Exception('External vendor conditions require manual review. No service records changed.');
}
function csNpcApply($id,$old,$new){
 csNpcGuard($id,$old);csNpcValidateRefs($new);
 if($old===$new)return;
 q('DELETE FROM acore_world.npc_vendor WHERE entry=?',[$id]);
 q('DELETE FROM acore_world.creature_default_trainer WHERE CreatureId=?',[$id]);
 foreach(csNpcExpectedVendor($new) as $row)q('INSERT INTO acore_world.npc_vendor (entry,slot,item,maxcount,incrtime,ExtendedCost) VALUES (?,?,?,?,?,?)',[$id,...$row]);
 if($new['trainer'])q('INSERT INTO acore_world.creature_default_trainer (CreatureId,TrainerId) VALUES (?,?)',[$id,$new['trainer']]);
 csNpcWrite($id,$new);
}
function csNpcValues($id,$old,$new,$r,$values,$abilities,$loot){
 if($new['role']!==$old['role']&&$r){
   if(creatureQuestRefs($id)||csSceneOwner($id)||psPlacementConflict($id,0,true))throw new Exception('Remove quest assignments before changing this creature role.');
 }
 if($new['role']!=='combat'){
   if($abilities||$loot||($values['mingold']??0)||($values['maxgold']??0))throw new Exception('Non-combat NPCs must have no combat abilities, loot items or money drops. Clear them first.');
   if($r&&($r['ScriptName']||$r['pickpocketloot']||$r['skinloot']))throw new Exception('External scripts or loot require manual review.');
   if($r&&($r['AIName']!==''&&empty(csAiRead($id)['abilities'])))throw new Exception('External AI requires manual review.');
   if($r&&q('SELECT 1 FROM acore_world.creature WHERE id=? AND (MovementType<>0 OR npcflag<>0 OR (phaseMask<>1 AND ?=1)) LIMIT 1',[$id,csNpcService($new)?1:0])->fetchColumn())throw new Exception('Remove patrols, private spawns or per-spawn NPC flags before selecting a stationary role.');
   foreach(q("SELECT payload FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=?",[$id])->fetchAll(PDO::FETCH_COLUMN) as $raw){
     $p=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
     if((!empty($p['quest'])&&($new['role']!==$old['role']||csNpcService($new)))||($p['movement']['mode']??'stationary')!=='stationary'||isset($p['_pending_movement']))throw new Exception('Remove private placements or pending patrols before changing to a stationary role.');
   }
   $values['rank']=0;$values['faction']=35;$values['mingold']=0;$values['maxgold']=0;$values['MovementType']=0;
   $values['unit_flags']=((int)($r['unit_flags']??0))|2;
   $values['npcflag']=((int)($r['npcflag']??0)&2)|csNpcFlag($new);
 }elseif($old['role']!=='combat'){
   $values['unit_flags']=((int)$r['unit_flags'])&~2;
   $values['npcflag']=(int)$r['npcflag']&2;
 }
 return $values;
}
// Search size is independent of the native vendor inventory's 150 slots.
function csNpcSearchPage(array $request): array{
 $term=$request['npc_vendor_search']??'';$filter=$request['category']??'all';
 $classes=['armor'=>[4,null],'cloth'=>[4,1],'leather'=>[4,2],'mail'=>[4,3],'plate'=>[4,4],'shield'=>[4,6],'weapon'=>[2,null],'consumable'=>[0,null],'gem'=>[3,null],'trade'=>[7,null],'recipe'=>[9,null],'glyph'=>[16,null],'mount'=>[15,5]];
 if(!is_string($term)||strlen($term)>100||!is_string($filter)||($filter!=='all'&&!isset($classes[$filter])))throw new Exception('Invalid search.');
 $term=trim($term);$limit=$request['limit']??150;$limit=$limit==='all'?16777215:num($limit,1,16777215);
 $offset=num($request['offset']??0,0,16777215);
 $where=['entry BETWEEN 1 AND 16777215'];$args=[];
 if($term!==''){if(ctype_digit($term)){$where[]='entry=?';$args[]=$term;}else{$where[]='name LIKE ?';$args[]='%'.$term.'%';}}
 if(isset($classes[$filter])){[$class,$sub]=$classes[$filter];$where[]='`class`=?';$args[]=$class;if($sub!==null){$where[]='subclass=?';$args[]=$sub;}}
 $level=num($request['required_level']??0,0,80);if($level){$where[]='RequiredLevel>=?';$args[]=$level;}
 $from=' FROM acore_world.item_template WHERE '.implode(' AND ',$where);
 $total=(int)q('SELECT COUNT(*)'.$from,$args)->fetchColumn();
 $target=min($total,$limit);$take=min(500,max(0,$target-$offset));
 $items=$take?q('SELECT entry,name,Quality,ItemLevel,displayid,BuyPrice,RequiredLevel'.$from." ORDER BY name,entry LIMIT $take OFFSET $offset",$args)->fetchAll(PDO::FETCH_ASSOC):[];
 return ['items'=>$items,'total'=>$total,'target'=>$target,'offset'=>$offset,'has_more'=>$offset+count($items)<$target&&count($items)>0];
}
function csNpcSearch(){
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 session_write_close();
 header('Content-Type: application/json');header('Cache-Control: no-store');
 try{echo json_encode(csNpcSearchPage($_GET),JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);}
 catch(Throwable $e){error_log($e->getMessage());http_response_code(400);echo '{"error":"Item search failed. Check the search values and try again."}';}
 exit;
}
function csNpcForm($d=null){
 $d??=csNpcDefault();$stock=[];
 foreach($d['items'] as $id){$i=q('SELECT entry,name,Quality,ItemLevel,displayid,BuyPrice,RequiredLevel FROM acore_world.item_template WHERE entry=?',[$id])->fetch(PDO::FETCH_ASSOC);$stock[]=$i?:['entry'=>$id,'name'=>'Missing item #'.$id];}
 $trainers=q('SELECT t.Id,t.Type,t.Requirement,t.Greeting FROM acore_world.trainer t WHERE EXISTS (SELECT 1 FROM acore_world.trainer_spell s WHERE s.TrainerId=t.Id) ORDER BY t.Id')->fetchAll(PDO::FETCH_ASSOC);
 ?>
 <section class="guide cs-npc-role" data-npc-role-editor>
  <h3>Creature role &amp; NPC services</h3>
  <label>Role<select name="npc_role[role]" data-npc="role"><?php foreach(csNpcRoles() as $key=>$title):?><option value="<?=h($key)?>" <?=$d['role']===$key?'selected':''?>><?=h($title)?></option><?php endforeach;?></select></label>
  <p data-npc="explanation" class="muted"></p>
  <div data-npc-panel="vendor" hidden>
   <h3>Vendor inventory</h3>
   <p class="muted">Select existing items. Each vendor supports up to 150 distinct inventory items (unlimited quantities). Prices use the items’ existing BuyPrice; the game enforces normal purchase and equip requirements. No original items are changed.</p>
   <div class="boss-fields"><label>Item name or ID<input data-npc="search" placeholder="Search armor, weapons or supplies"></label><label>Category<select data-npc="category"><?php foreach(['all'=>'All categories','armor'=>'All armor','cloth'=>'Cloth armor','leather'=>'Leather armor','mail'=>'Mail armor','plate'=>'Plate armor','shield'=>'Shields','weapon'=>'Weapons','consumable'=>'Consumables','gem'=>'Gems','trade'=>'Trade goods','recipe'=>'Recipes','glyph'=>'Glyphs','mount'=>'Mounts'] as $key=>$label):?><option value="<?=h($key)?>"><?=h($label)?></option><?php endforeach;?></select></label><label>Minimum required level<input data-npc="level" type="number" min="0" max="80" value="0"></label></div>
   <div class="cs-vendor-search-controls"><label>Maximum results <input data-npc="limit" type="number" min="1" max="16777215" value="150" step="1" aria-label="Maximum search results"></label><label><input data-npc="all" type="checkbox"> All</label><button type="button" data-npc="find">Search items</button></div>
   <div class="cs-vendor-workspace">
    <section class="cs-vendor-pane" aria-label="Search results">
     <div class="cs-vendor-heading"><h4>Search results</h4><span data-npc="result-count" class="muted">0 results</span></div>
     <p data-npc="search-status" class="muted cs-vendor-status" role="status">Search for items to add.</p>
     <div data-npc="results" class="cs-vendor-scroll" tabindex="0" role="region" aria-label="Scrollable search results"></div>
     <div class="cs-vendor-pagination" data-npc="pagination" hidden><button type="button" data-npc="prev" aria-label="Previous results page">‹ Previous</button><span data-npc="page-status" class="muted" aria-live="polite"></span><button type="button" data-npc="next" aria-label="Next results page">Next ›</button></div>
     <div class="cs-vendor-actions"><span data-npc="result-selected" class="muted">0 selected</span><button type="button" data-npc="add">Add selected</button><button type="button" data-npc="addall">Add all results</button></div>
    </section>
    <section class="cs-vendor-pane" aria-label="Vendor inventory">
     <div class="cs-vendor-heading"><h4>Stocked items</h4><strong data-npc="count" class="cs-vendor-count">0 / 150</strong></div>
     <label class="cs-vendor-filter">Filter inventory<input data-npc="stock-filter" type="search" placeholder="Item name or ID" autocomplete="off"></label>
     <div data-npc="stock" class="cs-vendor-scroll" tabindex="0" role="region" aria-label="Scrollable vendor inventory"></div>
     <div class="cs-vendor-actions"><span data-npc="stock-selected" class="muted">0 selected</span><button type="button" data-npc="remove" class="cs-vendor-danger">Remove selected</button><button type="button" data-npc="clear" class="cs-vendor-danger">Clear inventory</button></div>
     <div data-npc="stock-fields" hidden></div>
    </section>
   </div>
   <p data-npc="status" class="muted cs-vendor-status" role="status"></p>
   <p class="muted">Inventory edits are saved with the creature; published stock changes only when you publish.</p>
   <label><input type="checkbox" name="npc_role[repair]" value="1" <?=$d['repair']?'checked':''?>> Provide equipment repairs</label>
  </div>
  <div data-npc-panel="trainer" hidden>
   <label>Existing trainer curriculum<select name="npc_role[trainer]"><option value="0">Select a trainer</option><?php foreach($trainers as $t):?><option value="<?=h($t['Id'])?>" <?=(int)$t['Id']===$d['trainer']?'selected':''?>><?=h('#'.$t['Id'].' · Type '.$t['Type'].' · Requirement '.$t['Requirement'].' · '.substr((string)$t['Greeting'],0,80))?></option><?php endforeach;?></select></label>
   <p class="muted">Reuses an existing server curriculum without editing spells or training requirements.</p>
  </div>
  <div data-npc-panel="public" hidden><p class="error">Services are available to eligible players who reach the NPC. GM Island is a location, not a GM-account access control.</p><label><input type="checkbox" name="npc_public_confirm" value="1"> I understand this service is not GM-account restricted.</label></div>
  <script type="application/json" data-npc="initial"><?=json_encode($stock,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?></script>
 </section><link rel="stylesheet" href="npc-services.css?v=380p5"><script src="npc-services.js?v=380p5" defer></script>
 <?php
}
function csNpcGpsPoint($raw){
 if(($raw['gps_confirm']??'')!=='1')throw new Exception('Confirm that these coordinates are a personally scouted standing position.');
 // Legacy island recipes did not carry explicit map/zone/area fields.
 $map=num($raw['gps_map']??1,0,65535);$zone=num($raw['gps_zone']??876,1,65535);$area=num($raw['gps_area']??876,1,65535);
 if(!in_array($map,[0,1,530,571],true))throw new Exception('Exact GPS supports public outdoor-world maps, including buildings; instances are not supported.');
 $island=$map===1&&$zone===876&&$area===876;
 if(!$island){
   $refs=locationRefs();$maps=$refs['areaMaps']??[];$parents=$refs['parents']??[];
   if(!isset($maps[$zone],$maps[$area])||(int)$maps[$zone]!==$map||(int)$maps[$area]!==$map)throw new Exception('Map, zone and area do not match the local client reference data.');
   $a=$area;for($i=0;$i<16&&$a>0&&$a!==$zone;$i++)$a=(int)($parents[$a]??0);
   if($a!==$zone)throw new Exception('The area does not belong to the selected zone.');
 }
 $p=['map'=>$map,'zone'=>$zone,'area'=>$area,'gps_manual'=>true,'quest'=>0];
 $bounds=$island?['x'=>[16000,16500],'y'=>[16000,16500],'z'=>[-20,200]]:['x'=>[-17066.666,17066.666],'y'=>[-17066.666,17066.666],'z'=>[-20000,20000]];
 foreach($bounds+['orientation'=>[0,2*M_PI]] as $key=>[$min,$max]){
   $v=$raw['gps_'.$key]??null;
   if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||$v<$min||$v>$max)throw new Exception('Invalid GPS '.$key.'. Use the exact in-game .gps result.');
   $p[$key]=(float)$v;
 }
 return $p;
}
function csNpcGpsSaved($p){
 $raw=['gps_confirm'=>'1'];foreach(['map','zone','area','x','y','z','orientation'] as $k)$raw['gps_'.$k]=$p[$k]??null;
 return csNpcGpsPoint($raw);
}
// Build the same choices as the placement publisher without reading role
// metadata. Show exclusions, rather than making an owned creature disappear.
function csGpsCandidates($library){
 $eligible=[];$blocked=[];
 foreach($library as $c){
   $entry=(int)$c['entry'];$reason=psPlacementBlockReason($entry,0);
   if($reason===null)$eligible[$entry]=$c;
   else $blocked[$entry]=$c+['reason'=>$reason];
 }
 return [$eligible,$blocked];
}
function csNpcGpsView($id,$library){
 [$eligible,$blocked]=csGpsCandidates($library);
 // Prefill only; the normal form confirmation, server bounds and ownership still apply.
 $prefill=($_GET['gps_prefill']??'')==='1';
 $gpsValues=[];
 if($prefill)foreach(['map','zone','area','x','y','z','orientation'] as $key){
   $v=$_GET['gps_'.$key]??'';
   if(is_scalar($v)&&is_numeric($v)&&is_finite((float)$v))$gpsValues[$key]=(string)$v;
 }
 ?>
 <section class="panel"><h2>Exact GPS placement</h2><p class="muted">Select a custom creature and enter its exact in-game <code>.gps</code> coordinates. This placement method supports indoor and outdoor locations, including areas without a zone map. Standing Z and facing are preserved. Combat-role creatures can use GPS patrols after saving their spawn; service and civilian roles remain stationary. Water, collision and pathfinding are not validated.</p>
 <?php if($id&&!isset($eligible[$id])):?><p class="guide" role="status"><?=h($blocked[$id]['name']??('Creature #'.$id))?> cannot be selected: <?=h($blocked[$id]['reason']??'Published creature template is missing or is outside the custom creature range.')?></p><?php endif;?>
 <?php if(!$eligible):?><p>No eligible published Studio creatures. Review the reasons below, or create a creature in Creature Studio.</p><?php else:?>
 <form method="post" id="cs-npc-gps"><?php token();?><input type="hidden" name="quest" value="0"><input type="hidden" name="gps_island" value="1"><input type="hidden" name="context_method" value="gps">
 <label>Creature<select name="entry" required><option value="" <?=!isset($eligible[$id])?'selected':''?>>Select a creature</option><?php foreach($eligible as $c):?><option value="<?=h($c['entry'])?>" <?=((int)$c['entry']===$id)?'selected':''?>><?=h($c['name'].' — '.$c['entry'])?></option><?php endforeach;?></select></label>
 <?php if($prefill):?><p class="guide" role="status">Coordinates transferred from the zone map. Verify all fields against the in-game .gps output; enter the actual Area ID and standing Z if missing. Use Movement &amp; Patrol after saving to configure combat-role creatures.</p><?php endif;?><div class="guide"><label>Location preset<select id="cs-gps-preset"><option value="">Scouted location (any supported world zone)</option><option value="876" <?=isset($_GET['island'])?'selected':''?>>GM Island · Kalimdor</option></select></label><label>Paste .gps output<textarea id="cs-gps-paste" rows="3" placeholder="Map: 1 … Zone: 876 … Area: 876 … X: … Y: … Z: … Orientation: …"></textarea></label><button type="button" id="cs-gps-import">Import coordinates</button><p id="cs-gps-status" role="status"></p></div>
 <div class="boss-fields"><?php foreach(['map'=>'Map ID','zone'=>'Zone ID','area'=>'Area ID','x'=>'World X','y'=>'World Y','z'=>'Standing Z','orientation'=>'Facing (radians)'] as $key=>$label):?><label><?=h($label)?><input name="gps_<?=$key?>" type="number" step="<?=in_array($key,['map','zone','area'],true)?'1':'any'?>" value="<?=h($gpsValues[$key]??'')?>" required></label><?php endforeach;?><label>Respawn seconds<input name="respawn" type="number" min="1" max="604800" value="60" required></label></div>
 <label><input type="checkbox" name="gps_confirm" value="1" required> I verified this standing position and facing in game.</label><button class="primary" name="action" value="ps_save">Save exact GPS placement draft</button></form>
 <script src="gps-placement.js?v=370p3" defer></script>
 <?php endif;?>
 <?php if($blocked):?><details <?=!$eligible?'open':''?>><summary>Creatures unavailable for public placement (<?=count($blocked)?>)</summary><ul><?php foreach($blocked as $c):?><li><strong><?=h($c['name'].' — '.$c['entry'])?></strong> · <?=h($c['reason'])?></li><?php endforeach;?></ul></details><?php endif;?>
 </section>
 <?php
}

// Opt in to ownership only when the existing native records can be represented
// exactly by Studio. Never rewrite or normalize outside service rows on adoption.
function csNpcAdoption($id,$r,$lock=false){
 if(!$r||csNpcRead($id)['role']!=='combat'||revRead('creature',$id))throw new Exception('Discard pending creature edits before adopting an unowned service.');
 if(!managedCreature($id)||wbOwned($id)||csSceneOwner($id)||creatureQuestRefs($id)||psPlacementConflict($id,0,$lock))throw new Exception('Only independent Studio creatures can adopt services.');
 $flag=(int)$r['npcflag']&~2;$d=csNpcDefault();
 if(in_array($flag,[128,4224],true)){
   $d['role']='vendor';$d['repair']=($flag&4096)?1:0;
   $d['items']=array_map('intval',q('SELECT item FROM acore_world.npc_vendor WHERE entry=? ORDER BY slot,item'.($lock?' FOR UPDATE':''),[$id])->fetchAll(PDO::FETCH_COLUMN));
 }elseif($flag===16){
   $d['role']='trainer';$d['trainer']=(int)q('SELECT TrainerId FROM acore_world.creature_default_trainer WHERE CreatureId=?'.($lock?' FOR UPDATE':''),[$id])->fetchColumn();
 }elseif($flag===131072)$d['role']='banker';
 else throw new Exception('Unsupported or mixed NPC flags. Existing records remain untouched.');
 $d=csNpcDefinition($d);csNpcValidateRefs($d);
 if($r['AIName']!==''||$r['ScriptName']!==''||$r['lootid']||$r['pickpocketloot']||$r['skinloot']||$r['mingold']||$r['maxgold']||$r['MovementType']||((int)$r['unit_flags']&2)!==2||(int)$r['faction']!==35||!empty(csAiRead($id)['abilities'])||!empty(csLootRead($id)['loot']))throw new Exception('Existing service must be a friendly, stationary, non-attackable NPC with no script or loot.');
 if(q('SELECT 1 FROM acore_world.creature WHERE id=? AND (MovementType<>0 OR phaseMask<>1 OR npcflag<>0) LIMIT 1',[$id])->fetchColumn())throw new Exception('Existing private, moving or overridden spawns require manual review.');
 // Check exact slots, stock, cost, trainer and vendor conditions.
 csNpcGuard($id,$d,$r,$lock);
 if($lock){wbAiGuard($id,0,csAiRead($id));wbLootGuard($id,csLootRead($id),true);}
 return ['definition'=>$d,'hash'=>hash('sha256',json_encode([$r,$d],JSON_THROW_ON_ERROR))];
}
function csNpcAdoptView($id,$r){
 if(csNpcRead($id)['role']!=='combat'||!((int)$r['npcflag']&~2))return;
 echo '<section class="guide"><h2>Existing NPC service detected</h2>';
 try{
   $review=csNpcAdoption($id,$r);
   $d=$review['definition'];
   echo '<p>'.h(csNpcRoles()[$d['role']]).' · '.count($d['items']).' vendor items. Adoption registers the existing service without changing its flags, inventory or spawn coordinates.</p>';
   if($d['items'])echo '<p>Item IDs: '.h(implode(', ',$d['items'])).'</p>';
   if((int)$r['rank']!==0)echo '<p class="muted">This NPC currently has a non-normal rank. Publishing a subsequent role edit will normalize it to rank 0 before portable NPC export.</p>';
   echo '<form method="post">';token();
   echo '<input type="hidden" name="cid" value="'.h($id).'"><input type="hidden" name="adopt_hash" value="'.h($review['hash']).'"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped and backup taken.</label><label><input type="checkbox" name="npc_public_confirm" value="1" required> I understand this service is not GM-account restricted.</label><label>Type ADOPT '.h($id).'<input name="adopt_confirm" required></label><button class="primary" name="action" value="cm_adopt_services">Adopt existing NPC service</button></form>';
 }catch(Exception $e){echo '<p class="error">'.h($e instanceof PDOException?'Service review failed. See server logs.':$e->getMessage()).' No service records changed.</p>';}
 echo '</section>';
}
