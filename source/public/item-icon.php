<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only; see NOTICE.
// Authenticated, read-only lookup of the installer-built local asset index.
if(!function_exists('q')){http_response_code(403);exit;}
function csAssetCall(array $args,int $limit): ?string {
    $script=__DIR__.'/../asset-preview.py';
    if(!is_readable($script)||!is_readable(__DIR__.'/../asset-preview.sqlite')||!function_exists('proc_open'))return null;
    $proc=proc_open(['/usr/bin/python3',$script,...$args],[0=>['pipe','r'],1=>['pipe','w'],2=>['file','/dev/null','a']],$pipes);
    if(!is_resource($proc))return null;
    fclose($pipes[0]);$out=stream_get_contents($pipes[1],$limit+1);fclose($pipes[1]);$status=proc_close($proc);
    return $status===0&&is_string($out)&&strlen($out)<=$limit?$out:null;
}
function csAssetSpellDetails(array $ids): array {
    $ids=array_values(array_unique(array_filter(array_map('intval',$ids),fn($v)=>$v>0&&$v<=2147483647)));
    $out=[];
    foreach(array_chunk($ids,200) as $chunk){
        $raw=csAssetCall(['details',implode(',',$chunk)],8388608);
        if($raw!==null){$d=json_decode($raw,true);if(is_array($d))$out+=$d;}
    }
    return $out;
}
function csAssetSpellInfo(){
    if(empty($_SESSION['admin'])){http_response_code(403);exit;}
    $id=filter_var($_GET['spell_info']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if(!$id){http_response_code(404);exit;}
    $detail=csAssetSpellDetails([$id])[$id]??null;
    $override=(bool)q('SELECT 1 FROM acore_world.spell_dbc WHERE ID=?',[$id])->fetchColumn();
    header('Content-Type: application/json');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
    echo json_encode(['details'=>$detail,'override'=>$override],JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;
}
function csAssetIcon(string $kind,string $key){
    if(empty($_SESSION['admin'])){http_response_code(403);exit;}
    $id=filter_var($_GET[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if(!$id){http_response_code(404);exit;}
    session_write_close();
    $png=csAssetCall(['icon',$kind,(string)$id],262144);
    if($png===null||!str_starts_with($png,"\x89PNG\r\n\x1a\n")){http_response_code(404);exit;}
    header('Content-Type: image/png');header('Cache-Control: private, max-age=600');header('X-Content-Type-Options: nosniff');echo $png;exit;
}
function icIcon(){csAssetIcon('item','ic_icon');}
