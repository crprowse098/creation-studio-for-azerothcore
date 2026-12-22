/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(()=>{
 const form=document.getElementById('scene-form');if(!form)return;
 const lines=document.getElementById('scene-lines'),add=document.getElementById('scene-add'),leader=document.getElementById('scene-leader'),radius=document.getElementById('scene-radius'),timeline=document.getElementById('scene-timeline'),mode=document.getElementById('scene-mode');
 const template=lines.firstElementChild.cloneNode(true);
 const routeKinds=['walk','run','ride','ride_pair','depart','depart_pair'], pairKinds=['ride_pair','depart_pair'],advancedKinds=['mount','dismount',...routeKinds];
 let mapPoint=null;
 const format=s=>String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');
 const get=(line,name)=>line.querySelector('[name="'+name+'[]"]');
 const coords=(line,suffix='')=>{const x=get(line,'route_x'+suffix).value,y=get(line,'route_y'+suffix).value;return x!==''&&y!==''&&Number.isFinite(Number(x))&&Number.isFinite(Number(y))?{x:Number(x),y:Number(y)}:null;};
 const local=window.CSLocalMap,planner=document.getElementById('scene-local-planner'),target=document.getElementById('scene-local-target'),splitBtn=document.getElementById('scene-local-split'),checks=document.getElementById('scene-local-checks');
 const homes=planner?Object.entries(JSON.parse(planner.dataset.actors)).map(([id,p])=>({...p,id:Number(id),x:Number(p.x),y:Number(p.y)})):[];
 const zones=planner?JSON.parse(planner.dataset.zones):{},lineIds=new WeakMap();let serial=0,activeKey='',routeRecords=[],splitPlan=null;
 const idFor=line=>{if(!lineIds.has(line))lineIds.set(line,String(++serial));return lineIds.get(line);};
 const keyFor=(line,suffix)=>idFor(line)+':'+suffix;
 const getHome=id=>homes.find(p=>p.id===Number(id));
 const labelFor=id=>getHome(id)?.name||'Unknown actor';
 const setCoords=(line,suffix,p)=>{get(line,'route_x'+suffix).value=p.x.toFixed(4);get(line,'route_y'+suffix).value=p.y.toFixed(4);};
 const mapWidget=local&&planner?local.create(document.getElementById('scene-local-map'),{
   select(key){activeKey=key;updateLocal();},
   choose(p){const r=routeRecords.find(r=>r.key===activeKey);if(!r)return;setCoords(r.line,r.suffix,p);update();}
 }):null;
 function updateLocal(){
   if(!mapWidget||mode.value!=='advanced')return;
   const anchor=getHome(leader.value),zone=zones[anchor?.zone],positions=new Map(homes.map(p=>[p.id,p])),departed=new Set();
   routeRecords=[];splitPlan=null;
   if(!anchor){target.disabled=true;splitBtn.disabled=true;mapWidget.set(null);return;}
   [...lines.children].forEach((line,i)=>{
     const kind=get(line,'kind').value;
     if(!routeKinds.includes(kind))return;
     const group=[{suffix:'',actor:Number(get(line,'speaker').value)}];if(pairKinds.includes(kind))group.push({suffix:'2',actor:Number(get(line,'partner').value)});
     const records=group.map(({suffix,actor})=>{
       const home=getHome(actor),from=positions.get(actor)||null,to=coords(line,suffix);
       let issue=!home||!local.sameZone(home,anchor)?'Actor is not in the controller’s zone.':actor===anchor.id?'The controller must remain stationary.':departed.has(actor)?'Actor has already departed.':local.inspect(from,to,anchor,zone);
       return {key:keyFor(line,suffix),line,suffix,actor,from,to,issue,step:i+1,depart:kind.startsWith('depart'),label:'Step '+(i+1)+' · '+labelFor(actor)};
     });
     if(records.length===2){
       if(records[0].actor===records[1].actor)records.forEach(r=>r.issue='Choose two different riders.');
       else if(records.every(r=>r.to)&&local.distance(records[0].to,records[1].to)<2)records.forEach(r=>r.issue='Keep paired endpoints at least 2 yards apart.');
     }
     for(const r of records){
       positions.set(r.actor,r.to);
       if(r.depart)departed.add(r.actor);
       routeRecords.push(r);
       const note=line.querySelector('[data-route-point="'+(r.suffix?'2':'1')+'"]');
       note.textContent=(r.from&&r.to?local.distance(r.from,r.to).toFixed(1)+' yd leg · ':'')+(r.to?local.distance(r.to,anchor).toFixed(1)+' yd from controller · ':'')+(r.issue||'Horizontal check passed; terrain checked on save.');
       note.classList.toggle('cs-local-route-error',!!r.issue);
       note.classList.toggle('cs-local-route-ok',!r.issue);
     }
   });
   if(!routeRecords.some(r=>r.key===activeKey))activeKey=routeRecords[0]?.key||'';
   target.replaceChildren();
   if(!routeRecords.length)target.append(new Option('Add a movement action to choose a waypoint',''));
   for(const r of routeRecords)target.append(new Option(r.label,r.key,false,r.key===activeKey));
   target.disabled=!routeRecords.length;
   const active=routeRecords.find(r=>r.key===activeKey);
   checks.replaceChildren();
   const addCheck=(msg,bad=false)=>{const p=document.createElement('p');p.className=bad?'cs-local-route-error':'cs-local-route-ok';p.textContent=msg;checks.append(p);};
   addCheck('Activation '+radius.value+' yd · completion '+form.querySelector('[name="completion_radius"]').value+' yd');
   const wrongHomes=homes.filter(p=>!local.sameZone(p,anchor)||!local.inside(p,anchor));
   if(wrongHomes.length)addCheck('Actor homes outside the controller’s zone or 50 yards: '+wrongHomes.map(p=>p.name).join(', '),true);
   const errors=routeRecords.filter(r=>r.issue);
   if(routeRecords.length)addCheck(errors.length?errors.length+' of '+routeRecords.length+' waypoint checks need attention.':routeRecords.length+' waypoint checks passed (horizontal).',!!errors.length);
   else addCheck('Choose a movement action in the timeline to plot it here.');
   if(active){
     addCheck(active.label+(active.from&&active.to?' · '+local.distance(active.from,active.to).toFixed(1)+' yd leg':'')+(active.issue?' · '+active.issue:''),!!active.issue);
     const members=routeRecords.filter(r=>r.line===active.line),kind=get(active.line,'kind').value;
     // Only split valid actor sequences with an overlong leg. Never silently
     // change authored endpoints, mount state, dialogue, or paired rider identity.
     if(members.every(r=>!r.issue||r.issue==='Movement leg exceeds 40 yards.')){
       const segments=local.split(members,anchor,zone);
       if(segments){
         const extra=segments.length-1;
         const currentDelay=[...lines.children].reduce((sum,l)=>sum+(Number(get(l,'delay').value)||0),0);
         const legs=[...lines.children].filter(l=>routeKinds.includes(get(l,'kind').value)).length;
         if(lines.children.length+extra<=24&&currentDelay+extra+20*(legs+extra)+15<=240)splitPlan={line:active.line,members,segments,kind};
         else addCheck('Splitting would exceed the scene step or travel-time budget.',true);
       }
     }
   }
   splitBtn.disabled=!splitPlan;
   if(splitPlan)addCheck('Split adds '+(splitPlan.segments.length-1)+' intermediate step(s). Review the new route on dry, open ground.');
   mapWidget.set({anchor,zone,zoneId:anchor.zone,actors:homes,routes:routeRecords,active,activation:Number(radius.value),completion:Number(form.querySelector('[name="completion_radius"]').value),canChoose:!!active,message:active?'Click to set '+active.label+' or drag its waypoint.':'Add a movement step, then choose its destination.'});
 }
 if(mapWidget){
   target.addEventListener('change',()=>{activeKey=target.value;updateLocal();});
   splitBtn.addEventListener('click',()=>{
     if(!splitPlan)return;
     const {line,members,segments,kind}=splitPlan,delay=get(line,'delay').value;
     for(let i=0;i<segments.length-1;i++){
       const clone=line.cloneNode(true);
       get(clone,'kind').value=kind==='depart'?'ride':kind==='depart_pair'?'ride_pair':kind;
       get(clone,'delay').value=i?1:delay;
       get(clone,'dialogue').value='';
       members.forEach((r,j)=>setCoords(clone,r.suffix,segments[i][j]));
       lines.insertBefore(clone,line);
     }
     get(line,'delay').value=1;
     // The final endpoints are the original entered values, not rounded substitutes.
     update();
   });
 }
 function update(){
   const advanced=mode.value==='advanced';const zone=form.querySelector('[data-scene-actor="'+leader.value+'"]')?.dataset.zone;const validMapPoint=mapPoint&&Number(mapPoint.zone)===Number(zone);let total=0,legs=0;const moving=new Set(),routes=[];let lastKind='talk';const children=[...lines.children];
   for(const el of form.querySelectorAll('[data-mode]'))el.hidden=el.dataset.mode!==mode.value;
   children.forEach((line,i)=>{
     const select=get(line,'kind');
     for(const o of select.options){const allowed=advanced?o.value!=='move':!advancedKinds.includes(o.value);o.hidden=!allowed;o.disabled=!allowed;}
     if(select.selectedOptions[0]?.disabled)select.value='talk';
     const kind=select.value,isRoute=routeKinds.includes(kind),isPair=pairKinds.includes(kind);
     for(const label of line.querySelectorAll('[data-kind]'))label.hidden=!label.dataset.kind.split(' ').includes(kind);
     get(line,'dialogue').required=kind==='talk';
     for(const key of ['route_x','route_y','route_x2','route_y2'])get(line,key).required=key.endsWith('2')?isPair:isRoute;
     if(kind==='move')moving.add(get(line,'speaker').value);
     if(isRoute){
       legs++;let p=coords(line);if(p)routes.push({...p,actor:Number(get(line,'speaker').value),step:i+1});
       if(isPair&&(p=coords(line,'2')))routes.push({...p,actor:Number(get(line,'partner').value),step:i+1});
     }
     const delay=get(line,'delay');delay.min=!advanced&&lastKind==='move'?6:(i===0&&kind!=='wait'?0:1);lastKind=kind;
     total+=Math.max(0,Number(delay.value)||0);
     line.querySelector('[data-line-label]').textContent='Step '+(i+1);
     line.querySelector('[data-line-time]').textContent=advanced?(isRoute?'Arrival barrier':legs?'After arrival + '+delay.value+'s':format(total)):format(total);
     for(const button of line.querySelectorAll('[data-route-map]'))button.disabled=!validMapPoint;
     line.querySelector('[data-move="-1"]').disabled=i===0;line.querySelector('[data-move="1"]').disabled=i===children.length-1;line.querySelector('[data-remove]').disabled=children.length===1;
   });
   add.disabled=children.length>=24;
   if(advanced)timeline.textContent=children.length+' steps · '+legs+' arrival barriers · '+format(total)+' scripted delay plus travel · 04:00 timeout'+(total+20*legs+15>240?' · Shorten the route or timeline.':'');
   else {total+=6*moving.size+(lastKind==='move'?6:0);timeline.textContent='Quest event at '+format(total+3)+' · Replay available after '+format(total+8)+(total+3>180?' · Shorten dialogue to 180 seconds.':'');}
   if(Number(radius.value)>20)timeline.textContent+=' · Large activation radius: speech bubbles may not be visible yet.';
   for(const el of form.querySelectorAll('[data-scene-actor]'))el.querySelector('[data-actor-role]').textContent=el.dataset.sceneActor===leader.value?'Stationary controller':'Participant';
   for(const actor of form.querySelectorAll('[data-mount-actor]')){
     const select=actor.querySelector('[data-mount-select]'),link=actor.querySelector('[data-mount-preview]');
     actor.hidden=actor.dataset.mountActor===leader.value;
     if(actor.hidden&&advanced){select.value='0';actor.querySelector('[type="checkbox"]').checked=false;}
     link.hidden=!Number(select.value);link.href='?view=discovery&catalog=displays&display='+encodeURIComponent(select.value);
   }
   updateLocal();
   window.dispatchEvent(new CustomEvent('cs-scene-preview',{detail:{leader:Number(leader.value),radius:Number(radius.value),advanced,routes:advanced?routes:[]}}));
 }
 add.onclick=()=>{if(lines.children.length>=24)return;const clone=template.cloneNode(true);get(clone,'kind').value='talk';get(clone,'speaker').value=leader.value;get(clone,'delay').value=4;get(clone,'dialogue').value='';for(const key of ['route_x','route_y','route_x2','route_y2'])get(clone,key).value='';lines.append(clone);update();get(clone,'dialogue').focus()};
 lines.addEventListener('click',e=>{const button=e.target.closest('button');if(!button)return;const line=button.closest('.scene-line');if(!line)return;
   if(button.hasAttribute('data-route-local')){
     activeKey=keyFor(line,button.dataset.routeLocal==='2'?'2':'');updateLocal();planner.scrollIntoView({block:'start',behavior:'smooth'});target.focus({preventScroll:true});return;
   }else if(button.hasAttribute('data-route-map')){
     if(!mapPoint)return;const suffix=button.dataset.routeMap==='2'?'2':'';
     get(line,'route_x'+suffix).value=mapPoint.x.toFixed(4);get(line,'route_y'+suffix).value=mapPoint.y.toFixed(4);
     line.querySelector('[data-route-point="'+button.dataset.routeMap+'"]').textContent='Selected map point copied. Terrain will be rechecked when saved.';
   }else if(button.hasAttribute('data-remove')&&lines.children.length>1)line.remove();
   else if(button.dataset.move==='-1'&&line.previousElementSibling)lines.insertBefore(line,line.previousElementSibling);
   else if(button.dataset.move==='1'&&line.nextElementSibling)lines.insertBefore(line.nextElementSibling,line);
   update();
 });
 window.addEventListener('cs-scene-map-point',e=>{mapPoint=e.detail;update();});
 form.addEventListener('input',update);form.addEventListener('change',update);update();
})();
