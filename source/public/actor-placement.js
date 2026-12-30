/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(function(root){
'use strict';
const TAU=2*Math.PI, S=600, round=n=>Math.round(n*100000)/100000;
const normalize=n=>((n%TAU)+TAU)%TAU;
const facing=(a,b)=>Math.hypot(b.x-a.x,b.y-a.y)<1e-7?null:normalize(Math.atan2(b.y-a.y,b.x-a.x));
const distance=(a,b)=>Math.hypot(a.x-b.x,a.y-b.y);
function gps(text){
 const number='([+-]?(?:\\d+(?:\\.\\d*)?|\\.\\d+)(?:[eE][+-]?\\d+)?)',
 match=k=>new RegExp('(?:^|\\s)'+k+'\\s*:\\s*'+number,'i').exec(text),
 keys={map:'Map',zone:'Zone',x:'X',y:'Y',z:'Z',orientation:'Orientation'}, out={};
 for(const [k,v] of Object.entries(keys)){const m=match(v);if(m)out[k]=Number(m[1]);}
 if(!['map','x','y','z','orientation'].every(k=>Number.isFinite(out[k]))||!Number.isInteger(out.map)||out.map<0||out.map>65535||out.orientation<0||out.orientation>TAU||['x','y','z'].some(k=>Math.abs(out[k])>20000))throw Error('Paste Map, X, Y, Z and Orientation from .gps.');
 out.orientation=normalize(out.orientation);return out;
}
function transform(zone,center,mode){
 const dx= Math.sign(zone.x2-zone.x1)||-1,dy=Math.sign(zone.y2-zone.y1)||-1;
 const extent=mode==='close'?60:120;
 const b=mode==='zone'?{x1:Number(zone.x1),x2:Number(zone.x2),y1:Number(zone.y1),y2:Number(zone.y2)}:{x1:center.x-extent*dx,x2:center.x+extent*dx,y1:center.y-extent*dy,y2:center.y+extent*dy};
 return {project:p=>({x:(p.y-b.y1)/(b.y2-b.y1)*S,y:(p.x-b.x1)/(b.x2-b.x1)*S}),
 unproject:p=>({x:round(b.x1+p.y/S*(b.x2-b.x1)),y:round(b.y1+p.x/S*(b.y2-b.y1))}), b};
}
const contains=(p,z)=>p.x>=Math.min(z.x1,z.x2)&&p.x<=Math.max(z.x1,z.x2)&&p.y>=Math.min(z.y1,z.y2)&&p.y<=Math.max(z.y1,z.y2);
const api={gps,normalize,facing,distance,transform,contains};
if(typeof module!=='undefined'&&module.exports)module.exports=api;
if(!root.document)return;
root.CSActorPlacement=api;
const $=id=>document.getElementById(id), NS='http://www.w3.org/2000/svg';
function el(tag,attrs={},t){const n=document.createElementNS(NS,tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,String(v));if(t!=null)n.textContent=t;return n;}
function init(){
 const host=$('actor-layout');if(!host)return;
 const cfg=JSON.parse(host.dataset.config), zones=cfg.zones, colors=['#e2b765','#81e6a0','#b69cf5','#64daec','#f79a77','#cbd5e1','#ec86bc','#8cb4fa'];
 const initial=cfg.actors.map(p=>({...p,placement:Number(p.placement),map:Number(p.map),zone:Number(p.zone),x:Number(p.x),y:Number(p.y),z:Number(p.z),orientation:normalize(Number(p.orientation||0))}));
 let actors=initial.map(a=>({...a})), selected=Number(cfg.leader), anchorId=selected, center=null, changed=new Map(), drag=null, pending=new Map(), seq=0;
 const svg=el('svg',{viewBox:'0 0 600 600',class:'al-svg',role:'img','aria-label':'Actor placement map; coordinate fields provide keyboard alternatives'});
 $('al-map').append(svg);
 const select=$('al-selected'), anchor=$('al-anchor'), face=$('al-face'), status=$('al-status');
 function get(id){return actors.find(a=>a.placement===Number(id));}
 function base(id){return initial.find(a=>a.placement===Number(id));}
 function resetCenter(){const a=get(anchorId);center={x:a.x,y:a.y};}
 function mapZone(){return zones[get(anchorId).zone];}
 function same(a,b){return a.zone===b.zone&&a.map===b.map;}
 const mapTransform=()=>transform(mapZone(),center,$('al-view').value);
 function current(){return get(selected);}
 function message(s){status.textContent=s;}
 function option(a){const o=document.createElement('option');o.value=a.placement;o.textContent=a.name+' — '+a.entry;return o;}
 for(const a of actors){select.append(option(a));anchor.append(option(a));}
 if(!get(selected))selected=anchorId=actors[0].placement;
 select.value=String(selected);anchor.value=String(anchorId);resetCenter();
 let fieldBaseline='';
 const fieldSignature=()=>JSON.stringify(['al-x','al-y','al-z','al-radians','al-degrees'].map(id=>$(id).value).concat($('al-manual')?.checked??false));
 function fields(){
  const a=current();if(!a)return;
  $('al-x').value=a.x;$('al-y').value=a.y;$('al-z').value=a.z;
  $('al-radians').value=a.orientation;$('al-degrees').value=round(a.orientation*180/Math.PI);$('al-rotation').value=a.orientation*180/Math.PI;
  if($('al-manual'))$('al-manual').checked=changed.get(a.placement)?.manual_z!=null;
  face.replaceChildren();for(const b of actors)if(b!==a&&same(a,b))face.append(option(b));$('al-face-apply').disabled=!face.options.length;fieldBaseline=fieldSignature();
 }
 function selectActor(id){if(!get(id))return;selected=Number(id);select.value=String(selected);if(!same(current(),get(anchorId))){anchorId=selected;anchor.value=String(anchorId);resetCenter();}fields();draw();}
 function stage(a,manual){
  const old=base(a.placement), m={x:a.x,y:a.y,orientation:a.orientation};
  if(manual!=null)m.manual_z=manual;
  if(distance(a,old)<1e-7&&Math.abs(a.orientation-old.orientation)<1e-8&&manual==null)changed.delete(a.placement);else changed.set(a.placement,m);
 }
 function updateSave(){
  $('al-changes').value=JSON.stringify(Object.fromEntries(changed));
  $('al-save').disabled=changed.size===0||pending.size>0||!!drag;
  $('al-count').textContent=changed.size+' unsaved actor'+(changed.size===1?'':'s')+(pending.size?' · terrain lookup in progress':'');
 }
 function warning(){
  const notes=[];
  const lead=get(cfg.leader)||get(anchorId);
  for(let i=0;i<actors.length;i++){const a=actors[i];if(cfg.hasScene&&(!same(a,lead)||distance(a,lead)>cfg.limit))notes.push(a.name+' is outside the '+cfg.limit+'-yard controller area.');for(let j=0;j<i;j++)if(same(a,actors[j])&&distance(a,actors[j])<1)notes.push(a.name+' and '+actors[j].name+' overlap (under 1 yd).');}
  $('al-warnings').textContent=notes.join(' ');updateSave();
 }
 function draw(){
  const t=mapTransform(), z=mapZone(), a=get(anchorId), mode=$('al-view').value;
  svg.replaceChildren();const add=(tag,attrs,text)=>{const n=el(tag,attrs,text);svg.append(n);return n;};
  add('rect',{width:S,height:S,rx:8,fill:'#142330'});
  if($('al-background').checked){
   const p=t.project({x:Number(z.x1),y:Number(z.y1)}),q=t.project({x:Number(z.x2),y:Number(z.y2)});
   if(q.x>p.x&&q.y>p.y)add('image',{href:'?placement_api=image&zone='+a.zone+'&rev=191',x:p.x,y:p.y,width:q.x-p.x,height:q.y-p.y,preserveAspectRatio:'none',opacity:mode==='zone'?.8:.35,'pointer-events':'none'});
  }
  if(mode!=='zone'){for(let n=0;n<=S;n+=mode==='close'?50:25){add('line',{x1:n,y1:0,x2:n,y2:S,stroke:'#ffffff22'});add('line',{x1:0,y1:n,x2:S,y2:n,stroke:'#ffffff22'});}}
  const lead=get(cfg.leader)||a;
  function ring(r,color,fill,dash){if(!same(a,lead)||!Number.isFinite(Number(r))||r<=0)return;const p=t.project(lead);add('ellipse',{cx:p.x,cy:p.y,rx:Math.abs(r*S/(t.b.y2-t.b.y1)),ry:Math.abs(r*S/(t.b.x2-t.b.x1)),stroke:color,fill,'stroke-width':1.5,'stroke-dasharray':dash,'pointer-events':'none'});}
  ring(cfg.limit,'#e2b765','#e2b76509','6 4');ring(cfg.completion,'#81e6a0','#81e6a00c','4 4');ring(cfg.radius,'#81e6a0','#81e6a015','');
  const list=$('al-actor-list');list.replaceChildren();
  for(const [i,p] of actors.entries()){
   const c=colors[i%colors.length], b=document.createElement('button');b.type='button';b.className=p.placement===selected?'al-active':'';b.textContent=p.name+(p.placement===Number(cfg.leader)?' · controller':'')+(same(p,a)?' · '+distance(a,p).toFixed(1)+' yd':' · other zone');b.style.borderLeft='4px solid '+c;b.onclick=()=>selectActor(p.placement);list.append(b);
  }
  // Selected actor is drawn last for reliable hit targets at overlaps.
  for(const p of [...actors.filter(a=>a.placement!==selected),current()]){
   if(!same(p,a))continue;const v=t.project(p);if(v.x<0||v.x>S||v.y<0||v.y>S)continue;
   const color=colors[actors.indexOf(p)%colors.length], active=p.placement===selected;
   // World angles are counter-clockwise from +world X, not CSS compass angles.
   const d=t.project({x:p.x+Math.cos(p.orientation),y:p.y+Math.sin(p.orientation)}),vx=d.x-v.x,vy=d.y-v.y,len=Math.hypot(vx,vy)||1;
   const tip={x:v.x+34*vx/len,y:v.y+34*vy/len},ux=vx/len,uy=vy/len;
   add('line',{x1:v.x,y1:v.y,x2:tip.x,y2:tip.y,stroke:color,'stroke-width':active?3:2,'pointer-events':'none'});
   add('path',{d:'M'+tip.x+' '+tip.y+' L'+(tip.x-9*ux-5*uy)+' '+(tip.y-9*uy+5*ux)+' L'+(tip.x-9*ux+5*uy)+' '+(tip.y-9*uy-5*ux)+' Z',fill:color,'pointer-events':'none'});
   const dot=add('circle',{cx:v.x,cy:v.y,r:active?10:7,fill:color,stroke:active?'white':'#111d29','stroke-width':2,'data-actor':p.placement,class:'al-dot'});
   dot.append(el('title',{},p.name+' · X '+p.x+' Y '+p.y+' Z '+p.z));
   if(active){add('circle',{cx:tip.x,cy:tip.y,r:9,fill:'transparent',stroke:color,'stroke-dasharray':'2 2','data-turn':p.placement,class:'al-turn'});}
   add('text',{x:v.x+11,y:v.y+17,fill:color,class:'al-name','pointer-events':'none'},p.name);
  }
  if(mode!=='zone'){const scale=mode==='close'?50:25;add('path',{d:'M20 570v6h'+scale+'v-6',stroke:'white',fill:'none'});add('text',{x:20+scale/2,y:565,fill:'white','text-anchor':'middle',class:'al-name'},'10 yd');}
  warning();
 }
 function atEvent(e){const m=svg.getScreenCTM();if(!m)return null;const p=svg.createSVGPoint();p.x=e.clientX;p.y=e.clientY;return mapTransform().unproject(p.matrixTransform(m.inverse()));}
 function allowed(a,p){return contains(p,zones[a.zone]);}
 function lock(a){return $('al-lock').checked&&a.placement===anchorId;}
 async function height(a){
  const z=zones[a.zone], u=(a.y-z.y1)/(z.y2-z.y1),v=(a.x-z.x1)/(z.x2-z.x1), id=a.placement, n=++seq;
  pending.set(id,n);updateSave();message('Checking terrain elevation…');
  try{
   const res=await fetch('?placement_api=height&zone='+a.zone+'&u='+u+'&v='+v), p=await res.json();if(!res.ok||p.error||!Number.isFinite(Number(p.z)))throw Error(p.error||'Terrain unavailable');
   if(pending.get(id)!==n)return;a.z=Number(p.z);if(id===selected)fields();message('Terrain Z '+a.z.toFixed(3)+' — review in-game before publishing.');
  }catch(e){if(pending.get(id)===n)message('Terrain preview unavailable: '+e.message+'. Server will validate on save.');}
  finally{if(pending.get(id)===n){pending.delete(id);updateSave();}}
 }
 function apply(){
  const a=current(), x=$('al-x').value,y=$('al-y').value,o=$('al-radians').value,z=$('al-z').value;
  if([x,y,o].some(v=>v.trim()===''||!Number.isFinite(Number(v)))||Number(o)<0||Number(o)>TAU){message('Enter valid X, Y and orientation.');return;}
  const p={x:Number(x),y:Number(y)}, manual=$('al-manual')?.checked?Number(z):null, moved=distance(a,p)>1e-7;
  if(lock(a)&&moved){message('Unlock anchor position before moving this actor.');return;}
  if(!allowed(a,p)||manual!==null&&(z.trim()===''||!Number.isFinite(manual)||Math.abs(manual)>20000)){message('Coordinates or elevation are outside the allowed zone.');return;}
  pending.delete(a.placement);Object.assign(a,p,{orientation:normalize(Number(o))});if(manual!==null)a.z=manual;
  stage(a,manual);fields();draw();message('Actor changes ready to save.');
  if(moved&&manual===null)height(a);
 }
 select.onchange=()=>selectActor(select.value);
 anchor.onchange=()=>{anchorId=Number(anchor.value);resetCenter();draw();};
 $('al-recenter').onclick=()=>{anchorId=selected;anchor.value=String(anchorId);resetCenter();$('al-view').value='local';draw();};
 $('al-view').onchange=draw;$('al-background').onchange=draw;
 $('al-apply').onclick=apply;
 $('al-degrees').oninput=()=>{const v=$('al-degrees').value;if(v!==''&&Number(v)>=0&&Number(v)<=360)$('al-radians').value=normalize(Number(v)*Math.PI/180);};
 $('al-radians').oninput=()=>{const v=$('al-radians').value;if(v!==''&&Number(v)>=0&&Number(v)<=TAU)$('al-degrees').value=round(Number(v)*180/Math.PI);};
 $('al-rotation').oninput=()=>{const a=current();a.orientation=normalize(Number($('al-rotation').value)*Math.PI/180);stage(a,changed.get(a.placement)?.manual_z);fields();draw();};
 $('al-face-apply').onclick=()=>{const a=current(),b=get(face.value);if(!b)return;const o=facing(a,b);if(o===null){message('Separate overlapping actors before choosing facing.');return;}a.orientation=o;stage(a,changed.get(a.placement)?.manual_z);fields();draw();message(a.name+' now faces '+b.name+'.');};
 $('al-import').onclick=()=>{try{const p=gps($('al-gps').value),a=current();if(p.map!==a.map||!allowed(a,p))throw Error('GPS is outside this actor’s original zone/map.');$('al-x').value=p.x;$('al-y').value=p.y;$('al-z').value=p.z;$('al-radians').value=p.orientation;$('al-degrees').value=round(p.orientation*180/Math.PI);if($('al-manual'))$('al-manual').checked=true;message('GPS imported. Unlock anchor if needed, then apply.');}catch(e){message(e.message);}};
 $('al-reset').onclick=()=>{actors=initial.map(a=>({...a}));changed.clear();pending.clear();resetCenter();fields();draw();message('Unsaved changes reset.');};
 svg.addEventListener('pointerdown',e=>{
  if(e.button!==0)return;const id=Number(e.target.dataset.actor||e.target.dataset.turn||0);if(!id)return;
  selected=id;select.value=String(id);fields();
  const a=get(id),turn=!!e.target.dataset.turn;
  if(!turn&&lock(a)){draw();message('Anchor position is locked. Unlock to move, or rotate its arrow.');return;}
  drag={id:e.pointerId,actor:id,turn,start:{...a},point:atEvent(e),moved:false,manual:changed.get(id)?.manual_z};svg.setPointerCapture(e.pointerId);e.preventDefault();draw();
 });
 svg.addEventListener('pointermove',e=>{
  const p=atEvent(e);if(!p)return;const a=get(anchorId);$('al-cursor').textContent='Map '+a.map+' · X '+p.x.toFixed(5)+' · Y '+p.y.toFixed(5)+' · Z checked after placement';
  if(!drag||drag.id!==e.pointerId||!drag.point)return;const target=get(drag.actor);if(distance(p,drag.point)<.001&&!drag.moved)return;drag.moved=true;
  if(drag.turn){const o=facing(target,p);if(o!==null)target.orientation=o;}
  else{const next={x:round(drag.start.x+p.x-drag.point.x),y:round(drag.start.y+p.y-drag.point.y)};if(allowed(target,next)){pending.delete(target.placement);Object.assign(target,next);}}
  stage(target,drag.turn?drag.manual:null);fields();draw();
 });
 svg.addEventListener('pointerleave',()=>{if(!drag)$('al-cursor').textContent='Move cursor over the map for world X/Y.';});
 function finish(e,cancel){if(!drag||drag.id!==e.pointerId)return;const d=drag,a=get(d.actor);drag=null;if(svg.hasPointerCapture(e.pointerId))svg.releasePointerCapture(e.pointerId);
  if(cancel){Object.assign(a,d.start);stage(a,d.manual);fields();draw();return;}
  if(d.moved&&!d.turn&&distance(a,d.start)>1e-7)height(a);draw();}
 svg.addEventListener('pointerup',e=>finish(e,false));svg.addEventListener('pointercancel',e=>finish(e,true));
 $('actor-layout-form').addEventListener('submit',e=>{if(!changed.size||pending.size||drag)e.preventDefault();});
 function applyAttempt(attempt){
  if(!attempt||typeof attempt!=='object'||Array.isArray(attempt))return false;
  // Validate each actor against the current, unchanged saved layout.
  for(const [id,p] of Object.entries(attempt)){
   const a=get(id);if(!a||!p||![p.x,p.y,p.orientation].every(Number.isFinite)||p.orientation<0||p.orientation>TAU||!allowed(a,p))return false;
  }
  for(const [id,p] of Object.entries(attempt)){
   const a=get(id);if(!a||!p||![p.x,p.y,p.orientation].every(Number.isFinite)||p.orientation<0||p.orientation>TAU||!allowed(a,p))continue;
   const manual=!cfg.published&&Number.isFinite(p.manual_z)&&Math.abs(p.manual_z)<=20000?p.manual_z:null;
   Object.assign(a,{x:p.x,y:p.y,orientation:normalize(p.orientation)});if(manual!==null)a.z=manual;
   stage(a,manual);
  }
  if(changed.size)message('Your unsaved changes were retained. Review the layout and save again.');
  return true;
 }
 if(cfg.attempt)applyAttempt(cfg.attempt);
 $('actor-layout-form').addEventListener('cs:recover-finish',e=>{
  const r=e.detail.rows.find(r=>r.key==='layout_changes'&&r.type==='hidden');if(!r)return;
  try{const data=JSON.parse(r.value);if(applyAttempt(data)){fields();draw();e.detail.restored.add(r);}}catch{}
 });
 fields();draw();
 root.CSPlacementTabs?.register($('actor-layout-form'),()=>changed.size>0||fieldSignature()!==fieldBaseline);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})(typeof window!=='undefined'?window:globalThis);
