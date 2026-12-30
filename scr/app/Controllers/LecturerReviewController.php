<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LecturerReviewService;
use App\Services\TopicManagementException;
use App\ViewModels\LecturerReviewViewModel as VM;

final class LecturerReviewController
{
    public function show(): void
    {
        \requireLogin();
        $user = \getCurrentUser();
        if (!in_array($user['vai_tro'],[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true)) \securityDeny(403);
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method,['GET','POST'],true)) { header('Allow: GET, POST'); \securityDeny(405); }
        header('Cache-Control: no-store');
        if ($method==='POST') {
            if (!\validateCSRF($_POST['csrf_token'] ?? null)) \securityDeny(403);
            try {
                $result = (new LecturerReviewService())->decide($_POST);
                $status = !empty($result['success']) ? 200 : 409;
            } catch (\Throwable $error) {
                $known = $error instanceof TopicManagementException;
                if (!$known) \safeError($error);
                $result = ['success'=>false,'message'=>$known?$error->getMessage():'Chưa thể xử lý yêu cầu. Vui lòng thử lại.'];
                $status = $known ? $error->status : 503;
            }
            if (\securityWantsJson()) {
                http_response_code($status);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG);
                return;
            }
            $changed = !empty($result['success']) && !empty($result['changed']);
            \setFlashMessage($changed?'success':'error',$changed?($_POST['action']==='duyet'?'Duyệt sinh viên thành công.':'Từ chối sinh viên thành công.'):$result['message']);
            header('Location: '.VM::url($_POST),true,303);
            return;
        }
        $vm = VM::base();
        try {
            $vm = array_replace($vm,(new LecturerReviewService())->data($_GET));
            $vm['content'] = View::render('lecturers/review',$vm);
        } catch (\Throwable $error) {
            $known = $error instanceof TopicManagementException;
            if (!$known) \safeError($error);
            http_response_code($known?$error->status:503);
            $vm['lecturerWorkspace'] = false;
            $vm['message'] = $known?$error->getMessage():'Chưa thể tải yêu cầu chờ duyệt. Vui lòng thử lại.';
            $vm['backHref'] = BASE_URL.($user['vai_tro']===ROLE_LANH_DAO?'lanh_dao/dashboard.php':'giang_vien/dashboard.php');
            $vm['content'] = View::render('lecturers/tm/error',$vm);
        }
        echo View::render('layouts/workspace',$vm);
    }
}
