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

function refApi(){
 if(!isset($_GET['ref_api']))return;
 if(empty($_SESSION['admin'])){http_response_code(403);exit;}
 header('Content-Type: application/json');header('Cache-Control: no-store');
 try{
 $kind=$_GET['kind']??'';$tables=['item'=>'item_template','creature'=>'creature_template','object'=>'gameobject_template'];
 if(!is_string($kind)||!isset($tables[$kind]))throw new Exception('Invalid type');
 $table=$tables[$kind];$mode=$_GET['ref_api'];
 if($mode==='detail'){
 $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);if(!$id)throw new Exception('Invalid ID');
 $cols=$kind==='item'?'entry,name,displayid,Quality,class,subclass,InventoryType,ItemLevel,RequiredLevel,description,armor,block,dmg_min1,dmg_max1,dmg_min2,dmg_max2,delay,stackable,bonding,socketColor_1,socketColor_2,socketColor_3,socketBonus':($kind==='creature'?'entry,name,subname,minlevel,maxlevel,`rank`,faction,npcflag':'entry,name,type,displayId');
 if($kind==='item')for($i=1;$i<=10;$i++)$cols.=",stat_type$i,stat_value$i";
 if($kind==='item')for($i=1;$i<=5;$i++)$cols.=",spellid_$i,spelltrigger_$i";
 $r=q("SELECT $cols FROM acore_world.`$table` WHERE entry=?",[$id])->fetch(PDO::FETCH_ASSOC);if(!$r){http_response_code(404);echo '{}';exit;}
 if($kind==='creature'){$r['models']=q('SELECT CreatureDisplayID FROM acore_world.creature_template_model WHERE CreatureID=? ORDER BY Idx',[$id])->fetchAll(PDO::FETCH_COLUMN);$r['spawn_count']=q('SELECT COUNT(*) FROM acore_world.creature WHERE id=?',[$id])->fetchColumn();}
 if($kind==='item'){$map=json_decode(file_get_contents(__DIR__.'/../reference-icons.json'),true)?:[];$r['icon']=$map[$r['displayid']]['icon']??null;$r['model']=$map[$r['displayid']]['model']??false;
    $r['mount_models'] = refMountModels($r);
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
<link rel="stylesheet" href="reference.css?v=231">
<div class="cs-brand-banner cs-brand-spaced"><img src="reference-banner.webp?brand=gold-compact" alt="Creation Studio for AzerothCore — Community Edition v3.0.0" width="2170" height="364"></div>
<h1>Reference Browser</h1><p class="muted">Explore creatures, items and game objects.</p>
<section class="panel" id="ref-browser"><div class="tabs" id="ref-tabs"><button type="button" data-kind="creature">Creatures</button><button type="button" data-kind="item" class="active">Items</button><button type="button" data-kind="object">Game Objects</button></div>
<form id="ref-search" class="lookup"><input id="ref-term" placeholder="Name or ID" aria-label="Name or ID"><button class="primary">Search</button></form>
<div id="ref-filters" class="ref-filters"><label>Quality<select id="ref-quality"><option value="">All qualities</option></select></label><label>Category<select id="ref-category"><option value="">All categories</option></select></label></div>
<p id="ref-status" class="muted" role="status"></p><div class="ref-grid"><div id="ref-results"></div><div id="ref-detail" class="ref-detail"><p class="muted">Select a search result to view its details.</p></div></div></section><script src="reference.js?v=233" defer></script>
<?php }
