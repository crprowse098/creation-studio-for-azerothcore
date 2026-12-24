<?php
// Database-free check for package identity and complete ID remapping.
// Reuse the production quest field definitions without executing the web entrypoint.
function q($sql,$args=[]){throw new RuntimeException('Unexpected SQL in pure package test.');}
function num($v,$min=0,$max=2147483647){
    if(filter_var($v,FILTER_VALIDATE_INT)===false || $v<$min || $v>$max)
        throw new Exception('Invalid numeric field');
    return (int)$v;
}
function fields(){
    return [
        'LogTitle'=>['Title','text'],
        'LogDescription'=>['Objective','area'],
        'MaxLevel'=>['Max','number',0,0,80],
        'MinLevel'=>['Min','number',1,1,80],
        'starter'=>['Starter','creature',1,1,2147483647],
        'ender'=>['Ender','creature',1,1,2147483647],
        'RewardItem1'=>['Reward','item',0,0,2147483647],
        'RequiredNpcOrGo1'=>['Target','target',0,-2147483647,2147483647],
        'PrevQuestID'=>['Previous','number',0,0,2147483647],
        'NextQuestID'=>['Next','number',0,0,2147483647],
        'RewardNextQuest'=>['Follow-up','number',0,0,2147483647],
        'ExclusiveGroup'=>['Group','number',0,-2147483647,2147483647],
    ];
}
require __DIR__.'/../../source/public/quest-scene.php';
require __DIR__.'/../../source/public/quest-packages.php';
function check($v,$label){if(!$v)throw new RuntimeException($label);}
$quest=[
    'LogTitle'=>'A secret meeting',
    'LogDescription'=>'Witness the meeting.',
    'starter'=>240,
    'ender'=>900000,
    'enable_ender'=>900000,
    'RewardItem1'=>900000,
    'RequiredNpcOrGo1'=>-900000,
    'NextQuestID'=>900001,
    'RewardNextQuest'=>900001,
    'ExclusiveGroup'=>-900001,
];
$scene=[
    'leader'=>7,
    'turnin'=>7,
    'turnin_entry'=>900000,
    'initial_hidden'=>[9=>1],
    'mounts'=>[9=>['display'=>2405,'initial'=>1]],
    'lines'=>[
        ['speaker'=>9,'kind'=>'reveal','delay'=>3],
        ['speaker'=>7,'kind'=>'face','destination'=>9,'delay'=>2],
        ['speaker'=>9,'kind'=>'ride_pair','partner'=>7,'delay'=>3],
    ],
];
$entities=[
    'quest'=>[
        900000=>['fields'=>$quest],
        900001=>['fields'=>['LogTitle'=>'The next step']],
    ],
    'creature'=>[
        900000=>['fields'=>['name'=>'Controller']],
        900001=>['fields'=>['name'=>'Rider']],
    ],
    'item'=>[900000=>['fields'=>['name'=>'Letter']]],
    'object'=>[900000=>['name'=>'Signal']],
];
[$map,$rows]=pkMaps(['entities'=>$entities],null,fn($kind,$id)=>$id===900000);
check($map['quest'][900000]===900001,'quest collision was not remapped');
check($map['quest'][900001]===900002,'colliding source did not receive second free ID');
check($map['creature'][900000]===900001,'independent creature allocation failed');
check($map['item'][900000]===900001&&$map['object'][900000]===900001,'independent item/object allocation failed');
check(count($rows)===6,'missing import preview rows');
$out=pkRemapQuest($quest,$map);
check($out['starter']===240&&$out['ender']===900001&&$out['enable_ender']===900001,'NPC remapping failed');
check($out['RewardItem1']===900001&&$out['RequiredNpcOrGo1']===-900001,'reward/object remapping failed');
check($out['NextQuestID']===900002&&$out['RewardNextQuest']===900002&&$out['ExclusiveGroup']===-900002,'quest chain remapping failed');
$s=pkRemapScene($scene,[7=>101,9=>103],$map['creature']);
check($s['leader']===101&&$s['turnin']===101&&$s['turnin_entry']===900001,'scene controller remapping failed');
check(isset($s['mounts'][103],$s['initial_hidden'][103])&&$s['lines'][0]['speaker']===103,'mount/visibility/speaker remapping failed');
check($s['lines'][1]['destination']===103&&$s['lines'][2]['partner']===101,'scene target/partner remapping failed');
[$again,$rows]=pkMaps(['entities'=>$entities],['map'=>$map],fn()=>true);
check($again===$map&&count(array_filter($rows,fn($r)=>$r['action']==='Existing'))===6,'stable revision mapping failed');
$missing=false;
try{pkRemapScene($scene,[7=>101],$map['creature']);}catch(Exception $e){$missing=true;}
check($missing,'missing actor reference must be rejected');
check(pkUuidCheck(pkUuid())!=='','invalid generated identity');
check(pkHash(['b'=>1,'a'=>2])===pkHash(['a'=>2,'b'=>1]),'canonical content hash failed');
echo "Quest package identity, collisions, chain and actor remapping verified.\n";

$kill=$quest;$kill['RequiredNpcOrGo1']=900000;$kill['RewardItem1']=900099;
$mapped=pkRemapQuest($kill,$map);
check($mapped['RequiredNpcOrGo1']===900001,'custom kill objective must follow creature entry collision');
check($mapped['RewardItem1']===900099,'unbundled custom item reference must remain unchanged');
check(pkRootKind(['format'=>'creation-studio-creature/2'])==='creature','standalone root');
$point=pkPublicPoint(['map'=>0,'zone'=>12,'area'=>12,'x'=>1,'y'=>2,'z'=>3,'orientation'=>0,'respawn'=>60,'guid'=>999]);
check(!isset($point['guid'])&&$point['respawn']===60,'source spawn GUID must not be portable');
