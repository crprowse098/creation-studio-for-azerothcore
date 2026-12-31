/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(()=>{
 "use strict";
 const form=document.querySelector('[data-object-editor]');if(!form)return;
 const {object_type:type,appearance,size}=form.elements;
 const search=document.getElementById('go-search'),find=document.getElementById('go-find'),status=document.getElementById('go-source-status'),loot=document.getElementById('go-loot'),add=document.getElementById('go-add-loot');
 const rows=[...loot.querySelectorAll('[data-go-loot-row]')];let seq=0;
 function show(){const opt=appearance.selectedOptions[0];if(opt?.value)status.textContent='Registered display #'+opt.dataset.display+' · '+opt.dataset.model;}
 function lootFields(){loot.hidden=type.value!=='3';for(const row of rows)for(const input of row.querySelectorAll('input'))input.disabled=loot.hidden||row.hidden;}
 async function lookup(){
  const tick=++seq,requested=type.value;status.textContent='Searching local reference data…';
  try{const res=await fetch('?'+new URLSearchParams({object_appearance:search.value,object_type:requested}),{cache:'no-store'});const result=await res.json();if(tick!==seq||requested!==type.value)return;if(!res.ok||!Array.isArray(result))throw Error(result.error||'Search unavailable.');
   const previous=appearance.selectedOptions[0]?.cloneNode(true);appearance.replaceChildren(new Option('Choose an appearance',''));
   for(const r of result){const o=new Option(r.name+' (#'+r.entry+' · display '+r.displayId+')',r.entry);o.dataset.display=r.displayId;o.dataset.model=r.model;appearance.add(o);}
   if(previous?.value){if(![...appearance.options].some(o=>o.value===previous.value))appearance.add(previous);appearance.value=previous.value;show();}
   else status.textContent=result.length+' registered matches.';
  }catch(e){if(tick===seq)status.textContent=e.message;}
 }
 type.addEventListener('change',()=>{++seq;appearance.replaceChildren(new Option('Choose an appearance',''));status.textContent='Choose an appearance of the new type.';lootFields();});
 appearance.addEventListener('change',show);find.addEventListener('click',lookup);
 search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();lookup();}});
 add.addEventListener('click',()=>{const row=rows.find(r=>r.hidden);if(row){row.hidden=false;lootFields();row.querySelector('input').focus();}});
 const itemSearch=document.getElementById('go-item-search'),itemResults=document.getElementById('go-item-results'),itemStatus=document.getElementById('go-item-status');let itemSeq=0;
 async function findItems(){const tick=++itemSeq;itemStatus.textContent='Searching…';
  try{const resp=await fetch('?'+new URLSearchParams({wblootsearch:itemSearch.value}),{cache:'no-store'});const list=await resp.json();if(tick!==itemSeq)return;if(!resp.ok||!Array.isArray(list))throw Error();itemResults.replaceChildren(new Option('Choose an item',''));for(const item of list)itemResults.add(new Option(item.name+' (#'+item.entry+')',item.entry));itemStatus.textContent=list.length+' matches.';}catch{if(tick===itemSeq)itemStatus.textContent='Item lookup unavailable.';}
 }
 document.getElementById('go-item-find').addEventListener('click',findItems);itemSearch.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();findItems();}});
 document.getElementById('go-item-add').addEventListener('click',()=>{const id=itemResults.value;if(!id)return;const fields=rows.map(r=>r.querySelector('input'));if(fields.some(f=>f.value===id)){itemStatus.textContent='Item already in chest.';return;}const field=fields.find(f=>!f.value);if(!field){itemStatus.textContent='Chest already has 16 loot rows.';return;}field.closest('tr').hidden=false;lootFields();field.value=id;field.dispatchEvent(new Event('input',{bubbles:true}));itemStatus.textContent='Item added.';});
 lootFields();show();
})();
