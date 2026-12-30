<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\StudentTopicDetailService;
use App\Services\TopicManagementException;
use App\ViewModels\StudentPortalViewModel as VM;

final class StudentTopicDetailController
{
    public function show(): void
    {
        \requireRole(ROLE_SINH_VIEN);header('Cache-Control: no-store');
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){header('Allow: GET');\securityDeny(405);}
        try{$detail=(new StudentTopicDetailService())->resolve($_GET['id']??null);header('Location: '.$detail['url'],true,302);}
        catch(\Throwable $error){self::failure($error);}
    }
    public static function failure(\Throwable $error): void
    {
        $known=$error instanceof TopicManagementException;if(!$known)\safeError($error);$status=$known?$error->status:503;http_response_code($status);
        $vm=['title'=>'Không thể mở đề tài — Sinh viên','workspace'=>true,'studentPage'=>true,'article'=>true,'listing'=>false,'links'=>\getMenuLinks(),'page'=>'catalog','savedCount'=>null,'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'success'=>null,'error'=>null,
            'detailHeading'=>$status===404?'Không tìm thấy đề tài':'Không thể mở đề tài','detailMessage'=>$known?$error->getMessage():'Chưa thể tải thông tin. Vui lòng thử lại sau.','detailBack'=>VM::pageUrl('catalog')];
        $vm['content']=View::render('students/partials/detail-unavailable',$vm);echo View::render('layouts/student',$vm);
    }
}
