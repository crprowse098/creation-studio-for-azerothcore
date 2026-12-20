<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
function studio250Dashboard(array $all): void {
    $cards=[];
    $drafts=count(array_filter($all,fn($r)=>$r['status']==='draft'));
    $cards[]=['Quest Studio','?view=dashboard','?view=editor','Create quest',['Total quests'=>count($all),'Drafts'=>$drafts,'Published'=>count(array_filter($all,fn($r)=>$r['status']==='published'))]];
    try {
        $bossIds=array_fill_keys(array_map('intval',q('SELECT id FROM world_bosses')->fetchAll(PDO::FETCH_COLUMN)),true);
        $ids=[];foreach(q("SELECT message FROM audit WHERE message LIKE 'Created custom creature % from appearance %'")->fetchAll(PDO::FETCH_COLUMN) as $msg)if(preg_match('/^Created custom creature (9[0-9]{5}) from appearance [0-9]+$/D',$msg,$m)&&!isset($bossIds[(int)$m[1]]))$ids[(int)$m[1]]=true;
        $total=$placed=$linked=$unassigned=0;
        foreach(array_keys($ids) as $id){if(!existsId('creature_template','entry',$id))continue;$total++;$p=(bool)q('SELECT 1 FROM acore_world.creature WHERE id=? LIMIT 1',[$id])->fetchColumn();$l=(bool)creatureQuestRefs($id);$placed+=(int)$p;$linked+=(int)$l;$unassigned+=(int)(!$p&&!$l);}
        $stats=['Total creatures'=>$total,'Placed'=>$placed,'Quest linked'=>$linked,'Unassigned'=>$unassigned];
    }catch(Throwable $e){error_log('Studio dashboard creatures: '.$e->getMessage());$stats=null;}
    $cards[]=['Creature Studio','?view=creatures','?view=bosses','Create creature',$stats];
    try {
        $stats=['Published'=>0,'Drafts'=>0,'Active schedule'=>0,'Upcoming'=>0,'Permanent'=>0,'Disabled'=>0];
        foreach(q('SELECT * FROM world_bosses')->fetchAll(PDO::FETCH_ASSOC) as $r){if($r['guid']===null){$stats['Drafts']++;continue;}$stats['Published']++;$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);if(!empty($p['disabled'])){$stats['Disabled']++;continue;}if(($p['mode']??'')==='permanent'){$stats['Permanent']++;continue;}if(($p['interval']??0)>0&&($p['duration']??0)>0){[$state]=wbSchedule($p,time());if($state==='Active window')$stats['Active schedule']++;elseif($state==='Scheduled')$stats['Upcoming']++;}}
    }catch(Throwable $e){error_log('Studio dashboard bosses: '.$e->getMessage());$stats=null;}
    $cards[]=['World Boss Manager','?view=worldboss','?view=worldboss&new=1','Create world boss',$stats];
    try {$stats=[];foreach(['Creatures'=>'creature_template','Items'=>'item_template','Game objects'=>'gameobject_template'] as $label=>$table)$stats[$label]=(int)q("SELECT COUNT(*) FROM acore_world.`$table`")->fetchColumn();}catch(Throwable $e){error_log('Studio dashboard references: '.$e->getMessage());$stats=null;}
    $cards[]=['Reference Browser','?view=browser','?view=browser&tab=item','Browse items',$stats];
    ?>
    <div class="cs-brand-banner cs-brand-spaced"><img src="azerothcore-banner.webp?brand=gold-compact-v3.1.0" alt="Creation Studio for AzerothCore — Community Edition" width="2170" height="364"></div>
    <div class="top"><div><h1>Creation Studio Dashboard</h1><p class="muted">Your AzerothCore content management workspace.</p></div><a href="./">Refresh</a></div>
    <section class="panel" id="cs252-monitor">
      <style>#cs252-monitor .monitor-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}#cs252-monitor .monitor-card{background:#121d2b;border:1px solid #354459;border-radius:9px;padding:14px;min-width:0}#cs252-monitor h3{color:#e6b96e;font-size:15px}#cs252-monitor dl{margin:12px 0 0;font-size:13px}#cs252-monitor dt{color:#93a3ba}#cs252-monitor dd{margin:0 0 8px;overflow-wrap:anywhere}#cs252-monitor [data-state=online]{color:#4ade80}#cs252-monitor [data-state=offline]{color:#f87171}#cs252-monitor [data-state=degraded]{color:#fbbf24}#cs252-monitor [data-state=unknown]{color:#93a3ba}@media(max-width:1000px){#cs252-monitor .monitor-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:480px){#cs252-monitor .monitor-grid{grid-template-columns:1fr}}</style>
      <div class="top" style="margin-bottom:12px"><h2>System Overview</h2><small class="muted">Refresh every 30 seconds</small></div><?php require_once __DIR__.'/managed-realm.php'; ?><p style="margin:0 0 14px;color:#e6b96e;overflow-wrap:anywhere"><strong>Managed Realm: <?=h(csManagedRealmLabel())?></strong></p>
      <div class="monitor-grid">
      <?php foreach(['world'=>'Worldserver','auth'=>'Authserver','mysql'=>'MySQL','viewer'=>'3D Viewer'] as $key=>$name): ?>
      <div class="monitor-card" data-service="<?=$key?>"><h3><?=h($name)?></h3><strong data-field="status" data-state="unknown">Checking…</strong><dl><?php foreach(['port'=>'TCP port','uptime'=>'Process uptime','cpu'=>'CPU average','ram'=>'Memory (RSS)'] as $field=>$label): ?><dt><?=h($label)?></dt><dd data-field="<?=$field?>">—</dd><?php endforeach; ?></dl></div>
      <?php endforeach; ?></div>
      <p class="muted" id="cs252-summary" style="margin:14px 0 0" aria-live="polite">Checking services…</p><small class="muted">TCP availability is not an in-game health check. Creation Studio dashboard monitor 2.5.2.</small>
      <script>(function(){const root=document.getElementById('cs252-monitor'),summary=document.getElementById('cs252-summary');async function refresh(){try{const r=await fetch('system-status.php',{cache:'no-store',credentials:'same-origin'});if(!r.ok)throw Error('Unavailable');const d=await r.json();for(const card of root.querySelectorAll('[data-service]')){const s=d.services[card.dataset.service];for(const el of card.querySelectorAll('[data-field]')){el.textContent=s[el.dataset.field]??'—';if(el.dataset.field==='status')el.dataset.state=s.state;}}summary.textContent=d.online+' of 4 services online · Last checked: '+new Date(d.checked*1000).toLocaleTimeString();}catch(e){for(const el of root.querySelectorAll('[data-field]')){el.textContent=el.dataset.field==='status'?'Unknown':'—';if(el.dataset.field==='status')el.dataset.state='unknown';}summary.textContent='Monitoring unavailable; retrying automatically.';}finally{setTimeout(refresh,30000);}}refresh();})();</script>
    </section>
    <div class="cs250-grid">
    <?php foreach($cards as [$name,$url,$action,$label,$stats]): ?>
    <section class="panel cs250-card"><h2><a href="<?=h($url)?>"><?=h($name)?> →</a></h2>
    <?php if($stats===null): ?><p class="muted">Summary unavailable. Check server logs.</p><?php else: ?><div class="cs250-metrics"><?php foreach($stats as $key=>$value):?><div><strong><?=number_format($value)?></strong><small><?=h($key)?></small></div><?php endforeach;?></div><?php endif;?>
    <div class="cs250-links"><a href="<?=h($url)?>">Open workspace</a><a class="primary" href="<?=h($action)?>"><?=h($label)?></a></div></section>
    <?php endforeach;?>
    </div><p class="muted">Creature counts may overlap. Boss schedule counts are calculated from saved schedules, not live in-game activity.</p>

    <section class="panel" id="recent-activity"><h2>Recent activity</h2>
    <?php try {
        $rawSize=$_GET['activity_size']??'10';
        $size=is_string($rawSize)&&in_array($rawSize,['5','10','15','20'],true)?(int)$rawSize:10;
        $total=(int)q('SELECT COUNT(*) FROM audit')->fetchColumn();
        $pages=max(1,(int)ceil($total/$size));
        $rawPage=$_GET['activity_page']??'1';
        $page=is_string($rawPage)&&ctype_digit($rawPage)?max(1,min($pages,(int)$rawPage)):1;
        $offset=($page-1)*$size;
        $activity=q("SELECT id,message,created FROM audit ORDER BY id DESC LIMIT $size OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
        $url=fn($n)=>'?view=home&activity_size='.$size.'&activity_page='.$n.'#recent-activity';
    ?>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px">
      <form method="get" action="./#recent-activity" style="display:flex;align-items:center;gap:8px;margin:0">
        <input type="hidden" name="view" value="home">
        <label for="activity-size">Items per page</label>
        <select id="activity-size" name="activity_size" onchange="this.form.submit()" style="width:auto">
          <?php foreach([5,10,15,20] as $n): ?><option value="<?=$n?>" <?=$n===$size?'selected':''?>><?=$n?></option><?php endforeach; ?>
        </select><noscript><button type="submit">Apply</button></noscript>
      </form>
      <small class="muted"><?=number_format($total)?> total records</small>
    </div>
    <?php if(!$activity)echo '<p class="muted">No recorded activity.</p>';foreach($activity as $r){$msg=explode(': {',$r['message'],2)[0];$msg=function_exists('mb_strimwidth')?mb_strimwidth($msg,0,180,'…','UTF-8'):substr($msg,0,180);?><div class="cs250-activity"><small><?=h($r['created'])?></small><span><?=h($msg)?></span></div><?php } ?>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:16px">
      <small class="muted">Showing <?=$activity?number_format($offset+1):'0'?>–<?=number_format($offset+count($activity))?> of <?=number_format($total)?></small>
      <nav aria-label="Activity pagination" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <?php if($page>1): ?><a href="<?=h($url(1))?>">First</a><a href="<?=h($url($page-1))?>">Previous</a><?php else: ?><span class="muted">First · Previous</span><?php endif; ?>
        <span>Page <?=$page?> of <?=$pages?></span>
        <?php if($page<$pages): ?><a href="<?=h($url($page+1))?>">Next</a><a href="<?=h($url($pages))?>">Last</a><?php else: ?><span class="muted">Next · Last</span><?php endif; ?>
      </nav>
    </div>
    <?php }catch(Throwable $e){error_log('Studio dashboard activity: '.$e->getMessage());echo '<p class="muted">Activity unavailable.</p>';}?></section>
    <?php
}
