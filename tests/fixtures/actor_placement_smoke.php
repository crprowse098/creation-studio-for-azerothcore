<?php
// Synthetic placement revision test, no database or game assets.
function q($sql,$args=[]){throw new Exception('Unexpected DB lookup '.$sql);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
function psManifest(){return [12=>['map_id'=>0,'x1'=>100,'x2'=>-100,'y1'=>100,'y2'=>-100]];}
function psHeight($map,$x,$y){return ['height'=>60.0,'terrain_area'=>12];}
function locationRefs(){return ['parents'=>[]];}
require __DIR__.'/../../source/public/quest-scene.php';
require __DIR__.'/../../source/public/actor-placement.php';
function ok($v,$label){if(!$v)throw new Exception($label);}
function reject($fn){try{$fn();}catch(Exception $e){return;}throw new Exception('Unsafe layout accepted');}
function actorRow($id,$x,$y){return ['id'=>$id,'guid'=>null,'payload'=>json_encode(['entry'=>900000+$id,'map'=>0,'zone'=>12,'area'=>12,'quest'=>900000,'x'=>$x,'y'=>$y,'z'=>60,'orientation'=>0,'respawn'=>60])];}
$rows=[actorRow(1,0,0),actorRow(2,3,0)];
$scene=['name'=>'Meeting','objective'=>'Listen','leader'=>1,'radius'=>15,'completion_radius'=>25,'lines'=>[['speaker'=>1,'delay'=>0,'channel'=>'say','text'=>'Hello']]];
$scene=csSceneNormalize($scene,csSceneActors($rows));
[$moves,$next,$new]=psLayoutPrepare($rows,$scene,[2=>['x'=>4,'y'=>3,'orientation'=>M_PI/2]],false);
ok($next===$scene,'retains scene data');
$p=json_decode($new[1]['payload'],true);
ok($p['entry']===900002&&$p['quest']===900000&&$p['respawn']===60&&$p['x']==4&&$p['orientation']==M_PI/2,'retains identity and updates placement');
reject(fn()=>psLayoutPrepare($rows,$scene,[3=>['x'=>1,'y'=>1,'orientation'=>0]],false));
reject(fn()=>psLayoutPrepare($rows,$scene,[2=>['x'=>80,'y'=>0,'orientation'=>0]],false));
reject(fn()=>psLayoutPrepare($rows,$scene,[2=>['x'=>4,'y'=>0,'orientation'=>0,'manual_z'=>61]],true));
reject(fn()=>psLayoutPrepare($rows,$scene,[2=>['x'=>4,'y'=>3,'orientation'=>9]],false));
[$moves,$next,$new]=psLayoutPrepare($rows,$scene,[2=>['x'=>3,'y'=>0,'orientation'=>M_PI]],true);
ok($moves[2]['z']===60.0&&$next===$scene,'rotation retains elevation and story');
$scene=['version'=>3,'mode'=>'advanced','name'=>'Meeting','objective'=>'Listen','leader'=>1,'radius'=>15,'completion_radius'=>25,'turnin'=>0,'mounts'=>[],'lines'=>[['speaker'=>1,'delay'=>0,'kind'=>'talk','channel'=>'say','text'=>'Hello'],['speaker'=>2,'delay'=>2,'kind'=>'walk','point'=>['x'=>10,'y'=>2,'z'=>60]]]];
$scene=csSceneNormalize($scene,csSceneActors($rows));
[$moves,$next,$new]=psLayoutPrepare($rows,$scene,[1=>['x'=>1,'y'=>2,'orientation'=>0]],true);
ok($next['lines'][1]['point']['x']==11&&$next['lines'][1]['point']['y']==4,'controller translation keeps route relative');
ok(abs(psOrientationDegrees(166.61)-deg2rad(166.61))<1e-10,'fractional angle');ok(psOrientationDegrees(360)===0,'full turn normalized');
reject(fn()=>psOrientationDegrees(-1));
echo "Actor placement smoke passed\n";
