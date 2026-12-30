/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(function(root){
'use strict';
const keys=['map','zone','area','x','y','z','orientation','wait'],TAU=2*Math.PI;
const finite=v=>typeof v==='number'&&Number.isFinite(v),distance=(a,b)=>Math.hypot(a.x-b.x,a.y-b.y);
function pointIssue(p,a,r){
 if(!keys.every(k=>finite(p[k])))return 'Enter the actual map, zone, area, X/Y/Z, facing and wait.';
 if(!['map','zone','area','wait'].every(k=>Number.isInteger(p[k]))||p.map!==a.map||p.zone!==a.zone||p.area<1||p.area>65535)return 'Keep the waypoint on the spawn map and zone; enter its actual area ID.';
 if(Math.abs(p.x)>17066.666||Math.abs(p.y)>17066.666||Math.abs(p.z)>20000||p.orientation<0||p.orientation>TAU||p.wait<0||p.wait>3600)return 'GPS coordinate, facing or wait is out of range.';
 if(a.map===1&&a.zone===876&&(p.area!==876||p.x<16000||p.x>16500||p.y<16000||p.y>16500||p.z< -20||p.z>200))return 'GM Island coordinates are outside the supported area.';
 if(distance(p,a)>r+.001)return 'Waypoint is outside the patrol radius.';
 return '';
}
function routeIssue(mode,pts,a,r,geometry){
 if(!finite(r)||r<1||r>500)return 'Patrol radius must be 1–500 yards.';
 if(['stationary','random'].includes(mode))return '';
 const min=mode==='circle'?3:mode==='back'?2:1;
 if(pts.length<min||pts.length>60)return 'Add '+min+'–60 personally scouted waypoints.';
 for(let i=0;i<pts.length;i++){const issue=pointIssue(pts[i],a,r);if(issue)return 'Waypoint '+(i+1)+': '+issue;}
 const route=geometry.route(mode,a,pts);
 if(route.some((p,i)=>i>0&&distance(p,route[i-1])<.25))return 'Consecutive points must be at least 0.25 yards apart.';
 return '';
}
function generateSuggestions(mode,a,r,heading,wait,geometry){
 return geometry.generate(mode,a,r,heading,wait).map(p=>({...p,map:a.map,zone:a.zone,area:a.area,z:null,orientation:0}));
}
const api={pointIssue,routeIssue,generateSuggestions};
if(typeof module!=='undefined'&&module.exports)module.exports=api;
if(!root.document)return;
const $=id=>document.getElementById(id),host=$('gpspatrol');
if(!host)return;
const data=JSON.parse($('gpspatrolinitial').textContent),a=data.anchor,geom=root.CSPatrolGeometry,form=host.closest('form'),mode=$('gpspatrolmode'),radius=$('gpspatrolradius'),status=$('gpspatrolstatus'),svg=$('gpspatrolsvg'),rows=$('gpspatrolrows'),confirmBox=form.elements.gps_patrol_confirm;
const routed=()=>!['stationary','random'].includes(mode.value),number=e=>e.value.trim()===''?null:Number(e.value),R=()=>number(radius),scale=()=>250/Math.max(1,Math.min(500,R()||1));
const field=k=>$('gpspatrol-'+k);
let pts=data.points.map(p=>({...p})),editing=null,drag=null,down=null,dirty=false;
function read(){return Object.fromEntries(keys.map(k=>[k,number(field(k))]));}
function fill(p){for(const k of keys)field(k).value=p[k]??'';}
function defaultPoint(){return {map:a.map,zone:a.zone,area:a.area,x:null,y:null,z:null,orientation:0,wait:number($('gpspatrolwait'))??0};}
function begin(p,index=null){
 editing=index;dirty=true;fill(p);
 $('gpspatroleditlabel').textContent=index===null?'Add waypoint':'Edit waypoint '+(index+1);
 $('gpspatroladd').textContent=index===null?'Add waypoint':'Apply waypoint';
}
function reset(){editing=null;dirty=false;fill(defaultPoint());$('gpspatroleditlabel').textContent='Add waypoint';$('gpspatroladd').textContent='Add waypoint';}
function at(p){return {x:300-(p.y-a.y)*scale(),y:300-(p.x-a.x)*scale()};}
function world(p){return {x:Number((a.x-(p.y-300)/scale()).toFixed(5)),y:Number((a.y-(p.x-300)/scale()).toFixed(5))};}
function node(tag,attrs,t){const e=document.createElementNS('http://www.w3.org/2000/svg',tag);for(const [k,v] of Object.entries(attrs))e.setAttribute(k,String(v));if(t!=null)e.textContent=t;svg.append(e);return e;}
function draw(){
 svg.replaceChildren();node('rect',{width:600,height:600,fill:'#101b29',rx:8});
 const r=Math.max(1,Math.min(500,R()||1)),step=r>100?50:r>30?10:r>10?5:1;
 for(let i=300;i<=600;i+=step*scale())for(const n of new Set([i,600-i])){node('line',{x1:n,y1:0,x2:n,y2:600,stroke:'#718096',opacity:.3});node('line',{x1:0,y1:n,x2:600,y2:n,stroke:'#718096',opacity:.3});}
 node('circle',{cx:300,cy:300,r:250,stroke:'#e2b765','stroke-width':2,fill:'#e2b7650c','stroke-dasharray':'8 5'});
 node('text',{x:300,y:38,'text-anchor':'middle',fill:'#e2b765',class:'patrol-text'},r+' yd radius');
 const path=routed()?geom.route(mode.value,a,pts):[];
 if(path.length)node('polyline',{points:path.map(p=>{const q=at(p);return q.x+','+q.y;}).join(' '),stroke:'#71d3ef',fill:'none','stroke-width':2.5,'pointer-events':'none'});
 node('circle',{cx:300,cy:300,r:9,fill:'#e2b765',stroke:'#fff','stroke-width':2});
 node('text',{x:313,y:290,fill:'#e2b765',class:'patrol-text'},'Spawn');
 if(routed())pts.forEach((p,i)=>{const q=at(p),bad=pointIssue(p,a,r),color=bad?'#ff8585':'#71d3ef';node('circle',{cx:q.x,cy:q.y,r:9,fill:color,stroke:'#111827','stroke-width':2,'data-index':i});node('text',{x:q.x+12,y:q.y-10,fill:color,class:'patrol-text','pointer-events':'none'},i+1);});
 node('path',{d:'M20 570v7h'+step*scale()+'v-7',stroke:'#e2e8f0',fill:'none','stroke-width':2});node('text',{x:20+step*scale()/2,y:565,fill:'#e2e8f0','text-anchor':'middle',class:'patrol-text'},step+' yd');
}
function button(label,fn,disabled=false){const b=document.createElement('button');b.type='button';b.textContent=label;b.disabled=disabled;b.onclick=fn;return b;}
function serialize(){ $('gpspatrolpoints').value=JSON.stringify(routed()?pts:[]); }
function sync(redrawRows=true){
 serialize();draw();const issue=routeIssue(mode.value,pts,a,R(),geom);
 status.textContent=issue||(routed()?pts.length+' waypoints · reviewed coordinates required':mode.value==='stationary'?'Creature stays at spawn.':'Native random roaming; scout the entire radius.');
 if(!redrawRows)return;
 rows.replaceChildren();
 pts.forEach((p,i)=>{
  const row=document.createElement('div');row.className='patrol-row';
  const label=document.createElement('div');label.textContent=(i+1)+'. X '+p.x.toFixed(3)+' · Y '+p.y.toFixed(3)+' · Z '+(finite(p.z)?p.z.toFixed(3):'UNREVIEWED')+' · Area '+p.area+' · Wait '+p.wait+'s';row.append(label);
  row.append(button('Edit',()=>begin(p,i)),button('↑',()=>{[pts[i-1],pts[i]]=[pts[i],pts[i-1]];reset();changed();},i===0),button('↓',()=>{[pts[i+1],pts[i]]=[pts[i],pts[i+1]];reset();changed();},i===pts.length-1),button('Remove',()=>{pts.splice(i,1);reset();changed();}));rows.append(row);
 });
}
function changed(){confirmBox.checked=false;sync();}
function visibility(){
 const show=routed();$('gpspatrolroute').hidden=!show;$('gpspatrolspeedlabel').hidden=!show;$('gpspatrolradiuslabel').hidden=mode.value==='stationary';$('gpspatrolgenerate').hidden=!['circle','back'].includes(mode.value);$('gpspatrolconfirm').hidden=mode.value==='stationary';confirmBox.required=mode.value!=='stationary';reset();changed();
}
function pointer(e){const ctm=svg.getScreenCTM();if(!ctm)return null;const p=svg.createSVGPoint();p.x=e.clientX;p.y=e.clientY;return world(p.matrixTransform(ctm.inverse()));}
svg.onpointerdown=e=>{if(!routed())return;drag=e.target.dataset.index===undefined?null:Number(e.target.dataset.index);down={x:e.clientX,y:e.clientY};svg.setPointerCapture(e.pointerId);};
svg.onpointerup=e=>{
 if(!down||!routed())return;
 const p=pointer(e),index=drag,moved=Math.hypot(e.clientX-down.x,e.clientY-down.y)>3;drag=down=null;
 if(!p)return;
 if(index!==null&&!moved){begin(pts[index],index);return;}
 if(distance(p,a)>R()+.001){status.textContent='Choose a point inside the patrol radius.';return;}
 begin({...defaultPoint(),...(index!==null?pts[index]:{}),...p,z:null},index);
 status.textContent='Enter the actual standing Z and area for this point, then apply it.';
};
svg.onpointercancel=()=>{drag=down=null;};
svg.onpointermove=e=>{const p=pointer(e);if(p)$('gpspatrolcoords').textContent='X '+p.x.toFixed(3)+' · Y '+p.y.toFixed(3)+' · '+distance(p,a).toFixed(1)+' yd from spawn';};
$('gpspatroladd').onclick=()=>{
 const p=read(),issue=pointIssue(p,a,R());if(issue){status.textContent=issue;return;}
 if(editing===null){if(pts.length>=60){status.textContent='Maximum 60 waypoints.';return;}pts.push(p);}else pts[editing]=p;
 reset();changed();
};
$('gpspatrolcancel').onclick=()=>{reset();sync();};
$('gpspatrolimport').onclick=()=>{try{const p=root.CSGpsPlacement.parseGps($('gpspatrolpaste').value);begin({...p,wait:editing===null?(number($('gpspatrolwait'))??0):pts[editing].wait},editing);status.textContent='GPS loaded. Review, then '+(editing===null?'Add waypoint':'Apply waypoint')+'.';}catch(e){status.textContent=e.message;}};
$('gpspatrolgenerate').onclick=()=>{
 const r=R(),h=number($('gpspatrolheading')),wait=number($('gpspatrolwait'));
 if(!finite(r)||r<1||r>500||!finite(h)||h<0||h>360||!Number.isInteger(wait)||wait<0||wait>3600){status.textContent='Check radius, heading and wait.';return;}
 if(pts.length&&!root.confirm('Replace existing waypoints with unreviewed suggestions?'))return;
 pts=generateSuggestions(mode.value,a,r,h,wait,geom);reset();changed();
};
$('gpspatrolclear').onclick=()=>{if(!pts.length||root.confirm('Clear all waypoints?')){pts=[];reset();changed();}};
for(const k of keys)field(k).oninput=()=>{dirty=true;};
mode.onchange=visibility;radius.oninput=()=>{confirmBox.checked=false;sync(false);};
form.addEventListener('cs:recover-finish',e=>{
 const r=e.detail.rows.find(r=>r.key==='patrol_points'&&r.type==='hidden');if(!r)return;
 try{const a=JSON.parse(r.value);if(!Array.isArray(a)||a.length>60||!a.every(p=>p&&keys.every(k=>Number.isFinite(p[k]))))return;
   pts=a.map(p=>({...p}));reset();changed();e.detail.restored.add(r);
 }catch{}
});
form.addEventListener('submit',e=>{
 serialize();const issue=dirty&&routed()?'Apply or cancel the unfinished waypoint edit.':routeIssue(mode.value,pts,a,R(),geom);
 if(issue){e.preventDefault();status.textContent=issue;root.alert(issue);}
},true);
visibility();
})(typeof window!=='undefined'?window:globalThis);
