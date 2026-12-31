<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// Included by the authenticated Studio controller; never a standalone endpoint.
if(!function_exists('q')){http_response_code(403);exit;}
function icFields(){ $fields=['name'=>['Name','text',0,255],'description'=>['Description','text',0,255],'class'=>['Class','number',0,16],'subclass'=>['Subclass','number',0,20],'displayid'=>['Display ID','number',1,2147483647],'Quality'=>['Quality','number',0,7],'bonding'=>['Bonding (0 none, 1 pickup, 2 equip, 3 use, 4 quest)','number',0,4],'InventoryType'=>['Inventory type','number',0,28],'ItemLevel'=>['Item level','number',0,1000],'RequiredLevel'=>['Required level','number',0,80],'maxcount'=>['Maximum count (0 unlimited)','number',0,2147483647],'stackable'=>['Stack size','number',1,2147483647],'BuyPrice'=>['Buy price (copper)','number',0,2147483647],'SellPrice'=>['Sell price (copper)','number',0,2147483647],'startquest'=>['Starts quest (0 none)','number',0,2147483647],'PageText'=>['Page text (0 none)','number',0,2147483647], 'armor'=>['Armor','number',0,65535], 'delay'=>['Attack delay (ms)','number',0,65535], 'MaxDurability'=>['Durability','number',0,65535], 'RequiredSkill'=>['Required skill','number',0,65535], 'RequiredSkillRank'=>['Required skill rank','number',0,65535], 'sheath'=>['Sheath type','number',0,7]]; for($i=1;$i<=10;$i++){ $fields['stat_type'.$i]=['Stat '.$i.' type','number',0,255]; $fields['stat_value'.$i]=['Stat '.$i.' value','number',-32768,32767]; } return array_intersect_key($fields,icColumns()); }
function icColumns(){static $cols=null;if($cols===null){$cols=array_fill_keys(q('SHOW COLUMNS FROM acore_world.item_template')->fetchAll(PDO::FETCH_COLUMN),true);}return $cols;}
function icOptions($k,$class=12){$all=[
'InventoryType'=>['Non-equippable','Head','Neck','Shoulder','Shirt','Chest','Waist','Legs','Feet','Wrists','Hands','Finger','Trinket','One-hand weapon','Shield','Bow','Back','Two-hand weapon','Bag','Tabard','Robe','Main hand','Off hand','Held in off hand','Ammo','Thrown','Gun / crossbow / wand','Quiver','Relic'],
'class'=>['Consumable','Container','Weapon','Gem','Armor','Reagent','Projectile','Trade goods','Generic','Recipe','Money','Quiver','Quest','Key','Permanent','Miscellaneous','Glyph'],
'Quality'=>['Poor','Common','Uncommon','Rare','Epic','Legendary','Artifact','Heirloom'], 'bonding'=>['None','On pickup','On equip','On use','Quest'], 'sheath'=>['None','Two-hand weapon','Staff','One-hand weapon','Shield','Enchanter rod','Off hand','Other'],
'stat'=>[0=>'Mana',1=>'Health',3=>'Agility',4=>'Strength',5=>'Intellect',6=>'Spirit',7=>'Stamina',12=>'Defense',13=>'Dodge',14=>'Parry',15=>'Block',16=>'Melee hit',17=>'Ranged hit',18=>'Spell hit',19=>'Melee crit',20=>'Ranged crit',21=>'Spell crit',28=>'Melee haste',29=>'Ranged haste',30=>'Spell haste',31=>'Hit rating',32=>'Critical strike',35=>'Resilience',36=>'Haste',37=>'Expertise',38=>'Attack power',39=>'Ranged attack power',40=>'Feral attack power',41=>'Spell healing',42=>'Spell damage',43=>'Mana regeneration',44=>'Armor penetration',45=>'Spell power',46=>'Health regeneration',47=>'Spell penetration',48=>'Block value']];
$subs=[0=>['Consumable','Potion','Elixir','Flask','Scroll','Food & drink','Item enhancement','Bandage','Other'],1=>['Bag','Soul bag','Herb bag','Enchanting bag','Engineering bag','Gem bag','Mining bag','Leatherworking bag','Inscription bag'],2=>['Axe','Two-hand axe','Bow','Gun','Mace','Two-hand mace','Polearm','Sword','Two-hand sword','Obsolete','Staff','Exotic','Two-hand exotic','Fist weapon','Miscellaneous','Dagger','Thrown','Spear','Crossbow','Wand','Fishing pole'],3=>['Red','Blue','Yellow','Purple','Green','Orange','Meta','Simple','Prismatic'],4=>['Miscellaneous','Cloth','Leather','Mail','Plate','Buckler','Shield','Libram','Idol','Totem','Sigil'],5=>['Reagent'],6=>[2=>'Arrow',3=>'Bullet'],7=>['Trade goods','Parts','Explosives','Devices','Jewelcrafting','Cloth','Leather','Metal & stone','Meat','Herb','Elemental','Other','Enchanting','Materials','Armor enchantment','Weapon enchantment'],8=>['Generic'],9=>['Book','Leatherworking','Tailoring','Engineering','Blacksmithing','Cooking','Alchemy','First aid','Enchanting','Fishing','Jewelcrafting','Inscription'],10=>['Money'],11=>[2=>'Quiver',3=>'Ammo pouch'],12=>['Quest'],13=>['Key','Lockpick'],14=>['Permanent'],15=>['Junk','Reagent','Pet','Holiday','Other','Mount'],16=>[1=>'Warrior',2=>'Paladin',3=>'Hunter',4=>'Rogue',5=>'Priest',6=>'Death knight',7=>'Shaman',8=>'Mage',9=>'Warlock',11=>'Druid']];
return $k==='subclass'?($subs[$class]??[]):($all[preg_match('/^stat_type[0-9]+$/',$k)?'stat':$k]??null);}
function icPendingChanges($pending){$changes=$pending['changes']??[];unset($changes['StatsCount']);$allowed=icFields();if(!$changes||array_diff_key($changes,$allowed))throw new Exception('Pending revision contains unsupported fields. Open the item and save again; your supported changes are retained.');return $changes;}
function icOwned($id){return (bool)q('SELECT 1 FROM audit WHERE message LIKE ? LIMIT 1',["Created custom item $id from source %"])->fetchColumn();}
function icRow($id){return q('SELECT * FROM acore_world.item_template WHERE entry=?',[$id])->fetch(PDO::FETCH_ASSOC);}
function icAction($action,$publish=false,$draftId=0){global $db;$db->beginTransaction();
 if($publish&&($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver before publishing an item.');
 if($publish){$draft=deployRequire('item',$draftId);$_POST=$draft['post']+['offline'=>'1'];}
 elseif(!empty($_POST['deploy_token'])){$draftId=num($_POST['item_id']??0,900000,999999);deployRequire('item',$draftId);}
 $id=csFieldNum('item_id',$_POST['item_id']??0,900000,999999);$old=q('SELECT * FROM acore_world.item_template WHERE entry=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
 if(in_array($action,['ic_edit','ic_export','ic_publish','ic_discard'],true)){if(!$old||!icOwned($id))throw new Exception('Only Studio-created items may be managed.');$r=$old;}else{if($old||icOwned($id)||($draftId!==$id&&(!csContentIdFree('item',$id)||deployRead('item',$id,true))))csFieldFail('item_id','Custom item ID already used or reserved.');$base=num($_POST['base']??0,0);$r=$base?icRow($base):[];if($base&&!$r)throw new Exception('Source item not found.');$r['entry']=$id;if(!$base&&isset(icColumns()['VerifiedBuild']))$r['VerifiedBuild']=12340;}
 if($action==='ic_export'){$db->rollBack();header('Content-Type: text/plain');header('Content-Disposition: attachment; filename="item-'.$id.'.sql"');echo 'START TRANSACTION;'."\n".'INSERT INTO `acore_world`.`item_template` (`'.implode('`,`',array_keys($r)).'`) VALUES ('.implode(',',array_map(fn($v)=>$v===null?'NULL':"CONVERT(X'".bin2hex((string)$v)."' USING utf8mb4)",array_values($r))).');'."\nCOMMIT;\n";exit;}
 if($action==='ic_discard'){revWrite('item',$id,null);$db->commit();return;}
 if($action==='ic_publish'){ $pending=revRead('item',$id); if(!$pending||!revBaseMatches($pending['base'],$old))throw new Exception('Live item changed or no pending revision. Discard and edit again.'); $changes=icPendingChanges($pending); if(isset($changes['displayid'])&&!q('SELECT 1 FROM acore_world.item_template WHERE displayid=? LIMIT 1',[$changes['displayid']])->fetchColumn())throw new Exception('Choose an existing display ID.'); q('UPDATE acore_world.item_template SET '.implode(',',array_map(fn($k)=>'`'.$k.'`=?',array_keys($changes))).' WHERE entry=?',array_merge(array_values($changes),[$id])); q('INSERT INTO audit(message) VALUES (?)',["Edited custom item $id: ".json_encode($old,JSON_THROW_ON_ERROR)]);revWrite('item',$id,null);$db->commit();return;}
 foreach(icFields() as $k=>$f){if(!array_key_exists($k,$_POST))throw new Exception('Missing item field: '.$k);$v=$_POST[$k];if($f[1]==='text'){if(!is_string($v)||strlen($v)>$f[3]||($k==='name'&&trim($v)===''))throw new Exception('Invalid '.$k);$r[$k]=$v;}else $r[$k]=csFieldNum($k,$v,$f[2],$f[3]);}
 if(($r['maxcount']??0)&&($r['stackable']??1)>$r['maxcount'])throw new Exception('Stack size exceeds maximum count.');if(!isset($r['displayid'])||!q('SELECT 1 FROM acore_world.item_template WHERE displayid=? LIMIT 1',[$r['displayid']])->fetchColumn())throw new Exception('Choose an existing display ID.');
 if($action==='ic_create'&&!empty($_POST['clear_links'])){foreach(array_keys($r) as $k)if(preg_match('/^(spellid_[1-5]|spelltrigger_[1-5]|spellcharges_[1-5]|spellppmRate_[1-5]|spellcooldown_[1-5]|spellcategory_[1-5]|spellcategorycooldown_[1-5]|ScriptName)$/i',$k))$r[$k]=strcasecmp($k,'ScriptName')===0?'':(stripos($k,'cooldown')!==false?-1:0);foreach(['startquest','PageText'] as $link)if(isset(icColumns()[$link]))$r[$link]=0;}
 if($action==='ic_edit'){$pending=revRead('item',$id);if($pending&&!revBaseMatches($pending['base'],$old))throw new Exception('Live item changed; discard pending revision first.');revWrite('item',$id,['base'=>$old,'changes'=>array_intersect_key($r,icFields())]);$db->commit();$_SESSION['item_notice']='Changes saved; live item unchanged.';return;}else {
 if(!$publish){$post=deployPost(array_merge(['item_id','base','clear_links'],array_keys(icFields())));deployWrite('item',$id,['name'=>$r['name'],'post'=>$post,'row'=>$r]);$db->commit();$_SESSION['item_notice']='Item draft saved. Publish from the Item Library.';return;}
 if($draftId!==$id)throw new Exception('Draft identity mismatch.');
 $r=array_intersect_key($r,icColumns());q(insertSql('item_template',$r),array_values($r));}
 q('INSERT INTO audit(message) VALUES (?)',[$action==='ic_create'?"Created custom item $id from source $base":"Edited custom item $id: ".json_encode($old,JSON_THROW_ON_ERROR)]);deployWrite('item',$id,null);$db->commit();$_SESSION['item_notice']='Item published. Restart worldserver before testing.';}
function icTabs($item=false){?><nav class="panel" style="display:flex;gap:24px"><a href="?view=creatures" <?=!$item?'aria-current="page" style="font-weight:bold"':''?>>Creature</a><a href="?view=items" <?=$item?'aria-current="page" style="font-weight:bold"':''?>>Item</a></nav><?php }
function icView(){
    $draftId=num($_GET['item_draft']??0,0,999999);$draft=$draftId?deployRead('item',$draftId):null;
    $base=num($draft['post']['base']??$_GET['base']??0,0);
    $edit=num($_GET['item_edit']??0,0);
    $r=$edit?icRow($edit):($base?icRow($base):[]);
    $missing=false;
    if($edit&&(!icOwned($edit)||!$r)){$edit=0;$base=0;$r=[];$missing=true;}
    elseif($edit){$base=0;}
    elseif($base&&!$r){$base=0;$r=[];$missing=true;}
    if($edit&&($pending=revRead('item',$edit)))$r=array_replace($r,array_intersect_key($pending['changes'],icFields()));
    if($draft)$r=$draft['row'];
    $rawTerm=$_GET['item_find']??'';
    $term=is_string($rawTerm)?trim(substr($rawTerm,0,100)):'';
    $rows=[];
    if($term!==''){
        $numeric=ctype_digit($term)?(int)$term:0;
        $rows=q('SELECT entry,name,displayid,Quality,class,ItemLevel FROM acore_world.item_template WHERE entry=? OR displayid=? OR name LIKE ? ORDER BY (entry=?) DESC,(displayid=?) DESC,name,entry LIMIT 51',[$numeric,$numeric,'%'.$term.'%',$numeric,$numeric])->fetchAll(PDO::FETCH_ASSOC);
    }
    $more=count($rows)>50;$rows=array_slice($rows,0,50);$matchCount=count($rows);
    $selected=$base?:$edit;
    if($selected&&!in_array($selected,array_map('intval',array_column($rows,'entry')),true)&&$r)$rows[]=$r;
    if(!$selected&&$rows)$selected=(int)$rows[0]['entry'];
    $iconRaw=is_readable(__DIR__.'/../reference-icons.json')?file_get_contents(__DIR__.'/../reference-icons.json'):false;
    $iconMap=is_string($iconRaw)?json_decode($iconRaw,true):[];
    if(!is_array($iconMap))$iconMap=[];
    $sources=[];$qualities=icOptions('Quality');$classes=icOptions('class');
    foreach($rows as $item){
        $entry=(int)$item['entry'];$display=(int)$item['displayid'];
        $sources[$entry]=['entry'=>$entry,'name'=>(string)$item['name'],'display'=>$display,
            'model'=>!empty($iconMap[$display]['model']),
            'quality'=>$qualities[(int)($item['Quality']??0)]??'Unknown',
            'category'=>$classes[(int)($item['class']??-1)]??'Unknown',
            'level'=>(int)($item['ItemLevel']??0)];
    }
    if(!isset($sources[$selected]))$selected=0;
    $viewerAvailable=is_file(__DIR__.'/item-viewer/index.html');
    $creatureViewerAvailable=is_file(__DIR__.'/viewer/index.html');
    $cloneUrl=fn($entry)=>'?view=items&base='.$entry.($term!==''?'&item_find='.rawurlencode($term):'');
    icTabs(true);
    ?>
    <div class="top"><h1><?=$edit?'Edit Item':'Create Item'?></h1><a class="cs-action cs-action-secondary" href="?view=creatures&amp;kind=item">← Item Library</a></div>
    <p class="muted">Create an independent item, clone an existing template, or use only its appearance. Original items remain unchanged.</p>
    <?php if(isset($_SESSION['item_notice'])){echo '<p class="panel">'.h($_SESSION['item_notice']).'</p>';unset($_SESSION['item_notice']);} ?>
    <?php if($missing):?><p class="error">The requested source or managed item is no longer available. Choose another item.</p><?php endif;?>
    <style>
      .item-workspace [hidden]{display:none!important}
      .item-workspace .ic-source-actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
      .item-workspace .ic-source-actions a{padding:11px 14px;border-radius:7px}
      .item-workspace .ic-preview-fallback{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;width:100%;padding:18px;box-sizing:border-box;background:#1b2635;overflow-wrap:anywhere;text-align:center}
      .item-workspace .ic-preview-header{display:flex;justify-content:space-between;gap:12px;width:100%;padding-bottom:10px;border-bottom:1px solid #39465a;color:#e6b96e;font-weight:600;font-size:13px}
      .item-workspace .ic-icon-large{width:96px;height:96px;image-rendering:auto;border:1px solid #46566d;border-radius:10px;object-fit:contain}
      .item-workspace .ic-icon-empty{width:96px;height:96px;border:1px dashed #46566d;border-radius:10px;display:grid;place-items:center;font-size:13px;color:#93a3ba}
      .item-workspace .ic-applied-icon{display:block;width:48px;height:48px;border-radius:7px;object-fit:contain;margin-top:8px}
      .item-workspace .ic-stat-details{margin-top:22px}.item-workspace .ic-stat-details summary{cursor:pointer;color:#e8bd75;font-weight:600}
      .item-workspace .ic-design-text{overflow-wrap:anywhere}
      .item-workspace .ic-icon-stage{height:auto;min-height:0;align-self:start;display:block;background:#1b2635}
      .item-workspace .ic-icon-stage iframe{height:420px;width:100%;display:block}
      .item-workspace .ic-source-list{max-height:230px;overflow:auto;display:grid;gap:5px;margin:8px 0 14px}
      .item-workspace .ic-source-row{display:flex;align-items:center;gap:10px;text-align:left;min-width:0;width:100%;margin:0;padding:8px}
      .item-workspace .ic-source-row[aria-pressed=true]{border-color:#e6b96e;background:#303a49}
      .item-workspace .ic-thumb{width:36px;height:36px;flex:0 0 36px;object-fit:contain;border:1px solid #46566d;border-radius:5px}
      .item-workspace .ic-source-row span{overflow-wrap:anywhere}
      .item-workspace .ic-source-row small{display:block;color:#aebed1}
      #ic-preview-note{margin:0;font-size:13px;color:#aebed1}
    </style>
    <section class="panel boss-workspace item-workspace">
      <div class="cs-subject-lead" data-art="item"><h2 class="cs-section-title">1. Choose an appearance</h2></div>
      <form method="get" class="boss-search" id="ic-search">
        <input type="hidden" name="view" value="items">
        <?php if($draft):?><input type="hidden" name="item_draft" value="<?=h($draftId)?>"><?php elseif($edit):?><input type="hidden" name="item_edit" value="<?=$edit?>"><?php elseif($base):?><input type="hidden" name="base" value="<?=$base?>"><?php endif;?>
        <label>Find an item by name, entry or display ID<input name="item_find" maxlength="100" value="<?=h($term)?>" placeholder="Search items"></label>
        <button type="submit">Find appearances</button>
      </form>
      <?php if($term!==''):?><p class="muted"><?=$matchCount?> matching item<?=$matchCount===1?'':'s'?><?=$more?' · Refine your search for more.':''?></p><?php endif;?>
      <div class="creature-preview-grid">
        <div>
          <label>Appearance source<select id="ic-source"><option value="">Choose an item</option><?php foreach($sources as $entry=>$source):?><option value="<?=$entry?>" <?=$entry===$selected?'selected':''?>><?=h($source['name'].' ('.$entry.')')?></option><?php endforeach;?></select></label>
          <?php if($sources):?><div class="ic-source-list" id="ic-source-list" aria-label="Matching item appearances">
          <?php foreach($sources as $entry=>$source):?><button class="ic-source-row" type="button" data-entry="<?=$entry?>" aria-pressed="<?=$entry===$selected?'true':'false'?>">
            <?php if($source['display']>0):?><img class="ic-thumb" data-cs-item="<?=$entry?>" tabindex="0" alt="Item details" loading="lazy" width="36" height="36" src="?ic_icon=<?=$source['display']?>" onerror="this.style.visibility='hidden'"><?php endif;?>
            <span><?=h($source['name'])?><small><?=h('#'.$entry.' · '.$source['quality'])?></small></span>
          </button><?php endforeach;?></div><?php endif;?>
          <label>Display model<select id="ic-model" disabled><option value="">Choose an item first</option></select></label>
          <p class="muted" id="ic-source-status" role="status">Choose an item to preview.</p>
          <a class="cs-action cs-action-secondary" id="ic-preview-open" target="_blank" rel="noopener" hidden>Open full viewer ↗</a>
          <button id="ic-preview-toggle" type="button" hidden>Show icon preview</button>
          <div class="ic-source-actions">
            <a id="ic-clone" class="primary cs-action cs-action-primary" <?=$edit?'style="display:none"':''?> <?=$selected?'href="'.h($cloneUrl($selected)).'"':'hidden'?>>Clone selected item</a>
            <button type="button" id="ic-use-appearance" disabled>Use appearance only</button>
          </div>
          <?php if(!$edit):?><a class="cs-action cs-action-primary" href="?view=items">Create from scratch</a><?php endif;?>
          <p id="ic-applied-status" class="muted" role="status"><?=$edit?'Use appearance only changes the Display ID below.':'Clone copies the source template. Use appearance only changes the Display ID below.'?></p>
        </div>
        <div class="creature-preview-stage ic-icon-stage">
          <div class="ic-preview-fallback" id="ic-fallback">
            <header class="ic-preview-header"><span>ITEM PREVIEW</span><span id="ic-preview-id">No selection</span></header>
            <img id="ic-source-icon" class="ic-icon-large" alt="Selected item icon" hidden>
            <div id="ic-source-icon-empty" class="ic-icon-empty">No local icon</div>
            <strong id="ic-preview-name">Select an item</strong>
            <p id="ic-preview-note">Find an item to see its local appearance.</p>
          </div>
          <iframe id="ic-preview-frame" title="Selected item 3D preview" allowfullscreen hidden></iframe>
        </div>
      </div>
      <form method="post" id="ic-design"><?php token();?><?php if($draft):?><input type="hidden" name="deploy_token" value="<?=h(pkHash($draft))?>"><?php endif;?>
        <input type="hidden" name="base" value="<?=$base?>">
        <section class="boss-step" id="ic-design-step"><div class="cs-illustrated-form"><div class="cs-form-fields">
          <h2 class="cs-section-title" data-art="item">2. <?=$edit?'Edit your item':'Design your item'?></h2>
          <p class="muted ic-design-text"><?=h($edit?'Changes are staged until you publish them from the Item Library.':($base?'Cloning item #'.$base.' — '.$r['name'].'. Source properties are copied; adjust the fields below.':'Creating from scratch. Select an appearance above or enter an existing display ID.'))?></p>
          <div class="boss-fields">
          <label>Custom item ID (900000–999999)<input type="number" name="item_id" data-cs-id="item" min="900000" max="999999" required value="<?=$edit?:($draft?$draftId:'')?>" <?=$edit||$draft?'readonly':''?>></label>
          <?php
          $defaults=['class'=>12,'Quality'=>1,'bonding'=>4,'ItemLevel'=>1,'maxcount'=>1,'stackable'=>1];
          $fields=icFields();$statFields=[];foreach($fields as $k=>$f)if(preg_match('/^stat_(type|value)[0-9]+$/',$k)){$statFields[$k]=$f;unset($fields[$k]);}
          $renderField=function($k,$f)use($r,$defaults){
            $value=$r[$k]??$defaults[$k]??($f[1]==='text'?'':0);
            $opts=icOptions($k,(int)($r['class']??12));
            ?><label<?=in_array($k,['name','description'],true)?' class="wide"':''?>><?=h($f[0])?>
              <?php if($opts!==null):if(!array_key_exists($value,$opts))$opts[$value]='Existing value';?><select name="<?=h($k)?>"><?php foreach($opts as $n=>$label):?><option value="<?=h($n)?>" <?=$n==$value?'selected':''?>><?=h($label)?> (<?=h($n)?>)</option><?php endforeach;?></select>
              <?php else:?><input name="<?=h($k)?>" type="<?=$f[1]==='text'?'text':'number'?>" value="<?=h($value)?>" <?=$f[1]==='text'?'maxlength="255"':'min="'.$f[2].'" max="'.$f[3].'"'?> <?=$k==='description'?'':'required'?>><?php endif;?>
              <?php if($k==='displayid'):?><img id="ic-preview" class="ic-applied-icon" alt="Applied appearance icon" <?=(int)$value>0?'src="?ic_icon='.(int)$value.'"':'hidden'?> onerror="this.hidden=true"><small>Display used when this item is published.</small><?php endif;?>
            </label><?php
          };
          foreach($fields as $k=>$f)$renderField($k,$f);
          ?>
          </div>
          </div><div class="cs-form-art" data-art="item" aria-hidden="true"></div></div>
          <?php if($statFields):?><details class="ic-stat-details" <?=$base||$edit?'open':''?>><summary>Item stats</summary><div class="boss-fields"><?php foreach($statFields as $k=>$f)$renderField($k,$f);?></div></details><?php endif;?>
          <?php if(!$edit&&$base):?><label class="boss-confirm"><input type="checkbox" name="clear_links" value="1" <?=!$draft||!empty($draft['post']['clear_links'])?'checked':''?>> Clear inherited spells, scripts, quest and page links</label><p class="muted">Other source properties are retained, including stats and restrictions.</p><?php endif;?>
        </section>
        <section class="boss-step">
          <h2 class="cs-section-title" data-art="tools">3. <?=$edit?'Save changes':'Save draft'?></h2>
          <p class="muted">Custom item IDs may show a red question mark in the original game client even with a valid display. Studio never modifies client files. Use an existing item ID in the Quest editor for original client icons.</p>
          
          <button class="primary" name="action" value="<?=$edit?'ic_edit':'ic_create'?>"><?=$edit?'Save changes':'Save draft'?></button> <a class="cs-action cs-action-secondary" href="?view=creatures&amp;kind=item">Cancel</a>
        </section>
      </form>
    </section>
    <script>
    (()=>{
        const $=id=>document.getElementById(id), sources=<?=json_encode((object)$sources,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?>;
        const canItem=<?=$viewerAvailable?'true':'false'?>,canCreature=<?=$creatureViewerAvailable?'true':'false'?>;
        const term=<?=json_encode($term,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)?>;
        const src=$('ic-source'),model=$('ic-model'),status=$('ic-source-status'),clone=$('ic-clone'),use=$('ic-use-appearance'),
            icon=$('ic-source-icon'),iconEmpty=$('ic-source-icon-empty'),fallback=$('ic-fallback'),frame=$('ic-preview-frame'),
            open=$('ic-preview-open'),toggle=$('ic-preview-toggle'),note=$('ic-preview-note'),display=$('ic-design').querySelector('[name=displayid]'),applied=$('ic-preview');
        let seq=0,models=[],show3d=false;
        const validId=value=>Number.isInteger(Number(value))&&Number(value)>0&&Number(value)<=2147483647;
        function showIcon(img,id,placeholder){
            img.hidden=true;img.removeAttribute('src');if(placeholder)placeholder.hidden=false;
            if(!validId(id))return;
            const requested='?ic_icon='+encodeURIComponent(id);
            img.onload=()=>{if(img.getAttribute('src')===requested){img.hidden=false;if(placeholder)placeholder.hidden=true;}};
            img.onerror=()=>{if(img.getAttribute('src')===requested){img.hidden=true;if(placeholder){placeholder.hidden=false;placeholder.textContent='No local icon';}}};
            img.src=requested;
        }
        function showModel(){
            const selected=models.find(m=>m.key===model.value);
            if(!selected||!show3d){
                frame.hidden=true;frame.removeAttribute('src');fallback.hidden=false;
            }else{
                const url=selected.endpoint+'?display='+encodeURIComponent(selected.display);
                if(frame.getAttribute('src')!==url)frame.src=url;
                fallback.hidden=true;frame.hidden=false;
            }
            open.hidden=!selected;
            if(selected)open.href=selected.endpoint+'?display='+encodeURIComponent(selected.display);else open.removeAttribute('href');
            toggle.hidden=!selected;toggle.textContent=show3d?'Show icon preview':'Show 3D preview';
        }
        function setModels(next){
            models=next;model.replaceChildren();
            for(const m of models)model.add(new Option(m.label,m.key));
            if(!models.length)model.add(new Option(src.value?'Display '+sources[src.value].display+' — icon preview':'Choose an item first',''));
            model.disabled=!models.length;show3d=false;showModel();
        }
        function selectSource(){
            const generation=++seq,item=sources[src.value];
            clone.hidden=!item;use.disabled=!item||!validId(item.display)||!display;
            if(!item){
                clone.removeAttribute('href');status.textContent='Choose an item to preview.';
                $('ic-preview-name').textContent='Select an item';$('ic-preview-id').textContent='No selection';
                note.textContent='Find an item to see its local appearance.';showIcon(icon,0,iconEmpty);setModels([]);return;
            }
            clone.href='?'+new URLSearchParams({view:'items',base:String(item.entry),item_find:term});
            status.textContent='Item entry '+item.entry+' · Display ID '+item.display+' · '+item.quality+' · '+item.category+' · Item level '+item.level;
            $('ic-preview-name').textContent=item.name;$('ic-preview-id').textContent='Display #'+item.display;
            note.textContent=canItem||canCreature?'Icon preview. A standalone 3D model may not exist for this item.':'Icon preview. The 3D viewer is not installed.';
            showIcon(icon,item.display,iconEmpty);
            const itemModels=canItem&&item.model&&validId(item.display)?[{key:'item:'+item.display,display:item.display,endpoint:'item-preview.php',label:'Item display '+item.display}]:[];
            setModels(itemModels);
            if(!canItem&&!canCreature)return;
            // Reuse the existing authenticated Reference Browser detail API,
            // including its mount appearance resolver. Discard stale responses.
            fetch('?'+new URLSearchParams({ref_api:'detail',kind:'item',id:String(item.entry)}),{credentials:'same-origin',cache:'no-store'})
              .then(r=>{if(!r.ok)throw Error('Preview unavailable');return r.json();})
              .then(d=>{
                if(generation!==seq||Number(d.entry)!==item.entry||Number(d.displayid)!==item.display)return;
                const next=[];
                if(canCreature&&Array.isArray(d.mount_models))for(const mount of d.mount_models){
                    if(validId(mount.display)&&!next.some(m=>m.display===Number(mount.display)))
                        next.push({key:'mount:'+mount.display,display:Number(mount.display),endpoint:'creature-preview.php',label:'Mount display '+mount.display});
                }
                if(canItem&&d.model&&validId(item.display))next.push({key:'item:'+item.display,display:item.display,endpoint:'item-preview.php',label:'Item display '+item.display});
                const same=next.length===models.length&&next.every((m,i)=>m.key===models[i].key);
                if(!same)setModels(next);
                if(!next.length)note.textContent='No standalone 3D model is listed. The item icon is shown when available.';
              }).catch(()=>{if(generation===seq&&!models.length)note.textContent='3D preview lookup unavailable; item icon shown when available.';});
        }
        const list=$('ic-source-list');
        const syncList=()=>{if(list)for(const row of list.querySelectorAll('[data-entry]'))row.setAttribute('aria-pressed',String(row.dataset.entry===src.value));};
        if(list)list.addEventListener('click',e=>{const button=e.target.closest('[data-entry]');if(button){src.value=button.dataset.entry;selectSource();syncList();}});
        src.addEventListener('change',()=>{selectSource();syncList();});
        model.addEventListener('change',showModel);
        toggle.addEventListener('click',()=>{show3d=!show3d;showModel();});
        use.addEventListener('click',()=>{
            const item=sources[src.value];if(!item||!validId(item.display)||!display)return;
            display.value=String(item.display);display.dispatchEvent(new Event('change',{bubbles:true}));
            $('ic-applied-status').textContent='Display #'+item.display+' applied to your item. All other fields remain unchanged.';
        });
        const icSubs=<?=json_encode(array_map(fn($c)=>icOptions('subclass',$c),range(0,16)),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?>;
        const icClass=$('ic-design').querySelector('[name=class]'),icSub=$('ic-design').querySelector('[name=subclass]');
        if(icClass&&icSub)icClass.addEventListener('change',()=>{icSub.replaceChildren();Object.entries(icSubs[icClass.value]||{}).forEach(([v,n])=>icSub.add(new Option(n+' ('+v+')',v)));});
        if(display&&applied)display.addEventListener('change',()=>showIcon(applied,display.value,null));
        selectSource();
    })();
    </script>
    <?php
}
function icLibrary(){ $ids=[];$rows=[];foreach(q("SELECT message FROM audit WHERE message LIKE 'Created custom item % from source %'")->fetchAll(PDO::FETCH_COLUMN) as $msg)if(preg_match('/^Created custom item (9[0-9]{5}) from source [0-9]+$/D',$msg,$m))$ids[(int)$m[1]]=true;foreach(array_keys($ids) as $id)if($r=icRow($id))$rows[$id]=$r;return $rows;}
