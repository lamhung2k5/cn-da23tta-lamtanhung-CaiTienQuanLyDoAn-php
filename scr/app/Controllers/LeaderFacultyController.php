<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\LeaderFacultyService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderFacultyViewModel as VM;
use App\ViewModels\LecturerDirectoryViewModel;
final class LeaderFacultyController
{
    private function id($v): int {$id=is_scalar($v)?filter_var($v,FILTER_VALIDATE_INT):false;if(!$id||$id<1)throw new TopicManagementException('Hồ sơ không hợp lệ.');return $id;}
    private function json(array $v,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE);}
    private function card(array $row): string {return View::render('lecturers/partials/card',['lecturer'=>LecturerDirectoryViewModel::lecturer($row),'preview'=>true]);}
    public function show(bool $legacy=false): void {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,$legacy?['POST']:['GET','POST'],true)){header('Allow: '.($legacy?'POST':'GET, POST'));\securityDeny(405);}if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??null)))\securityDeny(403);$message='';$fields=[];$values=[];$selected=null;$preview='';$api=$_GET['api']??'';
        try{$service=new LeaderFacultyService();
            if($method==='POST'){$id=$this->id($_POST['giang_vien_id']??null);$op=$_POST['op']??'save';if($op==='preview'){$preview=$this->card($service->preview($id,$_POST));if(\securityWantsJson()){$this->json(['success'=>true,'html'=>$preview]);return;}$selected=$service->target($id);foreach(array_keys(VM::values($selected)) as $key)if(is_string($_POST[$key]??null))$values[$key]=$_POST[$key];$values['hien_thi_cong_khai']=is_string($_POST['hien_thi_cong_khai']??null)?$_POST['hien_thi_cong_khai']:'0';if(is_string($_POST['version']??null))$selected['version']=$_POST['version'];}
                elseif($op==='save'){$service->save($id,$_POST);if(\securityWantsJson()){$this->json(['success'=>true,'message'=>'Đã lưu thông tin giới thiệu giảng viên.','redirect'=>VM::url($_POST)]);return;}\setFlashMessage('success','Đã lưu thông tin giới thiệu giảng viên.');header('Location: '.VM::url($_POST),true,303);return;}else throw new TopicManagementException('Thao tác không hợp lệ.');
            }else{if($api!==''&&$api!=='form')throw new TopicManagementException('Yêu cầu không hợp lệ.');if(isset($_GET['id']))$selected=$service->target($this->id($_GET['id']));if($api==='form'){if(!$selected)throw new TopicManagementException('Vui lòng chọn hồ sơ.');$this->json(['success'=>true,'html'=>View::render('leaders/faculty/form',['profile'=>$selected,'filters'=>VM::filters($_GET),'values'=>VM::values($selected),'fields'=>[],'formError'=>'','preview'=>''])]);return;}}
        }catch(\Throwable $e){$known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;$message=$known?$e->getMessage():'Chưa thể tải hoặc lưu hồ sơ. Vui lòng thử lại.';$fields=$known?$e->fields:[];http_response_code($status);if(\securityWantsJson()){$this->json(['success'=>false,'message'=>$message,'fields'=>$fields],$status);return;}if($method==='POST'){try{$selected=(new LeaderFacultyService())->target($this->id($_POST['giang_vien_id']??null));foreach(array_keys(VM::values($selected)) as $key)if(is_string($_POST[$key]??null))$values[$key]=mb_substr($_POST[$key],0,1000,'UTF-8');$values['hien_thi_cong_khai']=is_string($_POST['hien_thi_cong_khai']??null)?$_POST['hien_thi_cong_khai']:'0';if(is_string($_POST['version']??null))$selected['version']=$_POST['version'];}catch(\Throwable){$selected=null;}}}
        try{$vm=array_replace(VM::base(),(new LeaderFacultyService())->data($method==='POST'?$_POST:$_GET));$vm+=['selected'=>$selected,'values'=>$selected?array_replace(VM::values($selected),$values):[],'fields'=>$fields,'formError'=>$message,'preview'=>$preview];$vm['content']=View::render('leaders/faculty/index',$vm);echo View::render('layouts/workspace',$vm);}catch(\Throwable $e){\safeError($e);http_response_code(503);$vm=VM::base();$vm['message']='Chưa thể tải danh sách giảng viên. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/dashboard.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
