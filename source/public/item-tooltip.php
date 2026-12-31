<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see NOTICE.
// Item entries, not display IDs, identify real item stats. No external lookups or game writes.
if(!function_exists('q')){http_response_code(403);exit;}
function csItemTooltipData(array $row,array $spells=[],array $effects=[]): array {
 $r=array_change_key_case($row,CASE_LOWER);
 $n=fn($k)=>(int)($r[$k]??0);
 $lines=[];
 $add=function($text,$style='normal')use(&$lines){if($text!=='')$lines[]=['text'=>(string)$text,'style'=>$style];};
 $class=$n('class');$sub=$n('subclass');$slot=$n('inventorytype');
 $category=icOptions('class')[$class]??('Class '.$class);
 $subtype=icOptions('subclass',$class)[$sub]??'';
 $slotName=$slot?(icOptions('InventoryType')[$slot]??'Slot '.$slot):'';
 $add(implode(' · ',array_unique(array_filter([$slotName,$category,$subtype]))),'muted');
 $bond=[1=>'Binds when picked up',2=>'Binds when equipped',3=>'Binds when used',4=>'Quest item'];
 if(isset($bond[$n('bonding')]))$add($bond[$n('bonding')]);
 if($n('maxcount')>0)$add($n('maxcount')===1?'Unique':'Unique ('.$n('maxcount').')');
 $schools=['Physical','Holy','Fire','Nature','Frost','Shadow','Arcane'];
 $damage=0;
 for($i=1;$i<=2;$i++){
  $lo=(float)($r['dmg_min'.$i]??0);$hi=(float)($r['dmg_max'.$i]??0);
  if($hi>0||$lo>0){$add($lo.' – '.$hi.' '.($schools[$n('dmg_type'.$i)]??'').' Damage');$damage+=($lo+$hi)/2;}
 }
 if($damage>0&&$n('delay')>0)$add('Speed '.number_format($n('delay')/1000,2).' · '.number_format($damage/($n('delay')/1000),1).' base DPS');
 foreach(['armor'=>'Armor','block'=>'Block','holy_res'=>'Holy Resistance','fire_res'=>'Fire Resistance','nature_res'=>'Nature Resistance','frost_res'=>'Frost Resistance','shadow_res'=>'Shadow Resistance','arcane_res'=>'Arcane Resistance'] as $key=>$label)if($n($key))$add($n($key).' '.$label);
 for($i=1;$i<=10;$i++){
  $value=$n('stat_value'.$i);if(!$value)continue;
  $key=$n('stat_type'.$i);$label=icOptions('stat_type'.$i)[$key]??'Stat #'.$key;
  $add(($value>0?'+':'').$value.' '.$label,$key>=12?'effect':'normal');
 }
 $colors=[1=>'Meta',2=>'Red',4=>'Yellow',6=>'Orange',8=>'Blue',10=>'Purple',12=>'Green',14=>'Prismatic'];
 for($i=1;$i<=3;$i++)if($c=$n('socketcolor_'.$i))$add(($colors[$c]??'Color '.$c).' Socket','socket');
 if($n('socketbonus'))$add('Socket bonus: '.(!empty($effects['socket_bonus'])?$effects['socket_bonus']:'Enchantment #'.$n('socketbonus')),'effect');
 if($n('gemproperties')){
  if(isset($effects['gem_color']))$add(($colors[(int)$effects['gem_color']]??'Gem').' gem','socket');
  $add(!empty($effects['gem_effect'])?$effects['gem_effect']:'Gem properties #'.$n('gemproperties'),'effect');
 }
 if($n('maxdurability')>0)$add('Durability '.$n('maxdurability').' / '.$n('maxdurability'));
 if($n('requiredlevel')>0)$add('Requires level '.$n('requiredlevel'));
 if($n('requiredskill')>0)$add('Requires skill #'.$n('requiredskill').($n('requiredskillrank')?' ('.$n('requiredskillrank').')':''));
 if($n('requiredspell')>0)$add('Requires spell #'.$n('requiredspell'));
 if($n('requiredreputationfaction')>0)$add('Requires faction #'.$n('requiredreputationfaction').' standing '.$n('requiredreputationrank'));
 $cm=$n('allowableclass');$rm=$n('allowablerace');
 if($cm>0&&$cm!==2047&&($cm&1535)!==1535){
  $names=[1=>'Warrior',2=>'Paladin',4=>'Hunter',8=>'Rogue',16=>'Priest',32=>'Death Knight',64=>'Shaman',128=>'Mage',256=>'Warlock',1024=>'Druid'];$valid=[];
  foreach($names as $bit=>$name)if($cm&$bit)$valid[]=$name;
  if($valid)$add('Classes: '.implode(', ',$valid));
 }
 if($rm>0&&($rm&1791)!==1791)$add('Race restriction (mask '.$rm.')','muted');
 if($n('itemlevel'))$add('Item Level '.$n('itemlevel'),'muted');
 $triggers=[0=>'Use',1=>'Equip',2=>'Chance on hit',4=>'Soulstone',5=>'Use (no delay)',6=>'Learn'];
 for($i=1;$i<=5;$i++){
  $id=$n('spellid_'.$i);if($id<=0)continue;
  // The template's generic learning spell is a wrapper for the actual learned ability.
  if(in_array($id,[483,55884],true)&&$i===1&&$n('spellid_2')>0&&$n('spelltrigger_2')===6)continue;
  $detail=$spells[$id]??[];$trigger=$triggers[$n('spelltrigger_'.$i)]??'Spell';
  $label=trim((string)($detail['name']??''));$desc=trim((string)($detail['description']??''));
  $add($trigger.': '.($label!==''?$label:'Spell #'.$id).($desc!==''?' — '.$desc:''),'effect');
  if(!empty($detail['unresolved']))$add('Some spell values depend on game calculations.','muted');
 }
 if($n('itemset')>0)$add('Item set #'.$n('itemset'),'muted');
 if($n('stackable')>1)$add('Stacks to '.$n('stackable'),'muted');
 if(trim((string)($r['description']??''))!=='')$add((string)$r['description'],'flavor');
 return ['entry'=>$n('entry'),'name'=>(string)($r['name']??''),'quality'=>max(0,min(7,$n('quality'))),'lines'=>$lines,'buy'=>max(0,$n('buyprice')),'sell'=>max(0,$n('sellprice')),'buy_count'=>max(1,$n('buycount'))];
}
function csItemTooltipApi(){
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 $id=filter_var($_GET['item_tooltip']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
 if(!$id){http_response_code(404);exit;}
 session_write_close();header('Content-Type: application/json');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
 try{
  $row=icRow($id);if(!$row){http_response_code(404);echo '{"error":"Item not found."}';exit;}
  $r=array_change_key_case($row,CASE_LOWER);$ids=[];
  for($i=1;$i<=5;$i++)if((int)($r['spellid_'.$i]??0)>0)$ids[]=(int)$r['spellid_'.$i];
  $spells=csAssetSpellDetails($ids);
  // A realm-specific spell override may differ from client DBC data.
  foreach($ids as $sid)if(q('SELECT 1 FROM acore_world.spell_dbc WHERE ID=?',[$sid])->fetchColumn())unset($spells[$sid]);
  $effects=[];$gem=max(0,(int)($r['gemproperties']??0));$bonus=max(0,(int)($r['socketbonus']??0));
  if($gem||$bonus){$raw=csAssetCall(['item-effects',(string)$gem,(string)$bonus],65536);if($raw!==null)$effects=json_decode($raw,true)?:[];}
  echo json_encode(csItemTooltipData($row,$spells,$effects),JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
 }catch(Throwable $e){error_log($e->getMessage());http_response_code(500);echo '{"error":"Item details unavailable."}';}
 exit;
}
