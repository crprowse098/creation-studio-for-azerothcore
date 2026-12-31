<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// Append-only pending revisions, using existing Studio audit storage.
function revBaseMatches($saved,$live){return $saved===json_decode(json_encode($live,JSON_THROW_ON_ERROR),true,512,JSON_THROW_ON_ERROR);}
function revRead($kind,$id){$prefix="Pending revision $kind $id: ";$raw=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1',[$prefix.'%'])->fetchColumn();return $raw===false?null:json_decode(substr($raw,strlen($prefix)),true,512,JSON_THROW_ON_ERROR);}
function revWrite($kind,$id,$value){q('INSERT INTO audit(message) VALUES (?)',["Pending revision $kind $id: ".json_encode($value,JSON_THROW_ON_ERROR)]);}
function revButtons($kind,$id){if(!revRead($kind,$id))return;$prefix=$kind==='item'?'ic':'cm';?><details><summary class="cs-action cs-action-primary">Publish Changes</summary><form method="post"><?php token();?><input type="hidden" name="<?=$kind==='item'?'item_id':'cid'?>" value="<?=$id?>"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped and backup taken</label><?php if($kind==='creature'&&($usage=csCreatureUsage($id))['shared']):?><p class="muted">Shared template: <?=h(csUsageLabel($usage))?>.</p><label><input type="checkbox" name="shared_confirm" value="1" required> Apply changes to all encounters using this template</label><?php endif;?><button name="action" value="<?=$prefix?>_publish">Publish Changes</button></form></details><details><summary class="cs-action cs-action-danger">Discard Changes</summary><form method="post"><?php token();?><input type="hidden" name="<?=$kind==='item'?'item_id':'cid'?>" value="<?=$id?>"><button name="action" value="<?=$prefix?>_discard">Discard Changes</button></form></details><?php }

// Drafts for new templates, portals and reviewed package uploads are Studio-only.
// Append-only audit storage avoids new world tables and retains revision history.
function deployList($kind){
 if(!in_array($kind,['creature','item','portal','package','object'],true))throw new Exception('Unknown draft kind.');
 $out=[];$seen=[];$prefix="DEPLOY DRAFT $kind ";
 foreach(q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC',[$prefix.'%'])->fetchAll(PDO::FETCH_COLUMN) as $raw){
  if(!preg_match('/^'.preg_quote($prefix,'/').'([0-9]{6}) /D',$raw,$m))continue;$id=(int)$m[1];if(isset($seen[$id]))continue;$seen[$id]=true;
  $d=json_decode(substr($raw,strlen($m[0])),true,64,JSON_THROW_ON_ERROR);if(is_array($d))$out[$id]=$d;
 }return $out;
}
function deployRead($kind,$id,$lock=false){
 $prefix="DEPLOY DRAFT $kind $id ";$raw=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1'.($lock?' FOR UPDATE':''),[$prefix.'%'])->fetchColumn();
 return $raw===false?null:json_decode(substr($raw,strlen($prefix)),true,64,JSON_THROW_ON_ERROR);
}
function deployWrite($kind,$id,$d){
 if(!in_array($kind,['creature','item','portal','package','object'],true)||$id<900000||$id>999999)throw new Exception('Invalid draft identity.');
 if($kind!=='package'&&$d!==null&&function_exists('wcForget')&&!deployRead($kind,$id)&&!($kind==='object'&&goStudioRecord($id)))wcForget($kind,$id);
 $raw=json_encode($d,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE|JSON_PRESERVE_ZERO_FRACTION);
 if(strlen($raw)>4*1024*1024)throw new Exception('Draft too large.');
 q('INSERT INTO audit(message) VALUES (?)',["DEPLOY DRAFT $kind $id ".$raw]);
}
function deployRequire($kind,$id){
 $d=deployRead($kind,$id,true);$t=$_POST['deploy_token']??'';
 if(!$d||!is_string($t)||!hash_equals(pkHash($d),$t))throw new Exception('Draft changed or no longer exists. Reload the dashboard.');
 return $d;
}
function deployNext($kind,$start=900000){
 $used=deployList($kind);for($id=$start;$id<=999999;$id++)if(!isset($used[$id]))return $id;throw new Exception('No available draft IDs.');
}
function deployPost($keys){return array_intersect_key($_POST,array_fill_keys($keys,true));}
function deployTemplateForms($kind,$id,$d){?>
 <form method="post"><?php token();?><input type="hidden" name="deploy_kind" value="<?=h($kind)?>"><input type="hidden" name="deploy_id" value="<?=h($id)?>"><input type="hidden" name="deploy_token" value="<?=h(pkHash($d))?>"><label><input type="checkbox" name="offline" value="1" required> Worldserver stopped; world and Studio backups taken</label><button name="action" value="deploy_template_publish" class="primary">Publish</button></form>
 <form method="post" onsubmit="return confirm('Discard this draft?')"><?php token();?><input type="hidden" name="deploy_kind" value="<?=h($kind)?>"><input type="hidden" name="deploy_id" value="<?=h($id)?>"><input type="hidden" name="deploy_token" value="<?=h(pkHash($d))?>"><button name="action" value="deploy_template_discard">Discard</button></form><?php
}
function deployTemplateAction($a){
 global $db;$kind=$_POST['deploy_kind']??'';$id=num($_POST['deploy_id']??0,900000,999999);
 if(!in_array($kind,['creature','item'],true))throw new Exception('Invalid template type.');
 if($a==='deploy_template_discard'){$db->beginTransaction();deployRequire($kind,$id);deployWrite($kind,$id,null);if(function_exists('wcForget'))wcForget($kind,$id);$db->commit();return;}
 if(($_POST['offline']??'')!=='1')throw new Exception('Stop worldserver and take backups first.');
 if($kind==='creature')bossCreate(true,$id);else icAction('ic_create',true,$id);
}

function deployCenter($all){
 $packages=deployList('package');$creatures=deployList('creature');$items=deployList('item');$portals=deployList('portal');$objects=deployList('object');
 $quests=array_filter($all,fn($r)=>$r['status']==='draft'||questPending(json_decode($r['payload'],true)));
 $bosses=array_filter(q('SELECT * FROM world_bosses ORDER BY id')->fetchAll(),fn($b)=>!$b['guid']||revRead('worldboss',(int)$b['id']));
 ?><div class="top"><h1>Deployment Center</h1></div>
 <p>Prepare changes while the realm is online. During a maintenance window, stop the managed worldserver and back up both world and Studio databases before applying changes.</p>
 <section class="panel"><h2 class="cs-section-title" data-art="reference">1. Reviewed package imports</h2>
 <?php if(isset($_SESSION['package_notice'])):?><p role="status"><?=h($_SESSION['package_notice'])?></p><?php unset($_SESSION['package_notice']);endif;?>
 <?php if(!$packages):?><p class="muted">No staged packages. <a class="cs-action cs-action-primary" href="?view=packages&amp;pk_tab=import">Import a package</a></p><?php endif;?>
 <?php foreach($packages as $id=>$p):?><div class="guide"><h3><?=h($p['name'])?></h3><details open><summary>Reviewed dependency mapping</summary><div style="max-height:300px;overflow:auto"><table><thead><tr><th>Type</th><th>Name</th><th>Source ID</th><th>Local ID</th><th>Action</th></tr></thead><tbody><?php foreach($p['actions'] as $change):?><tr><?php foreach(['kind','name','source','local','action'] as $key):?><td><?=h($change[$key]??'')?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div></details>
 <form method="post"><?php token();?><input type="hidden" name="deploy_id" value="<?=h($id)?>"><input type="hidden" name="deploy_token" value="<?=h(pkHash($p))?>"><label><input type="checkbox" name="offline" value="1"> Worldserver stopped; world and Studio backups taken (required to install)</label><button class="primary" name="action" value="pk_deploy">Install reviewed dependencies</button> <button name="action" value="pk_recheck">Recheck mapping</button> <button name="action" value="pk_discard_staged">Discard package</button></form></div><?php endforeach;?></section>
 <section class="panel"><h2 class="cs-section-title" data-art="deployment">2. Publish staged creations</h2><p class="muted">Publish items and creatures first, then quest chains and portal prerequisites. Each existing guarded operation is committed separately; if one fails, earlier successful changes remain committed.</p>
 <table><thead><tr><th>Workspace</th><th>New drafts / changes</th><th>Review and publish</th></tr></thead><tbody>
 <?php foreach([['Items',count($items)+count(array_filter(array_keys(icLibrary()),fn($id)=>revRead('item',$id))),'?view=creatures&kind=item'],['Creatures',count($creatures),'?view=creatures&kind=creature'],['World bosses',count($bosses),'?view=worldboss'],['Quests',count($quests),'?view=dashboard'],['Game objects',count($objects),'?view=objects'],['Portals',count($portals)+count(array_filter(array_keys(cpRoots()),fn($id)=>cpPending($id))),'?view=portals']] as [$name,$n,$url]):if($name==='Game objects'&&!goBuilderEnabled())continue;?><tr><td><?=h($name)?></td><td><?=h($n)?></td><td><a class="cs-action cs-action-primary" href="<?=h($url)?>">Open dashboard →</a></td></tr><?php endforeach;?></tbody></table><?php if($objects&&!goBuilderEnabled()):?><p class="muted"><?=count($objects)?> preserved standalone object draft(s). Editing and publishing deferred.</p><?php endif;?><p><a class="cs-action cs-action-primary" href="?view=chains">Publish a linked quest chain together →</a></p></section>
 <section class="panel"><h2 class="cs-section-title" data-art="tools">3. Remove unused content</h2><p>Review assignments and remove dependent quests and placements before deleting creatures or bosses. Existing ownership and player-progress protections remain in effect. Published items cannot be deleted here because player inventory is not verified.</p><p><a class="cs-action cs-action-danger" href="?view=delete">Delete quests</a> · <a class="cs-action cs-action-secondary" href="?view=creatures">Creature library</a> · <a class="cs-action cs-action-secondary" href="?view=worldboss">World bosses</a> · <a class="cs-action cs-action-secondary" href="?view=portals">Portals</a></p></section>
 <p class="guide">After verifying successful changes, restart the managed worldserver and test the affected content in game.</p><?php
}
