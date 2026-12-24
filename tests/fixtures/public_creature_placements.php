<?php
// Synthetic SQL contract: any unexpected phase allocation or write fails.
class PublicSpawnResult {
    public function __construct(private $value){}
    public function fetchColumn(){return $this->value;}
    public function fetchAll($mode=null){return $this->value;}
}
function q($sql,$args=[]){
    if(str_starts_with($sql,'SELECT * FROM placement_drafts'))return new PublicSpawnResult([]);
    if(str_starts_with($sql,'SELECT entry FROM acore_world.creature_template'))return new PublicSpawnResult($args[0]);
    if(str_contains($sql,'JOIN acore_world.creature c ON c.guid=p.guid')){
        if($args[0]!==$args[1])throw new Exception('Incorrect entry binding');
        return new PublicSpawnResult($args[0]===900001?1:false);
    }
    throw new Exception('Unexpected query (public objectives must not allocate phase): '.$sql);
}
function csSceneValidateQuest($id,$d,$rs){return null;}
require __DIR__.'/../../source/public/encounters.php';
if(csPrivateObjectiveEntries(['RequiredNpcOrGo1'=>900001,'RequiredNpcOrGo2'=>103,'RequiredNpcOrGo3'=>-900001])!==[])throw new Exception('Public/stock/object objectives incorrectly require private placements');
if(csPrivateObjectiveEntries(['RequiredNpcOrGo1'=>900002])!==[900002=>true])throw new Exception('Missing public spawn was accepted');
csPublishEncounters(900100,['RequiredNpcOrGo1'=>900001,'RequiredNpcOrGo2'=>103]);
try {
    csPublishEncounters(900100,['RequiredNpcOrGo1'=>900002]);
    throw new LogicException('Missing placement accepted');
}catch(Exception $e){
    if(!str_contains($e->getMessage(),'Publish a public spawn'))throw $e;
}
echo 'ok';
