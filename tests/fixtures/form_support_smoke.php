<?php
// Test advisory IDs and field-specific errors without a live realm.
function ck($v,$m){if(!$v)throw new RuntimeException($m);}
function num($v,$min=0,$max=2147483647){if(filter_var($v,FILTER_VALIDATE_INT)===false||$v<$min||$v>$max)throw new Exception('Invalid number');return (int)$v;}
class EmptyResult{function fetchColumn(){return false;}}
function q($s,$a=[]){return new EmptyResult;}
function pkOccupied($kind,$id){return in_array($id,$kind==='quest'?[900000,900002]:($kind==='creature'?[900000,900001]:[]),true);}
function deployList($kind){return match($kind){'package'=>[900000=>['actions'=>[['kind'=>'quest','local'=>900001,'action'=>'Create'],['kind'=>'creature','local'=>900002,'action'=>'Create']]]],'portal'=>[920000=>['entries'=>[920000,920001]]],default=>[]};}
function cpAvailable($id,$except=0){return $id!==920002;}
function cpTriggerAvailable($id){return $id!==920003;}
require __DIR__.'/../../source/public/form-support.php';
ck(csNextContentId('quest')===900003,'Quest reservations');
ck(csNextContentId('creature')===900003,'Shared creature/boss namespace');
ck(csNextContentId('item')===900000,'Independent item namespace');
ck(csNextContentId('creature',901000)===901000,'Manual range');
ck(csNextContentId('portal')===920004,'Portal and trigger reservations');
ck(csNextContentId('portal',920000,920000)===920000,'A saved portal retains its own identity');
ck(csNextContentId('portal',920000,920000,[920000])===920001,'Return portal distinct');
ck(!csContentIdFree('quest',899999),'Reject outside custom range');
try{csFieldNum('id','bad',900000,999999);throw new RuntimeException('Accepted invalid ID');}catch(CsFieldException $e){ck(csFormFields($e,'save')===['id'],'Field diagnostic');}
ck(csFormFields(new Exception('Select a complete destination (area).'),'cp_create')===['to_area'],'Portal field mapping');
ck(csFormFields(new PDOException('SQL error'),'save')===[],'No false field diagnosis');
ck(csFormAction('save')&&!csFormAction('publish'),'Draft-only save handling');
echo "Field validation and ID reservation smoke checks passed\n";
