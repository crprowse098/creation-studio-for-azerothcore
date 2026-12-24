// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE.
const fs=require('fs'),assert=require('assert');
const html=fs.readFileSync(require('path').join(__dirname,'../../installer/index.html'),'utf8');
const block=html.slice(html.indexOf(' const confirmOp='),html.indexOf(' const backups='));
assert(block.includes('reset_confirmation'));
const db='maelstrom_acore_creationstudio',world='maelstrom_acore_world';
async function check(resetWorld){
 let nodes=[],payload;
 const add=(tag,text)=>{const n={tag,text,value:'',setAttribute(){}};nodes.push(n);return n;};
 const make=new Function('add','request','recoveryScreen','el','open','panel','busy',block+';return confirmOp;');
 const confirmOp=make(add,async(p)=>{payload=JSON.parse(JSON.stringify(p));return {message:'ok'};},async()=>{},()=>({}),()=>{}, {},false);
 confirmOp('PURGE',db,'Uninstall','description',undefined,resetWorld);
 let inputs=nodes.filter(n=>n.tag==='input'),button=nodes.find(n=>n.tag==='button');
 assert.equal(inputs.length,resetWorld?3:2);
 assert.equal(button.disabled,true);
 inputs[0].value='PURGE '+db;inputs[0].oninput();
 inputs[1].value='DELETE DATABASE '+db;inputs[1].oninput();
 if(resetWorld){
  assert.equal(button.disabled,true);
  inputs[2].value='WORLD RESET wrong_world';inputs[2].oninput();assert.equal(button.disabled,true);
  inputs[2].value='WORLD RESET '+world;inputs[2].oninput();
 }
 assert.equal(button.disabled,false);
 await button.onclick();
 assert.equal(payload.operation,'PURGE');
 assert.equal(payload.delete_confirmation,'DELETE DATABASE '+db);
 assert.equal(payload.reset_confirmation,resetWorld?'WORLD RESET '+world:undefined);
}
(async()=>{await check(null);await check(world);console.log('Ordinary uninstall and reset confirmation checks passed.');})().catch(e=>{console.error(e);process.exitCode=1;});
