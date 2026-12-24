<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.

/* Creation Studio 2.3.3 - Mount model resolver */

function refMountModels(array $item): array {
    $path = __DIR__.'/../mount-spells.json';

    static $mounts = null;

    if ($mounts === null) {
        $mounts = is_readable($path)
            ? (json_decode(file_get_contents($path), true) ?: [])
            : [];
    }

    $result = [];

    for ($i = 1; $i <= 5; $i++) {
        $spell = (int)($item["spellid_$i"] ?? 0);

        if ($spell <= 0) continue;

        $creatures = $mounts[$spell] ?? [];

        // Prefer server-side spell overrides when present.
        $override = q(
            'SELECT EffectAura_1,EffectMiscValue_1,
                    EffectAura_2,EffectMiscValue_2,
                    EffectAura_3,EffectMiscValue_3
             FROM acore_world.spell_dbc WHERE ID=?',
            [$spell]
        )->fetch(PDO::FETCH_ASSOC);

        if ($override) {
            $creatures = [];

            for ($slot = 1; $slot <= 3; $slot++) {
                if ((int)$override["EffectAura_$slot"] === 78) {
                    $entry = (int)$override["EffectMiscValue_$slot"];

                    if ($entry > 0) $creatures[] = $entry;
                }
            }
        }

        foreach (array_unique($creatures) as $entry) {
            $models = q(
                'SELECT CreatureDisplayID
                 FROM acore_world.creature_template_model
                 WHERE CreatureID=?
                 ORDER BY Idx',
                [(int)$entry]
            )->fetchAll(PDO::FETCH_COLUMN);

            foreach ($models as $display) {
                if ((int)$display <= 0) continue;

                $result[(int)$display] = [
                    'spell' => $spell,
                    'creature' => (int)$entry,
                    'display' => (int)$display
                ];
            }
        }
    }

    return array_values($result);
}


// Read-only lookup; template slots and script references are NOT proof of
// combat casts or compatibility with a different encounter.
function refCreatureAbilities(int $id): array {
    $creature=q('SELECT entry,name,AIName,ScriptName FROM acore_world.creature_template WHERE entry=?',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$creature)throw new Exception('Creature not found');
    $rows=[];$notes=[];
    $add=function($spell,$source)use(&$rows){
        $spell=(int)$spell;if($spell<=0)return;
        if(!isset($rows[$spell]))$rows[$spell]=['id'=>$spell,'sources'=>[]];
        if(!in_array($source,$rows[$spell]['sources'],true))$rows[$spell]['sources'][]=$source;
    };
    foreach(q('SELECT `Index`,Spell FROM acore_world.creature_template_spell WHERE CreatureID=? ORDER BY `Index`',[$id])->fetchAll(PDO::FETCH_ASSOC) as $r)
        $add($r['Spell'],'Template spell slot '.$r['Index']);
    $actions=[11=>'SmartAI cast',75=>'SmartAI aura',85=>'SmartAI target self-cast',86=>'SmartAI cross cast',134=>'SmartAI invoker cast'];
    foreach(q('SELECT action_type,action_param1 FROM acore_world.smart_scripts WHERE source_type=0 AND entryorguid=? AND action_type IN (11,75,85,86,134)',[$id])->fetchAll(PDO::FETCH_ASSOC) as $r)
        $add($r['action_param1'],$actions[(int)$r['action_type']].' (template)');
    foreach(q('SELECT DISTINCT s.action_type,s.action_param1 FROM acore_world.smart_scripts s JOIN acore_world.creature c ON s.entryorguid=-CAST(c.guid AS SIGNED) WHERE s.source_type=0 AND c.id=? AND s.action_type IN (11,75,85,86,134)',[$id])->fetchAll(PDO::FETCH_ASSOC) as $r)
        $add($r['action_param1'],$actions[(int)$r['action_type']].' (individual spawn)');
    $script=(string)$creature['ScriptName'];
    $indexPath=__DIR__.'/creature-ability-index.json';
    $index=is_readable($indexPath)?json_decode(file_get_contents($indexPath),true):[];
    $indexStatus=$index['status']??'unavailable';
    if($script!==''){
        $references=$index['scripts'][$script]??[];
        foreach($references as $spell)$add($spell,'Local C++ script reference');
        // A small explicit upstream reference for the original requested
        // example, used when the realm's local source could not resolve it.
        if($script==='boss_the_lich_king'&&!$references){
            foreach([72762,70541,70337,69409,73539,69037,70498,68980,73654] as $spell)
                $add($spell,'Upstream Lich King reference (local source not resolved)');
        }
        if($script==='boss_the_lich_king')$add(72762,'Primary Defile cast (upstream reference)');
        if(!$references)$notes[]='No matching local script references were indexed for this script.';
        $notes[]='Script references may include auras, helper effects, difficulty variants or instance-only spells; they are not a complete cast list.';
    }
    if($indexStatus!=='indexed')$notes[]='Local C++ source index: '.$indexStatus.'. Database results are still available.';
    $notes[]='Template slots can be vehicle or mind-control spells. Linked SmartAI action lists and indirect or dynamically calculated C++ spells are not resolved.';
    $notes[]='Use spell IDs in the combat editor and test separately. This lookup does not copy combat scripts or modify the world database.';
    $catalog=[];if($rows){try{$catalog=wbSpellCatalog();}catch(Throwable $e){$notes[]='Server Spell.dbc names unavailable; showing IDs and database overrides.';}}
    $overrides=[];
    foreach(array_chunk(array_keys($rows),200) as $ids){
        $marks=implode(',',array_fill(0,count($ids),'?'));
        foreach(q("SELECT ID,Name_Lang_enUS FROM acore_world.spell_dbc WHERE ID IN ($marks)",$ids)->fetchAll(PDO::FETCH_ASSOC) as $r)
            $overrides[(int)$r['ID']]=$r['Name_Lang_enUS'];
    }
    $details=function_exists('csAssetSpellDetails')?csAssetSpellDetails(array_keys($rows)):[];
    foreach($rows as $spell=>&$row){$row['name']=($overrides[$spell]??'')?:($catalog[$spell]??($details[$spell]['name']??('Spell '.$spell)));$row['details']=$details[$spell]??null;$row['override']=array_key_exists($spell,$overrides);}
    unset($row);
    $rows=array_values($rows);
    usort($rows,fn($a,$b)=>strcasecmp($a['name'],$b['name'])?:($a['id']<=>$b['id']));
    return ['creature'=>$creature,'rows'=>$rows,'notes'=>$notes,'index_status'=>$indexStatus];
}

// Read-only preview of one deterministic equipment set on the selected creature.
// Never infer equipment from a display shared by several templates or modify any world row.
function refCreatureEquipment(int $id,int $display): array {
    if(!q('SELECT 1 FROM acore_world.creature_template_model WHERE CreatureID=? AND CreatureDisplayID=? LIMIT 1',[$id,$display])->fetchColumn())
        return ['setId'=>null,'items'=>[]];
    $set=q('SELECT ID,ItemID1,ItemID2,ItemID3 FROM acore_world.creature_equip_template WHERE CreatureID=? ORDER BY ID LIMIT 1',[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$set)return ['setId'=>null,'items'=>[]];
    $items=[];
    foreach([1=>15,2=>16,3=>17] as $i=>$slot){
        $entry=(int)$set['ItemID'.$i];if($entry<=0)continue;
        $item=q('SELECT entry,displayid,InventoryType FROM acore_world.item_template WHERE entry=?',[$entry])->fetch(PDO::FETCH_ASSOC);
        if(!$item||(int)$item['displayid']<=0)continue;
        $items[]=['slot'=>$slot,'itemEntry'=>(int)$item['entry'],'displayId'=>(int)$item['displayid'],'inventoryType'=>(int)$item['InventoryType']];
    }
    return ['setId'=>(int)$set['ID'],'items'=>$items];
}

function refApi(){
 if(!isset($_GET['ref_api']))return;
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 header('Content-Type: application/json');header('Cache-Control: no-store');
 try{
 $kind=$_GET['kind']??'';$tables=['item'=>'item_template','creature'=>'creature_template','object'=>'gameobject_template'];
 if(!is_string($kind)||!isset($tables[$kind]))throw new Exception('Invalid type');
 $table=$tables[$kind];$mode=$_GET['ref_api'];
 if($mode==='equipment'){
 if($kind!=='creature'||($_SERVER['REQUEST_METHOD']??'GET')!=='GET')throw new Exception('Invalid equipment request');
 $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);
 $display=filter_var($_GET['display']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);
 if(!$id||!$display)throw new Exception('Invalid entry or display ID');
 echo json_encode(refCreatureEquipment($id,$display),JSON_THROW_ON_ERROR);exit;
 }

 if($mode==='abilities'){
 if($kind!=='creature')throw new Exception('Invalid type');
 $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);if(!$id)throw new Exception('Invalid ID');
 echo json_encode(refCreatureAbilities($id),JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;
 }
 if($mode==='detail'){
 $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);if(!$id)throw new Exception('Invalid ID');
 $cols=$kind==='item'?'entry,name,displayid,Quality,class,subclass,InventoryType,ItemLevel,RequiredLevel,description,armor,block,dmg_min1,dmg_max1,dmg_min2,dmg_max2,delay,stackable,bonding,socketColor_1,socketColor_2,socketColor_3,socketBonus':($kind==='creature'?'entry,name,subname,minlevel,maxlevel,`rank`,faction,npcflag':'entry,name,type,displayId');
 if($kind==='item')for($i=1;$i<=10;$i++)$cols.=",stat_type$i,stat_value$i";
 if($kind==='item')for($i=1;$i<=5;$i++)$cols.=",spellid_$i,spelltrigger_$i";
 $r=q("SELECT $cols FROM acore_world.`$table` WHERE entry=?",[$id])->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);echo '{}';exit;}
 if($kind==='creature'){$r['models']=q('SELECT CreatureDisplayID FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx',[$id])->fetchAll(PDO::FETCH_COLUMN);$r['spawn_count']=q('SELECT COUNT(*) FROM acore_world.creature WHERE id=?',[$id])->fetchColumn();}
 if($kind==='item'){$raw=is_readable(__DIR__.'/../reference-icons.json')?file_get_contents(__DIR__.'/../reference-icons.json'):false;$map=is_string($raw)?json_decode($raw,true):[];if(!is_array($map))$map=[];$r['icon']=$map[$r['displayid']]['icon']??null;$r['model']=$map[$r['displayid']]['model']??false;
    $r['mount_models'] = refMountModels($r);$r['item_viewer_available']=is_file(__DIR__.'/item-viewer/index.html');$r['creature_viewer_available']=is_file(__DIR__.'/viewer/index.html');
}
 echo json_encode($r,JSON_INVALID_UTF8_SUBSTITUTE);exit;
 }
 if($mode!=='search')throw new Exception('Invalid operation');
 $term=substr((string)($_GET['term']??''),0,150);$args=['%'.$term.'%',ctype_digit($term)?$term:0];$cols='entry,name';$where='(name LIKE ? OR entry=?)';
 if($kind==='item'){$cols.=',Quality,ItemLevel,class,displayid';foreach(['quality'=>'Quality','category'=>'class'] as $key=>$col){$v=$_GET[$key]??'';if(is_string($v)&&ctype_digit($v)){$where.=" AND `$col`=?";$args[]=(int)$v;}}}
 $rows=q("SELECT $cols FROM acore_world.`$table` WHERE $where ORDER BY name,entry LIMIT 101",$args)->fetchAll(PDO::FETCH_ASSOC);echo json_encode(['rows'=>array_slice($rows,0,100),'more'=>count($rows)>100],JSON_INVALID_UTF8_SUBSTITUTE);
 }catch(Throwable $e){error_log('Reference browser: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Reference lookup failed']);}exit;
}
function refView(){ ?>
<link rel="stylesheet" href="reference.css?v=360-final-preview">
<div class="cs-brand-banner cs-brand-spaced"><img src="reference-banner.webp?brand=gold-compact-v3.6.0" alt="Creation Studio for AzerothCore — Community Edition" width="2170" height="364"></div>
<h1>Reference Browser</h1><p class="muted">Explore creatures, items and game objects.</p>
<section class="panel" id="ref-browser"><div class="tabs" id="ref-tabs"><button type="button" data-kind="creature">Creatures</button><button type="button" data-kind="item" class="active">Items</button><button type="button" data-kind="object">Game Objects</button></div>
<form id="ref-search" class="lookup"><input id="ref-term" placeholder="Name or ID" aria-label="Name or ID"><button class="primary">Search</button></form>
<div id="ref-filters" class="ref-filters"><label>Quality<select id="ref-quality"><option value="">All qualities</option></select></label><label>Category<select id="ref-category"><option value="">All categories</option></select></label></div>
<p id="ref-status" class="muted" role="status"></p><div class="ref-grid"><div id="ref-results"></div><div id="ref-detail" class="ref-detail"><p class="muted">Select a search result to view its details.</p></div></div></section><script src="reference.js?v=360-final-preview2" defer></script>
<?php }
