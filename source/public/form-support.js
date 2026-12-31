/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(() => {
 'use strict';
 const actions=new Set(['save','boss_create','cm_edit','ic_create','ic_edit','wb_save','cp_create','cp_stage','gob_save','ps_save','ps_movement_save','ps_actor_layout','scene_save','scene_story_save','scene_move','cc_save','poi_save','chain_visual']);
 const scope=document.querySelector('meta[name=cs-recovery-scope]')?.content;
 if(!scope)return;
 const states=new Map(), suggestions=new WeakMap(), prefix='cs-form-v1:', lifetime=86400000;
 const sensitive=/password|secret|csrf|token|hash|stamp|offline|confirm|(?:^|_)ack(?:_|$)|api_key/i;
 const hiddenData=new Set(['collections','markers','patrol_points','layout_changes']);
 const groupName=c=>c.name||'@'+c.id;
 const isContent=c=>c instanceof HTMLInputElement||c instanceof HTMLSelectElement||c instanceof HTMLTextAreaElement;
 const editable=c=>isContent(c)&&!c.disabled&&!c.readOnly&&!['password','file','button','submit','reset','image','hidden'].includes(c.type)&&!!(c.name||c.id)&&!sensitive.test(c.name||c.id);
 const saveAction=f=>[...f.querySelectorAll('[name=action]')].map(b=>b.value).find(v=>actions.has(v));
 const identity=f=>f.id||saveAction(f)||'editor';
 const keyFor=f=>prefix+scope+':'+location.pathname+'?'+new URLSearchParams(location.search).toString()+':'+identity(f);
 const rowsOf=(form,includeSpecial=false)=>{
    const counts=new Map(),out=[];
    for(const c of form.elements){
       if(!editable(c)&&!(includeSpecial&&c.type==='hidden'&&!c.disabled&&hiddenData.has(c.name)))continue;
       const key=groupName(c),i=counts.get(key)||0;counts.set(key,i+1);
       out.push({key,i,type:c.type,value:c.type==='checkbox'||c.type==='radio'?c.checked:c.multiple?[...c.selectedOptions].map(o=>o.value):c.value});
    }
    return out;
 };
 const signature=f=>JSON.stringify(rowsOf(f,true));
 const hash=s=>{let h=2166136261;for(let i=0;i<s.length;i++)h=Math.imul(h^s.charCodeAt(i),16777619);return (h>>>0).toString(16);};
 function fingerprint(f){
    const fields=rowsOf(f,true).filter(r=>![...f.elements].some(c=>c.dataset?.csId&&groupName(c)===r.key));
    // Token values stay in the DOM; only a non-secret comparison hash of the
    // initial form and revision metadata is stored. Never restore tokens.
    return hash(JSON.stringify([fields,[...f.elements].filter(c=>c.type==='hidden'&&/token|stamp|hash|base/i.test(c.name)&&!(/csrf/i.test(c.name))).map(c=>[c.name,c.value])]));
 }
 function read(key){
    try{const p=JSON.parse(localStorage.getItem(key)||'null');if(!p||Date.now()-p.time>lifetime||!Array.isArray(p.rows)){localStorage.removeItem(key);return null;}return p;}catch{return null;}
 }
 function remove(key){try{localStorage.removeItem(key);}catch{}}
 function persist(s){
    if(s.busy||s.recoveryPending||s.saved)return;
    const sig=signature(s.form);
    s.dirty=sig!==s.initial;
    if(!s.dirty){remove(s.key);return;}
    try{
       const data=JSON.stringify({time:Date.now(),baseline:s.baseline,rows:rowsOf(s.form,true)});
       if(data.length<=600000)localStorage.setItem(s.key,data);
    }catch{} // Private mode, quota or browser policy must not break form editing.
 }
 function elementFor(f,row){
    const matches=[...f.elements].filter(c=>editable(c)&&groupName(c)===row.key);return matches[row.i];
 }
 function applyRow(c,r){
    if(!c||c.type!==r.type)return false;
    if(c.type==='checkbox'||c.type==='radio'){if(typeof r.value!=='boolean')return false;c.checked=r.value;}
    else if(c.multiple){if(!Array.isArray(r.value))return false;for(const o of c.options)o.selected=r.value.includes(o.value);if(r.value.some(v=>![...c.options].some(o=>o.value===v)))return false;}
    else{
       if(typeof r.value!=='string')return false;
       if(c.tagName==='SELECT'&&![...c.options].some(o=>o.value===r.value))return false;
       c.value=r.value;if(c.value!==r.value)return false;
    }
    return true;
 }
 function safeStoredRows(p){
    return p.rows.filter(r=>r&&typeof r.key==='string'&&r.key.length<150&&!sensitive.test(r.key)&&Number.isInteger(r.i)&&r.i>=0&&r.i<=1000&&typeof r.type==='string');
 }
 function restore(s,p,banner){
    const rows=safeStoredRows(p),restored=new Set();
    // Give structured editors a chance to reconstruct their own data, never
    // write raw hidden JSON behind a diagram or table that would disagree.
    const detail={rows,restored,form:s.form};
    s.form.dispatchEvent(new CustomEvent('cs:recover-structure',{detail}));
    // Selects/checkboxes first; some rebuild dependent options on change.
    const ordered=[...rows].sort((a,b)=>Number(!['select-one','select-multiple','checkbox','radio'].includes(a.type))-Number(!['select-one','select-multiple','checkbox','radio'].includes(b.type)));
    for(const r of ordered){
       if(restored.has(r))continue;
       const c=elementFor(s.form,r);
       // Indexed rows without widget reconstruction can belong to a different
       // previously saved row. Do not apply them by positional guess.
       if(r.type==='hidden'){const original=[...s.form.elements].find(c=>c.type==='hidden'&&c.name===r.key);if(original?.value===r.value)restored.add(r);continue;}
       if(/^(abilities|loot|speaker|kind|delay|dialogue|route_|mount_|initial_hidden|npc_role\[items)/.test(r.key)&&r.key.includes('[')){if(c&&c.type===r.type&&(c.type==='checkbox'||c.type==='radio'?c.checked===r.value:c.value===r.value))restored.add(r);continue;}
       if(!applyRow(c,r)){continue;}
       // Dispatch safe change events only after setting this value. Portal
       // coordinate selections may reset dependent fields; numeric/text fields
       // are applied after the selects so the user's coordinates survive.
       c.dispatchEvent(new Event('change',{bubbles:true}));
       restored.add(r);
    }
    s.form.dispatchEvent(new CustomEvent('cs:recover-finish',{detail}));
    const unrestored=rows.filter(r=>!restored.has(r));
    s.recoveryPending=false;banner.replaceChildren();
    const ptext=document.createElement('p');
    ptext.textContent=unrestored.length?'Recovered available fields. Some complex entries could not be restored after reopening; review the indicated editors before saving. Failed saves in an open editor keep every entry intact.':'Recovered your temporary form data. Review it and save when ready.';
    banner.append(ptext);
    if(unrestored.length){
       const list=document.createElement('p');list.textContent='Review: '+[...new Set(unrestored.map(r=>r.key.replace(/\[.*$/,'')))].slice(0,15).join(', ');banner.append(list);
       const download=document.createElement('button');download.type='button';download.textContent='Save recovery data for review';
       download.onclick=()=>{const blob=new Blob([JSON.stringify({fields:rows},null,2)],{type:'application/json'});const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='creation-studio-unsaved-form.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);};banner.append(download);
       // Preserve the original snapshot until reviewed or successfully saved.
       s.recoveryPending=true;s.dirty=true;
       const review=document.createElement('button');review.type='button';review.textContent='Keep recovered fields and continue';review.onclick=()=>{s.recoveryPending=false;banner.remove();persist(s);};banner.append(review);
    }else{persist(s);}
 }
 function setupRecovery(s){
    const p=read(s.key);if(!p)return;
    const banner=document.createElement('div');banner.className='cs-recovery-notice';banner.setAttribute('role','status');
    s.form.prepend(banner);s.recoveryPending=true;
    const msg=document.createElement('p');msg.textContent=p.baseline===s.baseline?'Unsaved information from this editor was found. Restore it or discard the temporary copy.':'Unsaved information was found, but the saved editor has changed. Review it before applying anything to the newer version.';banner.append(msg);
    const b=document.createElement('button');b.type='button';b.textContent=p.baseline===s.baseline?'Restore unsaved information':'Review recovery data';
    b.onclick=()=>{if(p.baseline===s.baseline)restore(s,p,banner);else{
       const blob=new Blob([JSON.stringify({fields:safeStoredRows(p)},null,2)],{type:'application/json'});const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='creation-studio-unsaved-form.json';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
    }};
    const discard=document.createElement('button');discard.type='button';discard.textContent='Discard temporary copy';discard.onclick=()=>{remove(s.key);s.recoveryPending=false;banner.remove();persist(s);};banner.append(b,discard);
 }
 function label(c){const l=c.labels?.[0]||c.closest('label');if(l){const clone=l.cloneNode(true);clone.querySelectorAll('input,select,textarea,button,.field-help,.cs-field-help,.cs-field-error,.cs-id-tools,svg').forEach(x=>x.remove());const t=clone.textContent.trim().replace(/\s+/g,' ');if(t)return t.slice(0,120);}return c.getAttribute('aria-label')||c.name||c.id||'Field';}
 function tabs(c){
    const out=[],q=c.closest('[data-pane]'),w=c.closest('.wb-pane'),p=c.closest('[data-placement-pane]');
    if(q)out.push([...document.querySelectorAll('[data-tab]')].find(b=>b.dataset.tab===q.dataset.pane));
    if(w)out.push(document.getElementById(w.id.replace('pane','tab')));
    if(p)out.push([...document.querySelectorAll('[data-placement-tab]')].find(b=>b.dataset.placementTab===p.dataset.placementPane));
    return out.filter(Boolean);
 }
 function reveal(c){
    for(const b of tabs(c))b.click();
    for(let p=c.parentElement;p;p=p.parentElement)if(p.tagName==='DETAILS')p.open=true;
    const slot=c.closest('.slot-off');if(slot){const b=[...slot.closest('[data-pane]')?.querySelectorAll('button')||[]].find(x=>x.textContent.includes('Show all optional slots'));if(b)b.click();}
    if(c.type!=='hidden'&&c.getClientRects().length){c.scrollIntoView({block:'center',behavior:'smooth'});c.focus({preventScroll:true});}
    else{const group=c.closest('.guide,.panel,section');group?.scrollIntoView({block:'center',behavior:'smooth'});}
 }
 function refreshTabs(s){
    for(const b of s.tabMarks)b.classList.remove('cs-tab-error');
    s.tabMarks.clear();
    for(const c of s.errors.keys())for(const b of tabs(c)){b.classList.add('cs-tab-error');s.tabMarks.add(b);}
 }
 function clearField(s,c){
    const info=s.errors.get(c);if(!info)return;
    info.el.remove();s.errors.delete(c);c.removeAttribute('aria-invalid');c.removeAttribute('data-cs-field-invalid');
    if(info.described)c.setAttribute('aria-describedby',info.described);else c.removeAttribute('aria-describedby');
    refreshTabs(s);
 }
 function clearErrors(s){for(const c of [...s.errors.keys()])clearField(s,c);s.feedback?.remove();s.feedback=null;}
 let errorId=0;
 function mark(s,c,msg){
    clearField(s,c);const el=document.createElement('span');el.className='cs-field-error';el.id='cs-error-'+(++errorId);el.textContent=msg;
    const described=c.getAttribute('aria-describedby')||'';c.setAttribute('aria-invalid','true');c.setAttribute('data-cs-field-invalid','true');
    c.setAttribute('aria-describedby',[described,el.id].filter(Boolean).join(' '));
    const wrapper=c.closest('label')||c;c.type==='hidden'?(c.closest('.guide,.panel,section')||s.form).prepend(el):wrapper.append? (wrapper===c?c.insertAdjacentElement('afterend',el):wrapper.append(el)):c.insertAdjacentElement('afterend',el);
    s.errors.set(c,{el,described});refreshTabs(s);
 }
 function feedback(s,message,fields=[],native=false){
    clearErrors(s);
    const box=document.createElement('div');box.className='cs-form-feedback';box.setAttribute('role','alert');box.tabIndex=-1;
    const title=document.createElement('h3');title.textContent='Unable to save — your information is still here';box.append(title);
    const desc=document.createElement('p');desc.textContent=message;box.append(desc);
    const ul=document.createElement('ul');
    for(const {c,msg} of fields){
       if(!c||s.errors.has(c))continue;
       mark(s,c,msg);
       const li=document.createElement('li'),b=document.createElement('button');b.type='button';b.textContent=label(c)+': '+msg;b.onclick=()=>reveal(c);li.append(b);ul.append(li);
    }
    if(ul.childElementCount)box.append(ul);
    s.form.prepend(box);s.feedback=box;
    if(fields.length)reveal(fields[0].c);else{box.scrollIntoView({block:'center'});box.focus({preventScroll:true});}
 }
 function serverFields(s,data){
    const result=[];
    for(const field of Array.isArray(data.fields)?data.fields:[]){
       const list=[...s.form.elements].filter(c=>isContent(c)&&(c.name===field||c.id===field));
       for(const c of list)result.push({c,msg:data.error||'Review this value.'});
    }
    return result;
 }
 async function submit(s,e){
    const b=e.submitter;const a=b?.name==='action'?b.value:saveAction(s.form);
    if(!actions.has(a)||e.defaultPrevented)return;
    // Leave native submission for forms with file uploads and browsers lacking
    // FormData/fetch. The existing POST validation and CSRF remain authoritative.
    if(!window.fetch||s.form.querySelector('input[type=file]'))return;
    e.preventDefault();if(s.busy)return;
    if(s.recoveryPending&&!window.confirm('There is a temporary recovery copy for this editor. Save the values currently shown?'))return;
    clearErrors(s);persist(s);
    const fd=new FormData(s.form);if(b?.name)fd.append(b.name,b.value);else if(!fd.has('action'))fd.append('action',a);
    s.busy=true;s.form.setAttribute('aria-busy','true');s.form.inert=true;
    try{
       const response=await fetch(s.form.getAttribute('action')||location.href,{method:'POST',body:fd,credentials:'same-origin',redirect:'error',cache:'no-store',headers:{'X-CS-Form':'1','Accept':'application/json'}});
       if(!(response.headers.get('Content-Type')||'').includes('application/json'))throw Error('Unexpected server response.');
       const data=await response.json();
       s.form.inert=false;
       if(response.ok&&data.ok===true&&typeof data.location==='string'){
          const target=new URL(data.location,location.href);
          if(target.origin!==location.origin||target.pathname!==location.pathname)throw Error('Unexpected save destination.');
          remove(s.key);s.dirty=false;s.recoveryPending=false;s.saved=true;
          // Existing scene tab controller also receives the normal submit event.
          location.assign(target.href);return;
       }
       feedback(s,typeof data.error==='string'?data.error:'The save was rejected.',serverFields(s,data));
    }catch(err){
       s.form.inert=false;
       feedback(s,'The save could not be confirmed. Your current information is retained. Check the dashboard in a separate tab before retrying; the server may have received the request.');
    }finally{s.form.inert=false;s.form.removeAttribute('aria-busy');s.busy=false;}
 }
 function setupForm(f){
    if(states.has(f)||!saveAction(f))return;
    const s={form:f,key:keyFor(f),initial:signature(f),baseline:fingerprint(f),dirty:false,busy:false,saved:false,errors:new Map(),tabMarks:new Set(),invalid:new Map()};
    states.set(f,s);setupRecovery(s);
    // Capturing native validation keeps all values in the current page and
    // lets us reveal hidden tabs after the native invalid sequence ends.
    f.addEventListener('invalid',e=>{
       if(!isContent(e.target))return;
       e.preventDefault();s.invalid.set(e.target,e.target.validationMessage||'Review this field.');
       if(!s.invalidQueued){s.invalidQueued=true;queueMicrotask(()=>{
          s.invalidQueued=false;const fields=[...s.invalid].map(([c,msg])=>({c,msg}));s.invalid.clear();
          feedback(s,'Correct the highlighted fields before saving.',fields,true);persist(s);
       });}
    },true);
    f.addEventListener('input',e=>{const c=e.target;if(s.errors.has(c)&&c.validity?.valid)clearField(s,c);persist(s);});
    f.addEventListener('change',e=>{if(s.errors.has(e.target)&&e.target.validity?.valid)clearField(s,e.target);persist(s);});
    // Existing widget's submit listeners run before the document bubble
    // listener. Prevented submits never start a network request.
 }
 function setupId(c){
    if(c.readOnly||c.disabled||suggestions.has(c))return;
    const tools=document.createElement('div');tools.className='cs-id-tools';
    const b=document.createElement('button');b.type='button';b.textContent='Suggest ID';
    const msg=document.createElement('span');msg.className='cs-id-note';msg.setAttribute('role','status');msg.textContent='Editable · Checked again when saving';tools.append(b,msg);
    c.insertAdjacentElement('afterend',tools);
    const st={seq:0,touched:false};suggestions.set(c,st);
    c.addEventListener('input',()=>{st.touched=true;st.seq++;msg.textContent='Manually selected ID · Checked when saving';});
    async function suggest(initial){
       const token=++st.seq,previous=c.value;
       if(initial&&st.touched)return;
       b.disabled=true;msg.textContent='Finding an available ID…';
       try{
          const params=new URLSearchParams({suggest_id:c.dataset.csId});
          if(!initial&&/^\d+$/.test(previous)&&Number(previous)>=900000&&Number(previous)<=999999)params.set('after',previous);
          const response=await fetch('?'+params,{cache:'no-store',credentials:'same-origin'}),data=await response.json();
          if(token!==st.seq||c.value!==previous)return;
          if(!response.ok||!data.ok||!Number.isInteger(data.id)||data.id<900000||data.id>999999)throw Error();
          c.value=String(data.id);msg.textContent='Suggested available ID · You may change it';
          const s=states.get(c.form);if(s&&initial&&!s.dirty){s.initial=signature(s.form);}else if(s)persist(s);
       }catch{if(token===st.seq)msg.textContent='Suggestion unavailable. Enter an unused ID; it will be checked on save.';}
       finally{b.disabled=false;}
    }
    b.onclick=()=>suggest(false);
    // Dashboard duplication controls are initialized on opening the details.
    const detail=c.closest('details');if(detail&&!detail.open){detail.addEventListener('toggle',()=>{if(detail.open&&!st.touched&&!st.seq)suggest(true);});}
    else if(!states.get(c.form)?.recoveryPending)suggest(true);
 }
 function boot(){
    document.querySelectorAll('main form[method=post]').forEach(setupForm);
    document.querySelectorAll('[data-cs-id]').forEach(setupId);
    document.addEventListener('submit',e=>{const s=states.get(e.target);if(s)void submit(s,e);});
    // Detect edits made by maps and dynamic lists even when they set inputs
    // programmatically instead of dispatching input events.
    setInterval(()=>{for(const s of states.values())if(!s.saved)persist(s);},1500);
    document.addEventListener('visibilitychange',()=>{if(document.hidden)for(const s of states.values())persist(s);});
    window.addEventListener('beforeunload',e=>{let dirty=false;for(const s of states.values()){if(s.saved)continue;persist(s);if(s.busy||s.dirty||signature(s.form)!==s.initial)dirty=true;}if(dirty){e.preventDefault();e.returnValue='';}});
    // A deliberate Cancel/discard link clears only its associated draft recovery.
    document.addEventListener('click',e=>{const link=e.target.closest('a');if(!link||!/^cancel$/i.test(link.textContent.trim()))return;const s=states.get(link.closest('form'));if(!s||s.busy)return;if(s.dirty||s.recoveryPending||signature(s.form)!==s.initial){if(!window.confirm('Discard unsaved changes in this editor?')){e.preventDefault();return;}remove(s.key);s.saved=true;}});
    // Expired recoveries are removed without touching other applications.
    try{for(let i=localStorage.length-1;i>=0;i--){const key=localStorage.key(i);if(key?.startsWith(prefix))read(key);}}catch{}
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
