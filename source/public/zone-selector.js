/* Creation Studio for AzerothCore, GPL-3.0-only. */
(function (root) {
 'use strict';
 const continents = [[0,'Eastern Kingdoms'],[1,'Kalimdor'],[530,'Outland'],[571,'Northrend']];
 function populate(select,zones){
   const previous=select.value;select.replaceChildren();
   for(const [map,label] of continents){
     const entries=Object.entries(zones).filter(([,z])=>Number(z.map_id)===map).sort((a,b)=>String(a[1].name||a[1].texture).localeCompare(String(b[1].name||b[1].texture),undefined,{numeric:true}));
     if(!entries.length)continue;
     const group=document.createElement('optgroup');group.label=label;
     for(const [id,z] of entries)group.append(new Option(z.name||z.texture,id));
     select.append(group);
   }
   if([...select.options].some(o=>o.value===previous))select.value=previous;
 }
 function enhance(select){
   if(select.dataset.zoneSearchReady)return;select.dataset.zoneSearchReady='1';
   const input=document.createElement('input');input.type='search';input.placeholder='Find zone by name or ID';input.setAttribute('aria-label','Find zone by name or ID');
   const results=document.createElement('select');results.setAttribute('aria-label','Matching zones');results.hidden=true;
   const wrap=document.createElement('div');wrap.className='cs-zone-search';wrap.append(input,results);
   const host=select.closest('label')||select;const picker=document.createElement('div');picker.className='cs-zone-picker';host.before(picker);picker.append(wrap,host);
   function search(){
     const query=input.value.trim().toLowerCase();results.replaceChildren();results.hidden=!query;
     if(!query)return;
     results.append(new Option('Choose a matching zone…',''));
     for(const opt of select.options){
       if(opt.disabled||!opt.value)continue;
       if(opt.text.toLowerCase().includes(query)||opt.value===query||opt.parentElement?.label?.toLowerCase().includes(query))results.append(new Option(opt.text,opt.value));
     }
     if(results.options.length===1)results.options[0].text='No matching zones';
   }
   function choose(){
     if(!results.value)return;
     select.value=results.value;input.value='';results.hidden=true;
     select.dispatchEvent(new Event('change',{bubbles:true}));
   }
   input.addEventListener('input',search);
   input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();if(results.options.length===2){results.selectedIndex=1;choose();}else if(!results.hidden)results.focus();}});
   results.addEventListener('change',choose);
   select.addEventListener('change',()=>{input.value='';results.hidden=true;});
 }
 root.CSZoneSelector={populate,enhance};
 if(typeof document!=='undefined')document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('[data-cs-zone-search]').forEach(enhance));
})(globalThis);
