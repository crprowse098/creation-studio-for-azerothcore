/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(()=>{
'use strict';
const kinds={hostile:['Hostile','#ef5e65'],friendly:['Friendly','#55d58e'],neutral:['Neutral','#e9bf52'],custom:['Custom range','#b78af5'],mixed:['Faction dependent','#f49d52'],unknown:['Unknown','#c1c9d3']};
const markerColor=k=>kinds[k]?.[1]||'#e0e5eb';
const reaction=r=>kinds[r.reaction]?.[0]||'Unknown';
const kind=r=>r.custom?'custom':Object.hasOwn(kinds,r.reaction)?r.reaction:'unknown';
function uv(r,z){return [(Number(r.y)-z.y1)/(z.y2-z.y1),(Number(r.x)-z.x1)/(z.x2-z.x1)];}
function match(r,filter){
 const term=filter.term.trim().toLowerCase();
 return filter.kinds.has(kind(r))&&(!term||(String(r.id)===term||String(r.name).toLowerCase().includes(term)))&&
 (!filter.area||Number(r.areaId)===Number(filter.area))&&(!filter.level||Number(r.minlevel)<=Number(filter.level)+9&&Number(r.maxlevel)>=Number(filter.level));
}
function cluster(rows,z,rect,zoom){
 const cells=new Map(),size=zoom>=12?10:Math.max(18,36/Math.sqrt(zoom));
 for(const r of rows){
  const [u,v]=uv(r,z);if(!Number.isFinite(u)||!Number.isFinite(v)||u<0||u>1||v<0||v>1)continue;
  const x=rect.x+u*rect.w,y=rect.y+v*rect.h;
  const key=Math.floor(x/size)+':'+Math.floor(y/size);
  let c=cells.get(key);if(!c){c={rows:[],x:0,y:0,kind:kind(r)};cells.set(key,c);}
  if(c.kind!==kind(r))c.kind='cluster';c.rows.push(r);c.x+=x;c.y+=y;
 }
 return Array.from(cells.values(),c=>({...c,x:c.x/c.rows.length,y:c.y/c.rows.length,r:c.rows.length>1?Math.min(17,9+Math.log2(c.rows.length)):4.5}));
}
function grouped(rows){const entries=new Map();for(const r of rows){let v=entries.get(String(r.id));if(!v){v={row:r,count:0};entries.set(String(r.id),v);}v.count++;}return Array.from(entries.values()).sort((a,b)=>String(a.row.name).localeCompare(String(b.row.name),undefined,{numeric:true})||Number(a.row.id)-Number(b.row.id));}
if(typeof module!=='undefined'&&module.exports){module.exports={uv,match,cluster,grouped,kind};return;}
const root=document.getElementById('sx-root');if(!root)return;
const $=id=>document.getElementById(id),config=JSON.parse($('sx-config').textContent),zones=config.zones,refs=config.refs||{},names=new Map((refs.zones||[]).map(z=>[Number(z.id),z.name]));
const canvas=$('sx-canvas'),ctx=canvas.getContext('2d'),map=$('sx-map'),tip=$('sx-tooltip'),list=$('sx-list'),details=$('sx-details'),stage=$('sx-viewer-stage'),model=$('sx-model');
const embedded=root.dataset.embedded==='1',viewer=root.dataset.viewer==='1';
let rows=[],visible=[],cells=[],selected=null,zoneId='',image=null,zoom=1,panX=0,panY=0,loadSeq=0,detailSeq=0,drag=null,moved=false,w=0,h=0,more=false,maxList=100,clusterRows=null;
const enabled=new Set(Object.keys(kinds)),ranks={0:'Normal',1:'Elite',2:'Rare elite',3:'World boss',4:'Rare'};
const qualities=['#9d9d9d','#f5f5f5','#1eff00','#439ef5','#b56af2','#ff9b43','#e6cc80','#e6cc80'];
const elem=(tag,text,parent)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(parent)parent.append(n);return n;};
const opt=(s,value,label)=>{const o=elem('option',label,s);o.value=value;return o;};
const btn=(parent,text,fn)=>{const b=elem('button',text,parent);b.type='button';b.onclick=fn;return b;};
const mapNames={0:'Eastern Kingdoms',1:'Kalimdor',530:'Outland / expansion maps',571:'Northrend'};
const areaName=id=>names.get(Number(id))||(Number(id)?'Area '+id:'Unclassified');
for(const m of [...new Set(Object.values(zones).map(z=>Number(z.map_id)))].sort((a,b)=>a-b))opt($('sx-continent'),m,mapNames[m]||refs.maps?.[m]||'Map '+m);
function setZones(preferred){const s=$('sx-zone');s.replaceChildren();Object.entries(zones).filter(([,z])=>Number(z.map_id)===Number($('sx-continent').value)).sort((a,b)=>a[1].name.localeCompare(b[1].name)).forEach(([id,z])=>opt(s,id,z.name));if([...s.options].some(o=>o.value===String(preferred)))s.value=String(preferred);}
function setAreas(){const s=$('sx-area');s.replaceChildren();opt(s,'','All areas');for(const id of [...new Set(rows.map(r=>Number(r.areaId)))].sort((a,b)=>areaName(a).localeCompare(areaName(b))))opt(s,id,areaName(id));}
for(const [k,[label,color]] of Object.entries(kinds)){const l=elem('label',undefined,$('sx-legend')),c=elem('input',undefined,l);c.type='checkbox';c.checked=true;const dot=elem('span',undefined,l);dot.className='sx-dot';dot.style.background=color;l.append(document.createTextNode(label));c.onchange=()=>{c.checked?enabled.add(k):enabled.delete(k);filter();};}
async function api(params){const r=await fetch('?'+new URLSearchParams(params),{cache:'no-store'});if(!r.ok)throw new Error('Lookup failed');return r.json();}
function mapRect(){if(!image||!image.naturalWidth)return null;const scale=Math.min(w/image.naturalWidth,h/image.naturalHeight)*zoom;const iw=image.naturalWidth*scale,ih=image.naturalHeight*scale;return {x:(w-iw)/2+panX,y:(h-ih)/2+panY,w:iw,h:ih};}
function clampPan(){const r=mapRect();if(!r)return;panX=Math.max(-Math.max(0,(r.w-w)/2),Math.min(Math.max(0,(r.w-w)/2),panX));panY=Math.max(-Math.max(0,(r.h-h)/2),Math.min(Math.max(0,(r.h-h)/2),panY));}
function draw(){
 if(!w||!h)return;ctx.clearRect(0,0,w,h);cells=[];const rect=mapRect();if(!rect)return;ctx.drawImage(image,rect.x,rect.y,rect.w,rect.h);
 cells=cluster(visible,zones[zoneId],rect,zoom).filter(c=>c.x>=-20&&c.x<=w+20&&c.y>=-20&&c.y<=h+20);
 for(const c of cells){const active=selected&&c.rows.some(r=>String(r.id)===String(selected.id));ctx.beginPath();ctx.arc(c.x,c.y,c.r,0,Math.PI*2);ctx.fillStyle=c.rows.length>1?'#14202de8':markerColor(c.kind);ctx.fill();ctx.lineWidth=active?3:1.5;ctx.strokeStyle=active?'#ffffff':c.rows.length>1?markerColor(c.kind):'#18202b';ctx.stroke();if(c.rows.length>1){ctx.fillStyle='#fff';ctx.font='bold 11px system-ui';ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillText(c.rows.length,c.x,c.y);}}
}
function resize(){const r=map.getBoundingClientRect();w=r.width;h=r.height;const dpr=Math.min(2,window.devicePixelRatio||1);canvas.width=Math.round(w*dpr);canvas.height=Math.round(h*dpr);ctx.setTransform(dpr,0,0,dpr,0,0);clampPan();draw();}
new ResizeObserver(resize).observe(map);
function filter(){visible=rows.filter(r=>match(r,{term:$('sx-search').value,area:$('sx-area').value,level:$('sx-level').value,kinds:enabled}));clusterRows=null;maxList=100;hideTip();draw();renderList();$('sx-status').textContent=visible.length.toLocaleString()+' matching / '+rows.length.toLocaleString()+' loaded spawns'+(more?' — capped at 20,000; counts may be incomplete.':'')+' · Click a cluster to zoom, or choose from the list.';}
function renderList(){const source=clusterRows||visible,entries=clusterRows?source.map(row=>({row,count:1})):grouped(source);list.replaceChildren();$('sx-list-title').textContent=clusterRows?'Creatures in selected cluster':'Creatures in selected area';$('sx-list-status').textContent=(clusterRows?grouped(source).length:entries.length)+' creature types · '+source.length+' spawn locations';if(clusterRows)btn(list,'Back to filtered zone',()=>{clusterRows=null;maxList=100;renderList();});for(const v of entries.slice(0,maxList)){const r=v.row,b=btn(list,undefined,()=>select(r));b.className='sx-list-row'+(selected&&(clusterRows?String(r.guid)===String(selected.guid):String(r.id)===String(selected.id))?' selected':'');const dot=elem('span',undefined,b);dot.className='sx-dot';dot.style.background=kinds[kind(r)][1];const wrap=elem('span',undefined,b);elem('strong',r.name,wrap);elem('small','Entry '+r.id+' · '+(clusterRows?'GUID '+r.guid:v.count+' spawns')+' · '+reaction(r),wrap);}if(!entries.length)elem('p','No matching creatures.',list);$('sx-more').hidden=entries.length<=maxList;}
$('sx-more').onclick=()=>{maxList+=100;renderList();};
function clearSelection(){detailSeq++;selected=null;details.replaceChildren(elem('h2','Creature details'),elem('p','Click a creature marker or choose from the list.'));stage.replaceChildren(elem('p',viewer?'Select a creature to preview.':'3D preview requires the Complete profile.'));model.hidden=true;model.replaceChildren();}
async function load(){
 const seq=++loadSeq;zoneId=$('sx-zone').value;rows=[];visible=[];clusterRows=null;more=false;clearSelection();setAreas();zoom=1;panX=panY=0;hideTip();image=null;draw();renderList();
 $('sx-status').textContent='Loading zone…';
 const im=new Image();im.onload=()=>{if(seq===loadSeq){image=im;resize();}};im.onerror=()=>{if(seq===loadSeq)$('sx-status').textContent='Map image unavailable. Creature list may still be used.';};im.src='?placement_api=image&zone='+encodeURIComponent(zoneId);
 try{const data=await api({spawn_explorer_api:'markers',zone:zoneId});if(seq!==loadSeq)return;rows=data.rows;more=data.truncated;setAreas();filter();}
 catch{if(seq===loadSeq)$('sx-status').textContent='Unable to load spawns. Check server logs and map installation.';}
}
function hideTip(){tip.hidden=true;}
function hit(x,y){let best=null,dist=Infinity;for(const c of cells){const d=Math.hypot(x-c.x,y-c.y);if(d<=Math.max(10,c.r+3)&&d<dist){best=c;dist=d;}}return best;}
function hover(e){const r=canvas.getBoundingClientRect(),x=e.clientX-r.left,y=e.clientY-r.top,c=hit(x,y);if(!c){hideTip();canvas.style.cursor='grab';return;}canvas.style.cursor='pointer';tip.replaceChildren();if(c.rows.length>1){elem('strong',c.rows.length+' spawn locations',tip);elem('span','Click to zoom or inspect',tip);}else{const p=c.rows[0];elem('strong',p.name,tip);elem('span','Entry ID: '+p.id,tip);elem('span',reaction(p),tip).style.color=kinds[p.reaction]?.[1]||kinds.unknown[1];}tip.hidden=false;tip.style.left=Math.max(4,Math.min(x+12,w-tip.offsetWidth-5))+'px';tip.style.top=Math.max(4,Math.min(y+12,h-tip.offsetHeight-5))+'px';}
function zoomTo(value,x=w/2,y=h/2){const old=mapRect();if(!old)return;const u=(x-old.x)/old.w,v=(y-old.y)/old.h;zoom=Math.max(1,Math.min(16,value));const rect=mapRect();panX+=x-(rect.x+u*rect.w);panY+=y-(rect.y+v*rect.h);clampPan();hideTip();draw();}
function zoomCluster(c){const old=mapRect();if(!old)return;const u=(c.x-old.x)/old.w,v=(c.y-old.y)/old.h;zoom=Math.min(16,zoom*2);const r=mapRect();panX+=w/2-(r.x+u*r.w);panY+=h/2-(r.y+v*r.h);clampPan();draw();}
$('sx-plus').onclick=()=>zoomTo(zoom*1.5);$('sx-minus').onclick=()=>zoomTo(zoom/1.5);$('sx-reset').onclick=()=>{zoom=1;panX=panY=0;hideTip();draw();};
canvas.addEventListener('pointerdown',e=>{if(e.button!==0)return;moved=false;drag={x:e.clientX,y:e.clientY,px:panX,py:panY};canvas.setPointerCapture(e.pointerId);});
canvas.addEventListener('pointermove',e=>{if(drag){const dx=e.clientX-drag.x,dy=e.clientY-drag.y;if(Math.abs(dx)+Math.abs(dy)>5)moved=true;if(moved){panX=drag.px+dx;panY=drag.py+dy;clampPan();hideTip();draw();return;}}hover(e);});
canvas.addEventListener('pointerleave',hideTip);
canvas.addEventListener('pointercancel',()=>{drag=null;moved=true;hideTip();});
canvas.addEventListener('pointerup',e=>{if(!drag)return;drag=null;if(moved)return;const r=canvas.getBoundingClientRect(),c=hit(e.clientX-r.left,e.clientY-r.top);if(!c)return;hideTip();if(c.rows.length===1){clusterRows=null;select(c.rows[0]);}else{clusterRows=c.rows;maxList=100;renderList();if(zoom<16){zoomCluster(c);}else $('sx-list').scrollIntoView({block:'nearest',behavior:'smooth'});}});
canvas.addEventListener('wheel',e=>{if(e.ctrlKey||e.metaKey||zoom===1&&e.deltaY>0)return;e.preventDefault();const r=canvas.getBoundingClientRect();zoomTo(zoom*(e.deltaY<0?1.2:1/1.2),e.clientX-r.left,e.clientY-r.top);},{passive:false});
function stat(parent,label,value){const box=elem('div',undefined,parent);box.className='sx-stat';elem('small',label,box);elem('strong',String(value??'—'),box);}
function preview(models,entry){model.replaceChildren();model.hidden=true;stage.replaceChildren();if(!viewer){elem('p','3D preview requires the Complete profile.',stage);return;}if(!models?.length){elem('p','No display model available.',stage);return;}for(const id of models)opt(model,id,'Display #'+id);model.hidden=false;const frame=elem('iframe',undefined,stage);frame.title='Interactive 3D creature preview';frame.allowFullscreen=true;const set=()=>frame.src='creature-preview.php?display='+encodeURIComponent(model.value)+(entry?'&entry='+encodeURIComponent(entry):'');model.onchange=set;set();}
function lootView(data){elem('h3','Possible loot',details);if(!data.loot.rows.length){elem('p',data.loot.unavailable?'Loot lookup unavailable. Check server logs.':'No direct or resolved referenced creature loot found.',details).className='muted';return;}const wrap=elem('div',undefined,details);wrap.className='sx-table';const table=elem('table',undefined,wrap),thead=elem('thead',undefined,table),hr=elem('tr',undefined,thead);for(const name of ['Item','Row chance','Qty'])elem('th',name,hr);const body=elem('tbody',undefined,table);for(const r of data.loot.rows){const tr=elem('tr',undefined,body),td=elem('td',undefined,tr);if(Number(r.displayid)>0){const img=elem('img',undefined,td);img.className='sx-loot-icon';img.dataset.csItem=String(r.Item);img.tabIndex=0;img.loading='lazy';img.alt='Item details';img.src='?ic_icon='+encodeURIComponent(r.displayid);img.onerror=()=>img.remove();}const n=elem('span',r.name||'Item #'+r.Item,td);n.className='sx-loot-name';n.style.color=qualities[r.Quality]||'';const notes=elem('small',' #'+r.Item+' · '+r.source+(Number(r.QuestRequired)?' · Quest required':'')+(Number(r.GroupId)?' · Group '+r.GroupId:'')+(Number(r.LootMode)!==1?' · Mode '+r.LootMode:''),td);notes.style.display='block';notes.className='muted';elem('td',Number(r.Chance)===0&&Number(r.GroupId)>0?'Group roll':r.Chance+'%',tr);elem('td',r.MinCount===r.MaxCount?String(r.MinCount):r.MinCount+' – '+r.MaxCount,tr);}
 elem('p','Raw database chances, not final probabilities. Reference rolls, loot groups, conditions, rates, quest eligibility and scripts may change actual drops.'+(data.loot.truncated?' Reference expansion was capped.':''),details).className='muted';}
function addObjective(r){if(Number(r.id)>2147483647){alert('Entry outside quest objective range.');return;}if(embedded&&parent!==window){parent.postMessage({type:'cs-spawn-objective',entry:Number(r.id)},location.origin);}else{location.href='?view=editor&spawn_objective='+encodeURIComponent(r.id);}}
async function select(r){
 const seq=++detailSeq;selected=r;draw();renderList();details.replaceChildren(elem('h2',r.name),elem('p','Loading creature details…'));stage.replaceChildren(elem('p','Loading preview…'));model.hidden=true;
 try{const d=await api({spawn_explorer_api:'detail',zone:zoneId,guid:r.guid});if(seq!==detailSeq)return;details.replaceChildren();elem('h2',d.name,details);elem('strong',reaction(d),details).style.color=kinds[d.reaction]?.[1]||kinds.unknown[1];const stats=elem('div',undefined,details);stats.className='sx-stats';stat(stats,'Entry ID',d.id);stat(stats,'Spawn GUID',d.guid);stat(stats,'Level',d.minlevel===d.maxlevel?d.minlevel:d.minlevel+' – '+d.maxlevel);stat(stats,'Classification',ranks[d.rank]||'Rank '+d.rank);stat(stats,'Spawns in zone bounds',d.zone_count);stat(stats,'In filtered selection',visible.filter(x=>String(x.id)===String(d.id)).length+(more?' (loaded)':''));stat(stats,'Respawn',d.spawntimesecs+' sec');stat(stats,'Area',areaName(d.areaId));stat(stats,'Phase / spawn mask',d.phaseMask+' / '+d.spawnMask);stat(stats,'Money (copper)',d.mingold+' – '+d.maxgold);lootView(d);
 const ab=btn(details,'Find existing creature abilities',async()=>{ab.disabled=true;const content=elem('div',undefined,details);content.className='sx-abilities';elem('p','Finding abilities…',content);try{const a=await api({ref_api:'abilities',kind:'creature',id:d.id});if(seq!==detailSeq)return;content.replaceChildren();for(const item of a.rows)elem('p',item.name+' (#'+item.id+') · '+item.sources.join(', '),content);if(!a.rows.length)elem('p','No linked spells found.',content);for(const note of a.notes)elem('p',note,content).className='muted';}catch{content.replaceChildren(elem('p','Ability lookup unavailable.'));}});
 const objective=btn(details,embedded?'Use as quest objective':'Use as objective in new quest',()=>addObjective(d));objective.className='primary';objective.style.display='block';objective.style.marginTop='12px';preview(d.models,d.entry??d.id);
 }catch{if(seq===detailSeq){details.replaceChildren(elem('h2',r.name),elem('p','Could not load creature details.'));stage.replaceChildren(elem('p','Preview unavailable.'));}}
}
const preferred=zones[config.initial]?String(config.initial):Object.keys(zones)[0];$('sx-continent').value=String(zones[preferred].map_id);setZones(preferred);
$('sx-continent').onchange=()=>{setZones();load();};$('sx-zone').onchange=load;$('sx-area').onchange=filter;$('sx-level').onchange=filter;$('sx-search').oninput=filter;
load();
})();
