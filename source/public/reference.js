/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained. */
(()=>{const $=id=>document.getElementById(id), results=$('ref-results'), detail=$('ref-detail'), status=$('ref-status');let kind='item',searchSeq=0,detailSeq=0;

const qualities=['Poor','Common','Uncommon','Rare','Epic','Legendary','Artifact','Heirloom'], colors=['#9d9d9d','#ffffff','#1eff00','#0070dd','#a335ee','#ff8000','#e6cc80','#e6cc80'], categories=['Consumable','Container','Weapon','Gem','Armor','Reagent','Projectile','Trade Goods','Generic','Recipe','Money','Quiver','Quest','Key','Permanent','Miscellaneous','Glyph'];
const stats={0:'Mana',1:'Health',3:'Agility',4:'Strength',5:'Intellect',6:'Spirit',7:'Stamina',12:'Defense rating',13:'Dodge rating',14:'Parry rating',15:'Block rating',16:'Melee hit rating',17:'Ranged hit rating',18:'Spell hit rating',19:'Melee crit rating',20:'Ranged crit rating',21:'Spell crit rating',28:'Melee haste rating',29:'Ranged haste rating',30:'Spell haste rating',31:'Hit rating',32:'Critical strike rating',35:'Resilience rating',36:'Haste rating',37:'Expertise rating',38:'Attack power',39:'Ranged attack power',43:'Mana per 5 sec',44:'Armor penetration rating',45:'Spell power',46:'Health per 5 sec',47:'Spell penetration',48:'Block value'};
function el(tag,text,parent){const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(parent)parent.append(e);return e;}
function itemIcon(parent,id,large=false,entry=0){
    const wrap=el('span',undefined,parent);wrap.className=large?'ref-item-icon-large':'ref-item-thumb';
    const placeholder=el('span',large?'No local icon':'—',wrap);placeholder.className='ref-icon-placeholder';
    const n=Number(id);if(!Number.isInteger(n)||n<=0||n>2147483647)return wrap;
    const img=el('img',undefined,wrap);img.alt=large?'Item icon':'Item details';if(entry){img.dataset.csItem=String(entry);img.tabIndex=0;}img.loading=large?'eager':'lazy';img.style.opacity='0';
    img.onload=()=>{img.hidden=false;img.style.opacity='1';placeholder.hidden=true;};
    img.onerror=()=>{img.hidden=true;placeholder.hidden=false;};
    img.src='?ic_icon='+encodeURIComponent(n);return wrap;
}
for(const [id,arr] of [['ref-quality',qualities],['ref-category',categories]])arr.forEach((n,i)=>{const o=el('option',n,$(id));o.value=i;});
async function api(params){const r=await fetch('?'+new URLSearchParams(params),{cache:'no-store'});if(!r.ok)throw Error('Request failed');return r.json();}
function reset(){detailSeq++;detail.replaceChildren(el('p','Select a search result to view its details.'));}
async function search(){const seq=++searchSeq;reset();results.replaceChildren();status.textContent='Searching…';try{const d=await api({ref_api:'search',kind,term:$('ref-term').value,quality:$('ref-quality').value,category:$('ref-category').value});if(seq!==searchSeq)return;status.textContent=d.rows.length+(d.more?'+':'')+' results'+(d.more?' — refine your search.':'');for(const r of d.rows){const b=el('button',undefined,results);b.type='button';b.className='ref-result';if(kind==='item'){b.className+=' ref-item-result';itemIcon(b,r.displayid,false,r.entry);const label=el('span',undefined,b);el('span',r.entry+' — '+r.name,label).style.color=colors[r.Quality]||'';el('small',(qualities[r.Quality]||'Unknown')+' · Item level '+r.ItemLevel,label).style.display='block';}else b.textContent=r.entry+' — '+r.name;b.onclick=()=>{results.querySelectorAll('button').forEach(x=>x.classList.remove('active'));b.classList.add('active');show(r.entry);};}}catch(e){if(seq===searchSeq)status.textContent='Search failed.';}}
function abilityLookup(id,seq){
    const section=el('section',undefined,detail);section.className='ref-abilities';
    const button=el('button','Find Existing Creature Abilities',section);button.type='button';
    const content=el('div',undefined,section);content.hidden=true;content.setAttribute('aria-live','polite');
    async function load(){
        button.disabled=true;content.hidden=false;content.replaceChildren(el('p','Finding linked spells…'));
        try{
            const data=await api({ref_api:'abilities',kind:'creature',id});
            if(seq!==detailSeq)return;
            content.replaceChildren();
            el('h3',data.rows.length+' linked spell'+(data.rows.length===1?'':'s'),content);
            el('p','AI: '+(data.creature.AIName||'Default')+' · Script: '+(data.creature.ScriptName||'None'),content).className='muted';
            if(!data.rows.length)el('p','No linked spell IDs were found. This does not prove that the creature has no abilities.',content);
            if(data.rows.length){
                const filter=el('input',undefined,content);filter.type='search';filter.placeholder='Filter by spell name or ID';filter.setAttribute('aria-label','Filter linked spells');
                const list=el('div',undefined,content);list.className='ref-ability-list';
                const entries=[];
                for(const row of data.rows){
                    const item=el('div',undefined,list);item.className='ref-ability-row';entries.push([item,(row.name+' '+row.id+' '+row.sources.join(' ')+' '+(row.details?.description||'')).toLowerCase()]);
                    const info=el('div',undefined,item);
                    el('strong',row.name,info);
                    el('span','Spell ID: '+row.id,info).className='ref-ability-id';
                    el('small',row.sources.join(' · '),info).className='muted';
                    if(globalThis.CsSpellPreview){const preview=el('div',undefined,info);CsSpellPreview.remember(row);CsSpellPreview.render(preview,row.id,row.details,row.override);}
                    const copy=el('button','Copy ID',item);copy.type='button';copy.setAttribute('aria-label','Copy spell ID '+row.id);
                    copy.onclick=async()=>{try{await navigator.clipboard.writeText(String(row.id));copy.textContent='Copied';}catch{const input=el('input',undefined,item);input.value=row.id;input.readOnly=true;input.setAttribute('aria-label','Spell ID to copy');input.select();copy.textContent='Select ID';copy.onclick=()=>input.select();}};
                }
                const empty=el('p','No matching spells.',list);empty.hidden=true;
                filter.oninput=()=>{let visible=0;for(const [item,key] of entries){item.hidden=!key.includes(filter.value.trim().toLowerCase());if(!item.hidden)visible++;}empty.hidden=visible!==0;};
            }
            const notes=el('div',undefined,content);notes.className='ref-ability-notes';
            data.notes.forEach(note=>el('p',note,notes));
            button.textContent='Refresh Creature Abilities';
        }catch{if(seq===detailSeq)content.replaceChildren(el('p','Unable to load creature abilities. Check server logs.'));}
        finally{if(seq===detailSeq)button.disabled=false;}
    }
    button.onclick=load;if(new URLSearchParams(location.search).get('abilities')==='1')load();
}
async function show(id){const seq=++detailSeq,k=kind;detail.replaceChildren(el('p','Loading details…'));try{const r=await api({ref_api:'detail',kind:k,id});if(seq!==detailSeq)return;detail.replaceChildren();const h=el('h2',undefined,detail);h.append(document.createTextNode(r.name));if(k==='item')h.style.color=colors[r.Quality]||'';if(k==='creature'){
    if(r.models.length){const label=el('label','Display model',detail);label.className='ref-creature-model-select';const sel=el('select',undefined,label);r.models.forEach(id=>{const o=el('option',id,sel);o.value=id;});const frame=model('creature-preview.php',r.models[0],r.entry);frame.classList.add('ref-creature-model');sel.onchange=()=>frame.src='creature-preview.php?display='+encodeURIComponent(sel.value)+'&entry='+encodeURIComponent(r.entry);}
    else el('p','No display model found.',detail).className='muted';
}
if(k==='item'){
    const preview=el('div',undefined,detail);preview.className='ref-item-preview';
    itemIcon(preview,r.displayid,true,r.entry);
    const info=el('div',undefined,preview);el('strong','Item icon',info);
    el('p','Display #'+r.displayid,info).className='muted';
    const mounts=Array.isArray(r.mount_models)?r.mount_models:[];
    const choices=[];
    if(r.creature_viewer_available!==false)for(const m of mounts)choices.push({endpoint:'creature-preview.php',display:m.display,label:'Mount display '+m.display});
    if(r.item_viewer_available!==false&&r.model)choices.push({endpoint:'item-preview.php',display:r.displayid,label:'Item display '+r.displayid});
    if(choices.length){
        const toggle=el('button','Show 3D preview',info);toggle.type='button';toggle.setAttribute('aria-expanded','false');
        const modelPane=el('div',undefined,detail);modelPane.className='ref-item-model-pane';modelPane.hidden=true;
        let frame=null,selector=null;
        if(choices.length>1){
            const label=el('label','Display model',modelPane);selector=el('select',undefined,label);
            choices.forEach((m,i)=>{const option=el('option',m.label,selector);option.value=i;});selector.value='0';
            selector.onchange=()=>{if(frame&&!modelPane.hidden)load();};
        }
        function load(){
            const m=choices[selector?Number(selector.value):0];
            if(!m)return;
            if(!frame){frame=el('iframe',undefined,modelPane);frame.className='ref-model';frame.title='Interactive 3D preview';frame.allowFullscreen=true;}
            frame.src=m.endpoint+'?display='+encodeURIComponent(m.display);
        }
        toggle.onclick=()=>{
            modelPane.hidden=!modelPane.hidden;
            toggle.textContent=modelPane.hidden?'Show 3D preview':'Show icon only';toggle.setAttribute('aria-expanded',String(!modelPane.hidden));
            if(modelPane.hidden){if(frame)frame.src='about:blank';}else load();
        };
    }
}
const dl=el('dl',undefined,detail);
if(k==='creature')dl.className='ref-creature-facts';
const field=(n,v)=>{const group=k==='creature'?el('div',undefined,dl):dl;el('dt',n,group);return el('dd',String(v??'—'),group);};
const entry=field('Entry ID',r.entry);const copy=el('button','Copy ID',k==='creature'?entry:detail);if(k==='creature')copy.className='ref-entry-copy';copy.type='button';copy.onclick=async()=>{try{await navigator.clipboard.writeText(String(r.entry));copy.textContent='Copied';}catch{copy.textContent='Copy failed — ID: '+r.entry;}};
function model(endpoint,id,entry=0,before=null){const frame=el('iframe');if(before)detail.insertBefore(frame,before);else detail.append(frame);frame.className='ref-model';frame.title='Interactive 3D preview';frame.allowFullscreen=true;frame.src=endpoint+'?display='+encodeURIComponent(id)+(entry?'&entry='+encodeURIComponent(entry):'');return frame;}
if(k==='item'){field('Display ID',r.displayid);field('Quality',qualities[r.Quality]);field('Category',categories[r.class]);field('Subclass ID',r.subclass);field('Inventory type ID',r.InventoryType);field('Item level',r.ItemLevel);field('Required level',r.RequiredLevel);if(+r.armor)field('Armor',r.armor);if(+r.block)field('Block',r.block);if(+r.dmg_max1){field('Damage',r.dmg_min1+' – '+r.dmg_max1);field('Speed',(+r.delay/1000).toFixed(2)+' sec');if(+r.delay)field('Base DPS',((+r.dmg_min1 + +r.dmg_max1)/2/(+r.delay/1000)).toFixed(1));}if(+r.dmg_max2)field('Secondary damage',r.dmg_min2+' – '+r.dmg_max2);for(let i=1;i<=10;i++)if(+r['stat_value'+i])field(stats[r['stat_type'+i]]||'Stat '+r['stat_type'+i],r['stat_value'+i]);for(let i=1;i<=3;i++)if(+r['socketColor_'+i])field('Socket '+i,({1:'Meta',2:'Red',4:'Yellow',8:'Blue'})[r['socketColor_'+i]]||r['socketColor_'+i]);if(+r.socketBonus)field('Socket bonus ID',r.socketBonus);for(let i=1;i<=5;i++)if(+r['spellid_'+i])field('Spell ID / trigger',r['spellid_'+i]+' / '+r['spelltrigger_'+i]);if(r.description)el('p',r.description,detail);
if(Array.isArray(r.mount_models) && r.mount_models.length){
    const mount=r.mount_models[0];
    field('Preview type','Mount');
    field('Mount spell ID',mount.spell);
    field('Mount creature ID',mount.creature);
    field('Mount display ID',mount.display);
}
}
else if(k==='creature'){field('Level',r.minlevel+' – '+r.maxlevel);field('Rank',r.rank);field('Faction',r.faction);field('NPC flags',r.npcflag);field('Static spawns',r.spawn_count);if(r.subname)field('Subtitle',r.subname).parentElement.className='ref-fact-wide';abilityLookup(r.entry,seq);}
else{field('Object type ID',r.type);field('Display ID',r.displayId);}
}catch(e){if(seq===detailSeq)detail.replaceChildren(el('p','Unable to load details. Check server logs.'));}}
$('ref-search').onsubmit=e=>{e.preventDefault();search();};$('ref-tabs').onclick=e=>{const b=e.target.closest('button[data-kind]');if(!b)return;kind=b.dataset.kind;$('ref-tabs').querySelectorAll('button').forEach(x=>x.classList.toggle('active',x===b));$('ref-filters').hidden=kind!=='item';searchSeq++;reset();results.replaceChildren();status.textContent='';if($('ref-term').value.trim())search();};$('ref-quality').onchange=search;$('ref-category').onchange=search;
})();


/* Creation Studio 2.3.2 - direct Reference Browser tabs */
(function(){
    function initializeReferenceNavigation(){
        const tabs=document.getElementById('ref-tabs');
        if(!tabs)return;

        const allowed=['creature','item','object'];
        const requested=new URLSearchParams(
            window.location.search
        ).get('tab');

        function updateNavigation(kind){
            const url=new URL(window.location.href);
            url.searchParams.set('tab',kind);
            if(kind!=='creature'){url.searchParams.delete('abilities');}
            history.replaceState(null,'',url);

            document.querySelectorAll(
                '.studio-nav-links a[href*="view=browser"]'
            ).forEach(link=>{
                const params=new URL(link.href).searchParams;
                const active=params.get('tab')===kind && (params.get('abilities')||'')===(url.searchParams.get('abilities')||'');
                link.classList.toggle('active',active);
                if(active)link.setAttribute('aria-current','page');
                else link.removeAttribute('aria-current');
            });
        }

        tabs.addEventListener('click',event=>{
            const button=event.target.closest('button[data-kind]');
            if(button && allowed.includes(button.dataset.kind)){
                updateNavigation(button.dataset.kind);
            }
        });

        if(allowed.includes(requested)){
            const button=tabs.querySelector(
                'button[data-kind="'+requested+'"]'
            );
            if(button)button.click();
        }
    }

    if(document.readyState==='loading'){
        document.addEventListener(
            'DOMContentLoaded',
            initializeReferenceNavigation
        );
    }else{
        initializeReferenceNavigation();
    }
})();
