/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. */
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),path=require('node:path');
const code=fs.readFileSync(path.join(__dirname,'../../source/public/quest-scene.js'),'utf8');
const keys=['location','actors','director','routes'];
function fixture(hash='',startTab=''){
  const nodes={};
  function el(id,attrs={}){
    const e={id,dataset:attrs,hidden:false,disabled:false,value:'',listeners:{},attrs:{},tabIndex:0,classList:{toggle(){}},
      setAttribute(key,val){this.attrs[key]=val;},focus(){this.focused=true;},
      addEventListener(key,cb){this.listeners[key]=cb;}};
    nodes[id]=e;return e;
  }
  const tabs=keys.map(k=>el('tab-'+k,{placementTab:k})),panes=keys.map(k=>el('pane-'+k,{placementPane:k}));
  const root=el('placement-workspace',{startTab}),nav=el('placement-tabs'),shared=el('scene-builder'),clear=el('scene-clear'),placement=el('psform'),actor=el('actor-layout-form'),director=el('director-form'),field=el('scene-placement-tab');
  nav.hidden=true;nav.querySelectorAll=()=>tabs;
  root.querySelectorAll=q=>q==='[data-placement-pane]'?panes:q==='[data-placement-director-only]'?[clear]:[];
  root.querySelector=()=>shared;
  const document={getElementById:id=>nodes[id]||null};
  const window={location:{hash},history:{replaceState(_state,_unused,v){window.location.hash=v}},listeners:{},addEventListener(k,cb){this.listeners[k]=cb;},confirm(){return this.approve??false;}};
  const FormData=class{constructor(form){return [['value',form.value]];}};
  vm.runInNewContext(code,{document,window,FormData});
  const api=window.CSPlacementTabs;
  const assertTab=key=>{
    assert.equal(nav.hidden,false);
    for(let i=0;i<keys.length;i++){
      assert.equal(panes[i].hidden,keys[i]!==key);
      assert.equal(tabs[i].attrs['aria-selected'],String(keys[i]===key));
      assert.equal(tabs[i].tabIndex,keys[i]===key?0:-1);
    }
    assert.equal(shared.hidden,!['director','routes'].includes(key));
    assert.equal(clear.hidden,key!=='director');
    assert.equal(field.value,key);
  };
  function event(target,extra={}){return {target,defaultPrevented:false,preventDefault(){this.defaultPrevented=true;},...extra};}
  return {api,root,tabs,panes,window,placement,actor,director,assertTab,event};
}
const f=fixture();f.assertTab('location');
f.placement.value='Selected GPS location';
f.tabs[1].listeners.click();f.assertTab('actors');
f.actor.value='Unsaved orientations';
f.api.register(f.actor,()=>!!f.actor.value);
f.api.register(f.director,()=>!!f.director.value);
f.tabs[2].listeners.click();f.assertTab('director');f.director.value='Unsaved dialogue';
f.tabs[3].listeners.click();f.assertTab('routes');
assert.equal(f.director.value,'Unsaved dialogue');assert.equal(f.actor.value,'Unsaved orientations');assert.equal(f.placement.value,'Selected GPS location');
assert.equal(f.actor.disabled,false);assert.equal(f.director.disabled,false);
const submit=f.event(f.director);f.root.listeners.submit(submit);assert.equal(submit.defaultPrevented,true,'another dirty form blocks reload until confirmed');
f.window.approve=true;const approved=f.event(f.director);f.root.listeners.submit(approved);assert.equal(approved.defaultPrevented,false);
f.window.listeners.pageshow();
const leaving=f.event(null);f.window.listeners.beforeunload(leaving);assert.equal(leaving.defaultPrevented,true);
const invalid=f.event({closest:()=>f.panes[2]});f.root.listeners.invalid(invalid);f.assertTab('director');
f.tabs[2].listeners.keydown(f.event(null,{key:'ArrowRight'}));f.assertTab('routes');
f.tabs[3].listeners.keydown(f.event(null,{key:'Home'}));f.assertTab('location');
f.window.location.hash='#actor-layout';f.window.listeners.hashchange();f.assertTab('actors');
fixture('#scene-builder').assertTab('director');
fixture('#scene-local-planner').assertTab('routes');
fixture('#scene-local-planner','director').assertTab('director'); // rejected save
console.log('Placement tabs, state retention, keyboard navigation, deep links, validation and cross-form save guards passed.');
