<?php
// Synthetic Studio-only draft storage, token and lifecycle regression.
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
class DraftResult{
 function __construct(private $value){}
 function fetchAll($mode=null){return $this->value;}
 function fetchColumn(){return $this->value;}
}
$audit=[];
function q($sql,$args=[]){
 global $audit;
 if($sql==='INSERT INTO audit(message) VALUES (?)'){$audit[]=$args[0];return new DraftResult(null);}
 if(str_starts_with($sql,'SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC')){
  $prefix=substr($args[0],0,-1);$rows=array_values(array_filter(array_reverse($audit),fn($r)=>str_starts_with($r,$prefix)));
  return new DraftResult(str_contains($sql,'LIMIT 1')?($rows[0]??false):$rows);
 }
 throw new RuntimeException('Unexpected SQL, no world writes allowed: '.$sql);
}
require __DIR__.'/../../source/public/revisions.php';
require __DIR__.'/../../source/public/quest-packages.php';
$d=['name'=>'Original draft','recipe'=>['x'=>1.0,'y'=>2.5]];
deployWrite('portal',920000,$d);
ck(deployRead('portal',920000)===$d,'Draft round trip preserves numeric types');
ck(deployList('portal')===[920000=>$d],'Draft list');
$_POST=['deploy_token'=>pkHash($d)];
ck(deployRequire('portal',920000)===$d,'Review token');
deployWrite('portal',920000,array_replace($d,['name'=>'Edited']));
try{deployRequire('portal',920000);throw new LogicException('Stale review accepted');}catch(Exception $e){ck(str_contains($e->getMessage(),'Draft changed'),'Stale review must reject');}
deployWrite('portal',920000,null);
ck(!deployList('portal')&&deployRead('portal',920000)===null,'Discarded draft is hidden');
deployWrite('creature',900000,['name'=>'Creature']);
deployWrite('item',900000,['name'=>'Item']);
ck(count(deployList('creature'))===1&&count(deployList('item'))===1,'Independent namespaces');
ck(deployNext('creature')===900001,'Reserve next draft');
echo "Studio-only deployment draft roundtrip, stale tokens and discard passed\n";
