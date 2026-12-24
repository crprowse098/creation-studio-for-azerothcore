/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
// Placement tabs keep all editors mounted. The route map and action editor
// intentionally share the same scene-form and ordered POST fields.
(function initPlacementTabs(){
 const root=document.getElementById('placement-workspace');if(!root)return;
 const nav=document.getElementById('placement-tabs'),tabs=[...nav.querySelectorAll('[data-placement-tab]')],panes=[...root.querySelectorAll('[data-placement-pane]')],shared=root.querySelector('[data-placement-shared="scene"]');
 const keys=['location','actors','director','routes'],hashes={location:'#placement-pane-location',actors:'#actor-layout',director:'#scene-builder',routes:'#scene-local-planner'};
 const dirtyForms=new Map();let submitting=false;
 const signature=form=>JSON.stringify([...new FormData(form)].filter(([key])=>!['placement_tab','actor_ack'].includes(key)));
 function register(form,dirty){if(form)dirtyForms.set(form,dirty);}
 function show(key,{focus=false,hash=true}={}){
   if(!keys.includes(key))return;
   for(const button of tabs){
     const selected=button.dataset.placementTab===key;
     button.classList.toggle('active',selected);button.setAttribute('aria-selected',String(selected));button.tabIndex=selected?0:-1;
     if(selected&&focus)button.focus();
   }
   for(const pane of panes)pane.hidden=pane.dataset.placementPane!==key;
   shared.hidden=key!=='director'&&key!=='routes';
   const heading=document.getElementById('placement-scene-heading'),subheading=document.getElementById('placement-scene-subheading');
   if(heading)heading.textContent=key==='routes'?'Route Planner':'Quest Scene Director';
   if(subheading)subheading.textContent=key==='routes'?'Plot movement waypoints and check route distances.':'Conversation, mounted actors, route choreography and quest completion.';
   for(const item of root.querySelectorAll('[data-placement-director-only]'))item.hidden=key!=='director';
   const field=document.getElementById('scene-placement-tab');if(field)field.value=key;
   if(hash&&window.location.hash!==hashes[key])window.history.replaceState(null,'',hashes[key]);
 }
 const fromHash=()=>keys.find(key=>window.location.hash===hashes[key]||window.location.hash==='#placement-pane-'+key);
 for(const button of tabs){
   button.addEventListener('click',()=>show(button.dataset.placementTab));
   button.addEventListener('keydown',e=>{
     const i=keys.indexOf(button.dataset.placementTab);
     let next=e.key==='ArrowRight'?keys[(i+1)%keys.length]:e.key==='ArrowLeft'?keys[(i+keys.length-1)%keys.length]:e.key==='Home'?keys[0]:e.key==='End'?keys[keys.length-1]:null;
     if(next){e.preventDefault();show(next,{focus:true});}
   });
 }
 root.addEventListener('click',e=>{const b=e.target.closest('[data-placement-open]');if(b)show(b.dataset.placementOpen,{focus:true});});
 // An invalid required control may be inside the other half of the scene form.
 // Reveal it before the browser attempts to focus the validation error.
 root.addEventListener('invalid',e=>{const pane=e.target.closest('[data-placement-pane]');if(pane)show(pane.dataset.placementPane);},true);
 root.addEventListener('submit',e=>{
   if(e.defaultPrevented)return;
   if([...dirtyForms].some(([form,isDirty])=>form!==e.target&&isDirty())&&!window.confirm('Another placement tab has unsaved changes. Saving this form reloads the page and discards those changes. Continue?')){e.preventDefault();return;}
   submitting=true;
 });
 window.addEventListener('beforeunload',e=>{if(!submitting&&[...dirtyForms.values()].some(isDirty=>isDirty())){e.preventDefault();e.returnValue='';}});
 window.addEventListener('pageshow',()=>{submitting=false;});
 window.addEventListener('hashchange',()=>{const key=fromHash();if(key)show(key,{hash:false});});
 window.CSPlacementTabs={show,register,signature};
 const locationForm=document.getElementById('psform');
 if(locationForm){const initial=signature(locationForm);register(locationForm,()=>signature(locationForm)!==initial);}
 nav.hidden=false;
 show(root.dataset.startTab||fromHash()||'location',{hash:false});
})();
(()=>{
 const form=document.getElementById('scene-form');if(!form)return;
 const tabs=window.CSPlacementTabs,openDirector=()=>tabs?.show('director'),openRoutes=()=>tabs?.show('routes');
 const maxSteps=Number(form.dataset.maxSteps)||24;
 const lines=document.getElementById('scene-lines'),add=document.getElementById('scene-add'),leader=document.getElementById('scene-leader'),radius=document.getElementById('scene-radius'),timeline=document.getElementById('scene-timeline'),mode=document.getElementById('scene-mode');
 const template=lines.firstElementChild.cloneNode(true);
 const routeKinds=['walk','run','ride','ride_pair','depart','depart_pair'], pairKinds=['ride_pair','depart_pair'],advancedKinds=['mount','dismount','reveal','hide',...routeKinds];
 let mapPoint=null;
 const format=s=>String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');
 const get=(line,name)=>line.querySelector('[name="'+name+'[]"],[data-scene-field="'+name+'"]');
 const coords=(line,suffix='')=>{const x=get(line,'route_x'+suffix).value,y=get(line,'route_y'+suffix).value;return x!==''&&y!==''&&Number.isFinite(Number(x))&&Number.isFinite(Number(y))?{x:Number(x),y:Number(y)}:null;};
 const local=window.CSLocalMap,planner=document.getElementById('scene-local-planner'),target=document.getElementById('scene-local-target'),splitBtn=document.getElementById('scene-local-split'),checks=document.getElementById('scene-local-checks');
 const homes=planner?Object.entries(JSON.parse(planner.dataset.actors)).map(([id,p])=>({...p,id:Number(id),x:Number(p.x),y:Number(p.y)})):[];
 const zones=planner?JSON.parse(planner.dataset.zones):{},lineIds=new WeakMap();let serial=0,activeKey='',routeRecords=[],splitPlan=null;
 const idFor=line=>{if(!lineIds.has(line))lineIds.set(line,String(++serial));return lineIds.get(line);};
 const keyFor=(line,suffix)=>idFor(line===editor&&editing?editing:line)+':'+suffix;
 const getHome=id=>homes.find(p=>p.id===Number(id));
 const labelFor=id=>getHome(id)?.name||'Unknown actor';
 // Keep real ordered, named fields as the POST contract; the single scratch
 // editor has no names, so an unfinished step can never be submitted by accident.
 const fields=['speaker','delay','kind','channel','gesture','destination','dialogue','route_x','route_y','partner','route_x2','route_y2'];
 const copyValues=(from,to)=>fields.forEach(name=>get(to,name).value=get(from,name).value);
 const values=line=>JSON.stringify(fields.map(name=>get(line,name).value));
 const make=(tag,cls='',value='')=>{const el=document.createElement(tag);if(cls)el.className=cls;if(value)el.textContent=value;return el;};
 const button=(label,fn)=>{const b=make('button','',label);b.type='button';b.addEventListener('click',fn);return b;};
 const editor=template.cloneNode(true);
 const editorPanel=make('section','scene-step-editor'),editorHeading=make('h4','','Add a scene step');
 editorPanel.id='scene-step-editor';editorPanel.append(editorHeading,make('p','muted','Add or update each action below, then save the conversation to keep the complete timeline.'),editor);
 editor.querySelector('.scene-line-head').remove();
 for(const name of fields){const f=get(editor,name);f.removeAttribute('name');f.dataset.sceneField=name;f.removeAttribute('required');}
 const editorButtons=make('div','scene-editor-buttons'),cancel=button('Cancel',()=>{resetEditor();update();});
 const editorStatus=make('p','muted');editorStatus.setAttribute('role','status');
 editorButtons.append(add,cancel);editorPanel.append(editorButtons,editorStatus);
 const summary=make('div','scene-summary');summary.id='scene-summary';summary.setAttribute('aria-label','Ordered scene timeline');
 lines.before(editorPanel);lines.after(summary);lines.hidden=true;
 let editing=null,baseline='',lastMode=mode.value;
 function prepStored(line){for(const name of fields){const f=get(line,name);f.removeAttribute('required');f.removeAttribute('min');f.removeAttribute('max');}}
 if(lines.dataset.initialEmpty==='1')lines.replaceChildren();
 for(const row of lines.children)prepStored(row);
 function normalizeActions(line){
   const select=get(line,'kind'),advanced=mode.value==='advanced';
   for(const o of select.options){const allowed=advanced?o.value!=='move':!advancedKinds.includes(o.value);o.hidden=!allowed;o.disabled=!allowed;}
   if(select.selectedOptions[0]?.disabled){const previous=select.value;select.value='talk';if(line===editor)editorStatus.textContent='The '+previous+' action is unavailable in this scene mode. Choose the matching scene mode, or remove the old movement step, recreate it and reposition it in the timeline.';}
   const kind=select.value;
   for(const part of line.querySelectorAll('[data-kind]'))part.hidden=!part.dataset.kind.split(' ').includes(kind);
 }
 function resetEditor(){
   editing=null;copyValues(template,editor);get(editor,'kind').value='talk';get(editor,'speaker').value=leader.value;
   get(editor,'delay').value=lines.children.length?'4':'0';get(editor,'dialogue').value='';get(editor,'channel').value='say';
   for(const name of ['route_x','route_y','route_x2','route_y2'])get(editor,name).value='';
   normalizeActions(editor);for(const note of editor.querySelectorAll('[data-route-point]')){note.textContent='';note.classList.remove('cs-local-route-error','cs-local-route-ok');}baseline=values(editor);editorStatus.textContent='';
 }
 const dirty=()=>values(editor)!==baseline;
 function projectedRows(){
   const saved=[...lines.children];
   if(editing)return saved.map(row=>row===editing?editor:row);
   return dirty()&&routeKinds.includes(get(editor,'kind').value)&&saved.length<maxSteps?[...saved,editor]:saved;
 }
 function beginEdit(row){
   openDirector();
   if(row===editing){editorPanel.scrollIntoView({block:'center'});return;}
   if(dirty()&&!window.confirm('Discard the unsaved action editor changes?'))return;
   editing=row;copyValues(row,editor);normalizeActions(editor);baseline=values(editor);
   if(routeKinds.includes(get(editor,'kind').value))activeKey=keyFor(editor,'');
   editorStatus.textContent='';update();editorPanel.scrollIntoView({block:'center',behavior:'smooth'});get(editor,'speaker').focus({preventScroll:true});
 }
 function validateStep(line,index,previous,requireRoute){
   const d=get(line,'delay').value,kind=get(line,'kind').value,min=mode.value==='basic'&&previous==='move'?6:index===0&&kind!=='wait'?0:1;
   if(d===''||!Number.isInteger(Number(d))||Number(d)<min||Number(d)>30)return 'Delay must be '+min+'–30 seconds.';
   if(kind==='talk'&&!get(line,'dialogue').value.trim())return 'Enter the dialogue for this step.';
   if(requireRoute&&routeKinds.includes(kind)&&(!coords(line)||(pairKinds.includes(kind)&&!coords(line,'2'))))return 'Choose all route destinations on the local map.';
   return '';
 }
 function storeEditor(){
   if(!editing&&lines.children.length>=maxSteps)return;
   const list=[...lines.children],index=editing?list.indexOf(editing):list.length;
   const error=validateStep(editor,index,index?get(list[index-1],'kind').value:'',false);
   if(error){editorStatus.textContent=error;return;}
   const row=editing||template.cloneNode(true),oldKey=keyFor(editor,''),selectedSuffix=activeKey===keyFor(editor,'2')?'2':'';
   copyValues(editor,row);prepStored(row);if(!editing)lines.append(row);
   if(routeKinds.includes(get(row,'kind').value))activeKey=keyFor(row,pairKinds.includes(get(row,'kind').value)?selectedSuffix:'');
   else if(activeKey===oldKey)activeKey='';
   const message=editing?'Step updated.':'Step added.';
   resetEditor();update();editorStatus.textContent=message+' Save the conversation to keep timeline changes.';
 }
 function reorder(row,offset){
   const other=offset<0?row.previousElementSibling:row.nextElementSibling;if(!other)return;
   if(offset<0)lines.insertBefore(row,other);else lines.insertBefore(other,row);
   if(!editing&&!dirty())resetEditor();update();
   summary.querySelector('[data-step-id="'+idFor(row)+'"] button[data-order="'+offset+'"]')?.focus();
 }
 // Replay the visibility state of the ordered draft timeline. This is only
 // a hint; PHP repeats the checks against the saved placement identities.
 function initialHidden(){return new Set([...form.querySelectorAll('[data-initial-hidden]')].filter(c=>c.checked&&c.dataset.initialHidden!==leader.value).map(c=>c.dataset.initialHidden));}
 function visibilityIssues(rows){
   if(mode.value!=='advanced')return [];
   const hidden=initialHidden(),departed=new Set();
   return rows.map(row=>{
     const kind=get(row,'kind').value,id=get(row,'speaker').value,partner=get(row,'partner').value;
     if(departed.has(id))return 'This actor has already departed.';
     if(kind==='hide'||kind==='reveal'){
       if(id===leader.value)return 'The scene controller must remain visible.';
       if(kind==='hide'&&hidden.has(id)||kind==='reveal'&&!hidden.has(id))return 'Actor is already '+(hidden.has(id)?'hidden.':'visible.');
       if(kind==='hide')hidden.add(id);else hidden.delete(id);
     }else if(hidden.has(id)&&!['mount','dismount','wait'].includes(kind))return 'Reveal this actor before dialogue, gestures or movement.';
     if(kind==='face'&&(hidden.has(get(row,'destination').value)||departed.has(get(row,'destination').value)))return 'Choose a visible actor who has not departed.';
     if(pairKinds.includes(kind)&&(hidden.has(partner)||departed.has(partner)))return 'Reveal the second rider before paired movement; departed riders cannot return during playback.';
     if(kind==='depart'||kind==='depart_pair'){departed.add(id);if(kind==='depart_pair')departed.add(partner);}
     return '';
   });
 }
 function renderSummary(){
   summary.replaceChildren();
   if(!lines.children.length){summary.append(make('p','muted','No steps yet. Add the first action above.'));return;}
   const issues=visibilityIssues([...lines.children]);
   [...lines.children].forEach((row,i)=>{
     const kind=get(row,'kind').value,card=make('article','scene-step-card');card.dataset.stepId=idFor(row);
     card.classList.toggle('scene-step-selected',row===editing);
     const header=make('div','scene-step-card-head'),actor=get(row,'speaker').selectedOptions[0]?.textContent||'Actor';
     const action=get(row,'kind').selectedOptions[0]?.textContent||kind;
     header.append(make('strong','','Step '+(i+1)+' · '+actor),make('span','scene-step-action',action),make('span','scene-step-time',get(row,'delay').value+'s · '+row.querySelector('[data-line-time]').textContent));
     card.append(header);
     let detail='';
     if(kind==='talk')detail=(get(row,'channel').selectedOptions[0]?.textContent||'Say')+': “'+get(row,'dialogue').value+'”';
     else if(kind==='gesture')detail=get(row,'gesture').selectedOptions[0]?.textContent||'';
     else if(kind==='reveal'||kind==='hide')detail=kind==='reveal'?'Make actor visible at its current position.':'Make actor invisible at its current position.';
     else if(kind==='move'||kind==='face')detail='Target: '+(get(row,'destination').selectedOptions[0]?.textContent||'');
     else if(routeKinds.includes(kind)){
       const fmt=p=>p?'X '+p.x.toFixed(3)+' · Y '+p.y.toFixed(3):'Waypoint not set';
       detail=fmt(coords(row));
       if(pairKinds.includes(kind))detail+=' | '+(get(row,'partner').selectedOptions[0]?.textContent||'Second rider')+': '+fmt(coords(row,'2'));
     }
     if(detail)card.append(make('p','scene-step-detail',detail));
     const issue=validateStep(row,i,i?get(lines.children[i-1],'kind').value:'',true)||issues[i];
     if(issue)card.append(make('p','cs-local-route-error',issue));
     const actions=make('div','scene-step-controls');
     const up=button('↑ Move up',()=>reorder(row,-1)),down=button('↓ Move down',()=>reorder(row,1));
     up.dataset.order='-1';down.dataset.order='1';up.disabled=i===0;down.disabled=i===lines.children.length-1;
     actions.append(button(row===editing?'Editing…':'Edit',()=>beginEdit(row)),up,down,button('Remove',()=>{
       if(row===editing&&dirty()&&!window.confirm('Remove this step and discard its unsaved edits?'))return;
       const reset=row===editing||(!editing&&!dirty());row.remove();if(reset)resetEditor();update();
     }));
     card.append(actions);summary.append(card);
   });
 }
 function renderEditor(validMapPoint){
   normalizeActions(editor);
   const index=editing?[...lines.children].indexOf(editing):lines.children.length;
   const previous=index>0?get(lines.children[index-1],'kind').value:'';
   const kind=get(editor,'kind').value,delay=get(editor,'delay');
   // The scratch editor is not part of native form validation; the timeline
   // is explicitly validated before submission.
   delay.removeAttribute('min');delay.removeAttribute('max');delay.title='0–30 seconds; first step may start immediately.';
   editorHeading.textContent=editing?'Edit step '+(index+1):'Add a scene step';
   add.textContent=editing?'Update step':'+ Add scene step';add.disabled=!editing&&lines.children.length>=maxSteps;
   cancel.hidden=!editing&&!dirty();
   for(const b of editor.querySelectorAll('[data-route-map]'))b.disabled=!validMapPoint;
   for(const b of editor.querySelectorAll('[data-route-local]'))b.disabled=!mapWidget||mode.value!=='advanced'||(!editing&&lines.children.length>=maxSteps);
   if(previous==='move'&&mode.value==='basic')delay.title='6–30 seconds after movement.';
   renderSummary();
 }
 resetEditor();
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
   projectedRows().forEach((line,i)=>{
     const kind=get(line,'kind').value;
     if(!routeKinds.includes(kind))return;
     const group=[{suffix:'',actor:Number(get(line,'speaker').value)}];if(pairKinds.includes(kind))group.push({suffix:'2',actor:Number(get(line,'partner').value)});
     const records=group.map(({suffix,actor})=>{
       const home=getHome(actor),from=positions.get(actor)||null,to=coords(line,suffix);
       let issue=!home||!local.sameZone(home,anchor)?'Actor is not in the controller’s zone.':actor===anchor.id?'The controller must remain stationary.':departed.has(actor)?'Actor has already departed.':local.inspect(from,to,anchor,zone);
       return {key:keyFor(line,suffix),line,suffix,actor,from,to,issue,step:i+1,depart:kind.startsWith('depart'),label:'Step '+(i+1)+(line===editor?' (editor)':'')+' · '+labelFor(actor)};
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
   if(wrongHomes.length)addCheck('Actor homes outside the controller’s zone or 100 yards: '+wrongHomes.map(p=>p.name).join(', '),true);
   const errors=routeRecords.filter(r=>r.issue);
   if(routeRecords.length)addCheck(errors.length?errors.length+' of '+routeRecords.length+' waypoint checks need attention.':routeRecords.length+' waypoint checks passed (horizontal).',!!errors.length);
   else addCheck('Choose a movement action in the timeline to plot it here.');
   if(active){
     addCheck(active.label+(active.from&&active.to?' · '+local.distance(active.from,active.to).toFixed(1)+' yd leg':'')+(active.issue?' · '+active.issue:''),!!active.issue);
     const members=routeRecords.filter(r=>r.line===active.line),kind=get(active.line,'kind').value;
     // Only split valid actor sequences with an overlong leg. Never silently
     // change authored endpoints, mount state, dialogue, or paired rider identity.
     if(!editing&&!dirty()&&members.every(r=>r.line!==editor&&(!r.issue||r.issue==='Movement leg exceeds 40 yards.'))){
       const segments=local.split(members,anchor,zone);
       if(segments){
         const extra=segments.length-1;
         const currentDelay=[...lines.children].reduce((sum,l)=>sum+(Number(get(l,'delay').value)||0),0);
         const legs=[...lines.children].filter(l=>routeKinds.includes(get(l,'kind').value)).length;
         if(lines.children.length+extra<=maxSteps&&currentDelay+extra+20*(legs+extra)+15<=240)splitPlan={line:active.line,members,segments,kind};
         else addCheck('Splitting would exceed the scene step or travel-time budget.',true);
       }
     }
   }
   splitBtn.disabled=!splitPlan;
   if(splitPlan)addCheck('Split adds '+(splitPlan.segments.length-1)+' intermediate step(s). Review the new route on dry, open ground.');
   mapWidget.set({anchor,zone,zoneId:anchor.zone,actors:homes,routes:routeRecords,active,activation:Number(radius.value),completion:Number(form.querySelector('[name="completion_radius"]').value),canChoose:!!active,message:active?'Click to set '+active.label+' or drag its waypoint.':'Add a movement step, then choose its destination.'});
 }
 if(mapWidget){
   const back=button('Return to step editor',()=>{openDirector();editorPanel.scrollIntoView({block:'center',behavior:'smooth'});});planner.querySelector('.cs-local-controls').append(back);
   target.addEventListener('change',()=>{activeKey=target.value;updateLocal();});
   splitBtn.addEventListener('click',()=>{
     if(!splitPlan)return;
     const {line,members,segments,kind}=splitPlan,delay=get(line,'delay').value;
     for(let i=0;i<segments.length-1;i++){
       const clone=line.cloneNode(true);copyValues(line,clone);prepStored(clone);
       get(clone,'kind').value=kind==='depart'?'ride':kind==='depart_pair'?'ride_pair':kind;
       get(clone,'delay').value=i?1:delay;
       get(clone,'dialogue').value='';
       members.forEach((r,j)=>setCoords(clone,r.suffix,segments[i][j]));
       lines.insertBefore(clone,line);
     }
     get(line,'delay').value=1;resetEditor();
     // The final endpoints are the original entered values, not rounded substitutes.
     update();
   });
 }
 function update(){
   if(lastMode!==mode.value){const wasDirty=dirty();lastMode=mode.value;normalizeActions(editor);if(!wasDirty){if(editing)baseline=values(editor);else resetEditor();}}
   const advanced=mode.value==='advanced';const zone=form.querySelector('[data-scene-actor="'+leader.value+'"]')?.dataset.zone;const validMapPoint=mapPoint&&Number(mapPoint.zone)===Number(zone);let total=0,legs=0;const moving=new Set(),routes=[];let lastKind='talk';const children=[...lines.children];
   for(const el of form.querySelectorAll('[data-mode]'))el.hidden=el.dataset.mode!==mode.value;
   children.forEach((line,i)=>{
     normalizeActions(line);
     const kind=get(line,'kind').value,isRoute=routeKinds.includes(kind),isPair=pairKinds.includes(kind);
     if(kind==='move')moving.add(get(line,'speaker').value);
     if(isRoute){
       legs++;let p=coords(line);if(p)routes.push({...p,actor:Number(get(line,'speaker').value),step:i+1});
       if(isPair&&(p=coords(line,'2')))routes.push({...p,actor:Number(get(line,'partner').value),step:i+1});
     }
     const delay=get(line,'delay');lastKind=kind;
     total+=Math.max(0,Number(delay.value)||0);
     line.querySelector('[data-line-label]').textContent='Step '+(i+1);
     line.querySelector('[data-line-time]').textContent=advanced?(isRoute?'Arrival barrier':legs?'After arrival + '+delay.value+'s':format(total)):format(total);
     for(const button of line.querySelectorAll('[data-route-map]'))button.disabled=!validMapPoint;
     line.querySelector('[data-move="-1"]').disabled=i===0;line.querySelector('[data-move="1"]').disabled=i===children.length-1;line.querySelector('[data-remove]').disabled=children.length===1;
   });

   if(advanced)timeline.textContent=children.length+' / '+maxSteps+' steps · '+legs+' arrival barriers · '+format(total)+' scripted delay plus travel · 04:00 timeout'+(total+20*legs+15>240?' · Shorten the route or timeline.':'');
   else {total+=6*moving.size+(lastKind==='move'?6:0);timeline.textContent=children.length+' / '+maxSteps+' steps · Quest event at '+format(total+3)+' · Replay available after '+format(total+8)+(total+3>180?' · Shorten dialogue to 180 seconds.':'');}
   if(Number(radius.value)>20)timeline.textContent+=' · Large activation radius: speech bubbles may not be visible yet.';
   const staged=advanced?initialHidden():new Set();
   for(const el of form.querySelectorAll('[data-scene-actor]'))el.querySelector('[data-actor-role]').textContent=el.dataset.sceneActor===leader.value?'Stationary controller':staged.has(el.dataset.sceneActor)?'Starts hidden':'Participant';
   for(const actor of form.querySelectorAll('[data-mount-actor]')){
     const select=actor.querySelector('[data-mount-select]'),link=actor.querySelector('[data-mount-preview]');
     actor.hidden=actor.dataset.mountActor===leader.value;
     if(actor.hidden&&advanced){select.value='0';for(const c of actor.querySelectorAll('[type="checkbox"]'))c.checked=false;}
     link.hidden=!Number(select.value);link.href='?view=discovery&catalog=displays&display='+encodeURIComponent(select.value);
   }
   renderEditor(validMapPoint);updateLocal();
   window.dispatchEvent(new CustomEvent('cs-scene-preview',{detail:{leader:Number(leader.value),radius:Number(radius.value),advanced,routes:advanced?routes:[]}}));
 }
 add.onclick=storeEditor;
 editor.addEventListener('click',e=>{
   const b=e.target.closest('button');if(!b)return;
   if(b.hasAttribute('data-route-local')){
     activeKey=keyFor(editor,b.dataset.routeLocal==='2'?'2':'');updateLocal();
     openRoutes();planner.scrollIntoView({block:'start',behavior:'smooth'});target.focus({preventScroll:true});
   }else if(b.hasAttribute('data-route-map')&&mapPoint){
     setCoords(editor,b.dataset.routeMap==='2'?'2':'',mapPoint);update();
   }
 });
 form.addEventListener('submit',e=>{
   if(dirty()){e.preventDefault();openDirector();editorStatus.textContent='Add or update this step, or cancel its changes, before saving the conversation.';editorPanel.scrollIntoView({block:'center'});return;}
   if(!lines.children.length){e.preventDefault();openDirector();editorStatus.textContent='Add at least one scene step before saving.';editorPanel.scrollIntoView({block:'center'});return;}
   const rows=[...lines.children],issues=visibilityIssues(rows);
   for(let i=0;i<rows.length;i++){
     const error=validateStep(rows[i],i,i?get(rows[i-1],'kind').value:'',true)||issues[i];
     if(error){e.preventDefault();beginEdit(rows[i]);editorStatus.textContent=error;return;}
   }
 });
 window.addEventListener('cs-scene-map-point',e=>{mapPoint=e.detail;update();});
 const onFormChange=e=>{if(e.target===leader&&!editing&&!dirty())resetEditor();update();};
 form.addEventListener('input',onFormChange);form.addEventListener('change',onFormChange);update();
 if(tabs){const initial=tabs.signature(form);tabs.register(form,()=>dirty()||tabs.signature(form)!==initial);}
})();
