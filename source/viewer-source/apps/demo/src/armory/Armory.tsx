import { createSignal, For } from 'solid-js';
import { render } from '@solidjs/web';
import { AssetManager, GameData, HttpDataSource, type CharacterAppearance, type M2Instance } from '@roboto_/wotlk-viewer-core';
import { Character, WowViewer } from '@roboto_/wotlk-viewer-solid';
import './armory.css';
const host=document.getElementById('armory-viewer')!;
const fallback=document.getElementById('armory-fallback')!;
const status=document.getElementById('armory-status')!;
const initial=JSON.parse(document.getElementById('armory-appearance')!.textContent!) as CharacterAppearance;
const assets=new AssetManager(new HttpDataSource('/contacts/viewer-data.php'));
const gameData=new GameData(assets);
function App(){
 const [appearance,setAppearance]=createSignal(initial);
 const [animation,setAnimation]=createSignal(0);
 const [ids,setIds]=createSignal<number[]>([]);
 const [names,setNames]=createSignal<Map<number,string>>(new Map());
 const [revision,setRevision]=createSignal(0);
 const patch=(p:Partial<CharacterAppearance>)=>setAppearance(a=>({...a,...p}));
 void gameData.animationNames().then(setNames).catch(console.warn);
 const loaded=(i:M2Instance)=>{const a=i.model.animationIds();setIds(a);if(a.length&&!a.includes(animation()))setAnimation(a[0]);fallback.hidden=true;status.textContent='Drag to rotate · Scroll to zoom';};
 const failed=(e:unknown)=>{console.error(e);fallback.hidden=false;status.textContent='3D preview unavailable. Original portrait shown.';};
 return <div class="armory-shell"><div class="armory-canvas"><For each={[revision()]}>{()=> <WowViewer background={0x071923}><Character assets={assets} gameData={gameData} appearance={appearance()} animation={animation()} pivot onLoadStart={()=>{status.textContent='Loading character…';}} onLoad={loaded} onError={failed}/></WowViewer>}</For></div><div class="armory-controls">
 <select aria-label="Animation" value={animation()} onChange={e=>setAnimation(Number(e.currentTarget.value))}><For each={ids()}>{id=><option value={id}>{names().get(id)??id}</option>}</For></select>
 <button onClick={()=>setRevision(v=>v+1)}>Reset camera</button><button onClick={()=>{if(document.fullscreenElement)void document.exitFullscreen();else void host.requestFullscreen().catch(console.warn);}}>Fullscreen</button>
 <label><input type="checkbox" checked={appearance().showHelm!==false} onChange={e=>patch({showHelm:e.currentTarget.checked})}/> Helm</label>
 <label><input type="checkbox" checked={appearance().showCloak!==false} onChange={e=>patch({showCloak:e.currentTarget.checked})}/> Cloak</label>
 <label><input type="checkbox" checked={appearance().showTabard!==false} onChange={e=>patch({showTabard:e.currentTarget.checked})}/> Tabard</label>
 <label><input type="checkbox" checked={appearance().showEnchants!==false} onChange={e=>patch({showEnchants:e.currentTarget.checked})}/> Enchants</label>
 <select aria-label="Weapon pose" value={appearance().drawRanged?'ranged':appearance().sheathed?'sheathed':'drawn'} onChange={e=>patch({drawRanged:e.currentTarget.value==='ranged',sheathed:e.currentTarget.value==='sheathed'})}><option value="drawn">Drawn</option><option value="sheathed">Sheathed</option><option value="ranged">Ranged</option></select>
 </div></div>;
}
host.hidden=false;
try {render(()=> <App/>,host);} catch(e){host.hidden=true;status.textContent='3D viewer unavailable';console.error(e);}
