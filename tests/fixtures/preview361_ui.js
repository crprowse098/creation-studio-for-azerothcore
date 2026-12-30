// Database-free state/scroll checks against the actual installer and sidebar scripts.
const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const html=fs.readFileSync('installer/index.html','utf8');
const source=html.split('<script>')[1].split('</script>')[0];
assert(!html.includes('Choose installation type'));
assert(!html.includes('name="profile"'));
assert(source.includes("profile:'complete'"));
assert(source.includes("const steps=['Welcome','System Check','Data Locations','Configuration','Summary','Installation','Complete']"));
assert(source.includes("if(step===1&&!systemReady)return"));
assert(source.includes("if(step===2&&!cfg.realm_id)return"));
assert(source.includes("if(step===3){if(configError())"));
assert(source.includes("step=4;render();el('summary')"));
class Element{
 constructor(){this.classes=new Set();this.classList={contains:c=>this.classes.has(c),add:c=>this.classes.add(c),toggle:(c,v)=>{const on=v??!this.classes.has(c);if(on)this.classes.add(c);else this.classes.delete(c);return on;}};this.attributes={};this.children=[];this.scrollTop=0;this.clientHeight=250;this.textContent='';}
 setAttribute(k,v){this.attributes[k]=v}
 append(...n){this.children.push(...n)}
 before(n){this.toolbar=n}
 focus(){this.focused=true}
 get scrollHeight(){return this.textContent.split('\n').length*18}
}
const document={createElement:()=>new Element()};
let copied;
const ctx={document,navigator:{clipboard:{writeText:async t=>{copied=t}}},window:{isSecureContext:true}};
vm.createContext(ctx);
vm.runInContext(source.slice(source.indexOf('function prepareLog'),source.indexOf('function fmt')),ctx);
const log=new Element();log.id='depslog';log.textContent=Array(100).fill('Line').join('\n');
ctx.prepareLog(log,'Dependency log');
assert.equal(log.tabIndex,0);assert.equal(log.attributes['aria-label'],'Dependency log');
let [copy,expand,status]=log.toolbar.children;
assert.equal(copy.textContent,'Copy log');assert.equal(expand.textContent,'Expand log');
log.scrollTop=50;ctx.updateLog(log,log.textContent+'\nMore');assert.equal(log.scrollTop,50);
log.scrollTop=log.scrollHeight-log.clientHeight;ctx.updateLog(log,log.textContent+'\nBottom');assert.equal(log.scrollTop,log.scrollHeight);
expand.onclick();assert(log.classes.has('expanded'));assert.equal(expand.attributes['aria-expanded'],'true');
expand.onclick();assert(!log.classes.has('expanded'));assert.equal(expand.textContent,'Expand log');
(async()=>{
 await copy.onclick();assert.equal(copied,log.textContent);assert.equal(status.textContent,'Log copied.');
 const app=fs.readFileSync('source/public/index.php','utf8');
 const script=app.match(/\(function\(\)\{\n const button=document.getElementById\('studio-sidebar-toggle'\)[\s\S]*?\}\)\(\);/)[0];
 const button=new Element(),sidebar=new Element(),shell=new Element(),saved={};button.closest=()=>shell;button.addEventListener=(e,f)=>button.click=f;
 const run=(small)=>vm.runInNewContext(script,{document:{getElementById:id=>id==='studio-sidebar-toggle'?button:sidebar},matchMedia:()=>({matches:small,addEventListener(){}}),localStorage:{getItem:k=>saved[k],setItem:(k,v)=>saved[k]=v}});
 run(false);assert(!sidebar.hidden);button.click();assert(sidebar.hidden);assert.equal(button.attributes['aria-expanded'],'false');assert.equal(button.textContent,'Show navigation');run(false);assert(sidebar.hidden);button.click();assert(!sidebar.hidden);
 delete saved['cs-workspace-navigation'];run(true);assert(sidebar.hidden);button.click();assert(!sidebar.hidden);
 console.log('PASS: seven steps, complete-only profile, scroll/expand/copy, persistent responsive navigation');
})().catch(e=>{console.error(e);process.exitCode=1});
