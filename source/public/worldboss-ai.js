/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see NOTICE. */
(() => {
 for(const editor of document.querySelectorAll('.cs-ai-editor')){
 if(editor.dataset.ready)continue;editor.dataset.ready='1';
 const $=role=>editor.querySelector('[data-role="'+role+'"]'),list=$('list'),status=$('status'),results=$('results');
 let seq=0,request;const preview=$('spell-preview'),lookup=globalThis.CsSpellPreview;
 function showSelected(){if(preview)preview.replaceChildren();const id=results.value;if(!preview||!lookup||!id)return;lookup.load(id).then(v=>{if(results.value===id)lookup.render(preview,id,v.details,v.override);});}
 results.onchange=showSelected;
 function add(v={}){
  if(list.childElementCount>=20){status.textContent='Maximum 20 abilities.';return;}
  const key='abilities['+(seq++)+']',row=document.createElement('div'),kind=v.kind||'spell';
  row.className='wb-ability-row';
  const field=(name,html)=>html.replace('DATA','data-field="'+name+'"');
  const number=(name,min,max)=>field(name,'<input type="number" min="'+min+'" max="'+max+'" required DATA>');
  const select=(name,opts)=>field(name,'<select DATA>'+opts.map(([value,label])=>'<option value="'+value+'">'+label+'</option>').join('')+'</select>');
  row.innerHTML='<h4 class="wb-ability-name"></h4><input type="hidden" data-field="kind"><div class="grid">'+
   (kind==='spell'?'<label>Spell ID'+number('spell',1,2147483647)+'</label><label>Cast mode'+select('cast',[['normal','Normal cast'],['triggered','Triggered (instant / no cost)']])+'</label>':
    kind==='summon'?'<label>Creature entry ID'+number('entry',1,899999)+'</label><label>Despawn after (seconds)'+number('lifetime',5,120)+'</label>':
    '<label>Dialogue<input data-field="text" maxlength="240" required></label><label>Channel'+select('channel',[['yell','Yell'],['say','Say']])+'</label>')+
   '<label>Trigger'+select('trigger',[...(kind==='summon'?[]:[['timer','Repeat during combat']]),['aggro','On entering combat'],['health','At or below health % (once)']])+'</label>'+
   '<label>Chance (%)'+number('chance',1,100)+'</label>'+
   (kind==='talk'?'':'<label>Target'+select('target',[['victim','Current enemy'],['random','Random enemy on threat list'],...(kind==='spell'?[['self','Self / spell area']]:[])])+'</label>')+
   '<label data-mode="timer">First action (seconds)'+number('initial',0,3600)+'</label><label data-mode="timer">Cooldown (seconds)'+number('repeat',kind==='talk'?10:1,3600)+'</label><label data-mode="health">Creature health %'+number('health',1,99)+'</label></div><button type="button">Remove ability</button>';
  const defaults={kind,spell:'',entry:'',lifetime:30,text:'',channel:'yell',trigger:kind==='summon'?'aggro':'timer',target:'victim',cast:'normal',chance:100,initial:5,repeat:15,health:50,...v};
  for(const f of row.querySelectorAll('[data-field]')){f.name=key+'['+f.dataset.field+']';f.value=defaults[f.dataset.field];}
  const title=row.querySelector('h4');title.textContent=kind==='spell'?(v.label||'Spell '+(v.spell||'ID')):kind==='summon'?'Summon creature':'Combat dialogue';
  const spell=row.querySelector('[data-field="spell"]');if(spell){
   const panel=document.createElement('div');row.insertBefore(panel,row.querySelector('.grid'));
   const refresh=()=>{const id=spell.value;panel.replaceChildren();if(!lookup||!id)return;lookup.load(id).then(data=>{if(spell.value!==id||!row.isConnected)return;lookup.render(panel,id,data.details,data.override);if(data.details?.name)title.textContent=data.details.name+' (#'+id+')';});};
   spell.oninput=()=>{title.textContent='Spell '+spell.value;panel.replaceChildren();};spell.onchange=refresh;
   if(spell.value)Promise.resolve().then(refresh);
  }
  const trigger=row.querySelector('[data-field="trigger"]'),update=()=>{for(const label of row.querySelectorAll('[data-mode]')){label.hidden=label.dataset.mode!==trigger.value;label.querySelector('input').disabled=label.hidden;}};
  trigger.onchange=update;update();row.querySelector('button').onclick=()=>row.remove();list.append(row);return row;
 }
 for(const v of JSON.parse($('data').textContent))add(v);
 $('present').value='1';
 $('manual').onclick=()=>add()?.querySelector('input:not([type=hidden])').focus();
 $('summon').onclick=()=>add({kind:'summon'})?.querySelector('input:not([type=hidden])').focus();
 $('talk').onclick=()=>add({kind:'talk'})?.querySelector('input:not([type=hidden])').focus();
 $('add').onclick=()=>{if(results.value)add({spell:Number(results.value),label:results.selectedOptions[0].textContent});};
 $('find').onclick=async()=>{
  const term=$('query').value.trim();if(!term){status.textContent='Enter a spell name or ID.';return;}
  if(preview)preview.replaceChildren();request?.abort();request=new AbortController();const active=request;status.textContent='Searching…';results.replaceChildren(new Option('Searching…',''));
  try{const r=await fetch('?wbspellsearch='+encodeURIComponent(term),{signal:active.signal});if(!r.ok)throw Error('Spell lookup failed');const data=await r.json();if(active!==request)return;results.replaceChildren(new Option('Select spell',''));for(const s of data){lookup?.remember(s);results.add(new Option(s.name+' (#'+s.id+')',s.id));}status.textContent=data.length?data.length+' results; select a spell.':'No matches.';}catch(e){if(e.name!=='AbortError'){results.replaceChildren(new Option('No results',''));status.textContent=e.message;}}
 };
 $('query').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();$('find').click();}};
 }
})();
