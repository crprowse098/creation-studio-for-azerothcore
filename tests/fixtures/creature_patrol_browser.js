// Browser test of the production patrol editor against a synthetic outdoor placement.
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('fs'),path=require('path');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH||'/usr/bin/chromium',headless:true,args:['--no-sandbox']});
 try{
  const page=await browser.newPage({viewport:{width:1280,height:1000}});
  const errors=[];page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());
  const src=path.resolve(__dirname,'../../source/public');
  const data={public:true,anchor:{x:-9000,y:100,zone:12,map:0},zones:{12:{x1:-8900,x2:-9100,y1:200,y2:0}},points:[]};
  // Extract actual markup from the shared PHP renderer, substitute only dynamic PHP values.
  const php=fs.readFileSync(path.join(src,'worldboss-movement.php'),'utf8');
  let html=php.slice(php.indexOf('<h3>Movement'),php.indexOf('<link rel="stylesheet"'));
  html=html.replace(/<\?php[\s\S]*?<\?php endforeach;\?>/,Object.entries({stationary:'Stationary',random:'Random roaming',circle:'Circular loop',back:'Back-and-forth',custom:'Custom waypoints'}).map(([v,n])=>'<option value="'+v+'">'+n+'</option>').join(''));
  html=html.replace(/<\?=h\(\$m\['radius'\]\?\?50\)\?>/,'30').replace(/<\?=\(\$m\['speed'\]\?\?'\'\)==='run'\?'selected':''\?>/,'').replace(/<\?[^]*?\?>/g,'');
  await page.setContent('<style>body{background:#15202e;color:#e2e8f0;font:16px system-ui}label{display:block}button,input,select{font:inherit}</style><form>'+html+'<button type="submit">Save</button></form><script type="application/json" id="patrolinitial">'+JSON.stringify(data)+'</script>');
  await page.addStyleTag({path:path.join(src,'worldboss-patrol.css')});
  await page.addScriptTag({path:path.join(src,'worldboss-patrol.js')});
  const points=async()=>JSON.parse(await page.locator('#patrolpoints').inputValue());
  await page.locator('#patrolmode').selectOption('circle');assert.equal((await points()).length,8);
  await page.locator('#patrolradius').fill('15');await page.getByRole('button',{name:'Generate route'}).click();assert.equal((await points()).length,8);
  const prior=(await points())[0];await page.getByRole('button',{name:'↓ waypoint 1',exact:true}).click();assert.deepEqual((await points())[1],prior);
  await page.getByRole('spinbutton',{name:'Waypoint 2 wait in seconds'}).fill('7');assert.equal((await points())[1].wait,7);
  await page.getByRole('button',{name:'Remove waypoint 8',exact:true}).click();assert.equal((await points()).length,7);
  await page.locator('#patrolmode').selectOption('back');await page.getByRole('button',{name:'Generate route'}).click();assert.equal((await points()).length,2);
  const dot=page.locator('#patrolsvg [data-index="0"]');const box=await dot.boundingBox();const map=await page.locator('#patrolsvg').boundingBox();
  const before=(await points())[0];await page.mouse.move(box.x+box.width/2,box.y+box.height/2);await page.mouse.down();await page.mouse.move(map.x+map.width*.55,map.y+map.height*.55,{steps:5});await page.mouse.up();assert.notDeepEqual((await points())[0],before);
  await page.locator('#patrolmode').selectOption('random');assert.equal((await points()).length,0);assert(await page.locator('#patrolpathcontrols').isHidden());
  await page.locator('#patrolmode').selectOption('stationary');assert.equal((await points()).length,0);
  assert.deepEqual(errors,[]);
  console.log('Browser: circle, radius, generation, reorder, waits, removal, back-and-forth, drag, roaming and stationary passed');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
