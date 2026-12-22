<?php
// Read-only synthetic dashboard rendering: no real realm or database.
require __DIR__.'/../../source/public/dashboard.php';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function check($v,$m){if(!$v)throw new Exception($m);}
function existsId($t,$c,$id){return true;}
function creatureQuestRefs($id){return [];}
function creatureAssignments($id,$refs,$titles){return [900000=>['title'=>'Secrets at Sundown','studio'=>true]];}
class Result {
    public function __construct(private $v){}
    public function fetchColumn(){return $this->v;}
    public function fetchAll($mode=null){return $this->v;}
}
function q($sql,$args=[]){
    $GLOBALS['queries'][]=$sql;
    if(str_contains($sql,'SELECT id FROM world_bosses')||str_contains($sql,'SELECT * FROM world_bosses'))return new Result([]);
    if(str_contains($sql,'SELECT message FROM audit WHERE'))return new Result(['Created custom creature 900000 from appearance 38','Created custom creature 900001 from appearance 38','Created custom creature 900002 from appearance 38']);
    if(str_contains($sql,'SELECT 1 FROM acore_world.creature'))return new Result(1);
    if(str_contains($sql,'SELECT COUNT(*) FROM audit'))return new Result(12);
    if(str_contains($sql,'SELECT id,message,created FROM audit'))return new Result([['id'=>1,'message'=>'Deleted quest scene snapshot 900001 2/2: SECRETBASE64','created'=>'2026-12-21 23:04:06']]);
    if(str_contains($sql,'SELECT COUNT(*) FROM acore_world.'))return new Result(15);
    throw new Exception('Unexpected query '.$sql);
}
$all=[['id'=>900000,'status'=>'published','payload'=>'{"LogTitle":"Secrets at Sundown"}']];
function render($get){global $all;$GLOBALS['queries']=[];$_GET=$get;ob_start();studio250Dashboard($all);return ob_get_clean();}
$html=render([]);
check(str_contains($html,'id="cs252-monitor"'),'System status is not default');
check(!str_contains($html,'id="recent-activity"')&&!str_contains($html,'class="cs250-grid"'),'Other panes visible');
check(!$GLOBALS['queries'],'Default pane unnecessarily queried summary data');
$html=render(['dashboard_tab'=>'overview']);
check(str_contains($html,'class="cs250-grid"')&&!str_contains($html,'id="cs252-monitor"'),'Overview not isolated');
check(str_contains($html,'<strong>3</strong><small>Quest linked</small>'),'Scene actors not counted');
$html=render(['dashboard_tab'=>'logs','activity_page'=>'2']);
check(str_contains($html,'id="recent-activity"')&&!str_contains($html,'id="cs252-monitor"'),'Logs not isolated');
check(str_contains($html,'dashboard_tab=logs&amp;activity_size=10&amp;activity_page=1'),'Pagination lost selected tab');
check(str_contains($html,'recovery data retained')&&!str_contains($html,'SECRETBASE64'),'Recovery data exposed');
check(str_contains(render(['activity_size'=>'5']),'id="recent-activity"'),'Legacy log URL broken');
check(str_contains(render(['dashboard_tab'=>['bad']]),'id="cs252-monitor"'),'Invalid tab fallback broken');
echo "Dashboard tabs passed\n";
