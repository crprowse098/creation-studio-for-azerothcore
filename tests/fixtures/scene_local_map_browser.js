/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse.
 * Optional browser acceptance fixture; uses synthetic markup, no live realm.
 * Run with Playwright installed; CHROMIUM_PATH may point to system Chromium.
 */
const assert=require('node:assert/strict'),path=require('node:path');
const {chromium}=require('playwright');
const pub=path.resolve(__dirname,'../../source/public');
const actors={5:{name:'Thug Commander',entry:900000,x:-9363.921096254307,y:186.36362730461497,z:62.411882,zone:12,map:0},6:{name:'Thug Listener',entry:900002,x:-9360.921096254307,y:186.36362730461497,z:62.300508,zone:12,map:0},7:{name:'Thug Messenger',entry:900001,x:-9365.69247057964,y:234.65908071769195,z:63.418721,zone:12,map:0}};
const zone={12:{x1:-8800,x2:-10000,y1:1500,y2:-1500}};
const options=(values,selected)=>values.map(([v,t])=>'<option value="'+v+'"'+(String(v)===String(selected)?' selected':'')+'>'+t+'</option>').join('');
const actorOptions=v=>options(Object.entries(actors).map(([id,a])=>[id,a.name]),v);
const kinds=['talk','gesture','wait','move','face','mount','dismount','walk','run','ride','ride_pair','depart','depart_pair'];
const row=(kind,speaker,delay,coords=[],partner=5)=>`<div class="scene-line"><div class="scene-line-head"><strong data-line-label></strong><span data-line-time></span><div class="scene-line-actions"><button type="button" data-move="-1">↑</button><button type="button" data-move="1">↓</button><button type="button" data-remove>Remove</button></div></div><div class="grid"><label>Actor<select name="speaker[]">${actorOptions(speaker)}</select></label><label>Delay<input type="number" name="delay[]" value="${delay}"></label><label>Action<select name="kind[]">${options(kinds.map(k=>[k,k]),kind)}</select></label><label data-kind="talk">Channel<select name="channel[]"><option>say</option></select></label><label data-kind="gesture">Gesture<select name="gesture[]"><option>2</option></select></label><label data-kind="move face">Destination actor<select name="destination[]">${actorOptions(6)}</select></label></div><label data-kind="talk">Dialogue<input name="dialogue[]" value="${kind==='talk'?'Our messenger is late.':''}"></label><div class="guide" data-kind="walk run ride ride_pair depart depart_pair"><input name="route_x[]" type="number" step="any" value="${coords[0]??''}"><input name="route_y[]" type="number" step="any" value="${coords[1]??''}"><button type="button" data-route-local="1">Pick on local map</button><button type="button" data-route-map="1">Use selected map point</button><p data-route-point="1"></p></div><div class="guide" data-kind="ride_pair depart_pair"><select name="partner[]">${actorOptions(partner)}</select><input name="route_x2[]" type="number" step="any" value="${coords[2]??''}"><input name="route_y2[]" type="number" step="any" value="${coords[3]??''}"><button type="button" data-route-local="2">Pick second waypoint</button><button type="button" data-route-map="2">Use selected map point</button><p data-route-point="2"></p></div></div>`;
(async()=>{
 const b=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||undefined,headless:true,args:['--no-sandbox']});
 try{
 const page=await b.newPage({viewport:{width:1280,height:1000}});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.setContent(`<body style="background:#131b26;color:#e8eef7;font:16px system-ui;padding:20px"><form id="scene-form" class="scene-builder"><div class="grid"><select id="scene-mode"><option value="advanced">Advanced</option></select><select id="scene-leader">${actorOptions(6)}</select><input id="scene-radius" type="number" value="15"><input name="completion_radius" type="number" value="25"></div>${Object.entries(actors).map(([id,a])=>`<span data-scene-actor="${id}" data-zone="12"><span data-actor-role></span></span>`).join('')}<section class="guide cs-local-planner" id="scene-local-planner" data-mode="advanced" data-actors='${JSON.stringify(actors)}' data-zones='${JSON.stringify(zone)}'><h3>Local scene map</h3><div class="cs-local-controls"><label>Route destination<select id="scene-local-target"></select></label><button type="button" id="scene-local-split">Split long leg</button></div><div class="cs-local-layout"><div class="cs-local-map" id="scene-local-map"></div><div class="cs-local-details"><h4>Route checks</h4><div id="scene-local-checks"></div></div></div></section><div id="scene-lines">${row('talk',5,0)}${row('ride',7,2,[-9360.92,190.36])}${row('depart_pair',5,2,[-9364,215,-9360,215],7)}</div><button type="button" id="scene-add">Add</button><p id="scene-timeline"></p></form></body>`);
 await page.addStyleTag({path:path.join(pub,'quest-scene.css')});
 await page.addStyleTag({content:'*{box-sizing:border-box}button,select,input{background:#182637;color:#e8eef7;border:1px solid #516173;border-radius:6px;padding:8px}h3{margin-top:0}.guide{background:#192536;border:1px solid #41536a;border-radius:10px;padding:12px}.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}[hidden]{display:none!important}'});
 await page.addScriptTag({path:path.join(pub,'scene-local-map.js')});await page.addScriptTag({path:path.join(pub,'quest-scene.js')});
 assert.equal(await page.locator('#scene-local-split').isEnabled(),true);
 await page.locator('#scene-local-split').click();
 assert.equal(await page.locator('#scene-lines .scene-line').count(),4);
 assert.equal(await page.locator('#scene-lines .scene-line').nth(1).locator('[name="kind[]"]').inputValue(),'ride');
 assert.equal(await page.locator('#scene-lines .scene-line').nth(2).locator('[name="route_y[]"]').inputValue(),'190.36');
 assert.match(await page.locator('#scene-local-checks').innerText(),/waypoint checks passed/);
 const map=page.locator('#scene-local-map svg');
 const select=page.locator('#scene-local-target');
 // Click a destination, reject outside radius, then drag the endpoint.
 await select.selectOption({index:1});await map.scrollIntoViewIfNeeded();
 let rect=await map.boundingBox();const world=(x,y)=>({x:rect.x+x/600*rect.width,y:rect.y+y/600*rect.height});
 let xy=world(280,280);await page.mouse.click(xy.x,xy.y);
 const end=page.locator('#scene-lines .scene-line').nth(2).locator('[name="route_y[]"]');
 const before=await end.inputValue();assert(Math.abs(Number(before)-190.3636)<.2);
 xy=world(590,590);await page.mouse.click(xy.x,xy.y);assert.equal(await end.inputValue(),before);
 xy=world(280,280);const dest=world(265,280);await page.mouse.move(xy.x,xy.y);await page.mouse.down();await page.mouse.move(dest.x,dest.y,{steps:5});await page.mouse.up();assert.notEqual(await end.inputValue(),before);
 // Map target selection must not replace the paired rider's other destination.
 const original=await page.locator('#scene-lines .scene-line').last().locator('[name="route_y[]"]').inputValue();
 await select.selectOption({index:3});rect=await map.boundingBox();xy=world(160,260);await page.mouse.click(xy.x,xy.y);assert.equal(await page.locator('#scene-lines .scene-line').last().locator('[name="route_y[]"]').inputValue(),original);
 // The compact editor must not add duplicate POST fields or change existing step order.
 const editor=page.locator('#scene-step-editor');
 const field=name=>editor.locator('[data-scene-field="'+name+'"]');
 const cards=page.locator('#scene-summary .scene-step-card');
 const posted=()=>page.locator('#scene-form').evaluate(f=>{
   const data=new FormData(f);return Object.fromEntries(['speaker','delay','kind','dialogue','route_x','route_y','partner','route_x2','route_y2'].map(k=>[k,data.getAll(k+'[]')]));
 });
 const base=await posted();
 assert.equal(await cards.count(),4);assert.equal(base.kind.length,4);
 assert.equal(await page.locator('#scene-lines').isVisible(),false);
 await field('speaker').selectOption('5');await field('dialogue').fill('New test dialogue.');
 await editor.locator('#scene-add').click();assert.equal(await cards.count(),5);
 assert.equal((await posted()).dialogue[4],'New test dialogue.');
 await cards.last().getByRole('button',{name:'Edit',exact:true}).click();
 await field('dialogue').fill('Edited test dialogue.');
 assert.equal((await posted()).dialogue[4],'New test dialogue.');
 await editor.locator('#scene-add').click();
 assert.equal((await posted()).dialogue[4],'Edited test dialogue.');
 await cards.last().getByRole('button',{name:'Move up'}).click();
 assert.equal((await posted()).dialogue[3],'Edited test dialogue.');
 await cards.nth(3).getByRole('button',{name:'Move down'}).click();
 await cards.last().getByRole('button',{name:'Edit',exact:true}).click();
 await field('dialogue').fill('Discard me.');
 await editor.getByRole('button',{name:'Cancel',exact:true}).click();
 assert.equal((await posted()).dialogue[4],'Edited test dialogue.');
 await cards.last().getByRole('button',{name:'Remove',exact:true}).click();
 assert.deepEqual(await posted(),base);
 // Editing an existing movement action projects the editor's coordinates only.
 await cards.last().getByRole('button',{name:'Edit',exact:true}).click();
 await field('route_y2').fill('213.4');
 assert.deepEqual(await posted(),base);
 await editor.locator('#scene-add').click();
 assert.equal((await posted()).route_y2[3],'213.4');
 assert.equal((await posted()).route_y[3],base.route_y[3]);
 assert.deepEqual(errors,[]);
 if(process.env.SCREENSHOT)await page.screenshot({path:process.env.SCREENSHOT,fullPage:false});
 console.log('Scene local map browser checks passed.');
 } finally{await b.close();}
})().catch(e=>{console.error(e);process.exit(1)});
