<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
if (!function_exists('q')) {http_response_code(404);exit;}
// Read the installed, unmodified realm DBCs. Only server-side database rows are created.
function csPhaseDbc($file,$visit,$root='/opt/creationstudio/dbc'){
    $path=$root.'/'.$file;$f=@fopen($path,'rb');
    if(!$f)throw new Exception('Phase provisioning needs the installed realm DBC: '.$file);
    try{
        $h=unpack('a4magic/Vcount/Vfields/Vsize/Vstrings',fread($f,20));
        if(!$h||$h['magic']!=='WDBC'||$h['size']!==$h['fields']*4||$h['size']<4||$h['size']>4096||filesize($path)!==20+$h['count']*$h['size']+$h['strings'])throw new Exception('Unexpected DBC format: '.$file);
        for($i=0;$i<$h['count'];$i++){
            $raw=fread($f,$h['size']);if(strlen($raw)!==$h['size'])throw new Exception('Truncated '.$file);
            $visit($raw,$h['fields']);
        }
    }finally{fclose($f);}
}
function csPhaseInventory($root='/opt/creationstudio/dbc'){
    $used=0;$collision=false;
    csPhaseDbc('Spell.dbc',function($raw,$fields)use(&$used,&$collision){
        if($fields!==234)throw new Exception('Unsupported Spell.dbc format.');
        $id=unpack('V',$raw,0)[1];
        if($id>=110000&&$id<=110999)$collision=true;
        for($i=0;$i<3;$i++)if(unpack('V',$raw,4*(95+$i))[1]===261)$used|=unpack('V',$raw,4*(110+$i))[1];
    },$root);
    if($collision)throw new Exception('Spell.dbc uses the reserved 110000–110999 range. Phase publishing blocked.');
    // The recipe was tested in game on Maelstrom; verify the matching self-range/instant/infinite entries.
    foreach(['SpellDuration.dbc'=>[21,1,4294967295],'SpellCastTimes.dbc'=>[1,1,0],'SpellRange.dbc'=>[1,1,0]] as $file=>[$key,$field,$expected]){
        $ok=false;
        csPhaseDbc($file,function($raw,$fields)use($key,$field,$expected,$file,&$ok){
            if(unpack('V',$raw,0)[1]!==$key)return;
            if($fields<($file==='SpellRange.dbc'?5:2))return;
            $ok=unpack('V',$raw,4*$field)[1]===$expected;
            if($file==='SpellRange.dbc')for($i=1;$i<=4;$i++)$ok=$ok&&unpack('V',$raw,4*$i)[1]===0;
        },$root);
        if(!$ok)throw new Exception('Phase prerequisite differs in '.$file);
    }
    return $used;
}
function csPhaseSeedRecipe(){
    return ['ID'=>110000,'Name_Lang_enUS'=>'Creation Studio - Phase Template','Attributes'=>448,'CastingTimeIndex'=>1,'DurationIndex'=>21,'RangeIndex'=>1,'EquippedItemClass'=>-1,'Effect_1'=>6,'EffectAura_1'=>261,'ImplicitTargetA_1'=>1,'EffectMiscValue_1'=>65537,'SchoolMask'=>1];
}
function csPhaseSeedMatches($s){
    if(!$s)return false;
    foreach(csPhaseSeedRecipe() as $k=>$v){if($k==='Name_Lang_enUS')continue;if(!array_key_exists($k,$s)||(int)$s[$k]!==$v)return false;}
    return empty($s['Effect_2'])&&empty($s['Effect_3'])&&empty($s['EffectTriggerSpell_1'])&&empty($s['EffectAura_2'])&&empty($s['EffectAura_3']);
}
function csPhaseSeed($root='/opt/creationstudio/dbc'){
    $used=csPhaseInventory($root);
    if($used&65536)throw new Exception('Phase seed bit 16 is already used by the installed DBC.');
    $s=q('SELECT * FROM acore_world.spell_dbc WHERE ID=110000 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
    if(!$s){
        if(q('SELECT 1 FROM acore_world.spell_area WHERE spell=110000 LIMIT 1')->fetchColumn())throw new Exception('Existing spell_area depends on missing phase seed; restore it manually.');
        $recipe=csPhaseSeedRecipe();
        // INSERT only: never silently replace an existing spell or cross a realm boundary.
        q(insertSql('spell_dbc',$recipe),array_values($recipe));
        $s=q('SELECT * FROM acore_world.spell_dbc WHERE ID=110000 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
        q('INSERT INTO audit(message) VALUES (?)',['Provisioned server-side phase seed 110000 after installed DBC validation.']);
    }
    if(!csPhaseSeedMatches($s))throw new Exception('Phase template 110000 differs from the validated phase-aura contract. Existing row left unchanged.');
    return [$s,$used];
}

function csEncounters($id){return q("SELECT * FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.quest')) AS UNSIGNED)=? ORDER BY id",[$id])->fetchAll(PDO::FETCH_ASSOC);}
function csPublicSpawnExists($entry){
    if(function_exists('wbOwned')&&wbOwned($entry)&&q("SELECT 1 FROM world_bosses b JOIN acore_world.creature c ON c.guid=b.guid AND c.id=b.id AND c.phaseMask=1 WHERE b.id=? AND b.guid IS NOT NULL AND c.Comment=CONCAT('World Boss Manager ',b.id) LIMIT 1",[$entry])->fetchColumn())return true;
    return (bool)q("SELECT 1 FROM placement_drafts p JOIN acore_world.creature c ON c.guid=p.guid AND c.id=? AND c.phaseMask=1 AND c.Comment=CONCAT('Content Studio placement ',p.id) WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.entry')) AS UNSIGNED)=? AND CAST(JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.quest')) AS UNSIGNED)=0 LIMIT 1 FOR UPDATE",[$entry,$entry])->fetchColumn();
}
function csPrivateObjectiveEntries($d){
    $required=[];
    for($i=1;$i<=4;$i++){
        $entry=(int)($d['RequiredNpcOrGo'.$i]??0);
        if($entry<900000||$entry>999999)continue;
        // Serialize publication with placement removal and ownership changes.
        q('SELECT entry FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry]);
        if(!csPublicSpawnExists($entry))$required[$entry]=true;
    }
    return $required;
}
function csPublishEncounters($id,$d){
 $rs=csEncounters($id);$scene=csSceneValidateQuest($id,$d,$rs);$required=csPrivateObjectiveEntries($d);
 if(!$rs){if($required)throw new Exception('Publish a public spawn for each custom creature objective or place it in this quest’s Encounters before publishing.');return;}
 if(empty($_POST['offline']))throw new Exception('Stop worldserver and confirm before publishing encounters.');
 $used=0;$zones=[];$entries=[];
 foreach($rs as $r){$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);if($r['guid'])throw new Exception('Encounter already published');q('SELECT entry FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$p['entry']]);if(csPublicSpawnExists($p['entry']))throw new Exception('Public creature placements cannot also be used as private encounter actors. Duplicate the template.');if(!managedCreature($p['entry'])||!existsId('creature_template','entry',$p['entry']))throw new Exception('Missing custom creature');if((int)$p['zone']!==12&&!$scene)throw new Exception('Automatic combat encounter phasing is currently validated only in Elwynn Forest. Other zone drafts can be saved but not published.');$zones[$p['zone']]=true;$entries[$p['entry']]=true;}
 if(array_diff_key($required,$entries))throw new Exception('Missing placement for a custom creature objective');
 // Serialize allocating phase bits and spells using the validated seed row.
 [$s,$dbcUsed]=csPhaseSeed();$used|=$dbcUsed;
 // Dedicated bits 16–30; never reuse a bit present in any specific database phase mask.
 foreach(['creature','gameobject'] as $t)foreach(q("SELECT DISTINCT phaseMask FROM acore_world.$t")->fetchAll(PDO::FETCH_COLUMN) as $mask){$mask=(int)$mask;if(!in_array($mask,[4294967295,2147483647],true))$used|=$mask;}
 for($i=1;$i<=3;$i++)foreach(q("SELECT EffectMiscValue_$i FROM acore_world.spell_dbc WHERE EffectAura_$i=261 FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN) as $mask)$used|=(int)$mask;
 $bit=0;for($i=16;$i<=30;$i++)if(!($used & (1<<$i))){$bit=1<<$i;break;}if(!$bit)throw new Exception('No unused dedicated phase bit available');
 $spell=110000;while($spell<=110999&&(q('SELECT ID FROM acore_world.spell_dbc WHERE ID=? FOR UPDATE',[$spell])->fetchColumn()!==false||q('SELECT spell FROM acore_world.spell_area WHERE spell=? LIMIT 1',[$spell])->fetchColumn()!==false))$spell++;if($spell>110999)throw new Exception('Phase spell range exhausted');
 $s['ID']=$spell;$s['Name_Lang_enUS']='Content Studio quest '.$id;$s['EffectMiscValue_1']=$bit|1;q(insertSql('spell_dbc',$s),array_values($s));
 foreach($zones as $zone=>$_)q('INSERT INTO acore_world.spell_area (spell,area,quest_start,quest_end,aura_spell,racemask,gender,autocast,quest_start_status,quest_end_status) VALUES (?,?,?,?,0,0,2,1,10,10)',[$spell,$zone,$id,$id]);
 foreach($rs as $r){$p=json_decode($r['payload'],true);q('INSERT INTO acore_world.creature (id,map,zoneId,areaId,spawnMask,phaseMask,position_x,position_y,position_z,orientation,spawntimesecs,Comment) VALUES (?,?,0,0,1,?,?,?,?,?,?,?)',[$p['entry'],$p['map'],$bit,$p['x'],$p['y'],$p['z'],$p['orientation'],$p['respawn'],'Content Studio placement '.$r['id']]);$guid=$GLOBALS['db']->lastInsertId();$p['spell']=$spell;$p['phase']=$bit;q('UPDATE placement_drafts SET guid=?,payload=? WHERE id=?',[$guid,json_encode($p,JSON_THROW_ON_ERROR),$r['id']]);}
 if($scene)csScenePublish($id,$scene,csEncounters($id));
 q('INSERT INTO audit(message) VALUES (?)',["Quest $id encounters published: spell $spell phase $bit"]);
}
