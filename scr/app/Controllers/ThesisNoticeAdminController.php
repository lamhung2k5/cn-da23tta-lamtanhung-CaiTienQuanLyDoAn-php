<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\ThesisNoticeAdminService;
use App\Services\ThesisNoticePublicService;
use App\Services\TopicManagementException;
use App\ViewModels\ThesisNoticeViewModel as VM;
final class ThesisNoticeAdminController
{
    private function json(array $v,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);}
    public function show(): void
    {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');\securityDeny(405);}if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??null)))\securityDeny(403);$message='';$fields=[];$old=[];$editing=null;$api=$_GET['api']??'';
        try{$s=new ThesisNoticeAdminService();if($method==='POST'){$tab=$s->save($_POST);$url=VM::url(array_replace($_GET,$_POST),['tab'=>$tab]);if(\securityWantsJson()){$this->json(['success'=>true,'message'=>'Đã cập nhật thông báo đồ án.','redirect'=>$url]);return;}\setFlashMessage('success','Đã cập nhật thông báo đồ án.');header('Location: '.$url,true,303);return;}
            if($api==='preview'){$data=(new ThesisNoticePublicService())->data(true);if(\securityWantsJson())$this->json(['success'=>true,'html'=>View::render('partials/thesis-content',$data)]);else{$vm=array_replace(VM::base(),$data,['backHref'=>VM::url($_GET)]);$vm['content']=View::render('leaders/thesis/preview',$vm);echo View::render('layouts/workspace',$vm);}return;}
            if($api==='form'||isset($_GET['edit'])||isset($_GET['create'])){$id=is_scalar($_GET['edit']??null)?filter_var($_GET['edit'],FILTER_VALIDATE_INT):false;if(isset($_GET['edit'])&&(!$id||$id<1))throw new TopicManagementException('Mốc không hợp lệ.');$type=VM::type(VM::tab($_GET['tab']??null));$editing=$id?$s->target($id):['loai'=>$type,'thu_tu'=>$s->nextOrder($type),'tieu_de'=>'','noi_dung'=>'','yeu_cau'=>'','trang_thai'=>'mo'];if($api==='form'){$this->json(['success'=>true,'html'=>View::render('leaders/thesis/timeline-form',['editing'=>$editing,'values'=>$editing,'fields'=>[],'formError'=>'','filters'=>$_GET])]);return;}}
            if($api!=='')throw new TopicManagementException('Yêu cầu không hợp lệ.');
        }catch(\Throwable $e){$known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;$message=$known?$e->getMessage():'Chưa thể tải hoặc cập nhật thông báo đồ án. Vui lòng thử lại.';$fields=$known?$e->fields:[];http_response_code($status);if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$message,'fields'=>$fields],$status);return;}if($method==='POST'){$old=$_POST;if(in_array($_POST['action']??null,['add_timeline','update_timeline'],true)){try{$editing=($_POST['action']==='update_timeline')?(new ThesisNoticeAdminService())->target((int)($_POST['id']??0)):['loai'=>'co_so_nganh'];}catch(\Throwable){$editing=null;}}}}
        try{$vm=array_replace(VM::base(),(new ThesisNoticeAdminService())->data($method==='POST'?array_replace($_GET,$_POST):$_GET));$vm+=['formError'=>$message,'fields'=>$fields,'old'=>$old,'editing'=>$editing];$vm['content']=View::render('leaders/thesis/index',$vm);echo View::render('layouts/workspace',$vm);}catch(\Throwable $e){\safeError($e);http_response_code(503);$vm=VM::base();$vm['message']='Chưa thể tải thông báo đồ án. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
