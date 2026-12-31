/* Regression test for reference browser preview-first item rendering. */
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const source = fs.readFileSync(process.argv[2] || path.join(__dirname,'../../source/public/reference.js'),'utf8');
class Element {
    constructor(tag) {
        this.tagName=tag; this.children=[]; this.style={}; this.dataset={}; this.textContent='';
        this.classList={add:()=>{}}; this.value='';
    }
    append(child) { if(child.parentElement) child.parentElement.children.splice(child.parentElement.children.indexOf(child),1); this.children.push(child); child.parentElement=this; }
    insertBefore(child,before) { assert(this.children.includes(before)); if(child.parentElement) child.parentElement.children.splice(child.parentElement.children.indexOf(child),1); this.children.splice(this.children.indexOf(before),0,child); child.parentElement=this; }
    replaceChildren(...children) { this.children=[]; for(const child of children)this.append(child); }
    setAttribute() {}
}
const detail=new Element('div');
const context=vm.createContext({
    document:{createElement:t=>new Element(t),createTextNode:t=>Object.assign(new Element('#text'),{textContent:t})},
    detail, kind:'item', detailSeq:0, api:async()=>context.record,
    abilityLookup(){detail.append(new Element('section'));},
    navigator:{clipboard:{writeText:async t=>{context.copied=t;}}}
});
const helpers=source.slice(source.indexOf('const qualities='),source.indexOf('for(const [id,arr]'));
const show=source.slice(source.indexOf('async function show(id)'),source.indexOf("$('ref-search').onsubmit"));
assert(helpers.includes('function el(') && show.includes('async function show(id)'));
vm.runInContext(helpers+'\n'+show,context);
const tags=()=>detail.children.map(e=>e.tagName);
const facts=()=>{const dl=detail.children.find(e=>e.tagName==='dl');const values={};for(let i=0;i<dl.children.length;i+=2)values[dl.children[i].textContent]=dl.children[i+1].textContent;return values;};
const item={name:'Sample item',entry:13335,displayid:24011,Quality:4,class:15,subclass:5,InventoryType:0,ItemLevel:40,RequiredLevel:40,description:'Sample description',icon:'sample_icon'};
async function render(record,kind='item'){context.record=record;context.kind=kind;await context.show(record.entry);}
(async()=>{
    const descendants=e=>[e,...e.children.flatMap(descendants)];
    const button=()=>descendants(detail).find(e=>e.tagName==='button'&&e.textContent==='Show 3D preview');
    const findFrame=()=>descendants(detail).find(e=>e.tagName==='iframe');
    await render({...item,mount_models:[{display:10718,spell:17481,creature:30542},{display:2405,spell:17481,creature:30542}]});
    assert.deepEqual(tags(),['h2','div','div','dl','button','p']);
    assert.equal(detail.children[1].className,'ref-item-preview');
    const icon=descendants(detail.children[1]).find(e=>e.tagName==='img');
    assert.equal(icon.src,'?ic_icon=24011');assert.equal(icon.dataset.csItem,'13335');icon.onload();assert.equal(icon.hidden,false);icon.onerror();assert.equal(icon.hidden,true);
    assert.equal(findFrame(),undefined,'no automatic iframe');
    assert.equal(detail.children[2].hidden,true);
    const toggle=button();toggle.onclick();
    const frame=findFrame(), select=descendants(detail.children[2]).find(e=>e.tagName==='select');
    assert.equal(frame.src,'creature-preview.php?display=10718');
    assert.equal(frame.allowFullscreen,true);
    assert.equal(facts()['Mount display ID'],'10718');
    assert.equal(facts()['Entry ID'],'13335');
    select.value=1;select.onchange();assert.equal(frame.src,'creature-preview.php?display=2405');
    toggle.onclick();assert.equal(frame.src,'about:blank');assert(detail.children[2].hidden);
    await detail.children[4].onclick();assert.equal(context.copied,'13335');
    await render({...item,mount_models:[{display:10718,spell:17481,creature:30542}]});
    assert.equal(findFrame(),undefined);button().onclick();assert.equal(findFrame().src,'creature-preview.php?display=10718');
    await render({...item,model:true,armor:10});
    assert.equal(findFrame(),undefined);button().onclick();assert.equal(findFrame().src,'item-preview.php?display=24011');
    assert.equal(facts().Armor,'10');
    await render({...item,model:false});
    assert.deepEqual(tags(),['h2','div','dl','button','p']);assert.equal(button(),undefined);assert.equal(findFrame(),undefined);
    await render({...item,model:true,item_viewer_available:false});assert.equal(button(),undefined);
    await render({name:'Sample creature',entry:103,models:[2073],minlevel:5,maxlevel:5},'creature');
    assert.deepEqual(tags(),['h2','label','iframe','dl','section']);
    assert.equal(detail.children[2].src,'creature-preview.php?display=2073&entry=103');
    await render({name:'Sample object',entry:1,type:5,displayId:20},'object');
    assert.deepEqual(tags(),['h2','dl','button']);
    console.log('PASS: multiple/single mounts, standalone model, no-model fallback, copy ID, creature and object layouts');
})().catch(error=>{console.error(error);process.exitCode=1;});
