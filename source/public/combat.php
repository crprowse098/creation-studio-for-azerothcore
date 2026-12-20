<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
function csCombatFields(){return [
'HealthModifier'=>['Health multiplier',0.01,100000], 'ManaModifier'=>['Mana multiplier',0,100000], 'ArmorModifier'=>['Armor multiplier',0,100000], 'DamageModifier'=>['Damage multiplier',0.01,1000], 'ExperienceModifier'=>['Experience multiplier',0,1000], 'BaseAttackTime'=>['Melee interval (ms)',100,60000], 'RangeAttackTime'=>['Ranged interval (ms)',100,60000], 'BaseVariance'=>['Melee variance',0,100], 'RangeVariance'=>['Ranged variance',0,100], 'speed_walk'=>['Walk speed multiplier',0.01,20], 'speed_run'=>['Run speed multiplier',0.01,20], 'speed_swim'=>['Swim speed multiplier',0.01,20], 'speed_flight'=>['Flight speed multiplier',0.01,20], 'detection_range'=>['Detection range',0,100], 'RegenHealth'=>['Regenerate health (0 or 1)',0,1], 'mingold'=>['Minimum loot copper',0,4294967295], 'maxgold'=>['Maximum loot copper',0,4294967295]];}
function csCombatNumber($key,$min,$max,$integer=false){$v=$_POST[$key]??null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||$v<$min||$v>$max||($integer&&floor((float)$v)!=(float)$v))throw new Exception('Invalid '.(csCombatFields()[$key][0]??$key).': expected '.($integer?'an integer':'a number').' between '.$min.' and '.$max.'.');return $integer?(int)$v:(float)$v;}
function csHealthMode(){
 $mode=$_POST['health_mode']??((($_POST['target_hp']??'')!=='')?'target':'multiplier');
 if(!in_array($mode,['multiplier','target'],true))throw new Exception('Invalid health mode.');
 return $mode;
}
function csHealthMultiplier($base,$hp,$rate){
 if(!is_numeric($base)||$base<=0)throw new Exception('Base HP unavailable for selected level and class.');
 $mult=$hp/($base*$rate);
 if(!is_finite($mult)||$mult<0.01||$mult>100000)throw new Exception('Calculated health multiplier '.sprintf('%.8g',$mult).' outside range 0.01–100000. Choose a different target HP or multiplier.');
 return $mult;
}
function csHealthForm($rate=1){ ?>
<label>Health calculation<select name="health_mode" onchange="const f=this.form;const t=this.value==='target';f.elements.target_hp.disabled=!t;f.elements.target_hp.required=t;f.elements.hp_rate.disabled=!t;f.elements.HealthModifier.readOnly=t;"><option value="multiplier">Use health multiplier</option><option value="target">Set target HP</option></select></label>
<label>Target HP (actual points)<input type="number" name="target_hp" min="1" max="2147483647" disabled></label><label>Effective server HP rate<input type="number" name="hp_rate" step="any" min="0.0001" max="10000" value="<?=h($rate)?>" disabled></label>
<?php }
function csCombatSave($id,$r){
if(($_POST['shared_confirm']??'')!=='1')throw new Exception('Confirm shared template changes.');
$name=trim($_POST['name']??'');if($name===''||strlen($name)>100)throw new Exception('Invalid name');
$level=csCombatNumber('level',1,83,true);$maxlevel=csCombatNumber('maxlevel',$level,83,true);
$values=['name'=>$name,'minlevel'=>$level,'maxlevel'=>$maxlevel,'rank'=>csCombatNumber('rank',0,4,true),'faction'=>csCombatNumber('faction',1,65535,true)];
if(isset($_POST['subname'])){if(!is_string($_POST['subname'])||strlen($_POST['subname'])>100)throw new Exception('Invalid subtitle');$values['subname']=$_POST['subname'];}
foreach(csCombatFields() as $k=>$f)$values[$k]=csCombatNumber($k,$f[1],$f[2],in_array($k,['BaseAttackTime','RangeAttackTime','RegenHealth','mingold','maxgold'],true));
if($values['mingold']>$values['maxgold'])throw new Exception('Minimum gold exceeds maximum.');
if(csHealthMode()==='target'){
if($level!==$maxlevel)throw new Exception('Target HP requires a fixed creature level.');
$hp=csCombatNumber('target_hp',1,2147483647,true);$rate=csCombatNumber('hp_rate',0.0001,10000);$exp=(int)$r['exp'];if($exp<0||$exp>2)throw new Exception('Unsupported expansion health column.');
$base=q('SELECT `basehp'.$exp.'` FROM acore_world.creature_classlevelstats WHERE level=? AND class=?',[$level,$r['unit_class']])->fetchColumn();if(!$base||$base<1)throw new Exception('Missing base health statistics.');$mult=csHealthMultiplier($base,$hp,$rate);$values['HealthModifier']=$mult;
}
return $values;
}
function csCombatForm($id,$r,$refs,$count){if($pending=revRead('creature',$id))$r=array_replace($r,$pending['changes']);$exp=(int)$r['exp'];$base=$exp>=0&&$exp<=2?q('SELECT `basehp'.$exp.'` FROM acore_world.creature_classlevelstats WHERE level=? AND class=?',[$r['minlevel'],$r['unit_class']])->fetchColumn():false; ?>
<?php revButtons('creature',$id);?><details><summary>Edit</summary><form method="post"><?php token();?><input type="hidden" name="cid" value="<?=$id?>"><p class="error">Shared template: <?=$count?> existing spawns. <?=h(implode(', ',$refs))?>. Duplicate the creature instead if changes should apply only to a new encounter.</p><h3>General</h3><div class="grid"><label>Subtitle<input name="subname" maxlength="100" value="<?=h($r['subname']??'')?>"></label><label>Name<input name="name" required value="<?=h($r['name'])?>"></label><?php foreach(['level'=>'minlevel','maxlevel'=>'maxlevel','rank'=>'rank','faction'=>'faction'] as $k=>$col):?><label><?=h($col)?><input type="number" name="<?=$k?>" value="<?=h($r[$col])?>" required></label><?php endforeach;?></div><h3>Target health calculator</h3><p>Current level base HP: <?=h($base?:'Unavailable')?>. Target HP is an estimate using base health × multiplier × effective server health rate. Choose multiplier mode to retain or change the multiplier directly. Fixed level required. Enter the effective rank health rate from worldserver configuration; actual in-game HP must be verified.</p><div class="grid"><?php csHealthForm();?></div><h3>Combat, movement and resources</h3><div class="grid"><?php foreach(csCombatFields() as $k=>$f):if(in_array($k,['mingold','maxgold'],true))continue;?><label title="<?=h($f[0])?> — database field <?=h($k)?>"><?=h($f[0])?><input type="number" step="any" name="<?=h($k)?>" min="<?=h($f[1])?>" max="<?=h($f[2])?>" value="<?=h($r[$k])?>" required></label><?php endforeach;?></div><p>Gold is in copper (10,000 copper = 1 gold). Attack interval is milliseconds. Speed and resource fields are multipliers, not absolute values.</p><?php wbAiView(['abilities'=>$pending['abilities']??csAiRead($id)['abilities']??[]],false);wbLootView(['loot'=>$pending['loot']??csLootRead($id)['loot']??[]],$r);?><label><input type="checkbox" name="shared_confirm" value="1" required> Apply changes to all encounters using this template</label><button name="action" value="cm_edit">Save changes</button></form></details><?php }
