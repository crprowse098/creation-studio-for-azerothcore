<?php
// Synthetic test only; no database or game files are used.
function q($sql,$args=[]){throw new Exception('Unexpected DB lookup');}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
require __DIR__.'/../../source/public/quest-scene.php';
function check($value,$why){if(!$value)throw new Exception($why);}
function rejects($fn,$needle){try{$fn();}catch(Exception $e){check(strpos($e->getMessage(),$needle)!==false,'Unexpected rejection: '.$e->getMessage());return;}throw new Exception('Expected rejection: '.$needle);}
$actors=[];
foreach([[1,900001,0,0],[2,900002,4,0]] as [$id,$entry,$x,$y])
    $actors[$id]=['placement'=>$id,'entry'=>$entry,'guid'=>5000+$id,'map'=>0,'zone'=>12,'o'=>0.0,'x'=>$x,'y'=>$y,'z'=>60.0];
$base=['name'=>'Synthetic timeline','objective'=>'Observe the scene','leader'=>1,'radius'=>15,'completion_radius'=>25];
$talk=['speaker'=>1,'delay'=>1,'kind'=>'talk','channel'=>'say','text'=>'Test dialogue'];
check(CS_SCENE_MAX_LINES===48,'Timeline capacity');
function verify($scene,$actors,$talks){
    $n=csSceneNormalize($scene,$actors);
    check(count($n['lines'])===48,'All 48 steps retained');
    $c=csSceneCompile(900010,$n,$actors);
    check(count($c['texts'])===$talks,'All dialogue rows compiled');
    $keys=[];$credit=0;
    foreach($c['scripts'] as $r){
        $k=$r['entryorguid'].':'.$r['source_type'].':'.$r['id'];
        check(!isset($keys[$k]),'Unique SmartAI keys');$keys[$k]=true;
        if($r['action_type']===15)$credit++;
    }
    check($credit===1,'One completion event');
    foreach($c['texts'] as $r)check($r['GroupID']>=0&&$r['GroupID']<=255,'GroupID bounds');
}
$basic=$base+['lines'=>array_fill(0,48,$talk)];
verify($basic,$actors,48);
$advanced=$base+['mode'=>'advanced','lines'=>array_fill(0,48,$talk)];
$advanced['lines'][24]=['speaker'=>2,'delay'=>1,'kind'=>'walk','point'=>['x'=>8,'y'=>0,'z'=>60]];
verify($advanced,$actors,47);
foreach([$basic,$advanced] as $scene){
    $tooMany=$scene;$tooMany['lines'][]=$talk;
    rejects(fn()=>csSceneNormalize($tooMany,$actors),'1–48');
    $tooLong=$scene;foreach($tooLong['lines'] as &$l)$l['delay']=30;unset($l);
    rejects(fn()=>csSceneNormalize($tooLong,$actors),$scene===$basic?'180 seconds':'240-second');
}
$bad=$advanced;$bad['lines'][24]['point']['x']=101;
rejects(fn()=>csSceneNormalize($bad,$actors),'100 yards');
$bad=$advanced;$bad['lines'][24]['point']['x']=49;
rejects(fn()=>csSceneNormalize($bad,$actors),'2–40 yards');
$actors[2]['name']='Frazmar';
rejects(fn()=>csSceneNormalize($bad,$actors),'Timeline step 25 (walk), Frazmar [entry 900002, placement 2]: movement leg is 45.00 yards');
$short=$advanced;$short['lines'][24]['point']['x']=5;
rejects(fn()=>csSceneNormalize($short,$actors),'movement leg is 1.00 yards');
rejects(fn()=>csSceneNormalize($short,$actors),'remove the redundant movement step');
echo "48-step basic and advanced compiler checks passed; step, time, and movement limits enforced.\n";
