<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LeaderReviewService;
use App\Services\LeaderTopicDecisionService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderReviewViewModel as VM;
use App\ViewModels\LeaderDashboardViewModel;
use App\ViewModels\TopicManagementViewModel;

final class LeaderReviewController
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
        header('Cache-Control: no-store');
        $method=$_SERVER['REQUEST_METHOD']??'GET';
        if (!in_array($method,['GET','POST'],true)) { header('Allow: GET, POST'); \securityDeny(405); }
        $api=is_string($_GET['api']??null)?$_GET['api']:'';
        if ($method==='POST' && !\validateCSRF($_POST['csrf_token']??null)) \securityDeny(403);
        try {
            $decisions=new LeaderTopicDecisionService();
            if ($method==='POST') {
                $op=$_POST['op']??'single';
                if (!is_string($op)||!in_array($op,['single','bulk'],true)) throw new TopicManagementException('Thao tác không hợp lệ.');
                $result=$op==='bulk'?$decisions->decideMany($_POST):$decisions->decide($_POST);
                if (\securityWantsJson()) { $this->json(['success'=>true,'result'=>$result]); return; }
                $_SESSION['leader_review_errors']=$result['errors']??[];
                \setFlashMessage(!empty($result['partial'])?'error':'success',$result['message']);
                header('Location: '.VM::url($_POST),true,303);
                return;
            }
            if ($api==='topic') {
                $id=$_GET['id']??null;
                if (!is_scalar($id)||!filter_var($id,FILTER_VALIDATE_INT)||(int)$id<1) throw new TopicManagementException('Đề tài không hợp lệ.');
                $row=$decisions->pending((int)$id);
                $topic=LeaderDashboardViewModel::document($row);
                $this->json(['success'=>true,'html'=>View::render('topics/partials/document',['topic'=>$topic]),
                    'footer'=>View::render('leaders/partials/topic-actions',['topic'=>$topic,'version'=>TopicManagementViewModel::revision($row),'actionUrl'=>BASE_URL.'lanh_dao/duyet_de_tai.php','returnFilters'=>VM::filters($_GET)]),
                    'category'=>$topic['category'],'categoryLabel'=>$topic['categoryLabel']]);
                return;
            }
            if ($api!=='') throw new TopicManagementException('Yêu cầu không hợp lệ.');
            $vm=array_replace(VM::base(),(new LeaderReviewService())->data($_GET));
            $id=$_GET['id']??null;
            $vm['initialId']=is_scalar($id)&&filter_var($id,FILTER_VALIDATE_INT)&&(int)$id>0?(int)$id:0;
            $vm['content']=View::render('leaders/review',$vm);
            echo View::render('layouts/workspace',$vm);
        } catch (\Throwable $error) {
            $known=$error instanceof TopicManagementException;
            if (!$known) \safeError($error);
            $status=$known?$error->status:503;
            $message=$known?$error->getMessage():'Chưa thể tải hoặc xử lý danh sách đề tài. Vui lòng thử lại.';
            if ($api!==''||($method==='POST'&&\securityWantsJson())) { $this->json(['success'=>false,'message'=>$message],$status); return; }
            if ($method==='POST') {
                \setFlashMessage('error',$message);
                header('Location: '.VM::url($_POST),true,303);
                return;
            }
            http_response_code($status);
            $vm=VM::base();
            $vm['message']=$message;
            $vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';
            $vm['content']=View::render('lecturers/tm/error',$vm);
            echo View::render('layouts/workspace',$vm);
        }
    }
}
