<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt).
if(!function_exists('q')){http_response_code(404);exit;}
function qpObjectives($published=false){
    ?>
    <section class="guide" id="objective-planner">
      <h3>Objective planner</h3><p>Choose a gameplay pattern and populate standard quest fields without replacing existing objectives.</p>
      <div class="grid"><label>Gameplay<select id="qp-kind">
        <option value="explore">Explore / discover a location</option><option value="listen">Witness a conversation</option>
        <option value="deliver">Deliver a provided item</option><option value="interact">Interact with a quest object</option>
        <option value="investigate">Investigate clues (object credit)</option><option value="rescue">Unlock a rescue object (interaction)</option>
        <option value="defend">Defense encounter (kill objectives)</option><option value="route">Short actor route (timed scene)</option>
        <option value="hold">Wait at a location (timed scene)</option>
      </select></label><label id="qp-entry-label" hidden>Entry ID<input type="number" id="qp-entry" min="1" max="2147483647"></label>
      <label id="qp-count-label" hidden>Quantity<input type="number" id="qp-count" min="1" max="255" value="1"></label></div>
      <p id="qp-help" class="muted"></p><button type="button" id="qp-apply">Apply to quest fields</button>
      <p id="qp-status" role="status" aria-live="polite"></p>
      <p class="muted">Choose an existing quest-interaction object from the reference catalog. Standalone object creation is deferred.</p><p><a class="cs-action cs-action-secondary" href="?view=browser&amp;tab=object" target="_blank" rel="noopener">Browse game objects ↗</a></p>
    </section><script src="quest-planner.js?v=360-final-preview" defer></script>
    <?php
}
function qpChainView($all){
    $list=[];foreach($all as $r)if($r['status']==='draft'){
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        $list[]=['id'=>(int)$r['id'],'name'=>$p['LogTitle']??'Untitled quest','prev'=>(int)($p['PrevQuestID']??0),'next'=>(int)($p['NextQuestID']??0)];
    }
    ?>
    <section class="panel" id="chain-designer"><h2>Visual Quest Chain Designer</h2><p class="muted">Select saved drafts in story order. Reorder the cards, then link or publish the selected chain using the buttons below.</p>
        <label>Add quest<select id="qc-pick"><option value="">Select an unpublished quest</option><?php foreach($list as $p):?><option data-prev="<?=h($p['prev'])?>" data-next="<?=h($p['next'])?>" value="<?=h($p['id'])?>"><?=h($p['name'].' — '.$p['id'])?></option><?php endforeach;?></select></label>
        <button type="button" id="qc-add">+ Add quest</button> <button type="button" id="qc-load">Load existing sequence from selected quest</button>
        <ol id="qc-cards" class="qc-cards" aria-label="Quest sequence"></ol>
        <p id="qc-status" role="status" aria-live="polite"></p>
        <form method="post" id="qc-form"><?php token();?><label>Ordered draft IDs<input id="qc-ids" name="ids" required placeholder="900000, 900001"></label>
        <label><input type="checkbox" name="offline" value="1"> Managed worldserver stopped and world database backed up (required for publishing)</label>
        <div class="actions"><button name="action" value="chain_visual">Save linear links</button><button name="action" value="export">Export SQL</button><button class="primary" name="action" value="publish">Publish selected quests</button></div></form>
        <p class="muted">Only unpublished quests can be linked. Existing links to quests outside the selection are protected. Save linear links before publishing; selection by itself does not create links. Branching and edits to published chains remain in the normal quest editor.</p>
    </section><link rel="stylesheet" href="quest-planner.css?v=330p41"><script src="chain-designer.js?v=330p41" defer></script>
    <?php
}
function qpChainStage($ids){
    // Lock all draft rows in a stable order: links from outside the selection must not be lost.
    if(count($ids)<2||count($ids)>100)throw new Exception('Choose 2–100 unpublished quests.');
    $ordered=array_map(fn($v)=>num($v,900000,999999),$ids);
    if(count(array_unique($ordered))!==count($ordered))throw new Exception('Choose unique quest IDs.');
    $selected=array_fill_keys($ordered,true);$found=[];
    foreach(q('SELECT id,status,payload FROM drafts ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC) as $r){
        $id=(int)$r['id'];$d=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        if(isset($selected[$id])){
            if($r['status']!=='draft')throw new Exception('Only unpublished drafts can be linked.');
            foreach(['PrevQuestID','NextQuestID','RewardNextQuest'] as $f){$v=(int)($d[$f]??0);if($v&&!isset($selected[abs($v)]))throw new Exception("Quest $id has a link outside the selected sequence. Include that draft or clear the link in its editor.");}
            if(!empty($d['RewardNextQuest']))throw new Exception("Quest $id has a reward-next link. Clear it in the quest editor before rearranging.");
            $found[$id]=$d;
        }else foreach(['PrevQuestID','NextQuestID','RewardNextQuest'] as $f)if(isset($selected[abs((int)($d[$f]??0))]))throw new Exception("Quest $id outside the selection links to this chain. Include it or clear its link.");
    }
    if(count($found)!==count($ordered))throw new Exception('One or more selected quests are missing.');
    foreach($ordered as $i=>$id){
        $d=$found[$id];$d['PrevQuestID']=$ordered[$i-1]??0;$d['NextQuestID']=$ordered[$i+1]??0;
        q("UPDATE drafts SET payload=? WHERE id=? AND status='draft'",[json_encode($d,JSON_THROW_ON_ERROR),$id]);
    }
}
