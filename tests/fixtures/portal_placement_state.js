// Exercise the actual portal editor JS with a small DOM and synthetic realm data.
const assert=require('node:assert/strict');
require('../../source/public/gps-placement.js');
const catalog={maps:{0:'Eastern Kingdoms',1:'Kalimdor',530:'Outland',571:'Northrend'},areas:{12:{name:'Elwynn Forest',map:0,parent:0},87:{name:'Goldshire',map:0,parent:12},40:{name:'Westfall',map:0,parent:0},14:{name:'Durotar',map:1,parent:0},876:{name:'GM Island',map:1,parent:0}},imagery:{12:{map_id:0,x1:-9000,x2:-9600,y1:600,y2:0},14:{map_id:1,x1:100,x2:-500,y1:-3800,y2:-4400}}};
class Element{
 constructor(tag='div'){this.tag=tag;this.children=[];this.events={};this.attrs={};this.dataset={};this.value='';this.textContent='';this.checked=false;this.disabled=false;this.hidden=false;this.validity='';const c=new Set();this.classList={add:x=>c.add(x),remove:x=>c.delete(x),contains:x=>c.has(x),toggle:(x,on)=>on?c.add(x):c.delete(x)};}
 append(...nodes){for(const n of nodes){this.children.push(n);n.parent=this;}}
 replaceChildren(...nodes){this.children=[];this.append(...nodes);}
 add(n){this.append(n);}
 matches(s){return this.tag===s||Object.hasOwn(this.attrs,s)||s==='[data-cp-point]'&&Object.hasOwn(this.dataset,'cpPoint');}
 walk(){return this.children.flatMap(e=>[e,...e.walk()]);}
 querySelectorAll(s){return this.walk().filter(e=>s.split(',').some(t=>e.matches(t)));}
 querySelector(s){return this.querySelectorAll(s)[0]||null;}
 contains(e){return this===e||this.walk().includes(e);}
 setAttribute(k,v){this.attrs[k]=String(v);}
 removeAttribute(k){delete this.attrs[k];}
 toggleAttribute(k,on){if(k==='hidden')this.hidden=on;if(on)this.attrs[k]='';else delete this.attrs[k];}
 setCustomValidity(v){this.validity=v;}
 addEventListener(name,fn){(this.events[name]??=[]).push(fn);}
 async fire(name,e={}){await Promise.all((this.events[name]??[]).map(f=>f({target:this,preventDefault(){},...e})));}
 getScreenCTM(){return {a:1,b:0,inverse(){return this;}};}
 setPointerCapture(){}
}
const form=new Element('form'),doc=new Element('document'),body=new Element('body'),els=form.elements={},panels={};
function control(parent,name,tag='input',selector=null,v=''){const e=new Element(tag);e.value=v;if(selector)e.attrs[selector]='';if(name)els[name]=e;parent.append(e);return e;}
for(const k of ['return','custom_arrival_to','custom_arrival_from','gps_confirm'])control(form,k);
control(form,'activation','select',null,'click');control(form,'radius','select',null,'1');control(form,'automatic_arrivals');control(form,'portal_disabled');control(form,'portal_name','input',null,'Test');
for(const a of ['landing-tools','auto-status','recalculate','conflicts'])control(form,null,'div','[data-cp-'+a+']');
control(form,null,'details','.cp-arrivals');
for(const k of ['arrival_to','arrival_from'])for(const a of ['review','distance','local','recalc-one'])control(form,null,a==='local'?'svg':'div','[data-cp-'+a+'="'+k+'"]');
catalog.landing_clearances={1:6,2:7,3:8};catalog.other_portals=[];
const ret=control(form,null,'div','[data-cp-return-arrival]');
for(const k of ['from','to','arrival_to','arrival_from']){
 const p=new Element('section');p.dataset.cpPoint=k;p.hidden=k.startsWith('arrival');panels[k]=p;(k==='arrival_from'?ret:form).append(p);
 const pref=k+'_';
 for(const a of ['map','zone','area','mode'])control(p,pref+a,'select',a==='mode'?'[data-cp-mode]':null,a==='mode'?'map':'');
 for(const a of ['x','y','z','orientation','u','v'])control(p,pref+a,'input',null,a==='orientation'?'0':'');
 for(const [a,t] of Object.entries({'zone-search':'input','gps-box':'div','gps':'textarea','parse':'button','status':'p','map-help':'p','degrees':'input','rotate':'input','reference-status':'p','references':'input'}))control(p,null,t,'[data-cp-'+a+']');
 const frame=control(p,null,'div','[data-cp-map-frame]');
 for(const a of ['zoom="in"','zoom="out"','reset','center','expand'])control(frame,null,'button','[data-cp-'+a+']');
 for(const a of ['scale','cursor'])control(frame,null,'p','[data-cp-'+a+']');
 const canvas=control(frame,null,'svg','[data-cp-canvas]');
 control(canvas,null,'image','[data-cp-image]');control(canvas,null,'g','[data-cp-reference-layer]');control(canvas,null,'g','[data-cp-travel-layer]');control(canvas,null,'g','[data-cp-pin]');
 if(p.hidden)for(const e of p.querySelectorAll('input,select,textarea,button'))e.disabled=true;
}
const data=new Element('script');data.textContent=JSON.stringify(catalog);
doc.body=body;body.append(form);doc.append(body);
doc.getElementById=id=>id==='cp-editor'?form:id==='cp-catalog'?data:null;
doc.createElementNS=(_,tag)=>new Element(tag);
global.document=doc;global.Option=class extends Element{constructor(text,value){super('option');this.textContent=text;this.value=String(value);}};
global.DOMPoint=class{constructor(x,y){this.x=x;this.y=y;}matrixTransform(){return this;}};
let requests=[];
global.fetch=url=>new Promise(resolve=>requests.push({url:new URL(url,'http://studio.test'),resolve}));
const math=require('../../source/public/portal-studio.js');const $=(k,s)=>panels[k].querySelector('[data-cp-'+s+']');
const field=(k,a)=>els[k+'_'+a];
async function set(k,a,v,event='change'){field(k,a).value=String(v);await field(k,a).fire(event);}
async function click(k,x,y){const c=$(k,'canvas');await c.fire('pointerdown',{button:0,pointerId:1,clientX:x,clientY:y});await c.fire('pointerup',{pointerId:1,clientX:x,clientY:y});}
const wait=()=>new Promise(r=>setImmediate(r));
const reply=(r,p,ok=true)=>r.resolve({ok,json:async()=>p});
const timer=setTimeout(()=>{console.error('Portal state fixture timed out');process.exit(1);},5000);
(async()=>{
 assert.equal(math.belongs(catalog.areas,87,12,0),true);assert.equal(math.belongs(catalog.areas,87,14,1),false);
 for(const z of Object.values(catalog.imagery)){const p={x:(z.x1+z.x2)/2,y:(z.y1+z.y2)/2};assert.deepEqual(math.world(z,math.project(z,p)),p);}
 assert.ok(Math.abs(math.facing(catalog.imagery[12],0))<1e-7);assert.equal(math.viewBox(-900,-900,5).w,1002/32);
 await set('from','map',0);
 assert.deepEqual(field('from','zone').children.map(e=>e.value),['','12','40']);
 $('from','zone-search').value='gold';await $('from','zone-search').fire('input');assert.deepEqual(field('from','zone').children.map(e=>e.value),['','87']);
 $('from','zone-search').value='';await $('from','zone-search').fire('input');
 await set('from','zone',12);assert.equal(field('from','area').value,'12');assert.equal($('from','map-frame').hidden,false);
 await set('to','map',1);await set('to','zone',14);
 assert.equal(field('from','zone').value,'12');assert.equal(field('to','zone').value,'14');
 await click('from',501,334);assert.match(requests[0].url.search,/placement_api=point/);assert.equal(field('from','x').validity,'Wait for the terrain lookup.');
 reply(requests.shift(),{map:0,zone:12,area:87,x:-9300,y:300,z:61.2345});await wait();
 assert.equal(field('from','z').value,'61.2345');assert.equal(field('from','u').value,'0.5');assert.equal(field('from','area').value,'87');assert.equal(field('from','x').validity,'');
 // Old async result must not replace GPS, manual edits or a subsequent map click.
 await click('from',550,350);const old=requests.shift();
 await set('from','mode','gps');$('from','gps').value='Map: 0 Zone: 12 Area: 87 X: -9320.13 Y: 299.45 Z: 44.123456 Orientation: 1.5707963267948966';
 await $('from','parse').fire('click');reply(old,{map:0,zone:12,area:12,x:-1,y:1,z:999});await wait();
 assert.equal(field('from','z').value,'44.123456');assert.equal(field('from','u').value,'');
 await set('from','z',42.98765,'input');assert.equal(field('from','z').value,'42.98765');assert.equal(field('from','mode').value,'manual');
 $('from','degrees').value='180';await $('from','degrees').fire('input');assert.equal(Number(field('from','orientation').value),Math.PI);
 await $('from','zoom="in"').fire('click');assert.equal($('from','scale').textContent,'150%');
 await $('from','expand').fire('click');assert.equal($('from','map-frame').classList.contains('cp-expanded'),true);await doc.fire('keydown',{key:'Escape'});assert.equal($('from','map-frame').classList.contains('cp-expanded'),false);
 $('from','references').checked=true;const ref=$('from','references').fire('change');reply(requests.shift(),[{kind:'quest',x:-9300,y:300},{kind:'friendly',x:-9300,y:300}]);await ref;assert.equal($('from','reference-layer').children.length,1);
 await click('to',501,334);reply(requests.shift(),{error:'Terrain rejected'},false);await wait();assert.equal(field('to','x').value,'');assert.match($('to','status').textContent,/Terrain rejected/);
 await click('to',501,334);reply(requests.shift(),{map:1,zone:14,area:14,x:-200,y:-4100,z:36.1});await wait();assert.equal(field('to','x').value,'-200');
 const cv=$('to','canvas'),pin=$('to','pin');await cv.fire('pointerdown',{button:0,pointerId:7,clientX:501,clientY:334,target:pin});
 await cv.fire('pointermove',{pointerId:7,clientX:520,clientY:350});await cv.fire('pointerup',{pointerId:7,clientX:520,clientY:350});
 const drag=requests.shift();assert.equal(Number(drag.url.searchParams.get('u')),520/1002);
 reply(drag,{map:1,zone:14,area:14,x:-214,y:-4110,z:36.1});await wait();assert.equal(field('to','x').value,'-214');
 els.custom_arrival_to.checked=true;await els.custom_arrival_to.fire('change');assert.equal(field('arrival_to','z').value,'36.1');assert.equal(field('arrival_to','mode').value,'manual');assert.equal(panels.arrival_to.hidden,false);
 await set('arrival_to','z',25.123,'input');assert.equal(field('to','z').value,'36.1');
 els.return.checked=true;await els.return.fire('change');els.custom_arrival_from.checked=true;await els.custom_arrival_from.fire('change');assert.equal(field('arrival_from','z').value,'42.98765');
 els.return.checked=false;await els.return.fire('change');assert.equal(field('arrival_from','z').disabled,true);assert.equal(els.custom_arrival_from.disabled,true);
 els.custom_arrival_to.checked=false;await els.custom_arrival_to.fire('change');assert.equal(field('arrival_to','x').disabled,true);
 assert.equal(els.gps_confirm.checked,false);
 // Exact endpoints: automatic offsets preserve standing Z, and changing
 // facing changes the associated landing. Manual overrides remain fixed.
 await set('to','mode','manual');els.return.checked=true;await els.return.fire('change');
 els.automatic_arrivals.checked=true;els.activation.value='walk';await els.activation.fire('change');
 const point=k=>Object.fromEntries(['map','zone','area','x','y','z','orientation'].map(a=>[a,Number(field(k,a).value)]));
 assert.equal(els.custom_arrival_to.checked,true);assert.equal(els.custom_arrival_from.checked,true);
 assert.ok(Math.abs(math.dist(point('to'),point('arrival_to'))-8)<1e-8);
 assert.ok(Math.abs(math.dist(point('from'),point('arrival_from'))-8)<1e-8);
 assert.equal(point('arrival_from').z,point('from').z);assert.equal(point('arrival_to').z,point('to').z);
 assert.match(form.querySelector('[data-cp-distance="arrival_to"]').textContent,/8.00 yd.*minimum 6 yd.*OK/);
 assert.ok(form.querySelector('[data-cp-local="arrival_to"]').children.length>0);
 assert.ok($('to','travel-layer').children.length>0);
 await set('to','orientation',Math.PI/2,'input');assert.ok(Math.abs(point('arrival_to').y-point('to').y-8)<1e-8);
 await set('arrival_to','x',point('to').x+12,'input');assert.equal(els.automatic_arrivals.checked,false);
 const manuallySet=point('arrival_to');
 els.radius.value='3';await els.radius.fire('change');assert.deepEqual(point('arrival_to'),manuallySet);
 await form.querySelector('[data-cp-recalc-one="arrival_from"]').fire('click');assert.deepEqual(point('arrival_to'),manuallySet);assert.ok(Math.abs(math.dist(point('from'),point('arrival_from'))-10)<1e-8);
 await form.querySelector('[data-cp-recalculate]').fire('click');assert.ok(Math.abs(math.dist(point('to'),point('arrival_to'))-10)<1e-8);
 // Manual violation explains the correct direction and actual distance.
 await set('arrival_from','x',point('from').x,'input');await set('arrival_from','y',point('from').y,'input');
 assert.match(form.querySelector('[data-cp-conflicts]').children.map(p=>p.textContent).join(' '),/return landing.*0.00 yd; minimum 8 yd/i);
 // Automatic outdoor positioning samples height rather than copying Z.
 $('from','references').checked=false;await $('from','references').fire('change');
 await set('to','mode','map');
 await form.querySelector('[data-cp-recalculate]').fire('click');
 const terrain=requests.shift();assert.ok(terrain);assert.equal(field('arrival_to','x').validity,'Wait for the terrain lookup.');
 const xy=math.world(catalog.imagery[14],{x:Number(terrain.url.searchParams.get('u'))*1002,y:Number(terrain.url.searchParams.get('v'))*668});
 reply(terrain,{map:1,zone:14,area:14,...xy,z:37.25});await wait();assert.equal(point('arrival_to').z,37.25);assert.equal(field('arrival_to','mode').value,'map');
 // Stale automatic terrain responses cannot replace an edited manual landing.
 await form.querySelector('[data-cp-recalculate]').fire('click');const stale=requests.shift();
 await set('arrival_to','x',-225,'input');await set('arrival_to','y',-4110,'input');await set('arrival_to','z',33,'input');
 reply(stale,{map:1,zone:14,area:14,x:-230,y:-4120,z:99});await wait();assert.equal(point('arrival_to').z,33);
 assert.equal(els.automatic_arrivals.checked,false);
 // Geometry-only candidate turns away from a nearby managed entrance.
 const a={map:0,zone:12,area:12,x:0,y:0,z:10,orientation:0},b={...a,x:100};
 const entrance={...a,x:8};const pp=math.landingCandidate(a,b,[{entrance:a,walk:true,radius:1},{entrance,walk:true,radius:1}],1,catalog.landing_clearances);
 assert.ok(pp&&math.dist(pp,entrance,true)>=6&&math.dist(pp,a,true)>=6);
 const bad={entrance:a,landing:a,walk:true,radius:1,current:false,entrance_label:'Other entrance',landing_label:'Other landing'};
 const distant={...bad,entrance:b,landing:{...b,x:120},current:true};
 assert.deepEqual(math.travelIssues([bad,distant],catalog.landing_clearances),[]);
 assert.ok(math.travelIssues([bad,{...bad,current:true}],catalog.landing_clearances).length>0);
 clearTimeout(timer);console.log('Automatic landing, manual overrides, live conflicts, terrain verification and stale calculation tests passed.');
 console.log('Portal editor: independent maps, search, terrain, stale responses, exact GPS/manual, facing, zoom/expand, reference markers, optional arrivals, disabled controls passed.');
})().catch(e=>{console.error(e);process.exit(1);});
