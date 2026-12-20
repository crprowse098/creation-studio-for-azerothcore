/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(()=>{
'use strict';
function nextSlot(fields,id){
 for(let i=1;i<=4;i++)if(Number(fields['RequiredNpcOrGo'+i].value)===id)return {duplicate:true};
 for(let i=1;i<=4;i++)if(!Number(fields['RequiredNpcOrGo'+i].value)&&!Number(fields['RequiredNpcOrGoCount'+i].value))return {slot:i};
 return {};
}
if(typeof module!=='undefined'&&module.exports){module.exports={nextSlot};return;}
const $=id=>document.getElementById(id),form=$('editor'),dialog=$('sx-quest-dialog'),frame=$('sx-quest-frame');if(!form||!dialog||!frame)return;
const status=$('sx-objective-status');
$('sx-open-quest').onclick=()=>{
 const area=Number(form.elements.QuestSortID?.value||0);
 // Prefer the selected quest category when it maps to a supported zone.
 let zone=area;const seen=new Set();while(zone>0&&!questMaps[zone]&&locRefs.parents?.[zone]&&!seen.has(zone)){seen.add(zone);zone=Number(locRefs.parents[zone]);}
 frame.src='?view=spawnexplorer&picker=1'+(zone>0&&questMaps[zone]?'&zone='+encodeURIComponent(zone):'');dialog.showModal();
};
$('sx-close-quest').onclick=()=>dialog.close();
dialog.addEventListener('close',()=>{frame.src='about:blank';});
window.addEventListener('message',e=>{
 if(e.origin!==location.origin||e.source!==frame.contentWindow||!dialog.open||e.data?.type!=='cs-spawn-objective')return;
 const id=e.data.entry;if(!Number.isInteger(id)||id<1||id>2147483647)return;
 const result=nextSlot(form.elements,id);
 if(result.duplicate){dialog.close();status.textContent='Creature '+id+' is already an objective. Adjust its existing quantity.';return;}
 if(!result.slot){dialog.close();status.textContent='All four creature/objective slots are in use. No existing objective was overwritten.';return;}
 const a=form.elements['RequiredNpcOrGo'+result.slot],b=form.elements['RequiredNpcOrGoCount'+result.slot];
 a.value=String(id);b.value='1';a.closest('label')?.classList.remove('slot-off');b.closest('label')?.classList.remove('slot-off');a.dispatchEvent(new Event('change',{bubbles:true}));b.dispatchEvent(new Event('change',{bubbles:true}));
 dialog.close();status.textContent='Creature '+id+' added in slot '+result.slot+'. Set the desired quantity, then save the quest draft.';b.focus();
});
if(new URLSearchParams(location.search).has('spawn_objective')&&Number(form.elements.RequiredNpcOrGo1.value)>0){tab('Objectives');status.textContent='Creature added from Spawn Explorer. Set your desired quantity and save the draft.';}
})();
