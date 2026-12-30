<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\StaffProfileService;
use App\Services\TopicManagementException;
use App\ViewModels\StaffProfileViewModel as VM;

final class StaffProfileController
{
    private function json(array $data,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);}
    public function show(bool $editing=false): void
    {
        \requireLogin();$user=\getCurrentUser();$role=(string)$user['vai_tro'];if(!in_array($role,[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))\securityDeny(403);
        $mode=VM::mode($role,$_GET['mode']??null);$method=$_SERVER['REQUEST_METHOD']??'GET';$allowed=$editing?['GET','POST']:['GET'];
        if(!in_array($method,$allowed,true)){header('Allow: '.implode(', ',$allowed));\securityDeny(405);}
        header('Cache-Control: no-store');if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??null))\securityDeny(403);
        $old=[];$errors=[];$error='';
        try{$service=new StaffProfileService();if($method==='POST'){$service->save($_POST);$url=VM::url($mode);if(\securityWantsJson()){$this->json(['success'=>true,'message'=>'Đã cập nhật hồ sơ.','redirect'=>$url]);return;}\setFlashMessage('success','Đã cập nhật hồ sơ.');header('Location: '.$url,true,303);return;}}
        catch(\Throwable $e){$known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;$error=$known?$e->getMessage():'Chưa thể cập nhật hồ sơ. Vui lòng thử lại.';$errors=$known?$e->fields:[];http_response_code($status);if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$error,'fields'=>$errors],$status);return;}$old=$_POST;}
        try{$vm=VM::page((new StaffProfileService())->current(),$editing,$mode,$old,$errors,$error);if($method==='POST')$vm['version']=is_string($_POST['version']??null)?$_POST['version']:'';$vm['content']=View::render('staff/profile',$vm);echo View::render('layouts/workspace',$vm);}
        catch(\Throwable $e){\safeError($e);http_response_code(503);$vm=VM::page(['ho_ten'=>$user['ho_ten'],'email'=>$user['email'],'ma_vai_tro'=>$role,'profile'=>null],false,$mode);$vm['message']='Chưa thể tải hồ sơ. Vui lòng thử lại.';$vm['backHref']=BASE_URL.($mode===ROLE_GIANG_VIEN?'giang_vien':'lanh_dao').'/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
