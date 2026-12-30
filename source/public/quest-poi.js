/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(() => {
  'use strict';
  const el = id => document.getElementById('poi-' + id);
  const {zones, objectives, markers, quest, suggestedZone, collectionMarkers=[]} = JSON.parse(el('data').textContent);
  const [zone, objective, kind, canvas] = ['zone','objective','kind','canvas'].map(el);
  const W=1002,H=668, maxZoom=32, ns='http://www.w3.org/2000/svg';
  const palette={giver:'#50c878',starter:'#38dfc2',ender:'#f6c76d',objective:'#ef777c'};
  const labels={giver:'Quest giver',starter:'This quest’s giver',ender:'Turn-in NPC',objective:'Objective spawn'};
  const clamp=(v,a,b)=>Math.max(a,Math.min(b,v));
  let points=[],edit=-1,spawns=[],selected='',request=0,drag=null,pan=false,view={x:0,y:0,w:W,h:H};
  const say=t=>el('status').textContent=t;
  for(const [id,title] of Object.entries(objectives))objective.add(new Option(title,id));
  window.CSZoneSelector.populate(zone,zones);
  if(markers.length&&zones[markers[0].zone])zone.value=markers[0].zone;
  else if(zones[suggestedZone])zone.value=suggestedZone;
  if(!zones[zone.value]){say('No usable zone maps.');return;}
  const z=()=>zones[zone.value];
  const bounds=()=>[Math.min(z().x1,z().x2),Math.max(z().x1,z().x2),Math.min(z().y1,z().y2),Math.max(z().y1,z().y2)];
  const toScreen=p=>[W*(p.y-z().y1)/(z().y2-z().y1),H*(p.x-z().x1)/(z().x2-z().x1)];
  const toWorld=(u,v)=>({x:z().x1+v/H*(z().x2-z().x1),y:z().y1+u/W*(z().y2-z().y1)});
  function snapped(p){
    const [a,b,c,d]=bounds();
    if(!Number.isFinite(p.x)||!Number.isFinite(p.y)||p.x<a-1e-7||p.x>b+1e-7||p.y<c-1e-7||p.y>d+1e-7)return null;
    return {x:clamp(Math.round(p.x),Math.ceil(a),Math.floor(b)),y:clamp(Math.round(p.y),Math.ceil(c),Math.floor(d))};
  }
  const same=(a,b)=>a.x===b.x&&a.y===b.y;
  function eventPoint(e){const matrix=canvas.getScreenCTM();return matrix?new DOMPoint(e.clientX,e.clientY).matrixTransform(matrix.inverse()):null;}
  function units(){const m=canvas.getScreenCTM();return m?1/Math.hypot(m.a,m.b):view.w/W;}
  function svg(parent,tag,attrs){
    const n=document.createElementNS(ns,tag);
    for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));
    parent.append(n);return n;
  }
  function setView(x,y,w){
    w=clamp(w,W/maxZoom,W);const h=w*H/W;
    view={x:clamp(x,0,W-w),y:clamp(y,0,H-h),w,h};
    canvas.setAttribute('viewBox',[view.x,view.y,w,h].join(' '));
    el('zoom-level').textContent=Math.round(W/w*100)+'%';
    el('zoom-in').disabled=w<=W/maxZoom+0.01;el('zoom-out').disabled=w>=W-0.01;
    drawMap();
  }
  function zoom(factor,p={x:view.x+view.w/2,y:view.y+view.h/2}){
    const w=clamp(view.w/factor,W/maxZoom,W),r=w/view.w;
    setView(p.x-(p.x-view.x)*r,p.y-(p.y-view.y)*r,w);
  }
  function fit(ps){
    if(!ps.length)return false;
    const screen=ps.map(toScreen),xs=screen.map(p=>p[0]),ys=screen.map(p=>p[1]);
    const minX=Math.min(...xs),maxX=Math.max(...xs),minY=Math.min(...ys),maxY=Math.max(...ys);
    const w=clamp(Math.max((maxX-minX)*1.5,(maxY-minY)*W/H*1.5,W/12),W/maxZoom,W);
    setView((minX+maxX-w)/2,(minY+maxY-w*H/W)/2,w);return true;
  }
  const roleTypes=n=>[...new Set(n.roles.map(r=>r.split(':')[0]))];
  const related=n=>roleTypes(n).some(r=>r!=='giver');
  const activeRoles=n=>['ender','starter','objective','giver'].filter(r=>roleTypes(n).includes(r)&&el('layer-'+r).checked);
  const roleText=n=>n.roles.map(r=>r.startsWith('objective:')?'Objective '+(Number(r.split(':')[1])+1):labels[r]||r).join(' · ');
  const npcLabel=n=>n.name+' (#'+n.entry+', '+(n.kind==='object'?'object ':'')+'GUID '+n.guid+')';
  const getSelected=()=>spawns.find(n=>n.key===selected);
  function shape(parent,p,color,working=false,index=-1){
    if(!p.length)return;
    const s=p.map(toScreen);
    if(s.length>1)svg(parent,s.length>=3?'polygon':'polyline',{points:s.map(a=>a.join(',')).join(' '),fill:s.length>=3?color:'none','fill-opacity':0.20,stroke:color,'stroke-width':2,'vector-effect':'non-scaling-stroke','stroke-dasharray':working?'6 4':'none','pointer-events':working?'none':'visiblePainted',...(working?{}:{'data-marker':index})});
    s.forEach(([cx,cy],i)=>svg(parent,'circle',{cx,cy,r:(working?7:5)*units(),fill:color,stroke:'#102033','stroke-width':2,'vector-effect':'non-scaling-stroke',...(working?{'data-point':i}:{'data-marker':index})}));
  }
  function drawMap(){
    const saved=el('saved-layer'),npc=el('npc-layer'),draft=el('draft-layer');
    saved.replaceChildren();npc.replaceChildren();draft.replaceChildren();
    if(el('layer-marker').checked)markers.forEach((m,i)=>{if(String(m.zone)===zone.value&&i!==edit)shape(saved,m.points,m.objective===-1?'#f6c76d':'#69c9f7',false,i);});
    const u=units();
    // Draw other givers first and selected/quest-related spawns on top.
    const visible=spawns.filter(n=>activeRoles(n).length).sort((a,b)=>(a.key===selected)-(b.key===selected)||Number(related(a))-Number(related(b)));
    for(const n of visible){
      const [cx,cy]=toScreen(n),r=(n.key===selected?8:5)*u;
      if(cx<view.x-r||cx>view.x+view.w+r||cy<view.y-r||cy>view.y+view.h+r)continue;
      const g=svg(npc,'g',{'data-spawn':n.key});
      if(n.key===selected)svg(g,'circle',{cx,cy,r:11*u,fill:'none',stroke:'#fff','stroke-width':2,'vector-effect':'non-scaling-stroke'});
      svg(g,'circle',{cx,cy,r,fill:palette[activeRoles(n)[0]],stroke:'#17212d','stroke-width':1.5,'vector-effect':'non-scaling-stroke'});
      svg(g,'title',{}).textContent=npcLabel(n)+' · '+roleText(n);
    }
    shape(draft,points,'#9bffb0',true);
  }
  function syncPoints(){
    el('points').textContent=points.length?points.map((p,i)=>(i+1)+': '+p.x+', '+p.y).join(' · '):'No points selected';
    el('undo').disabled=!points.length;el('add').textContent=edit<0?'Add marker':'Update marker';
    drawMap();
  }
  const collectionOwned=m=>collectionMarkers.some(g=>JSON.stringify(g)===JSON.stringify(m));
  function showLayout(){
    const list=el('list');list.replaceChildren();
    if(!markers.length)list.textContent='No map markers yet.';
    markers.forEach((m,i)=>{
      const row=document.createElement('div');row.className='poi-card';
      const title=document.createElement('p');title.textContent=(objectives[m.objective]||'Missing objective')+' · '+(zones[m.zone]?.texture||'Unavailable zone')+' · '+(m.points.length===1?'Point':m.points.length+' corners');row.append(title);
      if(collectionOwned(m)){const link=document.createElement('a');link.href='?view=collections&quest='+encodeURIComponent(quest);link.textContent='Edit in Collection Fields';row.append(link);list.append(row);return;}
      const actions=document.createElement('div');actions.className='poi-actions';row.append(actions);
      for(const [label,fn] of [['Edit',()=>beginEdit(i)],['Remove',()=>{if(edit>=0||points.length){say('Finish or cancel the working marker before removing another.');return;}markers.splice(i,1);showLayout();say('Marker removed from layout. Save to keep changes.');}]]){
        const b=document.createElement('button');b.type='button';b.textContent=label;b.addEventListener('click',fn);actions.append(b);
      }list.append(row);
    });
    el('json').value=JSON.stringify(markers);syncPoints();
  }
  function clear(){points=[];edit=-1;syncPoints();}
  function beginEdit(i){
    if(edit===i)return;
    if(edit>=0||points.length){say('Finish or cancel your current marker first.');return;}
    const m=markers[i];if(collectionOwned(m)){say('This polygon is managed in Collection Fields. Edit it there.');return;}if(!zones[m.zone]){say('Marker zone is unavailable.');return;}
    const changed=zone.value!==String(m.zone);
    edit=i;zone.value=m.zone;previousZone=zone.value;objective.value=m.objective;kind.value=m.points.length===1?'point':'area';points=m.points.map(p=>({...p}));
    if(changed)loadMap(false);fit(points);syncPoints();say('Drag green handles to move points. Update marker to keep edits.');
  }
  function selectPoint(p){el('x').value=p.x;el('y').value=p.y;}
  function addPoint(p){
    const q=snapped(p);
    if(!q){say('Coordinates must be within the selected zone.');return false;}
    if(kind.value==='point')points=[q];
    else if(points.length<24&&!points.some(v=>same(v,q)))points.push(q);
    else{say('Duplicate point or 24-corner limit.');return false;}
    selectPoint(q);syncPoints();say('Point set at '+q.x+', '+q.y+' (native markers use whole yards). Add / Update marker when ready.');return true;
  }
  function refreshSelection(){
    const n=getSelected(),select=el('npc-select'),filter=el('npc-filter').value,search=el('npc-search').value.trim().toLowerCase();
    select.replaceChildren(new Option('Select a spawn',''));
    const visible=spawns.filter(n=>activeRoles(n).length&&(filter==='all'||(filter==='related'?related(n):roleTypes(n).includes(filter)))&&(!search||npcLabel(n).toLowerCase().includes(search)));
    if(n&&!visible.some(v=>v.key===n.key))visible.unshift(n);
    visible.sort((a,b)=>a.name.localeCompare(b.name)||a.entry-b.entry||Number(a.guid)-Number(b.guid));
    for(const p of visible)select.add(new Option(npcLabel(p)+' · '+roleText(p),p.key));
    select.value=selected;el('npc-center').disabled=!n;el('npc-use').disabled=!n;
    el('npc-detail').textContent=n?npcLabel(n)+'\n'+roleText(n)+'\nX '+n.x.toFixed(3)+' · Y '+n.y.toFixed(3)+' · Z '+n.z.toFixed(3)+' · phase '+n.phase:'Select a dot or a spawn from the list.';
    drawMap();
  }
  function chooseSpawn(key){selected=key;refreshSelection();}
  function fitRelated(){if(!fit(spawns.filter(related)))say('No assigned NPC or objective spawns found in this zone. Choose another zone or place coordinates manually.');}
  async function loadMap(autoFit=true){
    const seq=++request,zoneId=zone.value;spawns=[];selected='';refreshSelection();
    el('map').setAttribute('href','?placement_api=image&zone='+encodeURIComponent(zoneId));
    setView(0,0,W);el('npc-status').textContent='Loading quest NPCs…';
    try{
      const res=await fetch('?quest_poi_npcs=1&quest='+encodeURIComponent(quest)+'&zone='+encodeURIComponent(zoneId),{cache:'no-store',credentials:'same-origin'});
      const data=await res.json();
      if(seq!==request)return;
      if(!res.ok||!Array.isArray(data.spawns))throw new Error(data.error||'Lookup unavailable.');
      spawns=data.spawns.filter(n=>snapped(n)&&Array.isArray(n.roles));
      el('npc-status').textContent=spawns.length.toLocaleString()+' spawn locations · '+spawns.filter(related).length+' quest-related'+(data.limited?' · Limit reached; results truncated':'');
      refreshSelection();
      if(autoFit&&!points.length&&view.w===W){const saved=markers.filter(m=>String(m.zone)===zoneId).flatMap(m=>m.points);fit(saved.length?saved:spawns.filter(related));}
    }catch(e){if(seq===request)el('npc-status').textContent='Spawn lookup unavailable: '+e.message+' Manual placement still works.';}
  }
  canvas.addEventListener('wheel',e=>{e.preventDefault();const p=eventPoint(e);if(p)zoom(e.deltaY<0?1.3:1/1.3,p);},{passive:false});
  canvas.addEventListener('pointerdown',e=>{
    if(drag||(![0,1].includes(e.button)))return;
    const p=eventPoint(e);if(!p)return;
    const target=e.target.closest?.('[data-point],[data-spawn],[data-marker]');
    drag={id:e.pointerId,sx:e.clientX,sy:e.clientY,view:{...view},u:units(),moved:false,point:!pan&&e.button===0&&target?.hasAttribute('data-point')?Number(target.dataset.point):-1,spawn:target?.dataset.spawn,marker:target?.dataset.marker,pan:pan||e.button===1};
    canvas.setPointerCapture(e.pointerId);
  });
  canvas.addEventListener('pointermove',e=>{
    const p=eventPoint(e);
    if(p){const w=toWorld(p.x,p.y);el('cursor').textContent='World X: '+w.x.toFixed(2)+' · Y: '+w.y.toFixed(2);}
    if(!drag||drag.id!==e.pointerId)return;
    const dx=e.clientX-drag.sx,dy=e.clientY-drag.sy;
    if(Math.hypot(dx,dy)>4)drag.moved=true;
    if(!drag.moved)return;
    if(drag.point>=0&&p){const q=snapped(toWorld(p.x,p.y));if(q&&!points.some((v,i)=>i!==drag.point&&same(v,q))){points[drag.point]=q;selectPoint(q);syncPoints();}}
    else{canvas.classList.add('poi-panning');setView(drag.view.x-dx*drag.u,drag.view.y-dy*drag.u,drag.view.w);}
  });
  function endPointer(e,cancel=false){
    if(!drag||drag.id!==e.pointerId)return;
    const d=drag;drag=null;canvas.classList.remove('poi-panning');
    if(canvas.hasPointerCapture(e.pointerId))canvas.releasePointerCapture(e.pointerId);
    if(cancel||d.moved||d.pan)return;
    if(d.point>=0){selectPoint(points[d.point]);return;}
    if(d.spawn){chooseSpawn(d.spawn);return;}
    if(d.marker!==undefined){beginEdit(Number(d.marker));return;}
    const p=eventPoint(e);if(p)addPoint(toWorld(p.x,p.y));
  }
  canvas.addEventListener('pointerup',e=>endPointer(e));
  canvas.addEventListener('pointercancel',e=>endPointer(e,true));
  canvas.addEventListener('lostpointercapture',()=>{drag=null;canvas.classList.remove('poi-panning');});
  el('zoom-in').onclick=()=>zoom(1.5);el('zoom-out').onclick=()=>zoom(1/1.5);
  el('reset').onclick=()=>setView(0,0,W);el('fit').onclick=fitRelated;
  el('pan').onclick=()=>{pan=!pan;el('pan').setAttribute('aria-pressed',String(pan));el('pan').textContent=pan?'Pan mode: on':'Pan mode';canvas.classList.toggle('poi-pan-mode',pan);};
  const editor=document.getElementById('quest-poi-editor');
  function expand(on){editor.classList.toggle('poi-expanded',on);document.body.classList.toggle('poi-expanded-body',on);el('expand').textContent=on?'Exit full screen':'Full screen';el('expand').setAttribute('aria-expanded',String(on));requestAnimationFrame(drawMap);}
  el('expand').onclick=()=>expand(!editor.classList.contains('poi-expanded'));
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&editor.classList.contains('poi-expanded'))expand(false);});
  if(window.ResizeObserver)new ResizeObserver(drawMap).observe(canvas);
  for(const r of Object.keys(palette))el('layer-'+r).onchange=refreshSelection;
  el('layer-marker').onchange=drawMap;
  el('npc-filter').onchange=refreshSelection;el('npc-search').oninput=refreshSelection;
  el('npc-select').onchange=()=>chooseSpawn(el('npc-select').value);
  el('npc-center').onclick=()=>{const n=getSelected();if(n)fit([n]);};
  el('npc-use').onclick=()=>{const n=getSelected();if(n){addPoint(n);fit([n]);}};
  el('coordinate').onclick=()=>{if(!el('x').value||!el('y').value){say('Enter both world coordinates.');return;}addPoint({x:Number(el('x').value),y:Number(el('y').value)});};
  el('gps-use').onclick=()=>{
    const s=el('gps').value,read=k=>s.match(new RegExp('(?:^|\\s)'+k+'\\s*:\\s*([+-]?\\d+(?:\\.\\d+)?)','i'))?.[1];
    const x=read('X'),y=read('Y'),map=read('Map');
    if(x===undefined||y===undefined){say('Paste GPS output containing X: and Y:.');return;}
    if(map!==undefined&&Number(map)!==Number(z().map_id)){say('GPS map differs from selected zone. Select the correct zone first.');return;}
    const p={x:Number(x),y:Number(y)};if(addPoint(p))fit([p]);
  };
  let previousZone=zone.value;
  zone.onchange=()=>{
    if(points.length||edit>=0){zone.value=previousZone;say('Finish or cancel the working marker before changing zones.');return;}
    previousZone=zone.value;loadMap();
  };
  objective.onchange=()=>{if(objective.value==='-1'){kind.value='point';points=points.slice(0,1);}syncPoints();};
  kind.onchange=()=>{if(objective.value==='-1'&&kind.value==='area'){kind.value='point';say('Turn-in markers use a single point.');}else if(kind.value==='point')points=points.slice(0,1);syncPoints();};
  el('undo').onclick=()=>{points.pop();syncPoints();};
  el('cancel').onclick=()=>{clear();say('Unsaved marker edit cleared.');};
  el('add').onclick=()=>{
    if(!points.length||(kind.value==='area'&&points.length<3)){say('Select one point or at least three polygon corners.');return;}
    if(!objectives[objective.value]){say('Select a valid quest objective.');return;}
    if(edit<0&&markers.length>=16){say('Up to 16 markers per quest.');return;}
    const m={objective:Number(objective.value),zone:Number(zone.value),map:Number(z().map_id),world_map_area:Number(z().record_id),points:points.map(p=>({...p}))};
    if(edit>=0)markers[edit]=m;else markers.push(m);
    clear();showLayout();say('Marker added to layout. Save to keep changes.');
  };
  el('form').addEventListener('submit',e=>{if(points.length||edit>=0){e.preventDefault();say('Finish or cancel the current marker edit before saving.');}});
  showLayout();loadMap();
  el('json').form.addEventListener('cs:recover-finish',e=>{
    const r=e.detail.rows.find(r=>r.key==='markers'&&r.type==='hidden');if(!r)return;
    try{const a=JSON.parse(r.value);if(!Array.isArray(a)||!a.every(m=>m&&Array.isArray(m.points)&&m.points.every(p=>Number.isFinite(p.x)&&Number.isFinite(p.y))))return;
      markers.splice(0,markers.length,...a);points=[];edit=-1;showLayout();e.detail.restored.add(r);
    }catch{}
  });
})();
