/* Test the actual delegated item-tooltip module without client assets or a browser. */
const assert=require('node:assert/strict');
const events={},winEvents={};
class Element{
 constructor(tag){this.tag=tag;this.children=[];this.attrs={};this.dataset={};this.style={};this.hidden=false;this.isConnected=true;this.offsetWidth=280;this.offsetHeight=140;}
 append(...nodes){this.children.push(...nodes);for(const n of nodes)n.parent=this;}
 replaceChildren(...nodes){this.children=[];this.append(...nodes);}
 setAttribute(k,v){this.attrs[k]=v;}
 removeAttribute(k){delete this.attrs[k];}
 closest(s){return s==='[data-cs-item]'&&this.dataset.csItem?this:null;}
 getBoundingClientRect(){return{left:800,right:840,top:560,bottom:600};}
}
global.document={body:new Element('body'),createElement:t=>new Element(t),addEventListener:(k,f)=>{events[k]=f}};
global.window={addEventListener:(k,f)=>{winEvents[k]=f}};
global.MutationObserver=class{constructor(fn){this.fn=fn;}observe(){}};
global.innerWidth=900;global.innerHeight=650;
let calls=[],resolveSlow;
global.fetch=async url=>{
 calls.push(url);const entry=Number(url.split('=').at(-1));
 if(entry===101)await new Promise(r=>resolveSlow=r);
 return {ok:true,json:async()=>({entry,name:'<Item '+entry+'>',quality:4,lines:[{text:'Equip: example',style:'effect'},{text:'<script>literal</script>',style:'bogus'}],buy:12345,sell:50,buy_count:1})};
};
require('../../source/public/item-tooltip.js');
const tip=document.body.children[0],icon=new Element('img'),slow=new Element('img'),other=new Element('span');
icon.dataset.csItem='100';slow.dataset.csItem='101';
const wait=ms=>new Promise(r=>setTimeout(r,ms));
(async()=>{
 assert.equal(tip.hidden,true);
 events.pointerover({target:other});await wait(220);assert.equal(calls.length,0);
 events.pointerover({target:icon});await wait(220);
 assert.deepEqual(calls,['?item_tooltip=100']);
 assert.equal(tip.hidden,false);assert.equal(tip.children[0].textContent,'<Item 100>');assert.match(tip.children[0].className,/quality-4/);
 assert.equal(tip.children[2].textContent,'<script>literal</script>');assert.equal(tip.children[2].className,'cs-it-normal');
 assert.equal(icon.attrs['aria-describedby'],'cs-item-tooltip');assert.equal(tip.style.left,'508px');assert.equal(tip.style.top,'502px');
 events.pointerout({target:icon,relatedTarget:other});assert.equal(tip.hidden,true);
 events.focusin({target:icon});await wait(220);assert.equal(calls.length,1);assert.equal(tip.hidden,false);
 events.keydown({key:'Escape'});assert.equal(tip.hidden,true);assert.equal(icon.attrs['aria-describedby'],undefined);
 events.pointerover({target:slow});await wait(220);events.pointerout({target:slow,relatedTarget:icon});events.pointerover({target:icon});resolveSlow();await wait(220);
 assert.equal(tip.children[0].textContent,'<Item 100>');assert.equal(calls.length,2);
 events.scroll();assert.equal(tip.hidden,true);
 console.log('Item tooltip: icon-only trigger, safe text, quality, cache, positioning, focus, Escape, stale response and scroll passed.');
})().catch(e=>{console.error(e);process.exitCode=1;});
