/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(()=>{
const root=document.getElementById('objective-planner'),form=document.getElementById('editor');if(!root||!form)return;
const kind=document.getElementById('qp-kind'),entry=document.getElementById('qp-entry'),count=document.getElementById('qp-count'),help=document.getElementById('qp-help'),status=document.getElementById('qp-status'),f=form.elements;
const descriptions={
explore:'Create a dedicated marker actor, then use the Scene Director with a short Wait step. Credit requires proximity to the actor at completion.',
listen:'Enable the scene requirement. Save the quest, place actors and arrange the conversation in Scene Director.',
deliver:'Give an existing item on acceptance and require the same item at turn-in. Choose the provided item entry and quantity.',
interact:'Use an existing compatible quest-interaction object. Enter its positive entry here; the editor stores negative object credit. Standalone object creation is deferred.',
investigate:'Add one bound interaction object per clue. Repeat this planner for different objects; every configured objective must be completed.',
rescue:'Use a bound cage or similar interaction object. Credits opening the object; does not release or escort a prisoner.',
defend:'Require ordinary kill credit on an existing creature entry. Not a protected-target or survival check.',
route:'Use Scene Director movement and waits. Actors move within the scene and return; no follow-distance or escort-failure tracking.',
hold:'Use Scene Director Wait steps (up to 30 seconds each). Credit checks final range, not uninterrupted attendance.'};
const sceneKinds=['explore','listen','route','hold'];const objects=['interact','investigate','rescue'];
function refresh(){const k=kind.value;document.getElementById('qp-entry-label').hidden=sceneKinds.includes(k);document.getElementById('qp-count-label').hidden=!(k==='deliver'||k==='defend');help.textContent=descriptions[k];status.textContent='';}
function freeSlot(prefix,quantity,max){for(let i=1;i<=max;i++)if(Number(f[prefix+i]?.value)===0&&Number(f[quantity+i]?.value)===0)return i;return 0;}
function set(name,val){f[name].value=String(val);f[name].closest('label')?.classList.remove('slot-off');f[name].dispatchEvent(new Event('change',{bubbles:true}));}
document.getElementById('qp-apply').addEventListener('click',()=>{
 const k=kind.value;
 if(sceneKinds.includes(k)){if(!f.scene_requested||f.scene_requested.disabled){status.textContent='A new scene requirement can only be enabled on an unpublished quest.';return;}f.scene_requested.checked=true;status.textContent='Scene requirement enabled. Save draft, place dedicated actors, then configure the Scene Director.';return;}
 const id=Number(entry.value),n=objects.includes(k)?1:Number(count.value);
 if(!Number.isInteger(id)||id<1||id>2147483647||!Number.isInteger(n)||n<1||n>255){status.textContent='Enter a valid entry and quantity.';return;}
 if(k==='deliver'){
  const i=freeSlot('RequiredItemId','RequiredItemCount',6);
  if(!i||Number(f.StartItem.value)!==0||Number(f.ProvidedItemCount.value)!==0){status.textContent='A provided item or all collection slots are already in use. Edit the fields manually.';return;}
  set('StartItem',id);set('ProvidedItemCount',n);set('RequiredItemId'+i,id);set('RequiredItemCount'+i,n);
 }else{
  const i=freeSlot('RequiredNpcOrGo','RequiredNpcOrGoCount',4);if(!i){status.textContent='All four target slots are occupied.';return;}
  const value=objects.includes(k)?-id:id;
  for(let j=1;j<=4;j++)if(Number(f['RequiredNpcOrGo'+j].value)===value){status.textContent='That target is already in the quest.';return;}
  set('RequiredNpcOrGo'+i,value);set('RequiredNpcOrGoCount'+i,n);
 }
 status.textContent='Objective added to unused fields. Review the normal quest fields and save the draft or changes.';
});
kind.addEventListener('change',refresh);refresh();
})();
