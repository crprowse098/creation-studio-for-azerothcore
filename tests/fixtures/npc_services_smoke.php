<?php
// Test pure NPC recipes and bounds, without a live realm.
function locationRefs(){return ['areaMaps'=>[12=>0,87=>0,876=>1],'parents'=>[12=>0,87=>12,876=>0]];}
function q($sql,$args=[]){throw new RuntimeException('Unexpected SQL: '.$sql);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
require __DIR__.'/../../source/public/npc-services.php';
require __DIR__.'/../../source/public/quest-packages.php';
function ck($v,$msg){if(!$v)throw new RuntimeException($msg);}
function rejects($fn){try{$fn();}catch(Exception $e){return;}throw new RuntimeException('Invalid recipe was accepted');}
$d=csNpcDefinition(['role'=>'vendor','items'=>['13872',25],'repair'=>'1']);
ck(csNpcFlag($d)===4224,'repair/vendor flags');
ck(csNpcExpectedVendor($d)===[[0,13872,0,0,0],[1,25,0,0,0]],'vendor stock order');
ck(csNpcFlag(csNpcDefinition(['role'=>'banker']))===131072,'banker flag');
ck(csNpcFlag(csNpcDefinition(['role'=>'trainer','trainer'=>1]))===16,'trainer flag');
ck(csNpcFlag(csNpcDefinition(['role'=>'actor']))===0,'actor flag');
rejects(fn()=>csNpcDefinition(['role'=>'vendor','items'=>[1,1]]));
rejects(fn()=>csNpcDefinition(['role'=>'vendor','items'=>range(1,151)]));
ck(csNpcFlag(csNpcDefinition(['role'=>'vendor','items'=>[]]))===128,'empty vendor may be adopted');
rejects(fn()=>csNpcDefinition(['role'=>'trainer','trainer'=>0]));
rejects(fn()=>csNpcDefinition(['role'=>'untrusted']));
$gps=['gps_confirm'=>'1','gps_x'=>16231.103,'gps_y'=>16290.374,'gps_z'=>31.42793,'gps_orientation'=>3.1556756];
$p=csNpcGpsPoint($gps);ck($p['map']===1&&$p['zone']===876&&$p['z']===31.42793,'GPS preserves floor');
rejects(fn()=>csNpcGpsPoint(array_replace($gps,['gps_x'=>-9376])));
rejects(fn()=>csNpcGpsPoint(array_replace($gps,['gps_confirm'=>'0'])));
rejects(fn()=>csNpcGpsPoint(array_replace($gps,['gps_orientation'=>100])));
$other=array_replace($gps,['gps_map'=>0,'gps_zone'=>12,'gps_area'=>87,'gps_x'=>-9376.75,'gps_y'=>162.439,'gps_z'=>61.917618]);
$otherPoint=csNpcGpsPoint($other);ck($otherPoint['map']===0&&$otherPoint['area']===87&&$otherPoint['z']===61.917618,'general scouted GPS preserves Z');
rejects(fn()=>csNpcGpsPoint(array_replace($other,['gps_map'=>1])));
rejects(fn()=>csNpcGpsPoint(array_replace($other,['gps_area'=>876])));
rejects(fn()=>csNpcGpsPoint(array_replace($other,['gps_map'=>33])));
$otherPoint['respawn']=60;ck(pkPublicPoint($otherPoint)['z']===61.917618,'general GPS package preserves elevation');
ck(pkRootKind(['format'=>'creation-studio-creature/7'])==='creature','new standalone package version');
$p['respawn']=60;$point=pkPublicPoint($p);ck($point['gps_manual']&&$point['z']===31.42793,'portable GPS floor');
rejects(fn()=>pkPublicPoint($p+['movement'=>['mode'=>'random']]));
$r=['fields'=>[],'loot'=>[],'abilities'=>[],'npc'=>$d];ck(pkRefs('creature',$r)===[['item',13872],['item',25]],'vendor references');
echo "NPC role, portal recipe and GPS checks passed\n";
