<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt).
if(!function_exists('q')){http_response_code(404);exit;}

// Read the installer-owned server DBC copy, not the game client.
function wbSpellCatalog(){
 static $catalog=null;if($catalog!==null)return $catalog;
 $f=fopen(__DIR__.'/../dbc/Spell.dbc','rb');
 if(!$f)throw new Exception('Server Spell.dbc unavailable.');
 try{
  $header=fread($f,20);if(strlen($header)!==20||substr($header,0,4)!=='WDBC')throw new Exception('Invalid Spell.dbc.');
  $d=unpack('Vcount/Vfields/Vsize/Vstrings',substr($header,4));$start=20+$d['count']*936;
  if($d['fields']!==234||$d['size']!==936||$d['count']>150000||$d['strings']>32000000||fstat($f)['size']!==$start+$d['strings'])throw new Exception('Unsupported Spell.dbc structure.');
  fseek($f,$start);$strings=$d['strings']?fread($f,$d['strings']):'';if(strlen($strings)!==$d['strings'])throw new Exception('Cannot read spell strings.');
  fseek($f,20);$out=[];
  for($i=0;$i<$d['count'];$i++){
   $row=fread($f,936);if(strlen($row)!==936)throw new Exception('Truncated spell record.');
   $id=unpack('V',$row)[1];$name='';
   foreach(unpack('V16',substr($row,136*4,64)) as $off){if($off>0&&$off<strlen($strings)){$end=strpos($strings,"\0",$off);if($end!==false){$name=substr($strings,$off,$end-$off);if($name!=='')break;}}}
   if($id>0)$out[$id]=$name?:'Spell '.$id;
  }
  return $catalog=$out;
 }finally{fclose($f);}
}
function wbSpellExists($id){return isset(wbSpellCatalog()[$id])|| (bool)q('SELECT 1 FROM acore_world.spell_dbc WHERE ID=?',[$id])->fetchColumn();}
function wbSpellSearch(){
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 header('Content-Type: application/json');header('Cache-Control: no-store');
 try{
  $term=$_GET['wbspellsearch']??'';if(!is_string($term)||trim($term)===''||strlen($term)>100){echo '[]';exit;}
  $term=trim($term);$out=[];$numeric=ctype_digit($term);
  foreach(q('SELECT ID,Name_Lang_enUS FROM acore_world.spell_dbc WHERE ID=? OR (?=0 AND Name_Lang_enUS LIKE ?) ORDER BY ID LIMIT 50',[$numeric?(int)$term:0,$numeric?1:0,'%'.$term.'%'])->fetchAll(PDO::FETCH_ASSOC) as $r)$out[(int)$r['ID']]=['id'=>(int)$r['ID'],'name'=>$r['Name_Lang_enUS']?:'Spell '.$r['ID'],'override'=>true];
  foreach(wbSpellCatalog() as $id=>$name){if(count($out)>=50)break;if(($numeric&&$id===(int)$term)||(!$numeric&&stripos($name,$term)!==false))$out[$id]??=['id'=>$id,'name'=>$name];}
  if(function_exists('csAssetSpellDetails')){$details=csAssetSpellDetails(array_keys($out));foreach($out as $id=>&$row){$row['details']=$details[$id]??null;$row['override']=$row['override']??false;}unset($row);}
  echo json_encode(array_values($out),JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
 }catch(Throwable $e){error_log('Boss spell search: '.$e->getMessage());http_response_code(503);echo '{"error":"Spell catalog unavailable"}';}exit;
}
function wbAiInt($v,$min,$max){$n=filter_var($v,FILTER_VALIDATE_INT);if($n===false||$n<$min||$n>$max)throw new Exception('Invalid combat ability value.');return $n;}
function wbSummonExists($id){
 return (bool)q("SELECT 1 FROM acore_world.creature_template t WHERE t.entry=? AND t.rank=0 AND t.AIName='' AND t.ScriptName='' AND NOT EXISTS(SELECT 1 FROM acore_world.smart_scripts s WHERE s.entryorguid=t.entry AND s.source_type=0) AND NOT EXISTS(SELECT 1 FROM acore_world.creature_template_spell s WHERE s.CreatureID=t.entry)",[$id])->fetchColumn();
}
function wbAiRows($raw,$spellExists=null,$summonExists=null){
 if(!is_array($raw)||count($raw)>20)throw new Exception('Maximum 20 combat abilities.');
 $spellExists??='wbSpellExists';$summonExists??='wbSummonExists';$out=[];
 foreach($raw as $r){
  if(!is_array($r))throw new Exception('Invalid ability row.');
  $kind=$r['kind']??'spell';$trigger=$r['trigger']??'';$target=$r['target']??'victim';
  if(!in_array($kind,['spell','summon','talk'],true)||!in_array($trigger,['timer','health','aggro'],true)||!in_array($target,['victim','random','self'],true))throw new Exception('Invalid ability action, trigger or target.');
  $chance=wbAiInt($r['chance']??100,1,100);
  $initial=$trigger==='timer'?wbAiInt($r['initial']??null,0,3600):0;
  $repeat=$trigger==='timer'?wbAiInt($r['repeat']??null,1,3600):0;
  $health=$trigger==='health'?wbAiInt($r['health']??null,1,99):0;
  $v=compact('kind','trigger','target','chance','initial','repeat','health');
  if($kind==='spell'){
   $spell=wbAiInt($r['spell']??null,1,2147483647);if(!$spellExists($spell))throw new Exception('Unknown spell ID '.$spell);
   $cast=$r['cast']??'normal';if(!in_array($cast,['normal','triggered'],true))throw new Exception('Invalid cast mode.');$v+=compact('spell','cast');
  }elseif($kind==='summon'){
   $entry=wbAiInt($r['entry']??null,1,899999);if(!$summonExists($entry))throw new Exception('Summon must be an existing normal creature without scripted AI or template spells.');
   if($trigger==='timer'||$target==='self')throw new Exception('Summon requires aggro or health trigger and an enemy target.');
   $lifetime=wbAiInt($r['lifetime']??null,5,120);$v+=compact('entry','lifetime');
  }else{
   $text=$r['text']??null;$channel=$r['channel']??'yell';
   if(!is_string($text)||trim($text)===''||strlen($text)>240||preg_match('/[\x00-\x1f\x7f]/',$text)||!in_array($channel,['say','yell'],true))throw new Exception('Enter one line of dialogue (maximum 240 bytes) and a valid channel.');
   if($trigger==='timer'&&$repeat<10)throw new Exception('Dialogue cooldown must be at least 10 seconds.');
   $v['target']='self';$v+=compact('text','channel');
  }
  $out[]=$v;
 }return $out;
}
function wbAiCompile($id,$abilities){
 $out=[];
 foreach($abilities as $i=>$v){
  $event=['timer'=>0,'health'=>2,'aggro'=>4][$v['trigger']];
  $params=$event===0?[$v['initial']*1000,$v['initial']*1000,$v['repeat']*1000,$v['repeat']*1000]:($event===2?[0,$v['health'],1000,1000]:[0,0,0,0]);
  $kind=$v['kind']??'spell';
  $action=$kind==='spell'?['action_type'=>11,'action_param1'=>$v['spell'],'action_param2'=>($v['cast']??'normal')==='triggered'?2:0]:($kind==='summon'?['action_type'=>12,'action_param1'=>$v['entry'],'action_param2'=>3,'action_param3'=>$v['lifetime']*1000,'action_param4'=>1]:['action_type'=>1,'action_param1'=>$i]);
  $out[]=['entryorguid'=>$id,'source_type'=>0,'id'=>$i,'link'=>0,'event_type'=>$event,'event_phase_mask'=>0,'event_chance'=>$v['chance']??100,'event_flags'=>$event===0?0:1,'event_param1'=>$params[0],'event_param2'=>$params[1],'event_param3'=>$params[2],'event_param4'=>$params[3]]+$action+['target_type'=>$kind==='talk'?1:['self'=>1,'victim'=>2,'random'=>5][$v['target']],'comment'=>'Creation Studio creature '.$id.' ability '.($i+1)];
 }return $out;
}
function wbAiTextCompile($id,$abilities){
 $out=[];foreach($abilities as $i=>$v)if(($v['kind']??'spell')==='talk')$out[]=['CreatureID'=>$id,'GroupID'=>$i,'ID'=>0,'Text'=>$v['text'],'Type'=>$v['channel']==='say'?12:14,'Language'=>0,'Probability'=>100,'TextRange'=>0,'comment'=>'Creation Studio creature '.$id.' dialogue'];return $out;
}
function wbAiLive($id){return q('SELECT * FROM acore_world.smart_scripts WHERE entryorguid=? AND source_type=0 ORDER BY id FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);}
function wbAiTextLive($id){return q('SELECT * FROM acore_world.creature_text WHERE CreatureID=? ORDER BY GroupID,ID FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);}
function wbAiHash($rows){foreach($rows as &$r){ksort($r);$r=array_map(fn($v)=>$v===null?null:(string)$v,$r);}unset($r);return hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));}
function wbAiFingerprint($rows,$texts){return $texts?hash('sha256',wbAiHash($rows).wbAiHash($texts)):wbAiHash($rows);}
function wbAiGuard($id,$guid,$old,$lock=true){
 $t=q('SELECT AIName,ScriptName FROM acore_world.creature_template WHERE entry=?'.($lock?' FOR UPDATE':''),[$id])->fetch(PDO::FETCH_ASSOC);
 $rows=wbAiLive($id);$texts=wbAiTextLive($id);$expected=!empty($old['abilities']);
 if(!$t||$t['ScriptName']!==''||$t['AIName']!==($expected?'SmartAI':''))throw new Exception('External creature AI detected; existing configuration preserved.');
 if(($expected&&(!isset($old['ai_hash'])||!hash_equals($old['ai_hash'],wbAiFingerprint($rows,$texts))))||(!$expected&&($rows||$texts)))throw new Exception('Combat AI or dialogue changed or not owned by Studio.');
 $guids=q('SELECT guid FROM acore_world.creature WHERE id=?',[$id])->fetchAll(PDO::FETCH_COLUMN);if($guid)$guids[]=$guid;
 foreach(array_unique($guids) as $g)if(q('SELECT 1 FROM acore_world.smart_scripts WHERE entryorguid=? AND source_type=0 LIMIT 1',[-(int)$g])->fetchColumn())throw new Exception('Spawn-specific AI exists; not modified.');
 if(q('SELECT 1 FROM acore_world.creature_template_spell WHERE CreatureID=? LIMIT 1',[$id])->fetchColumn())throw new Exception('External creature template spells exist.');
 foreach(['creature_text_locale','creature_text_options'] as $table)if(q("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME=?",[$table])->fetchColumn()&&q("SELECT 1 FROM acore_world.`$table` WHERE CreatureID=? LIMIT 1",[$id])->fetchColumn())throw new Exception('External dialogue dependency: '.$table);
}
function wbAiApply($id,$guid,$abilities,$old){
 wbAiGuard($id,$guid,$old);
 if(empty($old['abilities'])&&!$abilities)return null;
 q('DELETE FROM acore_world.smart_scripts WHERE entryorguid=? AND source_type=0',[$id]);
 if(wbAiTextLive($id))q('DELETE FROM acore_world.creature_text WHERE CreatureID=?',[$id]);
 foreach(wbAiCompile($id,$abilities) as $row)q(insertSql('smart_scripts',$row),array_values($row));
 foreach(wbAiTextCompile($id,$abilities) as $row)q(insertSql('creature_text',$row),array_values($row));
 q('UPDATE acore_world.creature_template SET AIName=? WHERE entry=?',[$abilities?'SmartAI':'',$id]);
 return $abilities?wbAiFingerprint(wbAiLive($id),wbAiTextLive($id)):null;
}
function csAiRead($id){return revRead('creature_ai',$id)??[];}
function csAiWrite($id,$abilities,$hash){revWrite('creature_ai',$id,['abilities'=>$abilities,'ai_hash'=>$hash]);}
function wbAiPosted(){if(($_POST['abilities_present']??'')!=='1')throw new Exception('Ability editor missing; refresh page.');return wbAiRows($_POST['abilities']??[]);}
function wbAiView($p,$boss=true){
 $display=$p['abilities']??[];if($display){try{$catalog=wbSpellCatalog();foreach($display as &$v){if(($v['kind']??'spell')!=='spell')continue;$name=q('SELECT Name_Lang_enUS FROM acore_world.spell_dbc WHERE ID=?',[$v['spell']])->fetchColumn();$v['label']=$name?:($catalog[$v['spell']]??'Spell '.$v['spell']);}unset($v);}catch(Throwable $e){error_log('Spell labels: '.$e->getMessage());unset($v);}}?>
 <section class="cs-ai-editor <?=$boss?'wb-pane':''?>" <?=$boss?'id="wb-pane-abilities"':''?>>
 <h3>Abilities &amp; Combat AI</h3>
 <p class="muted">Configure your own combat behavior. Original raid scripts are not copied. Health and aggro triggers are once per combat reset. Test abilities in game.</p>
 <input type="hidden" name="abilities_present" data-role="present" value="0">
 <div class="cs-spell-search"><label>Find spell by name or ID<input data-role="query" maxlength="100" placeholder="e.g. Frostbolt"></label><button type="button" data-role="find">Find spells</button></div>
 <label>Search results<select data-role="results"><option value="">Search for spells</option></select></label>
 <div data-role="spell-preview" aria-live="polite"></div>
 <div><button type="button" data-role="add">Add selected spell</button> <button type="button" data-role="manual">Add spell by ID</button> <button type="button" data-role="summon">Add summon</button> <button type="button" data-role="talk">Add dialogue</button></div>
 <p data-role="status" role="status" class="muted"></p>
 <div data-role="list"></div>
 <p class="muted">No abilities means normal combat. Summons use normal, non-scripted creature entries below 900000, with a limited lifetime. Normal casts obey spell requirements; triggered casts bypass normal cast time and cost. Scripted instance spells may not work outdoors.</p>
 <script type="application/json" data-role="data"><?=json_encode($display,JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
 </section>
<?php }
