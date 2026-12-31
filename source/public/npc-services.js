/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(()=> {
for(const root of document.querySelectorAll('[data-npc-role-editor]')){
 if(root.dataset.ready)continue;root.dataset.ready='1';
 const $=k=>root.querySelector('[data-npc="'+k+'"]'),role=$('role'),form=root.closest('form');
 const stock=new Map(),catalog=new Map();
 const selected={results:new Set(),stock:new Set()};
 // Sorting/filtering is presentation only: Map insertion order remains the native vendor slot order.
 const sort={results:{key:'name',dir:1},stock:{key:null,dir:1}};
 const columns=[['name','Item name'],['entry','Entry ID'],['RequiredLevel','Req. level'],['BuyPrice','Base price']];
 const MAX=150, PAGE=150, nameOrder=new Intl.Collator(undefined,{numeric:true,sensitivity:'base'});
 let page=0,total=0,target=0,loading=false,seq=0;
 const prefKey='cs.vendor.search.v1';
 const getLimit=()=>{const v=Number($('limit').value);return Number.isInteger(v)&&v>=1&&v<=16777215?v:null;};
 function remember(){try{localStorage.setItem(prefKey,JSON.stringify({limit:getLimit()??150,all:$('all').checked}));}catch{}}
 try{const p=JSON.parse(localStorage.getItem(prefKey)||'null');if(p&&Number.isInteger(p.limit)&&p.limit>=1&&p.limit<=16777215){$('limit').value=String(p.limit);$('all').checked=p.all===true;}}catch{}
 $('limit').onchange=remember;
 $('all').onchange=()=>{$('limit').disabled=!vendor()||$('all').checked;remember();};
 
 const el=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n;};
 const vendor=()=>role.value==='vendor';
 const formatPrice=value=>{
  if(value===undefined||value===null||value===''||!Number.isFinite(Number(value))||Number(value)<0)return '—';
  const p=Math.trunc(Number(value)),g=Math.floor(p/10000),s=Math.floor(p%10000/100),c=p%100;
  return [g?g.toLocaleString()+'g':'',s?s+'s':'',c||(!g&&!s)?c+'c':''].filter(Boolean).join(' ');
 };
 const matches=(v,term)=>!term||String(v.name??'').toLocaleLowerCase().includes(term)||String(v.entry).includes(term);
 function visible(kind){
  const term=kind==='stock'?$('stock-filter').value.trim().toLocaleLowerCase():'';
  const result=[...(kind==='stock'?stock:catalog)].filter(([,v])=>matches(v,term));
  const {key,dir}=sort[kind];
  if(key)result.sort((a,b)=>{
   const x=a[1][key],y=b[1][key],missing=v=>v===null||v===undefined||v==='';
   if(missing(x)||missing(y))return missing(x)===missing(y)?0:missing(x)?1:-1;
   const cmp=key==='name'?nameOrder.compare(String(x),String(y)):Number(x)-Number(y);
   return dir*(cmp||Number(a[0])-Number(b[0]));
  });
  return result;
 }
 function selectable(kind,id){return vendor()&&(kind==='stock'||!stock.has(id));}
 function syncSelection(kind,table,valid){
  const checks=[...table.querySelectorAll('tbody input[type=checkbox]:not(:disabled)')],set=selected[kind];
  for(const c of checks){c.checked=set.has(c.value);c.closest('tr').dataset.selected=String(c.checked);}
  const head=table.querySelector('thead input');
  head.disabled=!valid.size||(kind==='results'&&loading);head.checked=!!valid.size&&set.size===valid.size;head.indeterminate=!head.checked&&set.size>0;
  $('result-selected').textContent=selected.results.size+' selected';
  $('stock-selected').textContent=selected.stock.size+' selected';
  $('add').disabled=!vendor()||loading||!selected.results.size||stock.size>=MAX;
  $('addall').disabled=!vendor()||loading||stock.size>=MAX||![...catalog.keys()].some(id=>!stock.has(id));
  $('remove').disabled=!vendor()||!selected.stock.size;
  $('clear').disabled=!vendor()||!stock.size;
 }
 function renderTable(kind){
  const container=$(kind),top=container.scrollTop,left=container.scrollLeft;
  const allRows=visible(kind),valid=new Set(allRows.filter(([id])=>selectable(kind,id)).map(([id])=>id)),set=selected[kind];
  for(const id of set)if(!valid.has(id))set.delete(id);
  let rows=allRows;
  if(kind==='results'){
   page=Math.min(page,Math.max(0,Math.ceil(allRows.length/PAGE)-1));
   rows=allRows.slice(page*PAGE,(page+1)*PAGE);
   $('pagination').hidden=allRows.length<=PAGE;
   $('page-status').textContent=(allRows.length?page*PAGE+1:0)+'–'+Math.min((page+1)*PAGE,allRows.length)+' of '+allRows.length;
   $('prev').disabled=loading||!vendor()||page===0;$('next').disabled=loading||!vendor()||(page+1)*PAGE>=allRows.length;
  }
  const table=el('table','cs-vendor-table');
  table.setAttribute('aria-label',kind==='stock'?'Vendor inventory':'Item search results');
  const thead=el('thead'),header=el('tr');table.append(thead);thead.append(header);
  const th=()=>{const node=el('th');node.scope='col';header.append(node);return node;};
  const selectAll=el('input');selectAll.type='checkbox';selectAll.setAttribute('aria-label',kind==='stock'?'Select all filtered inventory items':'Select all available search results');
  th().append(selectAll);selectAll.onchange=()=>{for(const id of valid)selectAll.checked?set.add(id):set.delete(id);syncSelection(kind,table,valid);};
  const iconHead=th();iconHead.textContent='Icon';
  for(const [key,label] of columns){
   const cell=th(),b=el('button',null,label+(sort[kind].key===key?(sort[kind].dir===1?' ↑':' ↓'):''));b.type='button';b.disabled=!vendor();
   if(sort[kind].key===key)cell.setAttribute('aria-sort',sort[kind].dir===1?'ascending':'descending');
   b.onclick=()=>{sort[kind]={key,dir:sort[kind].key===key?-sort[kind].dir:1};if(kind==='results')page=0;renderTable(kind);
    const buttons=container.querySelectorAll('thead button');buttons[columns.findIndex(c=>c[0]===key)]?.focus({preventScroll:true});};
   cell.append(b);
  }
  const tbody=el('tbody');table.append(tbody);
  if(!rows.length){
   const row=el('tr'),cell=el('td','cs-vendor-empty',kind==='stock'?(stock.size?'No matching inventory items.':'Inventory is empty.'):'No search results.');
   cell.colSpan=6;row.append(cell);tbody.append(row);
  }
  for(const [id,v] of rows){
   const row=el('tr');row.dataset.entry=id;row.dataset.selectable=String(valid.has(id));row.dataset.stocked=String(kind==='results'&&stock.has(id));
   const cell=(text,cls)=>{const node=el('td',cls,text);row.append(node);return node;};
   const check=el('input');check.type='checkbox';check.value=id;check.disabled=!valid.has(id);
   check.setAttribute('aria-label',(kind==='results'&&stock.has(id)?'Already stocked: ':'Select ')+(v.name??'item')+' #'+id);
   check.onchange=()=>{check.checked?set.add(id):set.delete(id);syncSelection(kind,table,valid);};
   cell().append(check);
   row.onclick=e=>{if(!check.disabled&&e.target!==check&&!e.target.closest('button,a,input,[data-cs-item]'))check.click();};
   const icon=cell();
   if(Number(v.displayid)>0){const img=el('img');img.src='?ic_icon='+encodeURIComponent(v.displayid);img.alt='Item details: '+(v.name??id);img.dataset.csItem=id;img.tabIndex=0;img.width=26;img.height=26;img.loading='lazy';img.onerror=()=>{img.remove();const fallback=el('span','cs-item-icon-fallback','—');fallback.dataset.csItem=id;fallback.tabIndex=0;fallback.setAttribute('aria-label','Item details: '+(v.name??id));icon.append(fallback);};icon.append(img);}
   else {const fallback=el('span','cs-item-icon-fallback','—');fallback.dataset.csItem=id;fallback.tabIndex=0;fallback.setAttribute('aria-label','Item details: '+(v.name??id));icon.append(fallback);}
   const quality=Number(v.Quality),name=String(v.name??'Missing item #'+id);
   const nameCell=cell(name+(kind==='results'&&stock.has(id)?' · In stock':''),'cs-vendor-item-name'+(Number.isInteger(quality)&&quality>=0&&quality<=7?' cs-quality-'+quality:''));
   nameCell.title=name+(kind==='results'&&stock.has(id)?' (already stocked)':'');
   cell(id);cell(v.RequiredLevel===undefined||v.RequiredLevel===null?'—':String(v.RequiredLevel));const price=cell(formatPrice(v.BuyPrice));price.title=v.BuyPrice===undefined?'Price unavailable':String(v.BuyPrice)+' copper';
   tbody.append(row);
  }
  container.replaceChildren(table);container.scrollTop=top;container.scrollLeft=left;
  syncSelection(kind,table,valid);
 }
 function render(){
  const fields=$('stock-fields');fields.replaceChildren();
  for(const [id] of stock){
   const hidden=el('input');hidden.type='hidden';hidden.name='npc_role[items][]';hidden.value=id;hidden.disabled=!vendor();fields.append(hidden);
  }
  $('count').textContent=stock.size+' / '+MAX;
  $('result-count').textContent=catalog.size+' / '+total+' matching';
  renderTable('results');renderTable('stock');
 }
 const update=(changed=false)=>{
  const r=role.value,non=r!=='combat',service=['vendor','trainer','banker'].includes(r);
  $('explanation').textContent=non?'Normal rank, friendly faction 35, non-attackable and stationary. No combat abilities, loot or gold drops.':'Configure combat attributes, abilities, drops and patrols as usual.';
  for(const p of root.querySelectorAll('[data-npc-panel]')){
   const show=p.dataset.npcPanel===r||(p.dataset.npcPanel==='public'&&service);
   p.hidden=!show;for(const c of p.querySelectorAll('input,select,button'))c.disabled=!show;
  }
  $('limit').disabled=!vendor()||$('all').checked;
  const confirm=form.elements.npc_public_confirm;if(confirm)confirm.required=service;
  if(changed&&non){
   for(const k of ['rank','faction','mingold','maxgold'])if(form.elements[k])form.elements[k].value=k==='faction'?'35':'0';
   if(form.elements.health)form.elements.health.value='1';if(form.elements.damage)form.elements.damage.value='1';
  }
  // Existing combat rows are not erased silently. The server requires explicitly removing them before role conversion.
  render();
 };
 for(const v of JSON.parse($('initial').textContent||'[]'))stock.set(String(v.entry),v);
 $('prev').onclick=()=>{page--; $('results').scrollTop=0;renderTable('results');};
 $('next').onclick=()=>{page++; $('results').scrollTop=0;renderTable('results');};
 $('find').onclick=async()=>{
  const limit=$('all').checked?'all':getLimit();
  if(limit===null){$('search-status').textContent='Enter a whole number from 1 to 16777215, or choose All.';$('limit').focus();return;}
  remember();
  const term=$('search').value.trim(),n=++seq;
  const params=new URLSearchParams({npc_vendor_search:term,category:$('category').value,required_level:$('level').value||'0',limit:String(limit)});
  catalog.clear();selected.results.clear();page=0;total=target=0;loading=true;render();
  $('search-status').textContent='Searching…';$('status').textContent='';
  try{
   let offset=0;
   while(true){
    params.set('offset',String(offset));
    const res=await fetch('?'+params,{cache:'no-store'});
    if(!res.ok)throw Error();const data=await res.json();if(n!==seq)return;
    if(!Array.isArray(data.items)||!Number.isInteger(data.total)||!Number.isInteger(data.target)||data.offset!==offset||data.items.length>500)throw Error();
    total=data.total;target=data.target;
    for(const entry of data.items)catalog.set(String(entry.entry),entry);
    $('result-count').textContent=catalog.size+' / '+total+' matching';
    if(offset===0)renderTable('results');
    $('search-status').textContent='Loading '+catalog.size+' of '+target+' results…';
    if(!data.has_more)break;
    if(!data.items.length)throw Error();offset+=data.items.length;
   }
   if(catalog.size!==target)throw Error();
   loading=false;
   $('search-status').textContent=catalog.size?(catalog.size<total?'Showing '+catalog.size+' of '+total+' matches. Increase the maximum or choose All.':'All '+catalog.size+' matching items loaded.')+' Select items to add.':'No matching items.';
   render();
  }catch{if(n===seq){loading=false;catalog.clear();selected.results.clear();total=target=0;render();$('search-status').textContent='Search failed or results changed while loading. Try again.';}}
 };
 $('limit').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();$('find').click();}};
 $('search').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();$('find').click();}};
 $('stock-filter').onkeydown=e=>{if(e.key==='Enter')e.preventDefault();};
 $('stock-filter').oninput=()=>{selected.stock.clear();$('stock').scrollTop=0;renderTable('stock');};
 function add(ids){
  if(!vendor()||loading)return;
  const available=ids.filter(id=>!stock.has(id)&&catalog.has(id)).length,room=MAX-stock.size;
  if(available>room&&!window.confirm('Only '+room+' of '+available+' selected items fit in this vendor. Add the first '+room+' in search order?'))return;
  let added=0,limited=0;
  for(const id of ids){if(stock.has(id)||!catalog.has(id))continue;if(stock.size>=MAX){limited++;continue;}stock.set(id,catalog.get(id));added++;}
  selected.results.clear();render();
  $('status').textContent=added+' item(s) added. '+stock.size+' / '+MAX+' stocked.'+(limited?' '+limited+' not added: inventory limit reached.':'');
 }
 $('add').onclick=()=>add([...catalog.keys()].filter(id=>selected.results.has(id)));
 $('addall').onclick=()=>add([...catalog.keys()]);
 $('remove').onclick=()=>{
  if(!vendor())return;
  const count=selected.stock.size;for(const id of selected.stock)stock.delete(id);selected.stock.clear();render();
  $('status').textContent=count+' item(s) removed from the draft. '+stock.size+' / '+MAX+' stocked.';
 };
 $('clear').onclick=()=>{
  if(!vendor()||!stock.size||!window.confirm('Clear all '+stock.size+' items from this vendor inventory draft, including any hidden by the filter?'))return;
  const count=stock.size;stock.clear();selected.stock.clear();render();$('status').textContent=count+' item(s) removed from the draft.';
 };
 role.onchange=()=>update(true);update();
}
})();
