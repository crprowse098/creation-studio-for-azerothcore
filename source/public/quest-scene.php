<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// Quest scenes use existing draft/placement storage. No new Studio schema or client assets.
if (!function_exists('q')) {http_response_code(404);exit;}
const CS_SCENE_EVENT_FLAG=2;
const CS_SCENE_MAX_ACTORS=8;
const CS_SCENE_MAX_LINES=48;
const CS_SCENE_MAX_SECONDS=180;
const CS_SCENE_TAIL=3;
const CS_SCENE_COOLDOWN=5;

// Advanced mode: the leader is a stationary controller, and native point-arrival
// events gate each segment. No new tables, client patches or arbitrary SQL.
const CS_SCENE_ADVANCED_RANGE=100;
const CS_SCENE_VISIBILITY_FEATURE=1;
const CS_SCENE_ADDITION_FEATURE=1;
const CS_SCENE_ADVANCED_LEG=40;
const CS_SCENE_ADVANCED_TIMEOUT=240;
const CS_SCENE_ADVANCED_COOLDOWN=25;
function csSceneAdvanced($s){return is_array($s)&&((int)($s['version']??0)===3||($s['mode']??'')==='advanced');}
function csSceneTurnin($d){$s=csSceneMeta($d);return csSceneAdvanced($s)?(int)($s['turnin_entry']??0):0;}
function csSceneDistance($a,$b){return sqrt(($a['x']-$b['x'])**2+($a['y']-$b['y'])**2+($a['z']-$b['z'])**2);}
function csSceneAdvancedPoint($p,$anchor){
    if(!is_array($p))throw new Exception('Enter the destination X and Y from the game map or .gps.');
    $out=[];
    foreach(['x','y','z'] as $k){
        if(!isset($p[$k])||!is_numeric($p[$k])||!is_finite((float)$p[$k]))throw new Exception('Invalid waypoint coordinates.');
        $out[$k]=(float)$p[$k];
    }
    if(csSceneDistance($out,$anchor)>CS_SCENE_ADVANCED_RANGE)throw new Exception('Keep every waypoint within 100 yards of the stationary scene controller.');
    return $out;
}
function csSceneAdvancedMovement($kind){return in_array($kind,['walk','run','ride','depart','ride_pair','depart_pair'],true);}
function csSceneAdvancedPair($kind){return in_array($kind,['ride_pair','depart_pair'],true);}
function csSceneAdvancedDeparture($kind){return in_array($kind,['depart','depart_pair'],true);}
function csSceneAdvancedNormalize($raw,$actors){
    $leader=num($raw['leader']??0,1,4294967295);
    if(!isset($actors[$leader]))throw new Exception('Choose a stationary scene controller.');
    $anchor=$actors[$leader];
    if(!in_array($anchor['map'],[0,1,530,571],true))throw new Exception('Advanced scenes require outdoor continent maps.');
    $radius=num($raw['radius']??15,5,30);$finish=num($raw['completion_radius']??25,5,30);
    if($finish<$radius)throw new Exception('Completion radius must be at least activation radius.');
    $turnin=num($raw['turnin']??0,0,4294967295);
    if($turnin!==0&&$turnin!==$leader)throw new Exception('The scene turn-in actor must be the stationary controller.');
    $mounts=[];$mounted=[];$positions=[];$departed=[];$hidden=[];$visible=[];$expanded=false;
    if(!is_array($raw['initial_hidden']??[]))throw new Exception('Invalid initial visibility selections.');
    foreach($raw['initial_hidden']??[] as $pid=>$v){
        if(!isset($actors[$pid]))throw new Exception('Unknown visibility actor.');
        $value=num($v,0,1);
        if($value&&$pid===$leader)throw new Exception('The scene controller must remain visible.');
        if($value)$hidden[(int)$pid]=1;
    }
    if($hidden)$expanded=true;
    if(!is_array($raw['mounts']??[]))throw new Exception('Invalid mount selections.');
    foreach($raw['mounts']??[] as $pid=>$m){
        if(!isset($actors[$pid])||!is_array($m))throw new Exception('Unknown mount actor.');
        $display=num($m['display']??0,0,2147483647);$initial=num($m['initial']??0,0,1);
        if($initial&&!$display)throw new Exception('Select a mount for an initially mounted actor.');
        if($pid==$leader&&$display)throw new Exception('The controller stays unmounted and stationary.');
        if($display)$mounts[(int)$pid]=['display'=>$display,'initial'=>$initial];
    }
    foreach($actors as $pid=>$a){
        if($a['map']!==$anchor['map']||$a['zone']!==$anchor['zone']||!is_finite((float)($a['o']??0))||csSceneDistance($a,$anchor)>CS_SCENE_ADVANCED_RANGE)
            throw new Exception('All advanced actors must be in the same zone and within 100 yards of the controller.');
        $mounted[$pid]=!empty($mounts[$pid]['initial']);$positions[$pid]=$a;$visible[$pid]=empty($hidden[$pid]);
        if(csSceneDistance($a,$anchor)>50)$expanded=true;
    }
    $source=$raw['lines']??null;
    if(!is_array($source)||count($source)<1||count($source)>CS_SCENE_MAX_LINES)throw new Exception('Add 1–'.CS_SCENE_MAX_LINES.' scene steps.');
    $lines=[];$duration=0;$moves=0;$talks=0;
    foreach($source as $l){
        if(!is_array($l))throw new Exception('Invalid advanced step.');
        $speaker=num($l['speaker']??0,1,4294967295);
        if(!isset($actors[$speaker])||isset($departed[$speaker]))throw new Exception('Choose an actor who has not departed.');
        $delay=num($l['delay']??0,0,30);
        if($lines&&$delay<1)throw new Exception('Use at least one second between timeline steps.');
        $kind=$l['kind']??'talk';$s=['speaker'=>$speaker,'delay'=>$delay,'kind'=>$kind];$duration+=$delay;
        if(in_array($kind,['reveal','hide'],true)){
            if($speaker===$leader)throw new Exception('The scene controller must remain visible.');
            if($visible[$speaker]===($kind==='reveal'))throw new Exception('Actor visibility is already '.($visible[$speaker]?'visible':'hidden').'. Check the initial visibility or previous steps.');
            $visible[$speaker]=$kind==='reveal';$expanded=true;
        }elseif(!$visible[$speaker]&&!in_array($kind,['mount','dismount','wait'],true)){
            throw new Exception('Reveal the hidden actor before dialogue, gestures or movement.');
        }elseif($kind==='talk'){
            if(!in_array($l['channel']??null,['say','yell','emote'],true))throw new Exception('Invalid dialogue channel.');
            $s['channel']=$l['channel'];$s['text']=csSceneText($l['text']??'',240,'dialogue');$talks++;
        }elseif($kind==='gesture'){
            $s['emote']=num($l['emote']??0,1,999);
            if(!isset(csSceneEmotes()[$s['emote']]))throw new Exception('Choose a gesture.');
        }elseif($kind==='wait'){
            if($delay<1)throw new Exception('A wait needs a positive delay.');
        }elseif($kind==='face'){
            $dest=num($l['destination']??0,1,4294967295);
            if($speaker!==$leader||$speaker===$dest||!isset($actors[$dest])||isset($departed[$dest])||!$visible[$dest])throw new Exception('The stationary controller may face another present and visible actor.');
            $s['destination']=$dest;
        }elseif($kind==='mount'||$kind==='dismount'){
            if($speaker===$leader||!isset($mounts[$speaker])||$mounted[$speaker]===($kind==='mount'))throw new Exception('Check the actor’s selected mount and current mounted state.');
            $mounted[$speaker]=$kind==='mount';
        }elseif(csSceneAdvancedMovement($kind)){
            $group=[$speaker=>csSceneAdvancedPoint($l['point']??null,$anchor)];
            if(csSceneAdvancedPair($kind)){
                $other=num($l['partner']??0,1,4294967295);
                if($other===$speaker||!isset($actors[$other])||isset($departed[$other]))throw new Exception('Choose a different available second rider.');
                $s['partner']=$other;$s['point2']=csSceneAdvancedPoint($l['point2']??null,$anchor);$group[$other]=$s['point2'];
                if(csSceneDistance($group[$speaker],$group[$other])<2)throw new Exception('Give the two riders separate destination points, at least two yards apart.');
            }
            $s['point']=$group[$speaker];$moves++;
            foreach($group as $pid=>$p){
                if($pid===$leader)throw new Exception('The scene controller cannot move or depart.');
                if(!$visible[$pid])throw new Exception('Reveal every hidden rider before movement.');
                if(csSceneDistance($p,$anchor)>50)$expanded=true;
                if(in_array($kind,['walk','run'],true)?$mounted[$pid]:!$mounted[$pid])throw new Exception('Dismount before walking/running, or mount before riding/departing.');
                $leg=csSceneDistance($positions[$pid],$p);
                if($leg<2||$leg>CS_SCENE_ADVANCED_LEG){
                    $step=count($lines)+1;
                    $entry=(int)$actors[$pid]['entry'];
                    $name=trim((string)($actors[$pid]['name']??''));
                    if($name===''){
                        try{$name=trim((string)q('SELECT name FROM acore_world.creature_template WHERE entry=?',[$entry])->fetchColumn());}catch(Exception $e){/* Keep the original validation error if the name is unavailable. */}
                    }
                    if($name==='')$name='Creature '.$entry;
                    $from=$positions[$pid];
                    $hint=$leg<2?'Move the destination farther away or remove the redundant movement step.':'Move the destination closer or add intermediate timeline waypoints.';
                    throw new Exception(sprintf('Timeline step %d (%s), %s [entry %d, placement %d]: movement leg is %.2f yards (from X %.2f, Y %.2f, Z %.2f to X %.2f, Y %.2f, Z %.2f). Each movement leg must be 2–40 yards. %s Open Route Planner and select this step. If editing cannot retain the action, remove it, recreate the movement step and move it back into its original timeline position.', $step,str_replace('_',' ',$kind),$name,$entry,$pid,$leg,$from['x'],$from['y'],$from['z'],$p['x'],$p['y'],$p['z'],$hint));
                }
                $positions[$pid]=$p;
                if(csSceneAdvancedDeparture($kind))$departed[$pid]=true;
            }
            // The watchdog covers actual travel, not estimates presented as arrival.
            $duration+=20;
        }else throw new Exception('Unsupported advanced scene action.');
        $lines[]=$s;
    }
    if(!$talks||!$moves)throw new Exception('Advanced scenes need dialogue and at least one route step. Use Witness Conversation for dialogue-only scenes.');
    if($duration+CS_SCENE_TAIL+12>CS_SCENE_ADVANCED_TIMEOUT)throw new Exception('Too many route legs or delays for the 240-second scene watchdog. Shorten the timeline.');
    $result=['version'=>3,'mode'=>'advanced','name'=>csSceneText($raw['name']??'',100,'a scene name'),'objective'=>csSceneText($raw['objective']??'',200,'an objective line'),'leader'=>$leader,'radius'=>$radius,'completion_radius'=>$finish,'turnin'=>$turnin,'turnin_entry'=>$turnin?$anchor['entry']:0,'mounts'=>$mounts,'lines'=>$lines];
    // Leave legacy scene payloads and compiled scripts byte-for-byte compatible.
    if($hidden)$result['initial_hidden']=$hidden;
    if($expanded)$result['expanded_scene']=1;
    return $result;
}
// Local server DBC, plus world model metadata: never bundle or create game assets.
// Populate from existing mount spells, not arbitrary actor displays.
function csSceneMountCatalog(){
    static $catalog=null;if($catalog!==null)return $catalog;
    $entries=[];
    csPhaseDbc('Spell.dbc',function($raw,$fields)use(&$entries){
        if($fields!==234)throw new Exception('Unsupported mount spell DBC layout.');
        for($i=0;$i<3;$i++)if(unpack('V',$raw,4*(71+$i))[1]===6&&unpack('V',$raw,4*(95+$i))[1]===78){
            $id=unpack('V',$raw,4*(110+$i))[1];if($id>0&&$id<900000)$entries[$id]=true;
        }
    });
    $displays=cdCatalog();$col=cdServerDisplayColumn(cdColumns());
    if(!$col)throw new Exception('Creature model metadata unavailable.');
    $result=[];
    foreach(array_chunk(array_keys($entries),300) as $ids){
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $rows=q("SELECT DISTINCT t.name,t.entry,m.CreatureDisplayID AS display FROM acore_world.creature_template t JOIN acore_world.creature_template_model m ON m.CreatureID=t.entry JOIN acore_world.creature_model_info i ON i.`$col`=m.CreatureDisplayID WHERE t.entry IN ($marks) ORDER BY t.name,t.entry,m.CreatureDisplayID",$ids)->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as $r){$id=(int)$r['display'];$d=$displays[$id]??null;if($d&&!$d['extra']&&preg_match('/\.(?:m2|mdx)$/iD',$d['path']))$result[$id]=['name'=>$r['name'],'entry'=>(int)$r['entry'],'display'=>$id];}
    }
    uasort($result,fn($a,$b)=>strnatcasecmp($a['name'],$b['name'])?:($a['display']<=>$b['display']));
    return $catalog=$result;
}
function csSceneAdvancedVerify($s,$actors){
    if(!csSceneAdvanced($s))return;
    $anchor=$actors[$s['leader']];
    if($s['mounts']){$catalog=csSceneMountCatalog();foreach($s['mounts'] as $m)if(!isset($catalog[$m['display']]))throw new Exception('A selected mount is no longer present in the local mount catalog.');}
    foreach($s['lines'] as $l)foreach(['point','point2'] as $k)if(isset($l[$k])){
        $p=$l[$k];$v=csSceneTerrainPoint($anchor['zone'],$anchor['map'],$p['x'],$p['y']);
        if(abs($p['z']-$v['z'])>0.05)throw new Exception('Waypoint terrain height changed. Resave the route.');
    }
}
function csSceneAdvancedPostedPoint($x,$y,$anchor){
    if(!is_numeric($x)||!is_numeric($y)||!is_finite((float)$x)||!is_finite((float)$y))throw new Exception('Enter valid world X and Y coordinates for every route point.');
    if(hypot((float)$x-$anchor['x'],(float)$y-$anchor['y'])>CS_SCENE_ADVANCED_RANGE)throw new Exception('Route point is outside the 100-yard scene area.');
    return csSceneTerrainPoint($anchor['zone'],$anchor['map'],(float)$x,(float)$y);
}
function csSceneAdvancedCompile($qid,$s,$actors){
    $anchor=$actors[$s['leader']];$entry=$anchor['entry'];$base=$entry*100;$tag="Creation Studio scene quest $qid";
    foreach($actors as $a)if(!$a['guid'])throw new Exception('Scene requires published actor GUIDs.');
    $scripts=[];$texts=[];$ids=[];$list=$base;$li=0;$pointId=1000;$groupId=0;
    $coord=function($r,$p=null){foreach(['x','y','z'] as $k)$r['target_'.$k]=$p[$k]??0;$r['target_o']=$p['o']??0;return $r;};
    $target=function($pid)use($actors,$s){$a=$actors[$pid];return $pid===$s['leader']?[1,[]]:[10,[$a['guid'],$a['entry'],0]];};
    $emit=function($owner,$event,$action,$params,$targetType,$targetParams,$ev,$label,$mask=0,$p=null)use(&$scripts,&$ids,$tag,$coord){
        $id=$ids[$owner]??0;$ids[$owner]=$id+1;
        $r=$coord(csSceneScriptRow($owner,0,$id,$event,$action,$params,$targetType,$targetParams,$tag.' '.$label,$ev),$p);
        $r['event_phase_mask']=$mask;$scripts[]=$r;return count($scripts)-1;
    };
    $link=function($from,$to)use(&$scripts){$scripts[$from]['link']=$scripts[$to]['id'];};
    $add=function($action,$params,$t,$tp,$seconds,$label,$p=null)use(&$scripts,&$list,&$li,$coord,$tag){
        $scripts[]=$coord(csSceneScriptRow($list,9,$li++,0,$action,$params,$t,$tp,$tag.' '.$label,[$seconds*1000,$seconds*1000,0,0]),$p);
    };
    // Phase 1 ready; 2 active; 3 cooldown/reset. LOS cannot start a second scene.
    $start=$emit($entry,10,22,[2],1,[],[1,$s['radius'],1000,1000,1],'lock scene',1);
    $watch=$emit($entry,61,67,[900,CS_SCENE_ADVANCED_TIMEOUT*1000,CS_SCENE_ADVANCED_TIMEOUT*1000,0,0,100],1,[],[],'start watchdog');
    $link($start,$watch);
    $link($watch,$emit($entry,61,80,[$base,2,0],1,[],[],'start mounted timeline'));
    foreach($actors as $pid=>$a){
        $owner=$a['entry'];$spawn=$emit($owner,11,8,[0],1,[],[],'passive on spawn');
        if($pid===$s['leader']){
            $noReset=$emit($owner,61,211,[0],1,[],[],'retain script phase across ordinary resets');
            $link($spawn,$noReset);$link($noReset,$emit($owner,61,22,[1],1,[],[],'ready on spawn'));
        }
        else{
            $mount=$s['mounts'][$pid]??['display'=>0,'initial'=>0];
            if(!empty($s['initial_hidden'][$pid])){
                $hide=$emit($owner,61,47,[0],1,[],[],'initial hide actor');
                $link($spawn,$hide);$spawn=$hide;
            }
            $link($spawn,$emit($owner,61,43,[0,$mount['initial']?$mount['display']:0],1,[],[],'initial mount'));
        }
    }
    // Reset only dedicated scene actors, never a player. Riders who leave stay
    // invisible until the next eligible playback; the controller stays available.
    $reset=function()use($s,$actors,$target,$add){
        foreach($actors as $pid=>$a){
            if($pid===$s['leader'])continue;
            [$t,$tp]=$target($pid);
            $add(47,[0],$t,$tp,0,'reset hide actor');
            $add(212,[1,1],$t,$tp,0,'reset stop actor');
            $add(62,[$a['map']],$t,$tp,0,'reset actor home',$a);
            $m=$s['mounts'][$pid]??['display'=>0,'initial'=>0];
            $add(43,[0,$m['initial']?$m['display']:0],$t,$tp,0,'reset mount');
            if(empty($s['initial_hidden'][$pid]))$add(47,[1],$t,$tp,0,'reset reveal actor');
        }
        $add(66,[],1,[],0,'reset controller facing');
    };
    $reset();$delay=1;
    foreach($s['lines'] as $step=>$l){
        $pid=$l['speaker'];$a=$actors[$pid];$kind=$l['kind'];[$t,$tp]=$target($pid);$delay+=$l['delay'];
        if($kind==='wait')continue;
        if($kind==='talk'){
            $gid=$groupId++;
            $texts[]=['CreatureID'=>$a['entry'],'GroupID'=>$gid,'ID'=>0,'Text'=>$l['text'],'Type'=>['say'=>12,'yell'=>14,'emote'=>16][$l['channel']],'Language'=>0,'Probability'=>100,'TextRange'=>0,'comment'=>$tag.' dialogue '.($step+1)];
            $add(1,[$gid,0,0],$t,$tp,$delay,'dialogue '.($step+1));
        }elseif($kind==='gesture')$add(5,[$l['emote']],$t,$tp,$delay,'gesture');
        elseif($kind==='face'){
            $dest=$actors[$l['destination']];$add(66,[],10,[$dest['guid'],$dest['entry'],0],$delay,'face actor');
        }elseif($kind==='mount'||$kind==='dismount')$add(43,[0,$kind==='mount'?$s['mounts'][$pid]['display']:0],$t,$tp,$delay,$kind);
        elseif($kind==='reveal'||$kind==='hide')$add(47,[$kind==='reveal'?1:0],$t,$tp,$delay,$kind.' actor');
        elseif(csSceneAdvancedMovement($kind)){
            $group=[$pid=>$l['point']];if(csSceneAdvancedPair($kind))$group[$l['partner']]=$l['point2'];
            $counter=100+$step;
            $add(63,[$counter,0,1],1,[],$delay,'clear arrival barrier');
            foreach($group as $actor=>$destination){
                [$mt,$mp]=$target($actor);$owner=$actors[$actor]['entry'];$point=$pointId++;
                $add(59,[$kind==='walk'?0:1],$mt,$mp,0,'route speed');
                $add(201,[$point,1],$mt,$mp,0,'route step '.($step+1),$destination);
                // Motion type 8 = point motion. Unique point IDs distinguish
                // different legs; after a departure, hide before signaling.
                $arrivalTarget=[10,[$anchor['guid'],$entry,0]];
                if(csSceneAdvancedDeparture($kind)){
                    $arrival=$emit($owner,34,47,[0],1,[],[8,$point],'hide departed rider');
                    $link($arrival,$emit($owner,61,63,[$counter,1,0],$arrivalTarget[0],$arrivalTarget[1],[],'signal arrival'));
                }else $emit($owner,34,63,[$counter,1,0],$arrivalTarget[0],$arrivalTarget[1],[8,$point],'signal arrival');
            }
            $list++;$li=0;
            // Only the last arrival in this group starts the next segment.
            $emit($entry,77,80,[$list,2,1],1,[],[$counter,count($group),0,0],'all riders arrived',2);
        }
        $delay=0;
    }
    // Credit is reachable only from the final continuation. A timed-out flight
    // or missing mount actor cannot skip past a missing point-arrival event.
    $add(22,[3],1,[],$delay+CS_SCENE_TAIL,'finish lock');
    $add(74,[900],1,[],0,'cancel watchdog');
    $add(15,[$qid],17,[0,$s['completion_radius'],0],0,'award quest event to nearby players');
    $add(66,[],1,[],0,'restore controller facing');
    foreach($s['initial_hidden']??[] as $pid=>$unused){[$t,$tp]=$target($pid);$add(47,[0],$t,$tp,0,'hide staged actor after completion');}
    $add(22,[1],1,[],CS_SCENE_ADVANCED_COOLDOWN,'ready for next eligible player');
    $list=$base+99;$li=0;
    $timeout=$emit($entry,59,22,[3],1,[],[900],'timeout without credit',2);
    $link($timeout,$emit($entry,61,80,[$list,2,1],1,[],[],'recover timed-out scene'));
    $reset();$add(22,[1],1,[],CS_SCENE_ADVANCED_COOLDOWN,'ready after timeout');
    $conditions=[];
    foreach([[9,$qid],[36,0]] as [$type,$value])$conditions[]=['SourceTypeOrReferenceId'=>22,'SourceGroup'=>1,'SourceEntry'=>$entry,'SourceId'=>0,'ElseGroup'=>0,'ConditionTypeOrReference'=>$type,'ConditionTarget'=>0,'ConditionValue1'=>$value,'ConditionValue2'=>0,'ConditionValue3'=>0,'NegativeCondition'=>0,'ErrorType'=>0,'ErrorTextId'=>0,'ScriptName'=>'','Comment'=>$tag.' eligible listener'];
    return ['scripts'=>$scripts,'texts'=>$texts,'conditions'=>$conditions,'list'=>$base];
}

function csSceneText($v,$max,$label){
    if(!is_string($v)||!preg_match('//u',$v)||preg_match('/[\x00-\x1f\x7f]/',$v)||trim($v)===''||strlen(trim($v))>$max)
        throw new Exception("Enter $label (1–$max UTF-8 bytes, single line).");
    return trim($v);
}
function csSceneMeta($d){return is_array($d['_scene']??null)?$d['_scene']:null;}
function csSceneForQuest($id){
    $raw=q('SELECT payload FROM drafts WHERE id=?',[$id])->fetchColumn();
    return $raw===false?null:csSceneMeta(json_decode($raw,true,512,JSON_THROW_ON_ERROR));
}
function csSceneOwner($entry){
    // All placements in a conversation quest are its actors, not combat placements.
    $r=q("SELECT d.id,d.status FROM placement_drafts p JOIN drafts d ON d.id=CAST(JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.quest')) AS UNSIGNED) WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(p.payload,'$.entry')) AS UNSIGNED)=? AND JSON_TYPE(JSON_EXTRACT(d.payload,'$._scene'))='OBJECT' LIMIT 1",[$entry])->fetch(PDO::FETCH_ASSOC);
    return $r?:null;
}
function csSceneActors($rows){
    if(count($rows)<1||count($rows)>CS_SCENE_MAX_ACTORS)throw new Exception('Place 1–8 distinct custom actors before creating the scene.');
    $actors=[];$entries=[];
    foreach($rows as $r){
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        $pid=num($r['id'],1,4294967295);$entry=num($p['entry'],900000,999999);
        if(isset($entries[$entry]))throw new Exception('Each scene actor needs its own distinct creature entry. Duplicate the creature template if necessary.');
        $entries[$entry]=true;
        $actors[$pid]=['placement'=>$pid,'entry'=>$entry,'map'=>num($p['map'],0,65535),'zone'=>num($p['zone'],1,65535),'x'=>(float)$p['x'],'y'=>(float)$p['y'],'z'=>(float)$p['z'],'guid'=>empty($r['guid'])?0:(int)$r['guid'],'o'=>(float)($p['orientation']??0)];
        foreach(['x','y','z'] as $key)if(!is_finite($actors[$pid][$key]))throw new Exception('Invalid actor coordinates.');
    }
    return $actors;
}
function csSceneEmotes(){return [2=>'Bow',3=>'Wave',4=>'Cheer',5=>'Exclamation',6=>'Question',11=>'Laugh',25=>'Point',66=>'Salute'];}
function csSceneNormalize($raw,$actors){
    if(csSceneAdvanced($raw))return csSceneAdvancedNormalize($raw,$actors);
    $leader=num($raw['leader']??0,1,4294967295);
    if(!isset($actors[$leader]))throw new Exception('Select a placed scene leader.');
    $anchor=$actors[$leader];
    if(!in_array($anchor['map'],[0,1,530,571],true))throw new Exception('Conversation scenes currently support outdoor continent maps only.');
    foreach($actors as $a){
        if($a['map']!==$anchor['map']||$a['zone']!==$anchor['zone'])throw new Exception('All actors must be placed in the same zone and map.');
        if(sqrt(($a['x']-$anchor['x'])**2+($a['y']-$anchor['y'])**2+($a['z']-$anchor['z'])**2)>12)
            throw new Exception('All actors must be within 12 yards of the leader. Use relative placement for precise positioning.');
    }
    $radius=num($raw['radius']??15,5,30);$finish=num($raw['completion_radius']??$radius,5,30);
    if($finish<$radius)throw new Exception('Completion radius must be at least the activation radius.');
    $name=csSceneText($raw['name']??'',100,'a scene name');
    $objective=csSceneText($raw['objective']??'',200,'an objective line');
    $source=$raw['lines']??null;
    if(!is_array($source)||count($source)<1||count($source)>CS_SCENE_MAX_LINES)throw new Exception('Add 1–'.CS_SCENE_MAX_LINES.' dialogue lines.');
    $lines=[];$duration=0;$version=1;
    foreach($source as $line){
        if(!is_array($line))throw new Exception('Invalid scene step.');
        $speaker=num($line['speaker']??0,1,4294967295);
        if(!isset($actors[$speaker]))throw new Exception('Select a placed participant for every step.');
        $delay=num($line['delay']??0,0,30);
        if($lines&&$delay<1)throw new Exception('Use at least one second between steps.');
        $kind=$line['kind']??'talk';
        if(!in_array($kind,['talk','gesture','wait','move','face'],true))throw new Exception('Unknown scene step.');
        $prev=end($lines);
        if(($prev['kind']??'')==='move'&&$delay<6)throw new Exception('Allow at least six seconds after movement.');
        $duration+=$delay;
        $step=['speaker'=>$speaker,'delay'=>$delay];
        if($kind==='talk'){
            $channel=$line['channel']??null;
            if(!in_array($channel,['say','yell','emote'],true))throw new Exception('Invalid dialogue channel.');
            $step+=['channel'=>$channel,'text'=>csSceneText($line['text']??'',240,'dialogue')];
        }else{
            $version=2;$step['kind']=$kind;
            if($kind==='gesture'){
                $emote=num($line['emote']??0,1,999);
                if(!isset(csSceneEmotes()[$emote]))throw new Exception('Select an available gesture.');
                $step['emote']=$emote;
            }elseif($kind==='move'||$kind==='face'){
                if($kind==='move'&&$speaker===$leader)throw new Exception('Keep the leader stationary; move another actor.');
                if($kind==='face'&&$speaker!==$leader)throw new Exception('Only the leader can turn toward another actor in this preview.');
                $target=num($line['destination']??0,1,4294967295);
                if(!isset($actors[$target]))throw new Exception('Choose an existing scene actor as destination.');
                if($kind==='face'&&$target===$speaker)throw new Exception('Choose another actor to face.');
                $step['destination']=$target;
            }elseif($delay<1)throw new Exception('A wait needs at least one second.');
        }
        $lines[]=$step;
    }
    $scene=['version'=>$version,'name'=>$name,'objective'=>$objective,'leader'=>$leader,'radius'=>$radius,'completion_radius'=>$finish,'lines'=>$lines];
    if($duration>CS_SCENE_MAX_SECONDS||($version===2&&csSceneDuration($scene)>CS_SCENE_MAX_SECONDS))throw new Exception('Scene cannot exceed 180 seconds, including movement return time.');
    return $scene;
}
function csSceneReturns($scene){
    $m=[];foreach($scene['lines'] as $l)if(($l['kind']??'')==='move')$m[$l['speaker']]=true;
    return array_keys($m);
}
function csSceneDuration($scene){
    if(csSceneAdvanced($scene))return CS_SCENE_ADVANCED_TIMEOUT;
    $lines=$scene['lines'];$last=end($lines);
    return array_sum(array_column($lines,'delay'))+CS_SCENE_TAIL+6*count(csSceneReturns($scene))+(($last['kind']??'')==='move'?6:0);
}

function csSceneCheckQuestReferences($d,$qid=0){
    foreach(array_merge(['starter','ender'],array_map(fn($i)=>'RequiredNpcOrGo'.$i,range(1,4))) as $field){
        $entry=(int)($d[$field]??0);
        if($entry>=900000&&$entry<=999999&&($owner=csSceneOwner($entry))){
            if($field==='ender'&&(int)$owner['id']===(int)$qid&&csSceneTurnin($d)===$entry)continue;
            throw new Exception("Creature $entry is reserved as a conversation actor and cannot be used by another quest or as a kill objective.");
        }
    }
}
// Prevent rewriting scene participants that already belong to live gameplay.
function csSceneCheckActors($qid,$actors,$d,$lock=true){
    $entries=array_column($actors,'entry');sort($entries);
    foreach($entries as $entry){
        $template=q('SELECT * FROM acore_world.creature_template WHERE entry=?'.($lock?' FOR UPDATE':''),[$entry])->fetch(PDO::FETCH_ASSOC);
        if(!$template||!managedCreature($entry)||wbOwned($entry))throw new Exception("Actor $entry must be a dedicated Studio creature (not a managed world boss).");
        $problems=[];if((int)$template['rank']===3)$problems[]='world boss classification';
        foreach(['npcflag'=>'NPC services','ScriptName'=>'core script','AIName'=>'AI script','lootid'=>'loot ID','pickpocketloot'=>'pickpocket loot','skinloot'=>'skinning loot','mingold'=>'minimum loot copper','maxgold'=>'maximum loot copper'] as $k=>$label)
            if(!empty($template[$k]))$problems[]=$label.' ('.$template[$k].')';
        if($problems)throw new Exception("Actor $entry is not scene-ready: ".implode(', ',$problems).". Clear these settings and publish creature changes; use a dedicated script-free creature.");
        if(revRead('creature',$entry)||!empty(csAiRead($entry)['abilities'])||!empty(csLootRead($entry)['loot']))
            throw new Exception("Actor $entry has combat, loot or pending changes. Clear them or create a dedicated copy.");
        if(!q('SELECT 1 FROM acore_world.creature_template t WHERE t.entry=? AND '.cdSpawnWhere(cdColumns()),[$entry])->fetchColumn()||
           cdEvidence($entry,cdColumns())||
           q('SELECT 1 FROM acore_world.smart_scripts WHERE (entryorguid=? AND source_type=0) OR (entryorguid BETWEEN ? AND ? AND source_type=9) LIMIT 1',[$entry,$entry*100,$entry*100+99])->fetchColumn()||
           q('SELECT 1 FROM acore_world.creature_text WHERE CreatureID=? LIMIT 1',[$entry])->fetchColumn())
            throw new Exception("Actor $entry already has spawns, scripts or dialogue. Use a fresh dedicated copy.");
        if($lock)wbAiGuard($entry,0,[]);else wbAiGuard($entry,0,[],false);
        $refs=creatureQuestRefs($entry);
        $ownTurnin=csSceneTurnin($d)===$entry&&(int)$d['ender']===$entry;
        if($ownTurnin)$refs=array_diff($refs,['Studio quest '.$qid]);
        if($refs)throw new Exception("Actor $entry is already referenced by another quest or live gameplay. Use an independent actor.");
        if($entry===(int)$d['starter']||($entry===(int)$d['ender']&&!$ownTurnin))throw new Exception('Only the advanced stationary turn-in actor may be the scene quest ender.');
        if(csSceneAdvanced(csSceneMeta($d))&&q('SELECT 1 FROM acore_world.creature_template_addon WHERE entry=? LIMIT 1',[$entry])->fetchColumn())throw new Exception("Actor $entry has a template addon. Use a fresh copy without pre-existing mount, aura or movement settings.");
        for($i=1;$i<=4;$i++)if((int)($d['RequiredNpcOrGo'.$i]??0)===$entry)throw new Exception('Remove scene actors from kill objectives. The scene awards event credit instead.');
        if(q('SELECT 1 FROM acore_world.conditions WHERE SourceTypeOrReferenceId=22 AND ((SourceEntry=? AND SourceId=0) OR (SourceEntry BETWEEN ? AND ? AND SourceId=9)) LIMIT 1',[$entry,$entry*100,$entry*100+99])->fetchColumn())
            throw new Exception("Actor $entry has pre-existing SmartAI conditions.");
        if(q("SELECT 1 FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? AND CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.quest')) AS UNSIGNED)<>? LIMIT 1",[$entry,$qid])->fetchColumn())
            throw new Exception("Actor $entry is reserved by another placement.");
    }
}
function csSceneWorldContract(){
    // Explicit failure if a realm has an incompatible SmartAI/quest/condition schema.
    $required=[
        'creature'=>['guid','id','map','phaseMask'],
        'creature_template'=>['entry','AIName','ScriptName','faction','unit_flags','MovementType'],
        'smart_scripts'=>['entryorguid','source_type','id','link','event_type','event_phase_mask','event_chance','event_flags','event_param1','event_param2','event_param3','event_param4','event_param5','action_type','action_param1','action_param2','action_param3','action_param4','action_param5','action_param6','target_type','target_param1','target_param2','target_param3','comment'],
        'creature_text'=>['CreatureID','GroupID','ID','Text','Type','Language','Probability','TextRange','comment'],
        'conditions'=>['SourceTypeOrReferenceId','SourceGroup','SourceEntry','SourceId','ElseGroup','ConditionTypeOrReference','ConditionTarget','ConditionValue1','ConditionValue2','ConditionValue3','NegativeCondition','ErrorType','ErrorTextId','ScriptName','Comment'],
        'quest_template'=>['ID','AreaDescription'],'quest_template_addon'=>['ID','SpecialFlags']
    ];
    $found=[];
    foreach(q("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='acore_world' AND TABLE_NAME IN ('creature','creature_template','smart_scripts','creature_text','conditions','quest_template','quest_template_addon')")->fetchAll(PDO::FETCH_ASSOC) as $r)
        $found[strtolower($r['TABLE_NAME'])][strtolower($r['COLUMN_NAME'])]=true;
    foreach($required as $table=>$cols)foreach($cols as $col)if(!isset($found[$table][strtolower($col)]))throw new Exception("Conversation scenes are not supported by this realm schema (missing $table.$col).");
}
// This scene owns the native event objective. Normal quest rules can change,
// except flags that would bypass listening or try to reuse its scripted event.
function csSceneAdvancedWorldContract(){
    $cols=cdColumns()['smart_scripts']??[];
    foreach(['target_x','target_y','target_z','target_o'] as $k)if(!isset($cols[$k]))throw new Exception('Advanced scene requires smart_scripts.'.$k.'.');
}
function csSceneQuestRules($d){
    if((int)($d['SpecialFlags']??0)&CS_SCENE_EVENT_FLAG)throw new Exception('Clear the manually set exploration/event flag; Scene Builder manages it automatically.');
    if((int)($d['Flags']??0)&(65536|1024))throw new Exception('Conversation quests must not use automatic completion or auto-reward flags.');
}
function csSceneAdvancedQuestContract($d,$scene){
    if(!csSceneAdvanced($scene))return;
    if(csSceneTurnin($d)!==$scene['turnin_entry'])throw new Exception('Scene turn-in selection changed. Resave the scene.');
    if($scene['turnin_entry']&&((int)$d['ender']!==$scene['turnin_entry']||(int)$d['starter']===$scene['turnin_entry']))throw new Exception('The selected stationary scene actor must remain this quest’s turn-in NPC, not the quest giver.');
    if($scene['turnin_entry']&&(int)($d['enable_ender']??0)!==$scene['turnin_entry'])throw new Exception('Save and authorize the scene turn-in actor in Scene Director.');
}
function csSceneValidateQuest($qid,$d,$rows){
    $scene=csSceneMeta($d);
    if(!$scene){if(!empty($d['_scene_requested']))throw new Exception('Witness Conversation is selected. Save the conversation in Quest Scene Builder before publishing.');return null;}
    csSceneQuestRules($d);
    $actors=csSceneActors($rows);
    foreach($actors as $a)if($a['guid'])throw new Exception('Scene already published.');
    $scene=csSceneNormalize($scene,$actors);
    csSceneAdvancedQuestContract($d,$scene);
    csSceneAdvancedVerify($scene,$actors);
    csSceneWorldContract();
    if(csSceneAdvanced($scene))csSceneAdvancedWorldContract();
    csSceneCheckActors($qid,$actors,$d);
    return $scene;
}
function csSceneAction($action){
    global $db;
    $qid=num($_POST['context_quest']??0,900000,999999);
    $db->beginTransaction();
    $row=q("SELECT payload,status FROM drafts WHERE id=? FOR UPDATE",[$qid])->fetch(PDO::FETCH_ASSOC);
    if(!$row)throw new Exception('Save a quest first.');
    $live=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
    if(!in_array($row['status'],['draft','published'],true))throw new Exception('Invalid quest status.');
    $published=$row['status']==='published';
    if($published&&!csSceneMeta($live))throw new Exception('Only published conversation quests can be revised here.');
    if($published&&$action==='scene_story_save'){csSceneStorySave($qid,$live);$db->commit();return;}
    if($action==='scene_move'){
        if(!csSceneMeta($live))throw new Exception('Save a conversation first.');
        $target=$_POST['move_target']??'';
        if(is_string($target)&&preg_match('/^new:([0-9]{6})$/D',$target,$match)){
            csSceneAddActorDraft($qid,$live,$published,num($match[1],900000,999999));
            $_SESSION['scene_notice']=$published?'New actor saved as unpublished changes. Set up its storyline in Scene Director, then Publish Changes.':'New actor saved. Open Visual Actor Placement or Scene Director.';
        }else{
            csSceneMoveDraft($qid,$live,$published);
            $_SESSION['scene_notice']=$published?'Relocation saved as unpublished changes. Publish Changes from the Quest Dashboard.':'Actor relocation saved.';
        }
        $db->commit();return;
    }
    if(!$published&&!in_array($action,['scene_save','scene_clear'],true))throw new Exception('Publish the scene before using this action.');
    $d=$published?csScenePublishedDraft($live):$live;
    if($action==='scene_clear'){
        if($published)throw new Exception('Published scene removal is not supported.');
        if(csSceneTurnin($d)&&(int)$d['ender']===csSceneTurnin($d)){$d['ender']=$d['starter'];$d['enable_ender']=$d['enable_starter']??0;}
        unset($d['_scene']);
    }elseif($action==='scene_save'){
        $rows=csEncounters($qid);if($published){csSceneRevisionRows($rows,$d);$rows=csScenePendingRows($rows,$d);}$actors=csSceneActors($rows);
        $speakers=$_POST['speaker']??[];$delays=$_POST['delay']??[];$channels=$_POST['channel']??[];$texts=$_POST['dialogue']??[];
        foreach([$speakers,$delays,$channels,$texts] as $v)if(!is_array($v)||array_keys($v)!==range(0,count($v)-1))throw new Exception('Invalid dialogue fields.');
        if(count($speakers)!==count($delays)||count($speakers)!==count($channels)||count($speakers)!==count($texts)||count($speakers)>CS_SCENE_MAX_LINES)throw new Exception('Invalid dialogue fields.');
        $lines=[];$advanced=($_POST['scene_mode']??'basic')==='advanced';
        $leader=num($_POST['leader']??0,1,4294967295);
        if(!isset($actors[$leader]))throw new Exception('Choose a placed scene controller.');
        $anchor=$actors[$leader];$mounts=[];$initialHidden=$advanced?($_POST['initial_hidden']??[]):[];
        if($advanced)foreach($actors as $pid=>$a)$mounts[$pid]=['display'=>$_POST['mount_display'][$pid]??0,'initial'=>$_POST['mount_initial'][$pid]??0];
        foreach($speakers as $i=>$speaker){
            $kind=$_POST['kind'][$i]??'talk';
            $l=['speaker'=>$speaker,'delay'=>$delays[$i],'channel'=>$channels[$i],'text'=>$texts[$i],'kind'=>$kind,'emote'=>$_POST['gesture'][$i]??0,'destination'=>$_POST['destination'][$i]??0];
            if($advanced&&csSceneAdvancedMovement($kind)){
                $l['point']=csSceneAdvancedPostedPoint($_POST['route_x'][$i]??null,$_POST['route_y'][$i]??null,$anchor);
                if(csSceneAdvancedPair($kind)){$l['partner']=$_POST['partner'][$i]??0;$l['point2']=csSceneAdvancedPostedPoint($_POST['route_x2'][$i]??null,$_POST['route_y2'][$i]??null,$anchor);}
            }
            $lines[]=$l;
        }
        $oldTurnin=csSceneTurnin($d);
        $d['_scene_requested']=true;
        $d['_scene']=csSceneNormalize(['mode'=>$advanced?'advanced':'basic','name'=>$_POST['scene_name']??'','objective'=>$_POST['scene_objective']??'','leader'=>$leader,'radius'=>$_POST['radius']??15,'completion_radius'=>$_POST['completion_radius']??25,'turnin'=>$advanced&&($_POST['scene_turnin']??'')==='1'?$leader:0,'mounts'=>$mounts,'initial_hidden'=>$initialHidden,'lines'=>$lines],$actors);
        if($published&&(csSceneAdvanced(csSceneMeta($live))!==$advanced||csSceneTurnin($live)!==csSceneTurnin($d)))throw new Exception('Published scenes retain their mode and turn-in actor. Create a new quest to change these roles.');
        if($oldTurnin&&!csSceneTurnin($d)&&(int)$d['ender']===$oldTurnin){$d['ender']=$d['starter'];$d['enable_ender']=$d['enable_starter']??0;}
        if($turnin=csSceneTurnin($d)){$d['ender']=$turnin;$d['enable_ender']=$turnin;$d['ender_loc_map']=$anchor['map'];$d['ender_loc_zone']=$anchor['zone'];$d['ender_loc_area']=-1;}
        csSceneAdvancedQuestContract($d,$d['_scene']);
        csSceneAdvancedVerify($d['_scene'],$actors);
        if(!$published)csSceneValidateQuest($qid,$d,$rows);
        // Confirmation is required before reserving these dedicated templates.
        if(($_POST['actor_ack']??'')!=='1')throw new Exception('Confirm these are dedicated scene actors.');
    }else throw new Exception('Unknown scene action.');
    if($published)csSceneStoreRevision($qid,$live,$d);else q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($d,JSON_THROW_ON_ERROR),$qid]);
    $db->commit();
    $_SESSION['scene_notice']=$action==='scene_save'?($published?'Conversation changes saved. Publish Changes from the Quest Dashboard.':'Conversation scene saved. Publish the entire quest when ready.'):'Conversation removed from draft; actor placements retained.';
}
// Native event completion (rather than kill credit); keeps all other ordinary quest objectives.
function csSceneQuestRows($r,$d){
    if($s=csSceneMeta($d)){
        $r['quest_template']['AreaDescription']=$s['objective'];
        $r['quest_template_addon']['SpecialFlags']=((int)($r['quest_template_addon']['SpecialFlags']??0))|CS_SCENE_EVENT_FLAG;
    }
    return $r;
}
function csSceneScriptRow($entry,$source,$id,$event,$action,$params,$target,$targetParams,$comment,$ev=[]){
    $r=['entryorguid'=>$entry,'source_type'=>$source,'id'=>$id,'link'=>0,'event_type'=>$event,'event_phase_mask'=>0,'event_chance'=>100,'event_flags'=>0];
    for($i=1;$i<=5;$i++)$r['event_param'.$i]=$ev[$i-1]??0;
    $r['action_type']=$action;
    for($i=1;$i<=6;$i++)$r['action_param'.$i]=$params[$i-1]??0;
    $r['target_type']=$target;
    for($i=1;$i<=3;$i++)$r['target_param'.$i]=$targetParams[$i-1]??0;
    $r['comment']=$comment;
    return $r;
}
function csSceneCompile($qid,$scene,$actors){
    $scene=csSceneNormalize($scene,$actors);if(csSceneAdvanced($scene))return csSceneAdvancedCompile($qid,$scene,$actors);$leader=$actors[$scene['leader']]['entry'];$list=$leader*100;
    $ms=(csSceneDuration($scene)+CS_SCENE_COOLDOWN)*1000;
    $tag="Creation Studio scene quest $qid";
    // Non-hostile, nearby players only. LOS is required by event 10.
    $scripts=[csSceneScriptRow($leader,0,0,10,80,[$list,0,0],1,[],$tag.' start', [1,$scene['radius'],$ms,$ms,1])];
    foreach($actors as $a)$scripts[]=csSceneScriptRow($a['entry'],0,$a['entry']===$leader?1:0,11,8,[0],1,[],$tag.' passive on spawn');
    $texts=[];$i=0;$delay=0;$lastKind='talk';$turned=false;$v2=$scene['version']===2;
    $add=function($action,$params,$target,$targetParams,$offset,$label,$destination=null)use(&$scripts,&$i,$list,$tag,$v2){
        $r=csSceneScriptRow($list,9,$i++,0,$action,$params,$target,$targetParams,$tag.' '.$label,[$offset*1000,$offset*1000,0,0]);
        if($v2){foreach(['x','y','z'] as $k)$r['target_'.$k]=$destination[$k]??0;$r['target_o']=0;}
        $scripts[]=$r;
    };
    foreach($scene['lines'] as $line){
        $actor=$actors[$line['speaker']];$kind=$line['kind']??'talk';$delay+=$line['delay'];$lastKind=$kind;
        if(!$actor['guid'])throw new Exception('Scene requires published actor GUIDs.');
        $target=$actor['entry']===$leader?1:10;$params=$target===1?[]:[$actor['guid'],$actor['entry'],0];
        if($kind==='wait')continue;
        if($kind==='talk'){
            $texts[]=['CreatureID'=>$actor['entry'],'GroupID'=>$i,'ID'=>0,'Text'=>$line['text'],'Type'=>['say'=>12,'yell'=>14,'emote'=>16][$line['channel']],'Language'=>0,'Probability'=>100,'TextRange'=>0,'comment'=>$tag.' line '.($i+1)];
            $add(1,[$i,0,0],$target,$params,$delay,'line '.($i+1));
        }elseif($kind==='gesture')$add(5,[$line['emote']],$target,$params,$delay,'gesture');
        elseif($kind==='move')$add(201,[1],$target,$params,$delay,'move to actor home',$actors[$line['destination']]);
        elseif($kind==='face'){
            $dest=$actors[$line['destination']];$add(66,[],10,[$dest['guid'],$dest['entry'],0],$delay,'face actor');$turned=true;
        }
        $delay=0;
    }
    if($lastKind==='move')$delay+=6;
    foreach(csSceneReturns($scene) as $pid){
        $actor=$actors[$pid];$add(201,[1],10,[$actor['guid'],$actor['entry'],0],$delay+1,'return actor home',$actor);$delay=5;
    }
    if($turned){$add(66,[],1,[],$delay,'restore leader facing');$delay=0;}
    // Individual credit for eligible players in range at completion, not continuous attendance.
    $add(15,[$qid],17,[0,$scene['completion_radius'],0],$delay+CS_SCENE_TAIL,'award quest event to nearby players');
    $conditions=[];
    foreach([[9,$qid],[36,0]] as [$type,$value])$conditions[]=[
        'SourceTypeOrReferenceId'=>22,'SourceGroup'=>1,'SourceEntry'=>$leader,'SourceId'=>0,'ElseGroup'=>0,
        'ConditionTypeOrReference'=>$type,'ConditionTarget'=>0,'ConditionValue1'=>$value,'ConditionValue2'=>0,'ConditionValue3'=>0,'NegativeCondition'=>0,'ErrorType'=>0,'ErrorTextId'=>0,'ScriptName'=>'','Comment'=>$tag.' eligible listener'];
    return ['scripts'=>$scripts,'texts'=>$texts,'conditions'=>$conditions,'list'=>$list];
}
function csScenePublish($qid,$scene,$rows){
    $actors=csSceneActors($rows);$compiled=csSceneCompile($qid,$scene,$actors);
    $snap=[];
    foreach($actors as $a){
        $entry=$a['entry'];
        $t=q('SELECT * FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry])->fetch(PDO::FETCH_ASSOC);
        if(!$t)throw new Exception('Scene actor missing.');
        $snap[$entry]=$t;
        // Faction 35 and immunity make these actors safe non-combat characters.
        q("UPDATE acore_world.creature_template SET AIName='SmartAI', faction=35, unit_flags=unit_flags | 770, MovementType=0 WHERE entry=?",[$entry]);
        if(csSceneAdvanced($scene)&&$scene['turnin_entry']===$entry)q('UPDATE acore_world.creature_template SET npcflag=2 WHERE entry=?',[$entry]);
    }
    foreach(['smart_scripts'=>'scripts','creature_text'=>'texts','conditions'=>'conditions'] as $table=>$key)
        foreach($compiled[$key] as $r)q(insertSql($table,$r),array_values($r));
    q('INSERT INTO audit(message) VALUES (?)',['Published quest scene '.$qid.': '.json_encode(['scene'=>$scene,'actors'=>$actors,'previous_templates'=>$snap,'list'=>$compiled['list']],JSON_THROW_ON_ERROR)]);
}
// Published scene revisions reuse the existing quest revision payload. Only text,
// conversation settings and same-zone placement coordinates may change.
function csSceneStoryFields(){return ['LogTitle','LogDescription','QuestDescription','QuestCompletionLog','CompletionText','RewardText'];}
function csScenePublishedDraft($d){
    $p=$d['_pending_revision']??$d;unset($p['_pending_revision']);return $p;
}
function csSceneStoreRevision($qid,$live,$pending){
    unset($pending['_pending_revision']);$live['_pending_revision']=$pending;
    q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($live,JSON_THROW_ON_ERROR),$qid]);
}
// Only normal Quest Studio fields are staged by its editor. Preserve a separately
// staged conversation, moves and all existing metadata in the same revision.
function csSceneEditableQuestFields(){
    $keys=array_keys(fields());
    foreach(['starter','ender'] as $role){
        $keys[]='enable_'.$role;
        foreach(['map','zone','area'] as $part)$keys[]=$role.'_loc_'.$part;
    }
    return $keys;
}
function csSceneStageQuestRevision($qid,$live,$values){
    if(!csSceneMeta($live)||array_diff(array_keys($values),csSceneEditableQuestFields()))
        throw new Exception('Invalid quest editor fields for a published conversation.');
    $pending=csScenePublishedDraft($live);
    $pending=array_replace($pending,$values);
    if($ender=csSceneTurnin($pending)){
        if((int)$pending['ender']!==$ender)throw new Exception('This quest ends at its stationary scene actor. Change the role in Scene Director before publishing a new scene.');
        $pending['enable_ender']=$ender;
    }
    csSceneQuestRules($pending);
    csSceneStoreRevision($qid,$live,$pending);
}
function csSceneValidateRevisionQuest($qid,$old,$pending,$actors){
    $base=$old;$next=$pending;
    foreach(array_merge(csSceneEditableQuestFields(),['_scene','_scene_moves','_scene_added','_poi','_collections']) as $field){unset($base[$field],$next[$field]);}
    if($base!=$next||!csSceneMeta($pending))throw new Exception('Protected quest scene metadata cannot be changed by the quest editor.');
    // Validate stored editor values too: a scene revision is not a way around
    // the normal form's numeric ranges or scalar text contract.
    foreach(fields() as $key=>$def){
        $v=$pending[$key]??$def[2]??'';
        if(in_array($def[1],['text','area'],true)){
            if(!is_string($v)||!preg_match('//u',$v))throw new Exception('Invalid quest text field: '.$key);
        }else num($v,$def[3],$def[4]);
    }
    csSceneQuestRules($pending);
    // The same field, relation, item and chain validation as an ordinary quest,
    // including all NPC and objective references to other managed scenes.
    validate($pending,$qid,[$qid=>$pending]);
    $entries=array_column($actors,'entry');
    $new=csSceneMeta($pending);
    if(csSceneAdvanced(csSceneMeta($old))!==csSceneAdvanced($new)||csSceneTurnin($old)!==csSceneTurnin($pending))throw new Exception('Published scene mode and turn-in role cannot be changed.');
    // The actual route may be based on pending positions rather than these old
    // home positions; its geometric validation is performed on newRows below.
    if(csSceneAdvanced($new))csSceneAdvancedQuestContract($pending,$new);
    foreach(['starter','ender'] as $field)
        if(in_array((int)$pending[$field],$entries,true)&&!($field==='ender'&&csSceneTurnin($pending)===(int)$pending[$field]))throw new Exception('Only the stationary advanced turn-in actor may be this quest’s ender.');
    for($i=1;$i<=4;$i++){
        $entry=(int)($pending['RequiredNpcOrGo'.$i]??0);
        if(in_array($entry,$entries,true))throw new Exception('Scene actors cannot be kill objectives. Witness Conversation supplies its own event.');
        // New custom combat placements have a different publishing contract.
        if($entry>=900000&&$entry<=999999&&(!function_exists('csPrivateObjectiveEntries')||csPrivateObjectiveEntries(['RequiredNpcOrGo1'=>$entry])))throw new Exception('A custom creature kill objective requires a published public spawn or a separate managed combat encounter.');
    }
}
// Pending actors reserve an ordinary placement identity, but have no world GUID,
// phase or spell until the revision transaction publishes them. Refuse orphan rows.
function csSceneRevisionRows($rows,$pending){
    $ids=$pending['_scene_added']??[];
    if(!is_array($ids)||!array_is_list($ids)||count($ids)>CS_SCENE_MAX_ACTORS)throw new Exception('Invalid new actor reservation list.');
    $remaining=[];foreach($ids as $id){
        $pid=num($id,1,4294967295);
        if(isset($remaining[$pid]))throw new Exception('Duplicate new actor reservation.');
        $remaining[$pid]=true;
    }
    $live=[];$added=[];foreach($rows as $r){
        $pid=(int)$r['id'];$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        if(isset($remaining[$pid])){
            if($r['guid']!==null||isset($p['phase'])||isset($p['spell']))throw new Exception('New actor reservation already has a world assignment.');
            unset($remaining[$pid]);$added[]=$r;
        }else{
            if(empty($r['guid']))throw new Exception('Unexpected unpublished placement. Restore or review the scene reservation before continuing.');
            $live[]=$r;
        }
    }
    if($remaining||!$live||count($rows)>CS_SCENE_MAX_ACTORS)throw new Exception('Scene actor reservation or capacity mismatch.');
    return [$live,$added];
}
function csSceneAvailableActors($qid,$d,$library,$rows){
    if(count($rows)>=CS_SCENE_MAX_ACTORS)return [];
    $used=array_fill_keys(array_map('intval',q("SELECT DISTINCT CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED) FROM placement_drafts")->fetchAll(PDO::FETCH_COLUMN)),true);
    $available=[];
    foreach($library as $c){
        $entry=(int)$c['entry'];
        if(isset($used[$entry])||(int)$c['rank']===3||!managedCreature($entry))continue;
        try{csSceneCheckActors($qid,[['entry'=>$entry]],$d,false);}
        catch(PDOException $e){throw $e;}
        catch(Exception $e){continue;}
        $available[]=$c;
    }
    return $available;
}
function csSceneAddActorDraft($qid,$live,$published,$entry){
    global $db;
    $pending=$published?csScenePublishedDraft($live):$live;
    $scene=csSceneMeta($pending);
    $rows=csEncounters($qid);
    if($published)csSceneRevisionRows($rows,$pending);
    else foreach($rows as $r)if($r['guid']!==null)throw new Exception('Draft scene contains a published placement.');
    if(count($rows)>=CS_SCENE_MAX_ACTORS)throw new Exception('This scene already has eight actors.');
    $actors=csSceneActors(csScenePendingRows($rows,$pending));
    $scene=csSceneNormalize($scene,$actors);
    // Lock the template before checking reservations; concurrent placers and
    // the creature editor use the same template lock.
    csSceneCheckActors($qid,[['entry'=>$entry]],$pending);
    if(q("SELECT 1 FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? LIMIT 1 FOR UPDATE",[$entry])->fetchColumn())throw new Exception('Creature is already assigned to a placement.');
    $anchor=$actors[$scene['leader']];$zone=num($_POST['zone']??0,1,65535);
    if($zone!==$anchor['zone'])throw new Exception('Place the new actor in the original scene zone.');
    $point=psPoint($zone,$_POST['u']??null,$_POST['v']??null);
    $pos=csSceneTerrainPoint($zone,$anchor['map'],(float)$point['x'],(float)$point['y']);
    $facing=$_POST['scene_orientation']??'';
    $pos['orientation']=$facing===''?0.0:num($facing,0,359)*M_PI/180;
    $p=['entry'=>$entry,'quest'=>$qid,'map'=>$anchor['map'],'zone'=>$zone,'respawn'=>60]+$pos;
    q('INSERT INTO placement_drafts(payload) VALUES (?)',[json_encode($p,JSON_THROW_ON_ERROR)]);
    $pid=num($db->lastInsertId(),1,4294967295);
    if($published)$pending['_scene_added'][]=$pid;
    $rows=csEncounters($qid);
    if($published)csSceneRevisionRows($rows,$pending);
    $next=csSceneActors(csScenePendingRows($rows,$pending));
    $pending['_scene']=csSceneNormalize($scene,$next);
    csSceneAdvancedVerify($pending['_scene'],$next);
    if($published)csSceneStoreRevision($qid,$live,$pending);
    else q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($pending,JSON_THROW_ON_ERROR),$qid]);
}
function csSceneDiscardAdded($qid,$pending){
    if(!is_array($pending)||!isset($pending['_scene_added']))return;
    [, $added]=csSceneRevisionRows(csEncounters($qid),$pending);
    foreach($added as $r){
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        if((int)$p['quest']!==$qid)throw new Exception('Actor reservation belongs to another quest.');
        q('DELETE FROM placement_drafts WHERE id=? AND guid IS NULL',[(int)$r['id']]);
    }
}
function csScenePendingRows($rows,$pending){
    $moves=$pending['_scene_moves']??[];
    if(!is_array($moves))throw new Exception('Invalid pending scene placements.');
    foreach($rows as &$r){
        $id=(int)$r['id'];
        if(!isset($moves[$id]))continue;
        $move=$moves[$id];unset($moves[$id]);
        if(!is_array($move)||array_diff(array_keys($move),['x','y','z','area','orientation'])||!array_key_exists('area',$move))throw new Exception('Invalid pending coordinates.');
        foreach(['x','y','z'] as $k)if(!isset($move[$k])||!is_numeric($move[$k])||!is_finite((float)$move[$k]))throw new Exception('Invalid pending coordinates.');
        if(isset($move['orientation'])&&(!is_numeric($move['orientation'])||!is_finite((float)$move['orientation'])||$move['orientation']<0||$move['orientation']>=2*M_PI))throw new Exception('Invalid pending facing.');
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        $r['payload']=json_encode(array_replace($p,$move),JSON_THROW_ON_ERROR);
    }unset($r);
    if($moves)throw new Exception('Scene placement no longer exists.');
    return $rows;
}
function csSceneStorySave($qid,$live){
    $pending=csScenePublishedDraft($live);
    foreach(csSceneStoryFields() as $k){
        $v=$_POST[$k]??null;
        if(!is_string($v)||!preg_match('//u',$v)||strlen($v)>16000)throw new Exception('Invalid quest storyline field: '.$k);
        $pending[$k]=str_replace(["\r\n","\n"],'$B',$v);
    }
    if(trim($pending['LogTitle'])===''||trim($pending['LogDescription'])==='')throw new Exception('Enter both a quest title and objective summary.');
    csSceneStoreRevision($qid,$live,$pending);
}
function csSceneAssertTerrainZone($area,$zone){
    $refs=locationRefs();$area=(int)$area;$zone=(int)$zone;
    for($i=0;$i<16&&$area>0;$i++){
        if($area===$zone)return;
        $area=(int)($refs['parents'][$area]??0);
    }
    throw new Exception('Terrain is outside the published quest zone or could not be verified. Keep the scene in its original zone.');
}
function csSceneTerrainPoint($zone,$map,$x,$y){
    $m=psManifest()[$zone]??throw new Exception('Zone map unavailable.');
    if((int)$m['map_id']!==$map||!is_finite($x)||!is_finite($y)||$x<min($m['x1'],$m['x2'])||$x>max($m['x1'],$m['x2'])||$y<min($m['y1'],$m['y2'])||$y>max($m['y1'],$m['y2']))throw new Exception('Relocation leaves the published zone map.');
    $height=psHeight($map,$x,$y);csSceneAssertTerrainZone($height['terrain_area']??0,$zone);
    return ['x'=>$x,'y'=>$y,'z'=>(float)$height['height'],'area'=>(int)$height['terrain_area']];
}
function csSceneMoveDraft($qid,$live,$published=true){
    $pending=$published?csScenePublishedDraft($live):$live;$scene=csSceneMeta($pending);
    $rows=csEncounters($qid);if($published)csSceneRevisionRows($rows,$pending);
    else foreach($rows as $r)if($r['guid']!==null)throw new Exception('Draft scene contains a published placement.');
    $actors=csSceneActors(csScenePendingRows($rows,$pending));
    $scene=csSceneNormalize($scene,$actors);
    $anchor=$actors[$scene['leader']];$zone=num($_POST['zone']??0,1,65535);
    if($zone!==$anchor['zone'])throw new Exception('Published scenes must stay in their original zone.');
    $point=psPoint($zone,$_POST['u']??null,$_POST['v']??null);
    $target=$_POST['move_target']??'';
    if($target==='all'){$dx=$point['x']-$anchor['x'];$dy=$point['y']-$anchor['y'];$moveIds=array_keys($actors);}
    else{$pid=num($target,1,4294967295);if(!isset($actors[$pid]))throw new Exception('Select a scene participant.');$dx=$point['x']-$actors[$pid]['x'];$dy=$point['y']-$actors[$pid]['y'];$moveIds=[$pid];}
    $facing=$_POST['scene_orientation']??'';
    if($facing!==''&&$target==='all')throw new Exception('Select an individual participant to change its facing.');
    foreach($moveIds as $pid){
        $a=$actors[$pid];$pos=csSceneTerrainPoint($zone,$a['map'],$a['x']+$dx,$a['y']+$dy);
        if($facing!=='')$pos['orientation']=num($facing,0,359)*M_PI/180;
        $pending['_scene_moves'][$pid]=array_replace($pending['_scene_moves'][$pid]??[],$pos);
    }
    if(csSceneAdvanced($scene)&&in_array($scene['leader'],$moveIds,true)){
        foreach($scene['lines'] as &$l)foreach(['point','point2'] as $k)if(isset($l[$k]))$l[$k]=csSceneTerrainPoint($zone,$anchor['map'],$l[$k]['x']+$dx,$l[$k]['y']+$dy);unset($l);
        $pending['_scene']=$scene;
    }
    $pa=csSceneActors(csScenePendingRows($rows,$pending));
    $pending['_scene']=csSceneNormalize($scene,$pa);
    csSceneAdvancedVerify($pending['_scene'],$pa);
    if($published)csSceneStoreRevision($qid,$live,$pending);
    else{
        foreach(csScenePendingRows($rows,$pending) as $r)if(isset($pending['_scene_moves'][$r['id']]))
            q('UPDATE placement_drafts SET payload=? WHERE id=? AND guid IS NULL',[$r['payload'],(int)$r['id']]);
        unset($pending['_scene_moves']);
        q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($pending,JSON_THROW_ON_ERROR),$qid]);
    }
}
// Ownership checks compare the compiled original rows against the full relevant
// live scopes. A foreign row is a blocker, never something to delete.
function csSceneRowsEqual($expected,$actual){
    if(count($expected)!==count($actual))return false;
    if(!$expected)return true;
    $keys=array_keys($expected[0]);$coords=['target_x','target_y','target_z','target_o'];
    foreach($expected as $want){
        $found=false;
        foreach($actual as $i=>$row){
            foreach($keys as $k){
                if(!array_key_exists($k,$row))continue 2;
                if(in_array($k,$coords,true)){if(abs((float)$want[$k]-(float)$row[$k])>0.02)continue 2;}
                elseif((string)$want[$k] !== (string)$row[$k])continue 2;
            }
            unset($actual[$i]);$found=true;break;
        }
        if(!$found)return false;
    }
    return true;
}
function csSceneLiveScope($actors,$table){
    $entries=array_values(array_column($actors,'entry'));
    $guids=array_values(array_column($actors,'guid'));
    $marks=implode(',',array_fill(0,count($entries),'?'));
    $lists=[];$args=[];foreach($entries as $entry){$lists[]='entryorguid BETWEEN ? AND ?';$args[]=$entry*100;$args[]=$entry*100+99;}
    if($table==='smart_scripts')return ["(source_type=0 AND (entryorguid IN ($marks) OR entryorguid IN ($marks))) OR (source_type=9 AND (".implode(' OR ',$lists).'))',array_merge($entries,array_map(fn($g)=>-$g,$guids),$args)];
    if($table==='creature_text')return ["CreatureID IN ($marks)",$entries];
    $lists=[];foreach($entries as $entry)$lists[]='SourceEntry BETWEEN ? AND ?';
    return ["SourceTypeOrReferenceId=22 AND ((SourceId=0 AND (SourceEntry IN ($marks) OR SourceEntry IN ($marks))) OR (SourceId=9 AND (".implode(' OR ',$lists).')))',array_merge($entries,array_map(fn($g)=>-$g,$guids),$args)];
}
function csSceneValidateLive($qid,$old,$rows){
    csSceneWorldContract();$actors=csSceneActors($rows);$scene=csSceneNormalize(csSceneMeta($old),$actors);
    $compiled=csSceneCompile($qid,$scene,$actors);$phase=null;$spell=null;
    csSceneAdvancedQuestContract($old,$scene);
    if(csSceneAdvanced($scene))foreach($actors as $a){
        $entry=$a['entry'];$expected=csSceneTurnin($old)===$entry?[$qid]:[];
        $relations=array_map('intval',q('SELECT quest FROM acore_world.creature_questender WHERE id=? FOR UPDATE',[$entry])->fetchAll(PDO::FETCH_COLUMN));
        if($relations!==$expected||q('SELECT 1 FROM acore_world.creature_queststarter WHERE id=? LIMIT 1',[$entry])->fetchColumn()||q('SELECT 1 FROM acore_world.creature_template_addon WHERE entry=? LIMIT 1',[$entry])->fetchColumn())throw new Exception('Scene actor quest relation or template addon changed outside Studio.');
    }
    foreach($rows as $r){
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);$a=$actors[(int)$r['id']];
        if(!$a['guid']||(int)$p['quest']!==$qid||!managedCreature($a['entry'])||wbOwned($a['entry']))throw new Exception('Scene actor ownership changed.');
        $t=q('SELECT * FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$a['entry']])->fetch(PDO::FETCH_ASSOC);
        if(!$t||$t['AIName']!=='SmartAI'||!empty($t['ScriptName'])||(int)$t['faction']!==35||((int)$t['unit_flags']&770)!==770||(int)$t['MovementType']!==0||(int)$t['npcflag']!==(csSceneTurnin($old)===$a['entry']?2:0)||(int)$t['rank']===3||!empty($t['lootid'])||!empty($t['pickpocketloot'])||!empty($t['skinloot'])||!empty($t['mingold'])||!empty($t['maxgold'])||revRead('creature',$a['entry']))throw new Exception('Live actor template differs from managed scene.');
        $live=q('SELECT * FROM acore_world.creature WHERE id=? FOR UPDATE',[$a['entry']])->fetchAll(PDO::FETCH_ASSOC);
        if(count($live)!==1||(int)$live[0]['guid']!==$a['guid']||(int)$live[0]['map']!==$a['map']||(int)$live[0]['phaseMask']!==(int)$p['phase'])throw new Exception('Live scene GUID or phase changed.');
        foreach(['x','y','z'] as $k)if(abs((float)$live[0]['position_'.$k]-$a[$k])>0.02)throw new Exception('Live scene coordinates differ from saved Studio placements. Synchronize before editing.');
        if(abs((float)$live[0]['orientation']-(float)$p['orientation'])>0.02)throw new Exception('Live scene facing differs from saved coordinates.');
        if($phase!==null&&$phase!==(int)$p['phase']||$spell!==null&&$spell!==(int)$p['spell'])throw new Exception('Scene phase assignments disagree.');
        $phase=(int)$p['phase'];$spell=(int)$p['spell'];
    }
    $phaseRow=q('SELECT EffectAura_1,EffectMiscValue_1 FROM acore_world.spell_dbc WHERE ID=? FOR UPDATE',[$spell])->fetch(PDO::FETCH_ASSOC);
    if(!$phaseRow||(int)$phaseRow['EffectAura_1']!==261||(int)$phaseRow['EffectMiscValue_1']!==($phase|1))throw new Exception('Published phase spell differs.');
    $area=q('SELECT * FROM acore_world.spell_area WHERE spell=? FOR UPDATE',[$spell])->fetchAll(PDO::FETCH_ASSOC);
    if(count($area)!==1||(int)$area[0]['area']!==$actors[$scene['leader']]['zone']||(int)$area[0]['quest_start']!==$qid||(int)$area[0]['quest_end']!==$qid||(int)$area[0]['autocast']!==1||(int)$area[0]['quest_start_status']!==10||(int)$area[0]['quest_end_status']!==10||(int)$area[0]['aura_spell']!==0||(int)$area[0]['racemask']!==0||(int)$area[0]['gender']!==2)throw new Exception('Published quest phase binding changed.');
    $snapshot=[];
    foreach(['smart_scripts'=>'scripts','creature_text'=>'texts','conditions'=>'conditions'] as $table=>$key){
        [$where,$args]=csSceneLiveScope($actors,$table);
        $actual=q("SELECT * FROM acore_world.`$table` WHERE $where FOR UPDATE",$args)->fetchAll(PDO::FETCH_ASSOC);
        if(!csSceneRowsEqual($compiled[$key],$actual))throw new Exception("Managed scene $table differs from published data; no rows changed.");
        $snapshot[$table]=$actual;
    }
    return [$actors,$compiled,$snapshot];
}
function csScenePublishRevision($qid,$old,$pending){
    if(($_POST['offline']??'')!=='1'||($_POST['progress_ack']??'')!=='1')throw new Exception('Stop the managed worldserver, back up both databases and acknowledge active quest progress.');
    $allRows=csEncounters($qid);
    [$rows,$added]=csSceneRevisionRows($allRows,$pending);
    [$actors,$previous,$snapshot]=csSceneValidateLive($qid,$old,$rows);
    $newRows=csScenePendingRows($allRows,$pending);$baseActors=csSceneActors($allRows);
    $newActors=csSceneActors($newRows);
    csSceneValidateRevisionQuest($qid,$old,$pending,$newActors);
    foreach($pending['_scene_moves']??[] as $pid=>$p){
        $a=$baseActors[$pid];
        // Facing-only revisions retain the original verified/scouted elevation.
        $oldPlacement=null;foreach($rows as $r)if((int)$r['id']===(int)$pid){$oldPlacement=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);break;}
        if($oldPlacement&&abs($a['x']-(float)$p['x'])<0.000001&&abs($a['y']-(float)$p['y'])<0.000001&&abs($a['z']-(float)$p['z'])<0.000001&&(int)($oldPlacement['area']??0)===(int)$p['area'])continue;
        $verified=csSceneTerrainPoint($a['zone'],$a['map'],(float)$p['x'],(float)$p['y']);
        if(abs($verified['z']-(float)$p['z'])>0.05||$verified['area']!==(int)$p['area'])throw new Exception('Terrain has changed. Resave the placement draft.');
    }
    $newScene=csSceneNormalize(csSceneMeta($pending),$newActors);
    csSceneAdvancedQuestContract($pending,$newScene);
    csSceneAdvancedVerify($newScene,$newActors);
    if(csSceneAdvanced($newScene))csSceneAdvancedWorldContract();
    $addedActors=[];$addedTemplates=[];
    foreach($added as $r){
        $pid=(int)$r['id'];$a=$newActors[$pid];
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        if((int)$p['quest']!==$qid)throw new Exception('New actor reservation belongs to another quest.');
        $pos=csSceneTerrainPoint($a['zone'],$a['map'],$a['x'],$a['y']);
        $newPayload=null;foreach($newRows as $nr)if((int)$nr['id']===$pid){$newPayload=json_decode($nr['payload'],true,512,JSON_THROW_ON_ERROR);break;}
        if(!$newPayload||abs($pos['z']-$a['z'])>0.05||$pos['area']!==(int)$newPayload['area'])throw new Exception('New actor terrain has changed. Resave its placement.');
        $addedActors[$pid]=$a;
    }
    if($addedActors){
        csSceneCheckActors($qid,$addedActors,$pending);
        foreach($addedActors as $pid=>$a){
            $owned=q("SELECT id FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? FOR UPDATE",[$a['entry']])->fetchAll(PDO::FETCH_COLUMN);
            if(array_map('intval',$owned)!==[$pid])throw new Exception('New actor has another managed placement.');
            $t=q('SELECT * FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$a['entry']])->fetch(PDO::FETCH_ASSOC);
            if(!$t)throw new Exception('New actor template missing.');
            $addedTemplates[$a['entry']]=$t;
        }
    }
    $compiled=$added?null:csSceneCompile($qid,$newScene,$newActors);
    // Lock and compare the complete original Studio-managed world quest before
    // touching it. A revision never silently adopts externally edited rows.
    $before=rows($qid,$old);$pending['_scene']=$newScene;$after=rows($qid,$pending);$questSnapshot=[];
    foreach($before as $table=>$expected){
        $col=str_starts_with($table,'creature_quest')?'quest':'ID';
        $actual=q("SELECT * FROM acore_world.`$table` WHERE `$col`=? FOR UPDATE",[$qid])->fetchAll(PDO::FETCH_ASSOC);
        if(!csSceneRowsEqual([$expected],$actual))throw new Exception("Live quest differs from published Studio data: $table.");
        if(!isset($after[$table])||array_diff_key($after[$table],$expected)||array_diff_key($expected,$after[$table]))
            throw new Exception("Quest schema or ownership fields changed: $table. Keep the published schema intact.");
        $questSnapshot[$table]=$actual;
    }
    // Verify NPC flags/explicit authorization while locks are held, before writing.
    $npcFlags=npcChanges([$qid=>$pending]);
    q('INSERT INTO audit(message) VALUES (?)',['Revised quest scene '.$qid.': '.json_encode(['previous'=>$old,'world'=>$questSnapshot,'placements'=>$rows,'scripts'=>$snapshot],JSON_THROW_ON_ERROR)]);
    foreach($npcFlags as $npc=>$flag){
        q('UPDATE acore_world.creature_template SET npcflag=npcflag | 2 WHERE entry=?',[$npc]);
        q('INSERT INTO audit(message) VALUES (?)',["NPC $npc quest giver flag enabled; original npcflag=$flag"]);
    }
    if($added){
        global $db;
        $phaseSource=json_decode($rows[0]['payload'],true,512,JSON_THROW_ON_ERROR);
        $addedIds=[];$publishedActors=[];
        foreach($newRows as &$r){
            $pid=(int)$r['id'];if(!isset($addedActors[$pid]))continue;
            $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
            $p['phase']=(int)$phaseSource['phase'];$p['spell']=(int)$phaseSource['spell'];
            // Reuse the validated quest phase; allocate only a new spawn GUID.
            q('INSERT INTO acore_world.creature (id,map,zoneId,areaId,spawnMask,phaseMask,position_x,position_y,position_z,orientation,spawntimesecs,Comment) VALUES (?,?,?,?,1,?,?,?,?,?,?,?)',
              [$p['entry'],$p['map'],$p['zone'],$p['area'],$p['phase'],$p['x'],$p['y'],$p['z'],$p['orientation'],$p['respawn'],'Content Studio placement '.$pid]);
            $guid=num($db->lastInsertId(),1,4294967295);
            $r['guid']=$guid;$r['payload']=json_encode($p,JSON_THROW_ON_ERROR);
            q('UPDATE placement_drafts SET guid=?,payload=? WHERE id=? AND guid IS NULL',[$guid,$r['payload'],$pid]);
            q("UPDATE acore_world.creature_template SET AIName='SmartAI', faction=35, unit_flags=unit_flags | 770, MovementType=0 WHERE entry=?",[$p['entry']]);
            $addedIds[]=$pid;$publishedActors[$pid]=array_replace($addedActors[$pid],['guid'=>$guid]);
        }unset($r);
        $newActors=csSceneActors($newRows);
        $compiled=csSceneCompile($qid,$newScene,$newActors);
        // Keep original publication immutable; append the precise new ownership snapshot.
        q('INSERT INTO audit(message) VALUES (?)',['Added quest scene actors '.$qid.': '.json_encode(['actors'=>$publishedActors,'previous_templates'=>$addedTemplates],JSON_THROW_ON_ERROR)]);
        $pending['_scene_added_published']=array_merge($old['_scene_added_published']??[],$addedIds);
    }
    if($compiled!=$previous){
        // These scopes were locked and compared above. Preserve unassociated table rows.
        foreach(['conditions'=>'conditions','smart_scripts'=>'scripts','creature_text'=>'texts'] as $table=>$key){
            [$where,$args]=csSceneLiveScope($actors,$table);q("DELETE FROM acore_world.`$table` WHERE $where",$args);
        }
        foreach(['smart_scripts'=>'scripts','creature_text'=>'texts','conditions'=>'conditions'] as $table=>$key)
            foreach($compiled[$key] as $r)q(insertSql($table,$r),array_values($r));
    }
    foreach($newRows as $r){
        $pid=(int)$r['id'];if(isset($addedActors[$pid])||!isset($pending['_scene_moves'][$pid]))continue;
        $a=$newActors[$pid];$p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        q('UPDATE acore_world.creature SET position_x=?,position_y=?,position_z=?,zoneId=?,areaId=?,orientation=? WHERE guid=? AND id=?',[$a['x'],$a['y'],$a['z'],$a['zone'],$p['area'],$p['orientation'],$a['guid'],$a['entry']]);
        q('UPDATE placement_drafts SET payload=? WHERE id=? AND guid=?',[$r['payload'],$pid,$a['guid']]);
    }
    // The scene-owned AreaDescription and event flag were derived by rows().
    // Change only differences to normal quest fields; retain the same primary ID.
    foreach($after as $table=>$values){
        $expected=$before[$table];
        if(str_starts_with($table,'creature_quest')){
            if((int)$values['id']!==(int)$expected['id'])
                q("UPDATE acore_world.`$table` SET id=? WHERE quest=? AND id=?",[$values['id'],$qid,$expected['id']]);
            continue;
        }
        unset($values['ID'],$values['QuestType'],$values['VerifiedBuild']);
        $changed=array_filter($values,fn($value,$key)=>(string)$value!==(string)$expected[$key],ARRAY_FILTER_USE_BOTH);
        if($changed){
            $set=implode(',',array_map(fn($key)=>'`'.$key.'`=?',array_keys($changed)));
            q("UPDATE acore_world.`$table` SET $set WHERE ID=?",array_merge(array_values($changed),[$qid]));
        }
    }
    unset($pending['_scene_moves'],$pending['_scene_added'],$pending['_pending_revision']);$pending['_scene']=$newScene;
    q('UPDATE drafts SET payload=? WHERE id=?',[json_encode($pending,JSON_THROW_ON_ERROR),$qid]);
}

// Scene deletion is deliberately two-phase: verify ownership and prepare a
// complete audit snapshot before making any changes. Caller holds the quest
// transaction and writes the deletion snapshot before applying the plan.
function csSceneRestoreFields($entry,$original,$live,$turnin){
    if((int)($original['entry']??0)!==$entry||(int)($live['entry']??0)!==$entry)
        throw new Exception('Original scene actor snapshot is missing or mismatched.');
    $fields=['AIName','faction','unit_flags','MovementType','npcflag'];
    foreach($fields as $k)if(!array_key_exists($k,$original)||!array_key_exists($k,$live))
        throw new Exception('Incomplete original actor template snapshot.');
    if($original['AIName']!==''||(int)$original['npcflag']!==0||!empty($original['ScriptName']))
        throw new Exception('Original actor snapshot was not scene-ready.');
    $expected=['AIName'=>'SmartAI','faction'=>35,'unit_flags'=>(int)$original['unit_flags']|770,'MovementType'=>0,'npcflag'=>$turnin?2:0];
    foreach($expected as $k=>$value)if((string)$live[$k]!== (string)$value)
        throw new Exception('Scene actor template ownership fields changed: '.$entry.'.');
    return array_intersect_key($original,array_fill_keys($fields,true));
}
function csSceneRetiredPhase($qid,$spell,$phase,$row){
    if($spell<=110000||$spell>110999||$phase<65536||$phase>1073741824||($phase&($phase-1))!==0||
       (int)($row['ID']??0)!==$spell||($row['Name_Lang_enUS']??'')!=='Content Studio quest '.$qid||
       (int)($row['EffectAura_1']??0)!==261||(int)($row['EffectMiscValue_1']??0)!==($phase|1))
        throw new Exception('Phase spell ownership cannot be established. No scene rows changed.');
    // Keep the original spell row and mask allocated: offline characters can
    // retain old aura records, and Studio has no character database access.
    return $row;
}
function csSceneMergeActorSnapshots($original,$expected,$snapshots){
    if(!is_array($expected)||!array_is_list($expected)||count($expected)>CS_SCENE_MAX_ACTORS)throw new Exception('Invalid published actor addition history.');
    $remaining=[];foreach($expected as $pid){
        $pid=num($pid,1,4294967295);
        if(isset($remaining[$pid]))throw new Exception('Duplicate published actor history.');
        $remaining[$pid]=true;
    }
    foreach($snapshots as $snapshot){
        $templates=$snapshot['previous_templates']??[];$actors=$snapshot['actors']??[];
        if(!is_array($templates)||!is_array($actors)||count($templates)!==count($actors)||!$actors)throw new Exception('Invalid added actor audit snapshot.');
        foreach($actors as $pid=>$a){
            $entry=num($a['entry']??0,900000,999999);
            if(!isset($remaining[$pid])||isset($original['actors'][$pid])||isset($original['previous_templates'][$entry])||!isset($templates[$entry]))throw new Exception('Added actor audit does not match the published scene.');
            unset($remaining[$pid]);$original['actors'][$pid]=$a;$original['previous_templates'][$entry]=$templates[$entry];
        }
    }
    if($remaining)throw new Exception('Missing added actor audit snapshot.');
    return $original;
}
function csSceneDeletionPlan($qid,$status,$old,$rows){
    if(!csSceneMeta($old)||!$rows)throw new Exception('Scene placements or metadata are missing. Review quest ownership.');
    $actors=csSceneActors($rows);
    $plan=['published'=>$status==='published','placements'=>$rows,'actors'=>$actors];
    if($status==='draft'){
        foreach($actors as $a)if($a['guid'])throw new Exception('Draft scene has a live GUID; manual review required.');
        return $plan;
    }
    if($status!=='published'||($_POST['offline']??'')!=='1'||($_POST['progress_ack']??'')!=='1')
        throw new Exception('Stop worldserver, back up both databases, and acknowledge active player progress before removing a published scene.');
    if(isset($old['_pending_revision']))throw new Exception('Publish or discard pending quest changes before deleting the scene.');
    [$actors,$compiled,$snapshot]=csSceneValidateLive($qid,$old,$rows);
    // Same full quest ownership comparison used by published revisions.
    foreach(rows($qid,$old) as $table=>$expected){
        $col=str_starts_with($table,'creature_quest')?'quest':'ID';
        $actual=q("SELECT * FROM acore_world.`$table` WHERE `$col`=? FOR UPDATE",[$qid])->fetchAll(PDO::FETCH_ASSOC);
        if(!csSceneRowsEqual([$expected],$actual))throw new Exception('Live quest differs from published Studio data: '.$table.'.');
    }
    $prefix='Published quest scene '.$qid.': ';
    $orig=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 2',[$prefix.'%'])->fetchAll(PDO::FETCH_COLUMN);
    if(count($orig)!==1)throw new Exception('A unique original scene publication snapshot is required; no scene rows changed.');
    $original=json_decode(substr($orig[0],strlen($prefix)),true,512,JSON_THROW_ON_ERROR);
    if(!empty($old['_scene_added_published'])){
        $prefix='Added quest scene actors '.$qid.': ';
        $snapshots=[];foreach(q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id',[$prefix.'%'])->fetchAll(PDO::FETCH_COLUMN) as $message)
            $snapshots[]=json_decode(substr($message,strlen($prefix)),true,512,JSON_THROW_ON_ERROR);
        $original=csSceneMergeActorSnapshots($original,$old['_scene_added_published'],$snapshots);
    }
    if(count($original['actors']??[])!==count($actors)||count($original['previous_templates']??[])!==count($actors))
        throw new Exception('Original scene actor list differs; manual review required.');
    $plan['generated']=$snapshot;$plan['original_publication']=$original;$plan['templates']=[];$plan['restore']=[];$plan['spawns']=[];
    foreach($actors as $pid=>$a){
        $entry=$a['entry'];$guid=$a['guid'];$oa=$original['actors'][$pid]??[];
        if((int)($oa['entry']??0)!==$entry||(int)($oa['guid']??0)!==$guid)
            throw new Exception('Original scene actor entry or GUID differs.');
        // A saved (including pending) or live reference from any other quest
        // prevents release. Never detach anything shared with another scene.
        foreach(creatureQuestRefs($entry) as $ref)
            if($ref!=='Studio quest '.$qid&&$ref!=='World quest '.$qid)
                throw new Exception('Actor '.$entry.' has another quest dependency: '.$ref.'.');
        $owned=q("SELECT id FROM placement_drafts WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.entry')) AS UNSIGNED)=? FOR UPDATE",[$entry])->fetchAll(PDO::FETCH_COLUMN);
        if(array_map('intval',$owned)!==[$pid])throw new Exception('Actor '.$entry.' has other managed placements.');
        $live=q('SELECT * FROM acore_world.creature_template WHERE entry=? FOR UPDATE',[$entry])->fetch(PDO::FETCH_ASSOC);
        $plan['templates'][$entry]=$live;
        $plan['restore'][$entry]=csSceneRestoreFields($entry,$original['previous_templates'][$entry]??[],$live?:[],csSceneTurnin($old)===$entry);
        $spawn=q('SELECT * FROM acore_world.creature WHERE guid=? AND id=? FOR UPDATE',[$guid,$entry])->fetch(PDO::FETCH_ASSOC);
        if(!$spawn||($spawn['Comment']??'')!=='Content Studio placement '.$pid)throw new Exception('Scene spawn ownership marker differs.');
        $plan['spawns'][$guid]=$spawn;
        foreach(['creature_addon'=>'guid','creature_multispawn'=>'spawnId','creature_formations'=>'leaderGUID','creature_movement_override'=>'SpawnId','game_event_creature'=>'guid','pool_creature'=>'guid','spawn_group'=>'spawnId'] as $table=>$col)
            if(q("SELECT 1 FROM acore_world.`$table` WHERE `$col`=? LIMIT 1",[$guid])->fetchColumn())
                throw new Exception('Scene spawn has a dependency in '.$table.'.');
        if(q('SELECT 1 FROM acore_world.creature_formations WHERE memberGUID=? LIMIT 1',[$guid])->fetchColumn()||
           q('SELECT 1 FROM acore_world.smart_scripts WHERE entryorguid=? LIMIT 1',[-$guid])->fetchColumn())
            throw new Exception('Scene spawn has a formation or external GUID script.');
    }
    $first=json_decode($rows[0]['payload'],true,512,JSON_THROW_ON_ERROR);$spell=(int)($first['spell']??0);$phase=(int)($first['phase']??0);
    $row=q('SELECT * FROM acore_world.spell_dbc WHERE ID=? FOR UPDATE',[$spell])->fetch(PDO::FETCH_ASSOC);
    $plan['retired_phase_spell']=csSceneRetiredPhase($qid,$spell,$phase,$row?:[]);
    $plan['spell_area']=q('SELECT * FROM acore_world.spell_area WHERE spell=? FOR UPDATE',[$spell])->fetchAll(PDO::FETCH_ASSOC);
    if(q('SELECT 1 FROM acore_world.spell_area WHERE (quest_start=? OR quest_end=?) AND spell<>? LIMIT 1',[$qid,$qid,$spell])->fetchColumn())
        throw new Exception('Quest has an additional phase binding; manual review required.');
    return $plan;
}
function csSceneApplyDeletion($qid,$plan){
    if($plan['published']){
        // These exact live scopes were compared and locked by the preflight.
        foreach(['conditions','smart_scripts','creature_text'] as $table){
            [$where,$args]=csSceneLiveScope($plan['actors'],$table);
            q("DELETE FROM acore_world.`$table` WHERE $where",$args);
        }
        foreach($plan['actors'] as $a){
            $entry=$a['entry'];$guid=$a['guid'];
            q('DELETE FROM acore_world.creature WHERE guid=? AND id=?',[$guid,$entry]);
            $f=$plan['restore'][$entry];
            q('UPDATE acore_world.creature_template SET AIName=?,faction=?,unit_flags=?,MovementType=?,npcflag=? WHERE entry=?',
              [$f['AIName'],$f['faction'],$f['unit_flags'],$f['MovementType'],$f['npcflag'],$entry]);
        }
        $spell=(int)$plan['retired_phase_spell']['ID'];
        q('DELETE FROM acore_world.spell_area WHERE spell=? AND quest_start=? AND quest_end=?',[$spell,$qid,$qid]);
        // Intentionally no DELETE or UPDATE on spell_dbc: reserve the retired
        // phase bit until an administrator can independently verify old auras.
    }
    foreach($plan['placements'] as $r)q('DELETE FROM placement_drafts WHERE id=?',[(int)$r['id']]);
}

function csSceneView($qid,$rows,$scene,$published=false,$zones=[]){
    if(!$qid)return;
    $actors=[];foreach($rows as $r){$p=json_decode($r['payload'],true);$actors[(int)$r['id']]=['name'=>(string)q('SELECT name FROM acore_world.creature_template WHERE entry=?',[$p['entry']])->fetchColumn(),'entry'=>(int)$p['entry'],'x'=>$p['x'],'y'=>$p['y'],'z'=>$p['z'],'map'=>$p['map'],'zone'=>$p['zone']];}
    global $error;$saved=(bool)$scene;$savedAdvanced=csSceneAdvanced($scene);
    $mountCatalog=[];$mountError='';
    if($actors&&(!$published||$savedAdvanced)){try{$mountCatalog=csSceneMountCatalog();}catch(Throwable $e){$mountError=$e->getMessage();}}
    if(($_SERVER['REQUEST_METHOD']??'')==='POST'&&($_POST['action']??'')==='scene_save'&&(int)($_POST['context_quest']??0)===$qid){
        $attempt=[];foreach(['scene_name'=>'name','scene_objective'=>'objective','leader'=>'leader','radius'=>'radius','completion_radius'=>'completion_radius'] as $key=>$field)if(is_scalar($_POST[$key]??null))$attempt[$field]=substr((string)$_POST[$key],0,240);
        $attempt['version']=($_POST['scene_mode']??'basic')==='advanced'?3:1;$attempt['mode']=$attempt['version']===3?'advanced':'basic';
        $attempt['turnin']=($_POST['scene_turnin']??'')==='1'?(int)($attempt['leader']??0):0;
        $attempt['initial_hidden']=[];foreach($actors as $pid=>$a)if(($_POST['initial_hidden'][$pid]??'')==='1')$attempt['initial_hidden'][$pid]=1;
        $attempt['mounts']=[];foreach($actors as $pid=>$a)$attempt['mounts'][$pid]=['display'=>(int)($_POST['mount_display'][$pid]??0),'initial'=>(int)($_POST['mount_initial'][$pid]??0)];
        $lines=[];foreach(array_slice(is_array($_POST['dialogue']??null)?$_POST['dialogue']:[],0,CS_SCENE_MAX_LINES,true) as $i=>$v){
            if(!is_string($v))continue;
            $lines[]=['speaker'=>(int)($_POST['speaker'][$i]??0),'delay'=>(int)($_POST['delay'][$i]??0),'channel'=>is_string($_POST['channel'][$i]??null)?$_POST['channel'][$i]:'say','text'=>substr($v,0,240),'kind'=>is_string($_POST['kind'][$i]??null)?$_POST['kind'][$i]:'talk','emote'=>(int)($_POST['gesture'][$i]??0),'destination'=>(int)($_POST['destination'][$i]??0),'partner'=>(int)($_POST['partner'][$i]??0),'point'=>['x'=>is_scalar($_POST['route_x'][$i]??null)?$_POST['route_x'][$i]:'','y'=>is_scalar($_POST['route_y'][$i]??null)?$_POST['route_y'][$i]:''],'point2'=>['x'=>is_scalar($_POST['route_x2'][$i]??null)?$_POST['route_x2'][$i]:'','y'=>is_scalar($_POST['route_y2'][$i]??null)?$_POST['route_y2'][$i]:'']];
        }
        if($lines)$attempt['lines']=$lines;
        $scene=array_replace($scene??[],$attempt);
    }
    $leader=(int)($scene['leader']??array_key_first($actors));$advanced=csSceneAdvanced($scene); ?>
    <section class="panel scene-builder" id="scene-builder" data-placement-shared="scene">
      <div class="top"><div><h2 class="cs-section-title" data-art="scene" id="placement-scene-heading">Quest Scene Director</h2><p class="muted" id="placement-scene-subheading">Conversation, mounted actors, route choreography and quest completion</p></div><?= $saved?'<span class="pill">Scene saved</span>':'' ?></div>
      <?php if(!empty($error)&&($_POST['action']??'')==='scene_save'&&(int)($_POST['context_quest']??0)===$qid):?><p role="alert" class="error"><?=h($error)?> · Your entered timeline is retained below. Correct the problem and save again.</p><?php endif;?>
      <?php $seed=q('SELECT 1 FROM acore_world.spell_dbc WHERE ID=110000 AND EffectAura_1=261 AND EffectMiscValue_1=65537')->fetchColumn();if(!$seed):?><p class="guide" role="status"><strong>Publishing prerequisite missing:</strong> this realm does not have the validated phase spell 110000. Publishing will safely provision the tested seed if absent after checking the installed DBC and realm. An incompatible existing row is never replaced.</p><?php endif;?>
      <?php if(!$actors):?>
        <div id="placement-pane-director" data-placement-pane="director" role="tabpanel" aria-labelledby="placement-tab-director"><p class="guide">Add one or more dedicated custom creature placements in Location &amp; Actors, then return here.</p><button type="button" data-placement-open="location">Go to Location &amp; Actors</button></div>
        <div id="placement-pane-routes" data-placement-pane="routes" role="tabpanel" aria-labelledby="placement-tab-routes"><h3 class="cs-section-title" data-art="patrol">Route Planner</h3><p>Place actors and add an Advanced Scripted Scene movement step first.</p><button type="button" data-placement-open="location">Go to Location &amp; Actors</button></div>
      <?php else:?>
        <form method="post" id="scene-form" data-max-steps="<?=h(CS_SCENE_MAX_LINES)?>">
          <?php token();?><input type="hidden" name="context_quest" value="<?=h($qid)?>"><input type="hidden" name="placement_tab" id="scene-placement-tab" value="director">
          <div id="placement-pane-director" data-placement-pane="director" role="tabpanel" aria-labelledby="placement-tab-director">
          <p>Place dedicated actors in Location &amp; Actors, then select a stationary scene controller and design the timeline. No combat or fake kill objective is needed.</p>
          <div class="grid">
            <label>Scene mode<select id="scene-mode" name="scene_mode" <?=$published?'disabled':''?>><option value="basic" <?=$advanced?'':'selected'?>>Witness Conversation</option><option value="advanced" <?=$advanced?'selected':''?>>Advanced Scripted Scene — mounted actors &amp; routes</option></select></label>
            <?php if($published):?><input type="hidden" name="scene_mode" value="<?=$advanced?'advanced':'basic'?>"><?php endif;?>
            <label>Scene name<input name="scene_name" maxlength="100" required value="<?=h($scene['name']??'')?>"></label>
            <label>Quest objective text<input name="scene_objective" maxlength="200" required value="<?=h($scene['objective']??'Overhear the conversation')?>"></label>
            <label>Scene controller (stationary)<select name="leader" id="scene-leader" required><?php foreach($actors as $pid=>$a):?><option value="<?=h($pid)?>" <?=$pid===$leader?'selected':''?>><?=h($a['name'].' — '.$a['entry'])?></option><?php endforeach;?></select></label>
            <label>Activation radius (yards)<input name="radius" id="scene-radius" type="number" min="5" max="30" value="<?=h($scene['radius']??15)?>" required></label><label>Completion radius (yards)<input name="completion_radius" type="number" min="5" max="30" value="<?=h($scene['completion_radius']??($saved?($scene['radius']??25):25))?>" required></label>
          </div>
          <p class="muted">Recommended: start at 15 yards and finish at 25. Speech bubble visibility varies by client and chat range; distant players may miss bubbles.</p><div class="guide"><strong>Participants</strong><ul class="scene-actors"><?php foreach($actors as $pid=>$a):?><li data-scene-actor="<?=h($pid)?>" data-zone="<?=h($a['zone'])?>"><?=h($a['name'])?> <span class="muted">#<?=h($a['entry'])?></span> <span data-actor-role></span></li><?php endforeach;?></ul>
          <p class="muted" data-mode="basic">Actors must be unique, within 12 yards of the controller, in the same zone.</p>
          <p class="muted" data-mode="advanced">Actors may start up to 100 yards from the controller, in the same zone. Place the mounted messenger away from the meeting. All actors become friendly, non-combat participants at publish time.</p></div>
          <div class="guide" data-mode="advanced">
            <h3 class="cs-section-title" data-art="creature">Actor setup &amp; quest turn-in</h3>
            <p>Set mounts and initial visibility per participant. The stationary controller can remain after the others leave and serve as the quest turn-in NPC. The quest marker follows each player's quest progress; it may appear gray before the scene ends.</p>
            <label><input type="checkbox" name="scene_turnin" value="1" <?=!empty($scene['turnin'])?'checked':''?> <?=$published?'disabled':''?>> Use the controller as this quest’s turn-in NPC</label>
            <?php if($published&&!empty($scene['turnin'])):?><input type="hidden" name="scene_turnin" value="1"><?php endif;?>
            <p class="muted">Selecting this option updates the quest’s Turn-in NPC. Set the double-agent reveal in Quest Studio → Storyline → Reward dialogue, and the sealed note in Rewards.</p>
            <?php if($mountError):?><p role="status" class="error">Mount options unavailable: <?=h($mountError)?>. Verify installed realm DBC files. Ordinary conversations remain available.</p><?php endif;?>
            <div class="scene-mounts">
            <?php foreach($actors as $pid=>$a):$selected=(int)($scene['mounts'][$pid]['display']??0); ?>
              <div class="scene-mount" data-mount-actor="<?=h($pid)?>">
                <strong><?=h($a['name'])?> <span class="muted">#<?=h($a['entry'])?></span></strong>
                <p class="muted">Home X <?=h(round((float)$a['x'],3))?> · Y <?=h(round((float)$a['y'],3))?></p>
                <label>Mount appearance<select name="mount_display[<?=h($pid)?>]" data-mount-select><option value="0">None / on foot</option><?php foreach($mountCatalog as $id=>$m):?><option value="<?=h($id)?>" <?=$id===$selected?'selected':''?>><?=h($m['name'].' — Display '.$id)?></option><?php endforeach;if($selected&&!isset($mountCatalog[$selected])):?><option value="<?=h($selected)?>" selected>Unavailable display <?=h($selected)?></option><?php endif;?></select></label>
                <label><input type="checkbox" name="mount_initial[<?=h($pid)?>]" value="1" <?=!empty($scene['mounts'][$pid]['initial'])?'checked':''?>> Starts mounted</label>
                <label><input type="checkbox" name="initial_hidden[<?=h($pid)?>]" value="1" data-initial-hidden="<?=h($pid)?>" <?=!empty($scene['initial_hidden'][$pid])?'checked':''?>> Starts hidden until revealed</label>
                <a class="cs-action cs-action-secondary" data-mount-preview href="#" target="_blank" rel="noopener" hidden>Inspect mount appearance in discovery browser ↗</a>
              </div>
            <?php endforeach;?>
            </div>
            <p class="muted">A hidden actor stays invisible at home until a Reveal actor step. Reveal before movement or dialogue; Hide actor can remove a visible participant later. The controller always remains visible. Initially hidden actors are hidden again after completion or timeout.</p>
          </div>
          <h3 class="cs-section-title" data-art="scene">Scene timeline</h3>
          <p class="muted" data-mode="basic">Delay is measured from the previous step. Movement uses an actor’s saved home; allow at least six seconds after each move. Actors return home before credit. This is timed movement, not an arrival check.</p>
          <p class="muted" data-mode="advanced">Use world X/Y from .gps, a selected point in Location &amp; Actors, or the Route Planner. Z is calculated from the installed terrain. Each route leg is 2–40 yards; add intermediate route steps on dry, open terrain. The next step waits for the core's point-arrival event. Paired riders must both arrive. Depart actions hide the riders at the end of their route.</p>
          <div id="scene-lines" data-initial-empty="<?=isset($scene['lines'])?'0':'1'?>">
          <?php foreach($scene['lines']??[['speaker'=>$leader,'delay'=>0,'channel'=>'say','text'=>'']] as $line):?>
            <div class="scene-line">
              <div class="scene-line-head"><strong data-line-label></strong><span data-line-time></span><div class="scene-line-actions"><button type="button" data-move="-1" title="Move up">↑</button><button type="button" data-move="1" title="Move down">↓</button><button type="button" data-remove>Remove</button></div></div>
              <div class="grid">
                <label>Actor<select name="speaker[]" required><?php foreach($actors as $pid=>$a):?><option value="<?=h($pid)?>" <?=$pid===$line['speaker']?'selected':''?>><?=h($a['name'].' — '.$a['entry'])?></option><?php endforeach;?></select></label>
                <label>Delay (seconds)<input name="delay[]" type="number" min="0" max="30" value="<?=h($line['delay'])?>" required></label>
                <label>Action<select name="kind[]"><?php foreach(['talk'=>'Speak','gesture'=>'Gesture / animation','wait'=>'Wait','move'=>'Move to actor home','face'=>'Controller faces actor','mount'=>'Mount','dismount'=>'Dismount','reveal'=>'Reveal actor','hide'=>'Hide actor','walk'=>'Walk to waypoint','run'=>'Run to waypoint','ride'=>'Ride to waypoint','ride_pair'=>'Ride together to waypoints','depart'=>'Ride away and disappear','depart_pair'=>'Ride away together and disappear'] as $k=>$v):?><option value="<?=h($k)?>" <?=($line['kind']??'talk')===$k?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label><label data-kind="talk">Channel<select name="channel[]"><?php foreach(['say'=>'Say','yell'=>'Yell','emote'=>'Emote text'] as $val=>$label):?><option value="<?=$val?>" <?=($line['channel']??'say')===$val?'selected':''?>><?=$label?></option><?php endforeach;?></select></label>
              <label data-kind="gesture">Gesture<select name="gesture[]"><?php foreach(csSceneEmotes() as $k=>$v):?><option value="<?=h($k)?>" <?=($line['emote']??0)===$k?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label><label data-kind="move face">Destination actor<select name="destination[]"><?php foreach($actors as $pid=>$a):?><option value="<?=h($pid)?>" <?=($line['destination']??0)===$pid?'selected':''?>><?=h($a['name'])?></option><?php endforeach;?></select></label></div><label data-kind="talk">Dialogue<input name="dialogue[]" maxlength="240" value="<?=h($line['text']??'')?>"></label>
              <div class="guide" data-kind="walk run ride ride_pair depart depart_pair">
                <div class="grid"><label>Destination world X<input name="route_x[]" type="number" step="any" value="<?=h($line['point']['x']??'')?>"></label><label>Destination world Y<input name="route_y[]" type="number" step="any" value="<?=h($line['point']['y']??'')?>"></label></div>
                <button type="button" data-route-local="1">Pick on local map</button> <button type="button" data-route-map="1">Use selected zone map point</button>
                <p class="muted" data-route-point="1"></p>
              </div>
              <div class="guide" data-kind="ride_pair depart_pair">
                <div class="grid"><label>Second rider<select name="partner[]"><?php foreach($actors as $pid=>$a):?><option value="<?=h($pid)?>" <?=($line['partner']??0)===$pid?'selected':''?>><?=h($a['name'])?></option><?php endforeach;?></select></label><span></span><label>Second destination X<input name="route_x2[]" type="number" step="any" value="<?=h($line['point2']['x']??'')?>"></label><label>Second destination Y<input name="route_y2[]" type="number" step="any" value="<?=h($line['point2']['y']??'')?>"></label></div>
                <button type="button" data-route-local="2">Pick second waypoint on local map</button> <button type="button" data-route-map="2">Use selected zone map point for second rider</button><p class="muted" data-route-point="2"></p>
              </div>
            </div>
          <?php endforeach;?>
          </div>
          <button type="button" id="scene-add">+ Add scene step</button>
          <p role="status" class="guide" id="scene-timeline"></p>
          <div class="guide"><strong>Preview behavior</strong>
          <ul><li>Starts when an eligible player approaches the leader within the radius and line of sight.</li><li>All actors share the quest phase; no overlapping playback. Players with the quest within range at the final event receive individual quest event credit.</li><li data-mode="basic">Five-second replay cooldown. Continuous attendance is not verified; players arriving late may receive credit.</li><li data-mode="advanced">25-second cooldown. An unfinished route times out after four minutes of active server updates, restores actors and awards no credit. A departed actor returns home for the next eligible playback, respecting initial visibility. The turn-in actor stays at the meeting.</li><li>Shared by players in this quest phase, not a private per-player instance. Continuous attendance is not verified, and outdoor zones outside Elwynn are experimental.</li></ul>
          <p>Published scenes support timeline, route, mount, text, radius, reward and placement revisions. Publish with worldserver stopped and backups taken. Scene mode, turn-in role, actor additions/removals and scene deletion cannot change after publication.</p></div>
          </div>
          <div id="placement-pane-routes" data-placement-pane="routes" role="tabpanel" aria-labelledby="placement-tab-routes">
            <p class="muted">Routes use saved actor positions. Save actor layout changes first so that route checks use the correct starting positions.</p>
            <div class="guide" data-mode="basic"><h3>Route Planner</h3><p>Witness Conversation uses timed movement to actor homes. Advanced Scripted Scene supports waypoint routes and mounted travel.</p><button type="button" data-placement-open="director">Return to Scene Director</button></div>
          <section class="guide cs-local-planner" id="scene-local-planner" data-mode="advanced" data-actors="<?=h(json_encode($actors,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE))?>" data-zones="<?=h(json_encode($zones,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE))?>">
            <h3 class="cs-section-title" data-art="map">Local scene map</h3>
            <p class="muted">Centered on the stationary controller. Each square is 10 yards. Select a route step, then click a destination or drag its existing waypoint. Waypoints update the same timeline in Scene Director; nothing changes live until published.</p>
            <div class="cs-local-controls">
              <label>Route destination<select id="scene-local-target"></select></label>
              <button type="button" id="scene-local-split" disabled>Split long leg</button>
            </div>
            <div class="cs-local-layout">
              <div id="scene-local-map" class="cs-local-map"></div>
              <div class="cs-local-details">
                <h4>Route checks</h4>
                <div id="scene-local-checks" role="status"></div>
                <ul class="cs-local-key"><li><span class="cs-local-key-green"></span> Activation / completion circles</li><li><span class="cs-local-key-gold"></span> 100-yard controller boundary</li><li><span class="cs-local-key-blue"></span> Selected rider’s 40-yard reach</li><li><span class="cs-local-key-red"></span> Invalid horizontal leg</li></ul>
                <p class="muted">Horizontal distances are estimates; the server checks actual terrain elevation, zone, and 3-D route limits when saving. Map imagery is low-resolution orientation only, not water, collision or pathfinding validation.</p>
              </div>
            </div>
          </section>
          </div>
          <label><input type="checkbox" name="actor_ack" value="1" required> <?=$published?'I confirm these edits apply to the existing conversation actors.':'I confirm these are dedicated actors and may be converted to non-combat scene participants.'?></label>
          <button name="action" value="scene_save" class="primary"><?=$published?'Save conversation changes':'Save conversation scene'?></button>
        </form>
        <?php if($saved&&!$published):?><form method="post" class="scene-clear" data-placement-director-only><?php token();?><input type="hidden" name="context_quest" value="<?=h($qid)?>"><button name="action" value="scene_clear">Remove conversation (keep placements)</button></form><?php endif;?>
      <?php endif;?>
    </section>
    <link rel="stylesheet" href="quest-scene.css?v=3400-tabs">
    <script src="scene-local-map.js?v=3400-visibility" defer></script>
    <script src="quest-scene.js?v=3400-tabs-visibility-package-route" defer></script>
    <?php
}
