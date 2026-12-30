<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\AuthenticationService;
use App\ViewModels\AuthenticationViewModel;
final class AuthenticationController
{
    public function login(): void
    {
        if (\isLoggedIn()) \redirect('index.php');
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',['GET','POST'],true)) {header('Allow: GET, POST');\securityDeny(405,'Phương thức không được hỗ trợ.');}
        \generateCSRF();$error=\getFlashMessage('error');$success=\getFlashMessage('success');$result=[];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET')==='POST') {
            try { $result=AuthenticationService::submit($_POST,$_GET); }
            catch (\Throwable $exception) { \safeError($exception);http_response_code(503);$result=['error'=>'Chưa thể đăng nhập. Vui lòng thử lại sau.','kind'=>'danger']; }
            if (!empty($result['redirect'])) \redirect($result['redirect']);
        }
        header('Cache-Control: no-store');
        $vm=AuthenticationViewModel::login($_GET,$_POST,$result,$error,$success);
        $vm['content']=View::render('auth/login',$vm);echo View::render('layouts/public',$vm);
    }
    public function support(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET')!=='GET') {header('Allow: GET');\securityDeny(405,'Trang này chỉ cung cấp hướng dẫn liên hệ.');}
        $unavailable=false;
        try { $settings=\PasswordSupport::settings(); }
        catch (\Throwable $exception) {\safeError($exception);http_response_code(503);$unavailable=true;$settings=[];}
        header('Cache-Control: no-store');$vm=AuthenticationViewModel::support($settings,$_GET,$unavailable);
        $vm['content']=View::render('auth/support',$vm);echo View::render('layouts/public',$vm);
    }
}
