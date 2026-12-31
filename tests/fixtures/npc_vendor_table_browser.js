/* Optional browser regression for the real PHP editor markup and CSS, with mock items. */
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {chromium}=require('playwright');
const pub=path.resolve(__dirname,'../../source/public');
let markup=fs.readFileSync(path.join(pub,'npc-services.php'),'utf8').split('<section class="guide cs-npc-role"')[1].split('</section><link rel="stylesheet" href="npc-services.css')[0];
markup='<section class="guide cs-npc-role"'+markup+'</section>';
markup=markup.replace(/(<select name="npc_role\[role\]"[^>]*>)[\s\S]*?(<\/select>)/,'$1<option value="vendor" selected>Vendor</option><option value="trainer">Trainer</option><option value="combat">Combat</option>$2')
 .replace(/(<select data-npc="category">)[\s\S]*?(<\/select>)/,'$1<option value="all">All categories</option><option value="armor">Armor</option>$2')
 .replace(/(<select name="npc_role\[trainer\]">)[\s\S]*?(<\/select>)/,'$1<option value="0">Select</option>$2')
 .replace(/<\?=\$d\['repair'\].*?\?>/,'');
const initial=[...Array(25)].map((_,i)=>({entry:200-i,name:'Example equipment '+i,Quality:i%8,displayid:1,RequiredLevel:i,BuyPrice:i*10000+2}));
markup=markup.replace(/(<script type="application\/json" data-npc="initial">)[\s\S]*?(<\/script>)/,'$1'+JSON.stringify(initial)+'$2');
assert(!markup.includes('<?'),'Unresolved PHP in browser fixture');
const index=fs.readFileSync(path.join(pub,'index.php'),'utf8');
const css=index.split('<style>')[1].split('</style>')[0]+fs.readFileSync(path.join(pub,'studio-layout.css'),'utf8')+fs.readFileSync(path.join(pub,'npc-services.css'),'utf8');
const js=fs.readFileSync(path.join(pub,'npc-services.js'),'utf8');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',args:['--no-sandbox']});
 try{
  const page=await browser.newPage({viewport:{width:1920,height:1080}});
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('http://studio.test/**',async r=>{
   if(r.request().url().includes('npc_vendor_search'))await r.fulfill({json:{items:initial.map(x=>({...x,entry:x.entry+1000})),total:initial.length,target:initial.length,offset:0,has_more:false}});
   else if(r.request().url().includes('ic_icon'))await r.fulfill({status:404});
   else await r.fulfill({body:'<!doctype html><style>'+css+'</style><main><form>'+markup+'</form></main><script>'+js+'</script>',contentType:'text/html'});
  });
  await page.goto('http://studio.test/');
  const stock=page.locator('[data-npc="stock"]');
  const posted=()=>page.locator('form').evaluate(f=>new FormData(f).getAll('npc_role[items][]'));
  assert.equal(await stock.locator('tbody tr').count(),25);
  const layout=await stock.evaluate(e=>{const head=e.querySelector('thead').getBoundingClientRect(),r=e.querySelectorAll('tbody tr');return{client:e.clientHeight,scroll:e.scrollHeight,header:head.height,row:r[0].getBoundingClientRect().height,bottom:r[9].getBoundingClientRect().bottom,limit:e.getBoundingClientRect().bottom};});
  assert.equal(layout.header,40);assert.equal(layout.row,40);
  assert.ok(layout.scroll>layout.client&&layout.client===440&&layout.bottom<=layout.limit,'At most ten full rows before scroll');
  await stock.evaluate(e=>e.scrollTop=400);
  const sticky=await stock.evaluate(e=>Math.abs(e.querySelector('th').getBoundingClientRect().top-e.getBoundingClientRect().top-1));
  assert.ok(sticky<2,'Header sticks when scrolling');
  await stock.getByRole('button',{name:'Entry ID'}).click();
  assert.deepEqual(await posted(),initial.map(x=>String(x.entry)));
  await page.locator('[data-npc="stock-filter"]').fill('200');
  await stock.locator('thead input').check();
  await page.locator('[data-npc="remove"]').click();
  assert.equal((await posted()).length,24);
  await page.locator('[data-npc="stock-filter"]').fill('');
  await page.locator('[data-npc="search"]').fill('equipment');await page.locator('[data-npc="find"]').click();
  await page.locator('[data-npc="results"] tbody tr[data-entry]').last().waitFor();
  assert.equal(await page.locator('[data-npc="results"] tbody tr[data-entry]').count(),25);
  const grid=page.locator('.cs-vendor-workspace');
  const wide=await grid.evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').length);
  assert.equal(wide,2);
  await page.setViewportSize({width:800,height:1000});
  assert.equal(await grid.evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').length),1);
  assert.deepEqual(errors,[]);
  console.log('Vendor browser: 10-row height, sticky header, sorting, draft removal and responsive columns passed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
