<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
if (!function_exists('q')) {http_response_code(404);exit;}
function csEncounters($id){return q("SELECT * FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.quest')) AS UNSIGNED)=? ORDER BY id",[$id])->fetchAll(PDO::FETCH_ASSOC);}
function csPublishEncounters($id,$d){
 $rs=csEncounters($id);$required=[];for($i=1;$i<=4;$i++){ $e=(int)($d['RequiredNpcOrGo'.$i]??0);if($e>=900000&&$e<=999999)$required[$e]=true; }
 if(!$rs){if($required)throw new Exception('Place each custom creature objective in Encounters before publishing.');return;}
 if(empty($_POST['offline']))throw new Exception('Stop worldserver and confirm before publishing encounters.');
 $used=0;$zones=[];$entries=[];
 foreach($rs as $r){$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);if($r['guid'])throw new Exception('Encounter already published');if(!managedCreature($p['entry'])||!existsId('creature_template','entry',$p['entry']))throw new Exception('Missing custom creature');if((int)$p['zone']!==12)throw new Exception('Automatic phasing is currently validated only in Elwynn Forest. Other zone drafts can be saved but not published.');$zones[$p['zone']]=true;$entries[$p['entry']]=true;}
 if(array_diff_key($required,$entries))throw new Exception('Missing placement for a custom creature objective');
 // Dedicated bits 16–30; never reuse a bit present in any specific database phase mask.
 foreach(['creature','gameobject'] as $t)foreach(q("SELECT DISTINCT phaseMask FROM acore_world.$t")->fetchAll(PDO::FETCH_COLUMN) as $mask){$mask=(int)$mask;if(!in_array($mask,[4294967295,2147483647],true))$used|=$mask;}
 for($i=1;$i<=3;$i++)foreach(q("SELECT EffectMiscValue_$i FROM acore_world.spell_dbc WHERE EffectAura_$i=261")->fetchAll(PDO::FETCH_COLUMN) as $mask)$used|=(int)$mask;
 $bit=0;for($i=16;$i<=30;$i++)if(!($used & (1<<$i))){$bit=1<<$i;break;}if(!$bit)throw new Exception('No unused dedicated phase bit available');
 $spell=110000;while($spell<=110999&&existsId('spell_dbc','ID',$spell))$spell++;if($spell>110999)throw new Exception('Phase spell range exhausted');
 $s=q('SELECT * FROM acore_world.spell_dbc WHERE ID=110000')->fetch(PDO::FETCH_ASSOC);if(!$s||(int)$s['EffectAura_1']!==261||(int)$s['EffectMiscValue_1']!==65537)throw new Exception('Validated phase template 110000 missing or changed');
 $s['ID']=$spell;$s['Name_Lang_enUS']='Content Studio quest '.$id;$s['EffectMiscValue_1']=$bit|1;q(insertSql('spell_dbc',$s),array_values($s));
 foreach($zones as $zone=>$_)q('INSERT INTO acore_world.spell_area (spell,area,quest_start,quest_end,aura_spell,racemask,gender,autocast,quest_start_status,quest_end_status) VALUES (?,?,?,?,0,0,2,1,10,10)',[$spell,$zone,$id,$id]);
 foreach($rs as $r){$p=json_decode($r['payload'],true);q('INSERT INTO acore_world.creature (id,map,zoneId,areaId,spawnMask,phaseMask,position_x,position_y,position_z,orientation,spawntimesecs,Comment) VALUES (?,?,0,0,1,?,?,?,?,?,?,?)',[$p['entry'],$p['map'],$bit,$p['x'],$p['y'],$p['z'],$p['orientation'],$p['respawn'],'Content Studio placement '.$r['id']]);$guid=$GLOBALS['db']->lastInsertId();$p['spell']=$spell;$p['phase']=$bit;q('UPDATE placement_drafts SET guid=?,payload=? WHERE id=?',[$guid,json_encode($p,JSON_THROW_ON_ERROR),$r['id']]);}
 q('INSERT INTO audit(message) VALUES (?)',["Quest $id encounters published: spell $spell phase $bit"]);
}
