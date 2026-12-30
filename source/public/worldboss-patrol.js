/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE. */
(function(root){
 'use strict';
 const distance=(a,b)=>Math.hypot(a.x-b.x,a.y-b.y);
 const axis=z=>({x:Math.sign(z.x2-z.x1)||-1,y:Math.sign(z.y2-z.y1)||-1});
 const uv=(p,z)=>({u:(p.y-z.y1)/(z.y2-z.y1),v:(p.x-z.x1)/(z.x2-z.x1)});
 const world=(p,z)=>({x:Number(z.x1)+p.v*(z.x2-z.x1),y:Number(z.y1)+p.u*(z.y2-z.y1)});
 const fit=(p,a,r,z)=>distance(p,a)<=r+0.0001&&p.x>=Math.min(z.x1,z.x2)&&p.x<=Math.max(z.x1,z.x2)&&p.y>=Math.min(z.y1,z.y2)&&p.y<=Math.max(z.y1,z.y2);
 function generate(mode,a,r,heading,wait){
   const h=heading*Math.PI/180, point=t=>({x:a.x+r*.95*Math.cos(t),y:a.y+r*.95*Math.sin(t),wait});
   return mode==='circle'?Array.from({length:8},(_,i)=>point(h+2*Math.PI*i/8)):mode==='back'?[point(h),point(h+Math.PI)]:[];
 }
 function route(mode,a,pts){
   if(['stationary','random'].includes(mode)||!pts.length)return [];
   let r=['circle','back'].includes(mode)?pts.slice():[a,...pts];
   if(['back','return'].includes(mode))r=r.concat(r.slice(1,-1).reverse());
   return [...r,r[0]];
 }
 const api={distance,uv,world,fit,generate,route};
 if(typeof module!=='undefined'&&module.exports)module.exports=api;
 root.CSPatrolGeometry=api;
 if(!root.document)return;
 const $=id=>document.getElementById(id), host=$('wbpatrol');
 if(!host)return;
 const data=JSON.parse($('patrolinitial').textContent),mode=$('patrolmode'),radius=$('patrolradius'),svg=$('patrolsvg'),status=$('patrolstatus'),ns='http://www.w3.org/2000/svg';
 const form=host.closest('form'), legacy=()=>['loop','return'].includes(mode.value), routed=()=>!['stationary','random'].includes(mode.value);
 let frame=0;let pts=data.points.map(p=>({...p,x:Number(p.x),y:Number(p.y)})),drag=null,lastAnchor='',wasRouted=routed();
 function anchor(){
   if(data.public)return {...data.anchor,x:Number(data.anchor.x),y:Number(data.anchor.y)};
   const u=$('wbu').value,v=$('wbv').value,zone=$('wbzone').value,z=data.zones[zone];
   if(u===''||v===''||!z)return null;
   return {...world({u:+u,v:+v},z),zone};
 }
 const R=()=>Math.max(1,Math.min(500,Number(radius.value)||1));
 function geometry(a,z){const d=axis(z),s=250/R();return {s,at:p=>({x:300+(p.y-a.y)*d.y*s,y:300+(p.x-a.x)*d.x*s}),from:p=>({x:a.x+(p.y-300)*d.x/s,y:a.y+(p.x-300)*d.y/s})};}
 function node(tag,attrs,t){const e=document.createElementNS(ns,tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,String(v));if(t!=null)e.textContent=t;svg.append(e);return e;}
 function draw(){
   cancelAnimationFrame(frame);svg.replaceChildren();
   const a=anchor(),z=a&&data.zones[a.zone];node('rect',{width:600,height:600,fill:'#101b29',rx:8});
   if(!a||!z){node('text',{x:300,y:300,'text-anchor':'middle',fill:'#e2e8f0'},'Choose a spawn in Location first');return;}
   const {s,at}=geometry(a,z);
   if($('patrolbackground').checked){const p=at({x:z.x1,y:z.y1}),q=at({x:z.x2,y:z.y2});node('image',{href:'?placement_api=image&zone='+encodeURIComponent(a.zone),x:p.x,y:p.y,width:q.x-p.x,height:q.y-p.y,preserveAspectRatio:'none',opacity:.38,'pointer-events':'none'});}
   const grid=R()>100?50:R()>30?10:R()>10?5:1;
   for(let i=300; i<=600; i+=grid*s)for(const n of new Set([i,600-i])){node('line',{x1:n,y1:0,x2:n,y2:600,stroke:'#718096',opacity:.3});node('line',{x1:0,y1:n,x2:600,y2:n,stroke:'#718096',opacity:.3});}
   node('circle',{cx:300,cy:300,r:250,fill:'#e2b7650c',stroke:'#e2b765','stroke-width':2,'stroke-dasharray':'8 5'});
   node('text',{x:300,y:38,'text-anchor':'middle',fill:'#e2b765',class:'patrol-text'},R()+' yd radius');
   const path=route(mode.value,a,pts);
   if(path.length)node('polyline',{points:path.map(p=>{const q=at(p);return q.x+','+q.y}).join(' '),fill:'none',stroke:'#71d3ef','stroke-width':2.5,'stroke-linejoin':'round','pointer-events':'none'});
   if(routed())pts.forEach((p,i)=>{const q=at(p),ok=fit(p,a,R(),z)||legacy();node('circle',{cx:q.x,cy:q.y,r:9,fill:ok?'#71d3ef':'#ff8585',stroke:'#111827','stroke-width':2,'data-index':i});node('text',{x:q.x+12,y:q.y-10,fill:ok?'#e2e8f0':'#ff8585',class:'patrol-text','pointer-events':'none'},i+1);});
   node('circle',{cx:300,cy:300,r:9,fill:'#e2b765',stroke:'#fff','stroke-width':2});
   node('text',{x:313,y:290,fill:'#e2b765',class:'patrol-text'},'Spawn');
   node('path',{d:'M20 570v7h'+grid*s+'v-7',fill:'none',stroke:'#e2e8f0','stroke-width':2});node('text',{x:20+grid*s/2,y:565,fill:'#e2e8f0','text-anchor':'middle',class:'patrol-text'},grid+' yd');
 }
 function issues(){
   const a=anchor(),z=a&&data.zones[a.zone];if(!a||!z)return 'Choose a spawn in Location first.';
   if(!routed())return mode.value==='stationary'?'The creature stays at its spawn.':'The server chooses random destinations inside the roaming radius.';
   const min=mode.value==='circle'?3:mode.value==='back'?2:1;
   if(pts.length<min)return 'Add at least '+min+' waypoint'+(min===1?'':'s')+'.';
   if(pts.some(p=>!Number.isInteger(p.wait)||p.wait<0||p.wait>3600))return 'Waypoint waits must be whole seconds from 0 to 3600.';
   if(pts.some(p=>!fit(p,a,legacy()?Infinity:R(),z)))return 'A waypoint lies outside the allowed radius or zone. Move it inside or increase the radius.';
   const r=route(mode.value,a,pts);
   if(!legacy()&&r.some((p,i)=>i>0&&distance(p,r[i-1])<.25))return 'Consecutive waypoints overlap. Separate them by at least 0.25 yards.';
   return '';
 }
 function serialize(){const a=anchor(),z=a&&data.zones[a.zone];$('patrolpoints').value=JSON.stringify(routed()&&z?pts.map(p=>({...uv(p,z),wait:p.wait})):[]);}
 function sync(resetRows=true){
   serialize();draw();const issue=issues();status.textContent=issue||(pts.length+' waypoints · '+(mode.value==='back'||mode.value==='return'?'reverses at endpoints':'repeating route')+' · terrain checked on save');
   if(!resetRows)return;
   $('patrolrows').replaceChildren();
   pts.forEach((p,i)=>{
     const row=document.createElement('div');row.className='patrol-row';
     const label=document.createElement('div');label.textContent=(i+1)+'. X '+p.x.toFixed(2)+' · Y '+p.y.toFixed(2);row.append(label);
     const wait=document.createElement('input');wait.type='number';wait.min=0;wait.max=3600;wait.step=1;wait.value=p.wait;wait.setAttribute('aria-label','Waypoint '+(i+1)+' wait in seconds');wait.oninput=()=>{p.wait=wait.value===''?NaN:Number(wait.value);sync(false);};row.append(wait);
     for(const [name,action,disabled] of [['↑',()=>{[pts[i-1],pts[i]]=[pts[i],pts[i-1]]},i===0],['↓',()=>{[pts[i+1],pts[i]]=[pts[i],pts[i+1]]},i===pts.length-1],['Remove',()=>pts.splice(i,1),false]]){
       const b=document.createElement('button');b.type='button';b.textContent=name;b.disabled=disabled;b.setAttribute('aria-label',name+' waypoint '+(i+1));b.onclick=()=>{action();sync();};row.append(b);
     }
     $('patrolrows').append(row);
   });
 }
 function visibility(){const path=routed();$('patrolpathcontrols').hidden=!path;$('patrolspeedlabel').hidden=!path;$('patrolradiuslabel').hidden=mode.value==='stationary';$('patrolgenerate').hidden=!['circle','back'].includes(mode.value);if(path&&!wasRouted&&pts.length===0&&['circle','back'].includes(mode.value)){const a=anchor();if(a)pts=generate(mode.value,a,R(),0,0);}wasRouted=path;sync();}
 function place(p,i=null){
   const a=anchor(),z=a&&data.zones[a.zone];if(!a||!z||!routed()||!Number.isFinite(p.x)||!Number.isFinite(p.y))return;
   if(!fit(p,a,legacy()?Infinity:R(),z)){status.textContent='Choose a point inside the radius and zone.';return;}
   if(i===null&&pts.length>=60){status.textContent='Maximum 60 waypoints.';return;}
   const wait=i===null?Number($('patrolwait').value):pts[i].wait;
   if(!Number.isInteger(wait)||wait<0||wait>3600){status.textContent='Invalid default wait.';return;}
   if(i===null)pts.push({...p,wait});else pts[i]={...p,wait};sync();
 }
 function pointer(e){const a=anchor(),z=a&&data.zones[a.zone],ctm=svg.getScreenCTM();if(!a||!z||!ctm)return null;const p=svg.createSVGPoint();p.x=e.clientX;p.y=e.clientY;return geometry(a,z).from(p.matrixTransform(ctm.inverse()));}
 svg.onpointerdown=e=>{if(!routed())return;drag=e.target.dataset.index===undefined?null:Number(e.target.dataset.index);svg.setPointerCapture(e.pointerId);};
 svg.onpointerup=e=>{const p=pointer(e);if(p&&routed())place(p,drag);drag=null;};
 svg.onpointermove=e=>{const p=pointer(e),a=anchor();if(p&&a)$('patrolcoords').textContent='X '+p.x.toFixed(3)+' · Y '+p.y.toFixed(3)+' · '+distance(p,a).toFixed(1)+' yd from spawn';};
 $('patroladd').onclick=()=>{if($('patrolx').value!==''&&$('patroly').value!=='')place({x:Number($('patrolx').value),y:Number($('patroly').value)});};
 $('patrolgenerate').onclick=()=>{const a=anchor(),z=a&&data.zones[a.zone];if(!a||!z)return;if(pts.length&&!confirm('Replace the current waypoint list with a generated route?'))return;const w=Number($('patrolwait').value),h=Number($('patrolheading').value);if(!Number.isInteger(w)||w<0||w>3600||!Number.isFinite(h)||h<0||h>360){status.textContent='Check the heading and default wait.';return;}const next=generate(mode.value,a,R(),h,w);if(next.some(p=>!fit(p,a,R(),z))){status.textContent='Generated route crosses this zone edge. Reduce the radius or change the heading.';return;}pts=next;sync();};
 $('patrolpreview').onclick=()=>{
   const a=anchor(),z=a&&data.zones[a.zone];if(!a||!z||issues())return;
   draw();const path=route(mode.value,a,pts);if(path.length<2)return;
   const at=geometry(a,z).at,dot=node('circle',{r:6,fill:'#fff',stroke:'#0ee9ff','stroke-width':2,'pointer-events':'none'});
   let start;function tick(t){start??=t;const elapsed=((t-start)/1600)%(path.length-1),i=Math.floor(elapsed),f=elapsed-i;
     const p=at({x:path[i].x+(path[i+1].x-path[i].x)*f,y:path[i].y+(path[i+1].y-path[i].y)*f});dot.setAttribute('cx',p.x);dot.setAttribute('cy',p.y);frame=requestAnimationFrame(tick);}
   frame=requestAnimationFrame(tick);
 };
 $('patrolclear').onclick=()=>{if(!pts.length||confirm('Clear all patrol destinations?')){pts=[];sync();}};
 $('patrolbackground').onchange=draw;radius.oninput=()=>sync(false);mode.onchange=visibility;
 if(!data.public){
   lastAnchor=JSON.stringify(anchor());
   // The existing location selector validates terrain asynchronously before filling u/v.
   setInterval(()=>{const current=JSON.stringify(anchor());if(current!==lastAnchor){lastAnchor=current;sync(false);}},300);
   $('wbzone').addEventListener('change',()=>{pts=[];sync();});
 }
 form.addEventListener('cs:recover-finish',e=>{
   const r=e.detail.rows.find(r=>r.key==='patrol_points'&&r.type==='hidden'),a=anchor(),z=a&&data.zones[a.zone];if(!r||!z)return;
   try{const p=JSON.parse(r.value);if(!Array.isArray(p)||p.length>60||!p.every(v=>v&&Number.isFinite(v.u)&&Number.isFinite(v.v)&&Number.isInteger(v.wait)))return;
     pts=p.map(v=>({...world(v,z),wait:v.wait}));sync();e.detail.restored.add(r);
   }catch{}
 });
 form.addEventListener('submit',e=>{serialize();const issue=routed()?issues():'';if(issue){e.preventDefault();status.textContent=issue;alert(issue);}},true);
 visibility();
})(typeof window!=='undefined'?window:globalThis);
