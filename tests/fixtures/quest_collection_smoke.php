<?php
// Pure geometry and AzerothCore row contract; no database access.
// A tiny fixture for just the repair/ownership queries. No real DB writes.
$fakeWorld=null;$fakeAudit=[];$fakeUpdates=[];
class CcFakeResult {
    function __construct(private array $rows){}
    function fetchAll($mode=null){return $this->rows;}
    function fetchColumn(){return $this->rows?array_values($this->rows[0])[0]:false;}
}
function q($sql,$args=[]){
    global $fakeWorld,$fakeAudit,$fakeUpdates;
    if($fakeWorld===null)throw new RuntimeException('Unexpected SQL');
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.gameobject_template WHERE entry<900000')&&$args===[43])return new CcFakeResult([[1]]);
    if(preg_match('/^SELECT \* FROM acore_world.`(gameobject_template|gameobject|gameobject_loot_template)` /',$sql,$m))
        return new CcFakeResult($fakeWorld[$args[0]][$m[1]]);
    if(str_starts_with($sql,'SELECT * FROM acore_world.conditions WHERE SourceTypeOrReferenceId=4'))return new CcFakeResult($fakeWorld[$args[0]]['conditions']);
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.gameobject_template WHERE entry<>?')||str_starts_with($sql,'SELECT 1 FROM acore_world.quest_template WHERE RequiredNpcOrGo1')||str_starts_with($sql,'SELECT 1 FROM information_schema.COLUMNS'))return new CcFakeResult([]);
    if($sql==='UPDATE acore_world.gameobject_template SET Data0=? WHERE entry=? AND type=3 AND Data0=0'){
        [$lock,$entry]=$args;
        if($lock!==43||!isset($fakeWorld[$entry])||$fakeWorld[$entry]['gameobject_template'][0]['Data0']!==0)throw new RuntimeException('Unsafe update');
        $fakeWorld[$entry]['gameobject_template'][0]['Data0']=$lock;$fakeUpdates[]=$entry;return new CcFakeResult([]);
    }
    if($sql==='INSERT INTO audit(message) VALUES (?)'){$fakeAudit[]=$args[0];return new CcFakeResult([]);}
    if(str_starts_with($sql,'SELECT message FROM audit WHERE message LIKE ?')){
        $prefix=substr($args[0],0,-1);
        foreach(array_reverse($fakeAudit) as $msg)if(str_starts_with($msg,$prefix))return new CcFakeResult([[$msg]]);
        return new CcFakeResult([]);
    }
    throw new RuntimeException('Unexpected SQL in repair test: '.$sql);
}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid numeric field');return (int)$v;}
require __DIR__.'/../../source/public/quest-poi.php';
require __DIR__.'/../../source/public/quest-packages.php';
require __DIR__.'/../../source/public/gameobject-studio.php';
require __DIR__.'/../../source/public/quest-collection.php';
function ck($ok,$why){if(!$ok)throw new RuntimeException($why);}
function reject($f,$why){try{$f();}catch(Exception $e){return;}throw new RuntimeException($why);}
$zones=[12=>['map_id'=>0,'record_id'=>30,'x1'=>-8000,'x2'=>-10000,'y1'=>1500,'y2'=>-1500]];
$d=['RequiredItemId1'=>900001,'RequiredItemCount1'=>6,'ender'=>240];
$fields=[];
for($i=0;$i<3;$i++){
    $x=-9000+$i*100;
    $poly=[['x'=>$x,'y'=>0],['x'=>$x+40,'y'=>0],['x'=>$x+40,'y'=>40],['x'=>$x,'y'=>40]];
    $spawns=[];
    for($j=0;$j<($i===2?7:9);$j++)$spawns[]=['x'=>$x+3+$j*3,'y'=>10,'orientation'=>0,'respawn'=>$j===0?120:0];
    $fields[]=['name'=>'Field '.($i+1),'zone'=>12,'polygon'=>$poly,'spawns'=>$spawns];
}
$c=['slot'=>1,'item'=>900001,'display'=>123,'name'=>'Fallen timber','respawn'=>60,'fields'=>$fields];
$out=ccNormalize([$c],$d,$zones,false);
ck(count($out[0]['fields'])===3,'three fields');
ck(array_sum(array_map(fn($f)=>count($f['spawns']),$out[0]['fields']))===25,'25 locations for six required items');
$markers=ccMarkers($out,$zones);ck(count($markers)===3&&$markers[2]['objective']===4,'native item objective polygon index');
$d['_collections']=$out;$d['_poi']=$markers;ck(ccCheck($d,$zones,false)===$out,'collection/marker integrity');
ck(ccStripMarkers($markers,$markers)===[],'derived polygons separated');
reject(fn()=>ccCheck(array_replace($d,['_poi'=>array_slice($markers,1)]),$zones,false),'missing polygon allowed');
$bad=$c;$bad['fields'][1]['spawns'][0]['x']=-9500;
reject(fn()=>ccNormalize([$bad],$d,$zones,false),'outside polygon allowed');
$bad=$c;$bad['fields'][0]['polygon']=[$fields[0]['polygon'][0],$fields[0]['polygon'][2],$fields[0]['polygon'][1],$fields[0]['polygon'][3]];
reject(fn()=>ccNormalize([$bad],$d,$zones,false),'self-intersecting polygon allowed');
$bad=$c;$bad['fields'][0]['spawns'][]=$bad['fields'][0]['spawns'][0];
reject(fn()=>ccNormalize([$bad],$d,$zones,false),'duplicate positions allowed');
reject(fn()=>ccNormalize([$c],array_replace($d,['RequiredItemId1'=>123]),$zones,false),'stale item dependency accepted');
$rows=ccNativeRows(900003,900009,$c);
ck($rows['gameobject_template']['type']===3&&$rows['gameobject_template']['data1']===900003&&$rows['gameobject_template']['data3']===1&&$rows['gameobject_template']['data0']===43&&$rows['gameobject_template']['data8']===0,'native consumable quest loot chest');
ck($rows['gameobject_loot_template']['QuestRequired']===1&&$rows['gameobject_loot_template']['MinCount']===1&&$rows['gameobject_loot_template']['Chance']===100,'native one-item guaranteed quest loot');
ck($rows['conditions']['SourceTypeOrReferenceId']===4&&$rows['conditions']['ConditionTypeOrReference']===9&&$rows['conditions']['ConditionValue1']===900009,'destination quest condition');
ck(!isset($rows['item_template']),'no item definition');
echo "Collection geometry, multi-field count, native loot and destination quest verified.\n";

// Recipe /6 preserves the exact stock source; /5 stays hash-compatible.
$explicit=$c+['source'=>176793,'lock'=>43];
$out6=ccNormalize([$explicit],$d,$zones,false);
ck($out6[0]['source']===176793&&$out6[0]['lock']===43,'exact appearance source and safe lock');
ck(!isset($out[0]['source'],$out[0]['lock']),'legacy format retains shape');
reject(fn()=>ccNormalize([array_replace($explicit,['lock'=>57])],$d,$zones,false),'non-approved lock accepted');
reject(fn()=>ccNormalize([array_replace($explicit,['source'=>900000])],$d,$zones,false),'custom source accepted');
$rows2=ccNativeRows(900004,900020,array_replace($explicit,['item'=>13872]));
ck($rows2['gameobject_template']['data0']===43&&$rows2['gameobject_loot_template']['Item']===13872&&$rows2['conditions']['ConditionValue1']===900020,'stock inventory item independent from world object, destination quest');
$legacy=['gameobject_template'=>[['entry'=>900003,'Data0'=>0,'name'=>'Timber']],'gameobject'=>[['guid'=>42,'position_x'=>-9000.5]],'gameobject_loot_template'=>[['Item'=>13872]],'conditions'=>[['ConditionValue1'=>900009]]];
foreach([0,'0'] as $zero){
    $legacy['gameobject_template'][0]['Data0']=$zero;
    $record=['entry'=>900003,'hash'=>pkHash($legacy)];
    ck(ccOwnedSnapshotMatches($legacy,$record),'untouched Test 3 ownership');
    $manual=ccWithLock($legacy,43);
    ck(ccOwnedSnapshotMatches($manual,$record),'only known manual Lock 43 change accepted');
    $other=ccWithLock($legacy,57);ck(!ccOwnedSnapshotMatches($other,$record),'unexpected lock rejected');
    $other=$manual;$other['gameobject'][0]['position_x']=-9001.0;ck(!ccOwnedSnapshotMatches($other,$record),'unrelated spawn edit rejected');
    $other=$manual;$other['gameobject_loot_template'][0]['Item']=900000;ck(!ccOwnedSnapshotMatches($other,$record),'unrelated loot edit rejected');
    $record4=['entry'=>900003,'hash'=>pkHash($manual),'lock'=>43];
    ck(ccOwnedSnapshotMatches($manual,$record4),'new Test 4 ownership');
    ck(!ccOwnedSnapshotMatches($legacy,$record4),'reverting a repaired object rejected');
}
echo "Test 4 interaction profile, stock/custom items, and narrow legacy hash recovery verified.\n";

// Simulate a legacy quest with one untouched and one manually corrected object.
$legacy['gameobject_template'][0]['Data0']=0;
$one=$legacy;$two=$legacy;$two['gameobject_template'][0]['entry']=900004;$two['gameobject'][0]['guid']=43;
$owned=[1=>['entry'=>900003,'hash'=>pkHash($one)],2=>['entry'=>900004,'hash'=>pkHash($two)]];
$fakeWorld=[900003=>$one,900004=>ccWithLock($two,43)];
$fakeAudit=['CS COLLECTION LIVE 900009 '.json_encode($owned,JSON_THROW_ON_ERROR)];
$draft=['_collections'=>[['slot'=>1,'fields'=>[['spawns'=>[[]]]]],['slot'=>2,'fields'=>[['spawns'=>[[]]]]]]];
ck(ccVerify(900009,$draft)===$owned,'both legacy ownership hashes verified');
ck(ccRepairOwned(900009,$owned)===2,'repair and adopt two objects');
ck($fakeUpdates===[900003],'only untouched lock-zero entry updated');
ck($fakeWorld[900003]===ccWithLock($one,43)&&$fakeWorld[900004]===ccWithLock($two,43),'all spawn and loot rows preserved');
$now=ccVerify(900009,$draft);
ck($now[1]['lock']===43&&$now[2]['lock']===43,'new hashes verified');
ck(ccRepairOwned(900009,$now)===0&&$fakeUpdates===[900003],'repair idempotent');
$fakeWorld[900003]['gameobject'][0]['position_x']=-9002.5;
reject(fn()=>ccVerify(900009,$draft),'external edits still blocked');
echo "Legacy repair SQL simulation: exact update, manual-fix adoption, new ownership, idempotency and external-change rejection.\n";
