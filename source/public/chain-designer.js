/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see LICENSE and NOTICE. */
(()=>{
const pick=document.getElementById('qc-pick'),cards=document.getElementById('qc-cards'),ids=document.getElementById('qc-ids'),status=document.getElementById('qc-status');if(!pick)return;
const options=new Map([...pick.options].filter(o=>o.value).map(o=>[o.value,o]));let order=[];
function render(sync=true){cards.replaceChildren();order.forEach((id,i)=>{
 const li=document.createElement('li'),label=document.createElement('div');label.className='qc-card-title';label.textContent=(i+1)+'. '+options.get(id).textContent;li.append(label);
 for(const [text,dir] of [['↑',-1],['↓',1],['Remove',0]]){const b=document.createElement('button');b.type='button';b.textContent=text;b.setAttribute('aria-label',text+' '+options.get(id).textContent);b.disabled=(dir===-1&&i===0)||(dir===1&&i===order.length-1);b.onclick=()=>{if(dir===0)order.splice(i,1);else [order[i],order[i+dir]]=[order[i+dir],order[i]];render();};li.append(b);}cards.append(li);
 });if(sync)ids.value=order.join(', ');status.textContent=order.length?order.length+' quest'+(order.length===1?'':'s')+' selected.':'Add draft quests to begin.';}
document.getElementById('qc-add').onclick=()=>{if(!pick.value||order.includes(pick.value)){status.textContent='Choose a draft not already in the sequence.';return;}order.push(pick.value);render();};
document.getElementById('qc-load').onclick=()=>{let id=pick.value;if(!id)return;const seen=new Set();while(options.has(options.get(id)?.dataset.prev)&&!seen.has(id)){seen.add(id);id=options.get(id).dataset.prev;}const next=[];while(options.has(id)&&!next.includes(id)){next.push(id);id=options.get(id).dataset.next;}order=next;render();if(id!=='0'&&id!=='')status.textContent+=' Sequence has an external link or cycle; inspect before saving.';};
ids.addEventListener('input',()=>{const a=ids.value.trim().split(/[\s,]+/).filter(Boolean);if(a.every(x=>options.has(x))&&new Set(a).size===a.length){order=a;render(false);}else status.textContent='Enter unique, available draft IDs.';});
document.getElementById('qc-form').addEventListener('submit',e=>{const a=ids.value.trim().split(/[\s,]+/).filter(Boolean);if(!a.length||!a.every(x=>options.has(x))||new Set(a).size!==a.length){e.preventDefault();status.textContent='Choose unique, available drafts.';}});
render();
})();
