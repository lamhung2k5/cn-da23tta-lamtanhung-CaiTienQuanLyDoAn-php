<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\StudentPortalService;
final class StudentPortalController
{
    public function show(string $page): void
    {
        \requireRole(ROLE_SINH_VIEN);
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){header('Allow: GET');\securityDeny(405,'Trang này chỉ hỗ trợ GET.');}
        if(!in_array($page,['dashboard','catalog','my-topics','saved'],true))throw new \InvalidArgumentException('Unknown student page.');
        header('Cache-Control: no-store');
        try{$detail=array_key_exists('drawer',$_GET)?(new \App\Services\StudentTopicDetailService())->resolve($_GET['drawer']):null;$vm=(new StudentPortalService())->data(\getCurrentUser(),$page,$_GET);if($detail){$vm['studentDetail']=$detail;$vm['documents'][$detail['topic']['id']]=$detail['topic'];}$vm['content']=View::render('students/'.$page,$vm);}
        catch(\App\Services\TopicManagementException $error){StudentTopicDetailController::failure($error);return;}
        catch(\Throwable $error){\safeError($error);http_response_code(503);header('Retry-After: 60');$vm=['title'=>'Không thể tải thông tin — Sinh viên','workspace'=>true,'article'=>true,'listing'=>false,'links'=>[],'page'=>$page,'savedCount'=>null,'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'success'=>null,'error'=>null];$vm['content']=View::render('students/error',$vm);}
        echo View::render('layouts/student',$vm);
    }
}
