<?php
namespace App\Controllers;
use App\Core\View;use App\Services\LecturerDashboardService;use App\ViewModels\LecturerDashboardViewModel as VM;
final class LecturerDashboardController
{
    public function show(): void
    {
        \requireLogin();$user=\getCurrentUser();if(!in_array($user['vai_tro'],[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))\securityDeny(403,'Bạn không có quyền truy cập khu vực giảng viên.');
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){header('Allow: GET');\securityDeny(405,'Trang này chỉ hỗ trợ GET.');}header('Cache-Control: no-store');
        try{$vm=(new LecturerDashboardService())->data($user);if($vm['missingProfile'])http_response_code(404);$vm['content']=View::render('lecturers/dashboard',$vm);}
        catch(\Throwable $error){\safeError($error);http_response_code(503);$vm=VM::base();$vm['content']=View::render('students/error',$vm);}
        echo View::render('layouts/workspace',$vm);
    }
}
