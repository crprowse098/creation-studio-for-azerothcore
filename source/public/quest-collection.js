/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(() => {
  'use strict';
  const el=id=>document.getElementById('cc-'+id), data=JSON.parse(el('data').textContent);
  const {zones,objectives,collections}=data, sources=new Map(), W=1002,H=668, NS='http://www.w3.org/2000/svg';
  const map=el('map'), zone=el('zone'), obj=el('objective'), fld=el('field'), col=el('collection');
  const say=s=>el('status').textContent=s;
  let ci=-1,fi=-1,si=-1,draw=null,drag=null,pan=false,view={x:0,y:0,w:W,h:H},searchRequest=0,npcRequest=0,npcs=[];
  const c=()=>collections[ci], f=()=>c()?.fields[fi], p=()=>f()?.spawns[si], z=()=>zones[zone.value];
  const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
  const number=(v,a,b)=>v!==''&&v!==null&&Number.isFinite(Number(v))&&Number(v)>=a&&Number(v)<=b;
  const integral=(v,a,b)=>number(v,a,b)&&Number.isInteger(Number(v));
  const addOption=(e,title,value)=>e.add(new Option(title,value));
  function appearanceOption(v){
    const id=Number(v.entry),display=Number(v.displayId);
    if(!integral(id,1,899999)||!integral(display,1,2147483647))return;
    if(!sources.has(String(id)))addOption(el('appearance'),v.name+' (#'+id+' · display '+display+' · standard interaction)',id);
    sources.set(String(id),{source:id,display});
  }
  function savedAppearance(){
    const v=c();if(!v)return;
    const source=v.source||data.legacySources?.[v.slot];
    if(source){appearanceOption({entry:source,displayId:v.display,name:'Saved appearance'});el('appearance').value=String(source);}
  }
  function resetAppearances(){
    sources.clear();el('appearance').replaceChildren(new Option('Choose an appearance',''));savedAppearance();
  }
  for(const o of objectives)addOption(obj,`Item ${o.slot}: ${o.name} (#${o.item}) · need ${o.count}`,o.slot);
  window.CSZoneSelector.populate(zone,zones);
  if(zones[data.suggestedZone])zone.value=data.suggestedZone;
  if(!z()){say('No outdoor zone maps.');return;}
  const toScreen=v=>[W*(v.y-z().y1)/(z().y2-z().y1),H*(v.x-z().x1)/(z().x2-z().x1)];
  const toWorld=(u,v)=>({x:z().x1+v/H*(z().x2-z().x1),y:z().y1+u/W*(z().y2-z().y1)});
  function inZone(v){return number(v.x,Math.min(z().x1,z().x2),Math.max(z().x1,z().x2))&&number(v.y,Math.min(z().y1,z().y2),Math.max(z().y1,z().y2));}
  function point(v,round=false){
    if(!inZone(v))return null;
    const x=Number(v.x),y=Number(v.y);
    return round?{x:clamp(Math.round(x),Math.ceil(Math.min(z().x1,z().x2)),Math.floor(Math.max(z().x1,z().x2))),y:clamp(Math.round(y),Math.ceil(Math.min(z().y1,z().y2)),Math.floor(Math.max(z().y1,z().y2)))}:{x:Number(x.toFixed(5)),y:Number(y.toFixed(5))};
  }
  function inside(poly,x,y){
    let yes=false;
    for(let i=0,j=poly.length-1;i<poly.length;j=i++){
      const a=poly[j],b=poly[i],cross=(x-a.x)*(b.y-a.y)-(y-a.y)*(b.x-a.x);
      if(Math.abs(cross)<1e-7&&x>=Math.min(a.x,b.x)&&x<=Math.max(a.x,b.x)&&y>=Math.min(a.y,b.y)&&y<=Math.max(a.y,b.y))return true;
      if((a.y>y)!==(b.y>y)&&x<(b.x-a.x)*(y-a.y)/(b.y-a.y)+a.x)yes=!yes;
    }return yes;
  }
  const cross=(a,b,c)=>(b.x-a.x)*(c.y-a.y)-(b.y-a.y)*(c.x-a.x);
  function on(a,b,c){return cross(a,b,c)===0&&c.x>=Math.min(a.x,b.x)&&c.x<=Math.max(a.x,b.x)&&c.y>=Math.min(a.y,b.y)&&c.y<=Math.max(a.y,b.y);}
  function intersects(a,b,c,d){const u=cross(a,b,c),v=cross(a,b,d),w=cross(c,d,a),t=cross(c,d,b);return (u*v<0&&w*t<0)||on(a,b,c)||on(a,b,d)||on(c,d,a)||on(c,d,b);}
  function validPolygon(poly){
    if(poly.length<3||poly.length>24||new Set(poly.map(p=>p.x+':'+p.y)).size!==poly.length)return false;
    let area=0;const n=poly.length;
    for(let i=0;i<n;i++){const a=poly[i],b=poly[(i+1)%n];area+=a.x*b.y-a.y*b.x;for(let j=i+2;j<n;j++){if(i===0&&j===n-1)continue;if(intersects(a,b,poly[j],poly[(j+1)%n]))return false;}}
    return Math.abs(area)>=2;
  }
  function svg(parent,tag,attrs){
    const e=document.createElementNS(NS,tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,String(v));parent.append(e);return e;
  }
  const units=()=>1/Math.hypot(map.getScreenCTM()?.a||1,map.getScreenCTM()?.b||0);
  const eventPoint=e=>new DOMPoint(e.clientX,e.clientY).matrixTransform(map.getScreenCTM().inverse());
  function setView(x,y,w){w=clamp(w,W/32,W);const h=w*H/W;view={x:clamp(x,0,W-w),y:clamp(y,0,H-h),w,h};map.setAttribute('viewBox',[view.x,view.y,w,h].join(' '));el('zoom').textContent=Math.round(W/w*100)+'%';render();}
  function zoom(factor,a={x:view.x+view.w/2,y:view.y+view.h/2}){const w=clamp(view.w/factor,W/32,W),r=w/view.w;setView(a.x-(a.x-view.x)*r,a.y-(a.y-view.y)*r,w);}
  function fit(poly){if(!poly?.length)return;const s=poly.map(toScreen),xs=s.map(v=>v[0]),ys=s.map(v=>v[1]),a=Math.min(...xs),b=Math.max(...xs),d=Math.min(...ys),e=Math.max(...ys);const w=clamp(Math.max((b-a)*1.5,(e-d)*W/H*1.5,W/24),W/32,W);setView((a+b-w)/2,(d+e-w*H/W)/2,w);}
  function render(){
    const group=el('layer');group.replaceChildren();const u=units();
    if(el('npcs').checked)for(const n of npcs){
      const [cx,cy]=toScreen(n);if(cx<view.x||cx>view.x+view.w||cy<view.y||cy>view.y+view.h)continue;
      const dot=svg(group,'circle',{cx,cy,r:4*u,fill:n.roles.includes('ender')?'#f6c76d':n.roles.includes('starter')?'#38dfc2':'#50c878',stroke:'#102033','stroke-width':1,'vector-effect':'non-scaling-stroke'});
      svg(dot,'title',{}).textContent=n.name+' (#'+n.entry+', GUID '+n.guid+')';
    }
    if(c())c().fields.forEach((field,i)=>{
      if(String(field.zone)!==zone.value)return;
      const active=i===fi&&!draw,s=field.polygon.map(toScreen),color=active?'#e8c472':'#66b4ee';
      svg(group,'polygon',{points:s.map(a=>a.join(',')).join(' '),fill:color,'fill-opacity':.19,stroke:color,'stroke-width':2,'vector-effect':'non-scaling-stroke','pointer-events':'none'});
      if(active)s.forEach(([cx,cy],k)=>svg(group,'rect',{x:cx-5*u,y:cy-5*u,width:10*u,height:10*u,fill:color,stroke:'#101722','stroke-width':1.5,'vector-effect':'non-scaling-stroke','data-corner':k}));
      field.spawns.forEach((v,j)=>{const [cx,cy]=toScreen(v),chosen=active&&si===j,g=svg(group,'g',active?{'data-spawn':j}:{'pointer-events':'none'});svg(g,'circle',{cx,cy,r:(chosen?8:5)*u,fill:chosen?'#ffdc86':'#c69257',stroke:'#14202b','stroke-width':1.7,'vector-effect':'non-scaling-stroke'});const delta=12*u;svg(g,'line',{x1:cx,y1:cy,x2:cx-Math.sin(v.orientation)*delta,y2:cy-Math.cos(v.orientation)*delta,stroke:'#f9e3b5','stroke-width':2,'vector-effect':'non-scaling-stroke'});svg(g,'title',{}).textContent=field.name+' · Object '+(j+1)+(v.respawn?' · '+v.respawn+'s':'');});
    });
    if(draw){const pts=draw.map(toScreen);if(pts.length)svg(group,pts.length>=3?'polygon':'polyline',{points:pts.map(a=>a.join(',')).join(' '),fill:'#94efb5','fill-opacity':.16,stroke:'#94efb5','stroke-dasharray':'5 4','stroke-width':2,'vector-effect':'non-scaling-stroke','pointer-events':'none'});pts.forEach(([cx,cy])=>svg(group,'circle',{cx,cy,r:5*u,fill:'#94efb5','pointer-events':'none'}));}
  }
  async function loadZone(){
    const seq=++npcRequest;npcs=[];el('image').setAttribute('href','?placement_api=image&zone='+encodeURIComponent(zone.value));setView(0,0,W);el('npc-status').textContent='Loading quest NPCs…';
    try{const res=await fetch('?quest_poi_npcs=1&quest='+encodeURIComponent(data.quest)+'&zone='+encodeURIComponent(zone.value),{cache:'no-store',credentials:'same-origin'}),v=await res.json();if(seq!==npcRequest)return;if(!res.ok||!Array.isArray(v.spawns))throw new Error('lookup');
      npcs=v.spawns.filter(n=>n.roles?.some(r=>['starter','ender','giver'].includes(r)));el('npc-status').textContent=npcs.length+' NPC locations'+(v.limited?' · truncated':'');render();
    }catch(e){if(seq===npcRequest)el('npc-status').textContent='NPC lookup unavailable; placement still works.';}
  }
  el('npcs').onchange=render;
  function sync(){
    const current=ci;col.replaceChildren();addOption(col,'Select saved collection','-1');
    collections.forEach((v,i)=>addOption(col,'Objective '+v.slot+' · '+v.name,i));col.value=String(current);
    fld.replaceChildren();addOption(fld,'Select field','-1');(c()?.fields||[]).forEach((v,i)=>addOption(fld,v.name+' · '+v.spawns.length+' objects',i));fld.value=String(fi);
    el('field-name').disabled=!f()&&!draw;
    el('field-name').value=draw?draw.name:(f()?.name||'');
    el('mode').textContent=draw?'DRAWING FIELD — click map corners, then Finish field.':f()?'PLACING OBJECTS — click inside the selected field to add a collectible.':c()?'Choose a zone and click Draw new field.':'Configure a collection to begin.';
    el('mode').classList.toggle('cc-mode-drawing',!!draw);
    const total=collections.reduce((a,v)=>a+v.fields.reduce((s,g)=>s+g.spawns.length,0),0);
    const count=c()?.fields.reduce((s,g)=>s+g.spawns.length,0)||0, o=objectives.find(v=>v.slot===c()?.slot);
    el('count').textContent=(o?'Required: '+o.count+' · ':'')+count+' objects in objective · '+total+' quest placements';
    el('fields-summary').textContent=c()?.fields.map(v=>v.name+': '+v.spawns.length+' objects').join(' · ')||'No collection fields yet.';
    el('delete-spawn').disabled=!p();el('delete-field').disabled=!f()||!!draw;el('draw').disabled=!c()||!!draw;el('finish').disabled=!draw;el('undo').disabled=!draw;el('cancel').disabled=!draw;
    el('use').disabled=!f()||!!draw;el('remove').disabled=!c()||!!draw;
    el('json').value=JSON.stringify(collections);render();
  }
  function choose(i){
    if(draw){say('Finish or cancel the field drawing first.');sync();return;}
    ci=i;fi=-1;si=-1;
    if(c()){obj.value=String(c().slot);el('name').value=c().name;el('respawn').value=c().respawn;resetAppearances();if(c().fields.length)chooseField(0);}
    else{el('name').value='';el('respawn').value=60;resetAppearances();}
    sync();
  }
  function chooseField(i){
    if(draw){say('Finish or cancel the current field drawing.');sync();return;}
    fi=i;si=-1;
    if(f()){if(zone.value!==String(f().zone)){zone.value=String(f().zone);loadZone();}fit(f().polygon);}
    sync();
  }
  function selectSpawn(i){si=i;if(p()){el('x').value=p().x;el('y').value=p().y;el('facing').value=(p().orientation*180/Math.PI).toFixed(2);el('override').value=p().respawn;}sync();}
  async function search(){
    const seq=++searchRequest,term=el('query').value.trim();if(!term){say('Enter an appearance name or entry.');return;}
    try{const res=await fetch('?cc_appearance=1&term='+encodeURIComponent(term),{credentials:'same-origin',cache:'no-store'});const arr=await res.json();if(seq!==searchRequest)return;if(!res.ok||!Array.isArray(arr))throw new Error('Appearance lookup failed.');
      resetAppearances();
      for(const v of arr)appearanceOption(v);
      if(!c()&&arr.length&&sources.has(String(arr[0].entry)))el('appearance').value=String(arr[0].entry);
      say(arr.length+' appearances found.');
    }catch(e){say(e.message);}
  }
  el('search').onclick=search;el('query').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();search();}};
  el('create').onclick=()=>{
    if(draw){say('Finish or cancel the field drawing.');return;}
    const o=objectives.find(v=>String(v.slot)===obj.value),name=el('name').value.trim(),appearance=sources.get(el('appearance').value),respawn=el('respawn').value;
    if(!o||!name||!appearance||!integral(respawn,1,604800)){say('Select an active item objective, name, appearance and respawn time.');return;}
    let i=collections.findIndex(v=>v.slot===o.slot);
    if(i>=0){if(collections[i].item!==o.item){say('The item objective changed. Remove its old collection before creating a new one.');return;}Object.assign(collections[i],{name,...appearance,lock:43,respawn:Number(respawn)});}
    else{collections.push({slot:o.slot,item:o.item,...appearance,lock:43,name,respawn:Number(respawn),fields:[]});i=collections.length-1;}
    choose(i);if(!c().fields.length)startDraw();else say('Collection updated. Draw another field or edit the existing layout.');
  };
  col.onchange=()=>choose(Number(col.value));fld.onchange=()=>chooseField(Number(fld.value));
  obj.onchange=()=>{if(draw){obj.value=String(c().slot);say('Finish or cancel the field drawing first.');return;}const o=objectives.find(v=>String(v.slot)===obj.value),i=collections.findIndex(v=>v.slot===o?.slot);if(i>=0)choose(i);else{choose(-1);el('name').value=o?.name||'';}};
  el('remove').onclick=()=>{if(c()&&confirm('Remove this objective’s collection fields and spawns from the saved layout? Published objects change only after publishing.')){collections.splice(ci,1);choose(-1);say('Collection removed from layout. Save to stage removal.');}};
  zone.onchange=()=>{if(draw){if(draw.length){zone.value=String(draw.zone);say('Finish or cancel the current field before changing zone.');return;}draw.zone=Number(zone.value);loadZone();sync();return;}fi=-1;si=-1;loadZone();sync();};
  function startDraw(){if(!c()||draw)return;if(collections.reduce((n,v)=>n+v.fields.length,0)>=16){say('16 native map markers per quest maximum.');return;}
    draw=[];draw.zone=Number(zone.value);draw.name='Field '+(c().fields.length+1);fi=-1;si=-1;
    if(pan){pan=false;map.classList.toggle('cc-pan',false);el('pan').setAttribute('aria-pressed','false');el('pan').textContent='Pan mode';}
    sync();say('Drawing active! Click corners around the outside of the field, then Finish field.');}
  el('draw').onclick=startDraw;
  el('finish').onclick=()=>{if(!draw||!validPolygon(draw)){say('Use 3–24 distinct corners in order without crossing edges.');return;}c().fields.push({name:el('field-name').value.trim()||('Field '+(c().fields.length+1)),zone:draw.zone,polygon:[...draw],spawns:[]});draw=null;chooseField(c().fields.length-1);say('Field created. Click inside to place collectible objects.');};
  el('undo').onclick=()=>{if(draw){draw.pop();render();}};
  el('cancel').onclick=()=>{draw=null;sync();say('Field drawing cancelled.');};
  el('field-name').oninput=()=>{if(draw)draw.name=el('field-name').value;};
  el('field-name').onchange=()=>{if(draw){draw.name=el('field-name').value.trim()||'Field '+(c().fields.length+1);}else if(f()){const name=el('field-name').value.trim();if(name){f().name=name;sync();}}};
  el('delete-field').onclick=()=>{if(f()&&confirm('Delete this field and its '+f().spawns.length+' placements?')){c().fields.splice(fi,1);fi=-1;si=-1;sync();say('Field removed.');}};
  function place(v,update=false){
    if(!f()||draw||String(f().zone)!==zone.value){say('Select or draw a collection field first.');return false;}
    const pt=point(v);
    if(!pt||!inside(f().polygon,pt.x,pt.y)){say('Object must remain inside the selected collection field.');return false;}
    const facing=el('facing').value,respawn=el('override').value;
    if(!number(facing,0,360)||!integral(respawn,0,604800)){say('Facing must be 0–360 degrees and respawn 0–604800 seconds.');return false;}
    if(collections.some((v,a)=>v.fields.some((g,b)=>String(zones[g.zone]?.map_id)===String(z().map_id)&&g.spawns.some((s,j)=>!(update&&a===ci&&b===fi&&j===si)&&s.x===pt.x&&s.y===pt.y)))){say('An object is already at that location.');return false;}
    if(!update&&collections.reduce((n,v)=>n+v.fields.reduce((m,g)=>m+g.spawns.length,0),0)>=500){say('500 placements per quest safety limit.');return false;}
    const record={...pt,orientation:Number(facing)*Math.PI/180,respawn:Number(respawn)};
    if(update&&p())f().spawns[si]=record;else{f().spawns.push(record);si=f().spawns.length-1;}selectSpawn(si);say('Object placed. Select another point or adjust this object.');return true;
  }
  el('use').onclick=()=>place({x:el('x').value,y:el('y').value},!!p());
  el('delete-spawn').onclick=()=>{if(p()){f().spawns.splice(si,1);si=-1;sync();say('Object removed.');}};
  el('deselect').onclick=()=>selectSpawn(-1);
  el('gps-use').onclick=()=>{const input=el('gps').value,read=k=>input.match(new RegExp('(?:^|\\s)'+k+'\\s*:\\s*([+-]?\\d+(?:\\.\\d+)?)','i'))?.[1];const x=read('X'),y=read('Y'),m=read('Map'),o=read('Orientation');if(x===undefined||y===undefined||(m!==undefined&&Number(m)!==Number(z().map_id))){say('GPS needs X/Y and must match the selected map.');return;}el('x').value=x;el('y').value=y;if(o!==undefined)el('facing').value=((Number(o)*180/Math.PI)%360+360)%360;fit([{x:Number(x),y:Number(y)}]);say('GPS coordinates loaded. Use Place / update object.');};
  map.addEventListener('wheel',e=>{e.preventDefault();zoom(e.deltaY<0?1.3:1/1.3,eventPoint(e));},{passive:false});
  map.addEventListener('pointerdown',e=>{if(drag||![0,1].includes(e.button))return;const t=e.target.closest?.('[data-corner],[data-spawn]');drag={id:e.pointerId,x:e.clientX,y:e.clientY,v:{...view},u:units(),pan:pan||e.button===1,corner:t?.dataset.corner,spawn:t?.dataset.spawn,moved:false};map.setPointerCapture(e.pointerId);});
  map.addEventListener('pointermove',e=>{
    const v=eventPoint(e),w=toWorld(v.x,v.y);el('cursor').textContent='X '+w.x.toFixed(2)+' · Y '+w.y.toFixed(2);
    if(!drag||drag.id!==e.pointerId)return;
    const dx=e.clientX-drag.x,dy=e.clientY-drag.y;if(Math.hypot(dx,dy)>4)drag.moved=true;if(!drag.moved)return;
    if(!drag.pan&&drag.corner!==undefined&&f()){
      const pt=point(w,true),poly=f().polygon.map(v=>({...v}));if(pt){poly[Number(drag.corner)]=pt;if(validPolygon(poly)&&f().spawns.every(s=>inside(poly,s.x,s.y))){f().polygon=poly;sync();}else say('Field corner cannot cross an edge or leave a collectible outside.');}
    }else if(!drag.pan&&drag.spawn!==undefined&&f()){
      const index=Number(drag.spawn),pt=point(w);if(pt&&inside(f().polygon,pt.x,pt.y)&&!collections.some((v,a)=>v.fields.some((g,b)=>String(zones[g.zone]?.map_id)===String(z().map_id)&&g.spawns.some((s,j)=>!(a===ci&&b===fi&&j===index)&&s.x===pt.x&&s.y===pt.y)))){Object.assign(f().spawns[index],pt);selectSpawn(index);}else say('Move the object within its field and away from other objects.');
    }else{map.classList.add('cc-drag');setView(drag.v.x-dx*drag.u,drag.v.y-dy*drag.u,drag.v.w);}
  });
  function end(e,cancel=false){if(!drag||drag.id!==e.pointerId)return;const d=drag;drag=null;map.classList.remove('cc-drag');if(map.hasPointerCapture(e.pointerId))map.releasePointerCapture(e.pointerId);if(cancel||d.pan||d.moved)return;if(d.spawn!==undefined){selectSpawn(Number(d.spawn));return;}if(d.corner!==undefined)return;const v=eventPoint(e),w=toWorld(v.x,v.y);
    if(draw){const q=point(w,true);if(q&&draw.length<24&&!draw.some(v=>v.x===q.x&&v.y===q.y)){draw.push(q);render();}else say('Duplicate or invalid corner, or 24-corner limit.');}
    else place(w,false);
  }
  map.addEventListener('pointerup',e=>end(e));map.addEventListener('pointercancel',e=>end(e,true));map.addEventListener('lostpointercapture',()=>{drag=null;map.classList.remove('cc-drag');});
  el('zoom-in').onclick=()=>zoom(1.5);el('zoom-out').onclick=()=>zoom(1/1.5);el('reset').onclick=()=>setView(0,0,W);el('center').onclick=()=>fit(f()?.polygon||draw);
  el('pan').onclick=()=>{pan=!pan;map.classList.toggle('cc-pan',pan);el('pan').setAttribute('aria-pressed',String(pan));el('pan').textContent=pan?'Pan mode: on':'Pan mode';};
  const editor=el('editor');function expand(on){editor.classList.toggle('cc-expanded',on);document.body.classList.toggle('cc-expanded-body',on);el('expand').textContent=on?'Exit full screen':'Full screen';requestAnimationFrame(render);}
  el('expand').onclick=()=>expand(!editor.classList.contains('cc-expanded'));document.addEventListener('keydown',e=>{if(e.key==='Escape'&&editor.classList.contains('cc-expanded'))expand(false);});
  if(window.ResizeObserver)new ResizeObserver(render).observe(map);
  el('form').addEventListener('cs:recover-finish',e=>{
    const r=e.detail.rows.find(r=>r.key==='collections'&&r.type==='hidden');if(!r)return;
    try{const a=JSON.parse(r.value);if(!Array.isArray(a)||!a.every(v=>v&&Array.isArray(v.fields)&&v.fields.every(f=>f&&Array.isArray(f.polygon)&&Array.isArray(f.spawns))))return;
      collections.splice(0,collections.length,...a);draw=null;choose(a.length?0:-1);e.detail.restored.add(r);
    }catch{}
  });
  el('form').addEventListener('submit',e=>{if(draw||collections.some(v=>!v.fields.length||v.fields.some(f=>!f.spawns.length))){e.preventDefault();say('Finish drawing and place at least one object inside every field, or remove empty fields.');return;}el('json').value=JSON.stringify(collections);});
  loadZone();if(collections.length)choose(0);else{choose(-1);el('name').value=objectives[0]?.name||'';}
})();
