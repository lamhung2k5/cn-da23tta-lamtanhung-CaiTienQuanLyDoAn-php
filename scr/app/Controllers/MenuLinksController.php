<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\MenuLinksService;
use App\Services\TopicManagementException;
use App\ViewModels\MenuLinksViewModel as VM;

final class MenuLinksController
{
    private function json(array $data,int $status=200): void
    {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);}
    public function show(): void
    {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';
        if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');\securityDeny(405);}
        if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??null))\securityDeny(403);
        $message='';$fields=[];$old=[];
        try {
            $service=new MenuLinksService();
            if($method==='POST'){$saved=$service->save($_POST);
                if(\securityWantsJson()){$this->json(['success'=>true,'message'=>'Đã lưu liên kết.','values'=>$saved['values'],'version'=>$saved['version']]);return;}
                \setFlashMessage('success','Đã lưu liên kết.');header('Location: '.VM::url(),true,303);return;
            }
        }catch(\Throwable $e){$known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;$message=$known?$e->getMessage():'Chưa thể đọc hoặc lưu liên kết. Vui lòng thử lại.';$fields=$known?$e->fields:[];http_response_code($status);
            if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$message,'fields'=>$fields],$status);return;}
            if($method==='POST')$old=$_POST;
        }
        try{$data=(new MenuLinksService())->data();$vm=array_replace(VM::base(),$data);$vm+=['old'=>$old,'fields'=>$fields,'formError'=>$message];$vm['content']=View::render('leaders/links/index',$vm);echo View::render('layouts/workspace',$vm);}
        catch(\Throwable $e){\safeError($e);http_response_code(503);if(\securityWantsJson()){$this->json(['success'=>false,'message'=>'Chưa thể đọc liên kết. Vui lòng thử lại.'],503);return;}$vm=VM::base();$vm['message']='Chưa thể đọc liên kết. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
