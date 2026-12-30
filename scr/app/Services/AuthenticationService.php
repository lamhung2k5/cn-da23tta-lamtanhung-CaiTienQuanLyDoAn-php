<?php
namespace App\Services;
final class AuthenticationService
{
    public static function submit(array $input, array $query): array
    {
        $response=['error'=>'','kind'=>'danger','fields'=>[],'redirect'=>null];
        if (!\validateCSRF($input['csrf_token'] ?? null)) {
            $response['error']='Token bảo mật không hợp lệ'; return $response;
        }
        $email=is_string($input['email'] ?? null)?\sanitize($input['email']):'';
        $password=is_string($input['password'] ?? null)?$input['password']:'';
        $role=is_string($input['role_filter'] ?? null)?$input['role_filter']:'';
        if ($email==='') $response['fields']['email']='Vui lòng nhập email.';
        elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $response['fields']['email']='Vui lòng nhập địa chỉ email hợp lệ.';
        if ($password==='') $response['fields']['password']='Vui lòng nhập mật khẩu.';
        if ($response['fields']) return $response;
        // Keep existing school-account authentication and its server-side throttle.
        $result=\authenticateSchoolAccount($email,$password);
        if (!$result['success']) {
            $response['error']=$result['message'];
            if ($result['message']==='Đã vượt số lần đăng nhập. Vui lòng thử lại sau 15 phút.') $response['kind']='warning';
            return $response;
        }
        if ($role!=='' && $result['user']['vai_tro']!==$role) {
            $response['error']='Tài khoản này không có quyền truy cập'; return $response;
        }
        // Existing helper owns session fingerprint, forced-change flag and CSRF rotation.
        \createSecureSession($result['user']);
        session_regenerate_id(true);
        foreach (['user_id'=>'id','email'=>'email','ho_ten'=>'ho_ten','vai_tro'=>'vai_tro','vai_tro_id'=>'vai_tro_id','profile_id'=>'profile_id'] as $key=>$field) $_SESSION[$key]=$result['user'][$field];
        $_SESSION['login_time']=time();
        $context=$query['context'] ?? '';
        if (is_string($context)&&in_array($context,['co_so_nganh','chuyen_nganh'],true)) $_SESSION['he_dao_tao']=$context;
        $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        if (!empty($result['user']['bat_buoc_doi_mat_khau'])) { $response['redirect']='change_password.php'; return $response; }
        $response['redirect']=[ROLE_GIANG_VIEN=>'giang_vien/dashboard.php',ROLE_SINH_VIEN=>'sinh_vien/dashboard.php',ROLE_LANH_DAO=>'lanh_dao/dashboard.php'][$result['user']['vai_tro']] ?? 'index.php';
        return $response;
    }
}
