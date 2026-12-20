<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
declare(strict_types=1);
session_name('QUESTSTUDIOSESSID');
session_set_cookie_params(['path'=>'/creationstudio/','httponly'=>true,'secure'=>true,'samesite'=>'Strict']);
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if(empty($_SESSION['admin'])){http_response_code(403);echo '{}';exit;}
session_write_close();
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);echo '{}';exit;}
function cs252Command(string $cmd): ?string {
    if(!function_exists('shell_exec'))return null;
    try{return shell_exec($cmd) ?: null;}catch(Throwable $e){return null;}
}
$raw=cs252Command('LC_ALL=C /usr/bin/ps -eo pid=,comm=,stat=,etimes=,pcpu=,rss= 2>/dev/null');
$viewer=trim(cs252Command('/usr/bin/systemctl show wotlk-viewer.service --property=MainPID --value 2>/dev/null')??'');
$rows=[];
foreach(explode("\n",$raw??'') as $line){$v=preg_split('/\s+/',trim($line));if(count($v)===6&&ctype_digit($v[0])&&!str_starts_with($v[2],'Z'))$rows[]=$v;}
function cs252Uptime(int $s): string {return ($s>=86400?intdiv($s,86400).'d ':'').($s>=3600?intdiv($s%86400,3600).'h ':'').intdiv($s%3600,60).'m '.($s%60).'s';}
$configPath='/opt/creationstudio/monitoring.json';
$config=json_decode(@file_get_contents($configPath) ?: '{}',true);
if(!is_array($config)||time()-(int)@filemtime($configPath)>180){$config=[];}
$out=[];$online=0;
foreach(['world'=>['worldserver','worldserver'],'auth'=>['authserver','authserver'],'mysql'=>['mysqld','mysql'],'viewer'=>['node','viewer']] as $key=>[$name,$configKey]){
    $port=$config[$configKey]??null;
    if(!is_int($port)||$port<1||$port>65535){$out[$key]=['state'=>'unknown','status'=>'Config unavailable','port'=>'—','uptime'=>'—','cpu'=>'—','ram'=>'—'];continue;}
    $matches=array_values(array_filter($rows,fn($r)=>$r[1]===$name&&($key!=='viewer'||$r[0]===$viewer)&&($key!=='world'||(int)$r[0]===($config['world_pid']??null))));
    $known=$raw!==null&&($key!=='viewer'||ctype_digit($viewer))&&($key!=='world'||($config['world_pid_verified']??false)===true);
    $p=count($matches)===1?$matches[0]:null;
    $sock=function_exists('fsockopen')?@fsockopen('127.0.0.1',$port,$errno,$errstr,0.5):null;
    $tcp=is_resource($sock);if($tcp)fclose($sock);
    if(!function_exists('fsockopen')||!$known||count($matches)>1){$state='unknown';$status='Unknown';}
    elseif($p&&$tcp){$state='online';$status='Online';$online++;}
    elseif($p){$state='degraded';$status='Not ready';}
    elseif($tcp){$state='degraded';$status='Port only';}
    else{$state='offline';$status='Offline';}
    $out[$key]=['state'=>$state,'status'=>$status,'port'=>$port,'uptime'=>$p?cs252Uptime((int)$p[3]):'—','cpu'=>$p?$p[4].'%':'—','ram'=>$p?((int)$p[5]>=1048576?number_format((int)$p[5]/1048576,2).' GiB':number_format((int)$p[5]/1024,1).' MiB'):'—'];
}
echo json_encode(['services'=>$out,'online'=>$online,'checked'=>time()],JSON_THROW_ON_ERROR);
