<?php
namespace App\Controllers;
use App\Core\View;
use App\ViewModels\ChangePasswordViewModel as VM;
/** Page-scoped migration only; existing Model retains hashing, transaction and session policy. */
final class ChangePasswordController
{
    private \NguoiDungModel $model;
    public function __construct(?\NguoiDungModel $model=null) { $this->model=$model??new \NguoiDungModel(); }
    /** Keep old bookmarks and submitted forms on the canonical password flow. */
    public function legacy(): void
    {
        \requireLogin();
        header('Cache-Control: no-store');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $vm=VM::page(!empty($_SESSION['bat_buoc_doi_mat_khau']),(string)(\getCurrentUser()['vai_tro'] ?? ''),$_GET);
            header('Location: '.$vm['action'],true,302);
            return;
        }
        // Process old POST fields directly; redirecting first would discard the form.
        $this->show();
    }
    public function submit(array $input,int $userId): array
    {
        if (!\validateCSRF($input['csrf_token'] ?? null)) return ['error'=>'Biểu mẫu không còn hợp lệ. Vui lòng tải lại trang và thử lại.'];
        $fields=VM::validate($input);if($fields)return ['fields'=>$fields];
        $result=$this->model->changePassword($userId,$input['old_password'],$input['new_password']);
        if ($result['success']) {
            $_SESSION=[];session_regenerate_id(true);\setFlashMessage('success',$result['message']);
            return ['redirect'=>'auth/login.php'];
        }
        if ($result['message']==='Mật khẩu hiện tại không đúng.') return ['fields'=>['old_password'=>$result['message']]];
        if ($result['message']==='Mật khẩu mới phải khác mật khẩu hiện tại.') return ['fields'=>['new_password'=>VM::ruleMessage($input['new_password'],'same')]];
        if ($result['message']==='Mật khẩu mới phải có 8–72 byte.') return ['fields'=>['new_password'=>'Mật khẩu mới không hợp lệ. Vui lòng chọn mật khẩu khác.']];
        return ['error'=>$result['message']];
    }
    public function show(): void
    {
        \requireLogin();
        if(!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',['GET','POST'],true)){header('Allow: GET, POST');\securityDeny(405,'Phương thức không được hỗ trợ.');}
        $result=[];
        if(($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST') {
            try {$result=$this->submit($_POST,(int)\getCurrentUser()['id']);}
            catch(\Throwable $error){\safeError($error);http_response_code(503);$result=['error'=>'Không thể hoàn tất yêu cầu. Vui lòng thử lại hoặc liên hệ bộ phận phụ trách.'];}
            if(!empty($result['redirect'])) \redirect($result['redirect']);
        }
        // Bootstrap has already refreshed these values from the authenticated database session.
        $vm=VM::page(!empty($_SESSION['bat_buoc_doi_mat_khau']),(string)($_SESSION['vai_tro'] ?? ''),$_GET,$result);
        header('Cache-Control: no-store');$vm['content']=View::render('auth/change-password',$vm);echo View::render('layouts/change-password',$vm);
    }
}
