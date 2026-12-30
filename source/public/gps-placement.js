/* Creation Studio for AzerothCore, GPL-3.0-only. */
(function(root){
 'use strict';
 function parseGps(text){
   const result={};
   for(const [key,label] of Object.entries({map:'Map',zone:'Zone',area:'Area'})){
     const match=text.match(new RegExp('(?:^|\\s)'+label+':\\s*(\\d+)\\b','i'));
     if(!match)throw Error('GPS output is missing '+label+' ID.');
     result[key]=Number(match[1]);
   }
   for(const [key,label] of Object.entries({x:'X',y:'Y',z:'Z',orientation:'Orientation'})){
     const match=text.match(new RegExp('(?:^|\\s)'+label+':\\s*([+-]?(?:\\d+(?:\\.\\d*)?|\\.\\d+))(?=\\s|$)','i'));
     if(!match||!Number.isFinite(Number(match[1])))throw Error('GPS output is missing '+label+'.');
     result[key]=Number(match[1]);
   }
   return result;
 }
 root.CSGpsPlacement={parseGps};
 if(typeof document==='undefined')return;
 const form=document.getElementById('cs-npc-gps');if(!form)return;
 const preset=document.getElementById('cs-gps-preset'),status=document.getElementById('cs-gps-status');
 function fill(p){for(const [k,v] of Object.entries(p))form.elements['gps_'+k].value=v;form.elements.gps_confirm.checked=false;}
 function applyPreset(){if(preset.value==='876'){fill({map:1,zone:876,area:876});status.textContent='Enter or paste the scouted X, Y, Z and orientation.';}}
 preset.addEventListener('change',applyPreset);applyPreset();
 document.getElementById('cs-gps-import').addEventListener('click',()=>{try{const p=parseGps(document.getElementById('cs-gps-paste').value);preset.value=p.map===1&&p.zone===876&&p.area===876?'876':'';fill(p);status.textContent='GPS imported. Verify the coordinates before saving.';}catch(e){status.textContent=e.message;}});
})(globalThis);
