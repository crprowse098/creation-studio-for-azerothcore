/* Synthetic browser fixture for the real item-creator inline JS; no realm. */
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {chromium}=require('playwright');
const pub=path.resolve(__dirname,'../../source/public');
const source=fs.readFileSync(path.join(pub,'item-creator.php'),'utf8');
const itemData={103:{entry:103,name:'Test chest',display:24547,model:false,quality:'Common',category:'Armor',level:4},104:{entry:104,name:'Test sword',display:30606,model:true,quality:'Epic',category:'Weapon',level:70},105:{entry:105,name:'Test mount',display:34567,model:false,quality:'Rare',category:'Miscellaneous',level:30}};
let js=source.split('<script>').pop().split('</script>')[0];
const embedded=[JSON.stringify(itemData),'true','true',JSON.stringify('test'),JSON.stringify([[],[],['Axe'],[],['Miscellaneous','Cloth','Leather'],[],[],[],[],[],[],[],['Quest']])];
js=js.replace(/<\?=[\s\S]*?\?>/g,()=>{assert(embedded.length);return embedded.shift()});assert.equal(embedded.length,0);
const html=`<section class="item-workspace"><select id="ic-source"><option value="">Choose an item</option>${Object.values(itemData).map(x=>`<option value="${x.entry}">${x.name}</option>`).join('')}</select><select id="ic-model"></select><p id="ic-source-status"></p><a id="ic-clone"></a><button id="ic-use-appearance">Use appearance only</button><a id="ic-preview-open">Open viewer</a><button id="ic-preview-toggle"></button><p id="ic-applied-status"></p><div id="ic-fallback"><img id="ic-source-icon"><div id="ic-source-icon-empty"></div><span id="ic-preview-id"></span><strong id="ic-preview-name"></strong><p id="ic-preview-note"></p></div><iframe id="ic-preview-frame" hidden></iframe><form id="ic-design"><input name="base" value="900010"><input name="name" value="Original name"><input name="displayid" type="number" value="100"><img id="ic-preview"><select name="class"><option value="4">Armor</option><option value="2">Weapon</option></select><select name="subclass"><option value="2">Leather</option></select><input name="stat_value1" value="123"><input name="clear_links" type="checkbox" checked></form></section>`;
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',headless:true,args:['--no-sandbox']});
 try{
  const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.route('http://studio.test/**',async route=>{
    const url=new URL(route.request().url());
    if(url.searchParams.has('ref_api')){
      const id=Number(url.searchParams.get('id'));if(id===103)await new Promise(r=>setTimeout(r,100));
      const x=itemData[id];await route.fulfill({json:{entry:id,displayid:x.display,model:x.model,mount_models:id===105?[{display:2405}]:[]}});
    }else if(url.searchParams.has('ic_icon'))await route.fulfill({status:404});
    else if(url.pathname.endsWith('preview.php'))await route.fulfill({body:'<p>synthetic model</p>',contentType:'text/html'});
    else await route.fulfill({body:'<!doctype html><style>[hidden]{display:none!important}</style>'+html+'<script>'+js+'</script>',contentType:'text/html'});
  });
  await page.goto('http://studio.test/');
  const sourceSelect=page.locator('#ic-source'); const posted=()=>page.locator('#ic-design').evaluate(f=>Object.fromEntries(new FormData(f)));
  const baseline=await posted();
  assert.equal(await page.locator('#ic-use-appearance').isDisabled(),true);
  await sourceSelect.selectOption('103');await sourceSelect.selectOption('104');
  assert.equal(await page.locator('#ic-preview-frame').isVisible(),false);
  await page.locator('#ic-preview-toggle').click();
  await page.locator('#ic-preview-frame').waitFor({state:'visible'});
  await page.waitForTimeout(200);
  assert.match(await page.locator('#ic-preview-frame').getAttribute('src'),/item-preview.php\?display=30606/);
  assert.deepEqual(await posted(),baseline,'Selecting a source must not change item fields');
  assert.match(await page.locator('#ic-clone').getAttribute('href'),/base=104/);
  await page.locator('#ic-use-appearance').click();
  assert.deepEqual(await posted(),{...baseline,displayid:'30606'},'Appearance only may change display ID, never clone source or stats');
  await page.locator('#ic-preview-toggle').click();assert.equal(await page.locator('#ic-fallback').isVisible(),true);
  await page.locator('#ic-preview-toggle').click();assert.equal(await page.locator('#ic-preview-frame').isVisible(),true);
  await sourceSelect.selectOption('103');
  await page.locator('#ic-fallback').waitFor({state:'visible'});
  assert.match(await page.locator('#ic-model').innerText(),/24547.*icon preview/);
  await sourceSelect.selectOption('105');
  await page.locator('#ic-preview-toggle').waitFor({state:'visible'});
  assert.equal(await page.locator('#ic-preview-frame').isVisible(),false);
  await page.locator('#ic-preview-toggle').click();
  await page.waitForFunction(()=>document.getElementById('ic-preview-frame').getAttribute('src')?.includes('creature-preview.php?display=2405'));
  await page.locator('#ic-use-appearance').click();
  assert.equal((await posted()).displayid,'34567','Mount preview must apply item display, not creature model ID');
  assert.equal((await posted()).base,baseline.base);
  assert.deepEqual(errors,[]);
  console.log('Item Creator browser interaction checks passed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
