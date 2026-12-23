/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(function(root){
 'use strict';
 const range=100,span=240,size=600,scale=size/span;
 const point=p=>p&&p.x!==''&&p.y!==''&&p.x!=null&&p.y!=null&&Number.isFinite(Number(p.x))&&Number.isFinite(Number(p.y))?{x:Number(p.x),y:Number(p.y)}:null;
 const distance=(a,b)=>Math.hypot(a.x-b.x,a.y-b.y);
 const round=n=>Math.round(n*10000)/10000;
 const inside=(p,a)=>!!point(p)&&!!point(a)&&distance(p,a)<=range+1e-8;
 const zoneContains=(p,z)=>!z||(p.x>=Math.min(z.x1,z.x2)&&p.x<=Math.max(z.x1,z.x2)&&p.y>=Math.min(z.y1,z.y2)&&p.y<=Math.max(z.y1,z.y2));
 const dirs=z=>({x:Math.sign(Number(z?.x2)-Number(z?.x1))||-1,y:Math.sign(Number(z?.y2)-Number(z?.y1))||-1});
 function project(p,a,z){const d=dirs(z);return {x:size/2+(p.y-a.y)*d.y*scale,y:size/2+(p.x-a.x)*d.x*scale};}
 function unproject(p,a,z){const d=dirs(z);return {x:round(a.x+(p.y-size/2)/scale*d.x),y:round(a.y+(p.x-size/2)/scale*d.y)};}
 const sameZone=(p,a)=>Number(p.zone)===Number(a.zone)&&Number(p.map)===Number(a.map);
 function inspect(from,to,anchor,zone){
   if(!point(to))return 'Choose a destination.';
   if(!inside(to,anchor))return 'Outside the 100-yard scene boundary.';
   if(!zoneContains(to,zone))return 'Outside this zone map.';
   if(!point(from))return 'Complete the earlier route points first.';
   const d=distance(from,to);
   if(d<2)return 'Movement leg is shorter than 2 yards.';
   if(d>40)return 'Movement leg exceeds 40 yards.';
   return '';
 }
 // Split all riders in a step into the same number of legs. Keep 5 yards of
 // horizontal headroom for terrain slopes; server still validates exact 3-D.
 function split(legs,anchor,zone){
   if(!legs.length||legs.some(l=>!point(l.from)||!inside(l.to,anchor)||!zoneContains(l.to,zone)||!inside(l.from,anchor)))return null;
   const distances=legs.map(l=>distance(l.from,l.to));
   if(distances.every(d=>d<=40))return null;
   const n=Math.ceil(Math.max(...distances)/35);
   if(n<2||distances.some(d=>d/n<2))return null;
   const segments=Array.from({length:n},(_,i)=>legs.map(l=>({
      x:round(l.from.x+(l.to.x-l.from.x)*(i+1)/n),
      y:round(l.from.y+(l.to.y-l.from.y)*(i+1)/n)
   })));
   if(segments.some((s,i)=>s.some((p,j)=>inspect(i?segments[i-1][j]:legs[j].from,p,anchor,zone))||(s.length===2&&distance(s[0],s[1])<2)))return null;
   return segments;
 }
 const api={point,distance,inside,zoneContains,sameZone,project,unproject,inspect,split,range,size};
 if(typeof module!=='undefined'&&module.exports)module.exports=api;
 if(!root.document)return;
 const NS='http://www.w3.org/2000/svg';
 const svgNode=(tag,attrs={},text)=>{const el=document.createElementNS(NS,tag);for(const [k,v] of Object.entries(attrs))el.setAttribute(k,String(v));if(text!=null)el.textContent=text;return el;};
 const html=(tag,attrs={},text)=>{const el=document.createElement(tag);for(const [k,v] of Object.entries(attrs))el.setAttribute(k,v);if(text!=null)el.textContent=text;return el;};
 // Shared local map. All calculations use the underlying world coordinate
 // system, never image pixels. The optional zone image is only orientation.
 api.create=function(host,callbacks={}){
   const svg=svgNode('svg',{viewBox:'0 0 600 600',class:'cs-local-svg',role:'img','aria-label':'Yard-scale scene map; use the coordinate fields for keyboard entry'});
   const info=html('p',{class:'cs-local-info','aria-live':'polite'},'Select a point on the map.');
   const legend=html('div',{class:'cs-local-legend'});
   const bgLabel=html('label',{class:'cs-local-bg-toggle'}),bg=html('input',{type:'checkbox',checked:'checked'});bgLabel.append(bg,document.createTextNode(' Zone map background'));
   host.append(bgLabel,svg,info,legend);
   let state=null,drag=null,hover=null,chosen=null,notice='',overlay=null;
   const colors=['#64daec','#e2b765','#b69cf5','#f79a77','#cbd5e1','#ec86bc','#a5d66d','#8cb4fa'];
   const color=p=>Number(p.id)===Number(state.anchor.id)?'#81e6a0':colors[Math.max(0,state.actors.findIndex(a=>a.id===p.id))%colors.length];
   const getPoint=e=>{const c=svg.createSVGPoint();c.x=e.clientX;c.y=e.clientY;const t=svg.getScreenCTM();return t?unproject(c.matrixTransform(t.inverse()),state.anchor,state.zone):null;};
   const valid=p=>inside(p,state.anchor)&&zoneContains(p,state.zone);
   function draw(){
     svg.replaceChildren();legend.replaceChildren();overlay=null;
     if(!state||!point(state.anchor)){info.textContent='Choose a placed actor to center the map.';return;}
     const {anchor,zone,actors,routes=[],active,activation,completion}=state;
     const at=p=>project(p,anchor,zone);
     const add=(tag,attrs,t)=>{const el=svgNode(tag,attrs,t);svg.append(el);return el;};
     add('rect',{width:600,height:600,rx:8,fill:'#111d29'});
     if(bg.checked&&zone&&state.zoneId){
       const p=at({x:Number(zone.x1),y:Number(zone.y1)}),q=at({x:Number(zone.x2),y:Number(zone.y2)});
       if(q.x>p.x&&q.y>p.y)add('image',{href:'?placement_api=image&zone='+encodeURIComponent(state.zoneId)+'&rev=191',x:p.x,y:p.y,width:q.x-p.x,height:q.y-p.y,preserveAspectRatio:'none',opacity:.34,'pointer-events':'none'});
     }
     for(let n=0;n<=600;n+=10*scale){add('line',{x1:n,y1:0,x2:n,y2:600,class:'cs-local-grid'});add('line',{x1:0,y1:n,x2:600,y2:n,class:'cs-local-grid'});}
     const ring=(p,r,stroke,fill,dash='')=>{if(!point(p)||!Number.isFinite(r)||r<=0)return;const c=at(p);add('circle',{cx:c.x,cy:c.y,r:r*scale,stroke,fill,'stroke-width':1.5,'stroke-dasharray':dash,'pointer-events':'none'});};
     ring(anchor,range,'#e2b765','#e2b76508','7 5');
     if(completion>=5&&completion<=30)ring(anchor,completion,'#82d7a6','#82d7a610','4 4');
     if(activation>=5&&activation<=30)ring(anchor,activation,'#82d7a6','#82d7a61a');
     if(active?.from){ring(active.from,40,'#60a5fa','none','3 5');ring(active.from,2,'#60a5fa','none');}
     add('text',{x:300,y:42,class:'cs-local-text','text-anchor':'middle',fill:'#e2b765'},'100 yd scene boundary');
     for(const r of routes){
       if(!r.from||!r.to)continue;
       const a=at(r.from),b=at(r.to),selected=r.key===active?.key,c=r.issue?'#ff8585':selected?'#f4d28d':color(actors.find(p=>p.id===r.actor)||{id:r.actor});
       add('line',{x1:a.x,y1:a.y,x2:b.x,y2:b.y,stroke:c,'stroke-width':selected?3:1.8,'stroke-dasharray':r.depart?'8 4':'4 3',opacity:selected?1:.8});
       if(selected||r.issue)add('text',{x:(a.x+b.x)/2+7,y:(a.y+b.y)/2-7,class:'cs-local-text',fill:c},distance(r.from,r.to).toFixed(1)+' yd');
     }
     for(const p of actors){
       if(!point(p)||!sameZone(p,anchor))continue;const a=at(p);if(a.x<0||a.x>600||a.y<0||a.y>600)continue;
       const c=add('circle',{cx:a.x,cy:a.y,r:p.id===anchor.id?8:6,fill:color(p),stroke:'#101923','stroke-width':2});
       c.append(svgNode('title',{},p.name+' · '+distance(anchor,p).toFixed(1)+' yd from center'));
       add('text',{x:a.x+9,y:a.y-9,class:'cs-local-text',fill:color(p)},'A'+(actors.indexOf(p)+1));
     }
     // Draw endpoints last; larger hit targets allow touch and mouse drag.
     const ordered=[...routes.filter(r=>r.key!==active?.key),...routes.filter(r=>r.key===active?.key)];
     for(const r of ordered){
       if(!r.to)continue;const p=at(r.to);if(p.x<0||p.x>600||p.y<0||p.y>600)continue;
       const selected=r.key===active?.key,c=r.issue?'#ff8585':selected?'#f4d28d':color(actors.find(a=>a.id===r.actor)||{id:r.actor});
       const node=add('circle',{cx:p.x,cy:p.y,r:selected?7:5,fill:c,stroke:'#111d29','stroke-width':2});
       node.append(svgNode('title',{},r.label));
       add('circle',{cx:p.x,cy:p.y,r:13,fill:'transparent',class:'cs-local-handle','data-local-key':r.key});
       if(selected)add('text',{x:p.x+10,y:p.y+21,class:'cs-local-text',fill:c},r.label);
     }
     if(chosen&&!active){
       const p=at(chosen);add('circle',{cx:p.x,cy:p.y,r:8,fill:'#f4d28d',stroke:'#111d29','stroke-width':2});
       add('text',{x:p.x+11,y:p.y-11,class:'cs-local-text',fill:'#f4d28d'},'Selected · '+distance(chosen,anchor).toFixed(1)+' yd');
     }
     add('path',{d:'M20 570v7h'+(10*scale)+'v-7',stroke:'#e2e8f0',fill:'none','stroke-width':2});add('text',{x:20+5*scale,y:566,class:'cs-local-text','text-anchor':'middle',fill:'#e2e8f0'},'10 yd');
     for(const p of actors){
       const item=html('span',{class:'cs-local-actor-key'});const sw=html('span',{class:'cs-local-swatch'});sw.style.background=color(p);
       item.append(sw,document.createTextNode('A'+(actors.indexOf(p)+1)+' '+p.name+(p.id===anchor.id?' (center)':sameZone(p,anchor)?' · '+distance(p,anchor).toFixed(1)+' yd':' · different zone')));legend.append(item);
     }
     overlay=add('g',{'pointer-events':'none'});drawHover();
   }
   function drawHover(){
     if(overlay){overlay.replaceChildren();if(hover&&state){const p=project(hover,state.anchor,state.zone),ok=valid(hover);
       if(state.active?.from){const a=project(state.active.from,state.anchor,state.zone);overlay.append(svgNode('line',{x1:a.x,y1:a.y,x2:p.x,y2:p.y,stroke:ok?'#fff':'#ff8585','stroke-width':1,'stroke-dasharray':'2 3'}));}
       overlay.append(svgNode('circle',{cx:p.x,cy:p.y,r:5,fill:'none',stroke:ok?'#fff':'#ff8585','stroke-width':2}));
     }}readout();
   }
   function readout(){
     if(!state)return;
     if(hover){
       let msg='X '+hover.x.toFixed(4)+' · Y '+hover.y.toFixed(4)+' · '+distance(hover,state.anchor).toFixed(1)+' yd from center';
       if(state.active?.from)msg+=' · '+distance(hover,state.active.from).toFixed(1)+' yd movement leg';
       if(!valid(hover))msg+=' · outside allowed map area';
       else if(state.active?.from){const issue=inspect(state.active.from,hover,state.anchor,state.zone);if(issue)msg+=' · '+issue;}
       info.textContent=msg;
     }else info.textContent=notice||state.message||'10-yard grid · click to choose a point.';
   }
   svg.addEventListener('pointerdown',e=>{
     if(!state||e.button!==0||!callbacks.choose)return;
     const key=e.target.dataset.localKey;
     if(key)callbacks.select?.(key);
     if(!state.canChoose)return;
     drag={id:e.pointerId};svg.setPointerCapture(e.pointerId);hover=getPoint(e);drawHover();e.preventDefault();
   });
   svg.addEventListener('pointermove',e=>{if(!state)return;hover=getPoint(e);drawHover();});
   svg.addEventListener('pointerleave',()=>{if(!drag){hover=null;drawHover();}});
   svg.addEventListener('pointercancel',()=>{drag=null;hover=null;drawHover();});
   svg.addEventListener('pointerup',e=>{
     if(!drag||drag.id!==e.pointerId)return;
     const p=getPoint(e);drag=null;hover=null;
     if(svg.hasPointerCapture(e.pointerId))svg.releasePointerCapture(e.pointerId);
     if(!p||!valid(p)){notice='Choose a point within 100 yards and inside the zone map.';draw();return;}
     notice='Selected point · '+distance(p,state.anchor).toFixed(1)+' yd from center.';
     chosen=p;callbacks.choose(p);draw();
   });
   bg.addEventListener('change',draw);
   return {set(next){state=next;hover=null;chosen=null;notice='';draw();},notice(s){notice=s;readout();}};
 };
 root.CSLocalMap=api;
})(typeof window!=='undefined'?window:globalThis);
