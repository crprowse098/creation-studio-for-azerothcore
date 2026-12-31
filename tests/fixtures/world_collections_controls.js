const fs=require('fs'),vm=require('vm'),assert=require('assert');
const file=process.argv[2];const code=fs.readFileSync(file,'utf8');
const store=new Map();
class Element{
 constructor(){this.listeners={};this.dataset={};this.props={};this.classList={values:new Set(),toggle:(key,on)=>{if(on)this.classList.values.add(key);else this.classList.values.delete(key)},contains:key=>this.classList.values.has(key)};this.style={setProperty:(key,val)=>this.props[key]=val};this.checked=false;this.open=false;}
 addEventListener(k,v){(this.listeners[k]??=[]).push(v)}
 setAttribute(k,v){this.props[k]=v}
 fire(k,e={}){for(const fn of this.listeners[k]||[])fn({preventDefault(){},...e})}
 setPointerCapture(){}
 showModal(){this.open=true}
 close(){this.open=false}
}
const ids=Object.fromEntries(['wc-workspace','wc-collapse','wc-resizer','wc-folder-dialog','wc-new-folder','wc-cancel-folder','wc-select-all'].map(k=>[k,new Element()]));
const members=[new Element(),new Element()];
const branch=new Element();branch.dataset={wcBranch:'map:1',current:'1'};
const document={getElementById:k=>ids[k],querySelectorAll:s=>s==='[data-wc-branch]'?[branch]:s.includes('members[]')?members:[],querySelector:()=>null};
let context={document,location:{pathname:'/creationstudio/',search:''},localStorage:{getItem:k=>store.get(k)||null,setItem:(k,v)=>store.set(k,v)},URLSearchParams};
vm.runInNewContext(code,context);
assert(branch.open);assert.strictEqual(ids['wc-workspace'].props['--wc-width'],'300px');
ids['wc-collapse'].fire('click');assert(ids['wc-workspace'].classList.contains('is-collapsed'));assert.strictEqual(ids['wc-collapse'].props['aria-expanded'],'false');
ids['wc-collapse'].fire('click');assert(!ids['wc-workspace'].classList.contains('is-collapsed'));
ids['wc-resizer'].fire('keydown',{key:'ArrowRight'});assert.strictEqual(ids['wc-workspace'].props['--wc-width'],'316px');
ids['wc-resizer'].fire('pointerdown',{button:0,clientX:300,pointerId:1});ids['wc-resizer'].fire('pointermove',{clientX:360});ids['wc-resizer'].fire('pointerup');assert.strictEqual(ids['wc-workspace'].props['--wc-width'],'376px');
ids['wc-select-all'].checked=true;ids['wc-select-all'].fire('change');assert(members.every(m=>m.checked));
members[0].checked=false;members[0].fire('change');assert(ids['wc-select-all'].indeterminate);
ids['wc-new-folder'].fire('click');assert(ids['wc-folder-dialog'].open);ids['wc-cancel-folder'].fire('click');assert(!ids['wc-folder-dialog'].open);
assert.strictEqual(store.get('cs-world-collections:/creationstudio/:width'),'376');
console.log('World Collections panel: persistent width, independent collapse, selection and folder dialog verified.');
