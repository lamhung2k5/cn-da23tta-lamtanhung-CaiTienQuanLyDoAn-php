<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\LeaderAccountsService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderAccountsViewModel as VM;
final class LeaderAccountsController
{
    private function json(array $v,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);}
    public function show(?string $legacy=null): void {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,$legacy?['POST']:['GET','POST'],true)){header('Allow: '.($legacy?'POST':'GET, POST'));\securityDeny(405);}if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??null)))\securityDeny(403);
        $input=$legacy?array_replace($_POST,['op'=>$legacy]):$_POST;$panel=is_string($_GET['panel']??null)?$_GET['panel']:'';$api=$_GET['api']??'';$message='';$fields=[];$values=[];$target=null;
        try{$service=new LeaderAccountsService();
            if($method==='POST'){$op=$input['op']??null;if(!in_array($op,['create','secure'],true))throw new TopicManagementException('Thao tác không hợp lệ.');$result=$op==='create'?$service->create($input):$service->secure($input);$return=$input;if($op==='secure')$return['status']=is_string($input['return_status']??null)?$input['return_status']:'';$result['redirect']=!empty($result['reauthenticate'])?BASE_URL.'auth/login.php':VM::url($return);if(\securityWantsJson()){$this->json(['success'=>true]+$result);return;}\setFlashMessage('success',$result['message']);header('Location: '.$result['redirect'],true,303);return;}
            if($panel!==''&&!in_array($panel,['create','security'],true))throw new TopicManagementException('Biểu mẫu không hợp lệ.');
            if($api!==''&&$api!=='form')throw new TopicManagementException('Yêu cầu không hợp lệ.');
            if($panel==='security'){if(isset($_GET['action'])&&!in_array($_GET['action'],['set_status','reset_password'],true))throw new TopicManagementException('Thao tác không hợp lệ.');$id=is_scalar($_GET['id']??null)?filter_var($_GET['id'],FILTER_VALIDATE_INT):false;if(!$id||$id<1)throw new TopicManagementException('Tài khoản không hợp lệ.');$target=$service->target($id);}
            if($api==='form'){if($panel==='')throw new TopicManagementException('Biểu mẫu không hợp lệ.');$vm=['filters'=>VM::filters($_GET),'values'=>[],'fields'=>[],'formError'=>'','target'=>$target,'action'=>($_GET['action']??null)==='reset_password'?'reset_password':'set_status'];$this->json(['success'=>true,'html'=>View::render($panel==='create'?'leaders/accounts/create-form':'leaders/accounts/security-form',$vm),'title'=>$panel==='create'?'Tạo tài khoản':($vm['action']==='reset_password'?'Cấp lại mật khẩu':'Đổi trạng thái tài khoản')]);return;}
        }catch(\Throwable $e){$known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;$message=$known?$e->getMessage():'Chưa thể tải hoặc cập nhật tài khoản. Vui lòng thử lại.';$fields=$known?$e->fields:[];
            if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$message,'fields'=>$fields],$status);return;}http_response_code($status);if($method==='POST'){$panel=($input['op']??null)==='create'?'create':'security';$values=VM::draft($input);if($panel==='security'){try{$id=is_scalar($input['user_id']??null)?filter_var($input['user_id'],FILTER_VALIDATE_INT):false;if(!$id||$id<1)throw new TopicManagementException('Tài khoản không hợp lệ.');$target=(new LeaderAccountsService())->target($id);}catch(\Throwable){$panel='';}}}else $panel='';
        }
        try{$query=$method==='POST'?$input:$_GET;if($method==='POST'&&($input['op']??null)==='secure')$query['status']=is_string($input['return_status']??null)?$input['return_status']:'';$vm=array_replace(VM::base(),(new LeaderAccountsService())->data($query));$vm+=['panel'=>$panel,'target'=>$target,'values'=>$values,'fields'=>$fields,'formError'=>$message,'action'=>(($method==='POST'?$input['action']??null:$_GET['action']??null)==='reset_password'?'reset_password':'set_status')];$vm['content']=View::render('leaders/accounts/index',$vm);echo View::render('layouts/workspace',$vm);}catch(\Throwable $e){\safeError($e);http_response_code(503);$vm=VM::base();$vm['message']='Chưa thể tải danh sách tài khoản. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
