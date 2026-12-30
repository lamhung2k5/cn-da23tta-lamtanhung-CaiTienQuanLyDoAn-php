<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\LeaderExportService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderExportViewModel as VM;
final class LeaderExportController
{
    public function show(): void
    {
        \requireRole(ROLE_LANH_DAO);header('Cache-Control: no-store');
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){header('Allow: GET');\securityDeny(405);}
        try {
            $format=$_GET['export']??'';if(!is_string($format)||!in_array($format,['','excel','pdf'],true))throw new TopicManagementException('Định dạng xuất không hợp lệ.');
            // Old date parameters never filtered the query; reject them instead of exporting an ambiguous scope.
            foreach(['tu_ngay','den_ngay'] as $key)if(isset($_GET[$key])&&$_GET[$key]!=='')throw new TopicManagementException('Bộ lọc ngày chưa được hỗ trợ. Vui lòng xóa tham số ngày khỏi liên kết.');
            $vm=array_replace(VM::base(),(new LeaderExportService())->data($_GET,$format!==''));
            if($format!==''){
                $vm['excel']=$format==='excel';$output=View::render('leaders/export-document',$vm);
                if($vm['excel']){header('Content-Type: application/vnd.ms-excel; charset=utf-8');header('Content-Disposition: attachment; filename="Danh_sach_phan_cong_'.$vm['filters']['loai'].'_'.date('Y-m-d').'.xls"');header('X-Content-Type-Options: nosniff');echo "\xEF\xBB\xBF";}else header('Content-Type: text/html; charset=utf-8');
                echo $output;return;
            }
            $vm['content']=View::render('leaders/export',$vm);echo View::render('layouts/workspace',$vm);
        }catch(\Throwable $error){$known=$error instanceof TopicManagementException;if(!$known)\safeError($error);http_response_code($known?$error->status:503);$message=$known?$error->getMessage():'Chưa thể tải hoặc xuất danh sách. Vui lòng thử lại.';
            if(\securityWantsJson()){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'message'=>$message],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG);return;}
            $vm=VM::base();$vm['message']=$message;$vm['backHref']=$known&&$error->status===400?VM::url():VM::url($_GET);$vm['content']=View::render('lecturers/tm/error',$vm);echo View::render('layouts/workspace',$vm);
        }
    }
}
