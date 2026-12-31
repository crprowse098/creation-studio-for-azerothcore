/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only. */
(() => {
 'use strict';
 const help={
 folder_name:'A descriptive project name within the selected zone. Renaming only changes organization, not game content.',
 folder_zone:'The continent and zone used for the collection folder. It does not relocate published or draft content.',
 folder:'Assign the selected creations to a project folder, or remove their assignment. Actual spawn and quest information is unchanged.',
 wc_find:'Search names, custom IDs or creation types within the current collection or zone.',
 wc_status:'Show drafts, published creations, or both. Publishing remains on the original dashboards.',
 wc_sort:'Sort the current view by name, entry ID, content type or status.',
 wc_size:'Choose how many creations to display per page.',
 realmselect:'Select the verified existing AzerothCore realm. The installer binds to this realm and its database.',
 dbpass:'Password for the MySQL account requested by the installer. Do not share it; it is never kept in form recovery.',
 adminpass:'Choose a strong local Studio administrator password of at least 12 characters.',
 dbhost:'MySQL host; normally the local server at 127.0.0.1.',
 dbport:'MySQL TCP port, normally 3306.',
 webmode:'Choose the Studio web access mode according to your installation and trusted network.',
 subnet:'Allowed local subnet in CIDR notation. Verify it matches the intended trusted management network.',
 ackhttp:'Review the risks of unencrypted HTTP access before continuing.',
 locationack:'Confirm the data-location and backup instructions before enabling map tools.',
 core:'Filesystem path to the existing AzerothCore installation.',
 assets:'Local extracted client assets directory used for map and viewer features.',
 id:'A custom entry ID identifies this content in the selected realm. Creation Studio suggests an available number; you can enter another unused number in the allowed range. Existing IDs cannot be changed.',
 boss_id:'An independent creature-template entry, not a spawn GUID. Use an available ID in the custom range; quests and items have separate namespaces.',
 item_id:'An independent item-template entry. Use an available custom ID. The original game client may show a question-mark icon for new entries even when the display ID is valid.',
 new_id:'The entry for the duplicate. Its original remains unchanged. Supply an unused custom creature ID.',
 portal_entry:'The game-object entry for the entrance portal. The optional return and invisible walk-through trigger are allocated automatically. Existing saved portal IDs are fixed.',
 boss_name:'Name displayed above the creature and in reference searches. Give your custom NPC a distinctive name.',
 name:'Name displayed in game or in the content library; make it descriptive and distinct from the source.',
 subname:'Optional subtitle displayed beneath a creature’s name, for example Armor & Supplies.',
 base:'The existing template used as an appearance or cloning source. Studio creates independent content; the original template is not rewritten.',
 discovery_display:'Model display selected from the local reference catalog. Confirm it in the original client.',
 level:'Creature level, not the player’s required level. Higher levels affect difficulty and base statistics.',
 rank:'Creature classification: normal, elite, rare elite or world boss. Rank affects the classification shown to players.',
 faction:'Faction template ID determines the creature’s reactions to player factions and other units. 35 is generally friendly; 14 is commonly hostile. Verify the selected faction in game.',
 health:'Multiplier applied to the creature’s base health. 1 uses base health; 10 multiplies it by ten.',
 damage:'Multiplier applied to base damage. 1 uses base damage. Test combat balance at the intended player level.',
 HealthModifier:'Multiplier for base creature health. A value of 1 preserves the base amount.',
 DamageModifier:'Multiplier for base creature damage. Test against the intended character level.',
 ArmorModifier:'Multiplier for base armor; affects physical damage mitigation.',
 ExperienceModifier:'Multiplier for the experience reward, subject to server rules.',
 BaseAttackTime:'Delay between main-hand attacks in milliseconds. 2000 represents two seconds.',
 RangeAttackTime:'Delay between ranged attacks in milliseconds. 2000 represents two seconds.',
 RegenHealth:'Whether the creature can regenerate health under the core’s normal rules.',
 mingold:'Minimum money dropped, in copper. 10,000 copper equals one gold. Set both money fields to zero for no money.',
 maxgold:'Maximum money dropped, in copper. Must be at least the minimum. Server loot rates may affect the result.',
 scale:'Visual model scale. 1 means original size; smaller or larger values change appearance. Check collision and layout in game.',
 respawn:'Time in seconds before the spawn returns after death or collection, subject to server rules. 60 is one minute.',
 displayid:'Appearance display ID, not the item entry. Select an existing display from the reference catalog for compatibility with the unmodified client.',
 class:'Item category determines its game behavior. Choose a category appropriate for the item, then select its subclass.',
 subclass:'Subcategory within the selected item class. Its meaning depends on the item class; use a compatible combination.',
 Quality:'Item rarity; affects name color and item classification.',
 InventoryType:'Equipment slot or non-equippable inventory type. Choose one appropriate for the item’s class and appearance.',
 ItemLevel:'Item strength classification. This is not the character level required to equip or use it.',
 RequiredLevel:'Minimum character level required to use or equip the item. Zero means no level restriction.',
 bonding:'Binding behavior: none, on pickup, on equip, on use, or quest item. Choose the intended trade and ownership rules.',
 maxcount:'Maximum quantity a character may possess. Zero means unlimited; it must not be less than the stack size.',
 stackable:'Maximum quantity in one inventory stack, at least one. Separate from the permitted total count.',
 BuyPrice:'Vendor purchase price in copper. 10,000 copper is one gold; actual prices may follow reputation and server rules.',
 SellPrice:'Vendor selling price in copper. Zero prevents a normal money reward for selling.',
 startquest:'Existing quest entry started by this item. Zero means no quest; check class behavior and quest dependencies.',
 PageText:'Existing page-text entry for readable content. Zero means none.',
 delay:'Attack delay for items is in milliseconds; scene step delay is in seconds before the step runs. Check the field label.',
 MaxDurability:'Maximum equipment durability. Zero means no durability.',
 RequiredSkill:'Skill-line ID required to use the item. Zero means none.',
 RequiredSkillRank:'Minimum skill points required; use with the required skill ID.',
 sheath:'Where the weapon is visually sheathed on the character.',
 clear_links:'Remove inherited spell, script and quest links when cloning, so the source’s original quest or encounter is not accidentally reused.',
 portal_name:'Display name of the entrance portal.',
 appearance:'Choose an existing source appearance. The game client renders its model; the displayed preview is a reference.',
 team:'Restrict portal use to a faction, or permit both factions. This is not a GM-account permission.',
 min_level:'Minimum player level for using this portal. The portal may be visible before the requirement is met.',
 quest:'For portal requirements, zero means none; otherwise the player must have rewarded the specified quest. Publish the quest first. For placement, select the quest context as labelled.',
 return:'Create a second portal linking back to the entrance. Return restrictions and safe landing points are reviewed separately.',
 return_name:'Display name of the linked return portal.',
 activation:'Choose right-click, walk-through, or both. Walk-through uses a native invisible trigger and requires safe landing clearance.',
 radius:'Activation or interaction distance in yards. A larger radius may activate earlier; verify it in game.',
 automatic_arrivals:'Calculate separate nearby landing points to avoid teleporting directly into a walk-through trigger. Scout the result in game.',
 custom_arrival_to:'Use a separately scouted destination landing point instead of the portal’s own position.',
 custom_arrival_from:'Use a separately scouted return landing point instead of the entrance’s own position.',
 portal_disabled:'Publish the portal in a disabled state without removing its saved definition.',
 map:'World map ID, distinct from zone and area. Select the correct continent before entering coordinates.',
 zone:'Zone on the selected world map. Select the matching zone, not merely a similar-looking area name.',
 area:'Area or subzone ID returned by .gps. It must belong to the selected map and zone.',
 x:'World X coordinate from .gps or a map selection, in world units. Negative values are valid.',
 y:'World Y coordinate from .gps or a map selection, in world units. Negative values are valid.',
 z:'Standing elevation from .gps. Map terrain height is not collision, water or indoor-floor validation.',
 orientation:'Facing direction. Follow the displayed units (degrees or radians); use .gps for exact in-game facing.',
 u:'Normalized horizontal position on the selected zone map. Use the map picker rather than estimating a value.',
 v:'Normalized vertical position on the selected zone map. Use the map picker rather than estimating a value.',
 gps_confirm:'Confirm that you personally verified the standing coordinates and facing in game. This does not validate collision or pathfinding.',
 patrol_mode:'Stationary stays in place; random roams within a radius; circular, back-and-forth and custom routes follow native waypoints.',
 patrol_radius:'Maximum distance from the spawn for roaming or a designed patrol. Expressed in yards; choose a radius suitable for local terrain.',
 patrol_speed:'Walk or run between authored waypoints. Check the result in game.',
 gps_patrol_confirm:'Confirm that the GPS waypoints and standing elevations were personally scouted. No collision or pathfinding guarantee.',
 mode:'Choose the configuration mode shown by this selector. For boss scheduling, permanent stays active without an event window; recurring repeats during the configured window.',
 start:'Start of the boss event window in UTC. The end must be later than the start.',
 end:'End of the boss event window in UTC. Must follow the start time.',
 interval:'Minutes between recurring event starts. Must exceed the event duration.',
 duration:'Minutes that each recurring boss event remains active. It must be shorter than the interval.',
 announce:'Ask the core to announce the scheduled event according to its native event behavior.',
 entry:'Creature template or item entry ID, not a spawn GUID. Select the matching entity from the catalog.',
 leader:'Stationary scene controller. The controller coordinates the scene and cannot ride away or depart.',
 scene_name:'Name for the conversation scene in Studio.',
 scene_objective:'Quest objective text describing what the player must witness.',
 completion_radius:'Distance from the scene required for witness completion; keep it within the allowed radius and test player positioning.',
 scene_turnin:'Give the scene controller the turn-in role. The scene’s ownership and quest relations are managed by Studio.',
 speaker:'Actor who performs this timeline action.',
 kind:'Choose what happens in this step: dialogue, gesture, movement, mount, dismount or another supported scene action.',
 dialogue:'What the actor says, yells or emotes. The delay is applied before this action starts.',
 route_x:'Destination world X for this movement leg. Pick or scout the point and keep the leg inside the allowed distance.',
 route_y:'Destination world Y for this movement leg. Pick or scout the point and keep the leg inside the allowed distance.',
 route_z:'Destination standing Z for this movement leg. Review terrain and use safe waypoints.',
 offline:'Only check after stopping the managed worldserver and backing up the world and Studio databases. Saving a draft does not require publication.',
 confirm_delete:'Type the exact confirmation shown. Deletion is permanent unless restored from a suitable backup.',
 shared_confirm:'Confirm the change affects every encounter using this template, not only the selected spawn.',
 npc_public_confirm:'A vendor, trainer or banker is a public service NPC. Exact location is not a GM-access restriction; review before publishing.',
 password:'The local Creation Studio administrator password. It is never included in temporary form recovery.',
 ids:'Quest IDs separated by commas or spaces, in intended chain or selected operation order. Each ID must be unique.',
 quest_override:'Optional replacement destination quest ID for a reviewed portal import. Leave blank to keep the package dependency.',
 package_ack:'Confirm that you reviewed the proposed import mappings and dependencies before proceeding.'
 };
 const nested={
 role:'Select the NPC role. Non-combat service roles are stationary, friendly and non-attackable; combat settings are not applied to them.',
 repair:'Allow this vendor to offer equipment repairs.',
 trainer:'Use an existing trainer curriculum. The trainer’s available lessons come from that native curriculum.',
 spell:'Existing spell entry ID from the ability browser. Test compatibility with the chosen creature.',
 cast:'Normal spell casts respect native casting behavior; triggered casts are generally immediate and bypass normal casting costs.',
 trigger:'When the ability is performed: timing, aggro or a supported health trigger.',
 target:'Target selection for the ability. Verify that the selected target is appropriate for the spell.',
 initial:'Seconds before the first timed ability is attempted.',
 repeat:'Seconds between repeated timed abilities.',
 chance:'Chance as a percentage for the individual ability or loot drop. Server rules can affect actual results.',
 health:'Health percentage threshold for this ability trigger.',
 lifetime:'Seconds before the summoned creature despawns.',
 text:'Text displayed to players by this NPC action.',
 channel:'How the dialogue is delivered in game: say, yell or another supported channel.',
 min:'Minimum quantity dropped per successful loot roll.',
 max:'Maximum quantity dropped per successful loot roll. Must be at least the minimum.',
 quest_required:'Drop this item only for players who need it for a qualifying quest.'
 };
 let seq=0;const seen=new WeakSet();
 function caption(field){
    const label=field.labels?.[0]||field.closest('label');
    if(label){
      const clone=label.cloneNode(true);clone.querySelectorAll('input,select,textarea,button,.field-help,.cs-field-help,.cs-field-error,.cs-id-tools,svg').forEach(e=>e.remove());
      const t=clone.textContent.trim().replace(/\s+/g,' ');if(t)return t.slice(0,150);
    }
    return field.getAttribute('aria-label')||field.title||field.placeholder||field.name||field.id||'This field';
 }
 function description(f){
    const n=f.name||f.id||f.dataset.key||'',title=caption(f);
    let text=f.getAttribute('data-help')||f.title||help[n];
    if(!text&&/^loc[0-9]+_/.test(n))text=help[n.replace(/^loc[0-9]+_/,'')];
    if(!text&&/^loot_(item|chance|min|max)_[0-9]+$/.test(n))text=({item:'Existing item entry ID; search for an item above.',chance:'Independent chance that the loot drops, as a percentage.',min:'Minimum count per successful roll.',max:'Maximum count per successful roll.'})[n.split('_')[1]];
    const match=n.match(/\[([^\]]+)\]$/);
    if(!text&&match)text=nested[match[1]];
    if(!text&&/^(gps_|from_|to_|arrival_to_|arrival_from_)/.test(n))text=help[n.replace(/^(gps_|from_|to_|arrival_to_|arrival_from_)/,'')];
    if(!text&&/^stat_type/.test(n))text='Stat type identifies the attribute modified by this item. Zero disables an unused stat slot.';
    if(!text&&/^stat_value/.test(n))text='Amount of the selected stat modification. Use zero for an unused slot.';
    if(!text&&/search|find|filter|term/i.test(n+' '+title))text='Enter part of a name or an ID to narrow the results. Searching does not save changes.';
    if(!text&&/confirmation|confirm|acknowledge/i.test(title))text='Review the adjacent instructions before confirming. The confirmation is checked again when the operation runs.';
    if(!text&&/gps/i.test(title))text='Paste the output of the in-game .gps command or enter the requested values manually. Review the resulting map, area and facing.';
    if(!text&&f.type==='file')text='Choose the local file requested by this operation. The installer or importer validates its format before using it.';
    if(!text&&f.tagName==='SELECT')text='Choose the appropriate option from the available list. This selection controls the associated configuration.';
    if(!text&&['checkbox','radio'].includes(f.type))text='Enable or select this option only if you want the behavior described by its label.';
    if(!text&&f.type==='number')text='Enter a numeric value for '+title.toLowerCase()+'. Follow the units shown in the label.';
    if(!text)text='Enter '+title.toLowerCase()+'. Review the surrounding instructions before saving.';
    const limits=[];
    if(f.type==='number'||f.type==='range'){
       if(f.min!=='')limits.push('minimum '+f.min);
       if(f.max!=='')limits.push('maximum '+f.max);
       if(f.step&&f.step!=='any'&&f.step!=='1')limits.push('step '+f.step);
    }
    if(f.maxLength>0&&f.maxLength<1000000)limits.push('up to '+f.maxLength+' characters');
    if(limits.length)text+=' Allowed: '+limits.join('; ')+'.';
    if(f.readOnly)text+=' This saved identifier or computed value is read-only.';
    if(f.required)text+=' Required.';
    return text;
 }
 function add(f){
    if(seen.has(f)||['hidden','button','submit','reset','image'].includes(f.type))return;
    if(f.closest('.cs-field-help,.cs-id-tools'))return;
    seen.add(f);
    const label=f.labels?.[0]||f.closest('label');
    if(label&&label.querySelector('.field-help'))return; // Keep existing hand-written quest tips.
    const wrap=document.createElement('span');wrap.className='cs-field-help';
    const b=document.createElement('button');b.type='button';b.className='cs-help-icon';b.textContent='ⓘ';b.setAttribute('aria-label','Help: '+caption(f));b.setAttribute('aria-expanded','false');
    const tip=document.createElement('span');tip.className='cs-help-tip';tip.id='cs-help-'+(++seq);tip.role='tooltip';tip.textContent=description(f);b.setAttribute('aria-describedby',tip.id);
    wrap.append(b,tip);
    if(label){
      // A cloned editor row may contain a copy of its previous help element.
      if(f.dataset.csHelpReady)label.querySelectorAll(':scope > .cs-field-help').forEach(x=>x.remove());
      if(f.parentElement===label&&!['checkbox','radio'].includes(f.type))label.insertBefore(wrap,f);else label.append(wrap);
    }else {if(f.dataset.csHelpReady&&f.nextElementSibling?.classList.contains('cs-field-help'))f.nextElementSibling.remove();f.insertAdjacentElement('afterend',wrap);}
    f.dataset.csHelpReady='1';
    b.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();const expanded=b.getAttribute('aria-expanded')==='true';document.querySelectorAll('.cs-help-icon[aria-expanded=true]').forEach(x=>x.setAttribute('aria-expanded','false'));b.setAttribute('aria-expanded',String(!expanded));});
    b.addEventListener('keydown',e=>{if(e.key==='Escape'){b.setAttribute('aria-expanded','false');e.stopPropagation();}});
 }
 const selector='input:not([type=hidden]),select,textarea';
 function scan(root){if(root.matches?.(selector))add(root);root.querySelectorAll?.(selector).forEach(add);}
 function boot(){
    const main=document.querySelector('main')||document.body;
    scan(main);
    // Editors render ability rows, map controls and installer steps dynamically.
    new MutationObserver(ms=>{for(const m of ms)for(const node of m.addedNodes)if(node.nodeType===1&&!node.closest('.cs-field-help'))scan(node);}).observe(main,{childList:true,subtree:true});
    document.addEventListener('click',e=>document.querySelectorAll('.cs-help-icon[aria-expanded=true]').forEach(b=>{if(!b.parentElement.contains(e.target))b.setAttribute('aria-expanded','false');}));
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
