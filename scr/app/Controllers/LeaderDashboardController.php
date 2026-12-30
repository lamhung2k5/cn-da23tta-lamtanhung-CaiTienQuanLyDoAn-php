<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LeaderDashboardService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderDashboardViewModel as VM;
use App\ViewModels\TopicManagementViewModel;

final class LeaderDashboardController
{
    private function json(array $data,int $status=200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function show(): void
    {
        \requireRole(ROLE_LANH_DAO);
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method,['GET','POST'],true)) { header('Allow: GET, POST'); \securityDeny(405); }
        header('Cache-Control: no-store');
        $api = is_string($_GET['api'] ?? null)?$_GET['api']:'';
        if ($method==='POST' && !\validateCSRF($_POST['csrf_token'] ?? null)) \securityDeny(403);
        try {
            $service = new LeaderDashboardService();
            if ($method==='POST') {
                $result = $service->decide($_POST);
                if (\securityWantsJson()) { $this->json(['success'=>true,'result'=>$result]); return; }
                \setFlashMessage('success',$result['message']);
                header('Location: '.BASE_URL.'lanh_dao/dashboard.php',true,303);
                return;
            }
            if ($api==='topic') {
                $id = $_GET['id'] ?? null;
                if (!is_scalar($id) || !filter_var($id,FILTER_VALIDATE_INT) || (int)$id<1) throw new TopicManagementException('Đề tài không hợp lệ.');
                $row = $service->pending((int)$id);
                $topic = VM::document($row);
                $this->json(['success'=>true,'html'=>View::render('topics/partials/document',['topic'=>$topic]),
                    'footer'=>View::render('leaders/partials/topic-actions',['topic'=>$topic,'version'=>TopicManagementViewModel::revision($row)]),
                    'category'=>$topic['category'],'categoryLabel'=>$topic['categoryLabel']]);
                return;
            }
            if ($api!=='') throw new TopicManagementException('Yêu cầu không hợp lệ.');
            $vm = array_replace(VM::base(),$service->data());
            $vm['content'] = View::render('leaders/dashboard',$vm);
            echo View::render('layouts/workspace',$vm);
        } catch (\Throwable $error) {
            $known = $error instanceof TopicManagementException;
            if (!$known) \safeError($error);
            $status = $known?$error->status:503;
            $message = $known?$error->getMessage():'Chưa thể tải hoặc xử lý đề tài. Vui lòng thử lại.';
            if ($api!=='' || ($method==='POST' && \securityWantsJson())) { $this->json(['success'=>false,'message'=>$message],$status); return; }
            if ($method==='POST') {
                \setFlashMessage('error',$message);
                header('Location: '.BASE_URL.'lanh_dao/dashboard.php',true,303);
                return;
            }
            http_response_code($status);
            $vm = VM::base();
            $vm['message'] = $message;
            $vm['backHref'] = BASE_URL.'index.php?view=public';
            $vm['content'] = View::render('lecturers/tm/error',$vm);
            echo View::render('layouts/workspace',$vm);
        }
    }
}
