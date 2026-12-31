<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
function studioDashboardLogSummary(string $message): string {
    if(preg_match('/^(Deleted quest scene snapshot [0-9]+ [0-9]+\/[0-9]+): /D',$message,$m))
        return $m[1].' — recovery data retained';
    if(preg_match('/^CS PACKAGE (exported|installed) ([0-9a-f-]{36}) /',$message,$m))
        return 'Quest package '.$m[1].' · '.$m[2];
    if(preg_match('/^WC FOLDER [a-f0-9]{32} /',$message,$m)){
        $data=json_decode(substr($message,strlen($m[0])),true);
        return is_array($data)?'World collection saved: '.($data['name']??'Collection'):'World collection removed (folder only)';
    }
    if(preg_match('/^WC MEMBER (quest|creature|item|boss|portal|object):([0-9]{6}) /',$message,$m))
        return 'World collection assignment updated: '.ucfirst($m[1]).' #'.$m[2];
    return explode(': {',$message,2)[0];
}
function studio250Dashboard(array $all): void {
    // Server-selected tabs keep refresh and log pagination on the active pane,
    // and avoid loading unrelated summary or monitoring queries.
    $tabs=['system'=>'System Status','overview'=>'Overall Dashboard','logs'=>'Logs'];
    $requested=$_GET['dashboard_tab']??null;
    $active=is_string($requested)&&isset($tabs[$requested])?$requested:
        (isset($_GET['activity_page'])||isset($_GET['activity_size'])?'logs':'system');
    $tabUrl=fn($key)=>'?view=home&dashboard_tab='.$key;
    $refreshUrl=$tabUrl($active);
    if($active==='logs'){
        foreach(['activity_size','activity_page'] as $param)
            if(isset($_GET[$param])&&is_string($_GET[$param])&&ctype_digit($_GET[$param]))$refreshUrl.='&'.$param.'='.rawurlencode($_GET[$param]);
    }
    if($active==='overview'){
    $cards=[];
    $drafts=count(array_filter($all,fn($r)=>$r['status']==='draft'));
    $cards[]=['Quest Studio','?view=dashboard','?view=editor','Create quest',['Total quests'=>count($all),'Drafts'=>$drafts,'Published'=>count(array_filter($all,fn($r)=>$r['status']==='published'))]];
    try {
        $bossIds=array_fill_keys(array_map('intval',q('SELECT id FROM world_bosses')->fetchAll(PDO::FETCH_COLUMN)),true);
        $ids=[];foreach(q("SELECT message FROM audit WHERE message LIKE 'Created custom creature % from appearance %'")->fetchAll(PDO::FETCH_COLUMN) as $msg)if(preg_match('/^Created custom creature (9[0-9]{5}) from appearance [0-9]+$/D',$msg,$m)&&!isset($bossIds[(int)$m[1]]))$ids[(int)$m[1]]=true;
        $total=$placed=$linked=$unassigned=0;
        $questTitles=[];foreach($all as $r)$questTitles[(int)$r['id']]=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR)['LogTitle']??'';
        foreach(array_keys($ids) as $id){if(!existsId('creature_template','entry',$id))continue;$total++;$p=(bool)q('SELECT 1 FROM acore_world.creature WHERE id=? LIMIT 1',[$id])->fetchColumn();$l=(bool)creatureAssignments($id,creatureQuestRefs($id),$questTitles);$placed+=(int)$p;$linked+=(int)$l;$unassigned+=(int)(!$p&&!$l);}
        $stats=['Total creatures'=>$total,'Placed'=>$placed,'Quest linked'=>$linked,'Unassigned'=>$unassigned];
    }catch(Throwable $e){error_log('Studio dashboard creatures: '.$e->getMessage());$stats=null;}
    $cards[]=['Creature Studio','?view=creatures','?view=bosses','Create creature',$stats];
    try {
        $stats=['Published'=>0,'Drafts'=>0,'Active schedule'=>0,'Upcoming'=>0,'Permanent'=>0,'Disabled'=>0];
        foreach(q('SELECT * FROM world_bosses')->fetchAll(PDO::FETCH_ASSOC) as $r){if($r['guid']===null){$stats['Drafts']++;continue;}$stats['Published']++;$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);if(!empty($p['disabled'])){$stats['Disabled']++;continue;}if(($p['mode']??'')==='permanent'){$stats['Permanent']++;continue;}if(($p['interval']??0)>0&&($p['duration']??0)>0){[$state]=wbSchedule($p,time());if($state==='Active window')$stats['Active schedule']++;elseif($state==='Scheduled')$stats['Upcoming']++;}}
    }catch(Throwable $e){error_log('Studio dashboard bosses: '.$e->getMessage());$stats=null;}
    $cards[]=['World Boss Manager','?view=worldboss','?view=worldboss&new=1','Create world boss',$stats];
    try {$stats=[];foreach(['Creatures'=>'creature_template','Items'=>'item_template','Game objects'=>'gameobject_template'] as $label=>$table)$stats[$label]=(int)q("SELECT COUNT(*) FROM acore_world.`$table`")->fetchColumn();}catch(Throwable $e){error_log('Studio dashboard references: '.$e->getMessage());$stats=null;}
    if(function_exists('goBuilderEnabled')&&goBuilderEnabled()){
      try{$objectStats=['Published'=>count(goBuilderOwned()),'Drafts / changes'=>count(deployList('object'))];}catch(Throwable $e){$objectStats=null;}
      $cards[]=['Game Object Studio','?view=objects','?view=objects&new=1','Create object',$objectStats];
    }
    $cards[]=['Reference Browser','?view=browser','?view=browser&tab=item','Browse items',$stats];
    }
    ?>
    <div class="cs-brand-banner cs-brand-compact"><img src="azerothcore-banner.webp?brand=gold-compact-v3.8.0" alt="Creation Studio for AzerothCore — Community Edition" width="2170" height="364"></div>
    <div class="top"><div><h1>Creation Studio Dashboard</h1><p class="muted">Your AzerothCore content management workspace.</p></div><a class="cs-action cs-action-secondary" href="<?=h($refreshUrl)?>">Refresh</a></div>
    <section class="panel cs-dashboard-panel">
      <nav class="cs-dashboard-tabs" aria-label="Dashboard sections">
        <?php foreach($tabs as $key=>$label):?><a href="<?=h($tabUrl($key))?>" <?=$active===$key?'aria-current="page"':''?>><?=h($label)?></a><?php endforeach;?>
      </nav>
    <?php if($active==='system'): ?>
    <div class="cs-dashboard-content" id="cs252-monitor">
      <div class="top" style="margin-bottom:12px"><h2 class="cs-section-title" data-art="tools">System Overview</h2><small class="muted">Refresh every 30 seconds</small></div><?php require_once __DIR__.'/managed-realm.php'; ?><p style="margin:0 0 14px;color:#e6b96e;overflow-wrap:anywhere"><strong>Managed Realm: <?=h(csManagedRealmLabel())?></strong></p>
      <div class="monitor-grid">
      <?php foreach(['world'=>'Worldserver','auth'=>'Authserver','mysql'=>'MySQL','viewer'=>'3D Viewer'] as $key=>$name): ?>
      <div class="monitor-card" data-service="<?=$key?>"><h3><?=h($name)?></h3><strong data-field="status" data-state="unknown">Checking…</strong><dl><?php foreach(['port'=>'TCP port','uptime'=>'Process uptime','cpu'=>'CPU average','ram'=>'Memory (RSS)'] as $field=>$label): ?><dt><?=h($label)?></dt><dd data-field="<?=$field?>">—</dd><?php endforeach; ?></dl></div>
      <?php endforeach; ?></div>
      <p class="muted" id="cs252-summary" style="margin:14px 0 0" aria-live="polite">Checking services…</p><small class="muted">TCP availability is not an in-game health check. Creation Studio dashboard monitor 2.5.2.</small>
      <script>(function(){const root=document.getElementById('cs252-monitor'),summary=document.getElementById('cs252-summary');async function refresh(){try{const r=await fetch('system-status.php',{cache:'no-store',credentials:'same-origin'});if(!r.ok)throw Error('Unavailable');const d=await r.json();for(const card of root.querySelectorAll('[data-service]')){const s=d.services[card.dataset.service];for(const el of card.querySelectorAll('[data-field]')){el.textContent=s[el.dataset.field]??'—';if(el.dataset.field==='status')el.dataset.state=s.state;}}summary.textContent=d.online+' of 4 services online · Last checked: '+new Date(d.checked*1000).toLocaleTimeString();}catch(e){for(const el of root.querySelectorAll('[data-field]')){el.textContent=el.dataset.field==='status'?'Unknown':'—';if(el.dataset.field==='status')el.dataset.state='unknown';}summary.textContent='Monitoring unavailable; retrying automatically.';}finally{setTimeout(refresh,30000);}}refresh();})();</script>
    </div>
    <?php elseif($active==='overview'): ?>
    <div class="cs-dashboard-content"><div class="cs250-grid">
    <?php foreach($cards as [$name,$url,$action,$label,$stats]): ?>
    <section class="panel cs250-card"><h2 class="cs-section-title" data-art="<?=h(['Quest Studio'=>'quest','Creature Studio'=>'creature','World Boss Manager'=>'boss','Reference Browser'=>'reference','Game Object Studio'=>'item'][$name]??'tools')?>"><a href="<?=h($url)?>"><?=h($name)?> →</a></h2>
    <?php if($stats===null): ?><p class="muted">Summary unavailable. Check server logs.</p><?php else: ?><div class="cs250-metrics"><?php foreach($stats as $key=>$value):?><div><strong><?=number_format($value)?></strong><small><?=h($key)?></small></div><?php endforeach;?></div><?php endif;?>
    <div class="cs250-links"><a class="cs-action cs-action-secondary" href="<?=h($url)?>">Open workspace</a><a class="primary<?=str_starts_with($label,'Create')?' cs-create-button':''?>" href="<?=h($action)?>"><?=h($label)?></a></div></section>
    <?php endforeach;?>
    </div><p class="muted cs-dashboard-note">Creature counts may overlap. Boss schedule counts are calculated from saved schedules, not live in-game activity.</p></div>

    <?php else: ?>
    <div class="cs-dashboard-content" id="recent-activity"><h2 class="cs-section-title" data-art="reference">Recent activity</h2>
    <?php try {
        $rawSize=$_GET['activity_size']??'10';
        $size=is_string($rawSize)&&in_array($rawSize,['5','10','15','20'],true)?(int)$rawSize:10;
        $total=(int)q('SELECT COUNT(*) FROM audit')->fetchColumn();
        $pages=max(1,(int)ceil($total/$size));
        $rawPage=$_GET['activity_page']??'1';
        $page=is_string($rawPage)&&ctype_digit($rawPage)?max(1,min($pages,(int)$rawPage)):1;
        $offset=($page-1)*$size;
        $activity=q("SELECT id,message,created FROM audit ORDER BY id DESC LIMIT $size OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
        $url=fn($n)=>'?view=home&dashboard_tab=logs&activity_size='.$size.'&activity_page='.$n.'#recent-activity';
    ?>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px">
      <form method="get" action="./#recent-activity" style="display:flex;align-items:center;gap:8px;margin:0">
        <input type="hidden" name="view" value="home">
        <input type="hidden" name="dashboard_tab" value="logs">
        <label for="activity-size">Items per page</label>
        <select id="activity-size" name="activity_size" onchange="this.form.submit()" style="width:auto">
          <?php foreach([5,10,15,20] as $n): ?><option value="<?=$n?>" <?=$n===$size?'selected':''?>><?=$n?></option><?php endforeach; ?>
        </select><noscript><button type="submit">Apply</button></noscript>
      </form>
      <small class="muted"><?=number_format($total)?> total records</small>
    </div>
    <?php if(!$activity)echo '<p class="muted">No recorded activity.</p>';foreach($activity as $r){$msg=studioDashboardLogSummary($r['message']);$msg=function_exists('mb_strimwidth')?mb_strimwidth($msg,0,180,'…','UTF-8'):substr($msg,0,180);?><div class="cs250-activity"><small><?=h($r['created'])?></small><span><?=h($msg)?></span></div><?php } ?>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:16px">
      <small class="muted">Showing <?=$activity?number_format($offset+1):'0'?>–<?=number_format($offset+count($activity))?> of <?=number_format($total)?></small>
      <nav aria-label="Activity pagination" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <?php if($page>1): ?><a href="<?=h($url(1))?>">First</a><a href="<?=h($url($page-1))?>">Previous</a><?php else: ?><span class="muted">First · Previous</span><?php endif; ?>
        <span>Page <?=$page?> of <?=$pages?></span>
        <?php if($page<$pages): ?><a href="<?=h($url($page+1))?>">Next</a><a href="<?=h($url($pages))?>">Last</a><?php else: ?><span class="muted">Next · Last</span><?php endif; ?>
      </nav>
    </div>
    <?php }catch(Throwable $e){error_log('Studio dashboard activity: '.$e->getMessage());echo '<p class="muted">Activity unavailable.</p>';}?></div>
    <?php endif;?>
    </section>
    <?php
}
