<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LeaderAnnouncementService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderAnnouncementViewModel as VM;

final class LeaderAnnouncementController
{
    private function json(array $data,int $status=200): void
    {
        http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function show(): void
    {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';
        if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');\securityDeny(405);}
        if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??null))\securityDeny(403);
        $query=$method==='POST'?array_replace($_GET,$_POST):$_GET;$message='';$fields=[];$old=[];$editing=null;
        try {
            $service=new LeaderAnnouncementService();
            if($method==='POST') {
                $service->save($_POST);$url=VM::url($query);
                if(\securityWantsJson()){$this->json(['success'=>true,'message'=>'Đã cập nhật thông báo.','redirect'=>$url]);return;}
                \setFlashMessage('success','Đã cập nhật thông báo.');header('Location: '.$url,true,303);return;
            }
            $api=$_GET['api']??'';
            if($api==='form'||isset($_GET['edit'])||isset($_GET['create'])) {
                $id=is_scalar($_GET['edit']??null)?filter_var($_GET['edit'],FILTER_VALIDATE_INT):false;
                if(isset($_GET['edit'])&&(!$id||$id<1))throw new TopicManagementException('Mã thông báo không hợp lệ.');
                $editing=$id?$service->target($id):['tieu_de'=>'','noi_dung'=>'','loai'=>'info','trang_thai'=>'khoa','ngay_bat_dau'=>'','ngay_ket_thuc'=>''];
                if($api==='form'){$this->json(['success'=>true,'html'=>View::render('leaders/announcements/form',['editing'=>$editing,'values'=>$editing,'filters'=>VM::filters($_GET),'formError'=>'','fields'=>[]])]);return;}
            }
            if($api!=='')throw new TopicManagementException('Yêu cầu không hợp lệ.');
        }catch(\Throwable $e) {
            $known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;
            $message=$known?$e->getMessage():'Chưa thể tải hoặc cập nhật thông báo. Vui lòng thử lại.';$fields=$known?$e->fields:[];http_response_code($status);
            if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$message,'fields'=>$fields],$status);return;}
            if($method==='POST'&&in_array($_POST['action']??null,['add','update'],true)){
                $old=$_POST;try{$id=is_scalar($_POST['id']??null)?filter_var($_POST['id'],FILTER_VALIDATE_INT):false;$editing=$_POST['action']==='update'?(new LeaderAnnouncementService())->target($id&&$id>0?$id:0):[];}catch(\Throwable){$editing=null;}
            }
        }
        try {
            $vm=array_replace(VM::base(),(new LeaderAnnouncementService())->data($query));
            $vm+=['formError'=>$message,'fields'=>$fields,'old'=>$old,'editing'=>$editing];
            $vm['content']=View::render('leaders/announcements/index',$vm);echo View::render('layouts/workspace',$vm);
        }catch(\Throwable $e){\safeError($e);http_response_code(503);$vm=VM::base();$vm['message']='Chưa thể tải thông báo. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
