<?php
require __DIR__.'/../../source/public/combat.php';
function check($ok,$n){if(!$ok)throw new Exception('Usage test failed: '.$n);}
function placement($guid,$quest){return ['guid'=>$guid,'payload'=>json_encode(['quest'=>$quest])];}
$one=[['guid'=>10]];
check(csCreatureUsageCounts([],[],[])['contexts']===0,'unused');
check(csCreatureUsageCounts($one,[],[])['contexts']===1,'one spawn');
check(csCreatureUsageCounts($one,[placement(10,900001)],['Studio quest 900001','World quest 900001'])['contexts']===1,'same spawn and same quest');
check(csCreatureUsageCounts([],[],['Studio quest 900001','World quest 900001'])['contexts']===1,'same quest deduplication');
check(csCreatureUsageCounts($one,[placement(null,0)],[])['shared'],'live and draft');
check(csCreatureUsageCounts([], [placement(null,900001),placement(null,900001)],['Studio quest 900001'])['shared'],'two placements in one quest');
check(csCreatureUsageCounts($one,[],['Studio quest 900001'])['shared'],'unlinked spawn and quest');
check(csCreatureUsageCounts([],[],['Studio quest 900001','World quest 900002'])['shared'],'two quests');
$_POST=[];csRequireSharedConfirmation(['shared'=>false]);
try{csRequireSharedConfirmation(['shared'=>true]);throw new LogicException('Expected guard');}catch(Exception $e){check(!($e instanceof LogicException),'confirmation required');}
$_POST=['shared_confirm'=>'1'];csRequireSharedConfirmation(['shared'=>true]);
echo "Shared-template smoke passed\n";
