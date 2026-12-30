<?php
// Read-only synthetic item creation and edit screens.
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid input');return (int)$v;}
function token(){echo '<input type="hidden" name="csrf" value="fixture">';}
function revRead($kind,$id){return null;}
function check($v,$m){if(!$v)throw new Exception($m);}
class Result {
    public function __construct(private $v){}
    public function fetchAll($mode=null){return $this->v;}
    public function fetch($mode=null){return $this->v;}
    public function fetchColumn(){return $this->v;}
}
function q($sql,$args=[]){
    $row=['entry'=>900001,'name'=>'Chest <Test>','description'=>'test','displayid'=>24547,'class'=>4,'subclass'=>2,'Quality'=>3,'InventoryType'=>5,'ItemLevel'=>70,'RequiredLevel'=>60,'maxcount'=>1,'stackable'=>1,'bonding'=>1,'stat_type1'=>4,'stat_value1'=>10];
    if(str_starts_with($sql,'SHOW COLUMNS'))return new Result(array_keys($row));
    if(str_starts_with($sql,'SELECT 1 FROM audit'))return new Result(1);
    if(str_starts_with($sql,'SELECT * FROM'))return new Result($row);
    if(str_starts_with($sql,'SELECT entry,name,displayid'))return new Result([$row]);
    throw new Exception('Unexpected query: '.$sql);
}
require __DIR__.'/../../source/public/item-creator.php';
$_SESSION=[];
function render($get){$_GET=$get;ob_start();icView();return ob_get_clean();}
$html=render(['item_find'=>'chest']);
check(str_contains($html,'Create Item')&&str_contains($html,'1. Choose an appearance'),'Missing matching workflow');
check(str_contains($html,'id="ic-source"')&&str_contains($html,'id="ic-preview-frame"'),'Missing selectable preview');
check(str_contains($html,'Chest &lt;Test&gt; (900001)'),'Missing escaped source');
check(str_contains($html,'name="base" value="0"'),'Scratch template should not inherit source');
check(str_contains($html,'value="ic_create"')&&!str_contains($html,'name="offline" value="1" required')&&str_contains($html,'Save draft'),'New item should save a draft without offline confirmation');
$html=render(['base'=>'900001']);
check(str_contains($html,'name="base" value="900001"')&&str_contains($html,'name="clear_links" value="1" checked'),'Clone context lost');
check(str_contains($html,'Cloning item #900001 — Chest &lt;Test&gt;.'),'Clone title not escaped');
check(str_contains($html,'name="displayid" type="number" value="24547"'),'Clone display incorrect');
check(str_contains($html,'name="stat_value1" type="number" value="10"'),'Clone stats lost');
$html=render(['item_edit'=>'900001','item_find'=>'chest']);
check(str_contains($html,'Edit Item')&&str_contains($html,'value="ic_edit"'),'Editing mode lost');
check(!str_contains($html,'name="offline" value="1" required'),'Draft edit unexpectedly requires offline checkbox');
check(!str_contains($html,'name="clear_links"'),'Edit must not clear inherited links');
echo "Item creator layout passed\n";
