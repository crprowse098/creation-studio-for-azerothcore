<?php
// Synthetic database contract exercise: no realm, no external writes.
function check($ok,$why){if(!$ok)throw new Exception($why);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
function managedCreature($entry){return $entry>=900000&&$entry<=999999;}
function wbOwned($entry){return false;}
function creatureQuestRefs($entry){return $GLOBALS['deletion_refs']??[];}
function revRead($kind,$entry){return null;}
function csAiRead($entry){return [];}
function csLootRead($entry){return [];}
function cdColumns(){return [];}
function cdEvidence($entry,$cols){return [];}
function cdSpawnWhere($cols){return '1=1';}
function wbAiGuard($entry,$guid,$old,$lock=true){}
class SceneRevisionDB{public int $last=5300683;function lastInsertId(){return (string)$this->last;}}

function csEncounters($id){global $placements;check($id===900000,'quest ID');return $placements;}
function psManifest(){return [12=>['map_id'=>0,'x1'=>-1000,'x2'=>1000,'y1'=>-1000,'y2'=>1000]];}
function psHeight($map,$x,$y){return ['height'=>15+$x/1000,'terrain_area'=>87,'holes_validated'=>true];}
function psPoint($zone,$u,$v){check($zone===12,'zone');return ['map'=>0,'zone'=>12,'x'=>120,'y'=>220];}
function locationRefs(){return ['parents'=>[87=>12]];}
// Exercise the actual full quest field schema, validation and row compiler.
$source=file_get_contents(__DIR__.'/../../source/public/index.php');
$start=strpos($source,'function fields()');$end=strpos($source,'function exportSql(',$start);
eval(substr($source,$start,$end-$start));
class Result {
    function __construct(public array $value=[]){}
    function fetchAll($mode=null){return $mode===PDO::FETCH_COLUMN?array_map(fn($r)=>array_values($r)[0],$this->value):$this->value;}
    function fetch($mode=null){return $this->value[0]??false;}
    function fetchColumn(){return isset($this->value[0])?array_values($this->value[0])[0]:false;}
}
function q($sql,$args=[]){
    global $world,$columns,$placements,$writes,$draft,$foreign,$foreignQuest,$validNpcs,$validItems,$npcFlags;
    if(str_starts_with($sql,'SELECT message FROM audit WHERE message LIKE')){
        if(str_starts_with($args[0],'Added quest scene actors '))return new Result(array_map(fn($msg)=>['message'=>$msg],$GLOBALS['addition_audit']??[]));
        return new Result(isset($GLOBALS['deletion_audit'])?[['message'=>$GLOBALS['deletion_audit']]]:[]);
    }
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.creature_template t WHERE'))return new Result([[1]]);
    if(str_starts_with($sql,'SELECT 1 FROM placement_drafts WHERE'))return new Result();

    if(str_starts_with($sql,'SELECT id FROM placement_drafts WHERE'))return new Result(array_values(array_map(fn($p)=>['id'=>$p['id']],array_filter($placements,fn($p)=>json_decode($p['payload'],true)['entry']===$args[0]))));
    if(str_starts_with($sql,'SELECT * FROM acore_world.creature WHERE guid=? AND id=?'))return new Result(array_values(array_filter($world['creature'],fn($r)=>$r['guid']===$args[0]&&$r['id']===$args[1])));
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.')&&str_contains($sql,'LIMIT 1'))return new Result();
    if(str_starts_with($sql,'SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS'))return new Result($columns);
    if(str_contains($sql,'FROM placement_drafts p JOIN drafts d'))return new Result(in_array($args[0],[900001,900002,900003,900004],true)?[['id'=>900000,'status'=>'published']]:[]);
    if(preg_match('/^SELECT 1 FROM acore_world.`(\w+)` WHERE `(\w+)`=\?$/',$sql,$m)){
        $found=match($m[1]){
            'creature_template'=>isset($world['templates'][$args[0]])||in_array($args[0],$validNpcs,true),
            'item_template'=>in_array($args[0],$validItems,true),
            'quest_template'=>in_array($args[0],[900000,900010],true),
            'gameobject_template'=>$args[0]===100,
            default=>throw new Exception('Unexpected existence query '.$sql)
        };
        return new Result($found?[[1]]:[]);
    }
    if(str_starts_with($sql,'SELECT npcflag FROM acore_world.creature_template WHERE entry='))return new Result(array_key_exists($args[0],$npcFlags)?[[$npcFlags[$args[0]]]]:[]);
    if(preg_match('/^SELECT \* FROM acore_world\.creature_template WHERE entry=\?/', $sql))return new Result([$world['templates'][$args[0]]]);
    if(preg_match('/^SELECT \* FROM acore_world\.creature WHERE id=\?/', $sql))return new Result(array_values(array_filter($world['creature'],fn($v)=>$v['id']===$args[0])));
    if(str_starts_with($sql,'SELECT EffectAura_1,EffectMiscValue_1'))return new Result([$world['spell_dbc'][0]]);
    if(str_starts_with($sql,'SELECT * FROM acore_world.spell_area'))return new Result($world['spell_area']);
    if(preg_match('/^SELECT \* FROM acore_world\.\x60?(\w+)\x60? WHERE /',$sql,$m)){
        check(substr_count($sql,'?')===count($args),'SQL parameter contract '.$m[1]);
        $rows=$world[$m[1]]??throw new Exception('Unknown table '.$m[1]);
        if($foreign&&$m[1]==='smart_scripts')$rows[]=['entryorguid'=>900001,'comment'=>'foreign'];
        if($foreignQuest&&$m[1]==='quest_template')$rows[0]['RewardMoney']=9999;
        return new Result($rows);
    }
    if(preg_match('/^(UPDATE|INSERT|DELETE) /',$sql)){
        check(substr_count($sql,'?')===count($args),'write parameter contract');
        $writes[]=[$sql,$args];
        if(str_starts_with($sql,'UPDATE drafts SET payload='))$draft=json_decode($args[0],true,512,JSON_THROW_ON_ERROR);
        return new Result();
    }
    throw new Exception('Unexpected query '.$sql);
}
require __DIR__.'/../../source/public/quest-scene.php';
require __DIR__.'/../../source/public/gameobject-studio.php';
// Match the production validator's marker and collection dependencies.
require __DIR__.'/../../source/public/quest-poi.php';
require __DIR__.'/../../source/public/quest-collection.php';
$placements=[];$world=['templates'=>[],'creature'=>[]];$writes=[];$foreign=false;$foreignQuest=false;$draft=null;$validNpcs=[240,241,242,300];$validItems=[889,159];$npcFlags=[240=>2,241=>2,242=>0,300=>2];
foreach([900001,900002,900003] as $i=>$entry){
    $p=['entry'=>$entry,'quest'=>900000,'zone'=>12,'map'=>0,'x'=>100+$i*3,'y'=>200,'z'=>15,'area'=>87,'orientation'=>0,'phase'=>131072,'spell'=>110001];
    $placements[]=['id'=>$i+1,'guid'=>5300680+$i,'payload'=>json_encode($p)];
    $world['templates'][$entry]=['entry'=>$entry,'AIName'=>'SmartAI','ScriptName'=>'','faction'=>35,'unit_flags'=>770,'MovementType'=>0,'npcflag'=>0,'rank'=>0,'lootid'=>0,'pickpocketloot'=>0,'skinloot'=>0,'mingold'=>0,'maxgold'=>0];
    $world['creature'][]=['guid'=>5300680+$i,'id'=>$entry,'map'=>0,'phaseMask'=>131072,'position_x'=>$p['x'],'position_y'=>$p['y'],'position_z'=>$p['z'],'orientation'=>0];
}
$old=['LogTitle'=>'Secret meeting','LogDescription'=>'Listen','QuestDescription'=>'Story','QuestCompletionLog'=>'Return','CompletionText'=>'Progress','RewardText'=>'Thanks','starter'=>240,'ender'=>240,'_scene_requested'=>true,'_scene'=>['version'=>1,'leader'=>1,'name'=>'Meeting','objective'=>'Listen','radius'=>25,'lines'=>[['speaker'=>1,'delay'=>0,'channel'=>'say','text'=>'Hello'],['speaker'=>2,'delay'=>4,'channel'=>'say','text'=>'Yes']]]];
foreach(fields() as $k=>$f)if(!array_key_exists($k,$old))$old[$k]=$f[2]??'';
$old['RewardMoney']=100;$old['QuestLevel']=5;
$old['RewardXPDifficulty']=2;
$old['enable_starter']=0;$old['enable_ender']=0;
foreach(['starter','ender'] as $role)foreach(['map','zone','area'] as $part)$old[$role.'_loc_'.$part]=-1;
$actors=csSceneActors($placements);$compiled=csSceneCompile(900000,$old['_scene'],$actors);
$world['smart_scripts']=$compiled['scripts'];$world['creature_text']=$compiled['texts'];$world['conditions']=$compiled['conditions'];
$world['spell_dbc']=[['EffectAura_1'=>261,'EffectMiscValue_1'=>131073]];
$world['spell_area']=[['area'=>12,'quest_start'=>900000,'quest_end'=>900000,'autocast'=>1,'quest_start_status'=>10,'quest_end_status'=>10,'aura_spell'=>0,'racemask'=>0,'gender'=>2]];
foreach(rows(900000,$old) as $table=>$r)$world[$table]=[$r];
$columns=[];
foreach(['creature'=>$world['creature'][0],'creature_template'=>$world['templates'][900001],'smart_scripts'=>$compiled['scripts'][0],'creature_text'=>$compiled['texts'][0],'conditions'=>$compiled['conditions'][0],'quest_template'=>$world['quest_template'][0],'quest_template_addon'=>$world['quest_template_addon'][0]] as $table=>$r)
    foreach(array_keys($r) as $col)$columns[]=['TABLE_NAME'=>$table,'COLUMN_NAME'=>$col];
$_POST=['offline'=>'1','progress_ack'=>'1'];
// A storyline-only update must not remove any scripts or spawns.
$pending=$old;$pending['QuestDescription']='Revised story';csScenePublishRevision(900000,$old,$pending);
check($draft['QuestDescription']==='Revised story','story saved');
check(!array_filter($writes,fn($r)=>str_starts_with($r[0],'DELETE')),'story edit rewrote scripts');
check(!array_filter($writes,fn($r)=>str_contains($r[0],'UPDATE acore_world.creature SET')),'story edit moved actors');
$writes=[];$pending=$old;$pending['_scene']['radius']=15;$pending['_scene']['completion_radius']=25;$pending['_scene']['lines'][1]['text']='New dialogue';
$pending['_scene_moves']=[1=>csSceneTerrainPoint(12,0,120,220),2=>csSceneTerrainPoint(12,0,123,220),3=>csSceneTerrainPoint(12,0,126,220)];
csScenePublishRevision(900000,$old,$pending);
check(count(array_filter($writes,fn($r)=>str_contains($r[0],'UPDATE acore_world.creature SET')))===3,'three moves');
check(count(array_filter($writes,fn($r)=>str_starts_with($r[0],'DELETE FROM acore_world.')))===3,'safe script replacement');
check($draft['_scene']['radius']===15&&$draft['_scene']['completion_radius']===25&&!isset($draft['_scene_moves']),'persist scene metadata');
$new=csSceneCompile(900000,$draft['_scene'],$actors);$credit=end($new['scripts']);
check($new['scripts'][0]['event_param2']===15&&$credit['target_param2']===25,'independent ranges');
check($new['scripts'][5]['target_param1']===5300681,'preserved actor GUID');
$writes=[];$foreign=true;
try{csScenePublishRevision(900000,$old,$pending);throw new Error('foreign script accepted');}
catch(Exception $e){check(str_contains($e->getMessage(),'differs'),'foreign script blocked: '.$e->getMessage());}
check(!$writes,'foreign rows caused writes');
$foreign=false;$writes=[];
function mustReject($old,$bad,$needle){
    global $writes;
    $writes=[];
    try{csScenePublishRevision(900000,$old,$bad);throw new Error('Invalid revision accepted: '.$needle);}
    catch(Exception $e){check(str_contains($e->getMessage(),$needle),'Expected '.$needle.' got '.$e->getMessage());}
    check(!$writes,'Invalid revision caused writes: '.$needle);
}
$bad=$old;$bad['starter']=999;mustReject($old,$bad,'Unknown NPC');
$bad=$old;$bad['starter']=900001;mustReject($old,$bad,'reserved as a conversation actor');
$bad=$old;$bad['RequiredNpcOrGo1']=900002;$bad['RequiredNpcOrGoCount1']=1;mustReject($old,$bad,'reserved as a conversation actor');
$bad=$old;$bad['Flags']=65536;mustReject($old,$bad,'automatic completion');
$bad=$old;$bad['SpecialFlags']=2;mustReject($old,$bad,'exploration/event flag');
$bad=$old;$bad['RewardMoney']=-1;mustReject($old,$bad,'Invalid number');
$bad=$old;$bad['RewardItem1']=889;$bad['RewardAmount1']=0;mustReject($old,$bad,'choose both');
$bad=$old;$bad['RewardItem1']=55555;$bad['RewardAmount1']=1;mustReject($old,$bad,'Unknown item');
$bad=$old;$bad['NextQuestID']=900000;mustReject($old,$bad,'Invalid quest link');
$bad=$old;$bad['phase']=7;mustReject($old,$bad,'Protected quest scene metadata');
$bad=$old;unset($bad['_scene']);mustReject($old,$bad,'Protected quest scene metadata');
$bad=$old;$bad['ender']=242;mustReject($old,$bad,'explicitly authorize');
$foreignQuest=true;$bad=$old;$bad['RewardMoney']=500;mustReject($old,$bad,'Live quest differs');
$foreignQuest=false;

// Full quest revision: existing scene scripts, GUIDs, phase and dialog untouched.
$writes=[];$full=$old;
$full['RewardMoney']=500;$full['RewardXPDifficulty']=3;$full['RewardItem1']=889;$full['RewardAmount1']=2;
$full['RewardChoiceItemID1']=159;$full['RewardChoiceItemQuantity1']=1;
$full['QuestLevel']=6;$full['MinLevel']=2;$full['MaxLevel']=20;
$full['AllowableRaces']=1;$full['RequiredMinRepFaction']=72;$full['RequiredMinRepValue']=3000;
$full['PrevQuestID']=900010;$full['TimeAllowed']=120;$full['SpecialFlags']=1;
$full['RequiredNpcOrGo1']=300;$full['RequiredNpcOrGoCount1']=2;$full['RequiredItemId1']=159;$full['RequiredItemCount1']=1;
$full['starter']=241;$full['ender']=242;$full['enable_ender']=242;
$full['RewardText']='Revised reward';$full['CompletionText']='Revised progress';
csScenePublishRevision(900000,$old,$full);
check($draft['RewardMoney']===500&&$draft['RewardItem1']===889&&$draft['RewardAmount1']===2&&$draft['QuestLevel']===6,'full quest draft persisted');
check($draft['starter']===241&&$draft['ender']===242,'NPC assignments persisted');
check(!array_filter($writes,fn($r)=>str_contains($r[0],'smart_scripts')||str_contains($r[0],'spell_dbc')||str_contains($r[0],'spell_area')||str_contains($r[0],'creature_text')||str_contains($r[0],'UPDATE acore_world.creature SET')),'quest-only revision touched scene data');
$qwrites=array_values(array_filter($writes,fn($r)=>str_starts_with($r[0],'UPDATE acore_world.`quest_template` ')));
check(count($qwrites)===1&&str_contains($qwrites[0][0],'`RewardMoney`=?')&&str_contains($qwrites[0][0],'`RewardItem1`=?')&&in_array(500,$qwrites[0][1],true),'reward columns updated');
$addon=array_values(array_filter($writes,fn($r)=>str_starts_with($r[0],'UPDATE acore_world.`quest_template_addon` ')));
check(count($addon)===1&&str_contains($addon[0][0],'`SpecialFlags`=?')&&rows(900000,$draft)['quest_template_addon']['SpecialFlags']===3,'repeatable preserved native event objective');
check(!array_filter($qwrites,fn($r)=>str_contains($r[0],'`AreaDescription`=?')),'unchanged scene text updated');
check(count(array_filter($writes,fn($r)=>str_contains($r[0],'UPDATE acore_world.`creature_queststarter`')))==1,'giver reassigned');
check(count(array_filter($writes,fn($r)=>str_contains($r[0],'UPDATE acore_world.`creature_questender`')))==1,'ender reassigned');
check(count(array_filter($writes,fn($r)=>str_contains($r[0],'SET npcflag=npcflag | 2')))==1,'explicitly authorized NPC flag updated');

// Stage both editor and scene moves, in either order; world untouched.
$writes=[];$live=$old;$live['_pending_revision']=$pending;
csSceneStageQuestRevision(900000,$live,['RewardMoney'=>700,'QuestDescription'=>'Full editor']);
check($draft['_pending_revision']['_scene']['lines'][1]['text']==='New dialogue'&&isset($draft['_pending_revision']['_scene_moves'][1]),'quest save lost pending scene changes');
check($draft['_pending_revision']['RewardMoney']===700&&$draft['RewardMoney']===100,'revision staging modified live quest');
check(count($writes)===1&&str_starts_with($writes[0][0],'UPDATE drafts'),'full editor staging wrote world');
$live=$draft;$_POST=['zone'=>12,'u'=>'0.5','v'=>'0.5','move_target'=>'all'];$writes=[];
csSceneMoveDraft(900000,$live);
check($draft['_pending_revision']['RewardMoney']===700,'map save lost pending rewards');
check($draft['_pending_revision']['_scene']['lines'][1]['text']==='New dialogue','map save lost dialogue revision');
$combined=$draft['_pending_revision'];$writes=[];$_POST=['offline'=>'1','progress_ack'=>'1'];
csScenePublishRevision(900000,$old,$combined);
check($draft['RewardMoney']===700&&$draft['_scene']['lines'][1]['text']==='New dialogue'&&!isset($draft['_scene_moves']),'combined reward and conversation publication');
check(count(array_filter($writes,fn($r)=>str_contains($r[0],'UPDATE acore_world.creature SET')))===3,'combined publication retains all moved actors');
check(count(array_filter($writes,fn($r)=>str_starts_with($r[0],'UPDATE acore_world.`quest_template` ')&&str_contains($r[0],'`RewardMoney`=?')))===1,'combined publication updates reward');
check(!array_filter($writes,fn($r)=>str_contains($r[0],'spell_dbc')||str_contains($r[0],'spell_area')),'combined publication touched phase');

try{csSceneStageQuestRevision(900000,$old,['_scene'=>[]]);throw new Error('Metadata injection accepted');}
catch(Exception $e){check(str_contains($e->getMessage(),'Invalid quest editor fields'),'metadata block');}

// Saving map relocation changes only the draft, not the world. Entire scene shifts by same XY.
$_POST=['zone'=>12,'u'=>'0.5','v'=>'0.5','move_target'=>'all'];$writes=[];
csSceneMoveDraft(900000,$old);
$p=$draft['_pending_revision'];check($p['_scene_moves'][1]['x']==120.0&&$p['_scene_moves'][2]['x']==123.0,'group spacing');
check(count($writes)===1&&str_starts_with($writes[0][0],'UPDATE drafts'),'move draft was live');
// Guarded deletion uses the same live ownership preflight as revisions.
$originalTemplates=[];
foreach($actors as $pid=>$a){
    $entry=$a['entry'];
    $originalTemplates[$entry]=array_replace($world['templates'][$entry],['AIName'=>'','faction'=>14,'unit_flags'=>0,'MovementType'=>0,'npcflag'=>0]);
    $world['creature'][$pid-1]['Comment']='Content Studio placement '.$pid;
}
$world['spell_dbc'][0]['ID']=110001;
$world['spell_dbc'][0]['Name_Lang_enUS']='Content Studio quest 900000';
$GLOBALS['deletion_audit']='Published quest scene 900000: '.json_encode(['actors'=>$actors,'previous_templates'=>$originalTemplates]);
$_POST=['offline'=>'1','progress_ack'=>'1'];$writes=[];
$plan=csSceneDeletionPlan(900000,'published',$old,$placements);
check(!$writes&&count($plan['restore'])===3,'deletion preflight wrote world or lost actors');
$GLOBALS['deletion_refs']=['Studio quest 900010'];
try{csSceneDeletionPlan(900000,'published',$old,$placements);throw new Error('Shared actor accepted');}
catch(Exception $e){check(str_contains($e->getMessage(),'another quest dependency'),'shared actor check: '.$e->getMessage());}
check(!$writes,'shared actor cleanup wrote world');
$GLOBALS['deletion_refs']=[];$foreign=true;
try{csSceneDeletionPlan(900000,'published',$old,$placements);throw new Error('Foreign script accepted');}
catch(Exception $e){check(str_contains($e->getMessage(),'differs'),'foreign scene check: '.$e->getMessage());}
check(!$writes,'foreign scene deletion wrote world');
$foreign=false;
csSceneApplyDeletion(900000,$plan);
check(count(array_filter($writes,fn($r)=>str_starts_with($r[0],'DELETE FROM acore_world.creature WHERE guid=')))===3,'three exact spawn removals');
check(count(array_filter($writes,fn($r)=>str_starts_with($r[0],'UPDATE acore_world.creature_template SET AIName=')))===3,'three actor releases');
check(!array_filter($writes,fn($r)=>str_contains($r[0],'spell_dbc')||str_contains($r[0],'DELETE FROM acore_world.creature_template')),'unsafe phase or template removal');
// Add an actor to the original published scene; the new ID must not replace
// a live GUID or phase. No new phase rows can be provisioned by a revision.
$db=new SceneRevisionDB();
$newEntry=900004;$newPid=4;$newGuid=5300683;
$newTemplate=array_replace($originalTemplates[900001],['entry'=>$newEntry]);
$world['templates'][$newEntry]=$newTemplate;
$pos=csSceneTerrainPoint(12,0,108.0,200.0);
$newPlacement=['entry'=>$newEntry,'quest'=>900000,'zone'=>12,'map'=>0,'orientation'=>0,'respawn'=>60]+$pos;
$placements[]=['id'=>$newPid,'guid'=>null,'payload'=>json_encode($newPlacement)];
$pending=$old;$pending['_scene_added']=[$newPid];
$pending['_scene']['lines'][]=['speaker'=>$newPid,'delay'=>2,'channel'=>'say','text'=>'The new actor has arrived.'];
$writes=[];$_POST=['offline'=>'1','progress_ack'=>'1'];
csScenePublishRevision(900000,$old,$pending);
check($draft['_scene_added_published']===[$newPid]&&!isset($draft['_scene_added']),'New actor metadata persisted');
$spawnWrites=array_values(array_filter($writes,fn($r)=>str_starts_with($r[0],'INSERT INTO acore_world.creature (')));
check(count($spawnWrites)===1&&$spawnWrites[0][1][0]===$newEntry&&$spawnWrites[0][1][4]===131072,'New spawn reserved original phase');
check(!array_filter($writes,fn($r)=>str_contains($r[0],'spell_dbc')||str_contains($r[0],'spell_area')||str_starts_with($r[0],'UPDATE acore_world.creature SET')),'Actor addition changed phase or existing coordinates');
$assign=array_values(array_filter($writes,fn($r)=>str_starts_with($r[0],'UPDATE placement_drafts SET guid=')));
check(count($assign)===1&&$assign[0][1][0]===$newGuid&&$assign[0][1][2]===$newPid,'GUID assigned only to new actor');
$addedAudit=array_values(array_filter($writes,fn($r)=>str_starts_with($r[0],'INSERT INTO audit')&&str_starts_with($r[1][0],'Added quest scene actors 900000: ')));
check(count($addedAudit)===1,'Append-only actor snapshot');
$addedSnapshot=json_decode(substr($addedAudit[0][1][0],strlen('Added quest scene actors 900000: ')),true,512,JSON_THROW_ON_ERROR);
check($addedSnapshot['previous_templates'][$newEntry]===$newTemplate&&$addedSnapshot['actors'][$newPid]['guid']===$newGuid,'Original template and newly allocated GUID retained');
$scriptWrites=array_values(array_filter($writes,fn($r)=>str_starts_with($r[0],'INSERT INTO `acore_world`.`smart_scripts`')));
check((bool)array_filter($scriptWrites,fn($r)=>in_array($newGuid,$r[1],true)),'New actor dialogue targets its allocated GUID');
// Replay what was recorded by the mock, then verify deletion restores the
// original three templates plus the newly added one.
$placements[3]['guid']=$newGuid;$placements[3]['payload']=$assign[0][1][1];
$liveActors=csSceneActors($placements);$publishedScene=$draft;
$world['templates'][$newEntry]=array_replace($newTemplate,['AIName'=>'SmartAI','faction'=>35,'unit_flags'=>770,'MovementType'=>0]);
$world['creature'][]=['guid'=>$newGuid,'id'=>$newEntry,'map'=>0,'phaseMask'=>131072,'position_x'=>$pos['x'],'position_y'=>$pos['y'],'position_z'=>$pos['z'],'orientation'=>0,'Comment'=>'Content Studio placement '.$newPid];
$compiled=csSceneCompile(900000,$draft['_scene'],$liveActors);
$world['smart_scripts']=$compiled['scripts'];$world['creature_text']=$compiled['texts'];$world['conditions']=$compiled['conditions'];
$GLOBALS['addition_audit']=[$addedAudit[0][1][0]];
$writes=[];$plan=csSceneDeletionPlan(900000,'published',$publishedScene,$placements);
check(count($plan['restore'])===4&&!$writes,'All four actors must restore on deletion');
check($plan['restore'][$newEntry]===['AIName'=>'','faction'=>14,'unit_flags'=>0,'MovementType'=>0,'npcflag'=>0],'Added template restored accurately');
csSceneApplyDeletion(900000,$plan);
check(count(array_filter($writes,fn($r)=>str_starts_with($r[0],'DELETE FROM acore_world.creature WHERE guid=')))===4,'Four exact spawn removals');
echo "ok";
