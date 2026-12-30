<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LeaderApprovedService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderApprovedViewModel as VM;
use App\ViewModels\LeaderDashboardViewModel;
use App\ViewModels\StudentPortalViewModel;

final class LeaderApprovedController
{
    private function id($value): int
    {
        if (!is_scalar($value)||!filter_var($value,FILTER_VALIDATE_INT)||(int)$value<1) throw new TopicManagementException('Đề tài không hợp lệ.');
        return (int)$value;
    }

    private function json(array $data,int $status=200): void
    {
        http_response_code($status);header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function show(): void
    {
        \requireRole(ROLE_LANH_DAO);
        if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') { header('Allow: GET'); \securityDeny(405,'Trang này chỉ hỗ trợ tra cứu.'); }
        header('Cache-Control: no-store');$api=is_string($_GET['api']??null)?$_GET['api']:'';
        try {
            $service=new LeaderApprovedService();
            if ($api==='topic') {
                $row=$service->approved($this->id($_GET['id']??null));$topic=LeaderDashboardViewModel::document($row);
                $this->json(['success'=>true,'html'=>View::render('leaders/partials/approved-detail',['topic'=>$topic,'accepted'=>(int)$row['accepted'],'date'=>StudentPortalViewModel::date($row['created_at'])]),'footer'=>'','category'=>$topic['category'],'categoryLabel'=>$topic['categoryLabel']]);return;
            }
            if ($api==='students') {
                $students=$service->students($this->id($_GET['id']??null));
                $this->json(['success'=>true,'html'=>View::render('partials/registered-students',['students'=>$students,'dateField'=>'ngay_duyet','dateLabel'=>'Ngày được duyệt','showStatus'=>false,'emptyLabel'=>'Chưa có sinh viên được duyệt thực hiện đề tài này.'])]);return;
            }
            if ($api!=='') throw new TopicManagementException('Yêu cầu không hợp lệ.');
            $vm=array_replace(VM::base(),$service->data($_GET));$id=$_GET['id']??null;
            $vm['initialId']=is_scalar($id)&&filter_var($id,FILTER_VALIDATE_INT)&&(int)$id>0?(int)$id:0;
            $vm['content']=View::render('leaders/approved',$vm);echo View::render('layouts/workspace',$vm);
        } catch (\Throwable $error) {
            $known=$error instanceof TopicManagementException;if(!$known)\safeError($error);
            $status=$known?$error->status:503;$message=$known?$error->getMessage():'Chưa thể tải đề tài hoặc danh sách sinh viên. Vui lòng thử lại.';
            if ($api!=='') { $this->json(['success'=>false,'message'=>$message],$status);return; }
            http_response_code($status);$vm=VM::base();$vm['message']=$message;$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';
            $vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);
        }
    }
}
