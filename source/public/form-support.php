<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE.
if(!function_exists('q')){http_response_code(403);exit;}
class CsFieldException extends Exception {
    public function __construct(string $message, public array $fields){parent::__construct($message);}
}
function csFieldFail($field,$message){throw new CsFieldException($message,(array)$field);}
function csFieldNum($field,$v,$min=0,$max=2147483647){
    try{return num($v,$min,$max);}catch(Exception $e){csFieldFail($field,"Enter a whole number between $min and $max.");}
}
function csFormAction($a){
    return in_array($a,['save','boss_create','cm_edit','ic_create','ic_edit','wb_save','cp_create','cp_stage','gob_save','ps_save','ps_movement_save','ps_actor_layout','scene_save','scene_story_save','scene_move','cc_save','poi_save','chain_visual'],true);
}
function csFormRequest(){return ($_SERVER['HTTP_X_CS_FORM']??'')==='1'&&csFormAction($_POST['action']??'');}
function csFormReply($data,$status=200){
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');http_response_code($status);
    echo json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);exit;
}
function csFormRedirect($location){
    if(function_exists('wcAfterSave')&&!empty($_SESSION['admin']))$location=wcAfterSave($location);
    if(csFormRequest()&&!empty($_SESSION['admin']))csFormReply(['ok'=>true,'location'=>$location]);
    header('Location: '.$location);exit;
}
// Only assign a field when it can be identified reliably. Unknown errors
// are intentionally shown at form level rather than attaching to random inputs.
function csFormFields($e,$action){
    if($e instanceof CsFieldException)return $e->fields;
    if($e instanceof PDOException)return [];
    $m=$e->getMessage();
    $id=['save'=>'id','boss_create'=>'boss_id','ic_create'=>'item_id','wb_save'=>'id','cp_create'=>'portal_entry','gob_save'=>'object_id','cm_duplicate'=>'new_id'][$action]??null;
    if($id&&preg_match('/(?:\bID\b.*(?:exists|already used|reserved|collision)|range exhausted|no free custom .*entry)/i',$m))return [$id];
    if(preg_match('/^Invalid ([a-zA-Z_][a-zA-Z_0-9]*): expected /',$m,$f))return [$f[1]];
    if(preg_match('/^Invalid (name|description|displayid)$|^Missing item field: ([A-Za-z0-9_]+)$/',$m,$f))return [$f[1]?:$f[2]];
    if(preg_match('/^Select a complete (entrance|destination|destination landing|return landing) \((map|zone|area|x|y|z|orientation)\)/',$m,$f))
        return [(['entrance'=>'from_','destination'=>'to_','destination landing'=>'arrival_to_','return landing'=>'arrival_from_'][$f[1]]).$f[2]];
    if(preg_match('/^Select a complete object placement (loc[0-9]+_) \((map|zone|area|x|y|z|orientation)\)/',$m,$f))return [$f[1].$f[2]];
    if(str_contains($m,'creature name'))return ['boss_name'];
    if(str_contains($m,'Multipliers must'))return ['health','damage'];
    if(str_contains($m,'Appearance source')||str_contains($m,'Source has no display'))return ['base'];
    if(str_contains($m,'existing display ID'))return ['displayid'];
    if(str_contains($m,'Stack size exceeds'))return ['stackable','maxcount'];
    if(str_contains($m,'gold range'))return ['mingold','maxgold'];
    if(str_contains($m,'schedule window'))return ['start','end','interval','duration'];
    if(str_contains($m,'patrol radius')&&str_contains($m,'1–500'))return ['patrol_radius'];
    if(str_contains($m,'provided item and quantity'))return ['StartItem','ProvidedItemCount'];
    if(str_contains($m,'Title and objective summary'))return ['LogTitle','LogDescription'];
    if(str_contains($m,'quest ID cannot be changed'))return ['id'];
    if(str_contains($m,'quest dependency')||str_contains($m,'Required quest')||str_contains($m,'Quest prerequisite'))return $action==='cp_create'||$action==='cp_stage'?['quest']:[];
    return [];
}
function csIdPackageReserved($kind,$id){
    foreach(deployList('package') as $p)foreach($p['actions']??[] as $a)
        if(($a['kind']??'')===$kind&&(int)($a['local']??0)===$id&&($a['action']??'')==='Create')return true;
    return false;
}
function csPortalDraftReserved($id,$except=0){
    foreach(deployList('portal') as $key=>$p){
        if((int)$key===$except)continue;
        if((int)$key===$id||in_array($id,array_map('intval',$p['entries']??[]),true))return true;
    }
    return false;
}
function csContentIdFree($kind,$id,$exceptPortal=0){
    if($id<900000||$id>999999)return false;
    if($kind==='portal')return !csIdPackageReserved('object',$id)&&!csPortalDraftReserved($id,$exceptPortal)&&cpAvailable($id,$exceptPortal)&&cpTriggerAvailable($id);
    if(!in_array($kind,['quest','creature','item','object'],true))throw new Exception('Unknown ID type.');
    if(csIdPackageReserved($kind,$id)||pkOccupied($kind,$id))return false;
    if($kind==='creature'&&q('SELECT 1 FROM audit WHERE message=?',['wb_delete world boss '.$id])->fetchColumn())return false;
    if($kind==='object'&&!goBuilderAvailable($id))return false;
    return true;
}
function csNextContentId($kind,$start=null,$exceptPortal=0,$used=[]){
    $start=$start??($kind==='portal'?920000:900000);
    for($id=$start;$id<=999999;$id++)if(!in_array($id,$used,true)&&csContentIdFree($kind,$id,$exceptPortal))return $id;
    if($start>900000)for($id=900000;$id<$start;$id++)if(!in_array($id,$used,true)&&csContentIdFree($kind,$id,$exceptPortal))return $id;
    throw new Exception('Custom ID range exhausted.');
}
function csSuggestIdApi(){
    global $db;
    if(empty($_SESSION['admin']))csFormReply(['ok'=>false,'error'=>'Sign in again.'],403);
    try{
        $kind=$_GET['suggest_id'];
        if(!is_string($kind)||!in_array($kind,['quest','creature','item','portal','object'],true))throw new Exception('Invalid ID type.');
        if($kind==='object'&&!goBuilderEnabled())csFormReply(['ok'=>false,'error'=>'Standalone Game Object Studio is deferred.'],403);
        $start=isset($_GET['after'])?num($_GET['after'],899999,999999)+1:null;
        if($start===1000000)$start=900000;
        // Advisory only. The normal transactional save checks availability again.
        $db->beginTransaction();$id=csNextContentId($kind,$start);$db->rollBack();csFormReply(['ok'=>true,'id'=>$id]);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log($e->getMessage());csFormReply(['ok'=>false,'error'=>$e instanceof PDOException?'Unable to check IDs; check server logs.':$e->getMessage()],400);}
}
