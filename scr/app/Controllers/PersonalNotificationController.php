<?php
namespace App\Controllers;
use App\Core\View;use App\Services\PersonalNotificationService;use App\ViewModels\PersonalNotificationViewModel as VM;
final class PersonalNotificationController
{
    public function show(): void
    {
        \requireLogin();$role=(string)(\getCurrentUser()['vai_tro']??'');
        if(!in_array($role,[ROLE_SINH_VIEN,ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))\securityDeny(403);
        $mode=VM::mode($role,$_GET['mode']??$_POST['mode']??null);$method=$_SERVER['REQUEST_METHOD']??'GET';
        if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');\securityDeny(405,'Phương thức không được hỗ trợ.');}
        header('Cache-Control: no-store');$service=new PersonalNotificationService();
        try{
            if($method==='POST'){
                if(!\validateCSRF($_POST['csrf_token']??null))\securityDeny(403,'Biểu mẫu không còn hợp lệ. Vui lòng tải lại trang.');
                $destination=$service->act($_POST);
                if($destination!==null)\redirect($destination);
                $f=VM::filters($_POST);header('Location: '.VM::url($f['filter'],$f['page'],$mode),true,303);exit;
            }
            $vm=$service->data($_GET);$vm['content']=View::render('notifications/index',$vm);
        }catch(\InvalidArgumentException $error){\securityDeny(400,$error->getMessage());}
        catch(\OutOfBoundsException $error){\securityDeny(404,'Không tìm thấy thông báo.');}
        catch(\Throwable $error){\safeError($error);http_response_code(503);$vm=VM::base($role,$mode);$f=VM::filters($method==='POST'?array_replace($_GET,$_POST):$_GET);$vm['retryHref']=VM::url($f['filter'],$f['page'],$mode);$vm['content']=View::render('students/error',$vm);}
        echo View::render($role===ROLE_SINH_VIEN?'layouts/student':'layouts/workspace',$vm);
    }
}
