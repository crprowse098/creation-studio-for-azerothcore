<?php
function ck($value,$message){if(!$value)throw new RuntimeException($message);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
class FakeRows {
 function __construct(public $rows,public $count=0){}
 function fetchColumn(){return $this->count;}
 function fetchAll($mode){return $this->rows;}
}
function q($sql,$args=[]){
 ck(str_contains($sql,'FROM acore_world.item_template'),'Read only item search');
 if(str_starts_with($sql,'SELECT COUNT(*)'))return new FakeRows([],622);
 ck(preg_match('/ORDER BY name,entry LIMIT (\d+) OFFSET (\d+)$/',$sql,$m),'Bounded sorted query');
 $rows=[];for($i=0;$i<(int)$m[1];$i++)$rows[]=['entry'=>(int)$m[2]+$i+1];
 return new FakeRows($rows);
}
require __DIR__.'/../../source/public/npc-services.php';
require __DIR__.'/../../source/public/item-creator.php';
require __DIR__.'/../../source/public/item-tooltip.php';
$p=csNpcSearchPage(['npc_vendor_search'=>'test','limit'=>'322']);
ck(count($p['items'])===322&&$p['total']===622&&$p['target']===322&&!$p['has_more'],'Custom max');
$p=csNpcSearchPage(['limit'=>'all']);ck(count($p['items'])===500&&$p['has_more'],'All first batch');
$p=csNpcSearchPage(['limit'=>'all','offset'=>'500']);ck(count($p['items'])===122&&!$p['has_more'],'All second batch');
foreach([['limit'=>'-1'],['limit'=>['all']],['offset'=>'-1'],['category'=>['all']]] as $request){
 $failed=false;try{csNpcSearchPage($request);}catch(Throwable $e){$failed=true;}ck($failed,'Invalid search rejected');
}
$r=['entry'=>900001,'name'=>'Example <literal>','Quality'=>4,'class'=>2,'subclass'=>7,'InventoryType'=>13,'bonding'=>2,'dmg_min1'=>10,'dmg_max1'=>30,'delay'=>2000,'stat_type1'=>7,'stat_value1'=>25,'socketColor_1'=>2,'socketBonus'=>5,'spellid_1'=>42,'spelltrigger_1'=>1,'RequiredLevel'=>80,'BuyPrice'=>12345,'SellPrice'=>100,'description'=>'A test item'];
$d=csItemTooltipData($r,[42=>['name'=>'Example aura','description'=>'Example effect.']],['socket_bonus'=>'+5 Example']);
ck($d['entry']===900001&&$d['quality']===4&&$d['buy']===12345&&$d['name']==='Example <literal>','Item identity and quality');
$t=implode("\n",array_column($d['lines'],'text'));
foreach(['Binds when equipped','10.0 base DPS','+25 Stamina','Red Socket','Socket bonus: +5 Example','Equip: Example aura','Requires level 80','A test item'] as $needle)ck(str_contains($t,$needle),'Missing tooltip line: '.$needle);
$d=csItemTooltipData(['entry'=>100,'name'=>'Example gem','GemProperties'=>6],[],['gem_color'=>10,'gem_effect'=>'+20 Example']);
$t=implode("\n",array_column($d['lines'],'text'));ck(str_contains($t,'Purple gem')&&str_contains($t,'+20 Example'),'Actual gem effects');
echo "Vendor search pagination and local item tooltip smoke passed.\n";
