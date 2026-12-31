/* Browser regression fixture for form preservation and advisory ID selection. */
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path');
const {chromium}=require('playwright');
const assets=path.resolve(__dirname,'../../source/public');
const html=`<!doctype html><meta name="cs-recovery-scope" content="test-session"><link rel="stylesheet" href="/form-support.css"><main>
<form method="post" id="quest"><label>ID<input type="number" name="id" data-cs-id="quest" min="900000" max="999999" value="900000" required></label>
<label>Title<input name="LogTitle" required></label><label>Description<textarea name="QuestDescription"></textarea></label>
<label>Secret<input type="password" name="password"></label><input type="hidden" name="csrf" value="secretcsrf"><input type="hidden" name="markers" value="[]">
<button type="button" data-tab="objectives">Objectives</button><button type="button" data-tab="rewards">Rewards</button><div data-pane="objectives"><label>Objective<textarea name="LogDescription"></textarea></label></div>
<div data-pane="rewards" hidden><label>Reward<input type="number" name="RewardMoney" min="0" value="0" required></label></div>
<button name="action" value="save">Save draft</button></form></main>
<script>document.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>document.querySelectorAll('[data-pane]').forEach(p=>p.hidden=p.dataset.pane!==b.dataset.tab));</script>
<script src="/field-help.js" defer></script><script src="/form-support.js" defer></script>`;
let posted='',count=0;
const server=http.createServer((req,res)=>{
 const u=new URL(req.url,'http://localhost');
 if(req.method==='POST'&&u.pathname!=='/'){res.writeHead(404);res.end('Wrong save URL');return;}
 if(req.method==='POST'){let b='';req.on('data',d=>b+=d);req.on('end',()=>{posted=b;count++;const ok=count>1;res.writeHead(ok?200:422,{'Content-Type':'application/json'});res.end(JSON.stringify(ok?{ok:true,location:'?view=dashboard'}:{ok:false,error:'Reward needs review.',fields:['RewardMoney']}));});return;}
 if(u.searchParams.has('suggest_id')){setTimeout(()=>{res.writeHead(200,{'Content-Type':'application/json'});res.end(JSON.stringify({ok:true,id:u.searchParams.has('after')?901008:900005}));},180);return;}
 if(u.searchParams.get('view')==='dashboard'){res.end('Saved dashboard');return;}
 const basename=path.basename(u.pathname);if(['field-help.js','form-support.js','form-support.css'].includes(basename)){res.writeHead(200,{'Content-Type':basename.endsWith('.js')?'application/javascript':'text/css'});res.end(fs.readFileSync(path.join(assets,basename)));return;}
 res.writeHead(200,{'Content-Type':'text/html'});res.end(html);
});
(async()=>{await new Promise(r=>server.listen(0,'127.0.0.1',r));let browser;
try{
 browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/usr/bin/chromium',headless:true,args:['--no-sandbox']});
 const page=await browser.newPage();let errors=[];page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());
 await page.goto('http://127.0.0.1:'+server.address().port+'/?view=quest');
 const id=page.locator('[name=id]'),title=page.locator('[name=LogTitle]'),desc=page.locator('[name=QuestDescription]'),reward=page.locator('[name=RewardMoney]'),save=page.getByRole('button',{name:'Save draft'});
 await page.waitForFunction(()=>document.querySelector('[name=id]').value==='900005');
 await id.fill('901007');await page.getByRole('button',{name:'Suggest ID'}).click();await page.waitForFunction(()=>document.querySelector('[name=id]').value==='901008');await id.fill('901020');
 await page.locator('.cs-help-icon').first().click();assert.equal(await page.locator('.cs-help-icon').first().getAttribute('aria-expanded'),'true');
 await save.click();await page.locator('.cs-form-feedback').waitFor();assert.equal(await title.getAttribute('aria-invalid'),'true');assert.equal(count,0);
 await title.fill('Whispers');await desc.fill('Original dialogue and story');await page.locator('[name=password]').fill('do-not-store');
 await page.locator('[name=LogDescription]').fill('Witness conversation');await page.evaluate(()=>document.querySelector('[name=markers]').value='[{"zone":12,"points":[{"x":1,"y":2}]}]');
 await save.click();await page.waitForFunction(()=>document.querySelector('[name=RewardMoney]').getAttribute('aria-invalid')==='true');assert.equal(await reward.isVisible(),true);
 assert.equal(await id.inputValue(),'901020');assert.equal(await desc.inputValue(),'Original dialogue and story');assert.match(posted,/Witness conversation/);assert.match(posted,/901020/);assert.match(posted,/"zone":12/);
 await page.waitForTimeout(1700);const stored=await page.evaluate(()=>Object.values(localStorage).join(' '));assert.match(stored,/Original dialogue/);assert.doesNotMatch(stored,/do-not-store|secretcsrf/);
 await page.reload();await page.getByRole('button',{name:'Restore unsaved information'}).click();await page.getByRole('button',{name:'Keep recovered fields and continue'}).click();assert.equal(await id.inputValue(),'901020');assert.equal(await desc.inputValue(),'Original dialogue and story');assert.equal(await page.locator('[name=password]').inputValue(),'');
 await page.locator('[data-tab=rewards]').click();await reward.fill('10');await save.click();await page.waitForURL('**/?view=dashboard');assert.match(await page.content(),/Saved dashboard/);assert.equal(await page.evaluate(()=>localStorage.length),0);assert.deepEqual(errors,[]);
 console.log('Form support browser checks passed: ID suggestion and manual choice, accessible help, native validation, rejected-save field/tab highlighting, DOM retention, recovery, secret exclusion and success cleanup.');
}finally{await browser?.close();server.close();}})().catch(e=>{console.error(e);process.exitCode=1;server.close()});
