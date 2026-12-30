<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\LeaderSettingsService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderSettingsViewModel as VM;
final class LeaderSettingsController
{
    private function json(array $data,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);}
    public function show(?string $legacyOp=null): void
    {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';
        if(!in_array($method,$legacyOp?['POST']:['GET','POST'],true)){header('Allow: '.($legacyOp?'POST':'GET, POST'));\securityDeny(405);}
        if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??null)))\securityDeny(403);
        $input=$legacyOp?array_replace($_POST,['op'=>$legacyOp]):$_POST;$old=[];$fields=[];$message='';
        try{
            $service=new LeaderSettingsService();
            if($method==='POST'){$result=$service->save($input);if(\securityWantsJson()){$this->json(['success'=>true]+$result);return;}\setFlashMessage('success',$result['message']);header('Location: '.$result['redirect'],true,303);return;}
        }catch(\Throwable $error){$known=$error instanceof TopicManagementException;if(!$known)\safeError($error);$status=$known?$error->status:503;$message=$known?$error->getMessage():'Chưa thể tải hoặc lưu cài đặt. Vui lòng thử lại.';
            if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$message,'fields'=>$known?$error->fields:[]],$status);return;}
            http_response_code($status);if($method==='POST'){$old=$input;$fields=$known?$error->fields:[];}
        }
        try{$query=$method==='POST'?['tab'=>VM::target(is_string($input['op']??null)?$input['op']:'')]:$_GET;$vm=array_replace(VM::base(),(new LeaderSettingsService())->data($query));$vm['old']=$old;$vm['fields']=$fields;$vm['formError']=$message;$vm['content']=View::render('leaders/settings',$vm);echo View::render('layouts/workspace',$vm);
        }catch(\Throwable $error){\safeError($error);http_response_code(503);$vm=VM::base();$vm['message']='Chưa thể tải cài đặt. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
