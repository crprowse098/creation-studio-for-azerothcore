<?php
// Database-free contract and behavior tests for World Collections.
require __DIR__.'/../../source/public/world-collections.php';
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
$refs=['areaMaps'=>[12=>0,87=>0,440=>1,2317=>1,876=>1,3537=>571],'parents'=>[12=>0,87=>12,440=>0,2317=>440,876=>0,3537=>0],'zones'=>[['id'=>12,'name'=>'Elwynn Forest'],['id'=>87,'name'=>'Goldshire'],['id'=>440,'name'=>'Tanaris'],['id'=>2317,'name'=>'South Seas'],['id'=>3537,'name'=>'Borean Tundra']]];
ck(wcZone($refs,0,87)==='0:12','Subarea rolls up to parent zone');
ck(wcPointZone($refs,['map'=>1,'zoneId'=>0,'areaId'=>2317])==='1:440','Subarea-only live spawn');
ck(wcZone($refs,0,2317)===null,'Wrong-map location not accepted');
ck(wcZone($refs,null,-81)===null,'Quest category is not a physical zone');
ck(wcZone($refs,null,876)==='1:876','GM Island map');
ck(!isset(wcCatalog($refs)['0:87'])&&isset(wcCatalog($refs)['0:12']),'Catalog excludes duplicate child areas');
$folder=str_repeat('a',32);$other=str_repeat('b',32);
$state=wcLedger([
 "WC FOLDER $folder ".json_encode(['zone'=>'1:440','name'=>'Hidden Stronghold']),
 "WC MEMBER creature:900005 ".json_encode($folder),
 "WC MEMBER item:900005 ".json_encode($folder),
 "WC MEMBER quest:900006 null",
 "WC FOLDER $other null",
 "WC FOLDER $other ".json_encode(['zone'=>'0:12','name'=>'Old folder']),
 "WC MEMBER quest:900006 ".json_encode($folder),
 "WC FOLDER $folder ".json_encode(['zone'=>'1:440','name'=>'Old name']),
 "WC MEMBER creature:900005 ".json_encode($other),
]);
ck(count($state['folders'])===1&&$state['folders'][$folder]['name']==='Hidden Stronghold','Latest metadata wins; deleted folder cannot reappear');
$rows=[];
wcAdd($rows,'creature',900005,'Guard','published',['1:440','0:12','1:440']);
wcAdd($rows,'item',900005,'Supply','draft');
wcAdd($rows,'quest',900006,'Story','draft');
wcAdd($rows,'portal',920000,'Travel','published',['1:440','0:12']);
wcAdd($rows,'boss',900015,'Boss','draft',['1:440']);
$rows=wcOrganize($rows,$state);$counts=wcCounts($rows);
ck(wcCount($counts,'all')===5,'Type-specific IDs do not collide');
ck(wcCount($counts,'1:440')===4&&wcCount($counts,'map:1')===4,'Counts deduplicate physical and collection placement');
ck(wcCount($counts,'0:12')===2,'Multi-zone creatures and portal endpoints visible in both zones');
ck(wcCount($counts,'folder:'.$folder)===2&&wcCount($counts,'folder:'.$folder,'creature')===1,'Folder membership and per-kind count');
ck(wcCount($counts,'unassigned')===1,'Only unplaced and unassigned creations');
ck(wcMatch($rows['creature:900005'],'map:0','creature'),'Continent and type filtering');
ck(!wcMatch($rows['quest:900006'],'folder:'.$folder),'Tombstone wins');
ck($rows['item:900005']['zones']===[],'Manual folder does not fabricate a physical zone');
ck(wcEditUrl($rows['item:900005'])==='?view=items&item_draft=900005','Item draft editor');
ck(wcEditUrl($rows['portal:920000'])==='?view=portals&portal=920000','Published portal editor');
$state['folders']=[];$again=wcOrganize($rows,$state);ck($again['creature:900005']['zones']===['1:440','0:12']&&$again['item:900005']['scopes']===[],'Deleting a folder does not mutate real locations');
$p=wcParams(['wc_scope'=>'https://example.com','wc_kind'=>'sql','wc_page'=>-3,'wc_size'=>1000]);
ck($p['wc_scope']==='all'&&$p['wc_kind']==='all'&&$p['wc_page']===1&&$p['wc_size']===25,'Only internal validated navigation');
$_GET=['wc_back'=>wcBack(['wc_scope'=>'folder:'.$folder,'wc_kind'=>'creature'])];
ck(wcContext()['wc_scope']==='folder:'.$folder&&str_starts_with(wcUrl(wcContext()),'?view=worldcollections&'),'Return context roundtrip');
$_GET=[];$_POST=[];
echo "World Collections: zone hierarchy, metadata ledger, unique counts, folder isolation, and return context passed.\n";
// Representative inventory fixture: actual metadata paths used by Studio.
class WcFakeResult {
 function __construct(private array $rows){}
 function fetchAll($mode=null){return $this->rows;}
}
function q($sql,$args=[]){
 if(str_contains($sql,"CS COLLECTION LIVE"))return new WcFakeResult(['CS COLLECTION LIVE 900006 {"1":{"entry":900099}}']);
 if(str_contains($sql,"GO STUDIO"))return new WcFakeResult(['GO STUDIO 900098 {"type":10,"quest":900006,"name":"Quest chest"}']);
 if(str_contains($sql,"WC FOLDER"))return new WcFakeResult([]);
 if(str_contains($sql,'FROM acore_world.gameobject_template'))return new WcFakeResult([['entry'=>900099,'name'=>'Collectible'],['entry'=>900098,'name'=>'Quest chest']]);

 if(str_contains($sql,'FROM world_bosses'))return new WcFakeResult([['id'=>900015,'payload'=>json_encode(['combat'=>['name'=>'Boss'],'map'=>1,'zone'=>440]),'guid'=>1]]);
 if(str_contains($sql,"Created custom creature"))return new WcFakeResult(['Created custom creature 900005 from appearance 1','Created custom item 900005 from source 42']);
 if(str_contains($sql,'FROM acore_world.creature_template'))return new WcFakeResult([['entry'=>900005,'name'=>'Guard']]);
 if(str_contains($sql,'FROM acore_world.item_template'))return new WcFakeResult(in_array(13872,$args,true)?[['entry'=>13872,'name'=>'Bundle of Wood']]:[['entry'=>900005,'name'=>'Supply']]);
 if(str_contains($sql,'FROM acore_world.creature WHERE'))return new WcFakeResult([['id'=>900005,'map'=>1,'zoneId'=>440,'areaId'=>2317],['id'=>900005,'map'=>0,'zoneId'=>12,'areaId'=>87]]);
 if(str_contains($sql,'FROM placement_drafts'))return new WcFakeResult([json_encode(['entry'=>900005,'quest'=>900006,'map'=>1,'zone'=>440,'area'=>2317])]);
 if(str_contains($sql,"Pending revision"))return new WcFakeResult(['Pending revision creature 900005: {"base":[]}']);
 throw new RuntimeException('Unexpected SQL: '.$sql);
}
function deployList($kind){return $kind==='creature'?[900007=>['name'=>'Draft guard']]:[];}
function cpRoots(){return [920000=>['recipe'=>['name'=>'Travel','from'=>['map'=>0,'zone'=>12],'to'=>['map'=>1,'zone'=>440],'return'=>true]]];}
function cpDrafts(){return [];}
$inventory=wcInventory([['id'=>900006,'payload'=>json_encode(['LogTitle'=>'Story','QuestSortID'=>12,'RequiredNpcOrGo1'=>900005,'_scene'=>['actors'=>[]],'StartItem'=>900005,'RequiredItemId1'=>13872,'_collections'=>[['slot'=>1,'item'=>13872,'name'=>'Wood bundle','fields'=>[['zone'=>12,'spawns'=>[['x'=>1],['x'=>2]]]]]]]),'status'=>'published']],$refs);
ck(count($inventory)===6,'Owned live, draft, quest, boss and portal inventory');
ck($inventory['creature:900005']['scene_quest']===900006,'Published actor routes through scene');
ck(!empty($inventory['creature:900005']['revision']),'Existing unpublished revision is visible');
ck($inventory['portal:920000']['route']===['0:12','1:440',true],'Linked portal direction');
ck(count($inventory['quest:900006']['zones'])===2,'Quest location inferred from assigned actor');
ck($inventory['item:900005']['zones']===[],'Item location not invented');
echo "World Collections: representative existing draft, owned template, spawn, quest scene, portal and boss inventory passed.\n";

$deps=$inventory['quest:900006']['dependencies'];
ck(isset($deps['creature:900005']['managed'])&&count($deps['creature:900005']['roles'])===2,'One actor leaf with both objective and scene roles');
ck($deps['item:900005']['managed']==='item:900005','Provided custom item is managed');
ck($deps['item:13872']['name']==='Bundle of Wood'&&!isset($deps['item:13872']['managed']),'Stock item is read-only and has actual name');
ck($deps['object:900099']['collection']&&!$deps['object:900099']['planned'],'Live collection uses assigned game object ID');
ck($deps['object:900098']['quest_object'],'Quest-bound object linked from ownership ledger');
$rows=wcOrganize($inventory,['folders'=>[],'members'=>[]]);$idx=wcTreeIndex($rows);$counts=wcCounts($rows);
ck(!isset($idx['1:440']['creature']['creature:900005']),'Quest-only actor is not flattened into zone creature tree');
ck(wcCount($counts,'quest:900006')===3,'Quest counts only real managed creations, not read-only references');
ck(wcCount($counts,'all')===6,'Quest nesting never duplicates total records');
ck(wcMatch($rows['item:900005'],'quest:900006')&&$rows['item:900005']['zones']===[]&&in_array('0:12',$rows['item:900005']['scopes'],true),'Quest item inherits organization without inventing physical position');
$shared=$inventory;wcAdd($shared,'quest',900008,'Another story','draft',['1:876']);
$shared['quest:900008']['dependencies']=['item:900005'=>$deps['item:900005']];
$shared=wcOrganize($shared,['folders'=>[$folder=>['zone'=>'1:440','name'=>'Hidden Stronghold']],'members'=>['quest:900006'=>$folder]]);
ck(wcCount(wcCounts($shared),'all')===7&&wcCount(wcCounts($shared),'quest:900008')===2,'Shared dependency counts once globally, appears under each linked quest');
ck(wcMatch($shared['item:900005'],'folder:'.$folder)&&!$shared['item:900005']['folder'],'Quest folder includes dependencies without changing their direct assignment');
$rows['creature:900005']['public']=true;$idx=wcTreeIndex($rows);
ck(isset($idx['1:440']['creature']['creature:900005']),'Public/shared creature remains independently available in its real zone');
$emptyFolder=str_repeat('c',32);
$mapTree=wcVisibleMaps(wcCatalog($refs),$counts,[]);
ck(!isset($mapTree[571])&&!isset($mapTree[1]['1:876']),'Empty map and zone are hidden');
$mapTree=wcVisibleMaps(wcCatalog($refs),$counts,[$emptyFolder=>['zone'=>'571:3537','name'=>'Future project']]);
ck(isset($mapTree[571]['571:3537']),'Intentionally empty custom folder keeps its zone and map');
$chainRows=[];wcAdd($chainRows,'quest',900050,'First','draft',['0:12']);wcAdd($chainRows,'quest',900040,'Second','draft',['1:440']);wcAdd($chainRows,'quest',900060,'Third','draft',['1:440']);
$chainRows['quest:900050']['chain_links']=[900040];$chainRows['quest:900050']['chain_next']=[900040];
$chainRows['quest:900040']['chain_links']=[900050,900060];$chainRows['quest:900040']['chain_prev']=[900050];$chainRows['quest:900040']['chain_next']=[900060];
$chainRows['quest:900060']['chain_links']=[900040];$chainRows['quest:900060']['chain_prev']=[900040];
$chains=wcChains($chainRows);
ck($chains[900060]['root']===900050&&$chains[900050]['members']===[900050,900040,900060],'Chain order follows story, not numeric IDs');
$chainRows['quest:900060']['chain_links'][]=900050;$chainRows['quest:900060']['chain_next']=[900050];ck(count(wcChains($chainRows)[900040]['members'])===3,'Cycle-safe chain grouping');
$params=wcParams(['wc_scope'=>'quest:900006','wc_parent'=>'0:12','wc_focus'=>'creature:900005']);
ck($params['wc_scope']==='quest:900006'&&$params['wc_focus']==='creature:900005','Internal quest and exact leaf scope');
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function token(){echo '<input type="hidden" name="csrf" value="fixture">';}
function locationRefs(){global $refs;return $refs;}
$_GET=['wc_scope'=>'quest:900006','wc_parent'=>'0:12'];$_SESSION=[];
ob_start();wcView([['id'=>900006,'payload'=>json_encode(['LogTitle'=>'Story','QuestSortID'=>12,'RequiredNpcOrGo1'=>900005,'StartItem'=>900005,'RequiredItemId1'=>13872,'_scene'=>[]]),'status'=>'published']]);$html=ob_get_clean();
ck(str_contains($html,'data-wc-branch="0:12/quest:900006"'),'Actual expandable quest branch rendered');
ck(str_contains($html,'Bundle of Wood')&&str_contains($html,'Existing reference'),'Stock dependency visible on quest overview');
ck(!str_contains($html,'data-wc-branch="map:571"')&&!str_contains($html,'data-wc-branch="1:876"'),'Actual HTML omits empty map and zone');
ck(strpos($html,'id="wc-new-folder"')>strpos($html,'id="wc-tree"')&&strpos($html,'id="wc-new-folder"')<strpos($html,'id="wc-resizer"'),'New collection anchored in tree');
ck(!str_contains($html,'value="item:13872"'),'Stock references are never bulk-selectable');
$tree=substr($html,strpos($html,'id="wc-tree"'),strpos($html,'id="wc-new-folder"')-strpos($html,'id="wc-tree"'));
ck(str_contains($tree,'Creatures')&&str_contains($tree,'Objects')&&str_contains($tree,'Story'),'Quest and category navigation visible');
ck(!str_contains($tree,'Bundle of Wood')&&!str_contains($tree,'Draft guard')&&!str_contains($tree,'>Guard<')&&!str_contains($tree,'Browse all'),'Individual dependency and creation names are not tree leaves');
echo "World Collections Preview 3: quest dependencies, unique counts, public sharing, empty branches, chain order, and HTML rendering passed.\n";
