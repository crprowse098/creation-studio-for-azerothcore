<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
if(!function_exists('q')){http_response_code(404);exit;}
require_once __DIR__.'/worldboss-movement.php';
require_once __DIR__.'/worldboss-ai.php';
function wbScale($value){if(!is_scalar($value)||!is_numeric($value)||!is_finite((float)$value)||(float)$value<0.1||(float)$value>10)throw new Exception('Model scale must be between 0.1 and 10.');return (float)$value;}
function wbCurrentScale($id,$combat){try{$value=q('SELECT DisplayScale FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx LIMIT 1',[$id])->fetchColumn();if(is_numeric($value)&&is_finite((float)$value)&&(float)$value>0)return (float)$value;}catch(Throwable $e){error_log('World boss scale lookup failed for '.$id.': '.$e->getMessage());}return null;}
function wbScaleLabel($value){return $value===null?'Unavailable':h($value).'×';}
function wbApplyScale($id,$scale){q('UPDATE acore_world.creature_template_model SET DisplayScale=? WHERE CreatureID=?',[$scale,$id]);}

function wbLootRows($raw){
 if(!is_array($raw)||count($raw)>100)throw new Exception('Maximum 100 loot items.');$out=[];
 foreach($raw as $row){if(!is_array($row))throw new Exception('Invalid loot row.');$item=filter_var($row['item']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);$min=filter_var($row['min']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>255]]);$max=filter_var($row['max']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>255]]);$chance=$row['chance']??null;
 if(!$item||!$min||!$max||$min>$max||!is_numeric($chance)||!is_finite((float)$chance)||$chance<0.0001||$chance>100||isset($out[$item]))throw new Exception('Invalid or duplicate loot item, chance or quantity.');
 if(!in_array($row['quest_required']??0,[0,1,'0','1'],true))throw new Exception('Invalid quest-required loot flag.');
 if(!q('SELECT 1 FROM acore_world.item_template WHERE entry=?',[$item])->fetchColumn())throw new Exception('Unknown loot item '.$item);$out[$item]=['item'=>$item,'chance'=>(float)$chance,'min'=>$min,'max'=>$max,'quest_required'=>(int)($row['quest_required']??0)];}return array_values($out);
}
function wbLootGuard($id,$old,$published){
 $liveLink=q('SELECT lootid FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$id])->fetchColumn();if($liveLink===false)throw new Exception('Creature template missing.');$link=(int)$liveLink;if(!$published&&$link!==0)throw new Exception('New creature already has a loot link.');
 if($link!==0&&($link!==(int)$id||!isset($old['loot'])))throw new Exception('Existing external loot table; not modified.');
 if(q('SELECT 1 FROM acore_world.creature_template WHERE lootid=? AND entry<>? LIMIT 1',[$id,$id])->fetchColumn())throw new Exception('Loot table shared by another creature.');
 if(q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=1 AND SourceGroup=? LIMIT 1',[$id])->fetchColumn())throw new Exception('External loot conditions exist; loot table preserved.');
 $rows=q('SELECT Item,Reference,Chance,QuestRequired,LootMode,GroupId,MinCount,MaxCount FROM acore_world.creature_loot_template WHERE Entry=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
 $expected=[];foreach($old['loot']??[] as $v)$expected[$v['item']]=$v;
 if(count($rows)!==count($expected)||$link!==($expected?(int)$id:0))throw new Exception('Loot ownership mismatch; existing loot preserved.');
 foreach($rows as $v){$e=$expected[$v['Item']]??null;if(!$e||$v['Reference']||(int)$v['QuestRequired']!==(int)($e['quest_required']??0)||$v['LootMode']!=1||$v['GroupId']||abs($v['Chance']-$e['chance'])>0.0001||$v['MinCount']!=$e['min']||$v['MaxCount']!=$e['max'])throw new Exception('Loot changed outside Studio; existing loot preserved.');}
}
function wbLootApply($id,$rows,$old,$published){wbLootGuard($id,$old,$published);q('DELETE FROM acore_world.creature_loot_template WHERE Entry=?',[$id]);foreach($rows as $v)q('INSERT INTO acore_world.creature_loot_template (Entry,Item,Reference,Chance,QuestRequired,LootMode,GroupId,MinCount,MaxCount) VALUES (?,?,0,?,?,1,0,?,?)',[$id,$v['item'],$v['chance'],(int)($v['quest_required']??0),$v['min'],$v['max']]);q('UPDATE acore_world.creature_template SET lootid=? WHERE entry=?',[$rows?$id:0,$id]);}
function csLootRead($id){return revRead('creature_loot',$id)??[];}
function csLootWrite($id,$rows){revWrite('creature_loot',$id,['loot'=>$rows]);}
function wbLootPosted(){if(($_POST['loot_present']??'')!=='2')throw new Exception('Loot editor missing; refresh page.');return wbLootRows($_POST['loot']??[]);}
function wbLootView($p,$money=[]){
 $items=$p['loot']??[];
 foreach($items as &$v){
  $item=q('SELECT name,Quality,ItemLevel,displayid FROM acore_world.item_template WHERE entry=?',[$v['item']])->fetch(PDO::FETCH_ASSOC);
  $v=array_merge($v,$item?:['name'=>'Unknown item','Quality'=>0,'ItemLevel'=>0,'displayid'=>0]);
 }unset($v);
 ?>
<div class="cs-loot-editor">
<h3>Loot &amp; Rewards</h3>
<div class="grid"><?php foreach(['mingold','maxgold'] as $k):$f=csCombatFields()[$k];?><label><?=h($f[0])?><input type="number" name="<?=$k?>" min="0" max="4294967295" step="1" value="<?=h($money[$k]??0)?>" required></label><?php endforeach;?></div>
<p class="muted">10,000 copper = 1 gold. Add independent drops; actual chances depend on server rates.</p>
<p class="muted">Quest-required items only drop for eligible players who need the item for a quest. Add that same item as a collection objective in Quest Studio. This does not restrict creature visibility.</p>
<input type="hidden" name="loot_present" data-loot="present" value="0">
<div class="cs-appearance-search"><label>Search item catalog<input data-loot="search" placeholder="Item name or ID"></label><button type="button" data-loot="find">Search items</button></div>
<div class="cs-appearance-search"><label>Search results<select data-loot="results" aria-label="Item search results"><option value="">Search for items</option></select></label><button type="button" data-loot="add">Add selected item</button></div>
<p data-loot="message" role="status"></p><div data-loot="rows"></div>
</div>
<script>(() => {
 const editor=document.currentScript.previousElementSibling;
 const $=key=>editor.querySelector('[data-loot="'+key+'"]');
 const root=$('rows'),results=$('results'),msg=$('message');
 const qualities=['Poor','Common','Uncommon','Rare','Epic','Legendary','Artifact','Heirloom'];
 const colors=['#a4a4a4','#f2f4f6','#52d66f','#66aaff','#ca7bff','#ffad4d','#e6cc80','#e6cc80'];
 let seq=0,searchSeq=0,catalog=new Map();
 function add(v){
   const item=Number(v.item??v.entry);
   if(!item)return;
   if([...root.querySelectorAll('input[data-item]')].some(x=>Number(x.value)===item)){msg.textContent='Item already added.';return;}
   if(root.children.length>=100){msg.textContent='Maximum 100 items.';return;}
   const row=document.createElement('div');row.className='cs-loot-row';
   const head=document.createElement('div');head.className='cs-loot-title';
   const title=document.createElement('strong');title.textContent=v.name+' (#'+item+')';title.style.color=colors[v.Quality]||colors[1];
   const meta=document.createElement('small');meta.textContent=(qualities[v.Quality]||'Unknown quality')+' · Item level '+(v.ItemLevel??'—');
   const info=document.createElement('div');info.append(title,meta);
   if(Number(v.displayid)>0){const img=document.createElement('img');img.alt='';img.loading='lazy';img.width=40;img.height=40;img.src='?ic_icon='+encodeURIComponent(v.displayid);img.onerror=()=>img.remove();head.append(img);}
   head.append(info);row.append(head);
   const grid=document.createElement('div');grid.className='cs-loot-fields';const n=seq++;
   for(const [key,label,value,lo,hi,step] of [['item','Item ID',item,1,2147483647,1],['chance','Drop chance (%)',v.chance??100,0.0001,100,'any'],['min','Minimum quantity',v.min??1,1,255,1],['max','Maximum quantity',v.max??1,1,255,1]]){
     const l=document.createElement('label');l.textContent=label;const x=document.createElement('input');x.type='number';x.name='loot['+n+']['+key+']';x.value=value;x.min=lo;x.max=hi;x.step=step;x.required=true;
     if(key==='item'){x.type='hidden';x.dataset.item='1';row.append(x);continue;}
     l.append(x);grid.append(l);
   }
   row.append(grid);
   const quest=document.createElement('label');quest.className='cs-loot-quest';const check=document.createElement('input');check.type='checkbox';check.name='loot['+n+'][quest_required]';check.value='1';check.checked=Number(v.quest_required??0)===1;quest.append(check,document.createTextNode(' Quest-required loot'));
   const remove=document.createElement('button');remove.type='button';remove.textContent='Remove';remove.onclick=()=>row.remove();
   const actions=document.createElement('div');actions.className='cs-loot-actions';actions.append(quest,remove);row.append(actions);root.append(row);msg.textContent='';
 }
 $('find').onclick=async()=>{
   const term=$('search').value.trim();if(!term){msg.textContent='Enter an item name or ID.';return;}
   const request=++searchSeq;msg.textContent='Searching…';
   try{
    const r=await fetch('?wblootsearch='+encodeURIComponent(term),{cache:'no-store'});if(!r.ok)throw Error();const items=await r.json();if(request!==searchSeq)return;
    results.replaceChildren();catalog=new Map();
    for(const i of items){catalog.set(String(i.entry),i);results.add(new Option(i.name+' (#'+i.entry+') · '+(qualities[i.Quality]||'Unknown'),i.entry));}
    msg.textContent=items.length+' results';
   }catch{if(request===searchSeq)msg.textContent='Item search failed.';}
 };
 $('search').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();$('find').click();}};
 $('add').onclick=()=>{const item=catalog.get(results.value);if(item)add(item);};
 for(const v of <?=json_encode($items,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?>)add(v);
 $('present').value='2';
})();</script><?php }
function wbOwned($id){return (bool)q('SELECT 1 FROM world_bosses WHERE id=?',[$id])->fetchColumn();}
function wbSchedule($p,$now){$s=$p['start'];$e=$p['end'];$i=$p['interval']*60;$l=$p['duration']*60;if($now>=$e)return ['Expired',null,null];if($now<$s)return ['Scheduled',$s,min($e,$s+$l)];$a=$s+intdiv($now-$s,$i)*$i;if($now<$a+$l)return ['Active window',$a,min($e,$a+$l)];$a+=$i;return $a<$e?['Scheduled',$a,min($e,$a+$l)]:['Expired',null,null];}
function wbDate($key){$v=$_POST[$key]??'';$d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v,new DateTimeZone('UTC'));if(!$d||$d->format('Y-m-d\TH:i')!==$v||$d->getTimestamp()<946684800||$d->getTimestamp()>2145916800)throw new Exception('Invalid UTC date (maximum 2037).');return $d->getTimestamp();}
function wbGuard($r){
 $id=(int)$r['id'];$g=(int)$r['guid'];$e=(int)$r['event_id'];
 if(creatureQuestRefs($id)||managedCreature($id))throw new Exception('Boss is shared with quest or creature library content.');
 $sp=q('SELECT * FROM acore_world.creature WHERE id=? FOR UPDATE',[$id])->fetchAll();
 if(count($sp)!==1||(int)$sp[0]['guid']!==$g||$sp[0]['Comment']!=='World Boss Manager '.$id||(int)$sp[0]['phaseMask']!==1)throw new Exception('Spawn ownership mismatch.');
 $links=q('SELECT eventEntry FROM acore_world.game_event_creature WHERE guid=?',[$g])->fetchAll(PDO::FETCH_COLUMN);
 if($e){if($e<200||$e>255||count($links)!==1||(int)$links[0]!==$e)throw new Exception('Event ownership mismatch.');
 $ev=q('SELECT * FROM acore_world.game_event WHERE eventEntry=? FOR UPDATE',[$e])->fetch();if(!$ev||$ev['world_event']||$ev['holiday']||$ev['description']!==json_decode($r['payload'],true)['combat']['name'])throw new Exception('Event ownership mismatch.');
 if((int)q('SELECT COUNT(*) FROM acore_world.game_event_creature WHERE ABS(eventEntry)=?',[$e])->fetchColumn()!==1)throw new Exception('Event has other spawns.');
 foreach(q("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME LIKE 'game_event%' AND TABLE_NAME NOT IN ('game_event','game_event_creature') AND COLUMN_NAME IN ('eventEntry','event_id','prerequisite_event')")->fetchAll() as $col){$t=$col['TABLE_NAME'];$k=$col['COLUMN_NAME'];if(q("SELECT 1 FROM acore_world.`$t` WHERE ABS(`$k`)=? LIMIT 1",[$e])->fetchColumn())throw new Exception('Event has external dependencies: '.$t);}
 }elseif($links)throw new Exception('Unexpected event association.');
 if(!q('SELECT 1 FROM acore_world.creature_template WHERE entry=? AND `rank`=3',[$id])->fetchColumn())throw new Exception('Boss template missing.');
}
function wbSetEvent($e,$p){$disabled=!empty($p['disabled']);q('UPDATE acore_world.game_event SET start_time=FROM_UNIXTIME(?),end_time=FROM_UNIXTIME(?),occurence=?,length=?,description=?,announce=? WHERE eventEntry=?',[$disabled?946684800:$p['start'],$disabled?946684860:$p['end'],$p['interval'],$p['duration'],$p['combat']['name'],$p['announce'],$e]);}
function wbAction($a){global $db;$id=csCombatNumber('id',900000,999999,true);$db->beginTransaction();$r=q('SELECT * FROM world_bosses WHERE id=? FOR UPDATE',[$id])->fetch();
if($a==='wb_save'){
 if($r&&$r['guid']){if(empty($_POST['offline']))throw new Exception('Stop worldserver and take backup first.');wbGuard($r);}elseif(existsId('creature_template','entry',$id)||managedCreature($id)||q('SELECT 1 FROM audit WHERE message=?',['wb_delete world boss '.$id])->fetchColumn())throw new Exception('Creature ID already used.');
 $name=trim($_POST['name']??'');if(!$name||strlen($name)>100)throw new Exception('Invalid name');$base=csCombatNumber('base',1,2147483647,true);if(!q('SELECT 1 FROM acore_world.creature_template_model WHERE CreatureID=?',[$base])->fetchColumn())throw new Exception('Appearance source has no model');
 $level=csCombatNumber('level',1,83,true);$c=['name'=>$name,'minlevel'=>$level,'maxlevel'=>$level,'rank'=>3,'faction'=>csCombatNumber('faction',1,65535,true),'unit_class'=>1,'exp'=>2,'scale'=>wbScale($_POST['scale']??null)];foreach(csCombatFields() as $k=>$f)$c[$k]=csCombatNumber($k,$f[1],$f[2],in_array($k,['BaseAttackTime','RangeAttackTime','RegenHealth','mingold','maxgold'],true));if($c['mingold']>$c['maxgold'])throw new Exception('Invalid gold range');if(csHealthMode()==='target'){$hp=csCombatNumber('target_hp',1,2147483647,true);$rate=csCombatNumber('hp_rate',0.0001,10000);$b=q('SELECT basehp2 FROM acore_world.creature_classlevelstats WHERE level=? AND class=1',[$level])->fetchColumn();if(!$b)throw new Exception('Base HP unavailable');$c['HealthModifier']=csHealthMultiplier($b,$hp,$rate);}
 $zone=csCombatNumber('zone',1,65535,true);$u=csCombatNumber('u',0,1);$v=csCombatNumber('v',0,1); $prior=$r?json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR):[]; $samePoint=isset($prior['zone'],$prior['u'],$prior['v'],$prior['map'],$prior['x'],$prior['y'],$prior['z'],$prior['area'])&&(int)$prior['zone']===$zone&&abs($prior['u']-$u)<1e-12&&abs($prior['v']-$v)<1e-12; $p=$samePoint?array_intersect_key($prior,array_flip(['map','zone','x','y','z','area'])):psPoint($zone,$u,$v);if(!in_array((int)$p['map'],[0,1,530,571],true))throw new Exception('Outdoor continents only');$p['u']=$u;$p['v']=$v;$degrees=csCombatNumber('orientation',0,359);$p['orientation']=isset($prior['orientation'])&&$degrees==fmod(round($prior['orientation']*180/M_PI)+360,360)?$prior['orientation']:$degrees*M_PI/180;$p['respawn']=csCombatNumber('respawn',10,31536000,true);$p['base']=$base;$p['combat']=$c;$p['mode']=$_POST['mode']??'';if(!in_array($p['mode'],['recurring','once','permanent'],true))throw new Exception('Invalid schedule mode');$p['start']=wbDate('start');$p['end']=wbDate('end');$p['interval']=$p['mode']==='once'?1:csCombatNumber('interval',1,5256000,true);$p['duration']=$p['mode']==='once'?1:csCombatNumber('duration',1,5256000,true);if($p['mode']==='once'){$p['duration']=intdiv($p['end']-$p['start'],60);$p['interval']=$p['duration']+1;}if($p['mode']!=='permanent'&&($p['end']<=$p['start']||$p['duration']<1||$p['interval']<=$p['duration']))throw new Exception('Invalid schedule window');$p['announce']=isset($_POST['announce'])?1:0;$p['movement']=wbMovement($p);$p['loot']=wbLootPosted();if(($_POST['abilities_present']??'')!=='1')throw new Exception('Ability editor missing; refresh page.');$p['abilities']=wbAiRows($_POST['abilities']??[]);
 if($r&&$r['guid']){
 $old=json_decode($r['payload'],true);if(($old['mode']==='permanent')!==($p['mode']==='permanent'))throw new Exception('Changing permanent/event mode after publishing is not supported. Duplicate instead.');
 $p['ai_hash']=wbAiApply($id,$r['guid'],$p['abilities'],$old);wbLootApply($id,$p['loot'],$old,true);$p['disabled']=$old['disabled']??false;$update=$c;unset($update['unit_class'],$update['exp'],$update['scale']);$sets=implode(',',array_map(fn($k)=>'`'.$k.'`=?',array_keys($update)));q('UPDATE acore_world.creature_template SET '.$sets.' WHERE entry=?',[...array_values($update),$id]);
 if((int)$p['base']!==(int)$old['base']){$models=q('SELECT * FROM acore_world.creature_template_model WHERE CreatureID=?',[$p['base']])->fetchAll(PDO::FETCH_ASSOC);if($p['base']===$id||!$models)throw new Exception('Choose a different appearance source.');q('DELETE FROM acore_world.creature_template_model WHERE CreatureID=?',[$id]);foreach($models as $m){$m['CreatureID']=$id;$m['DisplayScale']=$p['combat']['scale'];q(insertSql('creature_template_model',$m),array_values($m));}}
 if(!q('SELECT 1 FROM acore_world.creature_template_model WHERE CreatureID=?',[$id])->fetchColumn())throw new Exception('Boss model missing; scale cannot be saved.');wbApplyScale($id,$c['scale']);
 q('UPDATE acore_world.creature SET map=?,zoneId=0,areaId=0,position_x=?,position_y=?,position_z=?,orientation=?,spawntimesecs=? WHERE guid=? AND id=?',[$p['map'],$p['x'],$p['y'],$p['z'],$p['orientation'],$p['respawn'],$r['guid'],$id]);$p=wbPatrolApply($r['guid'],$p,$old);if($r['event_id'])wbSetEvent($r['event_id'],$p);
 q('INSERT INTO audit(message) VALUES (?)',['Previous world boss '.$id.' '.$r['payload']]);}
 q('INSERT INTO world_bosses(id,payload) VALUES (?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)',[$id,json_encode($p,JSON_THROW_ON_ERROR)]);
}elseif($a==='wb_publish'){
 if(!$r||$r['guid']||empty($_POST['offline']))throw new Exception('Select draft and confirm offline backup');$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);if(existsId('creature_template','entry',$id)||managedCreature($id)||creatureQuestRefs($id))throw new Exception('ID already used or referenced');$base=q('SELECT type FROM acore_world.creature_template WHERE entry=?',[$p['base']])->fetchColumn();$models=q('SELECT * FROM acore_world.creature_template_model WHERE CreatureID=?',[$p['base']])->fetchAll(PDO::FETCH_ASSOC);if(!$models)throw new Exception('Appearance missing');$p['combat']['scale']=wbScale($p['combat']['scale']??1);$c=$p['combat']+['entry'=>$id,'type'=>$base,'VerifiedBuild'=>12340];unset($c['scale']);q(insertSql('creature_template',$c),array_values($c));foreach($models as $m){$m['CreatureID']=$id;$m['DisplayScale']=$p['combat']['scale'];q(insertSql('creature_template_model',$m),array_values($m));}
 $p['loot']=wbLootRows($p['loot']??[]);wbLootApply($id,$p['loot'],[],false);
 $spawn=['id'=>$id,'map'=>$p['map'],'spawnMask'=>1,'phaseMask'=>1,'position_x'=>$p['x'],'position_y'=>$p['y'],'position_z'=>$p['z'],'orientation'=>$p['orientation'],'spawntimesecs'=>$p['respawn'],'Comment'=>'World Boss Manager '.$id];q(insertSql('creature',$spawn),array_values($spawn));$guid=$db->lastInsertId();$p['abilities']=wbAiRows($p['abilities']??[]);$p['ai_hash']=wbAiApply($id,$guid,$p['abilities'],[]);$p=wbPatrolApply($guid,$p);$event=null;
 if($p['mode']!=='permanent'){if($p['end']<=time())throw new Exception('Schedule expired');$used=[];foreach(q("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME LIKE 'game_event%' AND COLUMN_NAME IN ('eventEntry','event_id','prerequisite_event')")->fetchAll() as $col){$t=$col['TABLE_NAME'];$k=$col['COLUMN_NAME'];foreach(q("SELECT DISTINCT ABS(`$k`) FROM acore_world.`$t`")->fetchAll(PDO::FETCH_COLUMN) as $n)$used[$n]=true;}for($i=200;$i<=255;$i++)if(!isset($used[$i])){$event=$i;break;}if(!$event)throw new Exception('No free custom event ID');q('INSERT INTO acore_world.game_event(eventEntry,start_time,end_time,occurence,length,description,world_event,announce) VALUES (?,FROM_UNIXTIME(?),FROM_UNIXTIME(?),?,?,?,?,?)',[$event,$p['start'],$p['end'],$p['interval'],$p['duration'],$p['combat']['name'],0,$p['announce']]);q('INSERT INTO acore_world.game_event_creature(eventEntry,guid) VALUES (?,?)',[$event,$guid]);}
 q('UPDATE world_bosses SET guid=?,event_id=?,payload=? WHERE id=?',[$guid,$event,json_encode($p,JSON_THROW_ON_ERROR),$id]);
 }elseif(in_array($a,['wb_disable','wb_enable','wb_delete'],true)){
 if(!$r||!$r['guid']||empty($_POST['offline']))throw new Exception('Published boss and offline backup required.');wbGuard($r);$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
 q('INSERT INTO audit(message) VALUES (?)',['Previous world boss '.$id.' '.$r['payload']]);
 if($a==='wb_delete'){if(($_POST['confirm']??'')!=='DELETE')throw new Exception('Type DELETE to confirm.');
 if($r['event_id']){q('DELETE FROM acore_world.game_event_creature WHERE guid=? AND eventEntry=?',[$r['guid'],$r['event_id']]);q('DELETE FROM acore_world.game_event WHERE eventEntry=?',[$r['event_id']]);}
 wbAiApply($id,$r['guid'],[],$p);wbLootApply($id,[],$p,true);wbPatrolApply($r['guid'],$p,$p,true);q('DELETE FROM acore_world.creature WHERE guid=? AND id=?',[$r['guid'],$id]);q('DELETE FROM acore_world.creature_template_model WHERE CreatureID=?',[$id]);q('DELETE FROM acore_world.creature_template WHERE entry=?',[$id]);q('DELETE FROM world_bosses WHERE id=?',[$id]);
 }else{if(!$r['event_id'])throw new Exception('Permanent bosses cannot be paused in this release.');if($a==='wb_enable'&&$p['end']<=time())throw new Exception('Edit expired schedule before enabling.');$p['disabled']=$a==='wb_disable';wbSetEvent($r['event_id'],$p);q('UPDATE world_bosses SET payload=? WHERE id=?',[json_encode($p,JSON_THROW_ON_ERROR),$id]);}
 }elseif($a==='wb_discard'){if(!$r||$r['guid'])throw new Exception('Only drafts can be discarded');q('DELETE FROM world_bosses WHERE id=?',[$id]);}else throw new Exception('Unknown boss action');q('INSERT INTO audit(message) VALUES (?)',[$a.' world boss '.$id]);$db->commit();}
function wbSortedZones(array $zones): array { uasort($zones, static function($a,$b){return strnatcasecmp($a['texture'],$b['texture']);}); return $zones; }
function wbView(){ $editor=isset($_GET['new'])||isset($_GET['wbedit'])||isset($_GET['duplicate']);$rows=$editor?[]:q('SELECT * FROM world_bosses ORDER BY id')->fetchAll();$m=wbSortedZones(psManifest());$edit=isset($_GET['wbedit'])?num($_GET['wbedit'],900000,999999):0;$r=$edit?q('SELECT * FROM world_bosses WHERE id=?',[$edit])->fetch():null;$p=$r?json_decode($r['payload'],true):[];$c=$p['combat']??[];if(!empty($r['guid']))$c['scale']=wbCurrentScale($r['id'],$c); ?>
<div style="width:100%;margin:0 auto 24px;text-align:center;">
    <div class="cs-brand-banner"><img src="worldboss-banner.webp?brand=gold-compact-v3.6.0" alt="Creation Studio for AzerothCore — Community Edition" width="2170" height="364"></div>
</div><div class="top">
    <div>
        <h1><?=$editor?($edit?'Edit World Boss':'Create World Boss'):'World Boss Manager'?></h1>
        <p class="muted">Manage your custom world bosses and appearance schedules.</p>
    </div>
    <a href="?view=packages&amp;pk_tab=export#creature-export">Export creature / boss</a>
    <?php if(!$editor):?><a class="primary"
       href="?view=worldboss&new=1"
       style="display:inline-block;padding:12px 18px;border-radius:7px;white-space:nowrap;">
        + Create World Boss
    </a><?php endif;?>
</div>
<p>
    <a href="?view=worldboss">Dashboard / Calendar</a>
</p>
<?php if(!$editor):?><p class="muted" style="font-size:12px;">
    Schedule status is calculated, not live creature health.
</p><section class="panel wb-management"><div class="wb-heading"><div><h2>World boss library</h2><p class="muted">Published bosses and saved drafts</p></div><span><?=count($rows)?> total</span></div><div class="wb-filters"><label>Search bosses<input id="wb-search" placeholder="Name or creature ID"></label><label>Status<select id="wb-filter"><option value="">All statuses</option><?php foreach(['Draft','Permanent','Active window','Scheduled','Disabled','Expired','Configuration missing'] as $status):?><option><?=h($status)?></option><?php endforeach;?></select></label></div><div class="wb-library"><?php foreach($rows as $b):$d=json_decode($b['payload'],true);$s=!$b['guid']?['Draft',null,null]:($d['mode']==='permanent'?['Permanent',null,null]:wbSchedule($d,time()));if(!empty($d['disabled']))$s=['Disabled',null,null];if($b['guid']&&(!q('SELECT 1 FROM acore_world.creature WHERE guid=? AND id=?',[$b['guid'],$b['id']])->fetchColumn()||($b['event_id']&&!q('SELECT 1 FROM acore_world.game_event_creature WHERE guid=? AND eventEntry=?',[$b['guid'],$b['event_id']])->fetchColumn())))$s=['Configuration missing',null,null];?><article class="wb-card" data-status="<?=h($s[0])?>" data-search="<?=h($b['id'].' '.$d['combat']['name'])?>"><header class="wb-heading"><div><h3><?=h($d['combat']['name'])?></h3><span class="muted">Entry #<?=h($b['id'])?></span></div><span class="wb-status <?=in_array($s[0],['Active window','Permanent'],true)?'wb-active':''?>"><?=h($s[0])?></span></header><div class="wb-metrics"><div><small>Location</small><strong><?=h($m[$d['zone']]['texture']??$d['zone'])?></strong></div><div><small>Health multiplier</small><strong><?=h($d['combat']['HealthModifier'])?>×</strong></div><div><small>Model scale</small><strong><?=wbScaleLabel($b['guid']?wbCurrentScale($b['id'],$d['combat']):($d['combat']['scale']??1))?></strong></div><div><small>Combat abilities</small><strong><?=count($d['abilities']??[])?> configured</strong></div><div><small>Item rewards</small><strong><?=count($d['loot']??[])?> configured</strong></div><div><small>Schedule</small><strong><?=h(['once'=>'One-time event','recurring'=>'Recurring','permanent'=>'Permanent'][$d['mode']]??$d['mode'])?></strong></div></div><?php if($s[1]):?><div class="wb-window"><small>Event window (UTC)</small><?=gmdate('M j, Y H:i',$s[1])?> – <?=gmdate('M j, Y H:i',$s[2])?></div><?php endif;?><div class="wb-actions"><?php if(!$b['guid']):?><a href="?view=worldboss&wbedit=<?=$b['id']?>">Edit draft</a><form method="post"><?php token();?><input type="hidden" name="id" value="<?=$b['id']?>"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; backup taken</label><button name="action" value="wb_publish">Publish</button></form><form method="post" onsubmit="return confirm('Discard draft?')"><?php token();?><input type="hidden" name="id" value="<?=$b['id']?>"><button name="action" value="wb_discard">Discard</button></form><?php else:?><a href="?view=worldboss&wbedit=<?=$b['id']?>">Edit boss</a><a href="?view=worldboss&duplicate=<?=$b['id']?>">Duplicate</a><?php if($b['event_id']):?><form method="post"><?php token();?><input type="hidden" name="id" value="<?=$b['id']?>"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; backup taken</label><button name="action" value="<?=empty($d['disabled'])?'wb_disable':'wb_enable'?>"><?=empty($d['disabled'])?'Disable':'Enable'?></button></form><?php endif;?><details class="wb-danger"><summary>Delete permanently</summary><form method="post"><?php token();?><input type="hidden" name="id" value="<?=$b['id']?>"><label>Type DELETE<input name="confirm" required></label><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; backup taken</label><button name="action" value="wb_delete">Delete boss</button></form></details><?php endif;?><details class="wb-technical"><summary>Technical details</summary><p>Spawn GUID: <?=h($b['guid']??'—')?> · Event ID: <?=h($b['event_id']??'—')?></p><?php if($d['mode']==='recurring'):?><p>Repeat interval: <?=h($d['interval']/1440)?> days</p><?php endif;?></details></div></article><?php endforeach;?></div><p id="wb-empty" class="muted" <?=count($rows)?'hidden':''?>>No matching bosses.</p></section><script>(()=>{const search=document.getElementById('wb-search'),filter=document.getElementById('wb-filter'),cards=[...document.querySelectorAll('.wb-card')];function update(){let n=0;for(const card of cards){card.hidden=!(card.dataset.search.toLowerCase().includes(search.value.trim().toLowerCase())&&(!filter.value||card.dataset.status===filter.value));if(!card.hidden)n++;}document.getElementById('wb-empty').hidden=n!==0;}search.addEventListener('input',update);filter.addEventListener('change',update);})();</script><?php endif;?>
<?php if($edit&&!$r):?><p class="muted">World boss not found. Return to the dashboard.</p><?php endif;?>
<?php if(isset($_GET['duplicate'])){$copy=q('SELECT * FROM world_bosses WHERE id=?',[num($_GET['duplicate'],900000,999999)])->fetch();if($copy){$p=json_decode($copy['payload'],true);$c=$p['combat'];if($copy['guid'])$c['scale']=wbCurrentScale($copy['id'],$c);$c['name'].=' Copy';unset($p['movement']['path_id'],$p['ai_hash']);$r=null;$edit=0;}} if(isset($_GET['new'])||$r||isset($_GET['duplicate'])):$id=$edit?:900000;while(!$edit&&(wbOwned($id)||managedCreature($id)||existsId('creature_template','entry',$id)||q('SELECT 1 FROM audit WHERE message=?',['wb_delete world boss '.$id])->fetchColumn()))$id++;$term=trim($_GET['appearance']??'');if(!$edit&&!isset($_GET['duplicate'])&&ctype_digit($term)&&q('SELECT 1 FROM acore_world.creature_template_model WHERE CreatureID=? AND CreatureDisplayID>0 LIMIT 1',[(int)$term])->fetchColumn())$p['base']=(int)$term;$sources=q('SELECT DISTINCT t.entry,t.name FROM acore_world.creature_template t JOIN acore_world.creature_template_model m ON m.CreatureID=t.entry WHERE t.name LIKE ? OR t.entry=? OR t.entry=? ORDER BY t.name LIMIT 100',['%'.$term.'%',(int)$term,$p['base']??0])->fetchAll();if(isset($p['base'])&&!in_array($p['base'],array_column($sources,'entry'))) $sources[]=q('SELECT entry,name FROM acore_world.creature_template WHERE entry=?',[$p['base']])->fetch(); ?>
<section class="panel"><h2>Create / edit world boss</h2><form method="get" class="cs-appearance-search"><input type="hidden" name="view" value="worldboss"><input type="hidden" name="<?= $edit?'wbedit':'new' ?>" value="<?=$edit?:1?>"><label>Find a creature by name or entry<input name="appearance" value="<?=h($term)?>"></label><button type="submit">Find appearances</button></form><form method="post" id="wbform"><?php token();?><nav class="wb-tabs" aria-label="Boss configuration" hidden><?php foreach(['appearance'=>'Appearance','combat'=>'Combat','abilities'=>'Abilities & Combat AI','loot'=>'Loot & Rewards','location'=>'Location','movement'=>'Movement','schedule'=>'Schedule'] as $key=>$label):?><button type="button" id="wb-tab-<?=$key?>" aria-controls="wb-pane-<?=$key?>" data-pane="<?=$key?>"><?=h($label)?></button><?php endforeach;?></nav><section class="wb-pane" id="wb-pane-appearance"><h3>Identity & appearance</h3><div class="grid"><label>Boss ID<input name="id" type="number" value="<?=$id?>" <?=$edit?'readonly':''?> required></label><label>Name<input name="name" value="<?=h($c['name']??'')?>" required></label><label>Level<input name="level" type="number" value="<?=h($c['minlevel']??83)?>" required></label><label>Faction<input name="faction" type="number" value="<?=h($c['faction']??14)?>" required></label></div>
<?php
$models=[];
$sourceIds=array_column(array_filter($sources),'entry');
if($sourceIds){
    $marks=implode(',',array_fill(0,count($sourceIds),'?'));
    foreach(q("SELECT CreatureID,CreatureDisplayID FROM acore_world.creature_template_model WHERE CreatureID IN ($marks) AND CreatureDisplayID>0 ORDER BY CreatureID,Idx",$sourceIds)->fetchAll(PDO::FETCH_ASSOC) as $model){
        $models[(int)$model['CreatureID']][]=(int)$model['CreatureDisplayID'];
    }
}
?>
<div class="creature-preview-grid">
<div class="wb-appearance-controls">
<label>Appearance source<select name="base" id="wbbase" required><option value="">Choose a creature</option><?php foreach($sources as $s):if(!$s)continue;?><option value="<?=h($s['entry'])?>" <?=($p['base']??0)==$s['entry']?'selected':''?>><?=h($s['name'].' ('.$s['entry'].')')?></option><?php endforeach;?></select></label>
<label>Display model<select id="wbdisplay" disabled><option value="">Choose a creature first</option></select></label>
<p class="muted" id="wbpreview-status" role="status">Choose an appearance to preview.</p>
<a id="wbpreview-open" target="_blank" rel="noopener" hidden>Open full viewer ↗</a>
<p class="muted">Preview model selection is visual only. Publishing copies all source display models as before.</p>
<label>Model scale (1 = normal size)<input type="number" name="scale" id="wbscale" min="0.1" max="10" step="any" value="<?=h(array_key_exists('scale',$c)?($c['scale']??''):1)?>" required><small class="muted">Controls in-game size. The 3D appearance preview does not reflect scale.</small></label>
</div>
<div class="creature-preview-stage"><div id="wbpreview-empty">Choose an appearance to preview.</div><iframe id="wbpreview" title="Selected world boss 3D preview" allowfullscreen hidden></iframe></div>
</div></section><section class="wb-pane" id="wb-pane-combat"><h3>Combat attributes</h3><div class="grid"><?php csHealthForm();?><?php $defaults=['HealthModifier'=>10,'BaseAttackTime'=>2000,'RangeAttackTime'=>2000,'detection_range'=>20,'mingold'=>0,'maxgold'=>0];foreach(csCombatFields() as $k=>$f):if(in_array($k,['mingold','maxgold','speed_walk','speed_run','speed_swim','speed_flight'],true))continue;?><label><?=h($f[0])?><input type="number" step="any" name="<?=$k?>" min="<?=$f[1]?>" max="<?=$f[2]?>" value="<?=h($c[$k]??$defaults[$k]??1)?>" required></label><?php endforeach;?></div></section><?php wbAiView($p);?><section class="wb-pane" id="wb-pane-loot"><?php wbLootView($p,$c);?></section><section class="wb-pane" id="wb-pane-location"><h3>Location</h3><label>Zone<select name="zone" id="wbzone"><?php foreach($m as $zid=>$z):?><option value="<?=$zid?>" <?=($p['zone']??12)==$zid?'selected':''?>><?=h($z['texture'])?></option><?php endforeach;?></select></label><div style="position:relative"><img id="wbmap" style="width:100%;cursor:crosshair;display:block" alt="Click to place boss"><span id="wbpin" style="position:absolute;color:red;font-size:28px;transform:translate(-50%,-50%);pointer-events:none">✚</span></div><p id="wbpoint">Select terrain location.</p><input type="hidden" name="u" id="wbu" value="<?=h($p['u']??'')?>"><input type="hidden" name="v" id="wbv" value="<?=h($p['v']??'')?>"><label>Orientation degrees<input type="number" name="orientation" value="<?=h(fmod(round(($p['orientation']??0)*180/M_PI)+360,360))?>"></label><p>Terrain only; verify water, buildings and collision in game.</p></section><section class="wb-pane" id="wb-pane-movement"><h3>Movement speeds</h3><div class="grid"><?php foreach(['speed_walk','speed_run','speed_swim','speed_flight'] as $k):$f=csCombatFields()[$k];?><label><?=h($f[0])?><input type="number" name="<?=$k?>" min="<?=$f[1]?>" max="<?=$f[2]?>" step="any" value="<?=h($c[$k]??1)?>" required></label><?php endforeach;?></div><?php wbMovementView($p);?></section><section class="wb-pane" id="wb-pane-schedule"><h3>Schedule</h3><div class="grid"><label>Mode<select name="mode"><?php foreach(['recurring','once','permanent'] as $mode):?><option <?=($p['mode']??'recurring')===$mode?'selected':''?>><?=$mode?></option><?php endforeach;?></select></label><label>First appearance UTC<input type="datetime-local" name="start" value="<?=gmdate('Y-m-d\TH:i',$p['start']??time()+3600)?>" required></label><label>Schedule expiration UTC<input type="datetime-local" name="end" value="<?=gmdate('Y-m-d\TH:i',$p['end']??strtotime('2037-01-01 UTC'))?>" required></label><label>Repeat interval (minutes; 120 days = 172800)<input type="number" name="interval" value="<?=h($p['interval']??172800)?>" required></label><label>Available duration (minutes; 7 days = 10080)<input type="number" name="duration" value="<?=h($p['duration']??10080)?>" required></label><label>Respawn seconds<input type="number" name="respawn" value="<?=h($p['respawn']??86400)?>" required></label></div><label><input type="checkbox" name="announce" <?=($p['announce']??1)?'checked':''?>> Announce event</label></section><div class="wb-savebar"><?php if(!empty($r['guid'])):?><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; backup taken</label><?php endif;?><button class="primary" name="action" value="wb_save"><?=empty($r['guid'])?'Save draft':'Save published changes'?></button><a href="?view=worldboss">Cancel</a></div></form></section>
<script src="worldboss-tabs.js?v=251" defer></script><script>(()=>{const $=id=>document.getElementById(id),models=<?=json_encode((object)$models,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?>;
const source=$('wbbase'),display=$('wbdisplay'),frame=$('wbpreview'),empty=$('wbpreview-empty'),status=$('wbpreview-status'),open=$('wbpreview-open');
function showModel(){
 const id=display.value;
 if(!id){frame.hidden=true;frame.removeAttribute('src');open.hidden=true;open.removeAttribute('href');empty.hidden=false;return;}
 const url='/creationstudio/creature-preview.php?display='+encodeURIComponent(id)+(source.value?'&entry='+encodeURIComponent(source.value):'');
 frame.src=url;frame.hidden=false;empty.hidden=true;open.href=url;open.hidden=false;
 status.textContent='Creature entry '+source.value+' · Display ID '+id;
}
function selectCreature(){
 const ids=[...new Set(models[source.value]||[])];
 display.replaceChildren();display.disabled=!ids.length;
 if(!ids.length){display.add(new Option('No display model available',''));status.textContent=source.value?'No display models found for this creature.':'Choose an appearance to preview.';empty.textContent=status.textContent;}
 else ids.forEach((id,i)=>display.add(new Option('Model '+(i+1)+' — Display '+id,String(id))));
 showModel();
}
source.addEventListener('change',selectCreature);display.addEventListener('change',showModel);selectCreature();
function pin(){const u=$('wbu').value,v=$('wbv').value;$('wbpin').style.display=u!==''&&v!==''?'block':'none';$('wbpin').style.left=100*Number(u)+'%';$('wbpin').style.top=100*Number(v)+'%'}function map(){ $('wbmap').src='?placement_api=image&zone='+$('wbzone').value;pin()}$('wbzone').onchange=()=>{$('wbu').value=$('wbv').value='';map()};map();$('wbmap').onclick=async e=>{const r=e.target.getBoundingClientRect(),u=(e.clientX-r.left)/r.width,v=(e.clientY-r.top)/r.height,z=$('wbzone').value;$('wbu').value=$('wbv').value='';pin();try{const res=await fetch('?placement_api=point&zone='+z+'&u='+u+'&v='+v),p=await res.json();if(!res.ok)throw Error(p.error);if(z!==$('wbzone').value)return;$('wbu').value=u;$('wbv').value=v;pin();$('wbpoint').textContent='X '+p.x.toFixed(2)+' Y '+p.y.toFixed(2)+' Z '+Number(p.z).toFixed(2)}catch(e){$('wbpoint').textContent=e.message}}})();</script><?php endif; }
