// Test production editor against a small DOM simulation; actual pointer rendering
// is separately covered by the optional Playwright test.
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const ids=new Map();
class E {
  constructor(){this.children=[];this.events={};this.attrs={};this.checked=true;this.value='';this.textContent='';this.classList={add(){},remove(){},toggle(){},contains(){return false;}};}
  add(v){this.children.push(v);if(this.value==='')this.value=v.value;}
  append(...v){this.children.push(...v);}
  replaceChildren(...v){this.children=v;this.value='';}
  setAttribute(k,v){this.attrs[k]=String(v);}
  getScreenCTM(){return {a:1,b:0,inverse(){return {};}};}
  addEventListener(k,f){this.events[k]=f;}
}
const get=id=>{if(!ids.has(id))ids.set(id,new E());return ids.get(id);};
const el=id=>get('poi-'+id);
const data={zones:{12:{texture:'Test',map_id:0,record_id:30,x1:-8000,x2:-10000,y1:1500,y2:-1500}},objectives:{0:'Kill', '-1':'Turn in'},markers:[],quest:900000,suggestedZone:12};
el('data').textContent=JSON.stringify(data);el('kind').value='point';el('npc-filter').value='related';
const spawn={key:'c:2',guid:'2',entry:240,name:'Test NPC',x:-9023.3,y:113.6,z:61,phase:1,roles:['starter','giver'],kind:'creature'};
const context={document:{getElementById:get,createElement:()=>new E(),createElementNS:()=>new E(),addEventListener(){},body:new E()},Option:class{constructor(text,value){this.text=text;this.value=String(value);}},window:{},fetch:async()=>({ok:true,json:async()=>({spawns:[spawn],limited:false})}),requestAnimationFrame:f=>f(),console};
vm.runInNewContext(fs.readFileSync('source/public/quest-poi.js','utf8'),context);
setImmediate(()=>{
  assert.match(el('npc-status').textContent,/1 spawn/);
  el('npc-select').value='c:2';el('npc-select').onchange();
  assert.match(el('npc-detail').textContent,/GUID 2/);
  el('npc-use').onclick();assert.equal(el('x').value,-9023);assert.equal(el('y').value,114);
  el('add').onclick();let m=JSON.parse(el('json').value);assert.deepEqual(m[0].points,[{x:-9023,y:114}]);
  assert.deepEqual(Object.keys(m[0]).sort(),['map','objective','points','world_map_area','zone']);
  const old=el('canvas').attrs.viewBox;el('zoom-in').onclick();assert.notEqual(el('canvas').attrs.viewBox,old);
  el('gps').value='Map: 1 X: -9000.4 Y: 100.7 Z: 60';el('gps-use').onclick();assert.match(el('status').textContent,/differs/);
  el('gps').value='Map: 0 X: -9000.4 Y: 100.7 Z: 60';el('gps-use').onclick();assert.equal(el('x').value,-9000);assert.equal(el('y').value,101);
  el('add').onclick();assert.equal(JSON.parse(el('json').value).length,2);
  el('objective').value='0';el('kind').value='area';el('kind').onchange();
  for(const [x,y] of [[-9000,100],[-9000,200],[-8900,200]]){el('x').value=String(x);el('y').value=String(y);el('coordinate').onclick();}
  el('add').onclick();assert.equal(JSON.parse(el('json').value)[2].points.length,3);
  console.log('Quest POI editor spawn snap, GPS, zoom, point and polygon serialization passed.');
});
