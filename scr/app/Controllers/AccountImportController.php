<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\AccountImportService;
use App\Services\TopicManagementException;
use App\ViewModels\AccountImportViewModel as VM;
final class AccountImportController
{
    private function csv(string $filename,array $rows): void {header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.$filename.'"');header('X-Content-Type-Options: nosniff');echo "\xEF\xBB\xBF";$out=fopen('php://output','w');foreach($rows as $row)fputcsv($out,\safeCsvRow(array_map([\App\ViewModels\LeaderExportViewModel::class,'excelText'],$row)));fclose($out);}
    public function show(string $role): void
    {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','POST'],true)){header('Allow: GET, POST');\securityDeny(405);}if($method==='POST'&&!\validateCSRF($_POST['csrf_token']??($_SERVER['HTTP_X_CSRF_TOKEN']??null)))\securityDeny(403);$message='';
        try{$service=new AccountImportService($role);
            if($method==='POST'){$op=$_POST['op']??'preview';if($op==='preview'){$service->previewFile($_FILES['file']??null);$success='Đã kiểm tra danh sách.';}elseif($op==='confirm'){if(($_POST['xac_nhan']??null)!=='1')throw new TopicManagementException('Vui lòng xác nhận nhập toàn bộ danh sách.',422);$count=$service->confirm($_POST['batch_token']??null);$success='Đã nhập '.$count.' tài khoản.';}elseif($op==='cancel'){$service->cancel($_POST['batch_token']??null);$success='Đã đóng lần nhập.';}else throw new TopicManagementException('Thao tác không hợp lệ.');
                if(\securityWantsJson()){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>true,'redirect'=>VM::url($role),'message'=>$success],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG);return;}\setFlashMessage('success',$success);header('Location: '.VM::url($role),true,303);return;}
            $download=$_GET['download']??'';if($download==='template'){$this->csv('Mau_nhap_'.$role.'.csv',[VM::headers($role)]);return;}if($download==='errors'){$rows=[['dong_du_lieu','email','ho_ten',VM::code($role),'loi']];foreach($service->errors() as $r)$rows[]=[$r['number'],$r['values']['email'],$r['values']['ho_ten'],$r['values'][VM::code($role)],implode(' ',$r['errors'])];$this->csv('Loi_nhap_'.$role.'.csv',$rows);return;}if($download!=='')throw new TopicManagementException('Yêu cầu tải file không hợp lệ.');
        }catch(\Throwable $e){$known=$e instanceof TopicManagementException;if(!$known)\safeError($e);$status=$known?$e->status:503;$message=$known?$e->getMessage():'Chưa thể kiểm tra hoặc nhập danh sách. Không có tài khoản nào được tạo. Vui lòng thử lại.';http_response_code($status);if(\securityWantsJson()){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'message'=>$message,'refresh'=>$known&&isset($e->fields['row'])],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG);return;}}
        try{$vm=array_replace(VM::base($role),(new AccountImportService($role))->data($_GET));$vm['formError']=$message;$vm['content']=View::render('leaders/import/index',$vm);echo View::render('layouts/workspace',$vm);}catch(\Throwable $e){\safeError($e);http_response_code(503);$vm=VM::base($role);$vm['message']='Chưa thể tải trang nhập tài khoản. Vui lòng thử lại.';$vm['backHref']=BASE_URL.'lanh_dao/quan_ly_nguoi_dung.php';$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);}
    }
}
