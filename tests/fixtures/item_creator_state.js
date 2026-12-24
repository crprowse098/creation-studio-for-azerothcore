/* Tests the actual inline script on a minimal DOM shim; no live client assets. */
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),vm=require('node:vm');
const items={103:{entry:103,name:'Test chest',display:24547,model:false,quality:'Common',category:'Armor',level:4},104:{entry:104,name:'Test sword',display:30606,model:true,quality:'Epic',category:'Weapon',level:70},105:{entry:105,name:'Test mount',display:34567,model:false,quality:'Rare',category:'Miscellaneous',level:30}};
const php=fs.readFileSync(path.resolve(__dirname,'../../source/public/item-creator.php'),'utf8');
const embedded=[JSON.stringify(items),'true','true',JSON.stringify('test'),JSON.stringify([[],[],['Axe'],[],['Miscellaneous','Cloth','Leather']])];
const script=php.split('<script>').pop().split('</script>')[0].replace(/<\?=[\s\S]*?\?>/g,()=>{assert(embedded.length);return embedded.shift()});assert.equal(embedded.length,0);
class Element{
 constructor(value=''){this.value=value;this.attrs={};this.events={};this.options=[];this.hidden=false;this.disabled=false;}
 addEventListener(n,f){this.events[n]=f;}
 dispatchEvent(e){this.events[e.type]?.(e);}
 getAttribute(n){return this.attrs[n]??null;}
 removeAttribute(n){delete this.attrs[n];}
 set src(v){this.attrs.src=v;}get src(){return this.attrs.src;}
 set href(v){this.attrs.href=v;}get href(){return this.attrs.href;}
 replaceChildren(){this.options=[];this.value='';}
 add(o){this.options.push(o);if(this.options.length===1)this.value=o.value;}
}
const selectors={};
for(const id of ['ic-source','ic-model','ic-source-status','ic-clone','ic-use-appearance','ic-source-icon','ic-source-icon-empty','ic-fallback','ic-preview-frame','ic-preview-open','ic-preview-toggle','ic-preview-note','ic-preview','ic-preview-name','ic-preview-id','ic-applied-status','ic-design'])selectors[id]=new Element();
const fields={displayid:new Element('100'),class:new Element('4'),subclass:new Element('2'),base:new Element('900010'),name:new Element('Original name'),stat_value1:new Element('123')};
selectors['ic-design'].querySelector=q=>fields[q.match(/name=(\w+)/)?.[1]]??null;
const pending=[];
const context={document:{getElementById:id=>selectors[id]},URLSearchParams,Option:class{constructor(text,value){this.text=text;this.value=value;}},Event:class{constructor(type){this.type=type;}},fetch:url=>new Promise(resolve=>pending.push({id:Number(new URLSearchParams(url.slice(1)).get('id')),resolve}))};
vm.runInNewContext(script,context);
const src=selectors['ic-source'],frame=selectors['ic-preview-frame'],model=selectors['ic-model'],use=selectors['ic-use-appearance'];
const select=id=>{src.value=String(id);src.dispatchEvent({type:'change'});};
const click=id=>selectors[id].dispatchEvent({type:'click'});
const response=async(id,data)=>{const i=pending.findIndex(x=>x.id===id);assert(i>=0);pending.splice(i,1)[0].resolve({ok:true,json:()=>Promise.resolve({entry:id,displayid:items[id].display,model:items[id].model,mount_models:[],...data})});await new Promise(r=>setImmediate(r));};
(async()=>{
 assert(use.disabled);
 select(103);select(104);
 assert(frame.hidden,'item must start icon-first');assert.equal(frame.src,undefined);
 await response(103,{});assert(frame.hidden,'stale response must not open preview');
 click('ic-preview-toggle');assert.equal(frame.src,'item-preview.php?display=30606');
 await response(104,{});assert.equal(frame.src,'item-preview.php?display=30606');
 assert.equal(fields.displayid.value,'100');
 assert.match(selectors['ic-clone'].href,/base=104/);
 click('ic-use-appearance');assert.equal(fields.displayid.value,'30606');assert.equal(fields.base.value,'900010');assert.equal(fields.name.value,'Original name');assert.equal(fields.stat_value1.value,'123');
 click('ic-preview-toggle');assert(frame.hidden&&!selectors['ic-fallback'].hidden);
 click('ic-preview-toggle');assert(!frame.hidden);
 select(103);assert(frame.hidden);assert.match(model.options[0].text,/24547.*icon preview/);
 await response(103,{});
 select(105);await response(105,{mount_models:[{display:2405}]});
 assert(frame.hidden,'mount must start icon-first');click('ic-preview-toggle');
 assert.equal(frame.src,'creature-preview.php?display=2405');
 click('ic-use-appearance');assert.equal(fields.displayid.value,'34567','must use item display, not mount model');
 select('');assert(use.disabled&&frame.hidden);
 console.log('Item creator state checks passed.');
})().catch(e=>{console.error(e);process.exit(1)});
