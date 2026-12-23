/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse.
 * Minimal in-memory DOM contract for the action editor, without a browser binary.
 * The separate Playwright fixture covers actual rendered controls and map gestures.
 */
const assert=require('node:assert/strict');
const fs=require('node:fs'),vm=require('node:vm'),path=require('node:path');
const match=(el,selector)=>{
  const m=selector.match(/^([a-z]+)?(?:\.([\w-]+))?(?:\[([\w-]+)(?:="([^"]*)")?\])?$/);
  if(!m)throw Error('Unsupported selector: '+selector);
  return (!m[1]||el.tag===m[1])&&(!m[2]||el.className.split(/\s+/).includes(m[2]))&&(!m[3]||el.hasAttribute(m[3])&&(m[4]===undefined||el.getAttribute(m[3])===m[4]));
};
class El{
  constructor(tag='div',attrs={},value=''){
    this.tag=tag;this.attrs={...attrs};this.children=[];this.listeners={};this.value=value;this.textContent='';this.className=attrs.class||'';this.hidden=false;this.disabled=false;
    this.dataset=new Proxy({},{
      get:(_,k)=>this.attrs['data-'+k.replace(/[A-Z]/g,x=>'-'+x.toLowerCase())],
      set:(_,k,v)=>(this.attrs['data-'+k.replace(/[A-Z]/g,x=>'-'+x.toLowerCase())]=String(v),true)
    });
    this.classList={toggle:(k,on)=>{const t=new Set(this.className.split(/\s+/));on?t.add(k):t.delete(k);this.className=[...t].join(' ');},remove:(...ks)=>{this.className=this.className.split(/\s+/).filter(k=>!ks.includes(k)).join(' ');}};
  }
  set id(v){this.attrs.id=v}get id(){return this.attrs.id}
  get firstElementChild(){return this.children[0]}
  get previousElementSibling(){return this.parent?.children[this.parent.children.indexOf(this)-1]}
  get nextElementSibling(){return this.parent?.children[this.parent.children.indexOf(this)+1]}
  get options(){return this.children}
  get selectedOptions(){return this.children.filter(o=>o.value===this.value)}
  getAttribute(k){return this.attrs[k]??null}
  hasAttribute(k){return k in this.attrs}
  setAttribute(k,v){this.attrs[k]=String(v)}
  removeAttribute(k){delete this.attrs[k]}
  append(...els){for(const e of els){e.remove();e.parent=this;this.children.push(e);}}
  insertBefore(e,ref){e.remove();e.parent=this;this.children.splice(this.children.indexOf(ref),0,e)}
  before(e){this.parent.insertBefore(e,this)}
  after(e){if(this.nextElementSibling)this.parent.insertBefore(e,this.nextElementSibling);else this.parent.append(e)}
  remove(){if(this.parent){this.parent.children.splice(this.parent.children.indexOf(this),1);this.parent=null;}}
  replaceChildren(...els){for(const e of this.children)e.parent=null;this.children=[];this.append(...els)}
  cloneNode(deep){const e=new El(this.tag,this.attrs,this.value);e.textContent=this.textContent;e.className=this.className;if(deep)e.append(...this.children.map(c=>c.cloneNode(true)));return e}
  querySelectorAll(q){
    const result=[];const walk=e=>{for(const c of e.children){if(q.split(',').some(x=>{
      const parts=x.trim().split(/\s+/);return match(c,parts.at(-1))&&(parts.length===1||!!c.parent.closest(parts[0]));
    }))result.push(c);walk(c);}};walk(this);return result
  }
  querySelector(q){return this.querySelectorAll(q)[0]||null}
  closest(q){return match(this,q)?this:this.parent?.closest(q)||null}
  addEventListener(k,cb){(this.listeners[k]??=[]).push(cb)}
  dispatch(k,target=this){const e={target,prevented:false,preventDefault(){this.prevented=true}};for(const cb of this.listeners[k]||[])cb(e);return e}
  click(){if(this.onclick)this.onclick();this.dispatch('click')}
  focus(){}scrollIntoView(){}
}
const el=(tag,attrs={},value='')=>new El(tag,attrs,value);
const selection=(name,selected,opts)=>{const n=el('select',{name},selected);for(const o of opts){const opt=el('option',{},o);opt.textContent=o;n.append(opt);}return n};
const kinds=['talk','gesture','wait','move','face','mount','dismount','reveal','hide','walk','run','ride','ride_pair','depart','depart_pair'];
const fieldNames=['speaker','delay','kind','channel','gesture','destination','dialogue','route_x','route_y','partner','route_x2','route_y2'];
function row(kind,speaker,delay,dialogue=''){
 const r=el('div',{class:'scene-line'}),head=el('div',{class:'scene-line-head'});
 for(const k of ['data-line-label','data-line-time','data-remove'])head.append(el('span',{[k]:''}));
 for(const k of ['-1','1'])head.append(el('button',{'data-move':k}));
 r.append(head);
 for(const name of fieldNames){
   const opts={speaker:['5','6','7'],kind:kinds,channel:['say','yell','emote'],gesture:['0','2'],destination:['5','6','7'],partner:['5','6','7']}[name];
   const val={speaker,delay,kind,dialogue,channel:'say',gesture:'0',destination:'5',partner:'7'}[name]??'';
   const f=opts?selection(name+'[]',val,opts):el('input',{name:name+'[]'},val);
   r.append(f);
 }
 for(const x of ['1','2'])r.append(el('p',{'data-route-point':x}));
 return r;
}
function fixture(initialEmpty=false,withMap=false){
 const root=el('form',{id:'scene-form','data-max-steps':'48'}),lines=el('div',{id:'scene-lines','data-initial-empty':initialEmpty?'1':'0'}),add=el('button',{id:'scene-add'});
 lines.append(row('talk','5','0',initialEmpty?'':'First'));if(!initialEmpty)lines.append(row('talk','6','4','Second'));
 const leader=selection('leader','6',['5','6','7']);leader.id='scene-leader';
 const mode=selection('scene_mode','advanced',['basic','advanced']);mode.id='scene-mode';
 root.append(mode,leader,el('input',{id:'scene-radius'},'15'),el('input',{name:'completion_radius'},'25'),lines,add,el('p',{id:'scene-timeline'}));
 const document={getElementById:id=>root.id===id?root:root.querySelector('[id="'+id+'"]'),createElement:tag=>el(tag)};
 const window={dispatchEvent(){},addEventListener(){},confirm:()=>true};let mapCallbacks,mapState;
 if(withMap){
   const actors={5:{name:'Commander',x:0,y:0,map:0,zone:12},6:{name:'Controller',x:0,y:3,map:0,zone:12},7:{name:'Messenger',x:15,y:15,map:0,zone:12}};
   const planner=el('section',{id:'scene-local-planner','data-actors':JSON.stringify(actors),'data-zones':JSON.stringify({12:{x1:100,x2:-100,y1:100,y2:-100}})});
   const target=el('select',{id:'scene-local-target'}),split=el('button',{id:'scene-local-split'}),controls=el('div',{class:'cs-local-controls'});
   controls.append(target,split);planner.append(controls,el('div',{id:'scene-local-map'}),el('div',{id:'scene-local-checks'}));root.append(planner);
   const geometry=require(path.join(__dirname,'../../source/public/scene-local-map.js'));
   window.CSLocalMap={...geometry,create(_el,cb){mapCallbacks=cb;return {set(state){mapState=state}}}};
 }
 const code=fs.readFileSync(path.join(__dirname,'../../source/public/quest-scene.js'),'utf8');
 vm.runInNewContext(code,{document,window,CustomEvent:class{},Option:class extends El{constructor(label,value){super('option',{},value);this.textContent=label}}});
 const editor=document.getElementById('scene-step-editor'),summary=document.getElementById('scene-summary');
 return {lines,editor,summary,add,root,mode,mapState:()=>mapState,choose:p=>mapCallbacks.choose(p),select:key=>mapCallbacks.select(key),field:name=>editor.querySelector('[data-scene-field="'+name+'"]'),posted:name=>lines.children.map(r=>r.querySelector('[name="'+name+'[]"]').value),click:(r,name)=>r.querySelectorAll('button').find(b=>b.textContent===name).click()};
}
const f=fixture();
assert.equal(f.lines.hidden,true);assert.equal(f.summary.children.length,2);
assert.equal(f.editor.querySelectorAll('[name]').length,0,'scratch fields must not be submitted');
const set=(k,v)=>{f.field(k).value=v;f.root.dispatch('input',f.field(k))};
set('dialogue','Third');f.add.click();assert.deepEqual(f.posted('dialogue'),['First','Second','Third']);
f.click(f.summary.children[2],'Edit');set('dialogue','Changed');assert.equal(f.posted('dialogue')[2],'Third');
assert.equal(f.root.dispatch('submit').prevented,true,'unsaved edits must block form submission');
f.add.click();assert.deepEqual(f.posted('dialogue'),['First','Second','Changed']);
f.click(f.summary.children[2],'↑ Move up');assert.deepEqual(f.posted('dialogue'),['First','Changed','Second']);
f.click(f.summary.children[1],'↓ Move down');assert.deepEqual(f.posted('dialogue'),['First','Second','Changed']);
f.click(f.summary.children[2],'Edit');set('dialogue','Discarded');f.click(f.editor,'Cancel');assert.equal(f.posted('dialogue')[2],'Changed');
f.click(f.summary.children[2],'Remove');assert.deepEqual(f.posted('dialogue'),['First','Second']);
assert.equal(f.root.dispatch('submit').prevented,false);
const empty=fixture(true);assert.equal(empty.lines.children.length,0);assert.equal(empty.root.dispatch('submit').prevented,true);
empty.field('dialogue').value='New scene';empty.add.click();assert.deepEqual(empty.posted('delay'),['0']);assert.deepEqual(empty.posted('dialogue'),['New scene']);
const route=fixture(false,true);
route.field('kind').value='ride_pair';route.field('speaker').value='5';route.field('partner').value='7';route.root.dispatch('input');
assert.equal(route.mapState().routes.length,2);
route.select(route.mapState().routes[0].key);route.choose({x:5,y:5});
route.select(route.mapState().routes[1].key);route.choose({x:10,y:10});
assert.equal(route.field('route_y').value,'5.0000');assert.equal(route.field('route_y2').value,'10.0000');
assert.equal(route.lines.children.length,2);route.add.click();
assert.equal(route.lines.children.length,3);assert.equal(route.posted('route_y2')[2],'10.0000');
route.click(route.summary.children[2],'Edit');route.select(route.mapState().routes[1].key);route.choose({x:12,y:12});
assert.equal(route.posted('route_y2')[2],'10.0000');route.add.click();
assert.equal(route.posted('route_y2')[2],'12.0000');assert.equal(route.posted('route_y')[2],'5.0000');
console.log('Compact timeline state, paired waypoint editing and POST contract passed.');

const capacity=fixture(true);
for(let i=0;i<48;i++){
  assert.equal(capacity.add.disabled,false,'append step '+(i+1));
  capacity.field('dialogue').value='Step '+(i+1);
  capacity.add.click();
}
assert.equal(capacity.lines.children.length,48);
assert.equal(capacity.add.disabled,true,'prevent step 49');
capacity.click(capacity.summary.children[47],'Edit');
assert.equal(capacity.add.disabled,false,'edit at capacity');
capacity.field('dialogue').value='Updated final step';
capacity.add.click();
assert.equal(capacity.posted('dialogue')[47],'Updated final step');
assert.equal(capacity.add.disabled,true);
capacity.click(capacity.summary.children[47],'Remove');
assert.equal(capacity.add.disabled,false,'allow additions after removing a step');
capacity.field('dialogue').value='Restored final step';
capacity.add.click();
assert.equal(capacity.lines.children.length,48);
assert.equal(capacity.root.dispatch('submit').prevented,false);
console.log('48-step capacity, editing, removing and saving passed.');

const vis=fixture();
const checkbox=el('input',{'data-initial-hidden':'5',name:'initial_hidden[5]'},'1');
checkbox.checked=true;vis.root.append(checkbox);vis.root.dispatch('change',checkbox);
assert.equal(vis.root.dispatch('submit').prevented,true,'hidden actor cannot speak before reveal');
vis.field('kind').value='reveal';vis.field('speaker').value='5';vis.field('delay').value='1';
vis.root.dispatch('input');vis.add.click(); // the invalid-submit editor is still editing the first step
assert.equal(vis.posted('kind')[0],'reveal');
vis.field('speaker').value='5';vis.field('dialogue').value='I have arrived';vis.root.dispatch('input');vis.add.click();
assert.equal(vis.posted('dialogue').at(-1),'I have arrived');
assert.equal(vis.root.dispatch('submit').prevented,false);
vis.field('kind').value='hide';vis.field('speaker').value='5';vis.root.dispatch('input');vis.add.click();
assert.equal(vis.posted('kind').at(-1),'hide');
vis.field('speaker').value='5';vis.field('dialogue').value='Invisible dialogue';vis.root.dispatch('input');vis.add.click();
assert.equal(vis.root.dispatch('submit').prevented,true);
console.log('Advanced visibility state and hidden dialogue guard passed.');
