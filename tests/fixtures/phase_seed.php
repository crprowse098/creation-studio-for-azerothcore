<?php
// No real database: model the seed row and forbid unrecognized queries.
class SeedResult{
    function __construct(public $r){}
    function fetch($mode=null){return $this->r;}
    function fetchColumn(){return $this->r;}
}
function q($sql,$args=[]){
    global $seed,$inserts,$audits,$orphan;
    if(str_starts_with($sql,'SELECT * FROM acore_world.spell_dbc'))return new SeedResult($seed);
    if(str_starts_with($sql,'SELECT 1 FROM acore_world.spell_area'))return new SeedResult($orphan);
    if($sql==='INSERT seed'){$inserts++;$seed=array_combine(array_keys(csPhaseSeedRecipe()),$args);return new SeedResult(true);}
    if(str_starts_with($sql,'INSERT INTO audit')){$audits++;return new SeedResult(true);}
    throw new Exception('Unexpected query: '.$sql);
}
function insertSql($table,$r){if($table!=='spell_dbc')throw new Exception('Unexpected insert');return 'INSERT seed';}
require __DIR__.'/../../source/public/encounters.php';
$seed=false;$orphan=false;$inserts=0;$audits=0;
[$s,$used]=csPhaseSeed($argv[1]);
if($inserts!==1||$audits!==1||$s!==csPhaseSeedRecipe()||$used!==(1<<18))throw new Exception('First seed provisioning failed');
csPhaseSeed($argv[1]);
if($inserts!==1||$audits!==1)throw new Exception('Existing seed rewritten');
$seed['Effect_1']=0;
try{csPhaseSeed($argv[1]);throw new Error('Changed seed accepted');}
catch(Exception $e){if(!str_contains($e->getMessage(),'differs'))throw $e;}
if($inserts!==1||$audits!==1)throw new Exception('Changed seed rewritten');
$seed=false;$orphan=true;
try{csPhaseSeed($argv[1]);throw new Error('Orphan seed accepted');}
catch(Exception $e){if(!str_contains($e->getMessage(),'spell_area'))throw $e;}
if($inserts!==1||$audits!==1)throw new Exception('Orphan seed overwritten');
echo 'ok';
