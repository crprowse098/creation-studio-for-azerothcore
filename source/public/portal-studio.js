// Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only.
(function(root){
 'use strict';
 const W=1002,H=668,limit=32,TAU=2*Math.PI;
 const finite=v=>v!==null&&v!==''&&Number.isFinite(Number(v));
 const clamp=(v,a,b)=>Math.min(b,Math.max(a,v));
 function belongs(areas,area,zone,map){
  let a=String(area);
  for(let i=0;i<16;i++){
   const row=areas[a];
   if(!row||Number(row.map)!==Number(map))return false;
   if(a===String(zone))return true;
   a=String(row.parent);
  }
  return false;
 }
 function project(z,p){return {x:W*(p.y-z.y1)/(z.y2-z.y1),y:H*(p.x-z.x1)/(z.x2-z.x1)};}
 function world(z,p){return {x:Number(z.x1)+p.y/H*(z.x2-z.x1),y:Number(z.y1)+p.x/W*(z.y2-z.y1)};}
 function facing(z,o){return Math.atan2(Math.sin(o)*W/(z.y2-z.y1),-Math.cos(o)*H/(z.x2-z.x1))*180/Math.PI;}
 function viewBox(x,y,w){w=clamp(w,W/limit,W);const h=w*H/W;return{x:clamp(x,0,W-w),y:clamp(y,0,H-h),w,h};}
 function gate(){let seq=0;return{next:()=>++seq,active:id=>id===seq};}
 const validScreen=p=>p&&p.x>=0&&p.x<=W&&p.y>=0&&p.y<=H;
 const complete=p=>!!p&&['map','zone','area','x','y','z','orientation'].every(k=>finite(p[k]))&&Number(p.zone)>0&&Number(p.area)>0;
 const sameMap=(a,b)=>complete(a)&&complete(b)&&Number(a.map)===Number(b.map);
 const dist=(a,b,flat=false)=>Math.hypot(a.x-b.x,a.y-b.y,flat?0:a.z-b.z);
 const minimum=(radius,clearances)=>Number(clearances?.[radius]??12);
 const normalize=o=>(o%TAU+TAU)%TAU;
 function landingCandidate(anchor,departure,entrances,radius,clearances,geo=null){
  if(!complete(anchor)||!complete(departure))return null;
  const start=minimum(radius,clearances)+2;
  // Search forward first, then alternate sides. Never lower the guard to find a point.
  for(let d=start;d<=50;d+=3)for(const turn of [0,1,-1,2,-2,3,-3,4]){
   const o=normalize(Number(anchor.orientation)+turn*Math.PI/4);
   const p={...anchor,x:Number(anchor.x)+d*Math.cos(o),y:Number(anchor.y)+d*Math.sin(o),z:Number(anchor.z),orientation:o};
   if(Math.abs(p.x)>17066||Math.abs(p.y)>17066||(geo&&!validScreen(project(geo,p))))continue;
   if(Number(p.map)===1&&(Number(p.zone)===876||Number(p.area)===876||(p.x>=16000&&p.x<=16500&&p.y>=16000&&p.y<=16500)))continue;
   if(sameMap(p,departure)&&dist(p,departure,true)<5)continue;
   if(entrances.some(a=>a.walk&&sameMap(p,a.entrance)&&dist(p,a.entrance,true)<minimum(a.radius,clearances)+.25))continue;
   return p;
  }
  return null;
 }
 function travelIssues(points,clearances){
  const issues=[];
  for(const a of points)if(a.walk&&complete(a.entrance))for(const b of points){
   if(!a.current&&!b.current)continue;
   const need=minimum(a.radius,clearances);
   for(const [label,p,entrance] of [[b.landing_label,b.landing,false],[b.entrance_label,b.entrance,true]]){
    if(entrance&&a===b||!sameMap(a.entrance,p))continue;
    const d=dist(a.entrance,p);
    if(d<need)issues.push(label+' is too close to '+a.entrance_label+': '+d.toFixed(2)+' yd; minimum '+need+' yd. '+(entrance?'Move one physical portal.':'Move or recalculate that landing.'));
   }
  }
  return [...new Set(issues)];
 }
 if(typeof module!=='undefined')module.exports={belongs,project,world,facing,viewBox,gate,landingCandidate,travelIssues,dist,minimum};
 if(typeof document==='undefined')return;
 const form=document.getElementById('cp-editor'),data=document.getElementById('cp-catalog');
 if(!form||!data)return;
 const catalog=JSON.parse(data.textContent),areas=catalog.areas,imagery=catalog.imagery;
 const panels={};
 let pointChanged=()=>{};
 const unconfirm=()=>{form.elements.gps_confirm.checked=false;};
 function editor(panel){
  const prefix=panel.dataset.cpPoint+'_', $=s=>panel.querySelector(s), field=k=>form.elements[prefix+k];
  const map=field('map'),zone=field('zone'),area=field('area'),mode=field('mode');
  const frame=$('[data-cp-map-frame]'),canvas=$('[data-cp-canvas]'),image=$('[data-cp-image]'),pin=$('[data-cp-pin]');
  const status=$('[data-cp-status]'),search=$('[data-cp-zone-search]'),help=$('[data-cp-map-help]');
  const cursor=$('[data-cp-cursor]'),degrees=$('[data-cp-degrees]'),rotate=$('[data-cp-rotate]');
  const request=gate(),referenceRequest=gate(),referenceToggle=$('[data-cp-references]'),referenceLayer=$('[data-cp-reference-layer]'),referenceStatus=$('[data-cp-reference-status]');
  let references=[],overlay=null;
  const travelLayer=$('[data-cp-travel-layer]');
  const changed=()=>pointChanged(panel.dataset.cpPoint);
  let view=viewBox(0,0,W),drag=null,enabled=!panel.hidden,pending=false,imageZone='',imageFailed=false;
  const say=(t,error=false)=>{status.textContent=t;status.classList.toggle('error',error);};
  const geo=()=>imagery[zone.value];
  const get=()=>Object.fromEntries(['map','zone','area','x','y','z','orientation'].map(k=>[k,field(k).value]));
  const coord=p=>finite(p.x)&&finite(p.y)&&finite(p.z)&&finite(p.orientation);
  function updateFacing(){
   const o=field('orientation').value,d=finite(o)?Number(o)*180/Math.PI:0;
   degrees.value=finite(o)?String(Math.round(d*1e6)/1e6):'';
   rotate.value=String(clamp(d,0,360));
  }
  function setOptions(select,rows,selected,placeholder){
   select.replaceChildren(new Option(placeholder,''));
   for(const [id,row] of rows)select.add(new Option(row.name+' (#'+id+')',id));
   select.value=String(selected??'');
  }
  const allRows=Object.entries(areas).sort((a,b)=>a[1].name.localeCompare(b[1].name,undefined,{numeric:true})||Number(a[0])-Number(b[0]));
  function zones(selected=zone.value){
   const query=search.value.trim().toLowerCase();
   const rows=allRows.filter(([id,a])=>map.value!==''&&Number(a.map)===Number(map.value)&&
    (String(id)===String(selected)||((!a.parent||imagery[id]||query)&&(a.name.toLowerCase().includes(query)||id.includes(query)))));
   setOptions(zone,rows,selected,'Choose zone');
  }
  function subzones(selected=area.value){
   const rows=zone.value?allRows.filter(([id])=>belongs(areas,id,zone.value,map.value)):[];
   setOptions(area,rows,selected,'Choose area');
   if(!area.value&&zone.value)area.value=zone.value;
  }
  function drawReferences(){
   referenceLayer.replaceChildren();
   if(!referenceToggle.checked||!geo())return;
   for(const p of references){
    const pt=project(geo(),p);if(!validScreen(pt))continue;
    const dot=document.createElementNS('http://www.w3.org/2000/svg','circle');
    for(const [k,v] of Object.entries({cx:pt.x,cy:pt.y,r:3.5*view.w/W,fill:'#65db8a',stroke:'#15202e','stroke-width':view.w/W}))dot.setAttribute(k,String(v));
    referenceLayer.append(dot);
   }
  }
  async function loadReferences(){
   const seq=referenceRequest.next(),z=zone.value;references=[];drawReferences();referenceStatus.textContent='';
   if(!enabled||!referenceToggle.checked||!geo())return;
   referenceStatus.textContent='Loading quest giver references…';
   try{
    const resp=await fetch('?'+new URLSearchParams({placement_api:'markers',zone:z}));
    const rows=await resp.json();
    if(!referenceRequest.active(seq))return;
    if(!resp.ok||!Array.isArray(rows))throw Error('Reference lookup unavailable.');
    references=rows.filter(p=>p.kind==='quest'&&finite(p.x)&&finite(p.y)&&validScreen(project(geo(),p)));
    const count=references.length;references=references.slice(0,2000);referenceStatus.textContent=references.length+' quest giver locations'+(count>2000?' (first 2,000)':'')+' (green dots; reference only).';
    drawReferences();
   }catch(e){if(referenceRequest.active(seq))referenceStatus.textContent='Quest giver references unavailable. Placement still works.';}
  }
  referenceToggle.addEventListener('change',loadReferences);
  function drawTravel(){
   if(!travelLayer)return;
   travelLayer.replaceChildren();
   const z=geo();if(!overlay||!z||Number(z.map_id)!==Number(overlay.anchor.map)||Number(zone.value)!==Number(overlay.anchor.zone))return;
   const {anchor,landing,need}=overlay,pt=project(z,anchor);
   if(!validScreen(pt))return;
   const shape=(tag,attrs)=>{const e=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,String(v));travelLayer.append(e);};
   shape('ellipse',{cx:pt.x,cy:pt.y,rx:W*need/Math.abs(z.y2-z.y1),ry:H*need/Math.abs(z.x2-z.x1),fill:'none',stroke:'#8ab7ff','stroke-width':1.5*view.w/W});
   if(complete(landing)&&sameMap(anchor,landing)){const lp=project(z,landing);if(validScreen(lp)){shape('line',{x1:pt.x,y1:pt.y,x2:lp.x,y2:lp.y,stroke:'#9bb8d7','stroke-width':view.w/W});shape('circle',{cx:lp.x,cy:lp.y,r:4*view.w/W,fill:dist(anchor,landing)>=need?'#70dca5':'#fa8e83'});}}
   shape('circle',{cx:pt.x,cy:pt.y,r:3*view.w/W,fill:'#eac06f'});
  }
  function redraw(){
   const z=geo(),p=get(),pt=z&&coord(p)?project(z,p):null,show=validScreen(pt);
   pin.toggleAttribute('hidden',!show);
   if(show){
    pin.setAttribute('transform','translate('+pt.x+' '+pt.y+') scale('+view.w/W+') rotate('+facing(z,Number(p.orientation))+')');
   }
   $('[data-cp-center]').disabled=!enabled||!show;drawReferences();drawTravel();
  }
  function setView(x,y,w){view=viewBox(x,y,w);canvas.setAttribute('viewBox',[view.x,view.y,view.w,view.h].join(' '));
   $('[data-cp-scale]').textContent=Math.round(W/view.w*100)+'%';redraw();}
  function zoom(f,p={x:view.x+view.w/2,y:view.y+view.h/2}){
   const w=clamp(view.w/f,W/limit,W),r=w/view.w;
   setView(p.x-(p.x-view.x)*r,p.y-(p.y-view.y)*r,w);
  }
  function refresh(){
   const z=geo(),available=!!z&&Number(z.map_id)===Number(map.value);
   if(imageZone!==zone.value){
    imageZone=zone.value;imageFailed=false;
    image.removeAttribute('href');if(available)image.setAttribute('href','?placement_api=image&zone='+encodeURIComponent(zone.value));
    setView(0,0,W);loadReferences();
   }
   const show=enabled&&available&&!imageFailed;
   frame.hidden=!show;
   if(!show)collapse();
   $('[data-cp-gps-box]').hidden=mode.value!=='gps';
   help.textContent=!zone.value?'Choose a map and zone, or paste exact .gps.':!available||imageFailed?'No zone image available. Use exact GPS or manual coordinates.':mode.value==='map'?'Map placement samples ground height. Scout the location in game.':'Map preview only. Your exact standing Z and facing are preserved. Choose map placement to click or drag.';
   redraw();
  }
  image.addEventListener('error',()=>{imageFailed=true;refresh();});
  image.addEventListener('load',()=>{if(imageFailed){imageFailed=false;refresh();}});
  function cancel(){request.next();pending=false;field('x').setCustomValidity('');}
  function forgetMap(){field('u').value='';field('v').value='';}
  function clearCoords(){for(const k of ['x','y','z'])field(k).value='';forgetMap();}
  function invalidate(){cancel();forgetMap();unconfirm();}
  function assign(p){
   // Validate before changing any fields. GPS named IDs must exist on the local realm.
   if(!catalog.maps[p.map]||!belongs(areas,p.area,p.zone,p.map)||!coord(p))
    throw Error('Map, zone, area or coordinates do not match local location references.');
   search.value='';map.value=String(p.map);zones(p.zone);subzones(p.area);
   for(const k of ['x','y','z','orientation'])field(k).value=String(p[k]);
   updateFacing();refresh();unconfirm();
  }
  function setEnabled(value){
   if(enabled===value)return;
   enabled=value;cancel();panel.hidden=!value;
   for(const c of panel.querySelectorAll('input,select,textarea,button'))c.disabled=!value;
   if(value){refresh();loadReferences();}else{referenceRequest.next();collapse();}
  }
  function initFrom(p){
   if(field('map').value!==''||!coord(p))return;
   try{mode.value='manual';assign(p);say('Copied endpoint coordinates. Adjust the landing location or facing.');}catch(e){say(e.message,true);}
  }
  map.addEventListener('change',()=>{invalidate();clearCoords();search.value='';zones('');subzones('');refresh();say('Choose a zone and set a new location.');changed();});
  search.addEventListener('input',()=>zones());
  zone.addEventListener('change',()=>{invalidate();clearCoords();subzones('');refresh();say('Set a location in this zone.');changed();});
  area.addEventListener('change',()=>{invalidate();if(mode.value==='map')mode.value='manual';refresh();say('Area changed. Verify coordinates and standing location.');changed();});
  mode.addEventListener('change',()=>{invalidate();refresh();say(mode.value==='map'?'Click the map to sample terrain or choose exact placement.':'Exact placement: existing numbers are retained.');changed();});
  $('[data-cp-parse]').addEventListener('click',()=>{
   invalidate();
   try{const p=CSGpsPlacement.parseGps($('[data-cp-gps]').value);mode.value='gps';assign(p);say('GPS imported. Exact standing Z and orientation preserved.');changed();}
   catch(e){say(e.message,true);}
  });
  for(const k of ['x','y','z'])field(k).addEventListener('input',()=>{
   invalidate();mode.value='manual';refresh();say('Exact coordinates edited. Scout this position in game.');changed();
  });
  field('orientation').addEventListener('input',()=>{unconfirm();updateFacing();redraw();changed();});
  function rotateTo(d){if(!finite(d)||Number(d)<0||Number(d)>360)return;
   field('orientation').value=String(Number(d)*Math.PI/180);unconfirm();updateFacing();redraw();changed();}
  degrees.addEventListener('input',()=>rotateTo(degrees.value));rotate.addEventListener('input',()=>rotateTo(rotate.value));
  async function place(pt,generated=false){
   if(!enabled||mode.value!=='map'||!geo()||!validScreen(pt))return;
   const id=request.next(),selectedZone=zone.value,selectedMap=map.value,u=pt.x/W,v=pt.y/H;
   clearCoords();pending=true;unconfirm();field('x').setCustomValidity('Wait for the terrain lookup.');redraw();
   say('Checking terrain height…');if(generated)pointChanged('generated');else changed();
   try{
    const resp=await fetch('?'+new URLSearchParams({placement_api:'point',zone:selectedZone,u:String(u),v:String(v)}),{cache:'no-store'});
    const p=await resp.json();
    if(!request.active(id))return;
    if(!resp.ok||p.error)throw Error(p.error||'Terrain lookup failed.');
    if(String(p.map)!==selectedMap||String(p.zone)!==selectedZone||!belongs(areas,p.area,selectedZone,selectedMap)||!finite(p.x)||!finite(p.y)||!finite(p.z))throw Error('Terrain area does not match this zone. Choose another point or use exact GPS.');
    subzones(p.area);for(const k of ['x','y','z'])field(k).value=String(p[k]);
    field('u').value=String(u);field('v').value=String(v);say('Terrain point selected. Scout the spot and confirm before publishing.');
   }catch(e){if(request.active(id))say(e.message+' No coordinates saved for this click.',true);}
   finally{if(request.active(id)){pending=false;field('x').setCustomValidity('');redraw();if(generated)pointChanged('generated');else changed();}}
  }
  function eventPoint(e){const m=canvas.getScreenCTM();return m?new DOMPoint(e.clientX,e.clientY).matrixTransform(m.inverse()):null;}
  canvas.addEventListener('pointerdown',e=>{
   if(e.button!==0||drag)return;
   const pt=eventPoint(e);if(!pt)return;
   drag={id:e.pointerId,cx:e.clientX,cy:e.clientY,view:{...view},pin:pin.contains(e.target),moved:false};
   canvas.setPointerCapture(e.pointerId);
  });
  canvas.addEventListener('pointermove',e=>{
   const pt=eventPoint(e),z=geo();if(!pt||!z)return;
   if(validScreen(pt)){const p=world(z,pt);cursor.textContent='Cursor X '+p.x.toFixed(3)+' · Y '+p.y.toFixed(3)+' · click for ground height';}
   if(!drag||drag.id!==e.pointerId)return;
   const dx=e.clientX-drag.cx,dy=e.clientY-drag.cy;
   if(Math.hypot(dx,dy)>4)drag.moved=true;
   if(!drag.moved)return;
   if(drag.pin&&mode.value==='map'){
    if(validScreen(pt))pin.setAttribute('transform','translate('+pt.x+' '+pt.y+') scale('+view.w/W+') rotate('+facing(z,Number(field('orientation').value))+')');
   }else{
    const matrix=canvas.getScreenCTM(),unit=matrix?1/Math.hypot(matrix.a,matrix.b):1;
    setView(drag.view.x-dx*unit,drag.view.y-dy*unit,drag.view.w);
   }
  });
  canvas.addEventListener('pointerup',e=>{
   if(!drag||drag.id!==e.pointerId)return;const old=drag;drag=null;
   const pt=eventPoint(e);redraw();
   if(!old.moved||old.pin)place(pt);
  });
  canvas.addEventListener('pointercancel',()=>{drag=null;redraw();});
  canvas.addEventListener('wheel',e=>{e.preventDefault();const p=eventPoint(e);if(p)zoom(e.deltaY<0?1.4:1/1.4,p);},{passive:false});
  $('[data-cp-zoom="in"]').addEventListener('click',()=>zoom(1.5));
  $('[data-cp-zoom="out"]').addEventListener('click',()=>zoom(1/1.5));
  $('[data-cp-reset]').addEventListener('click',()=>setView(0,0,W));
  $('[data-cp-center]').addEventListener('click',()=>{const z=geo(),p=get();if(z&&coord(p)){const pt=project(z,p),w=Math.min(view.w,W/8);setView(pt.x-w/2,pt.y-w*H/W/2,w);}});
  function collapse(){frame.classList.remove('cp-expanded');$('[data-cp-expand]').textContent='Expand map';document.body.classList.toggle('cp-expanded-page',!!document.querySelector('.cp-expanded'));}
  $('[data-cp-expand]').addEventListener('click',()=>{
   if(frame.classList.contains('cp-expanded'))collapse();else{frame.classList.add('cp-expanded');$('[data-cp-expand]').textContent='Close expanded map';document.body.classList.add('cp-expanded-page');}
  });
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&frame.classList.contains('cp-expanded'))collapse();});
  const oldZone=zone.value,oldArea=area.value;zones(oldZone);subzones(oldArea);updateFacing();refresh();
  function setAuto(p,useMap){
   cancel();forgetMap();unconfirm();
   if(!p){clearCoords();refresh();say('No automatic landing available yet. Place both endpoints or select a safe landing manually.',true);return;}
   try{
    mode.value='manual';assign(p);
    if(useMap&&geo()&&validScreen(project(geo(),p))){mode.value='map';refresh();place(project(geo(),p),true);}
    else say('Calculated from portal facing. Standing Z copied from the endpoint; scout the landing in game.');
   }catch(e){clearCoords();refresh();say(e.message,true);}
  }
  return {get,setEnabled,initFrom,setAuto,sourceMode:()=>mode.value,setOverlay:o=>{overlay=o;drawTravel();},isPending:()=>enabled&&pending};
 }
 for(const panel of form.querySelectorAll('[data-cp-point]'))panels[panel.dataset.cpPoint]=editor(panel);
 if(form.dataset.objectEditor==='1'){
  const sync=()=>{for(const [key,panel] of Object.entries(panels)){
   const control=form.elements['use_'+key],enabled=!control||control.checked;
   panel.setEnabled(enabled);form.elements[key+'_respawn'].disabled=!enabled;
  }};
  for(const c of form.querySelectorAll('[data-go-use]'))c.addEventListener('change',()=>{unconfirm();sync();});
  const add=form.querySelector('#go-add-placement');
  add.addEventListener('click',()=>{
   const detail=[...form.querySelectorAll('[data-go-placement]')].find(d=>d.hidden||!form.elements['use_'+d.dataset.goPlacement]?.checked&&d.dataset.goPlacement!=='loc0');
   if(!detail)return;detail.hidden=false;detail.open=true;form.elements['use_'+detail.dataset.goPlacement].checked=true;sync();unconfirm();
  });
  form.addEventListener('invalid',e=>{const d=e.target.closest('details');if(d)d.open=true;},true);
  form.addEventListener('submit',e=>{if(Object.values(panels).some(p=>p.isPending())){e.preventDefault();unconfirm();}},true);
  sync();return;
 }
 const el=form.elements,$=s=>form.querySelector(s),auto=el.automatic_arrivals,clearances=catalog.landing_clearances||{};
 const other=(catalog.other_portals||[]).map(p=>({...p,current:false}));
 const activeWalk=()=>!!el.activation&&el.activation.value!=='click'&&!el.portal_disabled?.checked;
 const linkedWalk=()=>activeWalk()&&el.return.checked;
 const radius=()=>Number(el.radius?.value||1);
 const endpoint={arrival_to:'to',arrival_from:'from'};
 const custom=k=>el['custom_'+k];
 function currentPoints(){
  if(el.portal_disabled?.checked)return [];
  const name=el.portal_name?.value||'Current portal',p=panels.from.get(),q=panels.to.get();
  const out=[{entrance:p,landing:custom('arrival_to').checked?panels.arrival_to.get():q,walk:activeWalk(),radius:radius(),entrance_label:name+' — entrance',landing_label:name+' — destination landing',current:true}];
  if(el.return.checked)out.push({entrance:q,landing:custom('arrival_from').checked?panels.arrival_from.get():p,walk:activeWalk(),radius:radius(),entrance_label:name+' — return entrance',landing_label:name+' — return landing',current:true});
  return out;
 }
 function review(){
  if(!auto)return;
  const points=[...currentPoints(),...other],need=minimum(radius(),clearances),issues=travelIssues(points,clearances);
  for(const [key,source] of Object.entries(endpoint)){
   const show=linkedWalk(),a=panels[source].get(),b=panels[key].get(),d=complete(a)&&complete(b)&&sameMap(a,b)?dist(a,b):null;
   const box=$('[data-cp-review="'+key+'"]'),label=$('[data-cp-distance="'+key+'"]'),svg=$('[data-cp-local="'+key+'"]');
   const actual=custom(key).checked&&complete(a)&&complete(b)&&sameMap(a,b)&&Number(a.zone)===Number(b.zone);
   box.hidden=!show;svg.replaceChildren();
   panels[source].setOverlay(show&&complete(a)?{anchor:a,landing:actual?b:null,need}:null);
   panels[key].setOverlay(show&&complete(a)?{anchor:a,landing:actual?b:null,need}:null);
   if(!show)continue;
   const departure=panels[source==='from'?'to':'from'].get();
   const problems=actual&&points.some(p=>p.walk&&sameMap(p.entrance,b)&&dist(p.entrance,b)<minimum(p.radius,clearances));
   const invalid=!actual||d<need||d>50||problems||(sameMap(b,departure)&&dist(b,departure)<5);
   label.textContent=(actual?d.toFixed(2)+' yd from portal · minimum '+need+' yd':(panels[key].isPending()?'Checking landing terrain…':'Landing not set · minimum '+need+' yd'))+(actual?(invalid?' · review required':' · clearance OK'):'');
   label.classList.toggle('error',actual&&invalid);
   if(actual&&invalid&&d>50)issues.push((key==='arrival_to'?'Destination':'Return')+' landing is more than 50 yd from its endpoint.');
   if(actual&&sameMap(b,departure)&&dist(b,departure)<5)issues.push((key==='arrival_to'?'Destination':'Return')+' landing must be at least 5 yd from its departure portal.');
   if(custom(key).checked&&complete(a)&&complete(b)&&!actual)issues.push((key==='arrival_to'?'Destination':'Return')+' landing must be in its endpoint map and zone.');
   if(!complete(a))continue;
   const scale=45/Math.max(need+2,actual?dist(a,b,true)+3:0);
   const shape=(tag,attrs)=>{const node=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const [k,v] of Object.entries(attrs))node.setAttribute(k,String(v));svg.append(node);};
   shape('circle',{cx:0,cy:0,r:need*scale,fill:'#274568',opacity:.55,stroke:'#8ab7ff','stroke-dasharray':'3 2'});
   const angle=Number(a.orientation);shape('line',{x1:0,y1:0,x2:-Math.sin(angle)*12,y2:-Math.cos(angle)*12,stroke:'#eac06f','stroke-width':2});
   if(actual){const x=-(b.y-a.y)*scale,y=-(b.x-a.x)*scale;shape('line',{x1:0,y1:0,x2:x,y2:y,stroke:'#9bb8d7','stroke-dasharray':'2 2'});shape('circle',{cx:x,cy:y,r:3.5,fill:invalid?'#fa8e83':'#70dca5'});}
   shape('circle',{cx:0,cy:0,r:3.5,fill:'#eac06f'});
  }
  const status=$('[data-cp-conflicts]');status.replaceChildren();
  if(issues.length){const section=$('.cp-arrivals');if(section)section.open=true;const title=document.createElementNS('http://www.w3.org/1999/xhtml','p');title.classList.add('error');title.textContent='Resolve these identified travel conflicts before publishing:';status.append(title);for(const issue of [...new Set(issues)]){const p=document.createElementNS('http://www.w3.org/1999/xhtml','p');p.classList.add('error');p.textContent=issue;status.append(p);}}
 }
 function calculate(key){
  if(!linkedWalk())return;
  const source=endpoint[key],a=panels[source].get(),b=panels[source==='from'?'to':'from'].get();
  const useMap=panels[source].sourceMode()==='map'&&!!imagery[a.zone];
  const p=landingCandidate(a,b,[...currentPoints(),...other],radius(),clearances,useMap?imagery[a.zone]:null);
  custom(key).checked=true;panels[key].setEnabled(true);panels[key].setAuto(p,useMap);
 }
 function calculateBoth(){
  calculate('arrival_to');calculate('arrival_from');review();
 }
 function arrivals(recalc=true){
  const out=el.custom_arrival_to,back=el.custom_arrival_from,linked=el.return.checked;
  $('[data-cp-return-arrival]').hidden=!linked;back.disabled=!linked;
  if(auto){$('[data-cp-landing-tools]').hidden=!linkedWalk();if(linkedWalk()&&auto.checked){out.checked=true;back.checked=true;}}
  panels.arrival_to.setEnabled(out.checked);panels.arrival_from.setEnabled(linked&&back.checked);
  if(auto&&linkedWalk()&&auto.checked){if(recalc)calculateBoth();}
  else{
   if(out.checked&&!panels.arrival_to.isPending())panels.arrival_to.initFrom(panels.to.get());
   if(linked&&back.checked&&!panels.arrival_from.isPending())panels.arrival_from.initFrom(panels.from.get());
  }
  if(linkedWalk()&&(!out.checked||!back.checked||auto?.checked)){const section=$('.cp-arrivals');if(section)section.open=true;}
  if(auto){$('[data-cp-auto-status]').textContent=auto.checked?'Automatic offsets follow the physical portal locations and facing. Manual landing edits turn automatic calculation off.':'Manual landing locations are retained. Use the calculate buttons to replace either point or both.';review();}
 }
 pointChanged=key=>{
  if(!auto)return;
  if(key.startsWith('arrival_')&&auto.checked){auto.checked=false;$('[data-cp-auto-status]').textContent='Manual override: automatic recalculation is off; both landing locations are retained.';}
  if(linkedWalk()&&auto.checked&&(key==='from'||key==='to'))calculateBoth();
  review();
 };
 for(const name of ['return','custom_arrival_to','custom_arrival_from'])el[name].addEventListener('change',()=>{unconfirm();if(auto&&name!=='return')auto.checked=false;arrivals();});
 for(const name of ['activation','radius','portal_disabled'])if(el[name])el[name].addEventListener('change',()=>{unconfirm();arrivals();});
 if(auto){
  auto.addEventListener('change',()=>{unconfirm();arrivals();});
  $('[data-cp-recalculate]').addEventListener('click',()=>{auto.checked=true;unconfirm();arrivals();});
  for(const key of Object.keys(endpoint))$('[data-cp-recalc-one="'+key+'"]').addEventListener('click',()=>{auto.checked=false;calculate(key);$('[data-cp-auto-status]').textContent='Calculated this landing only; the other landing is unchanged.';review();});
  if(el.portal_name)el.portal_name.addEventListener('input',review);
 }
 const search=document.getElementById('cp-appearance-search'),find=document.getElementById('cp-appearance-find'),appearance=el.appearance,label=document.getElementById('cp-display-label'),route=document.getElementById('cp-route-label');
 if(appearance&&label){
  function showAppearance(){const opt=appearance.selectedOptions[0];label.textContent=opt?.value?opt.textContent+' · In-game scale '+el.size.value:'Select a source appearance.';}
  appearance.addEventListener('change',showAppearance);el.size.addEventListener('input',showAppearance);showAppearance();
  let seq=0;async function lookup(){const tick=++seq,status=document.getElementById('cp-appearance-status');status.textContent='Searching…';try{const result=await fetch('?'+new URLSearchParams({portal_appearance:search.value}),{cache:'no-store'});if(!result.ok)throw Error();const rows=await result.json();if(tick!==seq)return;const previous=appearance.selectedOptions[0]?.cloneNode(true);appearance.replaceChildren(new Option('Choose an appearance',''));for(const r of rows){const o=new Option(r.name+' (#'+r.entry+' · display '+r.displayId+')',r.entry);o.dataset.display=r.displayId;appearance.add(o);}if(previous?.value){if(![...appearance.options].some(o=>o.value===previous.value))appearance.add(previous);appearance.value=previous.value;}status.textContent=rows.length+' matches';showAppearance();}catch{if(tick===seq)status.textContent='Search failed; try again.';}}
  find.addEventListener('click',lookup);search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();lookup();}});
 }
 if(route){const updateRoute=()=>{const a=panels.from.get(),b=panels.to.get();route.textContent=(catalog.areas[a?.zone]?.name||'Entrance')+(el.return.checked?' ⇄ ':' → ')+(catalog.areas[b?.zone]?.name||'Destination');};form.addEventListener('change',updateRoute);form.addEventListener('input',updateRoute);updateRoute();}
 arrivals();
 form.addEventListener('invalid',e=>{const d=e.target.closest('details');if(d)d.open=true;},true);
 form.addEventListener('submit',e=>{if(Object.values(panels).some(p=>p.isPending())){e.preventDefault();unconfirm();}});
})(globalThis);
