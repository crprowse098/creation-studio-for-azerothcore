const fs=require('node:fs'),assert=require('node:assert/strict'),vm=require('node:vm');
const source=fs.readFileSync(__dirname+'/../../source/public/placement.php','utf8');
const code=source.slice(source.indexOf('function outsideGps(p)'),source.indexOf("map.addEventListener('pointermove'"));
const parser=require('../../source/public/actor-placement.js');
function test(quest){
 const elements={quest:{value:String(quest)},entry:{value:'910001'},orientation:{},override:{},manual_z:{}};
 const fields={'psform':{elements},'ps-first-import':{},'ps-first-use':{},'ps-gps-text':{value:'Map: 1 Zone: 440 Area: 440 X: -10500 Y: -3600 Z: 25.5 Orientation: 3.2'},'ps-first-x':{value:'-10500'},'ps-first-y':{value:'-3600'},'ps-first-z':{value:'25.5'},'ps-first-o':{value:'3.2'}};
 const status={append(a){this.link=a;}},save={disabled:false},placed=[];
 const ctx={URLSearchParams,$:id=>fields[id],window:{CSActorPlacement:parser},document:{createElement:()=>({})},status,save,selected:null,lookup:0,draw(){},zones:{440:{map_id:1,x1:-8000,x2:-10000,y1:-1000,y2:-3000}},z:{value:'440'},uv:p=>[(p.y+1000)/-2000,(p.x+8000)/-2000],place:(u,v)=>placed.push([u,v]),load:async()=>{}};
 vm.createContext(ctx);vm.runInContext(code,ctx);
 return {ctx,fields,status,save,placed};
}
(async()=>{
 let t=test(0);await t.fields['ps-first-import'].onclick();let p=new URLSearchParams(t.status.link.href.slice(1));assert.equal(p.get('creature'),'910001');assert.equal(p.get('gps_area'),'440');assert.equal(p.get('gps_z'),'25.5');assert.equal(p.get('gps_x'),'-10500');assert.equal(t.save.disabled,true);assert.equal(t.placed.length,0);
 t=test(0);await t.fields['ps-first-use'].onclick();p=new URLSearchParams(t.status.link.href.slice(1));assert.equal(p.get('gps_area'),null);assert.equal(p.get('gps_zone'),'440');
 t=test(1);await t.fields['ps-first-use'].onclick();assert.equal(t.status.link,undefined);assert.match(t.status.textContent,/outside/);
 t=test(0);t.fields['ps-first-x'].value='-9000';t.fields['ps-first-y'].value='-2000';await t.fields['ps-first-use'].onclick();assert.deepEqual(t.placed,[[0.5,0.5]]);assert.equal(t.status.link,undefined);
 console.log('Outside-map GPS transfer, public-only fallback and ordinary map placement passed.');
})().catch(e=>{console.error(e);process.exitCode=1;});
