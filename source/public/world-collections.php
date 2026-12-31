<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE.
// Organization only. All collection state lives in the Studio audit ledger, never in the world database.
function wcKinds(){return ['quest'=>'Quests','creature'=>'Creatures','item'=>'Items','boss'=>'World Bosses','portal'=>'Portals','object'=>'Objects'];}
function wcName($kind){return ['quest'=>'Quest','creature'=>'Creature','item'=>'Item','boss'=>'World Boss','portal'=>'Portal','object'=>'Object'][$kind]??'Creation';}
function wcKey($kind,$id){return $kind.':'.(int)$id;}
function wcValidKey($key){return is_string($key)&&preg_match('/^(quest|creature|item|boss|portal|object):9[0-9]{5}$/D',$key);}
function wcFolderId($id){return is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id);}
function wcLedger($rows){
 $out=['folders'=>[],'members'=>[]];$seen=[];
 foreach($rows as $row){
  if(!preg_match('/^WC (FOLDER|MEMBER) ([a-z0-9:]+) /D',$row,$m))continue;
  $type=$m[1]==='FOLDER'?'folders':'members';$key=$m[2];
  if(($type==='folders'&&!wcFolderId($key))||($type==='members'&&!wcValidKey($key)))continue;
  if(isset($seen[$type][$key]))continue;$seen[$type][$key]=true;
  $v=json_decode(substr($row,strlen($m[0])),true);
  if($type==='folders'&&is_array($v)&&is_string($v['name']??null)&&is_string($v['zone']??null)&&preg_match('/^[0-9]{1,5}:[0-9]{1,5}$/D',$v['zone']))$out[$type][$key]=$v;
  if($type==='members'&&wcFolderId($v))$out[$type][$key]=$v;
 }
 return $out;
}
function wcState(){return wcLedger(q("SELECT message FROM audit WHERE message LIKE 'WC FOLDER %' OR message LIKE 'WC MEMBER %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN));}
function wcWrite($type,$key,$value){q('INSERT INTO audit(message) VALUES (?)',['WC '.$type.' '.$key.' '.json_encode($value,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE)]);}
function wcLock(){q('SELECT id FROM studio_installation_identity WHERE id=1 FOR UPDATE')->fetchColumn();}
function wcForget($kind,$id){
 $key=wcKey($kind,$id);
 if(!wcValidKey($key))return;
 wcLock();
 // No new metadata row for a creation that has never been organized.
 $prefix="WC MEMBER $key ";
 $raw=q('SELECT message FROM audit WHERE message LIKE ? ORDER BY id DESC LIMIT 1',[$prefix.'%'])->fetchColumn();
 if($raw!==false&&json_decode(substr($raw,strlen($prefix)),true)!==null)wcWrite('MEMBER',$key,null);
}
function wcZone($refs,$map,$zone){
 if(!is_numeric($zone)||(int)$zone<=0)return null;$zone=(int)$zone;
 $maps=$refs['areaMaps']??[];$maps[876]=$maps[876]??1;$parents=$refs['parents']??[];
 if(isset($maps[$zone])){if($map!==null&&(int)$maps[$zone]!== (int)$map)return null;$map=(int)$maps[$zone];}
 if($map===null||!is_numeric($map)||(int)$map<0)return null;$map=(int)$map;
 $seen=[];while(($parent=(int)($parents[$zone]??0))>0&&isset($maps[$parent])&&(int)$maps[$parent]===$map){
  if(isset($seen[$zone]))return null;$seen[$zone]=true;$zone=$parent;
 }
 return "$map:$zone";
}
function wcPointZone($refs,$p){
 if(!is_array($p))return null;
 $map=$p['map']??null;if($map!==null&&(!is_numeric($map)||(int)$map<0))return null;
 $z=wcZone($refs,$map,$p['zone']??$p['zoneId']??0);
 return $z??wcZone($refs,$map,$p['area']??$p['areaId']??0);
}
function wcMapName($refs,$id){
 $stock=[0=>'Eastern Kingdoms',1=>'Kalimdor',530=>'Outland',571=>'Northrend'];
 $n=$refs['maps'][$id]??null;
 return $stock[$id]??(is_string($n)?$n:'Map '.$id);
}
function wcCatalog($refs){
 $names=[];foreach($refs['zones']??[] as $z)if(is_array($z)&&isset($z['id'],$z['name']))$names[(int)$z['id']]=(string)$z['name'];
 $names[876]=$names[876]??'GM Island';$refs['areaMaps'][876]=$refs['areaMaps'][876]??1;
 $zones=[];foreach($refs['areaMaps']??[] as $id=>$map){
  $key=wcZone($refs,$map,$id);if(!$key||$key!==((int)$map).':'.((int)$id))continue;
  $zones[$key]=['map'=>(int)$map,'name'=>$names[$id]??('Area '.$id)];
 }return $zones;
}
function wcAdd(&$rows,$kind,$id,$name,$status,$zones=[]){
 $key=wcKey($kind,$id);if(!wcValidKey($key))return;
 $rows[$key]=['key'=>$key,'kind'=>$kind,'id'=>(int)$id,'name'=>(string)$name,'status'=>$status,'zones'=>array_values(array_unique(array_filter($zones)))];
}
function wcAddZone(&$rows,$key,$zone){if($zone&&isset($rows[$key])&&!in_array($zone,$rows[$key]['zones'],true))$rows[$key]['zones'][]=$zone;}
// Read-only relationship index. Managed rows keep their real IDs; references
// and not-yet-published collection recipes never become assignable creations.
function wcDependency(&$deps,$qid,$kind,$id,$role,$extra=[]){
 if($qid<900000||$qid>999999||($id<=0&&!isset($extra['key'])))return;
 $key=$extra['key']??wcKey($kind,$id);
 if(!isset($deps[$qid][$key]))$deps[$qid][$key]=['kind'=>$kind,'id'=>$id,'roles'=>[]]+$extra;
 else $deps[$qid][$key]=array_replace($deps[$qid][$key],$extra);
 if(!in_array($role,$deps[$qid][$key]['roles'],true))$deps[$qid][$key]['roles'][]=$role;
}
function wcQuestDependencies(&$deps,$qid,$p,$pending=false){
 $tag=$pending?' (pending)':'';
 foreach(['starter'=>'Quest giver','ender'=>'Turn-in NPC'] as $field=>$role)wcDependency($deps,$qid,'creature',(int)($p[$field]??0),$role.$tag);
 for($i=1;$i<=4;$i++){
  $id=(int)($p['RequiredNpcOrGo'.$i]??0);
  wcDependency($deps,$qid,$id<0?'object':'creature',abs($id),'Objective '.$i.$tag);
 }
 wcDependency($deps,$qid,'item',(int)($p['StartItem']??0),'Provided item'.$tag);
 foreach(['RequiredItemId'=>[6,'Required item'],'RewardItem'=>[4,'Reward'],'RewardChoiceItemID'=>[6,'Choice reward']] as $field=>[$n,$role])
  for($i=1;$i<=$n;$i++)wcDependency($deps,$qid,'item',(int)($p[$field.$i]??0),$role.$tag);
}
function wcQuestLinks($p){
 $out=[];foreach(['PrevQuestID','NextQuestID','RewardNextQuest'] as $f){$id=abs((int)($p[$f]??0));if($id>=900000&&$id<=999999)$out[]=$id;}return array_values(array_unique($out));
}
function wcAuditLatest($lines,$prefix){
 $out=[];$seen=[];foreach($lines as $line){
  if(!preg_match('/^'.preg_quote($prefix,'/').'([0-9]{6}) /D',$line,$m))continue;
  $id=(int)$m[1];if(isset($seen[$id]))continue;$seen[$id]=true;
  $v=json_decode(substr($line,strlen($m[0])),true);if(is_array($v))$out[$id]=$v;
 }return $out;
}
function wcCollectionDependencies(&$deps,$qid,$p,$live,$pending=false){
 foreach($p['_collections']??[] as $c){
  $slot=(int)($c['slot']??0);if($slot<1||$slot>6)continue;
  $id=(int)($live[$slot]['entry']??0);
  $count=0;foreach($c['fields']??[] as $f)$count+=count($f['spawns']??[]);
  $role=($pending?'Pending layout':'Collection field').' · '.$count.' placement'.($count===1?'':'s');
  wcDependency($deps,$qid,'object',$id,$role,['key'=>$id?wcKey('object',$id):'collection:'.$slot,'name'=>$c['name']??'Collectible','collection'=>true,'planned'=>!$id]);
  wcDependency($deps,$qid,'item',(int)($c['item']??0),'Collected item'.($pending?' (pending)':''));
 }
}
function wcResolveDependencies(&$rows,$deps,$names){
 foreach($deps as $qid=>$list){
  $qkey=wcKey('quest',$qid);if(!isset($rows[$qkey]))continue;
  $resolved=[];
  foreach($list as $key=>$d){
   $managed=$key;
   if($d['kind']==='creature'&&isset($rows[wcKey('boss',$d['id'])]))$managed=wcKey('boss',$d['id']);
   if($d['kind']==='object'&&!empty($d['id'])&&isset($rows[wcKey('portal',$d['id'])]))$managed=wcKey('portal',$d['id']);
   if(isset($rows[$managed])){
    $d['kind']=$rows[$managed]['kind'];$d['name']=$rows[$managed]['name'];$d['managed']=$managed;
    // Multiple ways of referring to the same template only create one leaf.
    $key=$managed;
    if(in_array($d['kind'],['creature','boss'],true))foreach($rows[$managed]['zones'] as $z)wcAddZone($rows,$qkey,$z);
   }else{
    $d['name']=$d['name']??$names[$d['kind']][$d['id']]??(ucfirst($d['kind']).' #'.$d['id']);
    $d['missing']=empty($d['planned'])&&!isset($names[$d['kind']][$d['id']]);
   }
   if(isset($resolved[$key]))$d['roles']=array_values(array_unique(array_merge($resolved[$key]['roles'],$d['roles'])));
   $resolved[$key]=$d;
  }
  $rows[$qkey]['dependencies']=$resolved;
 }
}
// Connected components of existing Studio chain links, not guessed by title or ID.
function wcChains($rows){
 $adj=[];$incoming=[];$forward=[];
 foreach($rows as $r)if($r['kind']==='quest'){
  $id=$r['id'];$adj[$id]??=[];
  foreach($r['chain_links']??[] as $to)if($to!==$id&&isset($rows[wcKey('quest',$to)])){$adj[$id][$to]=true;$adj[$to][$id]=true;}
  foreach($r['chain_next']??[] as $to)if($to!==$id&&isset($rows[wcKey('quest',$to)])){$incoming[$to]=true;$forward[$id][$to]=true;}
  foreach($r['chain_prev']??[] as $from)if($from!==$id&&isset($rows[wcKey('quest',$from)])){$incoming[$id]=true;$forward[$from][$id]=true;}
 }
 $groups=[];$seen=[];ksort($adj);
 foreach($adj as $id=>$neighbors){
  if(isset($seen[$id]))continue;$queue=[$id];$seen[$id]=true;$members=[];
  for($i=0;$i<count($queue);$i++){$n=$queue[$i];$members[]=$n;foreach(array_keys($adj[$n]??[]) as $next)if(!isset($seen[$next])){$seen[$next]=true;$queue[]=$next;}}
  if(count($members)<2)continue;sort($members,SORT_NUMERIC);$roots=array_values(array_filter($members,fn($n)=>!isset($incoming[$n])));$root=$roots[0]??$members[0];
  // Follow explicit next/previous links in story order, then disconnected
  // branches or cycles in stable ID order. Never recurse through a cycle.
  $ordered=[];$visited=[];$starts=array_values(array_unique(array_merge([$root],$roots,$members)));
  foreach($starts as $start){
   $todo=[$start];for($j=0;$j<count($todo);$j++){
    $n=$todo[$j];if(isset($visited[$n]))continue;$visited[$n]=true;$ordered[]=$n;
    $next=array_keys($forward[$n]??[]);sort($next,SORT_NUMERIC);foreach($next as $v)if(!isset($visited[$v]))$todo[]=$v;
   }
  }
  foreach($members as $n)$groups[$n]=['root'=>$root,'members'=>$ordered,'name'=>$rows[wcKey('quest',$root)]['name']];
 }return $groups;
}

function wcInventory($all,$refs){
 $rows=[];$deps=[];$payloads=[];$bossIds=[];$sceneQuests=[];
 foreach($all as $r){
  $p=json_decode($r['payload'],true);if(!is_array($p))continue;$id=(int)$r['id'];$zones=[];if(is_array($p['_scene']??null)||is_array($p['_pending_revision']['_scene']??null))$sceneQuests[$id]=$r['status'];
  $payloads[$id]=$p;wcQuestDependencies($deps,$id,$p);
  if(is_array($p['_pending_revision']??null))wcQuestDependencies($deps,$id,$p['_pending_revision'],true);
  foreach([$p,$p['_pending_revision']??[]] as $version){
   $zones[]=wcZone($refs,null,$version['QuestSortID']??0);
   foreach(['starter','ender'] as $role)$zones[]=wcPointZone($refs,['map'=>$version[$role.'_loc_map']??null,'zone'=>$version[$role.'_loc_zone']??0,'area'=>$version[$role.'_loc_area']??0]);
   foreach($version['_collections']??[] as $c)foreach($c['fields']??[] as $f)$zones[]=wcZone($refs,null,$f['zone']??0);
  }
  wcAdd($rows,'quest',$id,$p['LogTitle']??('Quest '.$id),$r['status'],$zones);
  $qkey=wcKey('quest',$id);if(!isset($rows[$qkey]))continue;
  $effective=$p['_pending_revision']??$p;
  $rows[$qkey]['chain_links']=wcQuestLinks($effective);
  $rows[$qkey]['chain_next']=array_filter([(int)($effective['NextQuestID']??0),(int)($effective['RewardNextQuest']??0)]);
  $rows[$qkey]['chain_prev']=array_filter([abs((int)($effective['PrevQuestID']??0))]);
  if(isset($p['_pending_revision']))$rows[$qkey]['revision']=true;
 }
 foreach(q('SELECT id,payload,guid FROM world_bosses')->fetchAll(PDO::FETCH_ASSOC) as $r){
  $p=json_decode($r['payload'],true);if(!is_array($p))continue;$id=(int)$r['id'];$bossIds[$id]=true;
  wcAdd($rows,'boss',$id,$p['combat']['name']??$p['name']??('World Boss '.$id),$r['guid']?'published':'draft',[wcPointZone($refs,$p)]);
 }
 $owned=['creature'=>[],'item'=>[]];
 foreach(q("SELECT message FROM audit WHERE message LIKE 'Created custom creature % from appearance %' OR message LIKE 'Created custom item % from source %'")->fetchAll(PDO::FETCH_COLUMN) as $msg)
  if(preg_match('/^Created custom (creature|item) (9[0-9]{5}) from (?:appearance|source) [0-9]+$/D',$msg,$m))$owned[$m[1]][(int)$m[2]]=true;
 foreach(['creature','item'] as $kind){
  if($kind==='creature')$owned[$kind]=array_diff_key($owned[$kind],$bossIds);
  $table=$kind==='creature'?'creature_template':'item_template';
  foreach(array_chunk(array_keys($owned[$kind]),500) as $ids){
   foreach(q("SELECT entry,name FROM acore_world.$table WHERE entry IN (".implode(',',array_fill(0,count($ids),'?')).')',$ids)->fetchAll(PDO::FETCH_ASSOC) as $r)
    wcAdd($rows,$kind,$r['entry'],$r['name'],'published');
  }
  foreach(deployList($kind) as $id=>$r)if(!isset($rows[wcKey($kind,$id)])&&($kind!=='creature'||!isset($bossIds[$id])))
   wcAdd($rows,$kind,$id,$r['name']??$r['row']['name']??(wcName($kind).' '.$id),'draft');
 }
 // Bulk read spawn locations, including multiple zones. Owned template IDs only.
 $creatures=[];foreach($rows as $r)if(in_array($r['kind'],['creature','boss'],true))$creatures[$r['id']]=$r['key'];
 foreach(array_chunk(array_keys($creatures),500) as $ids){
  foreach(q("SELECT DISTINCT id,map,zoneId,areaId FROM acore_world.creature WHERE id IN (".implode(',',array_fill(0,count($ids),'?')).')',$ids)->fetchAll(PDO::FETCH_ASSOC) as $r)
   wcAddZone($rows,$creatures[$r['id']],wcPointZone($refs,$r));
 }
 foreach(q('SELECT payload FROM placement_drafts')->fetchAll(PDO::FETCH_COLUMN) as $raw){
  $p=json_decode($raw,true);if(!is_array($p))continue;$zone=wcPointZone($refs,$p);
  $id=(int)($p['entry']??0);$qid=(int)($p['quest']??0);
  if(isset($creatures[$id]))wcAddZone($rows,$creatures[$id],$zone);
  if($qid&&isset($rows[wcKey('quest',$qid)])){
   wcAddZone($rows,wcKey('quest',$qid),$zone);wcDependency($deps,$qid,'creature',$id,isset($sceneQuests[$qid])?'Scene actor':'Quest placement');
   if(($sceneQuests[$qid]??null)==='published'&&isset($creatures[$id]))$rows[$creatures[$id]]['scene_quest']=$qid;
  }elseif(!$qid&&isset($creatures[$id]))$rows[$creatures[$id]]['public']=true;
 }
 $portalRoots=cpRoots();$portalDrafts=cpDrafts();
 foreach($portalRoots as $id=>$r){$p=$r['recipe'];wcAdd($rows,'portal',$id,$p['name']??('Portal '.$id),'published',[wcPointZone($refs,$p['from']??[]),wcPointZone($refs,$p['to']??[])]);$rows[wcKey('portal',$id)]['route']=[wcPointZone($refs,$p['from']??[]),wcPointZone($refs,$p['to']??[]),!empty($p['return'])];}
 foreach($portalDrafts as $id=>$r){$p=$r['recipe'];if(!isset($rows[wcKey('portal',$id)])){wcAdd($rows,'portal',$id,$p['name']??('Portal '.$id),'draft',[wcPointZone($refs,$p['from']??[]),wcPointZone($refs,$p['to']??[])]);$rows[wcKey('portal',$id)]['route']=[wcPointZone($refs,$p['from']??[]),wcPointZone($refs,$p['to']??[]),!empty($p['return'])];}}
 // Quest-owned collection objects and other explicitly quest-bound game objects.
 $live=wcAuditLatest(q("SELECT message FROM audit WHERE message LIKE 'CS COLLECTION LIVE %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN),'CS COLLECTION LIVE ');
 foreach($payloads as $qid=>$p){
  wcCollectionDependencies($deps,$qid,$p,$live[$qid]??[]);
  if(isset($p['_pending_revision']['_collections'])&&$p['_pending_revision']['_collections']!==($p['_collections']??[]))
   wcCollectionDependencies($deps,$qid,$p['_pending_revision'],[],true);
 }
 $objects=wcAuditLatest(q("SELECT message FROM audit WHERE message LIKE 'GO STUDIO %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN),'GO STUDIO ');
 foreach($objects as $id=>$o)if(!empty($o['builder'])&&empty($o['deleted'])){
  $recipe=$o['recipe'];wcAdd($rows,'object',$id,$recipe['name'],'published',array_map(fn($p)=>wcPointZone($refs,$p),$recipe['placements']));$rows[wcKey('object',$id)]['public']=true;
 }
 foreach(deployList('object') as $id=>$d){
  $recipe=$d['recipe'];$key=wcKey('object',$id);
  if(isset($rows[$key]))$rows[$key]['revision']=true;
  else{wcAdd($rows,'object',$id,$recipe['name'],'draft',array_map(fn($p)=>wcPointZone($refs,$p),$recipe['placements']));$rows[$key]['public']=true;}
 }
 foreach($objects as $id=>$o)if(empty($o['portal'])&&empty($o['deleted'])&&!empty($o['quest']))wcDependency($deps,(int)$o['quest'],'object',$id,'Quest-owned object',['name'=>$o['name']??'Quest object','quest_object'=>true]);
 foreach($portalRoots+$portalDrafts as $id=>$r)if(!empty($r['recipe']['quest']))wcDependency($deps,(int)$r['recipe']['quest'],'portal',(int)$id,'Unlocks after quest');
 // Batch lookup existing reference names only; never grant them Studio ownership.
 $needed=[];foreach($deps as $list)foreach($list as $key=>$d)if($d['id']>0&&in_array($d['kind'],['creature','item','object'],true)&&!isset($rows[$key])&&!($d['kind']==='creature'&&isset($rows[wcKey('boss',$d['id'])])))$needed[$d['kind']][$d['id']]=true;
 $names=[];foreach(['creature'=>'creature_template','item'=>'item_template','object'=>'gameobject_template'] as $kind=>$table)
  foreach(array_chunk(array_keys($needed[$kind]??[]),500) as $ids)
   foreach(q("SELECT entry,name FROM acore_world.$table WHERE entry IN (".implode(',',array_fill(0,count($ids),'?')).')',$ids)->fetchAll(PDO::FETCH_ASSOC) as $r)$names[$kind][(int)$r['entry']]=$r['name'];
 // Match the latest revision record without repeated per-row database queries.
 $seen=[];
 foreach(q("SELECT message FROM audit WHERE message LIKE 'Pending revision %' OR message LIKE 'PORTAL REVISION %' ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN) as $msg){
  if(preg_match('/^Pending revision (creature|item|worldboss) (9[0-9]{5}): /',$msg,$m))$key=wcKey($m[1]==='worldboss'?'boss':$m[1],$m[2]);
  elseif(preg_match('/^PORTAL REVISION (9[0-9]{5}) /',$msg,$m))$key=wcKey('portal',$m[1]);
  else continue;
  if(isset($seen[$key]))continue;$seen[$key]=true;
  $revision=json_decode(substr($msg,strlen($m[0])),true);
  if(isset($rows[$key])&&is_array($revision)){
   $rows[$key]['revision']=true;
   if($rows[$key]['kind']==='portal'&&!empty($revision['recipe']['quest']))wcDependency($deps,(int)$revision['recipe']['quest'],'portal',$rows[$key]['id'],'Unlocks after quest (pending)');
  }
 }
 wcResolveDependencies($rows,$deps,$names);
 return $rows;
}
function wcOrganize($rows,$state){
 foreach($rows as $key=>&$r){
  $folder=$state['members'][$key]??null;$r['folder']=isset($state['folders'][$folder??''])?$folder:null;
  $r['scopes']=$r['zones'];
  if($r['folder'])$r['scopes'][]=$state['folders'][$r['folder']]['zone'];
  $r['scopes']=array_values(array_unique($r['scopes']));$r['own_scopes']=$r['scopes'];
 }unset($r);
 foreach($rows as &$r){$r['quest_links']=[];$r['quest_folders']=[];}unset($r);
 foreach($rows as $q)if($q['kind']==='quest')foreach($q['dependencies']??[] as $d){
  $key=$d['managed']??'';if(!isset($rows[$key]))continue;
  $rows[$key]['quest_links'][]=$q['id'];
  if($q['folder'])$rows[$key]['quest_folders'][]=$q['folder'];
  $rows[$key]['scopes']=array_values(array_unique(array_merge($rows[$key]['scopes'],$q['scopes'])));
 }
 return $rows;
}
function wcMatch($r,$scope,$kind='all'){
 if($kind!=='all'&&$r['kind']!==$kind)return false;
 if($scope==='all')return true;
 if(str_starts_with($scope,'quest:'))return $r['key']===$scope||in_array((int)substr($scope,6),$r['quest_links']??[],true);
 if($scope==='unassigned')return !$r['scopes'];
 if(str_starts_with($scope,'folder:'))return $r['folder']===substr($scope,7)||in_array(substr($scope,7),$r['quest_folders']??[],true);
 if(str_starts_with($scope,'map:')){foreach($r['scopes'] as $s)if(str_starts_with($s,substr($scope,4).':'))return true;return false;}
 return in_array($scope,$r['scopes'],true);
}
function wcCounts($rows){
 $counts=[];foreach($rows as $r){
  $scopes=['all'];if(!$r['scopes'])$scopes[]='unassigned';
  if($r['folder'])$scopes[]='folder:'.$r['folder'];
  if($r['kind']==='quest')$scopes[]=$r['key'];
  foreach($r['quest_links']??[] as $qid)$scopes[]=wcKey('quest',$qid);
  foreach($r['quest_folders']??[] as $fid)$scopes[]='folder:'.$fid;
  foreach($r['scopes'] as $z){$scopes[]=$z;$scopes[]='map:'.explode(':',$z)[0];}
  foreach(array_unique($scopes) as $s){$counts[$s]['all']=($counts[$s]['all']??0)+1;$k=$r['kind'];$counts[$s][$k]=($counts[$s][$k]??0)+1;}
 }return $counts;
}
function wcCount($counts,$scope,$kind='all'){return $counts[$scope][$kind]??0;}
function wcParams($src){
 $scope=is_string($src['wc_scope']??null)?$src['wc_scope']:'all';
 if(!preg_match('/^(all|unassigned|map:[0-9]{1,5}|[0-9]{1,5}:[0-9]{1,5}|folder:[a-f0-9]{32}|quest:9[0-9]{5})$/D',$scope))$scope='all';
 $kind=is_string($src['wc_kind']??null)&&isset(wcKinds()[$src['wc_kind']])?$src['wc_kind']:'all';
 $find=is_string($src['wc_find']??null)?substr($src['wc_find'],0,120):'';
 $status=in_array($src['wc_status']??'', ['draft','published'],true)?$src['wc_status']:'all';
 $sort=in_array($src['wc_sort']??'', ['name','id','kind','status'],true)?$src['wc_sort']:'name';
 $size=in_array((int)($src['wc_size']??0),[10,25,50,100],true)?(int)$src['wc_size']:25;
 $page=max(1,min(100000,(int)($src['wc_page']??1)));
 $parent=is_string($src['wc_parent']??null)&&preg_match('/^(unassigned|[0-9]{1,5}:[0-9]{1,5}|folder:[a-f0-9]{32})$/D',$src['wc_parent'])?$src['wc_parent']:'';
 $focus=wcValidKey($src['wc_focus']??null)?$src['wc_focus']:'';
 $direct=($src['wc_direct']??'')==='1'?'1':'';
 return ['wc_scope'=>$scope,'wc_kind'=>$kind,'wc_find'=>$find,'wc_status'=>$status,'wc_sort'=>$sort,'wc_size'=>$size,'wc_page'=>$page,'wc_parent'=>$parent,'wc_focus'=>$focus,'wc_direct'=>$direct];
}
function wcUrl($p=[]){return '?'.http_build_query(['view'=>'worldcollections']+wcParams($p),'','&',PHP_QUERY_RFC3986);}
function wcBack($p){return http_build_query(wcParams($p),'','&',PHP_QUERY_RFC3986);}
function wcContext(){
 $raw=$_POST['wc_back']??$_GET['wc_back']??null;
 if(!is_string($raw)||strlen($raw)>2048)return null;
 parse_str($raw,$p);if(!isset($p['wc_scope']))return null;
 return wcParams($p);
}
function wcEditor($url,$p){return $url.'&wc_back='.rawurlencode(wcBack($p));}
function wcCanAuthor($kind){return $kind!=='object'||(function_exists('goBuilderEnabled')&&goBuilderEnabled());}
function wcNewUrl($kind){return ['quest'=>'?view=editor','creature'=>'?view=bosses','item'=>'?view=items','boss'=>'?view=worldboss&new=1','portal'=>'?view=portals&new=1','object'=>'?view=objects&new=1'][$kind];}
function wcEditUrl($r){
 $id=$r['id'];$draft=$r['status']==='draft';
 if($r['kind']==='creature'&&!empty($r['scene_quest']))return '?view=placement&quest='.(int)$r['scene_quest'];
 return match($r['kind']){
  'quest'=>"?edit=$id",'creature'=>$draft?"?view=bosses&creature_draft=$id":"?view=creatureedit&cid=$id",
  'item'=>$draft?"?view=items&item_draft=$id":"?view=items&item_edit=$id",
  'boss'=>"?view=worldboss&wbedit=$id",'portal'=>$draft?"?view=portals&draft=$id":"?view=portals&portal=$id",'object'=>"?view=objects&object=$id"
 };
}
function wcManageUrl($r){
 $id=$r['id'];return match($r['kind']){
  'quest'=>"?view=dashboard#wc-quest-$id",'creature','item'=>"?view=creatures&kind=".$r['kind']."&find=$id",
  'boss'=>"?view=worldboss#wc-boss-$id",'portal'=>"?view=portals#wc-portal-$id",'object'=>"?view=objects#wc-object-$id"
 };
}
function wcAction($a){
 global $db;$back=wcContext()??wcParams([]);$db->beginTransaction();wcLock();$state=wcState();
 $refs=locationRefs();$catalog=wcCatalog($refs);$id=$_POST['folder']??'';
 if($a==='wc_create'||$a==='wc_rename'){
  $name=trim(is_string($_POST['folder_name']??null)?$_POST['folder_name']:'');
  if($name===''||strlen($name)>100)throw new Exception('Enter a collection name (1–100 bytes).');
  if($a==='wc_rename'){if(!wcFolderId($id)||!isset($state['folders'][$id]))throw new Exception('Collection no longer exists.');$zone=$state['folders'][$id]['zone'];}
  else{$zone=$_POST['folder_zone']??'';if(!is_string($zone)||!isset($catalog[$zone]))throw new Exception('Choose a valid zone.');$id=bin2hex(random_bytes(16));}
  foreach($state['folders'] as $other=>$f)if($other!==$id&&$f['zone']===$zone&&strcasecmp($f['name'],$name)===0)throw new Exception('A collection with that name already exists in this zone.');
  wcWrite('FOLDER',$id,['name'=>$name,'zone'=>$zone]);$back['wc_scope']='folder:'.$id;$back['wc_page']=1;
 }elseif($a==='wc_delete'){
  if(!wcFolderId($id)||!isset($state['folders'][$id])||($_POST['confirm']??'')!=='DELETE')throw new Exception('Choose a collection and type DELETE to remove the folder only.');
  foreach($state['members'] as $key=>$f)if($f===$id)wcWrite('MEMBER',$key,null);
  wcWrite('FOLDER',$id,null);$back['wc_scope']=$state['folders'][$id]['zone'];$back['wc_page']=1;
 }elseif($a==='wc_assign'){
  if(!is_string($id)||($id!==''&&(!wcFolderId($id)||!isset($state['folders'][$id]))))throw new Exception('Choose an existing collection.');
  $keys=$_POST['members']??[];if(!is_array($keys)||!$keys||count($keys)>100)throw new Exception('Select 1–100 creations on this page.');
  $inv=wcInventory(q('SELECT * FROM drafts')->fetchAll(PDO::FETCH_ASSOC),$refs);
  foreach(array_unique($keys,SORT_REGULAR) as $key){if(!wcValidKey($key)||!isset($inv[$key]))throw new Exception('A selected creation no longer exists. Reload World Collections.');wcWrite('MEMBER',$key,$id===''?null:$id);}
 }else throw new Exception('Unknown collection action.');
 if($a==='wc_create'||$a==='wc_delete'){$back['wc_focus']='';$back['wc_direct']='';$back['wc_kind']='all';$back['wc_find']='';$back['wc_status']='all';}
 $db->commit();$_SESSION['wc_notice']='Collection organization saved. No world rows changed.';return wcUrl($back);
}
function wcAfterSave($url){
 global $db;$p=wcContext();if(!$p)return $url;
 $a=$_POST['action']??'';$map=['save'=>['quest','id'],'boss_create'=>['creature','boss_id'],'cm_edit'=>['creature','cid'],'ic_create'=>['item','item_id'],'ic_edit'=>['item','item_id'],'wb_save'=>['boss','id'],'cp_create'=>['portal','portal_entry'],'cp_stage'=>['portal','portal_id'],'gob_save'=>['object','object_id']];
 if(!isset($map[$a]))return $url;
 [$kind,$field]=$map[$a];$id=(int)($_POST[$field]??0);
 $new=match($a){'save'=>!isset($_GET['edit']),'boss_create','ic_create'=>empty($_POST['deploy_token']),'wb_save'=>!isset($_GET['wbedit']),'cp_create'=>empty($_POST['new_draft']),'gob_save'=>!isset($_GET['object']),default=>false};
 if($new&&wcValidKey(wcKey($kind,$id))&&str_starts_with($p['wc_scope'],'folder:')){
  try{
   $db->beginTransaction();wcLock();$state=wcState();$folder=substr($p['wc_scope'],7);
   if(!isset($state['folders'][$folder]))throw new Exception('Collection was removed.');
   wcWrite('MEMBER',wcKey($kind,$id),$folder);$db->commit();
   $_SESSION['wc_notice']=wcName($kind).' saved and added to the collection.';
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log($e->getMessage());$_SESSION['wc_notice']=wcName($kind).' saved, but collection assignment failed. Assign it from All creations.';}
 }else $_SESSION['wc_notice']=wcName($kind).' saved.';
 $p['wc_page']=1;$p['wc_find']='';$p['wc_status']='all';if($new)$p['wc_focus']='';return wcUrl($p);
}
function wcNode($label,$scope,$counts,$params,$kind='all',$art=null){
 $chosen=$params['wc_scope']===$scope&&$params['wc_kind']===$kind&&empty($params['wc_focus'])&&empty($params['wc_direct']);
 $p=['wc_scope'=>$scope,'wc_kind'=>$kind,'wc_size'=>$params['wc_size']];
 ?><a class="wc-node <?=$chosen?'is-current':''?>" <?=$chosen?'aria-current="page"':''?> href="<?=h(wcUrl($p))?>"><?php if($art):?><span class="wc-art" data-art="<?=h($art)?>" aria-hidden="true"></span><?php endif;?><span class="wc-node-label"><?=h($label)?></span><span class="wc-count"><?=wcCount($counts,$scope,$kind)?></span></a><?php
}
// A real public spawn or explicit separate project remains independently
// browsable; quest-only creations live under their quest in the tree.
function wcDirect($r,$scope,$rows){
 if($r['kind']==='quest'||empty($r['quest_links']))return true;
 $own=str_starts_with($scope,'folder:')?$r['folder']===substr($scope,7):($scope==='unassigned'?empty($r['own_scopes']):in_array($scope,$r['own_scopes']??[],true));
 if(!$own)return false;
 if(!empty($r['public'])||in_array($r['kind'],['portal','boss','object'],true))return true;
 foreach($r['quest_links'] as $qid){
  $q=$rows[wcKey('quest',$qid)]??null;
  if($q&&wcMatch($q,$scope))return false;
 }
 return true;
}
function wcTreeIndex($rows){
 $out=[];foreach($rows as $r){
  $scopes=$r['scopes'];if(!$scopes)$scopes[]='unassigned';
  if($r['folder'])$scopes[]='folder:'.$r['folder'];
  foreach($r['quest_folders']??[] as $f)$scopes[]='folder:'.$f;
  foreach(array_unique($scopes) as $scope)if(wcDirect($r,$scope,$rows))$out[$scope][$r['kind']][$r['key']]=$r;
 }
 return $out;
}
function wcVisibleMaps($catalog,$counts,$folders){
 $occupied=[];foreach($folders as $f)$occupied[$f['zone']]=true;
 $maps=[];foreach($catalog as $key=>$z)if(wcCount($counts,$key)||isset($occupied[$key]))$maps[$z['map']][$key]=$z;
 return $maps;
}
function wcArt($kind){return $kind==='object'?'item':$kind;}
function wcTreeCategory($label,$url,$art,$count,$selected=false){
 ?><a class="wc-node wc-category <?=$selected?'is-current':''?>" href="<?=h($url)?>" <?=$selected?'aria-current="page"':''?>><span class="wc-art" data-art="<?=h($art)?>" aria-hidden="true"></span><span class="wc-node-label"><?=h($label)?></span><span class="wc-count"><?=h($count)?></span></a><?php
}
function wcTreeBranch($label,$key,$art,$count,$current,$url=null,$selected=false){
 ?><details class="wc-branch" data-wc-branch="<?=h($key)?>" data-current="<?=$current?'1':'0'?>" <?=$current?'open':''?>><summary class="<?=$selected?'is-current':''?>"><?php if($url!==null):?><a class="wc-branch-link" href="<?=h($url)?>" <?=$selected?'aria-current="page"':''?>><?php endif;?><span class="wc-art" data-art="<?=h($art)?>" aria-hidden="true"></span><span class="wc-node-label"><?=h($label)?></span><span class="wc-count"><?=h($count)?></span><?php if($url!==null):?></a><?php endif;?></summary><div class="wc-children"><?php
}
function wcQuestTree($r,$scope,$p,$rows){
 $key=$r['key'];$current=$p['wc_scope']===$key;$deps=$r['dependencies']??[];$groups=[];
 foreach($deps as $d)$groups[$d['kind']][]=$d;
 $url=['wc_scope'=>$key,'wc_parent'=>$scope,'wc_size'=>$p['wc_size']];
 if(!$groups){wcTreeCategory($r['name'],wcUrl($url),'quest',0,$current);return;}
 wcTreeBranch($r['name'],$scope.'/'.$key,'quest',count($deps),$current,wcUrl($url),$current&&$p['wc_kind']==='all');
 foreach(wcKinds() as $kind=>$label){
  $list=$groups[$kind]??[];if(!$list)continue;
  wcTreeCategory($label,wcUrl($url+['wc_kind'=>$kind]),wcArt($kind),count($list),$current&&$p['wc_kind']===$kind);
 }?></div></details><?php
}
function wcTypes($scope,$index,$counts,$params,$rows,$chains){
 foreach(wcKinds() as $kind=>$label){
  $list=$index[$scope][$kind]??[];if(!$list)continue;
  $selected=$params['wc_scope']===$scope&&$params['wc_kind']===$kind&&!$params['wc_focus'];
  $link=['wc_scope'=>$scope,'wc_kind'=>$kind,'wc_direct'=>'1','wc_size'=>$params['wc_size']];
  // Category-only navigation for non-quest creations. Their records belong
  // exclusively in the central table, never as individual tree leaves.
  if($kind!=='quest'){wcTreeCategory($label,wcUrl($link),wcArt($kind),count($list),$selected);continue;}
  uasort($list,fn($a,$b)=>strnatcasecmp($a['name'],$b['name'])?:($a['id']<=>$b['id']));
  $current=$selected||isset($list[$params['wc_scope']]);
  wcTreeBranch($label,$scope.'/'.$kind,'quest',count($list),$current,wcUrl($link),$selected);
  $done=[];
  foreach($list as $r){
   $chain=$chains[$r['id']]??null;
   if($chain){
    $root=$chain['root'];if(isset($done[$root]))continue;$done[$root]=true;
    $members=array_intersect_key($list,array_fill_keys(array_map(fn($n)=>wcKey('quest',$n),$chain['members']),true));
    wcTreeBranch('Quest chain · '.$chain['name'],$scope.'/chain:'.$root,'quest',count($members),isset($members[$params['wc_scope']]));
    foreach($chain['members'] as $id){$qkey=wcKey('quest',$id);if(isset($members[$qkey]))wcQuestTree($members[$qkey],$scope,$params,$rows);}
    ?></div></details><?php
   }else wcQuestTree($r,$scope,$params,$rows);
  }
  ?></div></details><?php
 }
}
function wcReferencePanel($quest,$p){
 $deps=$quest['dependencies']??[];
 if($p['wc_kind']!=='all')$deps=array_filter($deps,fn($d)=>$d['kind']===$p['wc_kind']);
 if(!$deps)return;
 ?><section class="wc-dependencies" id="wc-dependencies"><h3>Quest dependencies</h3><p class="muted">Saved quest relationships. Existing references are read-only; quest objects are edited with their quest.</p><div class="wc-dependency-list"><?php
 foreach($deps as $d):
  $kind=$d['kind'];$managed=$d['managed']??null;
  $url=$managed?wcUrl(array_replace($p,['wc_kind'=>$kind,'wc_focus'=>$managed,'wc_page'=>1,'wc_find'=>'','wc_status'=>'all'])):(!empty($d['collection'])?wcEditor('?view=collections&quest='.$quest['id'],$p):null);
  ?><div class="wc-dependency-row"><span class="wc-art" data-art="<?=h(wcArt($kind))?>" aria-hidden="true"></span><div><strong><?=h($d['name'])?></strong><small><?=h(($d['id']?'#'.$d['id'].' · ':'').implode(', ',$d['roles']))?></small></div><span class="muted"><?=!empty($d['missing'])?'Missing reference':($managed?'Studio creation':(!empty($d['planned'])?'Draft object':(!empty($d['collection'])||!empty($d['quest_object'])?'Quest object':'Existing reference')))?></span><?php if($url):?><a class="cs-action cs-action-secondary" href="<?=h($url)?>"><?=$managed?'View':'Collection fields'?></a><?php endif;?></div><?php
 endforeach;?></div></section><?php
}

function wcView($all){
 $refs=locationRefs();$catalog=wcCatalog($refs);$state=wcState();$rows=wcOrganize(wcInventory($all,$refs),$state);$counts=wcCounts($rows);$p=wcParams($_GET);
 $scope=$p['wc_scope'];$quest=str_starts_with($scope,'quest:')?($rows[$scope]??null):null;
 if(str_starts_with($scope,'quest:')&&!$quest)$scope=$p['wc_scope']='all';
 $origin=$scope;
 if($quest){$origin=$p['wc_parent'];if(!$origin||!wcMatch($quest,$origin))$origin=$quest['folder']?'folder:'.$quest['folder']:($quest['scopes'][0]??'unassigned');$p['wc_parent']=$origin;}
 $folder=str_starts_with($origin,'folder:')?substr($origin,7):null;
 if($folder&&!isset($state['folders'][$folder])){$folder=null;$scope=$p['wc_scope']='all';$origin='all';}
 $zone=$folder?$state['folders'][$folder]['zone']:(preg_match('/^[0-9]+:[0-9]+$/D',$origin)?$origin:null);
 foreach($rows as $r)foreach($r['scopes'] as $s)if(!isset($catalog[$s])){$parts=explode(':',$s);if(count($parts)===2)$catalog[$s]=['map'=>(int)$parts[0],'name'=>'Area '.$parts[1]];}
 foreach($state['folders'] as $f){$s=$f['zone'];if(!isset($catalog[$s])&&preg_match('/^([0-9]+):([0-9]+)$/D',$s,$m))$catalog[$s]=['map'=>(int)$m[1],'name'=>'Area '.$m[2]];}
 uasort($catalog,fn($a,$b)=>strnatcasecmp(wcMapName($refs,$a['map']),wcMapName($refs,$b['map']))?:strnatcasecmp($a['name'],$b['name']));
 $maps=wcVisibleMaps($catalog,$counts,$state['folders']);$index=wcTreeIndex($rows);$chains=wcChains($rows);
 if(!$quest&&$scope!=='all'&&$scope!=='unassigned'&&!$folder){
  $validScope=$zone?isset($maps[(int)explode(':',$zone)[0]][$zone]):(str_starts_with($scope,'map:')&&isset($maps[(int)substr($scope,4)]));
  if(!$validScope){$scope=$p['wc_scope']='all';$origin='all';$zone=null;$p['wc_focus']='';$p['wc_direct']='';}
 }
 
 $title=$folder?$state['folders'][$folder]['name']:($zone?($catalog[$zone]['name']??$zone):($scope==='unassigned'?'Unassigned':($scope==='all'?'All creations':wcMapName($refs,(int)substr($scope,4)))));
 if($quest)$title=$quest['name'];
 $currentMap=$zone?(int)explode(':',$zone)[0]:(str_starts_with($scope,'map:')?(int)substr($scope,4):null);
 $filtered=array_filter($rows,function($r)use($p,$scope,$rows){return wcMatch($r,$scope,$p['wc_kind'])&&(!$p['wc_direct']||wcDirect($r,$scope,$rows))&&(!$p['wc_focus']||$r['key']===$p['wc_focus'])&&($p['wc_status']==='all'||$r['status']===$p['wc_status'])&&($p['wc_find']===''||stripos($r['name'].' '.$r['id'].' '.wcName($r['kind']),$p['wc_find'])!==false);});
 $sort=$p['wc_sort'];uasort($filtered,fn($a,$b)=>($sort==='id'?($a['id']<=>$b['id']):strnatcasecmp($a[$sort],$b[$sort]))?:strcmp($a['key'],$b['key']));
 $count=count($filtered);$pages=max(1,(int)ceil($count/$p['wc_size']));$p['wc_page']=min($pages,$p['wc_page']);$page=$p['wc_page'];$visible=array_slice($filtered,($page-1)*$p['wc_size'],$p['wc_size']);
 $back=wcBack($p);$crumb=[['All creations',['wc_scope'=>'all']]];if($currentMap!==null)$crumb[]=[wcMapName($refs,$currentMap),['wc_scope'=>'map:'.$currentMap]];if($zone)$crumb[]=[$catalog[$zone]['name']??$zone,['wc_scope'=>$zone]];if($folder)$crumb[]=[$state['folders'][$folder]['name'],['wc_scope'=>'folder:'.$folder]];
 if($origin==='unassigned')$crumb[]=['Unassigned',['wc_scope'=>'unassigned']];
 if($quest)$crumb[]=[$quest['name'],['wc_scope'=>$scope,'wc_parent'=>$origin]];
 $directCount=$p['wc_direct']?count(array_filter($rows,fn($r)=>wcMatch($r,$scope,$p['wc_kind'])&&wcDirect($r,$scope,$rows))):wcCount($counts,$scope,$p['wc_kind']);
 ?>
 
 <div class="top cs-dashboard-heading"><div><h1>World Collections</h1><p class="muted">Organize your creations by location and project.</p></div></div>
 <?php if(isset($_SESSION['wc_notice'])):?><p class="panel" role="status"><?=h($_SESSION['wc_notice'])?></p><?php unset($_SESSION['wc_notice']);endif;?>
 <div class="wc-workspace" id="wc-workspace">
  <section class="wc-tree-panel" aria-label="Collection navigation">
   <div class="wc-tree-head"><h2>Collections</h2><button id="wc-collapse" type="button" aria-expanded="true" aria-controls="wc-tree" title="Collapse collections">‹</button></div>
   <div id="wc-tree" class="wc-tree">
    <?php wcNode('All creations','all',$counts,$p,'all','deployment');
    if(wcCount($counts,'unassigned')){wcTreeBranch('Unassigned','unassigned','reference',wcCount($counts,'unassigned'),$origin==='unassigned',wcUrl(['wc_scope'=>'unassigned']),$scope==='unassigned'&&$p['wc_kind']==='all');wcTypes('unassigned',$index,$counts,$p,$rows,$chains);?></div></details><?php }else wcNode('Unassigned','unassigned',$counts,$p,'all','reference');?>
    <?php foreach($maps as $map=>$zones):
     $ms='map:'.$map;wcTreeBranch(wcMapName($refs,$map),$ms,'map',wcCount($counts,$ms),$currentMap===$map,wcUrl(['wc_scope'=>$ms]),$scope===$ms&&$p['wc_kind']==='all');
     foreach($zones as $zkey=>$z):
      $folders=array_filter($state['folders'],fn($f)=>$f['zone']===$zkey);uasort($folders,fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));
      wcTreeBranch($z['name'],$zkey,'landscape',wcCount($counts,$zkey),$zone===$zkey,wcUrl(['wc_scope'=>$zkey]),$scope===$zkey&&$p['wc_kind']==='all');
      foreach($folders as $fid=>$f):
       $fs='folder:'.$fid;wcTreeBranch($f['name'],$fs,'reference',wcCount($counts,$fs),$folder===$fid,wcUrl(['wc_scope'=>$fs]),$scope===$fs&&$p['wc_kind']==='all');
       wcTypes($fs,$index,$counts,$p,$rows,$chains);?></div></details><?php
      endforeach;wcTypes($zkey,$index,$counts,$p,$rows,$chains);?></div></details><?php
     endforeach;?></div></details><?php endforeach;?>
   </div>
   <div class="wc-tree-footer"><button class="primary cs-create-button" type="button" id="wc-new-folder">+ New collection</button></div>
  </section>
  <div id="wc-resizer" role="separator" aria-label="Resize collections panel" aria-orientation="vertical" tabindex="0"></div>
  <section class="wc-content">
    <nav class="wc-breadcrumb" aria-label="Collection breadcrumb"><?php foreach($crumb as $ci=>[$label,$params]):?><?php if($ci>0):?><span aria-hidden="true">›</span><?php endif;?><a href="<?=h(wcUrl($params))?>"><?=h($label)?></a><?php endforeach;?><?php if($p['wc_kind']!=='all'):?><span aria-hidden="true">›</span><span><?=h(wcKinds()[$p['wc_kind']])?></span><?php endif;?></nav>
    <div class="wc-title"><div><h2><?=h($title)?><?= $p['wc_kind']!=='all'?' · '.h(wcKinds()[$p['wc_kind']]):''?></h2><p class="muted"><?=$directCount?> managed creation<?=$directCount===1?'':'s'?><?php if($quest):$referenceCount=count(array_filter($quest['dependencies']??[],fn($d)=>empty($d['managed'])&&($p['wc_kind']==='all'||$d['kind']===$p['wc_kind'])));if($referenceCount):?> · <?=$referenceCount?> reference<?=$referenceCount===1?'':'s'?><?php endif;endif;?><?= $folder&&!$quest?' in this collection':''?></p></div>
    <?php if($quest):?><a class="primary cs-create-button" href="<?=h(wcEditor(wcEditUrl($quest),$p))?>">Edit quest</a><?php elseif($p['wc_kind']!=='all'): if(wcCanAuthor($p['wc_kind'])):?><a class="primary cs-create-button" href="<?=h(wcEditor(wcNewUrl($p['wc_kind']),$p))?>">+ Create <?=h(wcName($p['wc_kind']))?></a><?php endif;else:?><details class="wc-create-menu"><summary class="primary cs-action cs-action-primary">+ Create</summary><div><?php foreach(wcKinds() as $kind=>$label):if(!wcCanAuthor($kind))continue;?><a class="cs-action cs-action-secondary" href="<?=h(wcEditor(wcNewUrl($kind),$p))?>"><?=h(wcName($kind))?></a><?php endforeach;?></div></details><?php endif;?></div>
    <?php if($folder&&!$quest):?><details class="wc-settings"><summary>Collection settings</summary><form method="post"><?php token();?><input type="hidden" name="wc_back" value="<?=h($back)?>"><input type="hidden" name="folder" value="<?=h($folder)?>"><label>Rename collection<input name="folder_name" value="<?=h($title)?>" maxlength="100" required></label><button name="action" value="wc_rename">Rename</button></form><form method="post" onsubmit="return confirm('Delete the folder only? All creations and their locations remain unchanged.')"><?php token();?><input type="hidden" name="wc_back" value="<?=h($back)?>"><input type="hidden" name="folder" value="<?=h($folder)?>"><label>Type DELETE to remove folder<input name="confirm" required></label><button name="action" value="wc_delete">Delete folder</button></form></details><?php endif;?>
    <div class="wc-type-grid"><?php foreach(wcKinds() as $kind=>$label):$total=wcCount($counts,$scope,$kind);if($quest){$total+=count(array_filter($quest['dependencies']??[],fn($d)=>$d['kind']===$kind&&empty($d['managed'])));}if(!$total)continue;?><a class="<?=$p['wc_kind']===$kind?'is-current':''?>" href="<?=h(wcUrl(array_replace($p,['wc_kind'=>$kind,'wc_page'=>1,'wc_focus'=>'','wc_direct'=>''])))?>"><span class="wc-art" data-art="<?=h(wcArt($kind))?>" aria-hidden="true"></span><span><?=h($label)?><strong><?=$total?></strong></span></a><?php endforeach;?></div>
    <form class="wc-filter" method="get"><input type="hidden" name="view" value="worldcollections"><input type="hidden" name="wc_scope" value="<?=h($scope)?>"><input type="hidden" name="wc_kind" value="<?=h($p['wc_kind'])?>"><input type="hidden" name="wc_parent" value="<?=h($p['wc_parent'])?>"><input type="hidden" name="wc_direct" value="<?=h($p['wc_direct'])?>"><label>Search<input name="wc_find" value="<?=h($p['wc_find'])?>" placeholder="Name or ID"></label><label>Status<select name="wc_status"><?php foreach(['all'=>'All statuses','draft'=>'Draft','published'=>'Published'] as $k=>$v):?><option value="<?=$k?>" <?=$p['wc_status']===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></label><label>Sort by<select name="wc_sort"><?php foreach(['name'=>'Name','id'=>'ID','kind'=>'Type','status'=>'Status'] as $k=>$v):?><option value="<?=$k?>" <?=$sort===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></label><label>Rows<select name="wc_size"><?php foreach([10,25,50,100] as $size):?><option <?=$p['wc_size']===$size?'selected':''?>><?=$size?></option><?php endforeach;?></select></label><button>Filter</button></form>
    <?php if($p['wc_focus']):?><p class="wc-focus-note"><a href="<?=h(wcUrl(array_replace($p,['wc_focus'=>'','wc_page'=>1])))?>">‹ Show all <?=h($p['wc_kind']==='all'?'creations':wcKinds()[$p['wc_kind']])?></a></p><?php endif;?>
    <form method="post" id="wc-assignment"><?php token();?><input type="hidden" name="wc_back" value="<?=h($back)?>">
      <div class="wc-table-scroll"><table class="wc-table"><thead><tr><th><input type="checkbox" id="wc-select-all" aria-label="Select all visible creations"></th><th>Name / ID</th><th>Type</th><th>Location / quest zone</th><th>Status</th><th>Collection</th><th>Actions</th></tr></thead><tbody>
      <?php foreach($visible as $r):?><tr><td><input type="checkbox" name="members[]" value="<?=h($r['key'])?>" aria-label="Select <?=h($r['name'])?>"></td><td><strong><?php if($r['kind']==='quest'):?><a class="wc-quest-open" href="<?=h(wcUrl(['wc_scope'=>$r['key'],'wc_parent'=>$origin,'wc_size'=>$p['wc_size']]))?>"><?=h($r['name'])?></a><?php else:?><?=h($r['name'])?><?php endif;?></strong><small>#<?=h($r['id'])?></small><?php if(!empty($r['quest_links'])):?><small><?=count($r['quest_links'])?> linked quest<?=count($r['quest_links'])===1?'':'s'?></small><?php endif;?></td><td><span class="wc-kind"><span class="wc-art" data-art="<?=h(wcArt($r['kind']))?>" aria-hidden="true"></span><?=h(wcName($r['kind']))?></span></td><td><?php if(isset($r['route'])): [$rz1,$rz2,$link]=$r['route']; ?><?=h(($catalog[$rz1??'']['name']??'Unknown zone').($link?' ⇄ ':' → ').($catalog[$rz2??'']['name']??'Unknown zone'))?><?php else:?><?=h(implode(', ',array_map(fn($z)=>$catalog[$z]['name']??$z,$r['zones']))?:'Not placed / unspecified')?><?php endif;?></td><td><span class="cs-status cs-status-<?=h($r['status'])?>"><?=h(ucfirst($r['status']))?></span><?php if(!empty($r['revision'])):?> <span class="cs-status cs-status-modified">Unpublished changes</span><?php endif;?></td><td><?=h($state['folders'][$r['folder']??'']['name']??'—')?></td><td><?php if(wcCanAuthor($r['kind'])):?><div class="wc-row-actions"><a class="cs-action cs-action-secondary" href="<?=h(wcEditor(wcEditUrl($r),$p))?>"><?=empty($r['scene_quest'])?'Edit':'View scene'?></a><a class="cs-action cs-action-primary" href="<?=h(wcManageUrl($r))?>">Manage</a></div><?php else:?><span class="muted">Editing deferred</span><?php endif;?></td></tr><?php endforeach;?>
      <?php if(!$visible):?><tr><td colspan="7" class="muted wc-empty">No managed creations match this view.</td></tr><?php endif;?></tbody></table></div>
      <div class="wc-assign"><label>Organize selected creations<select name="folder"><option value="">Remove custom collection assignment</option><?php foreach($state['folders'] as $fid=>$f):?><option value="<?=h($fid)?>" <?=$folder===$fid?'selected':''?>><?=h(($catalog[$f['zone']]['name']??$f['zone']).' / '.$f['name'])?></option><?php endforeach;?></select></label><button name="action" value="wc_assign" <?=!$visible?'disabled':''?>>Apply to selected</button></div>
    </form>
    <div class="wc-pagination"><span class="muted"><?= $count?($page-1)*$p['wc_size']+1:0?>–<?=min($count,$page*$p['wc_size'])?> of <?=$count?></span><div><?php if($page>1):?><a href="<?=h(wcUrl(array_replace($p,['wc_page'=>$page-1])))?>">‹ Previous</a><?php endif;?><span>Page <?=$page?> of <?=$pages?></span><?php if($page<$pages):?><a href="<?=h(wcUrl(array_replace($p,['wc_page'=>$page+1])))?>">Next ›</a><?php endif;?></div></div>
    <?php if($quest)wcReferencePanel($quest,$p);?>
  </section>
 </div>
 <dialog id="wc-folder-dialog" class="wc-dialog"><form method="post"><?php token();?><input type="hidden" name="wc_back" value="<?=h($back)?>"><h2>New collection</h2><label>Zone<select name="folder_zone" required><option value="">Choose zone</option><?php foreach($catalog as $key=>$z):?><option value="<?=h($key)?>" <?=$zone===$key?'selected':''?>><?=h(wcMapName($refs,$z['map']).' / '.$z['name'])?></option><?php endforeach;?></select></label><label>Collection name<input name="folder_name" required maxlength="100" placeholder="Hidden Stronghold"></label><p class="muted">Folders organize Studio content; they do not alter game locations.</p><div class="wc-row-actions"><button type="button" id="wc-cancel-folder">Cancel</button><button class="primary" name="action" value="wc_create">Create collection</button></div></form></dialog>
 <?php
}
