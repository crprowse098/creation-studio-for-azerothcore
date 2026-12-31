<?php
// Database-free native object compiler, input and ownership checks.
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
function rejects($f){try{$f();}catch(Exception $e){return;}throw new RuntimeException('Accepted invalid object input');}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
function locationRefs(){return ['areaMaps'=>[12=>0,87=>0,440=>1],'parents'=>[12=>0,87=>12,440=>0]];}
class ObjectResult{function __construct(public $row){}function fetch($mode=null){return $this->row;}}
function q($sql,$args=[]){
 if(str_starts_with($sql,'SELECT entry,name,type,displayId,size FROM acore_world.gameobject_template'))return new ObjectResult(['entry'=>176793,'name'=>'Test chest','type'=>3,'displayId'=>1248,'size'=>1]);
 throw new RuntimeException('Unexpected database query: '.$sql);
}
require __DIR__.'/../../source/public/npc-services.php';
require __DIR__.'/../../source/public/creature-discovery.php';
require __DIR__.'/../../source/public/quest-scene.php';
require __DIR__.'/../../source/public/gameobject-studio.php';
require __DIR__.'/../../source/public/quest-packages.php';
require __DIR__.'/../../source/public/quest-collection.php';
require __DIR__.'/../../source/public/portal-studio.php';
ck(!goBuilderEnabled(),'Standalone authoring disabled in final release');
foreach(['gob_save','gob_publish','gob_discard','gob_unpublish','gob_delete'] as $action){
 try{goBuilderAction($action);throw new RuntimeException('Disabled object action accepted');}
 catch(Exception $e){ck(str_contains($e->getMessage(),'deferred in 3.8.0'),'Guard must run before DB or request validation');}
}
try{goBuilderPublish(950001,[]);throw new RuntimeException('Disabled object publish accepted');}
catch(Exception $e){ck(str_contains($e->getMessage(),'deferred in 3.8.0'),'Publish guard must run before DB');}
$file=tempnam(sys_get_temp_dir(),'cs-dbctest-');
try{
 $strings="\0example.mdx\0";
 $row=pack('V*',1248,1,...array_fill(0,17,0));
 file_put_contents($file,'WDBC'.pack('V4',1,19,76,strlen($strings)).$row.$strings);
 $catalog=goBuilderCatalog($file);
 ck($catalog===[1248=>'example.mdx'],'Native display resolution');
 ck(goBuilderSource(176793,3,$catalog)['displayId']===1248,'Template validation');
 rejects(fn()=>goBuilderSource(176793,5,$catalog));
 rejects(fn()=>goBuilderSource(176793,3,[7=>'wrong.mdx']));
 file_put_contents($file,'WDBC');rejects(fn()=>goBuilderCatalog($file));
}finally{unlink($file);}
$p=['map'=>0,'zone'=>12,'area'=>12,'x'=>-9300,'y'=>200,'z'=>60.125,'orientation'=>1.2,'respawn'=>60];
$r=goBuilderRecipe(['name'=>'Supplies','type'=>3,'appearance'=>176793,'display'=>1248,'size'=>1,'placements'=>[$p,array_replace($p,['x'=>-9305])],'loot'=>[['item'=>13872,'chance'=>100,'min'=>1,'max'=>3],['item'=>743,'chance'=>25.5,'min'=>1,'max'=>1]]]);
$rows=goBuilderRows(950001,$r);
ck($rows['template']['data0']===CS_COLLECTION_OPEN_LOCK&&$rows['template']['data1']===950001&&$rows['template']['data3']===1,'Native independent chest');
ck(count($rows['gameobject'])===2&&$rows['gameobject'][0]['position_z']===60.125&&$rows['gameobject'][0]['phaseMask']===1,'Exact public placements');
ck(abs($rows['gameobject'][0]['rotation2']-sin(.6))<1e-8,'Facing quaternion');
ck(count($rows['loot'])===2&&$rows['loot'][0]['QuestRequired']===0&&$rows['loot'][0]['Item']===13872,'Ordinary chest loot');
$deco=goBuilderRows(950002,goBuilderRecipe(array_replace($r,['type'=>5,'loot'=>[]])));
ck($deco['template']['type']===5&&$deco['template']['data1']===0&&$deco['loot']===[],'Decoration');
foreach([
 ['type'=>33],['type'=>5],['loot'=>[]],['loot'=>[$r['loot'][0],$r['loot'][0]]],
 ['placements'=>[$p,$p]],['placements'=>[array_replace($p,['map'=>1])]],
 ['sql'=>'not allowed'],['size'=>0],['placements'=>[]]
] as $bad)rejects(fn()=>goBuilderRecipe(array_replace($r,$bad)));
$s=['template'=>cpNormalizeRow($rows['template']),'gameobject'=>[cpNormalizeRow(['guid'=>1]+$rows['gameobject'][0]),cpNormalizeRow(['guid'=>2]+$rows['gameobject'][1])],'scripts'=>[],'conditions'=>[],'loot'=>array_map('cpNormalizeRow',$rows['loot'])];
$live=json_decode(json_encode($s,JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR),true,64,JSON_THROW_ON_ERROR);
$live['gameobject'][0]['areaid']=87;
ck(goBuilderDifference($s,$live)===null,'Same-zone child area correction accepted');
$changed=$live;$changed['gameobject'][0]['position_x']+=1;
ck(str_contains(goBuilderDifference($s,$changed),'position_x'),'External position change rejected');
$changed=$live;$changed['loot'][0]['chance']=50;
ck(goBuilderDifference($s,$changed)==='loot changed','External loot change rejected');
echo "Native game object builder: display resolution, compiler, loot, GPS, type bounds and ownership verified.\n";
