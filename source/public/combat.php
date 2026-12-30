<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
function csCombatFields(){return [
'HealthModifier'=>['Health multiplier',0.01,100000], 'ManaModifier'=>['Mana multiplier',0,100000], 'ArmorModifier'=>['Armor multiplier',0,100000], 'DamageModifier'=>['Damage multiplier',0.01,1000], 'ExperienceModifier'=>['Experience multiplier',0,1000], 'BaseAttackTime'=>['Melee interval (ms)',100,60000], 'RangeAttackTime'=>['Ranged interval (ms)',100,60000], 'BaseVariance'=>['Melee variance',0,100], 'RangeVariance'=>['Ranged variance',0,100], 'speed_walk'=>['Walk speed multiplier',0.01,20], 'speed_run'=>['Run speed multiplier',0.01,20], 'speed_swim'=>['Swim speed multiplier',0.01,20], 'speed_flight'=>['Flight speed multiplier',0.01,20], 'detection_range'=>['Detection range',0,100], 'RegenHealth'=>['Regenerate health (0 or 1)',0,1], 'mingold'=>['Minimum loot copper',0,4294967295], 'maxgold'=>['Maximum loot copper',0,4294967295]];}
function csCombatNumber($key,$min,$max,$integer=false){$v=$_POST[$key]??null;if(!is_scalar($v)||!is_numeric($v)||!is_finite((float)$v)||$v<$min||$v>$max||($integer&&floor((float)$v)!=(float)$v)){ $message='Invalid '.(csCombatFields()[$key][0]??$key).': expected '.($integer?'an integer':'a number').' between '.$min.' and '.$max.'.';if(function_exists('csFieldFail'))csFieldFail($key,$message);throw new Exception($message);}return $integer?(int)$v:(float)$v;}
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
// A placement that belongs to a quest represents that same use, not another use.
function csCreatureUsageCounts(array $spawns,array $placements,array $refs): array {
 $guids=[];foreach($spawns as $row)$guids[(int)$row['guid']]=true;
 $quests=[];$covered=[];$staged=0;
 foreach($refs as $ref)if(preg_match('/^(?:Studio|World) quest ([0-9]+)$/D',$ref,$m))$quests[(int)$m[1]]=true;
 foreach($placements as $row){
    $p=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
    $qid=(int)($p['quest']??0);
    if($qid>0){$quests[$qid]=true;$covered[$qid]=true;}
    if(!isset($guids[(int)($row['guid']??0)]))$staged++;
 }
 $live=count($guids);$contexts=$live+$staged+count(array_diff_key($quests,$covered));
 return ['live'=>$live,'staged'=>$staged,'quests'=>count($quests),'contexts'=>$contexts,'shared'=>$contexts>1];
}
function csCreatureUsage($id,$spawns=null): array {
 $spawns??=q('SELECT guid FROM acore_world.creature WHERE id=?',[$id])->fetchAll(PDO::FETCH_ASSOC);
 $placements=q("SELECT guid,payload FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=?",[$id])->fetchAll(PDO::FETCH_ASSOC);
 return csCreatureUsageCounts($spawns,$placements,creatureQuestRefs((int)$id));
}
function csRequireSharedConfirmation(array $usage): void {
 if($usage['shared']&&($_POST['shared_confirm']??'')!=='1')throw new Exception('This creature template now has multiple uses. Review the current usage and confirm shared changes before continuing.');
}
function csUsageLabel(array $u): string {
 return $u['live'].' live spawn(s), '.$u['staged'].' staged placement(s), '.$u['quests'].' linked quest(s)';
}
function csCombatSave($id,$r,$usage){
csRequireSharedConfirmation($usage);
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
function csCreatureEditView(){
    $id=filter_var($_GET['cid']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>900000,'max_range'=>999999]]);
    if(!$id||!managedCreature($id)||wbOwned($id)){
        echo '<h1>Edit Creature</h1><section class="panel"><p class="error">Choose a managed regular creature from the Creature Library.</p><a class="cs-action cs-action-secondary" href="?view=creatures">← Creature Library</a></section>';return;
    }
    $snap=creatureSnapshot($id);
    $r=$snap['creature_template'][0]??null;
    if(!$r){echo '<h1>Edit Creature</h1><section class="panel"><p class="error">This creature is no longer published.</p><a class="cs-action cs-action-secondary" href="?view=creatures">← Creature Library</a></section>';return;}
    $owner=csSceneOwner($id);
    if($owner&&$owner['status']==='published'){
        echo '<h1>Edit Creature</h1><section class="panel"><p class="error">Published scene actor is locked while assigned to its quest.</p><a class="cs-action cs-action-primary" href="?view=placement&amp;quest='.h($owner['id']).'">View scene</a> · <a class="cs-action cs-action-secondary" href="?view=creatures">← Creature Library</a></section>';return;
    }
    csCombatForm($id,$r,csCreatureUsage($id,$snap['creature']));
}
function csCombatForm($id,$r,$usage){
    $live=$r;
    $pending=revRead('creature',$id);
    if($pending)$r=array_replace($r,$pending['changes']);
    $exp=(int)$r['exp'];$base=$exp>=0&&$exp<=2?q('SELECT `basehp'.$exp.'` FROM acore_world.creature_classlevelstats WHERE level=? AND class=?',[$r['minlevel'],$r['unit_class']])->fetchColumn():false;
    ?>
    <div class="top"><div><h1>Edit Creature</h1><p class="muted"><?=h($r['name'])?> · #<?=h($id)?></p></div><a class="cs-action cs-action-secondary" href="?view=creatures">← Creature Library</a></div>
    <section class="panel boss-workspace" id="ce-workspace">
      <p class="muted">Changes are saved as a revision. Publish Changes from the Creature Library to apply them to the managed realm.</p>
      <?php if($pending):?><p class="pill">Published · Unpublished Changes</p><?php endif;?>
      <?php if(isset($_SESSION['boss_notice'])):?><p class="guide" role="status"><?=h($_SESSION['boss_notice'])?></p><?php unset($_SESSION['boss_notice']);endif;?>
      <?php csNpcAdoptView($id,$live);?>
      <form method="post" id="ce-form"><?php token();?><input type="hidden" name="cid" value="<?=$id?>">
        <div class="tabs ce-tabs" id="ce-tabs" role="tablist" aria-label="Creature editor">
        <?php foreach(['general'=>'General','combat'=>'Combat & movement','abilities'=>'Abilities & Combat AI','loot'=>'Loot & Rewards'] as $key=>$label):?>
          <button type="button" role="tab" id="ce-tab-<?=$key?>" aria-controls="ce-panel-<?=$key?>" aria-selected="<?=$key==='general'?'true':'false'?>" data-ce-tab="<?=$key?>" <?=$key==='general'?'class="active"':''?>><?=h($label)?></button>
        <?php endforeach;?>
        </div>
        <section class="ce-tab-panel" id="ce-panel-general" role="tabpanel" aria-labelledby="ce-tab-general">
          <div class="cs-illustrated-form"><div class="cs-form-fields"><div class="cs-subject-lead" data-art="creature"><h2 class="cs-section-title">General</h2></div><div class="boss-fields">
          <label>Name<input name="name" required maxlength="100" value="<?=h($r['name'])?>"></label>
          <label>Subtitle<input name="subname" maxlength="100" value="<?=h($r['subname']??'')?>"></label>
          <?php foreach(['level'=>['minlevel','Minimum level',1,83],'maxlevel'=>['maxlevel','Maximum level',1,83],'rank'=>['rank','Creature rank (0–4)',0,4],'faction'=>['faction','Faction ID',1,65535]] as $k=>[$col,$label,$min,$max]):?>
            <label><?=h($label)?><input type="number" name="<?=$k?>" min="<?=$min?>" max="<?=$max?>" value="<?=h($r[$col])?>" required></label>
          <?php endforeach;?>
          </div>
          </div><div class="cs-form-art" data-art="creature" aria-hidden="true"></div></div>
          <?php csNpcForm($pending['npc']??csNpcRead($id));?>
          <?php if(psPlacementEligible((int)$id,0)):?><p><a class="cs-action cs-action-primary" href="?view=placement&amp;creature=<?=h($id)?>">Location &amp; spawns →</a></p><?php endif;?>
        </section>
        <section class="ce-tab-panel" id="ce-panel-combat" role="tabpanel" aria-labelledby="ce-tab-combat" hidden>
          <div class="cs-illustrated-form"><div class="cs-form-fields"><h2 class="cs-section-title" data-art="creature">Target health calculator</h2><p>Current level base HP: <?=h($base?:'Unavailable')?>. Target HP is an estimate using base health × multiplier × effective server health rate. Fixed level required. Enter the effective rank health rate from worldserver configuration; verify actual in-game HP.</p>
          <div class="boss-fields"><?php csHealthForm();?></div>
          <h2 class="cs-section-title" data-art="patrol">Combat, movement and resources</h2><div class="boss-fields">
          <?php foreach(csCombatFields() as $k=>$f):if(in_array($k,['mingold','maxgold'],true))continue;?>
            <label title="<?=h($f[0])?> — database field <?=h($k)?>"><?=h($f[0])?><input type="number" step="any" name="<?=h($k)?>" min="<?=h($f[1])?>" max="<?=h($f[2])?>" value="<?=h($r[$k])?>" required></label>
          <?php endforeach;?>
          </div><p class="muted">Attack intervals are milliseconds. Speed and resource fields are multipliers, not absolute values.</p></div><div class="cs-form-art" data-art="creature" aria-hidden="true"></div></div>
        </section>
        <section class="ce-tab-panel" id="ce-panel-abilities" role="tabpanel" aria-labelledby="ce-tab-abilities" hidden>
          <?php wbAiView(['abilities'=>$pending['abilities']??csAiRead($id)['abilities']??[]],false);?>
        </section>
        <section class="ce-tab-panel" id="ce-panel-loot" role="tabpanel" aria-labelledby="ce-tab-loot" hidden>
          <?php wbLootView(['loot'=>$pending['loot']??csLootRead($id)['loot']??[]],$r);?>
        </section>
        <div class="boss-step">
          <?php if($usage['shared']):?>
          <p class="error">Shared template: <?=h(csUsageLabel($usage))?>. Changes apply to every use. Duplicate the creature if only one encounter should change.</p>
          <label><input type="checkbox" name="shared_confirm" value="1" required> Apply changes to all encounters using this template</label>
          <?php elseif($usage['contexts']===1):?><p class="muted">Template usage: <?=h(csUsageLabel($usage))?>.</p><?php endif;?>
          <button class="primary" name="action" value="cm_edit">Save changes</button>
          <a class="cs-action cs-action-secondary" href="?view=creatures">Cancel</a>
        </div>
      </form>
    </section>
    <style>#ce-workspace [hidden]{display:none!important}.ce-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px}.ce-tab-panel{min-width:0}.ce-tab-panel .boss-fields{margin-bottom:18px}</style>
    <script src="creature-edit.js?v=360-final-preview" defer></script>
    <?php
}
