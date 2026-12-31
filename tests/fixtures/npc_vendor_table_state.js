/* Mock DOM regression fixture for the actual vendor editor script. */
const assert=require('node:assert/strict');
class Element {
 constructor(tag){this.tag=tag;this.children=[];this.dataset={};this.attrs={};this.textContent='';this.value='';this.disabled=false;this.checked=false;this.scrollTop=0;this.scrollLeft=0;}
 append(...nodes){for(const n of nodes){n.parent=this;this.children.push(n);}}
 replaceChildren(...nodes){this.children=[];this.append(...nodes);}
 setAttribute(k,v){this.attrs[k]=String(v);}
 focus(){}
 matches(s){
  if(s==='[data-npc-panel]')return 'npcPanel' in this.dataset;
  if(s==='[data-npc-role-editor]')return 'npcRoleEditor' in this.dataset;
  if(s.startsWith('[data-npc="'))return this.dataset.npc===s.slice(11,-2);
  if(s==='input[type=checkbox]:not(:disabled)')return this.tag==='input'&&this.type==='checkbox'&&!this.disabled;
  return s===this.tag;
 }
 closest(s){for(let e=this;e;e=e.parent)if(s.split(',').some(x=>e.matches(x)))return e;return null;}
 querySelectorAll(s){
  if(s.includes(','))return this.walk().filter(x=>s.split(',').some(t=>x.matches(t)));
  const parts=s.split(' ');
  return this.walk().filter(x=>x.matches(parts.at(-1))&&(parts.length===1||x.parent?.closest(parts[0])));
 }
 querySelector(s){return this.querySelectorAll(s)[0]||null;}
 walk(){return this.children.flatMap(c=>[c,...c.walk()]);}
 click(){if(this.disabled)return;if(this.tag==='input'&&this.type==='checkbox'){this.checked=!this.checked;this.onchange?.();}return this.onclick?.({target:this});}
}
const form=new Element('form'),root=new Element('section');form.append(root);root.dataset.npcRoleEditor='';
const controls={};
const make=(name,tag,parent=root)=>{const e=new Element(tag);e.dataset.npc=name;controls[name]=e;parent.append(e);return e;};
const role=make('role','select');role.value='vendor';make('explanation','p');
const vendor=new Element('div');vendor.dataset.npcPanel='vendor';root.append(vendor);
for(const [name,tag] of Object.entries({'search':'input','category':'select','level':'input','limit':'input','all':'input','pagination':'div','prev':'button','next':'button','page-status':'span','find':'button','results':'div','result-count':'span','search-status':'p','result-selected':'span','add':'button','addall':'button','stock':'div','stock-fields':'div','stock-filter':'input','count':'strong','stock-selected':'span','remove':'button','clear':'button','status':'p'}))make(name,tag,vendor);
controls.category.value='all';controls.level.value='0';controls.limit.value='150';
const repair=new Element('input');repair.name='npc_role[repair]';vendor.append(repair);
const trainer=new Element('div');trainer.dataset.npcPanel='trainer';root.append(trainer);trainer.append(new Element('select'));
const publicPanel=new Element('div');publicPanel.dataset.npcPanel='public';root.append(publicPanel);
const confirm=new Element('input');publicPanel.append(confirm);form.elements={npc_public_confirm:confirm};
const original=[...Array(12)].map((_,i)=>({entry:200-i,name:'Item '+String(20-i),displayid:10+i,Quality:i%8,RequiredLevel:60-i,BuyPrice:i===0?105203:i*1000}));
make('initial','script').textContent=JSON.stringify(original);
const document={querySelectorAll:s=>form.querySelectorAll(s),createElement:t=>new Element(t)};
global.document=document;
let data=[];let allowClear=false;
global.window={confirm:()=>allowClear};
const requests=[];global.fetch=async url=>{const q=new URLSearchParams(String(url).slice(1));requests.push(q);const offset=+q.get('offset'),target=Math.min(data.length,q.get('limit')==='all'?data.length:+q.get('limit'));const items=data.slice(offset,Math.min(offset+500,target));return {ok:true,json:async()=>({items,total:data.length,target,offset,has_more:offset+items.length<target})};};
const preferences=new Map();global.localStorage={getItem:k=>preferences.get(k),setItem:(k,v)=>preferences.set(k,v)};
require('../../source/public/npc-services.js');
const $=k=>controls[k];
const rows=k=>$(k).querySelectorAll('tbody tr').filter(x=>x.dataset.entry);
const ids=k=>rows(k).map(x=>x.dataset.entry);
const check=k=>rows(k).map(x=>x.querySelector('input'));
const posted=()=>$('stock-fields').children.filter(x=>!x.disabled).map(x=>x.value);
const originalIds=original.map(x=>String(x.entry));
const head=k=>$(k).querySelector('thead input');
(async()=>{
 assert.deepEqual(ids('stock'),originalIds);
 assert.deepEqual(posted(),originalIds);
 assert.equal($('count').textContent,'12 / 150');
 assert.equal(rows('stock')[0].children[5].textContent,'10g 52s 3c');
 assert.equal(rows('stock')[0].children[1].children[0].src,'?ic_icon=10');
 assert.equal(rows('stock')[0].children[2].className,'cs-vendor-item-name cs-quality-0');
 assert.equal($('remove').disabled,true);
 // Sort numerically without changing the persisted order.
 $('stock').querySelectorAll('thead button')[1].click();
 assert.deepEqual(ids('stock'),[...originalIds].reverse());
 assert.deepEqual(posted(),originalIds);
 check('stock')[0].click();assert.equal(head('stock').indeterminate,true);assert.equal($('stock-selected').textContent,'1 selected');
 // New filter clears hidden selections; selecting all affects only filtered rows.
 $('stock-filter').value='200';$('stock-filter').oninput();assert.deepEqual(ids('stock'),['200']);
 assert.equal($('stock-selected').textContent,'0 selected');assert.deepEqual(posted(),originalIds);
 head('stock').click();assert.equal($('stock-selected').textContent,'1 selected');
 $('remove').click();assert.deepEqual(posted(),originalIds.slice(1));
 $('stock-filter').value='';$('stock-filter').oninput();assert.equal(rows('stock').length,11);
 // Click a data row itself to select, then deselect by checkbox.
 const row=rows('stock')[0];row.onclick({target:row.children[2]});
 assert.equal($('stock-selected').textContent,'1 selected');row.querySelector('input').click();
 assert.equal($('stock-selected').textContent,'0 selected');
 // Search results already in inventory cannot be selected or added again.
 data=[original[1],{entry:300,name:'<literal item>',displayid:99,Quality:4,RequiredLevel:80,BuyPrice:0},{entry:301,name:'Second',RequiredLevel:70,BuyPrice:15000}];
 $('search').value='test';await $('find').click();
 assert.equal(rows('results').length,3);
 assert.equal(rows('results').find(r=>r.dataset.entry==='199').querySelector('input').disabled,true);
 assert.equal(rows('results').find(r=>r.dataset.entry==='300').children[2].textContent,'<literal item>');
 head('results').click();assert.equal($('result-selected').textContent,'2 selected');
 $('add').click();assert.deepEqual(posted(),[...originalIds.slice(1),'300','301']);
 assert.equal($('addall').disabled,true);
 // Cap is enforced even when adding all, and the user's existing slots are preserved.
 data=[...Array(150)].map((_,i)=>({entry:1000+i,name:'Bulk '+i,BuyPrice:i}));
 await $('find').click();$('addall').click();assert.equal(posted().length,13);allowClear=true;$('addall').click();allowClear=false;assert.equal(posted().length,150);
 assert.deepEqual(posted().slice(0,13),[...originalIds.slice(1),'300','301']);
 assert.match($('status').textContent,/not added: inventory limit reached/);
 // Role changes must not submit hidden vendor IDs, nor erase them from the editor.
 role.value='trainer';role.onchange();assert.deepEqual(posted(),[]);assert.equal(vendor.hidden,true);
 role.value='vendor';role.onchange();assert.equal(posted().length,150);
 // A filtered Clear Inventory requires explicit confirmation and clears all rows, not just visible ones.
 $('stock-filter').value='1000';$('stock-filter').oninput();assert.equal(rows('stock').length,1);
 $('clear').click();assert.equal(posted().length,150);allowClear=true;$('clear').click();assert.deepEqual(posted(),[]);
 assert.equal($('count').textContent,'0 / 150');assert.equal($('clear').disabled,true);
 // User-defined limits and all results are independent of the 150 slot stock cap.
 data=[...Array(622)].map((_,i)=>({entry:1000+i,name:'Bulk '+String(i).padStart(4,'0'),displayid:99}));
 $('limit').value='322';$('limit').onchange();await $('find').click();
 assert.equal($('result-count').textContent,'322 / 622 matching');
 assert.equal(rows('results').length,150);head('results').click();assert.equal($('result-selected').textContent,'322 selected');
 $('next').click();assert.equal(rows('results').length,150);assert.equal(head('results').checked,true);
 check('results')[0].click();assert.equal($('result-selected').textContent,'321 selected');
 $('next').click();assert.equal(rows('results').length,22);
 assert.equal(rows('results')[0].children[1].children[0].dataset.csItem,'1300');
 assert.equal(JSON.parse(preferences.get('cs.vendor.search.v1')).limit,322);
 $('all').checked=true;$('all').onchange();assert.equal($('limit').disabled,true);
 await $('find').click();assert.equal($('result-count').textContent,'622 / 622 matching');assert.equal(requests.at(-1).get('offset'),'500');
 assert.equal(requests.at(-1).get('limit'),'all');assert.equal(rows('results').length,150);assert.equal(posted().length,0);
 $('addall').click();assert.equal(posted().length,150);assert.match($('status').textContent,/472 not added/);
 
 console.log('Vendor table: sorted display, stock ordering, filtered select-all, row selection, multi-add/remove, deduplication, limit, role switch and confirmed clear passed.');
})().catch(e=>{console.error(e);process.exit(1);});
