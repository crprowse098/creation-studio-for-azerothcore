<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// The discovery catalog is local and read-only. It never extracts or modifies client assets.
if (!function_exists('q')) { http_response_code(404); exit; }

function cdInt($v, $max=2147483647): int {
    if (!is_scalar($v)) return 0;
    $i=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>$max]]);
    return $i===false?0:$i;
}
function cdText($v): string {return is_string($v)?substr(trim($v),0,120):'';}
function cdColumns(): array {
    static $cols=null;
    if ($cols!==null) return $cols;
    $cols=[];
    foreach(q("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME IN ('creature','creature_multispawn','spawn_entry','spawn_group_entry','creature_template','creature_template_model','creature_model_info','smart_scripts','creature_summon_groups','creature_queststarter','creature_questender','quest_template')")->fetchAll(PDO::FETCH_ASSOC) as $r)
        $cols[strtolower($r['TABLE_NAME'])][strtolower($r['COLUMN_NAME'])]=true;
    return $cols;
}
function cdSpawnSources(array $cols): array {
    $sources=[];
    foreach(['creature'=>['id','id1','id2','id3'],'creature_multispawn'=>['entry']] as $t=>$names) {
        foreach($names as $n) if(isset($cols[$t][$n])) $sources[]=[$t,$n];
    }
    if(!array_filter($sources,fn($s)=>$s[0]==='creature')) throw new RuntimeException('Unsupported creature spawn schema.');
    if(isset($cols['creature_multispawn'])&&!array_filter($sources,fn($s)=>$s[0]==='creature_multispawn')) throw new RuntimeException('Unsupported alternate spawn schema.');
    return $sources;
}
function cdSpawnWhere(array $cols): string {
    $parts=[];
    foreach(cdSpawnSources($cols) as [$t,$n])
        $parts[]="NOT EXISTS (SELECT 1 FROM acore_world.`$t` s WHERE s.`$n`=t.entry)";
    // Current cores have weighted per-spawn and per-group creature entries.
    // Do not count gameobject entries with the same numeric ID.
    foreach(['spawn_entry','spawn_group_entry'] as $table)if(isset($cols[$table])){
        if(!isset($cols[$table]['entry'],$cols[$table]['spawntype']))throw new RuntimeException('Unsupported weighted spawn schema.');
        $parts[]="NOT EXISTS (SELECT 1 FROM acore_world.`$table` s WHERE s.spawnType=0 AND s.entry=t.entry)";
    }
    return implode(' AND ',$parts);
}
function cdDbc(string $file,int $minFields): array {
    if(!is_readable($file)||!is_file($file)||filesize($file)>24*1024*1024)throw new RuntimeException('Missing or oversized local creature DBC.');
    $raw=file_get_contents($file);
    if($raw===false||strlen($raw)<20||substr($raw,0,4)!=='WDBC')throw new RuntimeException('Invalid local creature DBC header.');
    $head=unpack('Vcount/Vfields/Vsize/Vstrings',substr($raw,4,16));
    $count=$head['count'];$fields=$head['fields'];$size=$head['size'];$strings=$head['strings'];
    if($count>200000||$fields<$minFields||$fields>128||$size!==4*$fields||$strings<1||20+$count*$size+$strings!==strlen($raw))
        throw new RuntimeException('Unsupported local creature DBC layout.');
    return [$raw,$count,$size,20+$count*$size,$strings];
}
function cdString(array $dbc,int $offset): string {
    if($offset<0||$offset>=$dbc[4])return '';
    $start=$dbc[3]+$offset;$end=strpos($dbc[0],"\0",$start);
    if($end===false||$end-$start>1024)return '';
    return substr($dbc[0],$start,$end-$start);
}
function cdCatalog(string $dir='/opt/creationstudio/dbc'): array {
    // Field positions also used by the bundled 3.3.5a GameData viewer.
    $m=cdDbc($dir.'/CreatureModelData.dbc',3);$d=cdDbc($dir.'/CreatureDisplayInfo.dbc',9);
    $paths=[];$out=[];
    for($i=0;$i<$m[1];$i++){
        $r=unpack('Vid/Vflags/Vpath',substr($m[0],20+$i*$m[2],12));
        $paths[$r['id']]=cdString($m,$r['path']);
    }
    for($i=0;$i<$d[1];$i++){
        $r=unpack('Vid/Vmodel/Vsound/Vextra/Vscale/Valpha/Vskin1/Vskin2/Vskin3',substr($d[0],20+$i*$d[2],36));
        if(!$r['id'])continue;
        $path=$paths[$r['model']]??'';
        $out[$r['id']]=['id'=>$r['id'],'model'=>$r['model'],'path'=>$path,'extra'=>$r['extra'],'skins'=>array_values(array_filter(array_map(fn($n)=>cdString($d,$n),[$r['skin1'],$r['skin2'],$r['skin3']]),fn($s)=>$s!==''))];
    }
    ksort($out,SORT_NUMERIC);return $out;
}
function cdServerDisplayColumn(array $cols): string {
    foreach(['displayid','display_id','modelid'] as $n)if(isset($cols['creature_model_info'][$n]))return $n;
    return '';
}
function cdDisplayReady(array $row,array $cols): bool {
    $col=cdServerDisplayColumn($cols);
    if(!$col||!$row['path']||!preg_match('/\.(?:m2|mdx)$/iD',$row['path'])||$row['extra'])return false;
    return (bool)q("SELECT 1 FROM acore_world.creature_model_info WHERE `$col`=? LIMIT 1",[$row['id']])->fetchColumn();
}
function cdValidatedDisplay(int $display): array {
    // Revalidate on POST, not merely when a link was generated. No direct client file or SQL inputs.
    $row=cdCatalog()[$display]??null;
    if(!$row||!cdDisplayReady($row,cdColumns()))throw new RuntimeException('Display is not eligible: missing server model metadata, unsupported NPC extra appearance, or missing local DBC model.');
    return $row;
}
function cdSingleModel(int $display): array {
    cdValidatedDisplay($display);
    $cols=cdColumns()['creature_template_model']??[];
    foreach(['creatureid','idx','creaturedisplayid','displayscale','probability'] as $n)
        if(!isset($cols[$n]))throw new RuntimeException('Unsupported creature model schema.');
    return ['CreatureID'=>0,'Idx'=>0,'CreatureDisplayID'=>$display,'DisplayScale'=>1,'Probability'=>1];
}
function cdEvidence(int $id,array $cols): array {
    $out=[];
    foreach(['creature_queststarter'=>'Quest starter','creature_questender'=>'Quest ender'] as $table=>$label)
        if(isset($cols[$table]['id'])&&q("SELECT 1 FROM acore_world.`$table` WHERE id=? LIMIT 1",[$id])->fetchColumn())$out[]=$label;
    $questCols=[];
    for($i=1;$i<=4;$i++)if(isset($cols['quest_template']['requirednpcorgo'.$i]))$questCols[]='RequiredNpcOrGo'.$i;
    if($questCols&&q('SELECT 1 FROM acore_world.quest_template WHERE ? IN ('.implode(',',$questCols).') LIMIT 1',[$id])->fetchColumn())$out[]='Quest objective';
    $diff=[];
    for($i=1;$i<=3;$i++)if(isset($cols['creature_template']['difficulty_entry_'.$i]))$diff[]='difficulty_entry_'.$i;
    if($diff&&q('SELECT 1 FROM acore_world.creature_template WHERE ? IN ('.implode(',',$diff).') LIMIT 1',[$id])->fetchColumn())$out[]='Difficulty variant';
    if(isset($cols['smart_scripts']['action_type'],$cols['smart_scripts']['action_param1'])&&q('SELECT 1 FROM acore_world.smart_scripts WHERE action_type=12 AND action_param1=? LIMIT 1',[$id])->fetchColumn())$out[]='SmartAI summon';
    if(isset($cols['creature_summon_groups']['entry'])&&q('SELECT 1 FROM acore_world.creature_summon_groups WHERE entry=? LIMIT 1',[$id])->fetchColumn())$out[]='Summon group';
    return $out;
}
function cdHref(array $params=[]): string {return '?'.http_build_query(['view'=>'discovery']+$params);}
function cdPageNav(array $params,int $page,bool $more): void { ?>
    <div class="cd-actions cd-pagination"><?php if($page>1):?><a href="<?=h(cdHref(array_replace($params,['page'=>$page-1])))?>">← Previous</a><?php endif;?><span>Page <?=$page?></span><?php if($more):?><a href="<?=h(cdHref(array_replace($params,['page'=>$page+1])))?>">Next →</a><?php endif;?></div>
<?php }
function cdView(): void {
    if(empty($_SESSION['admin']))return;
    $tab=($_GET['catalog']??'')==='displays'?'displays':'templates';
    $search=cdText($_GET['q']??'');$page=cdInt($_GET['page']??1,10000)?:1;$limit=40;$offset=($page-1)*$limit;
    $rank=cdText($_GET['rank']??'');if(!in_array($rank,['0','1','2','3','4'],true))$rank='';
    $onlyModels=($_GET['withmodels']??'1')==='1';$showAssigned=($_GET['assigned']??'0')==='1';
    $entry=cdInt($_GET['entry']??0);$display=cdInt($_GET['display']??0);
    $viewer=is_file(__DIR__.'/viewer/index.html');$maps=is_readable('/opt/creationstudio/map-engine/data/map-manifest.json');
    $params=['catalog'=>$tab,'q'=>$search,'rank'=>$rank,'withmodels'=>$onlyModels?'1':'0','assigned'=>$showAssigned?'1':'0','page'=>$page];
    ?>
    <link rel="stylesheet" href="creature-discovery.css?v=1">
    <div class="top"><h1>Creature Discovery Explorer</h1><a class="cs-action cs-action-primary" href="?view=spawnexplorer">Creature Spawn Explorer →</a></div>
    <p class="muted">Discover overlooked creature templates and display variations in your managed realm and local client data. No original records are changed.</p>
    <nav class="cd-tabs" aria-label="Discovery catalogs"><a class="<?=$tab==='templates'?'cd-active':''?>" href="<?=h(cdHref(['catalog'=>'templates']))?>">Unspawned creatures</a><a class="<?=$tab==='displays'?'cd-active':''?>" href="<?=h(cdHref(['catalog'=>'displays']))?>">Client display catalog</a></nav>
    <section class="panel cd-panel"><form method="get" class="cd-filters"><input type="hidden" name="view" value="discovery"><input type="hidden" name="catalog" value="<?=h($tab)?>">
    <label><?=$tab==='templates'?'Name or creature entry':'Display ID, model ID, path or texture'?><input name="q" maxlength="120" value="<?=h($search)?>" placeholder="<?=$tab==='templates'?'Search creatures':'Search client appearances'?>"></label>
    <?php if($tab==='templates'):?><label>Classification<select name="rank"><option value="">Any rank</option><?php foreach(['Normal','Elite','Rare elite','World boss','Rare'] as $i=>$label):?><option value="<?=$i?>" <?=$rank===(string)$i?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label><label>Appearance<select name="withmodels"><option value="1" <?=$onlyModels?'selected':''?>>Has a display model</option><option value="0" <?=!$onlyModels?'selected':''?>>Include all templates</option></select></label>
    <?php else:?><label>Template assignment<select name="assigned"><option value="0" <?=!$showAssigned?'selected':''?>>Unassigned displays only</option><option value="1" <?=$showAssigned?'selected':''?>>All client displays</option></select></label><?php endif;?><button class="primary" type="submit">Search</button><a href="<?=h(cdHref(['catalog'=>$tab]))?>">Reset</a></form></section>
    <?php try{
        $cols=cdColumns();$catalog=[];$dbcError=false;
        try{$catalog=cdCatalog();}catch(Throwable $e){$dbcError=true;error_log('Creature Discovery DBC: '.$e->getMessage());}
        if($tab==='templates'){
            $where=cdSpawnWhere($cols);$args=[];
            if($search!==''){$where.=' AND (t.name LIKE ? OR t.entry=?)';$args[]='%'.$search.'%';$args[]=cdInt($search);}
            if($rank!==''){$where.=' AND t.`rank`=?';$args[]=(int)$rank;}
            if($onlyModels)$where.=' AND EXISTS (SELECT 1 FROM acore_world.creature_template_model m WHERE m.CreatureID=t.entry AND m.CreatureDisplayID>0)';
            $rows=q("SELECT t.entry,t.name,t.minlevel,t.maxlevel,t.`rank`,t.AIName,t.ScriptName FROM acore_world.creature_template t WHERE $where ORDER BY t.entry LIMIT ".($limit+1)." OFFSET ".$offset,$args)->fetchAll(PDO::FETCH_ASSOC);
            $more=count($rows)>$limit;$rows=array_slice($rows,0,$limit);
            $selected=null;$models=[];$evidence=[];
            if($entry){
                $selected=q("SELECT t.entry,t.name,t.minlevel,t.maxlevel,t.`rank`,t.AIName,t.ScriptName FROM acore_world.creature_template t WHERE t.entry=? AND ".cdSpawnWhere($cols),[$entry])->fetch(PDO::FETCH_ASSOC);
                if($selected){$models=array_map('intval',q('SELECT DISTINCT CreatureDisplayID FROM acore_world.creature_template_model WHERE CreatureID=? AND CreatureDisplayID>0 ORDER BY CreatureDisplayID LIMIT 128',[$entry])->fetchAll(PDO::FETCH_COLUMN));$evidence=cdEvidence($entry,$cols);if(!in_array($display,$models,true))$display=$models[0]??0;}
            }
            ?>
            <p class="cd-note">No permanent spawn record is not proof that a creature was never used. Quest, difficulty, summon, and scripted appearances may still exist. This scan includes recognized alternate spawn columns.</p>
            <div class="cd-workspace"><section class="panel cd-results"><h2>Unspawned templates</h2><p class="muted"><?=count($rows)?> results on this page<?= $more?' · more available':''?></p><div class="cd-scroll"><table><thead><tr><th>Entry / creature</th><th>Level</th><th>Rank</th></tr></thead><tbody>
            <?php foreach($rows as $r):?><tr class="<?=$entry===(int)$r['entry']?'cd-selected':''?>"><td><a href="<?=h(cdHref($params+['entry'=>$r['entry']]))?>"><?=h($r['name'])?></a><small>#<?=h($r['entry'])?></small></td><td><?=h($r['minlevel'].'–'.$r['maxlevel'])?></td><td><?=h(['Normal','Elite','Rare elite','World boss','Rare'][(int)$r['rank']]??$r['rank'])?></td></tr><?php endforeach;?>
            <?php if(!$rows):?><tr><td colspan="3">No matching templates.</td></tr><?php endif;?></tbody></table></div><?php cdPageNav($params,$page,$more);?></section>
            <section class="panel cd-detail"><?php if($selected):?><h2><?=h($selected['name'])?></h2><p class="muted">Entry #<?=$entry?> · No recorded permanent spawn</p>
            <h3>Usage evidence</h3><ul><?php foreach($evidence as $label):?><li><?=h($label)?></li><?php endforeach;?><?php if($selected['AIName']||$selected['ScriptName']):?><li>AI: <?=h($selected['AIName']?:'—')?> · Script: <?=h($selected['ScriptName']?:'—')?></li><?php endif;?><?php if(!$evidence&&!$selected['AIName']&&!$selected['ScriptName']):?><li>No references found in the checked sources; other uses may exist.</li><?php endif;?></ul>
            <h3>Appearance</h3><div class="cd-actions"><?php foreach($models as $m):?><a class="<?=$m===$display?'cd-active':''?>" href="<?=h(cdHref($params+['entry'=>$entry,'display'=>$m]))?>">#<?=$m?></a><?php endforeach;?></div>
            <?php if($display):cdAppearance($catalog[$display]??['id'=>$display,'path'=>'','model'=>0,'skins'=>[]],$viewer,$entry);?><div class="cd-actions"><a class="cd-primary cs-action cs-action-primary" href="?view=bosses&amp;appearance=<?=$entry?>">Create creature</a><?php if($maps):?><a class="cd-primary cs-action cs-action-primary" href="?view=worldboss&amp;new=1&amp;appearance=<?=$entry?>">Create world boss</a><?php endif;?></div><p class="muted">Creators copy the source template's display variants, not its original encounter scripts.</p><?php else:?><p>No display models recorded for this template.</p><?php endif;?>
            <?php else:?><h2>Creature details</h2><p class="muted">Select a template to inspect its appearance and usage evidence.</p><?php endif;?></section></div>
        <?php }else{
            if($dbcError){echo '<p class="panel">CreatureDisplayInfo.dbc or CreatureModelData.dbc is unavailable or invalid. Verify the installed 3.3.5a server DBC files. Template discovery remains available.</p>';return;}
            $assigned=array_fill_keys(array_map('intval',q('SELECT DISTINCT CreatureDisplayID FROM acore_world.creature_template_model WHERE CreatureDisplayID>0')->fetchAll(PDO::FETCH_COLUMN)),true);
            $server=[];$sc=cdServerDisplayColumn($cols);
            if($sc)$server=array_fill_keys(array_map('intval',q("SELECT `$sc` FROM acore_world.creature_model_info")->fetchAll(PDO::FETCH_COLUMN)),true);
            $rows=[];$total=0;
            foreach($catalog as $r){
                if(!$showAssigned&&isset($assigned[$r['id']]))continue;
                if($search!==''&&stripos($r['path'].' '.implode(' ',$r['skins']),$search)===false&&cdInt($search)!==$r['id']&&cdInt($search)!==$r['model'])continue;
                if($total>=$offset&&count($rows)<$limit)$rows[]=$r;
                $total++;
            }
            $selected=$catalog[$display]??null;
            ?>
            <p class="cd-note">Unassigned means no creature template model row currently uses the display ID. It may still be used by spells, alternate models, transformations, scripted appearances or spawn overrides.</p>
            <div class="cd-workspace"><section class="panel cd-results"><h2>Client displays</h2><p class="muted"><?=number_format($total)?> matching displays · <?=number_format(count($catalog))?> local records</p><div class="cd-scroll"><table><thead><tr><th>Display / model</th><th>Template</th><th>Server model</th></tr></thead><tbody><?php foreach($rows as $r):?><tr class="<?=$display===$r['id']?'cd-selected':''?>"><td><a href="<?=h(cdHref($params+['display'=>$r['id']]))?>">Display #<?=$r['id']?></a><small><?=h(basename(str_replace('\\','/',$r['path']))?:'Unknown model')?> · #<?=$r['model']?></small></td><td><?=isset($assigned[$r['id']])?'Assigned':'Unassigned'?></td><td><?=isset($server[$r['id']])?'Present':($sc?'Missing':'Unknown')?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="3">No matching displays.</td></tr><?php endif;?></tbody></table></div><?php cdPageNav($params,$page,$total>$offset+$limit);?></section>
            <section class="panel cd-detail"><?php if($selected):?><h2>Display #<?=$display?></h2><?php cdAppearance($selected,$viewer);?>
            <p>Template assignment: <strong><?=isset($assigned[$display])?'Assigned':'Unassigned'?></strong></p>
            <p>Server model metadata: <strong><?=isset($server[$display])?'Present':($sc?'Missing':'Unknown')?></strong></p>
            <?php $related=array_filter($catalog,fn($r)=>$r['model']===$selected['model']&&$r['id']!==$display);?><h3>Model variants (<?=count($related)?>)</h3><div class="cd-actions"><?php foreach(array_slice($related,0,32,true) as $r):?><a href="<?=h(cdHref($params+['display'=>$r['id']]))?>">#<?=$r['id']?></a><?php endforeach;?></div>
            <?php if(count($related)>32):?><a class="cs-action cs-action-secondary" href="<?=h(cdHref(['catalog'=>'displays','q'=>$selected['model'],'assigned'=>'1']))?>">View all model matches →</a><?php endif;?>
            <?php if(cdDisplayReady($selected,$cols)):?><div class="cd-actions"><a class="cd-primary cs-action cs-action-primary" href="?view=bosses&amp;discovery_display=<?=$display?>">Use this display in Creature Creator</a></div><p class="muted">Choose a source template for creature type, then create a new creature with this single display. Use that custom creature as a World Boss appearance if desired. Verify the model in game.</p><?php else:?><p class="cd-note">Preview only: server metadata or model path is missing, or this appearance uses unsupported NPC extra-display data.</p><?php endif;?>
            <?php else:?><h2>Display details</h2><p class="muted">Select a display to inspect its model, textures and variants.</p><?php endif;?></section></div>
        <?php }
    }catch(Throwable $e){error_log('Creature Discovery: '.$e->getMessage());echo '<p class="panel">Discovery could not complete. Verify the managed realm schema, DBC files and server logs.</p>';}
}
function cdAppearance(array $r,bool $viewer,int $entry=0): void { ?>
    <?php if($r['path']):?><dl class="cd-model"><dt>Model ID</dt><dd><?=h($r['model'])?></dd><dt>Model path</dt><dd><?=h($r['path'])?></dd><dt>Textures</dt><dd><?=h(implode(', ',$r['skins'])?:'Default')?></dd></dl><?php endif;?>
    <?php if($viewer):?><div class="cd-preview"><iframe title="Creature display <?=h($r['id'])?>" src="creature-preview.php?display=<?=h($r['id'])?><?=$entry?'&amp;entry='.h($entry):''?>" allowfullscreen></iframe></div><p><a class="cs-action cs-action-secondary" href="creature-preview.php?display=<?=h($r['id'])?><?=$entry?'&amp;entry='.h($entry):''?>" target="_blank" rel="noopener">Open full 3D viewer ↗</a></p><?php else:?><p class="muted">Install the Complete profile for 3D previews.</p><?php endif;?>
<?php }
