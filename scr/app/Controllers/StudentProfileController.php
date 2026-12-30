<?php
namespace App\Controllers;
use App\Core\View;use App\Services\StudentProfileService;use App\ViewModels\StudentProfileViewModel as VM;
final class StudentProfileController
{
    public function show(bool $editing=false): void
    {
        \requireRole(ROLE_SINH_VIEN);$method=$_SERVER['REQUEST_METHOD']??'GET';
        if(!in_array($method,$editing?['GET','POST']:['GET'],true)){header('Allow: '.($editing?'GET, POST':'GET'));\securityDeny(405,'Phương thức không được hỗ trợ.');}
        header('Cache-Control: no-store');$service=new StudentProfileService();$userId=(int)\getCurrentUser()['id'];$values=[];$errors=[];$error=null;
        try{
            if($editing&&$method==='POST'){
                if(!\validateCSRF($_POST['csrf_token']??null))\securityDeny(403,'Biểu mẫu không còn hợp lệ. Vui lòng tải lại trang.');
                [$values,$errors]=VM::input($_POST);
                if(!$errors){
                    try{$service->save($userId,$values);\setFlashMessage('success','Cập nhật hồ sơ thành công.');\redirect('edit-profile.php?mode=sinh_vien');}
                    catch(\Throwable $saveError){\safeError($saveError);$error='Không thể lưu hồ sơ. Vui lòng thử lại.';http_response_code(503);}
                }else http_response_code(422);
            }
            $vm=VM::page($service->current($userId),$editing,$values,$errors,$error);$vm['success']=\getFlashMessage('success');
            $vm['content']=View::render('students/profile',$vm);
        }catch(\Throwable $exception){\safeError($exception);http_response_code(503);$vm=['title'=>'Không thể tải hồ sơ — Sinh viên','article'=>true,'listing'=>false,'workspace'=>true,'studentPage'=>true,'profilePage'=>true,'page'=>'profile','links'=>[],'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'success'=>null,'error'=>null];$vm['content']=View::render('students/error',$vm);}
        echo View::render('layouts/student',$vm);
    }
}
