/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(()=>{
const f=document.getElementById('go-form');if(!f)return;
const type=f.elements.object_type,zone=document.getElementById('go-zone'),map=document.getElementById('go-map'),status=document.getElementById('go-map-status');
function fields(){if(!type)return;for(const el of f.querySelectorAll('[data-go-type]')){const visible=el.dataset.goType===type.value;el.hidden=!visible;for(const input of el.querySelectorAll('input,textarea')){input.disabled=!visible;input.required=visible;}}}
function load(){map.src='?placement_api=image&zone='+encodeURIComponent(zone.value);status.textContent='Select a map point, or enter precise coordinates.';}
zone.addEventListener('change',()=>{f.elements.x.value='';f.elements.y.value='';load();});
map.addEventListener('click',async e=>{const r=map.getBoundingClientRect(),selected=zone.value;status.textContent='Checking terrain…';try{const response=await fetch('?placement_api=point&zone='+encodeURIComponent(selected)+'&u='+((e.clientX-r.left)/r.width)+'&v='+((e.clientY-r.top)/r.height));const p=await response.json();if(zone.value!==selected)return;if(!response.ok||p.error)throw Error(p.error||'Terrain lookup failed');f.elements.x.value=p.x;f.elements.y.value=p.y;status.textContent='Terrain height: '+Number(p.z).toFixed(3)+'; area '+p.area;}catch(e){status.textContent=e.message;}});
if(type){type.addEventListener('change',fields);document.querySelectorAll('[data-go-appearance]').forEach(b=>b.addEventListener('click',()=>{f.elements.appearance.value=b.dataset.goAppearance;type.value=b.dataset.goType;fields();f.scrollIntoView({behavior:'smooth'});}));fields();}
load();
})();
