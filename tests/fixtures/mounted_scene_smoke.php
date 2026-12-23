<?php
// Standalone synthetic compiler smoke test. No database, game files or network.
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse.
function q($sql,$args=[]){throw new Exception('Unexpected DB lookup in pure compiler: '.$sql);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
require __DIR__.'/../../source/public/quest-scene.php';
function check($v,$why){if(!$v)throw new Exception($why);}
function reject($fn){try{$fn();}catch(Exception $e){return;}throw new Exception('Unsafe advanced scene accepted');}
function point($x,$y){return ['x'=>$x,'y'=>$y,'z'=>60.0];}
function selectRows($rows,$fn){return array_values(array_filter($rows,$fn));}
$actors=[];
foreach([[1,900001,3,0],[2,900002,-25,0],[3,900003,0,0]] as [$pid,$entry,$x,$y]){
    $actors[$pid]=['placement'=>$pid,'entry'=>$entry,'guid'=>5000+$pid,'map'=>0,'zone'=>12,'o'=>0.0]+point($x,$y);
}
$scene=['mode'=>'advanced','name'=>'Secrets at Sundown','objective'=>'Witness the secret meeting','leader'=>3,'turnin'=>3,'radius'=>15,'completion_radius'=>25,
    'mounts'=>[1=>['display'=>1234,'initial'=>0],2=>['display'=>5678,'initial'=>1]],
    'lines'=>[
        ['speaker'=>1,'delay'=>0,'kind'=>'talk','channel'=>'say','text'=>'Our messenger is late.'],
        ['speaker'=>3,'delay'=>3,'kind'=>'talk','channel'=>'say','text'=>'I think I hear him.'],
        ['speaker'=>2,'delay'=>2,'kind'=>'ride','point'=>point(0,3)],
        ['speaker'=>2,'delay'=>1,'kind'=>'dismount'],
        ['speaker'=>2,'delay'=>2,'kind'=>'talk','channel'=>'say','text'=>'I have the information.'],
        ['speaker'=>1,'delay'=>3,'kind'=>'talk','channel'=>'say','text'=>'Meet at sundown.'],
        ['speaker'=>1,'delay'=>2,'kind'=>'mount'],
        ['speaker'=>2,'delay'=>1,'kind'=>'mount'],
        ['speaker'=>1,'delay'=>2,'kind'=>'depart_pair','point'=>point(32,0),'partner'=>2,'point2'=>point(32,4)]
    ]];
$s=csSceneNormalize($scene,$actors);check($s['version']===3&&$s['turnin_entry']===900003,'native surviving turn-in controller');
check(csSceneNormalize($s,$actors)===$s,'normalization stable');
$d=['starter'=>240,'ender'=>900003,'enable_ender'=>900003,'_scene'=>$s];
csSceneAdvancedQuestContract($d,$s);check(csSceneTurnin($d)===900003,'quest role');
reject(fn()=>csSceneAdvancedQuestContract(array_replace($d,['ender'=>240]),$s));
$qid=900010;$c=csSceneCompile($qid,$s,$actors);
$rows=$c['scripts'];$base=90000300;
$start=$rows[0];check($start['event_type']===10&&$start['action_type']===22&&$start['event_phase_mask']===1&&$start['action_param1']===2,'ready/running gate');
$all=[];foreach($rows as $r){
    $key=$r['entryorguid'].':'.$r['source_type'].':'.$r['id'];
    check(!isset($all[$key]),'unique SmartAI keys');$all[$key]=$r;
    foreach(['target_x','target_y','target_z','target_o'] as $k)check(array_key_exists($k,$r),'coordinate snapshot contract');
    if($r['target_type']===10)check(in_array($r['target_param1'],[5001,5002,5003],true),'exact managed GUID');
}
foreach($rows as $r)if($r['link'])check(($all[$r['entryorguid'].':'.$r['source_type'].':'.$r['link']]['event_type']??null)===61,'link targets valid event');
$routes=selectRows($rows,fn($r)=>$r['action_type']===201);
check(count($routes)===3&&$routes[0]['target_param1']===5002&&$routes[0]['entryorguid']===$base,'mounted arrival starts first segment');
check($routes[1]['entryorguid']===$base+1&&$routes[2]['entryorguid']===$base+1,'paired departure same segment');
$ids=array_column($routes,'action_param1');check(count(array_unique($ids))===3,'unique movement point IDs');
$arrivals=selectRows($rows,fn($r)=>$r['event_type']===34&&$r['source_type']===0);
check(count($arrivals)===3&&array_column($arrivals,'event_param2')===$ids,'movement acknowledgments match point IDs');
foreach($arrivals as $r)check($r['event_param1']===8,'point motion only');
$barriers=selectRows($rows,fn($r)=>$r['event_type']===77&&$r['source_type']===0);
check(count($barriers)===2&&$barriers[0]['event_param2']===1&&$barriers[1]['event_param2']===2,'paired arrival barrier waits for both riders');
check($barriers[0]['action_param1']===$base+1&&$barriers[1]['action_param1']===$base+2,'continuations');
$credit=selectRows($rows,fn($r)=>$r['action_type']===15);
check(count($credit)===1&&$credit[0]['entryorguid']===$base+2&&$credit[0]['action_param1']===$qid&&$credit[0]['target_type']===17,'award only final segment');
$reset=selectRows($rows,fn($r)=>$r['entryorguid']===$base+99);
check($reset&&!selectRows($reset,fn($r)=>$r['action_type']===15),'no credit on recovery');
check(count(selectRows($rows,fn($r)=>$r['action_type']===67&&$r['action_param2']===240000))===1,'bounded timeout');
check(count(selectRows($rows,fn($r)=>$r['action_type']===47&&$r['event_type']===34))===2,'both riders hide on arrival');
check(count($c['texts'])===4,'dialogue assigned to correct creatures');
check(count($c['conditions'])===2&&$c['conditions'][0]['SourceEntry']===900003,'eligible quest trigger');
$bad=$scene;$bad['lines'][2]['speaker']=3;reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['mounts'][2]['initial']=0;reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['lines'][8]['partner']=1;reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['lines'][8]['point2']=point(32,0);reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['lines'][2]['point']=point(100,0);reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['lines'][]=['speaker'=>2,'delay'=>2,'kind'=>'talk','channel'=>'say','text'=>'Already left'];reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['turnin']=1;reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$actors;$bad[1]['map']=1;reject(fn()=>csSceneNormalize($scene,$bad));
$bad=$actors;$bad[1]['guid']=0;reject(fn()=>csSceneCompile($qid,$s,$bad));
$r=['quest_template'=>['RewardMoney'=>10],'quest_template_addon'=>['SpecialFlags'=>0]];
$r=csSceneQuestRows($r,$d);check($r['quest_template_addon']['SpecialFlags']===2&&$r['quest_template']['RewardMoney']===10,'native event, ordinary rewards retained');
// A 90-yard mounted arrival requires three legs and a reveal cue. The old
// scene's normalized data and compiled default visibility must stay unchanged.
check(!isset($s['initial_hidden'])&&!isset($s['expanded_scene']),'legacy payload unaffected');
check(!selectRows($rows,fn($r)=>str_contains($r['comment'],'initial hide actor')),'legacy actors remain visible');
$farActors=$actors;$farActors[2]['x']=-90.0;
$staged=$scene;$staged['initial_hidden']=[2=>1];
array_splice($staged['lines'],2,1,[
    ['speaker'=>2,'delay'=>1,'kind'=>'reveal'],
    ['speaker'=>2,'delay'=>1,'kind'=>'ride','point'=>point(-60,0)],
    ['speaker'=>2,'delay'=>1,'kind'=>'ride','point'=>point(-30,0)],
    ['speaker'=>2,'delay'=>1,'kind'=>'ride','point'=>point(0,3)]
]);
array_splice($staged['lines'],8,0,[['speaker'=>2,'delay'=>1,'kind'=>'hide'],['speaker'=>2,'delay'=>1,'kind'=>'reveal']]);
$stage=csSceneNormalize($staged,$farActors);
check($stage['initial_hidden']===[2=>1]&&$stage['expanded_scene']===1,'hidden and wider scenes marked for safe rollback');
check(csSceneNormalize($stage,$farActors)===$stage,'staged scene roundtrip');
$stageCompiled=csSceneCompile($qid,$stage,$farActors);
$sr=$stageCompiled['scripts'];
$find=fn($label)=>selectRows($sr,fn($r)=>$r['comment']==="Creation Studio scene quest $qid ".$label);
$spawnHide=$find('initial hide actor');
check(count($spawnHide)===1&&$spawnHide[0]['entryorguid']===900002&&$spawnHide[0]['action_type']===47&&$spawnHide[0]['action_param1']===0,'staged rider hidden on spawn');
$reveal=$find('reveal actor');check(count($reveal)===2,'explicit reveal cues compiled');
foreach($reveal as $r)check($r['action_type']===47&&$r['action_param1']===1&&$r['target_type']===10&&$r['target_param1']===5002,'only designated actor revealed');
$hide=$find('hide actor');check(count($hide)===1&&$hide[0]['target_param1']===5002&&$hide[0]['action_param1']===0,'explicit hide cue compiled');
check(count($find('hide staged actor after completion'))===1,'staged actor hidden after credit');
check(!selectRows($find('reset reveal actor'),fn($r)=>$r['target_param1']===5002),'reset and timeout do not reveal staged rider');
check(count(selectRows($sr,fn($r)=>$r['action_type']===15))===1,'one credit event only');
check(count(selectRows($sr,fn($r)=>$r['event_type']===77))===4,'arrival barriers preserved across all route groups');
$bad=$staged;$bad['initial_hidden'][3]=1;reject(fn()=>csSceneNormalize($bad,$farActors));
$bad=$staged;array_splice($bad['lines'],2,1);reject(fn()=>csSceneNormalize($bad,$farActors));
$bad=$staged;$bad['lines'][2]['speaker']=3;reject(fn()=>csSceneNormalize($bad,$farActors));
$bad=$staged;$bad['lines'][3]['point']=point(-101,0);reject(fn()=>csSceneNormalize($bad,$farActors));
$bad=$staged;$bad['lines'][3]['point']=point(-49,0);reject(fn()=>csSceneNormalize($bad,$farActors));
$bad=$farActors;$bad[2]['x']=-101.0;reject(fn()=>csSceneNormalize($staged,$bad));
$bad=$scene;$bad['initial_hidden'][1]=1;reject(fn()=>csSceneNormalize($bad,$actors));
$bad=$scene;$bad['initial_hidden'][2]=1;reject(fn()=>csSceneNormalize($bad,$actors));
$wideOnly=$scene;$wideActors=$actors;$wideActors[2]['x']=-90;
array_splice($wideOnly['lines'],2,1,[
    ['speaker'=>2,'delay'=>1,'kind'=>'ride','point'=>point(-60,0)],
    ['speaker'=>2,'delay'=>1,'kind'=>'ride','point'=>point(-30,0)],
    ['speaker'=>2,'delay'=>1,'kind'=>'ride','point'=>point(0,3)]
]);
$wide=csSceneNormalize($wideOnly,$wideActors);
check($wide['expanded_scene']===1&&!isset($wide['initial_hidden']),'wider geometry marked independently');
check(csSceneAdvancedPoint(point(100,0),$farActors[3])['x']===100.0,'100-yard boundary accepted');
reject(fn()=>csSceneAdvancedPoint(point(101,0),$farActors[3]));
echo "Mounted scene compiler smoke test passed (including visibility and extended range).\n";
