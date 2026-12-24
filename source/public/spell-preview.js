/* Creation Studio: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see NOTICE. */
(() => {
 const cache=new Map();
 function node(parent,tag,text,cls){
  const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;parent.append(e);return e;
 }
 function render(parent,id,detail,override=false,showName=false){
  parent.replaceChildren();
  const box=node(parent,'div',undefined,'cs-spell-detail');
  if(!detail){node(box,'p','Local spell details unavailable for this ID.','muted');if(override)node(box,'p','Server spell override present.','muted');return;}
  const body=node(box,'div',undefined,'cs-spell-body');
  if(detail.icon){
   const img=document.createElement('img');img.className='cs-spell-icon';img.width=44;img.height=44;img.alt='';img.loading='lazy';img.src='?spell_icon='+encodeURIComponent(id);img.onerror=()=>img.remove();box.prepend(img);
  }
  if(showName)node(body,'strong',(detail.name||'Spell')+' · #'+id);
  if(detail.description)node(body,'p',detail.description,'cs-spell-description');
  if(detail.aura)node(body,'p','Aura: '+detail.aura,'cs-spell-aura');
  if(!detail.description&&!detail.aura)node(body,'p','No description in local spell data.','muted');
  if(Object.keys(detail.stats||{}).length){
   const dl=node(body,'dl',undefined,'cs-spell-stats');
   for(const [key,value] of Object.entries(detail.stats)){node(dl,'dt',key);node(dl,'dd',value);}
  }
  node(body,'small','Source: '+(detail.source||'local DBC')+' · baseline values; scripts and server rules may differ.','muted');
  if(override)node(body,'p','Server spell override present; the values above may differ from the live spell.','cs-spell-warning');
  if(detail.unresolved)node(body,'small','Some level-dependent or complex tooltip values remain unresolved.','muted');
 }
 function load(id){
  if(!/^\d{1,10}$/.test(String(id))||Number(id)<1||Number(id)>2147483647)return Promise.resolve({details:null,override:false});
  id=Number(id);
  if(!cache.has(id)){
   const request=fetch('?spell_info='+encodeURIComponent(id),{credentials:'same-origin'}).then(r=>{if(!r.ok)throw Error('Spell details unavailable');return r.json();}).catch(()=>{cache.delete(id);return {details:null,override:false};});
   cache.set(id,request);
  }
  return cache.get(id);
 }
 function remember(v){if(v&&Object.prototype.hasOwnProperty.call(v,'details'))cache.set(Number(v.id),Promise.resolve({details:v.details,override:!!v.override}));}
 globalThis.CsSpellPreview={render,load,remember};
})();
