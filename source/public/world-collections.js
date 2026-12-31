/* Creation Studio World Collections — original contributions GPL-3.0-only. */
(function(){
 "use strict";
 const workspace=document.getElementById("wc-workspace");
 if(workspace){
  const prefix="cs-world-collections:"+location.pathname+":";
  const get=k=>{try{return localStorage.getItem(prefix+k)}catch(e){return null}};
  const set=(k,v)=>{try{localStorage.setItem(prefix+k,String(v))}catch(e){}};
  const button=document.getElementById("wc-collapse"),resizer=document.getElementById("wc-resizer");
  function collapse(value){
   workspace.classList.toggle("is-collapsed",value);
   button.textContent=value?"›":"‹";button.title=value?"Expand collections":"Collapse collections";
   button.setAttribute("aria-expanded",String(!value));set("collapsed",value?"1":"0");
  }
  let width=Number(get("width"))||300;
  function resize(value){width=Math.min(480,Math.max(220,Math.round(value)));workspace.style.setProperty("--wc-width",width+"px");set("width",width)}
  resize(width);collapse(get("collapsed")==="1");
  button.addEventListener("click",()=>collapse(!workspace.classList.contains("is-collapsed")));
  let drag=null;
  resizer.addEventListener("pointerdown",e=>{if(e.button!==0)return;drag={x:e.clientX,width};resizer.setPointerCapture(e.pointerId);e.preventDefault()});
  resizer.addEventListener("pointermove",e=>{if(drag)resize(drag.width+e.clientX-drag.x)});
  ["pointerup","pointercancel","lostpointercapture"].forEach(t=>resizer.addEventListener(t,()=>drag=null));
  resizer.addEventListener("keydown",e=>{if(e.key==="ArrowLeft"||e.key==="ArrowRight"){resize(width+(e.key==="ArrowRight"?16:-16));e.preventDefault()}});
  document.querySelectorAll("[data-wc-branch]").forEach(d=>{
   const key="branch:"+d.dataset.wcBranch;
   d.open=d.dataset.current==="1"||get(key)==="1";
   d.addEventListener("toggle",()=>set(key,d.open?"1":"0"));
  });
  const dialog=document.getElementById("wc-folder-dialog");
  document.getElementById("wc-new-folder").addEventListener("click",()=>dialog.showModal());
  document.getElementById("wc-cancel-folder").addEventListener("click",()=>dialog.close());
  const selectAll=document.getElementById("wc-select-all"),members=[...document.querySelectorAll('#wc-assignment input[name="members[]"]')];
  selectAll.addEventListener("change",()=>members.forEach(c=>c.checked=selectAll.checked));
  members.forEach(c=>c.addEventListener("change",()=>{const n=members.filter(x=>x.checked).length;selectAll.checked=n===members.length;selectAll.indeterminate=n>0&&n<members.length}));
 }
 // Carry the validated collection-return query across same-editor appearance lookups
 // and form submissions only. Unrelated navigation never inherits this context.
 const params=new URLSearchParams(location.search),back=params.get("wc_back");
 if(!back||!document.querySelector(".wc-return-bar"))return;
 const editorView=params.has("edit")?"editor":params.get("view");
 const editorFamily=editorView==="bosses"||editorView==="creatureedit"?["bosses","creatureedit"]: [editorView];
 function addHidden(form){
  if(form.querySelector('input[name="wc_back"]'))return;
  const f=document.createElement("input");f.type="hidden";f.name="wc_back";f.value=back;form.appendChild(f);
 }
 for(const form of document.querySelectorAll("main form")){
  const method=(form.getAttribute("method")||"get").toLowerCase();
  if(method==="post")addHidden(form);
  else if(editorFamily.includes(form.querySelector('input[name="view"]')?.value)||form.querySelector('input[name="edit"]'))addHidden(form);
 }
 for(const a of document.querySelectorAll("main a[href]")){
  if(a.closest(".wc-return-bar")||a.hasAttribute("download"))continue;
  const raw=a.getAttribute("href");
  if(!raw.startsWith("?"))continue;
  const u=new URL(raw,location.href),view=u.searchParams.has("edit")?"editor":u.searchParams.get("view");
  // Do not leak context to the main dashboards or other creation types.
  if(editorFamily.includes(view)&&!(view==="worldboss"&&!u.searchParams.has("new")&&!u.searchParams.has("wbedit"))&&!(view==="portals"&&!u.searchParams.has("new")&&!u.searchParams.has("portal")&&!u.searchParams.has("draft"))&&!(view==="objects"&&!u.searchParams.has("new")&&!u.searchParams.has("object")&&!u.searchParams.has("duplicate"))){
   u.searchParams.set("wc_back",back);a.href=u.pathname+u.search+u.hash;
  }
 }
})();
