/* Synthetic DOM fixture for the new common spell preview. */
const assert=require('node:assert/strict');
class Element{
 constructor(tag){this.tag=tag;this.children=[];this.textContent='';}
 append(e){this.children.push(e);}
 prepend(e){this.children.unshift(e);}
 replaceChildren(){this.children=[];}
 remove(){}
}
global.document={createElement:tag=>new Element(tag)};
let requests=0;
global.fetch=async()=>{requests++;return {ok:true,json:async()=>({details:{name:'Example',description:'A spell',stats:{Range:'10 yd'},source:'server DBC',icon:false},override:false})};};
require('../../source/public/spell-preview.js');
const api=global.CsSpellPreview;
(async()=>{
 const p=new Element('div');
 const d={name:'Test spell',description:'<b>Literal text</b>',aura:'Aura text',stats:{'Cast time':'2 sec'},icon:true,unresolved:true,source:'extracted client DBC'};
 api.render(p,42,d,true,true);
 const box=p.children[0],img=box.children[0],body=box.children[1];
 assert.equal(img.src,'?spell_icon=42');
 assert.ok(body.children.some(e=>e.textContent==='<b>Literal text</b>'));
 assert.ok(body.children.some(e=>e.textContent.includes('Server spell override')));
 assert.ok(body.children.some(e=>e.textContent.includes('unresolved')));
 api.render(p,42,null);assert.equal(p.children.length,1);assert.match(p.children[0].children[0].textContent,/unavailable/);
 api.remember({id:42,details:d,override:true});
 assert.equal((await api.load(42)).details.name,'Test spell');assert.equal(requests,0);
 const a=api.load(5),b=api.load(5);assert.equal((await a).details.name,'Example');assert.equal(await a,await b);assert.equal(requests,1);
 await api.load('../../invalid');assert.equal(requests,1);
})().catch(e=>{console.error(e);process.exitCode=1;});
