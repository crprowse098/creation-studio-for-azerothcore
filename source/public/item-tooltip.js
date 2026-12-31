/* Creation Studio: local, read-only item details. GPL-3.0-only. */
(()=>{
 const cache=new Map(),MAX=256;
 const tip=document.createElement('aside');tip.id='cs-item-tooltip';tip.className='cs-item-tooltip';tip.setAttribute('role','tooltip');tip.hidden=true;document.body.append(tip);
 let active=null,timer=0,sequence=0,hover=null,focused=null;
 const item=e=>e?.closest?.('[data-cs-item]')||null;
 const add=(text,cls)=>{const el=document.createElement('div');el.className=cls;el.textContent=String(text);tip.append(el);};
 function money(value){
  const v=Math.max(0,Number(value)||0),g=Math.floor(v/10000),s=Math.floor(v%10000/100),c=v%100;
  return [g?g.toLocaleString()+'g':'',s?s+'s':'',c||!g&&!s?c+'c':''].filter(Boolean).join(' ');
 }
 function position(){
  if(!active?.isConnected||tip.hidden){if(active&&!active.isConnected)hide();return;}
  const a=active.getBoundingClientRect(),w=tip.offsetWidth,h=tip.offsetHeight;
  let x=a.right+12;if(x+w>innerWidth-8)x=a.left-w-12;
  let y=a.top;if(y+h>innerHeight-8)y=innerHeight-h-8;
  tip.style.left=Math.max(8,Math.min(x,innerWidth-w-8))+'px';
  tip.style.top=Math.max(8,y)+'px';
 }
 function hide(){
  clearTimeout(timer);sequence++;active?.removeAttribute('aria-describedby');active=null;tip.hidden=true;tip.replaceChildren();
 }
 function display(data){
  tip.replaceChildren();
  const quality=Number(data.quality),q=Number.isInteger(quality)&&quality>=0&&quality<=7?quality:1;
  add(data.name||'Item #'+data.entry,'cs-item-tooltip-name cs-it-quality-'+q);
  for(const line of data.lines||[])add(line.text,'cs-it-'+(['normal','muted','effect','socket','flavor'].includes(line.style)?line.style:'normal'));
  if(data.buy>0)add('Base buy price: '+money(data.buy)+(data.buy_count>1?' / '+data.buy_count+' items':''),'cs-it-price');
  if(data.sell>0)add('Sell price: '+money(data.sell),'cs-it-price');
  add('Item #'+data.entry+' · Realm template; game effects may vary','cs-it-muted cs-it-footer');
  position();
 }
 function show(anchor){
  if(active===anchor)return;
  hide();if(!anchor)return;
  const id=anchor.dataset.csItem;if(!/^\d{1,10}$/.test(id)||Number(id)<1||Number(id)>2147483647)return;
  active=anchor;const seq=++sequence;
  timer=setTimeout(async()=>{
   if(seq!==sequence||!anchor.isConnected)return;
   tip.hidden=false;anchor.setAttribute('aria-describedby',tip.id);add('Loading item details…','cs-it-muted');position();
   try{
    let data=cache.get(id);
    if(!data||Date.now()-data.at>60000){
     const r=await fetch('?item_tooltip='+encodeURIComponent(id),{cache:'no-store',credentials:'same-origin'});
     if(!r.ok)throw Error();const payload=await r.json();if(!Array.isArray(payload.lines)||String(payload.entry)!==id)throw Error();
     data={payload,at:Date.now()};cache.delete(id);cache.set(id,data);if(cache.size>MAX)cache.delete(cache.keys().next().value);
    }
    if(seq===sequence&&anchor.isConnected)display(data.payload);
   }catch{if(seq===sequence){tip.replaceChildren();add('Item details unavailable.','cs-it-muted');position();}}
  },180);
 }
 document.addEventListener('pointerover',e=>{const a=item(e.target);if(a&&a!==hover){hover=a;show(a);}});
 document.addEventListener('pointerout',e=>{const a=item(e.target);if(a&&a===hover&&item(e.relatedTarget)!==a){hover=null;show(focused);}});
 document.addEventListener('focusin',e=>{const a=item(e.target);if(a){focused=a;show(a);}});
 document.addEventListener('focusout',e=>{if(item(e.target)===focused){focused=null;show(hover);}});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){hover=focused=null;hide();}});
 window.addEventListener('resize',position);
 // The fixed tooltip lives outside scroll containers. Hide on scrolling so
 // it never obscures the next row or remains attached to recycled content.
 document.addEventListener('scroll',()=>{hover=focused=null;hide();},true);
 new MutationObserver(()=>{if(active&&!active.isConnected){hover=focused=null;hide();}}).observe(document.body,{childList:true,subtree:true});
})();
