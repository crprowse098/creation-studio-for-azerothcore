const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const ids=new Map();
class E{
 constructor(){this.children=[];this.attrs={};this.events={};this.checked=true;this.value='';this.textContent='';this.classList={add(){},remove(){},toggle(){},contains(){return false;}};}
 add(v){this.children.push(v);if(this.value==='')this.value=v.value;}
 append(...v){this.children.push(...v);if(!this.value&&this.options.length)this.value=this.options[0].value;}
 get options(){return this.children.flatMap(c=>c instanceof E?c.options:[c]);}
 replaceChildren(...v){this.children=v;this.value=v[0]?.value||'';}
 setAttribute(k,v){this.attrs[k]=String(v);}
 getScreenCTM(){return {a:1,b:0,inverse(){return {};}};}
 addEventListener(k,f){this.events[k]=f;}
 setPointerCapture(){}hasPointerCapture(){return true;}releasePointerCapture(){}
}
const get=id=>{if(!ids.has(id))ids.set(id,new E());return ids.get(id);},el=id=>get('cc-'+id);
const data={zones:{12:{texture:'Test',map_id:0,record_id:30,x1:-8000,x2:-10000,y1:1500,y2:-1500}},objectives:[{slot:1,item:900001,name:'Timber',count:6}],collections:[],quest:900000,suggestedZone:12};
el('data').textContent=JSON.stringify(data);
const context={document:{getElementById:get,createElement:()=>new E(),createElementNS:()=>new E(),addEventListener(){},body:new E()},Option:class{constructor(text,value){this.text=text;this.value=String(value);}},DOMPoint:class{constructor(x,y){this.x=x;this.y=y;}matrixTransform(){return this;}},window:{},fetch:async url=>({ok:true,json:async()=>url.includes('cc_appearance')?[{entry:176793,name:'Wood',displayId:1248,sourceLock:43},{entry:181916,name:'Other wood',displayId:1248,sourceLock:57}]:({spawns:[],limited:false})}),requestAnimationFrame:f=>f(),console,confirm:()=>true};
async function main(){
context.window=context;vm.runInNewContext(fs.readFileSync('source/public/zone-selector.js','utf8'),context);
vm.runInNewContext(fs.readFileSync('source/public/quest-collection.js','utf8'),context);
el('name').value='Fallen timber';el('query').value='wood';await el('search').onclick();
assert.equal(el('appearance').children.length,3);assert.equal(el('appearance').value,'176793');
el('appearance').value='181916';el('respawn').value='60';el('create').onclick();
assert.match(el('mode').textContent,/DRAWING FIELD/);assert.equal(el('finish').disabled,false);
el('field-name').value='North bank';el('field-name').oninput();
const map=el('map');
function click(x,y){
 const e={pointerId:1,button:0,clientX:1002*(y-1500)/(-3000),clientY:668*(x+8000)/(-2000),target:{}};
 map.events.pointerdown(e);map.events.pointerup(e);
}
for(let k=0;k<3;k++){
 const x=-9000+100*k;
 if(k!==0)el('draw').onclick();
 for(const [a,b] of [[x,0],[x+40,0],[x+40,40],[x,40]])click(a,b);
 el('finish').onclick();
 el('facing').value='0';el('override').value='0';
 for(let j=0;j<(k===2?7:9);j++)click(x+3+j*3,10);
 // Attempt outside; must not add.
 click(x+60,50);assert.match(el('status').textContent,/inside/);
}
const layout=JSON.parse(el('json').value);
assert.equal(layout.length,1);assert.equal(layout[0].source,181916);assert.equal(layout[0].display,1248);assert.equal(layout[0].lock,43);assert.equal(layout[0].fields[0].name,'North bank');assert.equal(layout[0].fields.length,3);assert.equal(layout[0].fields.reduce((n,f)=>n+f.spawns.length,0),25);
assert.match(el('count').textContent,/Required: 6/);
el('override').value='120';el('facing').value='90';el('use').onclick();
const updated=JSON.parse(el('json').value);assert.equal(updated[0].fields[2].spawns[6].respawn,120);assert.equal(updated[0].fields[2].spawns[6].orientation,Math.PI/2);
let prevented=false;el('form').events.submit({preventDefault(){prevented=true;}});assert.equal(prevented,false);
const prior=map.attrs.viewBox;el('zoom-in').onclick();assert.notEqual(map.attrs.viewBox,prior);
console.log('Collection editor: 3 fields, 25 placements for 6 required, outside rejection, facing, respawn, save and zoom passed.');

}
main().catch(e=>{console.error(e);process.exitCode=1;});
